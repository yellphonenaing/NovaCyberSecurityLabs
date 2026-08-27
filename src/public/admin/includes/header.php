<?php
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/functions.php';

$currentAdmin = get_current_admin_data();
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($adminPageTitle) ? sanitize($adminPageTitle) . ' - Admin Panel' : 'Admin Panel - NovaShop' ?></title>
    <!-- Local Tailwind CSS -->
    <script src="/assets/js/tailwindcss.js"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            500: '#6366f1',
                            600: '#4f46e5'
                        }
                    }
                }
            }
        }
    </script>
    <!-- Local FontAwesome CSS -->
    <link rel="stylesheet" href="/assets/css/fontawesome.min.css">
    <!-- Local Fonts CSS -->
    <link rel="stylesheet" href="/assets/css/fonts.css">

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col antialiased">

    <!-- Top Admin Bar -->
    <header class="bg-slate-900 border-b border-slate-800 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="/admin/index.php" class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center text-white font-bold">
                        <i class="fa-solid fa-user-shield text-sm"></i>
                    </div>
                    <span class="font-extrabold text-base text-white">Nova<span class="text-indigo-400">Admin</span></span>
                </a>
                <span class="px-2 py-0.5 rounded bg-indigo-950 border border-indigo-700 text-[10px] font-mono text-indigo-300 font-bold uppercase">
                    Control Panel
                </span>
            </div>

            <div class="flex items-center gap-4">
                <a href="/index.php" target="_blank" class="text-xs font-semibold text-slate-400 hover:text-white transition-colors flex items-center gap-1.5">
                    <i class="fa-solid fa-store text-emerald-400"></i> Storefront <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                </a>
                <div class="h-4 w-px bg-slate-800"></div>
                <div class="flex items-center gap-2">
                    <span class="text-xs text-slate-300 font-bold hidden sm:inline"><?= sanitize($currentAdmin['full_name'] ?? 'Admin') ?></span>
                    <a href="/admin/logout.php" class="text-xs text-rose-400 hover:underline font-semibold ml-2">
                        <i class="fa-solid fa-right-from-bracket"></i> Exit
                    </a>
                </div>
            </div>
        </div>
    </header>

    <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-grow flex flex-col md:flex-row gap-8">
        <!-- Sidebar Navigation -->
        <aside class="w-full md:w-64 flex-shrink-0">
            <nav class="bg-slate-900/90 border border-slate-800 rounded-2xl p-4 space-y-1.5 sticky top-24 shadow-xl">
                <div class="px-3 py-2 text-[10px] font-mono uppercase tracking-wider text-slate-500 font-bold">Main Dashboard</div>
                
                <a href="/admin/index.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all <?= ($_SERVER['PHP_SELF'] === '/admin/index.php') ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/25' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' ?>">
                    <i class="fa-solid fa-chart-line w-4 text-center"></i> Analytics Overview
                </a>

                <div class="pt-4 px-3 py-2 text-[10px] font-mono uppercase tracking-wider text-slate-500 font-bold">Catalog & Inventory</div>
                
                <a href="/admin/products.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all <?= (str_contains($_SERVER['PHP_SELF'], 'products.php')) ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/25' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' ?>">
                    <i class="fa-solid fa-box w-4 text-center"></i> Products Management
                </a>

                <a href="/admin/categories.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all <?= (str_contains($_SERVER['PHP_SELF'], 'categories.php')) ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/25' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' ?>">
                    <i class="fa-solid fa-tags w-4 text-center"></i> Product Categories
                </a>

                <a href="/admin/coupons.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all <?= (str_contains($_SERVER['PHP_SELF'], 'coupons.php')) ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/25' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' ?>">
                    <i class="fa-solid fa-ticket w-4 text-center"></i> Discount Coupons
                </a>

                <div class="pt-4 px-3 py-2 text-[10px] font-mono uppercase tracking-wider text-slate-500 font-bold">Customers & Sales</div>

                <a href="/admin/deposits.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all <?= (str_contains($_SERVER['PHP_SELF'], 'deposits.php')) ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/25' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' ?>">
                    <i class="fa-solid fa-file-invoice-dollar w-4 text-center"></i> Deposit Requests
                </a>

                <a href="/admin/orders.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all <?= (str_contains($_SERVER['PHP_SELF'], 'orders.php')) ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/25' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' ?>">
                    <i class="fa-solid fa-shopping-bag w-4 text-center"></i> Customer Orders
                </a>

                <a href="/admin/users.php" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs font-bold transition-all <?= (str_contains($_SERVER['PHP_SELF'], 'users.php')) ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/25' : 'text-slate-400 hover:text-white hover:bg-slate-800/80' ?>">
                    <i class="fa-solid fa-users w-4 text-center"></i> Users & Wallet Balances
                </a>

            </nav>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-grow min-w-0">
            <?php display_flash_messages(); ?>
