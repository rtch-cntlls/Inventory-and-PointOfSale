<?php

return [
    'routes' => [
        'login'            => ['path' => 'resources/views/pages/auth/login.php', 'auth' => false],
        'dashboard'        => ['path' => 'app/Controllers/DashboardController.php', 'auth' => true],
        'pos'              => ['path' => 'app/Controllers/PosController.php', 'auth' => true, 'roles' => ['admin', 'manager', 'cashier']],
        'sales'            => ['path' => 'app/Controllers/SalesController.php', 'auth' => true, 'roles' => ['admin', 'manager']],
        'inventory'        => ['path' => 'app/Controllers/InventoryController.php', 'auth' => true, 'roles' => ['admin', 'manager']],
        'inventory/create' => ['path' => 'app/Controllers/ProductController.php', 'auth' => true, 'roles' => ['admin', 'manager']],
        'category'         => ['path' => 'app/Controllers/CategoryController.php', 'auth' => true, 'roles' => ['admin', 'manager']],
        'debtors'          => ['path' => 'app/Controllers/DebtorsController.php', 'auth' => true, 'roles' => ['admin', 'manager']],
        'settings'         => ['path' => 'app/Controllers/SettingsController.php', 'auth' => true, 'roles' => ['admin', 'manager']],
        'logout'           => 'app/Controllers/LogoutController.php',
    ],
];
