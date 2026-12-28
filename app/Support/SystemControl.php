<?php

namespace App\Support;

use App\Models\Product;
use App\Models\SystemPlan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class SystemControl
{
    /**
     * System modules that the Super Admin can toggle on or off for this client deployment.
     */
    public const FEATURES = [
        'orders' => [
            'label' => 'Order Management',
            'description' => 'Orders listing, order processing, invoices, and status updates.',
            'icon' => 'bx-shopping-bag',
            'group' => 'Commerce',
        ],
        'external_sales' => [
            'label' => 'External Platform Sales',
            'description' => 'Configure external marketplaces (Amazon, Daraz, etc.), log off-site sales with automatic stock sync, and compare platform sales reports.',
            'icon' => 'bx-store',
            'group' => 'Commerce',
        ],
        'products' => [
            'label' => 'Product Management',
            'description' => 'Create, edit, price, and manage store products and stock.',
            'icon' => 'bx-package',
            'group' => 'Commerce',
        ],
        'reviews' => [
            'label' => 'Product Reviews & Comments',
            'description' => 'Customer star ratings, threaded comments & replies, and product-wise moderation.',
            'icon' => 'bx-comment-dots',
            'group' => 'Commerce',
        ],
        'couriers' => [
            'label' => 'Courier Services & Tracking',
            'description' => 'Configure courier partners and attach shipment tracking URLs & numbers to orders.',
            'icon' => 'bx-package',
            'group' => 'Commerce',
        ],
        'categories' => [
            'label' => 'Category Management',
            'description' => 'Organize catalog categories and storefront navigation.',
            'icon' => 'bxs-category',
            'group' => 'Commerce',
        ],
        'collections' => [
            'label' => 'Collections',
            'description' => 'Curated homepage product collections and ordering.',
            'icon' => 'bx-collection',
            'group' => 'Commerce',
        ],
        'variations' => [
            'label' => 'Variations & Options',
            'description' => 'Product sizes, grades, and variant pricing combinations.',
            'icon' => 'bxs-diamond',
            'group' => 'Commerce',
        ],
        'customers' => [
            'label' => 'Customer Management',
            'description' => 'Customer directory, order histories, blocking, and approvals.',
            'icon' => 'bx-user-circle',
            'group' => 'Commerce',
        ],
        'finance' => [
            'label' => 'Finance (Spend & Income)',
            'description' => 'Purchase cost tracking, net profit analytics, and product financial reports.',
            'icon' => 'bx-wallet',
            'group' => 'Analytics & Growth',
        ],
        'notifications' => [
            'label' => 'Notifications & Broadcasts',
            'description' => 'Email & push campaigns, inbox notifications, and delivery/queue logs.',
            'icon' => 'bxs-bell',
            'group' => 'Analytics & Growth',
        ],
        'search_terms' => [
            'label' => 'Search Terms Tracking',
            'description' => 'Storefront search analytics and keyword export.',
            'icon' => 'bx-search-alt',
            'group' => 'Analytics & Growth',
        ],
        'configurations' => [
            'label' => 'Store Configurations & Currencies',
            'description' => 'Delivery zones, payment methods, multi-currency rates, and homepage banners.',
            'icon' => 'bxs-cog',
            'group' => 'System',
        ],
        'storefront_promos' => [
            'label' => 'Storefront Promos & Banners',
            'description' => 'Manage homepage hero slides, promo cards, and promotional banners with dimension validation.',
            'icon' => 'bx-images',
            'group' => 'Commerce',
        ],
        'users' => [
            'label' => 'Staff / User Management',
            'description' => 'Invite, manage, suspend, and restore staff accounts.',
            'icon' => 'bxs-group',
            'group' => 'System',
        ],
        'roles' => [
            'label' => 'Roles & Permissions',
            'description' => 'Create custom roles and adjust staff permission matrices.',
            'icon' => 'bx-shield-quarter',
            'group' => 'System',
        ],
        'activity_logs' => [
            'label' => 'Activity Logs',
            'description' => 'Audit trail of staff actions and system changes.',
            'icon' => 'bx-history',
            'group' => 'System',
        ],
        'csv_exports' => [
            'label' => 'CSV Exports',
            'description' => 'Download CSV spreadsheets from admin tables and reports.',
            'icon' => 'bx-download',
            'group' => 'System',
        ],
        'mcp' => [
            'label' => 'AI / LLM MCP Server (Read-Only)',
            'description' => 'Standard Model Context Protocol endpoint allowing external LLMs to read store Orders, Finance, and Product Stock with scoped Bearer tokens.',
            'icon' => 'bx-bot',
            'group' => 'AI & Integrations',
        ],
    ];

    /**
     * Read-only MCP scopes governed jointly by Super Admin (plan cap) and Client Admin (store preference).
     */
    public const MCP_SCOPES = [
        'orders' => [
            'label' => 'Orders (Read-Only)',
            'description' => 'Allows LLMs to list orders, inspect order details, and read status/payment summaries.',
            'icon' => 'bx-shopping-bag',
            'tools' => ['list_orders', 'get_order_details', 'get_order_summary'],
        ],
        'finance' => [
            'label' => 'Finance & Profit (Read-Only)',
            'description' => 'Allows LLMs to read total income, purchase spend (COGS), net profit, margins, and product financial breakdowns.',
            'icon' => 'bx-wallet',
            'tools' => ['get_finance_summary', 'get_product_finance_breakdown'],
        ],
        'inventory' => [
            'label' => 'Product Stock & Catalog (Read-Only)',
            'description' => 'Allows LLMs to read product pricing, live stock levels, variants, and low/out-of-stock alerts.',
            'icon' => 'bx-package',
            'tools' => ['list_products_stock', 'get_stock_alerts'],
        ],
    ];

    private ?SystemPlan $cachedPlan = null;

    private bool $loaded = false;

    public function plan(): SystemPlan
    {
        if (! $this->loaded) {
            $this->loaded = true;
            try {
                if (Schema::hasTable('system_plans')) {
                    $this->cachedPlan = SystemPlan::first();
                    if (! $this->cachedPlan) {
                        $this->cachedPlan = SystemPlan::create([
                            'plan_name' => 'Standard Plan',
                            'plan_price' => 0,
                            'billing_cycle' => 'monthly',
                            'cycle_start_date' => now()->startOfMonth()->toDateString(),
                            'cycle_end_date' => now()->endOfMonth()->toDateString(),
                            'feature_flags' => $this->defaultFeatureFlags(),
                            'payment_status' => 'paid',
                            'next_due_date' => now()->endOfMonth()->toDateString(),
                            'is_suspended' => false,
                        ]);
                    }
                }
            } catch (\Throwable) {
                $this->cachedPlan = null;
            }
        }

        if ($this->cachedPlan) {
            return $this->cachedPlan;
        }

        return new SystemPlan([
            'plan_name' => 'Standard Plan',
            'plan_price' => 0,
            'billing_cycle' => 'monthly',
            'cycle_start_date' => now()->startOfMonth(),
            'cycle_end_date' => now()->endOfMonth(),
            'feature_flags' => $this->defaultFeatureFlags(),
            'payment_status' => 'paid',
            'is_suspended' => false,
        ]);
    }

    public function refresh(): void
    {
        $this->cachedPlan = null;
        $this->loaded = false;
    }

    /**
     * @return array<string, bool>
     */
    public function defaultFeatureFlags(): array
    {
        $flags = array_fill_keys(array_keys(self::FEATURES), true);
        // MCP LLM Server starts disabled until Super Admin explicitly enables it on the client plan.
        $flags['mcp'] = false;

        return $flags;
    }

    /**
     * @return array<string, bool>
     */
    public function defaultMcpScopes(): array
    {
        return array_fill_keys(array_keys(self::MCP_SCOPES), true);
    }

    public function mcpEnabled(): bool
    {
        return ! $this->isSuspended() && $this->isFeatureEnabledRaw('mcp');
    }

    /**
     * Scopes allowed by Super Admin for this client deployment.
     *
     * @return array<string, bool>
     */
    public function superAdminMcpScopes(): array
    {
        $saved = $this->plan()->mcp_allowed_scopes;
        $scopes = $this->defaultMcpScopes();

        if (is_array($saved)) {
            foreach ($scopes as $key => $default) {
                if (array_key_exists($key, $saved)) {
                    $scopes[$key] = (bool) $saved[$key];
                }
            }
        }

        return $scopes;
    }

    /**
     * Scopes enabled by Client Admin (within what Super Admin permits).
     *
     * @return array<string, bool>
     */
    public function clientMcpScopes(): array
    {
        $saved = $this->plan()->mcp_client_scopes;
        $scopes = $this->defaultMcpScopes();

        if (is_array($saved)) {
            foreach ($scopes as $key => $default) {
                if (array_key_exists($key, $saved)) {
                    $scopes[$key] = (bool) $saved[$key];
                }
            }
        }

        return $scopes;
    }

    /**
     * Effective MCP scopes: Super Admin allowed ∩ Client Admin enabled (∩ Token scopes if provided).
     *
     * @return array<int, string>
     */
    public function effectiveMcpScopes(?\App\Models\McpToken $token = null): array
    {
        if (! $this->mcpEnabled()) {
            return [];
        }

        $super = $this->superAdminMcpScopes();
        $client = $this->clientMcpScopes();

        $allowed = [];
        foreach (array_keys(self::MCP_SCOPES) as $key) {
            if (($super[$key] ?? false) && ($client[$key] ?? false)) {
                if ($token === null || $token->hasScope($key)) {
                    $allowed[] = $key;
                }
            }
        }

        return $allowed;
    }

    /**
     * @return array<string, bool>
     */
    public function featureFlags(): array
    {
        $saved = $this->plan()->feature_flags;
        $flags = $this->defaultFeatureFlags();

        if (is_array($saved)) {
            foreach ($flags as $key => $default) {
                if (array_key_exists($key, $saved)) {
                    $flags[$key] = (bool) $saved[$key];
                }
            }
        }

        return $flags;
    }

    public function isSuperAdmin(?User $user = null): bool
    {
        $user = $user ?? Auth::user();
        if (! $user) {
            return false;
        }

        return $user->hasRole('superadmin') || $user->can('superadmin_management');
    }

    /**
     * Raw toggle value configured by Super Admin (ignores superadmin bypass).
     */
    public function isFeatureEnabledRaw(string $key): bool
    {
        $flags = $this->featureFlags();

        return $flags[$key] ?? true;
    }

    /**
     * Whether a feature is usable by the current (or given) user.
     * Super Admin always retains access so they can inspect or manage everything.
     */
    public function featureEnabled(string $key, ?User $user = null, bool $bypassForSuperAdmin = true): bool
    {
        if ($bypassForSuperAdmin && $this->isSuperAdmin($user)) {
            return true;
        }

        return $this->isFeatureEnabledRaw($key);
    }

    public function isSuspended(): bool
    {
        $plan = $this->plan();

        return (bool) $plan->is_suspended || $plan->payment_status === 'suspended';
    }

    /**
     * Active billing / quota window [startOfDay, endOfDay].
     * Uses Super Admin's configured start/end dates, falling back to current calendar month.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function cycleRange(): array
    {
        $plan = $this->plan();

        $start = $plan->cycle_start_date
            ? CarbonImmutable::parse($plan->cycle_start_date)->startOfDay()
            : CarbonImmutable::now()->startOfMonth()->startOfDay();

        $end = $plan->cycle_end_date
            ? CarbonImmutable::parse($plan->cycle_end_date)->endOfDay()
            : CarbonImmutable::now()->endOfMonth()->endOfDay();

        if ($end->lt($start)) {
            $end = $start->endOfMonth()->endOfDay();
        }

        return [$start, $end];
    }

    /**
     * Live usage statistics against the configured plan limits.
     * Excludes superadmin accounts from client user counts.
     *
     * @return array<string, mixed>
     */
    public function usage(): array
    {
        $plan = $this->plan();
        [$start, $end] = $this->cycleRange();

        $nonSuperUsers = User::query()->whereDoesntHave('roles', fn ($q) => $q->where('name', 'superadmin'));

        $usersTotal = (clone $nonSuperUsers)->count();
        $usersMonthly = (clone $nonSuperUsers)
            ->where('created_at', '>=', $start)
            ->where('created_at', '<=', $end)
            ->count();

        $productsTotal = Product::query()->count();
        $productsMonthly = Product::query()
            ->where('created_at', '>=', $start)
            ->where('created_at', '<=', $end)
            ->count();

        $pct = fn (int $used, ?int $limit) => ($limit !== null && $limit > 0)
            ? min(100, (int) round(($used / $limit) * 100))
            : null;

        return [
            'cycle_start' => $start,
            'cycle_end' => $end,
            'users_monthly' => $usersMonthly,
            'users_monthly_limit' => $plan->max_users_monthly,
            'users_monthly_pct' => $pct($usersMonthly, $plan->max_users_monthly),
            'users_total' => $usersTotal,
            'users_total_limit' => $plan->max_users_total,
            'users_total_pct' => $pct($usersTotal, $plan->max_users_total),
            'products_monthly' => $productsMonthly,
            'products_monthly_limit' => $plan->max_products_monthly,
            'products_monthly_pct' => $pct($productsMonthly, $plan->max_products_monthly),
            'products_total' => $productsTotal,
            'products_total_limit' => $plan->max_products_total,
            'products_total_pct' => $pct($productsTotal, $plan->max_products_total),
        ];
    }

    /**
     * Returns an error message if creating/registering a new user exceeds the plan quota, or null if allowed.
     */
    public function userQuotaError(?User $actor = null): ?string
    {
        if ($actor && $this->isSuperAdmin($actor)) {
            return null;
        }

        $plan = $this->plan();
        if ($plan->max_users_total === null && $plan->max_users_monthly === null) {
            return null;
        }

        $usage = $this->usage();

        if ($plan->max_users_total !== null && $usage['users_total'] >= $plan->max_users_total) {
            return "Total user registration limit ({$usage['users_total']}/{$plan->max_users_total}) has been reached for this plan. Please contact support to upgrade.";
        }

        if ($plan->max_users_monthly !== null && $usage['users_monthly'] >= $plan->max_users_monthly) {
            return "Monthly user registration limit ({$usage['users_monthly']}/{$plan->max_users_monthly}) for the current cycle has been reached. Please contact support to upgrade.";
        }

        return null;
    }

    /**
     * Returns an error message if adding a new product exceeds the plan quota, or null if allowed.
     */
    public function productQuotaError(?User $actor = null): ?string
    {
        if ($actor && $this->isSuperAdmin($actor)) {
            return null;
        }

        $plan = $this->plan();
        if ($plan->max_products_total === null && $plan->max_products_monthly === null) {
            return null;
        }

        $usage = $this->usage();

        if ($plan->max_products_total !== null && $usage['products_total'] >= $plan->max_products_total) {
            return "Total product limit ({$usage['products_total']}/{$plan->max_products_total}) has been reached for your current plan ({$plan->plan_name}). Please contact FiveNeurals to upgrade.";
        }

        if ($plan->max_products_monthly !== null && $usage['products_monthly'] >= $plan->max_products_monthly) {
            return "Monthly product limit ({$usage['products_monthly']}/{$plan->max_products_monthly}) for the current billing cycle has been reached. Please contact FiveNeurals to upgrade.";
        }

        return null;
    }
}
