<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Currency;
use App\Models\SystemPlan;
use App\Models\SystemPlanPayment;
use App\Support\CsvExporter;
use App\Support\SystemControl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuperAdminController extends Controller
{
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['plan', 'features', 'payments'], true)
            ? (string) $request->query('tab')
            : 'plan';

        $plan = systemControl()->plan();
        $usage = systemControl()->usage();
        $features = SystemControl::FEATURES;
        $featureFlags = systemControl()->featureFlags();
        $currency = Currency::base();

        $payments = $plan->exists
            ? $plan->payments()->with('recorder:id,name')->paginate(15)->withQueryString()
            : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 15);

        $totalCollected = $plan->exists
            ? (float) $plan->payments()->where('status', 'paid')->sum('amount')
            : 0.0;

        // Keep the feature keys: the form names each switch features[<key>].
        $groupedFeatures = collect($features)->groupBy('group', preserveKeys: true);

        return view('superadmin.index', [
            'tab' => $tab,
            'plan' => $plan,
            'usage' => $usage,
            'features' => $features,
            'groupedFeatures' => $groupedFeatures,
            'featureFlags' => $featureFlags,
            'mcpScopeDefinitions' => SystemControl::MCP_SCOPES,
            'superMcpScopes' => systemControl()->superAdminMcpScopes(),
            'clientMcpScopes' => systemControl()->clientMcpScopes(),
            'enabledCount' => count(array_filter($featureFlags)),
            'totalFeatures' => count($featureFlags),
            'payments' => $payments,
            'totalCollected' => $totalCollected,
            'currency' => $currency,
            'billingCycles' => SystemPlan::BILLING_CYCLES,
            'paymentStatuses' => SystemPlan::PAYMENT_STATUSES,
            'recordStatuses' => SystemPlanPayment::STATUSES,
            'paymentMethods' => SystemPlanPayment::METHODS,
        ]);
    }

    public function updatePlan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan_name' => ['required', 'string', 'max:120'],
            'plan_price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'billing_cycle' => ['required', Rule::in(array_keys(SystemPlan::BILLING_CYCLES))],
            'cycle_start_date' => ['required', 'date'],
            'cycle_end_date' => ['required', 'date', 'after_or_equal:cycle_start_date'],
            'max_users_monthly' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'max_users_total' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'max_products_monthly' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'max_products_total' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'is_suspended' => ['nullable', 'boolean'],
            'suspension_message' => ['nullable', 'string', 'max:1000'],
        ]);

        $plan = systemControl()->plan();
        $isSuspended = $request->boolean('is_suspended');

        $plan->fill([
            'plan_name' => $validated['plan_name'],
            'plan_price' => $validated['plan_price'],
            'billing_cycle' => $validated['billing_cycle'],
            'cycle_start_date' => $validated['cycle_start_date'],
            'cycle_end_date' => $validated['cycle_end_date'],
            'max_users_monthly' => $validated['max_users_monthly'] !== null && $validated['max_users_monthly'] !== '' ? (int) $validated['max_users_monthly'] : null,
            'max_users_total' => $validated['max_users_total'] !== null && $validated['max_users_total'] !== '' ? (int) $validated['max_users_total'] : null,
            'max_products_monthly' => $validated['max_products_monthly'] !== null && $validated['max_products_monthly'] !== '' ? (int) $validated['max_products_monthly'] : null,
            'max_products_total' => $validated['max_products_total'] !== null && $validated['max_products_total'] !== '' ? (int) $validated['max_products_total'] : null,
            'is_suspended' => $isSuspended,
            'suspension_message' => $validated['suspension_message'] ?? null,
            'updated_by' => Auth::id(),
        ]);

        if ($isSuspended) {
            $plan->payment_status = 'suspended';
        } elseif ($plan->payment_status === 'suspended') {
            $plan->payment_status = 'paid';
        }

        $plan->save();
        systemControl()->refresh();

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'updated',
            'model' => 'SystemPlan',
            'model_id' => $plan->id,
            'description' => "Updated plan '{$plan->plan_name}' quotas and cycle dates.",
        ]);

        return redirect()->route('superadmin.index', ['tab' => 'plan'])
            ->with('success', 'Plan limits and billing cycle dates were saved.');
    }

    public function updateFeatures(Request $request): RedirectResponse
    {
        $plan = systemControl()->plan();

        if ($request->boolean('enable_all')) {
            $flags = array_fill_keys(array_keys(SystemControl::FEATURES), true);
            $mcpAllowed = systemControl()->defaultMcpScopes();
        } else {
            $submitted = (array) $request->input('features', []);
            $flags = [];
            foreach (array_keys(SystemControl::FEATURES) as $key) {
                $flags[$key] = ! empty($submitted[$key]);
            }

            $submittedMcp = (array) $request->input('mcp_allowed_scopes', []);
            $mcpAllowed = [];
            foreach (array_keys(SystemControl::MCP_SCOPES) as $scopeKey) {
                $mcpAllowed[$scopeKey] = ! empty($submittedMcp[$scopeKey]);
            }
        }

        $plan->update([
            'feature_flags' => $flags,
            'mcp_allowed_scopes' => $mcpAllowed,
            'updated_by' => Auth::id(),
        ]);

        systemControl()->refresh();

        $enabled = count(array_filter($flags));
        $total = count($flags);

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'updated',
            'model' => 'SystemPlan',
            'model_id' => $plan->id,
            'description' => "Updated system feature toggles ({$enabled}/{$total} enabled) and MCP allowed scopes.",
        ]);

        return redirect()->route('superadmin.index', ['tab' => 'features'])
            ->with('success', "System features updated ({$enabled} of {$total} enabled).");
    }

    public function updatePaymentStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'payment_status' => ['required', Rule::in(array_keys(SystemPlan::PAYMENT_STATUSES))],
            'next_due_date' => ['nullable', 'date'],
            'payment_reference' => ['nullable', 'string', 'max:255'],
            'payment_notes' => ['nullable', 'string', 'max:1000'],
            'is_suspended' => ['nullable', 'boolean'],
            'suspension_message' => ['nullable', 'string', 'max:1000'],
        ]);

        $plan = systemControl()->plan();
        $suspended = $request->boolean('is_suspended') || $validated['payment_status'] === 'suspended';

        $plan->update([
            'payment_status' => $validated['payment_status'],
            'next_due_date' => $validated['next_due_date'] ?? $plan->next_due_date,
            'payment_reference' => $validated['payment_reference'] ?? null,
            'payment_notes' => $validated['payment_notes'] ?? null,
            'is_suspended' => $suspended,
            'suspension_message' => $validated['suspension_message'] ?? $plan->suspension_message,
            'updated_by' => Auth::id(),
        ]);

        systemControl()->refresh();

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'updated',
            'model' => 'SystemPlan',
            'model_id' => $plan->id,
            'description' => "Updated client payment status to '{$validated['payment_status']}'.",
        ]);

        return redirect()->route('superadmin.index', ['tab' => 'payments'])
            ->with('success', 'Client subscription payment status updated.');
    }

    public function storePayment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'paid_at' => ['required', 'date'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
            'status' => ['required', Rule::in(array_keys(SystemPlanPayment::STATUSES))],
            'payment_method' => ['nullable', 'string', 'max:64'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'sync_plan_cycle' => ['nullable', 'boolean'],
        ]);

        $plan = systemControl()->plan();
        $currency = Currency::base();

        $payment = SystemPlanPayment::create([
            'system_plan_id' => $plan->id,
            'amount' => $validated['amount'],
            'currency_code' => $currency->code,
            'period_start' => $validated['period_start'] ?? $plan->cycle_start_date,
            'period_end' => $validated['period_end'] ?? $plan->cycle_end_date,
            'paid_at' => $validated['paid_at'],
            'status' => $validated['status'],
            'payment_method' => $validated['payment_method'] ?? 'Bank Transfer',
            'reference' => $validated['reference'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'recorded_by' => Auth::id(),
        ]);

        $updates = [
            'updated_by' => Auth::id(),
        ];

        if ($validated['status'] === 'paid') {
            $updates['payment_status'] = 'paid';
            $updates['is_suspended'] = false;
            $updates['last_paid_at'] = $validated['paid_at'];
            $updates['last_paid_amount'] = $validated['amount'];
            $updates['payment_reference'] = $validated['reference'] ?? $plan->payment_reference;
        }

        if ($request->boolean('sync_plan_cycle') && ! empty($validated['period_start']) && ! empty($validated['period_end'])) {
            $updates['cycle_start_date'] = $validated['period_start'];
            $updates['cycle_end_date'] = $validated['period_end'];
            $updates['next_due_date'] = $validated['period_end'];
        }

        $plan->update($updates);
        systemControl()->refresh();

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'created',
            'model' => 'SystemPlanPayment',
            'model_id' => $payment->id,
            'description' => "Recorded client payment of {$currency->code} {$validated['amount']} ({$validated['status']}).",
        ]);

        return redirect()->route('superadmin.index', ['tab' => 'payments'])
            ->with('success', 'Client payment recorded successfully.');
    }

    public function deletePayment(SystemPlanPayment $payment): RedirectResponse
    {
        $id = $payment->id;
        $payment->delete();

        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => 'deleted',
            'model' => 'SystemPlanPayment',
            'model_id' => $id,
            'description' => "Deleted client payment record #{$id}.",
        ]);

        return redirect()->route('superadmin.index', ['tab' => 'payments'])
            ->with('success', 'Payment record removed.');
    }

    public function exportPayments(Request $request): StreamedResponse
    {
        $plan = systemControl()->plan();
        $rows = $plan->payments()->with('recorder:id,name')->get()->map(fn (SystemPlanPayment $p) => [
            $p->id,
            $p->paid_at?->format('Y-m-d') ?? '',
            $p->period_start?->format('Y-m-d') ?? '',
            $p->period_end?->format('Y-m-d') ?? '',
            $p->currency_code,
            number_format((float) $p->amount, 2, '.', ''),
            ucfirst($p->status),
            $p->payment_method ?? '',
            $p->reference ?? '',
            $p->recorder->name ?? 'Super Admin',
            $p->notes ?? '',
        ]);

        return CsvExporter::download(
            'client-system-payments-' . now()->format('Y-m-d') . '.csv',
            ['ID', 'Paid Date', 'Cycle Start', 'Cycle End', 'Currency', 'Amount', 'Status', 'Method', 'Reference', 'Recorded By', 'Notes'],
            $rows
        );
    }
}
