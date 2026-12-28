<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Permissions extends Model
{
    use HasFactory;

    protected $fillable = [];

    public static $modules = [
        'dashboard' => ['view'],
        'user_management' => ['view', 'create', 'update', 'delete', 'restore'],
        'notification_management' => ['view', 'manual', 'logs', 'resend'],
        'role_management' => ['view', 'create', 'update'],
        'setting_management' => [],
        'activity_management' => [],
        'category_management' => ['view', 'create', 'update', 'delete'],
        'product_management' => ['view', 'create', 'update', 'delete'],
        'review_management' => ['view', 'reply', 'delete'],
        'configuration_management' => ['view', 'create', 'update', 'delete'],
        'courier_management' => ['view', 'create', 'update', 'delete'],
        'storefront_promo_management' => ['view', 'create', 'update', 'delete'],
        'order_management' => ['view', 'update', 'delete'],
        'sales_platform_management' => ['view', 'create', 'update', 'delete'],
        'external_sale_management' => ['view', 'create', 'update', 'delete', 'report', 'export'],
        'customer_management' => ['view', 'block'],
        'product_list_management' => ['view', 'create', 'update', 'delete'],
        'search_tracking_management' => ['view'],
        'variation_management' => ['view', 'create', 'update', 'delete'],
        'finance_management' => ['view', 'export'],
        'mcp_management' => ['view', 'update'],
        'superadmin_management' => ['view', 'update'],
    ];


   
}
