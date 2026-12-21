<?php

return [

    /*
    |--------------------------------------------------------------------------
    | URL prefix
    |--------------------------------------------------------------------------
    |
    | Every web route is registered under this prefix. Leave it empty when
    | Apache already serves the application from /public. Set it when the
    | same build must live on an extra path segment.
    |
    */

    'base_path' => trim((string) env('APP_BASE_PATH', ''), '/'),

    'currency' => 'GHS',

    'timezone' => 'Africa/Accra',

    'permissions' => [
        'dashboard.view' => ['owner', 'manager', 'cashier'],
        'pos.access' => ['owner', 'manager', 'cashier'],
        'products.view' => ['owner', 'manager', 'cashier'],
        'products.manage' => ['owner', 'manager'],
        'inventory.view' => ['owner', 'manager', 'cashier'],
        'inventory.manage' => ['owner', 'manager'],
        'customers.view' => ['owner', 'manager', 'cashier'],
        'customers.manage' => ['owner', 'manager'],
        'expenses.manage' => ['owner', 'manager'],
        'staff.view' => ['owner', 'manager'],
        'staff.manage' => ['owner', 'manager'],
        'reports.view' => ['owner', 'manager'],
        'transfers.manage' => ['owner', 'manager'],
        'weekly.view' => ['owner', 'manager'],
        'profit.view' => ['owner', 'manager'],
        'cash.manage' => ['owner', 'manager'],
        'insights.view' => ['owner', 'manager'],
        'momo.manage' => ['owner', 'manager'],
        'imei.view' => ['owner', 'manager', 'cashier'],
        'suppliers.view' => ['owner', 'manager'],
        'suppliers.manage' => ['owner', 'manager'],
        'dealers.view' => ['owner', 'manager', 'cashier'],
        'dealers.manage' => ['owner', 'manager'],
        'activity.view' => ['owner', 'manager'],
        'settings.manage' => ['owner'],
        'guide.view' => ['owner', 'manager', 'cashier'],
    ],

    'nav' => [
        ['label' => 'Dashboard', 'route' => 'dashboard', 'active' => 'dashboard', 'permission' => 'dashboard.view', 'icon' => 'home'],
        ['label' => 'POS', 'route' => 'pos.index', 'active' => 'pos.*|sales.*', 'permission' => 'pos.access', 'icon' => 'cart'],
        ['label' => 'Products', 'route' => 'products.index', 'active' => 'products.*', 'permission' => 'products.view', 'icon' => 'cube'],
        ['label' => 'Inventory', 'route' => 'inventory.index', 'active' => 'inventory.index|inventory.movements|inventory.units|inventory.export|inventory.import|inventory.import.*|inventory.stock-in|inventory.stock-in.*|inventory.adjust|inventory.adjust.*', 'permission' => 'inventory.view', 'icon' => 'archive'],
        ['label' => 'Purchases', 'route' => 'inventory.purchases', 'active' => 'inventory.purchases|inventory.purchases.*|purchases.*', 'permission' => 'inventory.view', 'icon' => 'bag'],
        ['label' => 'Suppliers', 'route' => 'suppliers.index', 'active' => 'suppliers.*', 'permission' => 'suppliers.view', 'icon' => 'warehouse'],
        ['label' => 'Customers', 'route' => 'customers.index', 'active' => 'customers.*', 'permission' => 'customers.view', 'icon' => 'users'],
        ['label' => 'Expenses', 'route' => 'expenses.index', 'active' => 'expenses.*', 'permission' => 'expenses.manage', 'icon' => 'receipt'],
        ['label' => 'Staff', 'route' => 'staff.index', 'active' => 'staff.*', 'permission' => 'staff.view', 'icon' => 'badge'],
        ['label' => 'Reports', 'route' => 'reports.index', 'active' => 'reports.*', 'permission' => 'reports.view', 'icon' => 'chart'],
        ['label' => 'Stock transfer', 'route' => 'transfers.index', 'active' => 'transfers.*', 'permission' => 'transfers.manage', 'icon' => 'truck'],
        ['label' => 'Weekly Report', 'route' => 'weekly.index', 'active' => 'weekly.*', 'permission' => 'weekly.view', 'icon' => 'calendar'],
        ['label' => 'Profit Summary', 'route' => 'profit.index', 'active' => 'profit.*', 'permission' => 'profit.view', 'icon' => 'trending'],
        ['label' => 'Momo & Cash', 'route' => 'cash.index', 'active' => 'cash.*', 'permission' => 'cash.manage', 'icon' => 'wallet'],
        ['label' => 'AI Insights', 'route' => 'insights.index', 'active' => 'insights.*', 'permission' => 'insights.view', 'icon' => 'spark'],
        ['label' => 'Momo Sales', 'route' => 'momo.index', 'active' => 'momo.*', 'permission' => 'momo.manage', 'icon' => 'phone'],
        ['label' => 'IMEI Lookup', 'route' => 'imei.index', 'active' => 'imei.*', 'permission' => 'imei.view', 'icon' => 'search'],
        ['label' => 'Dealers', 'route' => 'dealers.index', 'active' => 'dealers.*', 'permission' => 'dealers.view', 'icon' => 'store'],
        ['label' => 'Activity', 'route' => 'activity.index', 'active' => 'activity.*', 'permission' => 'activity.view', 'icon' => 'clock'],
        ['label' => 'Settings', 'route' => 'settings.edit', 'active' => 'settings.*|branches.*', 'permission' => 'settings.manage', 'icon' => 'cog'],
        ['label' => 'Guide', 'route' => 'guide', 'active' => 'guide', 'permission' => 'guide.view', 'icon' => 'book'],
    ],

];
