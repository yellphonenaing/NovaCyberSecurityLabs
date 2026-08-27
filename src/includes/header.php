<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$currentUser = get_current_user_data();
$cartCount = get_cart_count();
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' - ' . APP_NAME : APP_NAME ?></title>
    <!-- Local Tailwind CSS -->
    <script src="/assets/js/tailwindcss.js"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#f0fdf4',
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                            900: '#064e3b'
                        },
                        darkbg: '#0f172a',
                        cardbg: '#1e293b'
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
        .glass-header {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }
        .glass-card {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
    </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex flex-col antialiased selection:bg-emerald-500 selection:text-white">

    <!-- Top Security Lab Notice Bar -->
    <div class="bg-gradient-to-r from-emerald-900/60 via-slate-900 to-indigo-900/60 border-b border-white/10 py-1.5 px-4 text-xs font-mono text-slate-300 flex justify-between items-center shadow-inner">
        <div class="flex items-center gap-2">
            <span class="inline-block w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
            <span class="font-semibold text-emerald-400">LAB ENVIRONMENT:</span>
            <span>NovaShop Web Application Security Testing Suite</span>
        </div>
        <div class="hidden md:flex items-center gap-4 text-slate-400">
            <a href="/admin/" class="text-indigo-400 hover:text-indigo-300 transition-colors flex items-center gap-1 font-semibold">
                <i class="fa-solid fa-user-shield text-xs"></i> Admin Portal
            </a>
        </div>

    </div>

    <!-- Navigation Header -->
    <header class="sticky top-0 z-50 glass-header border-b border-slate-800 transition-all">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                <!-- Logo -->
                <a href="/index.php" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-500 to-indigo-600 flex items-center justify-center shadow-lg shadow-emerald-500/20 group-hover:scale-105 transition-transform">
                        <i class="fa-solid fa-shield-halved text-white text-lg"></i>
                    </div>
                    <div>
                        <span class="font-extrabold text-xl tracking-tight bg-gradient-to-r from-white via-slate-100 to-slate-400 bg-clip-text text-transparent">Nova<span class="text-emerald-400">Shop</span></span>
                        <span class="block text-[10px] font-mono tracking-widest text-slate-400 uppercase">SecLab Edition</span>
                    </div>
                </a>

                <!-- Search Bar -->
                <form action="/index.php" method="GET" class="hidden md:flex items-center flex-1 max-w-md mx-8">
                    <div class="relative w-full">
                        <input type="text" name="search" value="<?= sanitize($_GET['search'] ?? '') ?>" placeholder="Search gear, tools, hardware..." class="w-full bg-slate-900/80 border border-slate-700/80 rounded-xl pl-10 pr-4 py-2 text-sm text-slate-200 placeholder-slate-500 focus:outline-none focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition-all">
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-3 text-slate-500 text-xs"></i>
                    </div>
                </form>

                <!-- Navigation Actions -->
                <div class="flex items-center gap-4 sm:gap-6">
                    <!-- Navigation Links -->
                    <a href="/index.php" class="text-sm font-medium text-slate-300 hover:text-white transition-colors">Catalog</a>
                    <a href="/form.php?page=feedback.php" class="text-sm font-medium text-slate-300 hover:text-white transition-colors flex items-center gap-1.5"><i class="fa-solid fa-comments text-emerald-400 text-xs"></i> Feedback</a>
                    <a href="/bot_simulator.php" class="text-sm font-medium text-slate-300 hover:text-white transition-colors flex items-center gap-1.5"><i class="fa-solid fa-robot text-indigo-400 text-xs"></i> Bot Simulator</a>



                    <!-- Shopping Cart Button -->
                    <a href="/cart.php" class="relative p-2.5 rounded-xl bg-slate-900 border border-slate-800 hover:border-slate-700 text-slate-300 hover:text-white transition-all group">
                        <i class="fa-solid fa-cart-shopping text-base group-hover:scale-110 transition-transform"></i>
                        <?php if ($cartCount > 0): ?>
                            <span class="absolute -top-2 -right-2 bg-emerald-500 text-slate-950 font-bold text-xs w-5 h-5 rounded-full flex items-center justify-center shadow-lg shadow-emerald-500/40 animate-pulse">
                                <?= $cartCount ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <?php if ($currentUser): ?>
                        <!-- User Wallet Pill -->
                        <a href="/wallet.php" class="hidden sm:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-emerald-950/60 border border-emerald-800/80 text-emerald-300 text-xs font-semibold hover:bg-emerald-900/60 transition-all">
                            <i class="fa-solid fa-wallet text-emerald-400"></i>
                            <span><?= format_price($currentUser['wallet_balance']) ?></span>
                        </a>

                        <!-- User Profile Menu -->
                        <div class="relative group">
                            <button class="flex items-center gap-2.5 p-1 rounded-full border border-slate-700 hover:border-emerald-500 transition-all">
                                <img src="/uploads/avatars/<?= sanitize($currentUser['avatar']) ?>" 
                                     onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($currentUser['full_name']) ?>&background=0D9488&color=fff';" 
                                     alt="Avatar" class="w-8 h-8 rounded-full object-cover">
                                <span class="hidden md:inline font-medium text-sm text-slate-200 pr-1"><?= sanitize($currentUser['username']) ?></span>
                                <i class="fa-solid fa-chevron-down text-xs text-slate-400 pr-2"></i>
                            </button>

                            <!-- Dropdown Menu -->
                            <div class="absolute right-0 top-full pt-2 w-56 glass-card rounded-2xl shadow-2xl py-2 hidden group-hover:block transition-all border border-slate-800 z-50">
                                <div class="px-4 py-3 border-b border-slate-800">
                                    <p class="text-sm font-semibold text-white"><?= sanitize($currentUser['full_name']) ?></p>
                                    <p class="text-xs text-slate-400 truncate"><?= sanitize($currentUser['email']) ?></p>
                                </div>
                                <a href="/view_profile.php?id=<?= $currentUser['id'] ?>" class="flex items-center gap-3 px-4 py-2 text-sm text-slate-300 hover:bg-slate-800/80 hover:text-white transition-colors">
                                    <i class="fa-solid fa-eye w-4 text-emerald-400"></i> View Public Profile
                                </a>
                                <a href="/profile.php" class="flex items-center gap-3 px-4 py-2 text-sm text-slate-300 hover:bg-slate-800/80 hover:text-white transition-colors">
                                    <i class="fa-solid fa-user-circle w-4 text-emerald-400"></i> Profile Settings
                                </a>

                                <a href="/wallet.php" class="flex items-center gap-3 px-4 py-2 text-sm text-slate-300 hover:bg-slate-800/80 hover:text-white transition-colors">
                                    <i class="fa-solid fa-wallet w-4 text-emerald-400"></i> My Wallet
                                </a>
                                <a href="/orders.php" class="flex items-center gap-3 px-4 py-2 text-sm text-slate-300 hover:bg-slate-800/80 hover:text-white transition-colors">
                                    <i class="fa-solid fa-box w-4 text-emerald-400"></i> Order History
                                </a>
                                <div class="border-t border-slate-800 my-1"></div>
                                <a href="/logout.php" class="flex items-center gap-3 px-4 py-2 text-sm text-rose-400 hover:bg-rose-950/30 transition-colors">
                                    <i class="fa-solid fa-right-from-bracket w-4"></i> Sign Out
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Auth Links -->
                        <div class="flex items-center gap-3">
                            <a href="/login.php" class="text-sm font-medium text-slate-300 hover:text-white transition-colors px-3 py-2">Sign In</a>
                            <a href="/register.php" class="text-sm font-semibold px-4 py-2 rounded-xl bg-gradient-to-r from-emerald-500 to-indigo-600 hover:from-emerald-400 hover:to-indigo-500 text-white shadow-lg shadow-emerald-500/20 transition-all hover:scale-105">Register</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <?php display_flash_messages(); ?>
