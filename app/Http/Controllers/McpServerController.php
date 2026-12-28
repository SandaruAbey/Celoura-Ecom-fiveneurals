<?php

namespace App\Http\Controllers;

use App\Models\McpAuditLog;
use App\Models\McpToken;
use App\Services\McpServerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Standard Model Context Protocol (MCP) Streamable HTTP / JSON-RPC 2.0 endpoint.
 * Strictly read-only, authenticated via SHA-256 hashed Bearer tokens, rate-limited, and audited.
 */
class McpServerController extends Controller
{
    public function __construct(private readonly McpServerService $mcp) {}

    public function handle(Request $request): JsonResponse
    {
        $startedAt = microtime(true);
        $ip = $request->ip();

        // 1. Verify system active & MCP enabled by Super Admin.
        if (systemControl()->isSuspended()) {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $request->input('id'),
                'error' => ['code' => -32003, 'message' => 'Store subscription is currently suspended.'],
            ], 503);
        }

        if (! systemControl()->mcpEnabled()) {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $request->input('id'),
                'error' => ['code' => -32003, 'message' => 'MCP Server is disabled for this platform.'],
            ], 403);
        }

        // 2. Authenticate Bearer token (constant-time SHA-256 hash comparison).
        $token = McpToken::findValidByPlaintext($request->bearerToken());
        if (! $token) {
            $this->audit(null, null, 'auth', null, null, 'denied', 401, $ip, $startedAt, 'Invalid, expired, or revoked Bearer token.');

            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $request->input('id'),
                'error' => ['code' => -32001, 'message' => 'Unauthorized: valid Bearer MCP token required.'],
            ], 401, ['WWW-Authenticate' => 'Bearer realm="FiveNeurals MCP"']);
        }

        // 3. Per-token rate limiting.
        $rateKey = "mcp_token:{$token->id}";
        $limit = max(5, (int) $token->rate_limit_per_minute);
        if (RateLimiter::tooManyAttempts($rateKey, $limit)) {
            $retryAfter = RateLimiter::availableIn($rateKey);
            $this->audit($token, $token->name, (string) $request->input('method', 'unknown'), null, null, 'rate_limited', 429, $ip, $startedAt, 'Rate limit exceeded.');

            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $request->input('id'),
                'error' => ['code' => -32029, 'message' => "Rate limit exceeded. Retry in {$retryAfter} seconds."],
            ], 429, ['Retry-After' => (string) $retryAfter]);
        }
        RateLimiter::hit($rateKey, 60);

        $token->forceFill([
            'last_used_at' => now(),
            'last_used_ip' => $ip,
        ])->saveQuietly();

        // 4. Parse JSON-RPC 2.0 envelope.
        $payload = $request->all();
        $jsonrpc = $payload['jsonrpc'] ?? null;
        $id = $payload['id'] ?? null;
        $method = is_string($payload['method'] ?? null) ? $payload['method'] : '';
        $params = is_array($payload['params'] ?? null) ? $payload['params'] : [];

        if ($jsonrpc !== '2.0' || $method === '') {
            $this->audit($token, $token->name, $method ?: 'invalid', null, null, 'error', 400, $ip, $startedAt, 'Invalid JSON-RPC 2.0 request.');

            return $this->rpcError($id, -32600, 'Invalid Request: expected JSON-RPC 2.0 with method.', 400);
        }

        // 5. Dispatch MCP methods.
        if ($method === 'initialize') {
            $this->audit($token, $token->name, $method, null, null, 'ok', 200, $ip, $startedAt);

            return $this->rpcResult($id, [
                'protocolVersion' => McpServerService::PROTOCOL_VERSION,
                'capabilities' => [
                    'tools' => ['listChanged' => false],
                ],
                'serverInfo' => [
                    'name' => brand()->siteName() . ' Read-Only MCP',
                    'version' => McpServerService::SERVER_VERSION,
                    'readOnly' => true,
                    'enabledScopes' => systemControl()->effectiveMcpScopes($token),
                ],
            ]);
        }

        if ($method === 'notifications/initialized') {
            return response()->json(['jsonrpc' => '2.0', 'result' => new \stdClass()], 202);
        }

        if ($method === 'ping') {
            return $this->rpcResult($id, new \stdClass());
        }

        if ($method === 'tools/list') {
            $tools = $this->mcp->listAuthorizedTools($token);
            $this->audit($token, $token->name, $method, null, null, 'ok', 200, $ip, $startedAt);

            return $this->rpcResult($id, ['tools' => $tools]);
        }

        if ($method === 'tools/call') {
            $toolName = is_string($params['name'] ?? null) ? trim($params['name']) : '';
            $arguments = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

            if ($toolName === '') {
                $this->audit($token, $token->name, $method, null, null, 'error', 400, $ip, $startedAt, 'Missing tool name.');

                return $this->rpcError($id, -32602, 'Invalid params: tool name is required.', 400);
            }

            try {
                $result = $this->mcp->executeTool($token, $toolName, $arguments);
                $this->audit($token, $token->name, $method, $toolName, $result['scope'], 'ok', 200, $ip, $startedAt);

                return $this->rpcResult($id, [
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => json_encode($result['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
                        ],
                    ],
                    'structuredContent' => $result['data'],
                    'isError' => false,
                ]);
            } catch (InvalidArgumentException $e) {
                $this->audit($token, $token->name, $method, $toolName, null, 'error', 400, $ip, $startedAt, $e->getMessage());

                return $this->rpcError($id, -32602, $e->getMessage(), 400);
            } catch (RuntimeException $e) {
                $this->audit($token, $token->name, $method, $toolName, null, 'denied', 403, $ip, $startedAt, $e->getMessage());

                return $this->rpcError($id, -32003, $e->getMessage(), 403);
            } catch (Throwable $e) {
                report($e);
                $this->audit($token, $token->name, $method, $toolName, null, 'error', 500, $ip, $startedAt, 'Internal tool execution error.');

                return $this->rpcError($id, -32603, 'Internal error executing read-only tool.', 500);
            }
        }

        $this->audit($token, $token->name, $method, null, null, 'error', 404, $ip, $startedAt, "Method not found: {$method}");

        return $this->rpcError($id, -32601, "Method not found: {$method}", 404);
    }

    private function rpcResult(mixed $id, mixed $result): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'result' => $result,
        ], 200);
    }

    private function rpcError(mixed $id, int $code, string $message, int $httpStatus): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], $httpStatus);
    }

    private function audit(
        ?McpToken $token,
        ?string $tokenName,
        string $method,
        ?string $toolName,
        ?string $scope,
        string $status,
        int $httpStatus,
        ?string $ip,
        float $startedAt,
        ?string $errorMessage = null
    ): void {
        try {
            McpAuditLog::create([
                'mcp_token_id' => $token?->id,
                'token_name' => $tokenName,
                'method' => substr($method, 0, 64),
                'tool_name' => $toolName ? substr($toolName, 0, 80) : null,
                'scope' => $scope ? substr($scope, 0, 32) : null,
                'status' => $status,
                'http_status' => $httpStatus,
                'ip_address' => $ip,
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'error_message' => $errorMessage ? substr($errorMessage, 0, 500) : null,
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // Never fail an MCP response due to audit write failure.
        }
    }
}
