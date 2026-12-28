<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('system_plans')) {
            Schema::table('system_plans', function (Blueprint $table) {
                if (! Schema::hasColumn('system_plans', 'mcp_allowed_scopes')) {
                    $table->json('mcp_allowed_scopes')->nullable()->after('feature_flags');
                }
                if (! Schema::hasColumn('system_plans', 'mcp_client_scopes')) {
                    $table->json('mcp_client_scopes')->nullable()->after('mcp_allowed_scopes');
                }
            });

            // Initialize MCP defaults on existing plan row (MCP disabled by default until Super Admin enables it).
            $defaultScopes = json_encode(['orders' => true, 'finance' => true, 'inventory' => true]);
            $plans = DB::table('system_plans')->get();
            foreach ($plans as $plan) {
                $flags = json_decode((string) $plan->feature_flags, true);
                if (! is_array($flags)) {
                    $flags = [];
                }
                if (! array_key_exists('mcp', $flags)) {
                    $flags['mcp'] = false;
                }
                DB::table('system_plans')->where('id', $plan->id)->update([
                    'feature_flags' => json_encode($flags),
                    'mcp_allowed_scopes' => $plan->mcp_allowed_scopes ?: $defaultScopes,
                    'mcp_client_scopes' => $plan->mcp_client_scopes ?: $defaultScopes,
                ]);
            }
        }

        if (! Schema::hasTable('mcp_tokens')) {
            Schema::create('mcp_tokens', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('token_prefix', 24);
                $table->string('token_hash', 64)->unique();
                $table->json('scopes');
                $table->unsignedInteger('rate_limit_per_minute')->default(60);
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->string('last_used_ip', 45)->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('mcp_audit_logs')) {
            Schema::create('mcp_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('mcp_token_id')->nullable()->constrained('mcp_tokens')->nullOnDelete();
                $table->string('token_name', 120)->nullable();
                $table->string('method', 64);
                $table->string('tool_name', 80)->nullable();
                $table->string('scope', 32)->nullable();
                $table->string('status', 24)->default('ok');
                $table->unsignedSmallInteger('http_status')->default(200);
                $table->string('ip_address', 45)->nullable();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->string('error_message', 500)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['created_at', 'status']);
            });
        }

        // Seed MCP management permissions (strictly permission-based, zero role IDs).
        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $mcpPerms = [];
            foreach (['mcp_management', 'view_mcp_management', 'update_mcp_management'] as $perm) {
                $mcpPerms[] = Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            }

            // Grant to superadmin and any role that already has setting_management.
            $roles = Role::where('guard_name', 'web')->get();
            foreach ($roles as $role) {
                if ($role->name === 'superadmin' || $role->hasPermissionTo('setting_management')) {
                    $role->givePermissionTo($mcpPerms);
                }
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_audit_logs');
        Schema::dropIfExists('mcp_tokens');

        if (Schema::hasTable('system_plans')) {
            Schema::table('system_plans', function (Blueprint $table) {
                if (Schema::hasColumn('system_plans', 'mcp_client_scopes')) {
                    $table->dropColumn('mcp_client_scopes');
                }
                if (Schema::hasColumn('system_plans', 'mcp_allowed_scopes')) {
                    $table->dropColumn('mcp_allowed_scopes');
                }
            });
        }
    }
};
