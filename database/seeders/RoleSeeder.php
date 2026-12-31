<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\Permissions;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $modules = [
            'dashboard',
            'user_management',
            'notification_management',
            'notification_send_manually',
            'role_management',
            'setting_management',
            'activity_management',
            'category_management',
            'product_management',
            'review_management',
            'configuration_management',
            'courier_management',
            'storefront_promo_management',
            'order_management',
            'sales_platform_management',
            'external_sale_management',
            'customer_management',
            'product_list_management',
            'search_tracking_management',
            'variation_management',
            'finance_management',
            'mcp_management',
            'superadmin_management',
        ];

        foreach ($modules as $module) {
            Permission::firstOrCreate(['name' => $module]);
        }

        $permissions = Permissions::$modules;

        foreach ($permissions as $permission => $actions) {
            foreach ($actions as $action) {
                $permissionName = "{$action}_" . str_replace(' ', '_', strtolower($permission));
                Permission::firstOrCreate(['name' => $permissionName]);
            }
        }

        $adminPermissions = [
            'dashboard',
            'view_dashboard',
            'user_management',
            'view_user_management',
            'create_user_management',
            'update_user_management',
            'delete_user_management',
            'restore_user_management',
            'reset_password_user_management',
            'notification_management',
            'view_notification_management',
            'manual_notification_management',
            'logs_notification_management',
            'resend_notification_management',
            'role_management',
            'view_role_management',
            'create_role_management',
            'update_role_management',
            'setting_management',
            'activity_management',
            'category_management',
            'view_category_management',
            'create_category_management',
            'update_category_management',
            'delete_category_management',
            'product_management',
            'view_product_management',
            'create_product_management',
            'update_product_management',
            'delete_product_management',
            'configuration_management',
            'view_configuration_management',
            'create_configuration_management',
            'update_configuration_management',
            'delete_configuration_management',
            'order_management',
            'view_order_management',
            'update_order_management',
            'delete_order_management',
            'customer_management',
            'view_customer_management',
            'block_customer_management',
            'product_list_management',
            'view_product_list_management',
            'create_product_list_management',
            'update_product_list_management',
            'delete_product_list_management',
            'search_tracking_management',
            'view_search_tracking_management',
            'variation_management',
            'view_variation_management',
            'create_variation_management',
            'update_variation_management',
            'delete_variation_management',
            'finance_management',
            'view_finance_management',
            'export_finance_management',
            'mcp_management',
            'view_mcp_management',
            'update_mcp_management',
            'sales_platform_management',
            'view_sales_platform_management',
            'create_sales_platform_management',
            'update_sales_platform_management',
            'delete_sales_platform_management',
            'external_sale_management',
            'view_external_sale_management',
            'create_external_sale_management',
            'update_external_sale_management',
            'delete_external_sale_management',
            'report_external_sale_management',
            'export_external_sale_management',
            'storefront_promo_management',
            'view_storefront_promo_management',
            'create_storefront_promo_management',
            'update_storefront_promo_management',
            'delete_storefront_promo_management',
            'courier_management',
            'view_courier_management',
            'create_courier_management',
            'update_courier_management',
            'delete_courier_management',
            'review_management',
            'view_review_management',
            'reply_review_management',
            'delete_review_management',
        ];

        $userPermissions = [
            'dashboard',
            'notification_management'
        ];

        $superAdminRole = Role::firstOrCreate(['name' => 'superadmin']);
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $userRole = Role::firstOrCreate(['name' => 'user']);

        $superAdminRole->syncPermissions(Permission::where('guard_name', 'web')->get());
        $adminRole->syncPermissions($adminPermissions);
        $userRole->syncPermissions($userPermissions);

        echo "Roles and permissions seeded successfully.\n";
    }
}
