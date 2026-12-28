<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\McpAuditLog;
use App\Models\McpToken;
use App\Services\McpServerService;
use App\Support\CsvExporter;
use App\Support\SystemControl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class McpSettingsController extends Controller
{
    public function index(Request $request, McpServerService $mcp): View
    {
        $plan = systemControl()->plan();
        $isSuper = systemControl()->isSuperAdmin(Auth::user());
        $superScopes = systemControl()->superAdminMcpScopes();
        $clientScopes = systemControl()->clientMcpScopes();
        $effectiveScopes = systemControl()->effectiveMcpScopes();

        $tokens = McpToken::with('creator:id,name')->latest('id')->paginate(15, ['*'], 'tokens_page')->withQueryString();
        $auditLogs = McpAuditLog::latest('id')->paginate(20)->withQueryString();

        return view('mcp.index', [
            'plan' => $plan,
            'isSuper' => $isSuper,
            'mcpEnabled' => systemControl()->mcpEnabled(),
            'mcpRawEnabled' => systemControl()->isFeatureEnabledRaw('mcp'),
            'scopeDefinitions' => SystemControl::MCP_SCOPES,
            'superScopes' => $superScopes,
            'clientScopes' => $clientScopes,
            'effectiveScopes' => $effectiveScopes,
            'toolCatalog' => $mcp->catalog(),
            'tokens' => $tokens,
            'auditLogs' => $auditLogs,
            'endpointUrl' => url('/api/mcp'),
            'canUpdate' => Auth::user()->can('update_mcp_management'),
        ]);
    }

    public function updateClientScopes(Request $request): RedirectResponse
    {
        $plan = systemControl()->plan();
        $superScopes = systemControl()->superAdminMcpScopes();
        $submitted = (array) $request->input('scopes', []);

        $clientScopes = [];
        foreach (array_keys(SystemControl::MCP_SCOPES) as $key) {
            // Client admin can only enable scopes that Super Admin permits on the plan.
            $clientScopes[$key] = ($superScopes[$key] ?? false) && ! empty($submitted[$key]);
        }

        $plan->update([
            'mcp_client_scopes' => $clientScopes,
            'updated_by' => Auth::id(),
        ]);
        systemControl()->refresh();

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'updated',
            'model' => 'McpSettings',
            'model_id' => $plan->id,
            'description' => 'Updated store MCP read-only LLM scopes (' . implode(', ', array_keys(array_filter($clientScopes)) ?: ['none']) . ').',
        ]);

        return redirect()->route('mcp.index')->with('success', 'MCP read-only scopes updated.');
    }

    public function storeToken(Request $request): RedirectResponse
    {
        $allowedBySystem = systemControl()->effectiveMcpScopes();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['string'],
            'rate_limit_per_minute' => ['nullable', 'integer', 'min:5', 'max:600'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ], [
            'scopes.required' => 'Choose at least one read-only scope for this MCP token.',
        ]);

        $validScopes = array_values(array_intersect(
            $validated['scopes'],
            array_keys(SystemControl::MCP_SCOPES)
        ));

        // Enforce that client admins cannot mint tokens with scopes Super Admin disallowed.
        if (! systemControl()->isSuperAdmin(Auth::user())) {
            $superAllowed = array_keys(array_filter(systemControl()->superAdminMcpScopes()));
            $validScopes = array_values(array_intersect($validScopes, $superAllowed));
        }

        if ($validScopes === []) {
            return back()->withInput()->withErrors(['scopes' => 'Select at least one scope enabled on your plan.']);
        }

        $issued = McpToken::issue(
            name: $validated['name'],
            scopes: $validScopes,
            createdBy: Auth::id(),
            expiresAt: $validated['expires_at'] ?? null,
            rateLimit: (int) ($validated['rate_limit_per_minute'] ?? 60),
        );

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'created',
            'model' => 'McpToken',
            'model_id' => $issued['token']->id,
            'description' => "Issued MCP token '{$issued['token']->name}' (" . implode(', ', $validScopes) . ').',
        ]);

        return redirect()->route('mcp.index')
            ->with('success', "MCP token '{$issued['token']->name}' created. Copy it now — it will not be shown again.")
            ->with('new_mcp_token', $issued['plaintext'])
            ->with('new_mcp_token_name', $issued['token']->name);
    }

    public function revokeToken(McpToken $token): RedirectResponse
    {
        if ($token->revoked_at === null) {
            $token->update(['revoked_at' => now()]);

            ActivityLog::create([
                'user_id' => Auth::id(),
                'action' => 'revoked',
                'model' => 'McpToken',
                'model_id' => $token->id,
                'description' => "Revoked MCP token '{$token->name}'.",
            ]);
        }

        return redirect()->route('mcp.index')->with('success', "Token '{$token->name}' was revoked immediately.");
    }

    public function exportAuditLogs(): StreamedResponse
    {
        $rows = McpAuditLog::latest('id')->get()->map(fn (McpAuditLog $l) => [
            $l->id,
            $l->created_at?->format('Y-m-d H:i:s') ?? '',
            $l->token_name ?? 'Unauthenticated',
            $l->method,
            $l->tool_name ?? '',
            $l->scope ?? '',
            strtoupper($l->status),
            $l->http_status,
            $l->duration_ms . ' ms',
            $l->ip_address ?? '',
            $l->error_message ?? '',
        ]);

        return CsvExporter::download(
            'mcp-audit-logs-' . now()->format('Y-m-d') . '.csv',
            ['ID', 'Timestamp', 'Token', 'Method', 'Tool', 'Scope', 'Status', 'HTTP', 'Duration', 'IP', 'Error'],
            $rows
        );
    }
}
