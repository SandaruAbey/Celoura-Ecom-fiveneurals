@push('title')
    AI / MCP Access
@endpush

@php
    $newToken = session('new_mcp_token');
    $newTokenName = session('new_mcp_token_name');
    $configSnippet = json_encode([
        'mcpServers' => [
            \Illuminate\Support\Str::slug(brand()->siteName(), '-') => [
                'url' => $endpointUrl,
                'headers' => [
                    'Authorization' => 'Bearer ' . ($newToken ?: 'YOUR_FN_MCP_TOKEN_HERE'),
                ],
            ],
        ],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
@endphp

<x-app-layout>

    <div class="adm-page">
        <header class="adm-page-head">
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h1 class="adm-page-title">AI / MCP Access</h1>
                    <span class="badge {{ $mcpEnabled ? 'bg-success' : 'bg-secondary' }}">
                        {{ $mcpEnabled ? 'MCP Active' : 'MCP Disabled' }}
                    </span>
                    <span class="badge bg-light text-dark">Read-Only · JSON-RPC 2.0</span>
                </div>
                <p class="adm-page-sub">
                    Connect external LLMs (Claude, Cursor, Antigravity, custom AI agents) to read your store's Orders, Finance, and Product Stock using scoped Bearer tokens.
                </p>
            </div>
            <div class="adm-page-actions">
                @if (systemControl()->featureEnabled('csv_exports'))
                    <a class="btn btn-secondary" href="{{ route('mcp.audit.export') }}">
                        <i class="bx bx-download me-1" aria-hidden="true"></i>Export Audit CSV
                    </a>
                @endif
                @if ($isSuper)
                    <a class="btn btn-secondary" href="{{ route('superadmin.index', ['tab' => 'features']) }}">
                        <i class="bx bx-shield-alt-2 me-1" aria-hidden="true"></i>Plan MCP Ceiling
                    </a>
                @endif
            </div>
        </header>

        @unless ($mcpRawEnabled)
            <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-2 mb-0" role="alert">
                <div>
                    <strong>MCP Server is currently turned OFF</strong> in Platform Control. All API requests to <code>{{ $endpointUrl }}</code> are blocked until enabled by Super Admin.
                </div>
                @if ($isSuper)
                    <a href="{{ route('superadmin.index', ['tab' => 'features']) }}" class="btn btn-sm btn-primary">Enable in Platform Control</a>
                @endif
            </div>
        @endunless

        {{-- One-time Plaintext Token Reveal Banner --}}
        @if ($newToken)
            <section class="card adm-panel" style="border-color: var(--ad-accent, #F26B1D); background: #FFFBF7;">
                <div class="d-flex align-items-start justify-content-between flex-wrap gap-3">
                    <div>
                        <h2 class="adm-panel-title mb-1">Copy your new MCP Bearer Token ({{ $newTokenName }})</h2>
                        <p class="adm-panel-note mt-0 mb-2">For security, this token is stored as a SHA-256 hash and will <strong>never be displayed again</strong>.</p>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm" onclick="copyTextValue('newMcpTokenVal', this)">
                        <i class="bx bx-copy me-1" aria-hidden="true"></i>Copy token
                    </button>
                </div>
                <input type="text" id="newMcpTokenVal" class="form-control font-monospace" value="{{ $newToken }}" readonly onclick="this.select()">
            </section>
        @endif

        <div class="adm-form-grid">
            <div class="adm-form-main">
                {{-- Client Admin Scope Control --}}
                <section class="card adm-panel">
                    <div class="adm-panel-head mb-3">
                        <div>
                            <h2 class="adm-panel-title">Allowed Read-Only Data Scopes</h2>
                            <p class="adm-panel-note mt-1 mb-0">
                                Choose which store data LLMs may read through MCP. Only scopes permitted by both your subscription plan (Super Admin) and your store settings below are exposed.
                            </p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('mcp.scopes.update') }}">
                        @csrf
                        <div class="adm-feature-grid mb-3">
                            @foreach ($scopeDefinitions as $scopeKey => $meta)
                                @php
                                    $superAllowed = $superScopes[$scopeKey] ?? false;
                                    $clientEnabled = $clientScopes[$scopeKey] ?? false;
                                    $effective = $superAllowed && $clientEnabled && $mcpEnabled;
                                @endphp
                                <label class="adm-feature-card {{ $superAllowed && $clientEnabled ? 'is-enabled' : 'is-disabled' }}" for="client_mcp_{{ $scopeKey }}">
                                    <div class="adm-feature-head">
                                        <span class="adm-feature-icon"><i class="bx {{ $meta['icon'] }}" aria-hidden="true"></i></span>
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="client_mcp_{{ $scopeKey }}"
                                                name="scopes[{{ $scopeKey }}]" value="1"
                                                @checked($superAllowed && $clientEnabled)
                                                @disabled(! $superAllowed || ! $canUpdate)>
                                        </div>
                                    </div>
                                    <div class="adm-feature-title d-flex align-items-center gap-2 flex-wrap">
                                        <span>{{ $meta['label'] }}</span>
                                        @if (! $superAllowed)
                                            <span class="badge bg-secondary">Locked by plan</span>
                                        @elseif ($effective)
                                            <span class="badge bg-success">Live</span>
                                        @endif
                                    </div>
                                    <div class="adm-feature-desc">{{ $meta['description'] }}</div>
                                    <div class="mt-1" style="font-size: 11.5px; color: #71717A;">
                                        Tools: <code>{{ implode(', ', $meta['tools']) }}</code>
                                    </div>
                                </label>
                            @endforeach
                        </div>

                        @if ($canUpdate)
                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bx bx-save me-1" aria-hidden="true"></i>Save MCP Scopes
                                </button>
                            </div>
                        @endif
                    </form>
                </section>

                {{-- API Tokens Table --}}
                <section class="card adm-panel">
                    <div class="adm-panel-head mb-3">
                        <div>
                            <h2 class="adm-panel-title">Scoped Bearer Tokens</h2>
                            <p class="adm-panel-note mt-1 mb-0">Tokens are SHA-256 hashed at rest, rate-limited per minute, and strictly read-only.</p>
                        </div>
                    </div>

                    @if ($tokens->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table adm-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Name / Prefix</th>
                                        <th>Scopes</th>
                                        <th>Limit</th>
                                        <th>Last Used</th>
                                        <th>Status</th>
                                        @if ($canUpdate)
                                            <th class="text-end"><span class="visually-hidden">Actions</span></th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($tokens as $tok)
                                        @php $active = $tok->isActive(); @endphp
                                        <tr>
                                            <td>
                                                <div class="fw-semibold">{{ $tok->name }}</div>
                                                <code style="font-size: 11.5px; color: #71717A;">{{ $tok->token_prefix }}</code>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-1">
                                                    @foreach ((array) $tok->scopes as $sc)
                                                        <span class="badge bg-light text-dark">{{ ucfirst($sc) }}</span>
                                                    @endforeach
                                                </div>
                                            </td>
                                            <td class="text-nowrap">{{ $tok->rate_limit_per_minute }}/min</td>
                                            <td class="text-nowrap">
                                                @if ($tok->last_used_at)
                                                    <div>{{ $tok->last_used_at->diffForHumans() }}</div>
                                                    <div class="adm-product-meta">{{ $tok->last_used_ip }}</div>
                                                @else
                                                    <span class="text-muted">Never</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($tok->revoked_at)
                                                    <span class="badge bg-danger">Revoked</span>
                                                @elseif ($tok->expires_at && $tok->expires_at->isPast())
                                                    <span class="badge bg-warning">Expired</span>
                                                @else
                                                    <span class="badge bg-success">Active</span>
                                                    @if ($tok->expires_at)
                                                        <div class="adm-product-meta">Exp {{ $tok->expires_at->format('j M Y') }}</div>
                                                    @endif
                                                @endif
                                            </td>
                                            @if ($canUpdate)
                                                <td class="text-end">
                                                    @if ($active)
                                                        <form method="POST" action="{{ route('mcp.tokens.revoke', $tok->id) }}" onsubmit="return confirm('Revoke token {{ $tok->name }} immediately?');" class="d-inline">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-outline-danger">Revoke</button>
                                                        </form>
                                                    @endif
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        {{ $tokens->links('pagination::bootstrap-5') }}
                    @else
                        <div class="adm-empty">
                            <i class="bx bx-key" aria-hidden="true"></i>
                            <p>No MCP API tokens issued yet. Create one on the right to connect your LLM client.</p>
                        </div>
                    @endif
                </section>

                {{-- Audit Log --}}
                <section class="card adm-panel">
                    <div class="adm-panel-head mb-3">
                        <div>
                            <h2 class="adm-panel-title">MCP Access Audit Log</h2>
                            <p class="adm-panel-note mt-1 mb-0">Every LLM handshake and read-only tool call is logged for security auditing.</p>
                        </div>
                    </div>

                    @if ($auditLogs->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table adm-table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Time</th>
                                        <th>Token</th>
                                        <th>Method / Tool</th>
                                        <th>Scope</th>
                                        <th>Status</th>
                                        <th class="text-end">Latency</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($auditLogs as $log)
                                        <tr>
                                            <td class="text-nowrap">{{ $log->created_at?->format('j M, g:i A') }}</td>
                                            <td>{{ $log->token_name ?? 'Unauthenticated' }}</td>
                                            <td>
                                                <code style="font-size: 12px;">{{ $log->tool_name ?: $log->method }}</code>
                                                @if ($log->error_message)
                                                    <div class="adm-product-meta text-danger">{{ $log->error_message }}</div>
                                                @endif
                                            </td>
                                            <td>{{ $log->scope ? ucfirst($log->scope) : '—' }}</td>
                                            <td>
                                                <span class="badge {{ $log->status === 'ok' ? 'bg-success' : ($log->status === 'rate_limited' ? 'bg-warning' : 'bg-danger') }}">
                                                    {{ strtoupper($log->status) }} ({{ $log->http_status }})
                                                </span>
                                            </td>
                                            <td class="text-end text-nowrap adm-num">{{ $log->duration_ms }} ms</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($auditLogs->hasPages())
                            <div class="adm-pager">
                                {{ $auditLogs->links('pagination::bootstrap-5') }}
                            </div>
                        @endif
                    @else
                        <div class="adm-empty">
                            <i class="bx bx-history" aria-hidden="true"></i>
                            <p>No MCP calls recorded yet.</p>
                        </div>
                    @endif
                </section>
            </div>

            {{-- Right Column: Issue New Token & Connection Snippet --}}
            <div class="adm-form-side">
                @if ($canUpdate)
                    <section class="card adm-panel">
                        <h2 class="adm-panel-title mb-1">Issue New MCP Token</h2>
                        <p class="adm-panel-note mt-0 mb-3">Create a dedicated read-only Bearer token per LLM client so you can revoke access independently.</p>

                        <form method="POST" action="{{ route('mcp.tokens.store') }}">
                            @csrf
                            <div class="mb-3">
                                <label class="form-label" for="mcpTokenName">Token Name *</label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror" id="mcpTokenName" name="name"
                                    value="{{ old('name') }}" required maxlength="120" placeholder="e.g., Claude Desktop Analytics">
                                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label d-block">Token Scopes *</label>
                                @foreach ($scopeDefinitions as $scopeKey => $meta)
                                    @php $allowed = $isSuper || ($superScopes[$scopeKey] ?? false); @endphp
                                    <div class="form-check mb-1">
                                        <input class="form-check-input" type="checkbox" id="tok_sc_{{ $scopeKey }}" name="scopes[]"
                                            value="{{ $scopeKey }}" @checked($allowed && in_array($scopeKey, (array) old('scopes', ['orders', 'finance', 'inventory']), true))
                                            @disabled(! $allowed)>
                                        <label class="form-check-label" for="tok_sc_{{ $scopeKey }}">
                                            {{ $meta['label'] }}
                                            @unless ($allowed)
                                                <span class="text-muted">(not in plan)</span>
                                            @endunless
                                        </label>
                                    </div>
                                @endforeach
                                @error('scopes') <div class="text-danger mt-1" style="font-size: 12.5px;">{{ $message }}</div> @enderror
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label" for="mcpRateLimit">Rate Limit / min</label>
                                    <input type="number" class="form-control" id="mcpRateLimit" name="rate_limit_per_minute"
                                        min="5" max="600" value="{{ old('rate_limit_per_minute', 60) }}">
                                </div>
                                <div class="col-6">
                                    <label class="form-label" for="mcpExpires">Expires (Optional)</label>
                                    <input type="date" class="form-control" id="mcpExpires" name="expires_at" value="{{ old('expires_at') }}">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bx bx-key me-1" aria-hidden="true"></i>Generate Token
                            </button>
                        </form>
                    </section>
                @endif

                <section class="card adm-panel">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                        <h2 class="adm-panel-title mb-0">LLM Client Setup</h2>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="copyTextValue('mcpConfigSnippet', this)">
                            <i class="bx bx-copy me-1" aria-hidden="true"></i>Copy
                        </button>
                    </div>
                    <p class="adm-panel-note mt-0 mb-2">Endpoint URL (Streamable HTTP / JSON-RPC 2.0):</p>
                    <input type="text" class="form-control font-monospace mb-3" style="font-size: 12px;" value="{{ $endpointUrl }}" readonly onclick="this.select()">

                    <label class="form-label" for="mcpConfigSnippet">MCP JSON Config (Claude / Cursor / Antigravity)</label>
                    <textarea id="mcpConfigSnippet" class="form-control font-monospace" rows="9" style="font-size: 11.5px;" readonly>{{ $configSnippet }}</textarea>
                </section>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function copyTextValue(elementId, btn) {
                const el = document.getElementById(elementId);
                if (!el) return;
                el.select();
                navigator.clipboard?.writeText(el.value);
                const original = btn.innerHTML;
                btn.innerHTML = '<i class="bx bx-check me-1"></i>Copied';
                setTimeout(() => { btn.innerHTML = original; }, 1800);
            }
        </script>
    @endpush
</x-app-layout>
