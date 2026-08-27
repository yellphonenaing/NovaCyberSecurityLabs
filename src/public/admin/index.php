<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin();

$db = getDB();

// 1. Total Revenue
$revStmt = $db->query("SELECT SUM(total_amount) FROM orders WHERE payment_status = 'paid'");
$totalRevenue = (float)($revStmt->fetchColumn() ?: 0.0);

// 2. Total Orders
$ordStmt = $db->query("SELECT COUNT(*) FROM orders");
$totalOrders = (int)$ordStmt->fetchColumn();

// 3. Registered Users
$usrStmt = $db->query("SELECT COUNT(*) FROM users");
$totalUsers = (int)$usrStmt->fetchColumn();

// 4. Products Count & Low Stock
$prdStmt = $db->query("SELECT COUNT(*) FROM products");
$totalProducts = (int)$prdStmt->fetchColumn();

$lowStockStmt = $db->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.stock <= 5 ORDER BY p.stock ASC");
$lowStockProducts = $lowStockStmt->fetchAll();

// 5. Recent Orders
$recentOrdersStmt = $db->query("SELECT o.*, u.full_name, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5");
$recentOrders = $recentOrdersStmt->fetchAll();

$adminPageTitle = "Dashboard & Analytics";
require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-8 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-extrabold text-white tracking-tight">System Dashboard</h1>
        <p class="text-xs text-slate-400 mt-1">Real-time e-commerce analytics, inventory tracking & sales overview</p>
    </div>
    <div class="hidden sm:block text-xs font-mono text-slate-400 bg-slate-900 border border-slate-800 px-3 py-2 rounded-xl">
        <i class="fa-solid fa-clock text-indigo-400 mr-1"></i> System Time: <?= date('Y-m-d H:i T') ?>
    </div>
</div>

<!-- Stat Cards Grid -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
    <!-- Revenue -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-5 shadow-lg flex items-center justify-between">
        <div>
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Total Sales</span>
            <span class="text-2xl font-extrabold text-white font-mono mt-1 block"><?= format_price($totalRevenue) ?></span>
        </div>
        <div class="w-12 h-12 rounded-xl bg-emerald-950/80 border border-emerald-700/60 text-emerald-400 flex items-center justify-center text-xl">
            <i class="fa-solid fa-sack-dollar"></i>
        </div>
    </div>

    <!-- Orders -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-5 shadow-lg flex items-center justify-between">
        <div>
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Total Orders</span>
            <span class="text-2xl font-extrabold text-white font-mono mt-1 block"><?= $totalOrders ?></span>
        </div>
        <div class="w-12 h-12 rounded-xl bg-indigo-950/80 border border-indigo-700/60 text-indigo-400 flex items-center justify-center text-xl">
            <i class="fa-solid fa-cart-shopping"></i>
        </div>
    </div>

    <!-- Customers -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-5 shadow-lg flex items-center justify-between">
        <div>
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Registered Users</span>
            <span class="text-2xl font-extrabold text-white font-mono mt-1 block"><?= $totalUsers ?></span>
        </div>
        <div class="w-12 h-12 rounded-xl bg-sky-950/80 border border-sky-700/60 text-sky-400 flex items-center justify-center text-xl">
            <i class="fa-solid fa-users"></i>
        </div>
    </div>

    <!-- Products & Low Stock Alert -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-5 shadow-lg flex items-center justify-between">
        <div>
            <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Products Active</span>
            <span class="text-2xl font-extrabold text-white font-mono mt-1 block"><?= $totalProducts ?></span>
        </div>
        <div class="w-12 h-12 rounded-xl bg-amber-950/80 border border-amber-700/60 text-amber-400 flex items-center justify-center text-xl">
            <i class="fa-solid fa-box-open"></i>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Recent Customer Orders -->
    <div class="lg:col-span-2 bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-base font-bold text-white flex items-center gap-2">
                <i class="fa-solid fa-receipt text-indigo-400"></i> Recent Customer Orders
            </h3>
            <a href="/admin/orders.php" class="text-xs text-indigo-400 hover:underline font-semibold">View All</a>
        </div>

        <?php if (empty($recentOrders)): ?>
            <p class="text-xs text-slate-500 py-6 text-center">No orders recorded yet.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-slate-950 text-slate-400 font-mono uppercase border-b border-slate-800">
                        <tr>
                            <th class="px-3 py-2.5">Order #</th>
                            <th class="px-3 py-2.5">Customer</th>
                            <th class="px-3 py-2.5">Amount</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-3 py-2.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        <?php foreach ($recentOrders as $ro): ?>
                            <tr class="hover:bg-slate-800/30 transition-colors">
                                <td class="px-3 py-3 font-mono font-bold text-white"><?= sanitize($ro['order_number']) ?></td>
                                <td class="px-3 py-3 font-medium text-slate-200"><?= sanitize($ro['full_name']) ?></td>
                                <td class="px-3 py-3 font-mono font-bold text-emerald-400"><?= format_price($ro['total_amount']) ?></td>
                                <td class="px-3 py-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase <?= $ro['order_status'] === 'Completed' ? 'bg-emerald-950 text-emerald-400 border border-emerald-700/60' : 'bg-amber-950 text-amber-300 border border-amber-700/60' ?>">
                                        <?= sanitize($ro['order_status']) ?>
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <a href="/admin/orders.php?order_id=<?= $ro['id'] ?>" class="text-indigo-400 hover:underline font-semibold">Manage</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Low Inventory Alerts -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl">
        <h3 class="text-base font-bold text-white mb-4 flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation text-amber-400"></i> Low Inventory Alerts
        </h3>

        <?php if (empty($lowStockProducts)): ?>
            <div class="p-4 rounded-xl bg-emerald-950/40 border border-emerald-800 text-emerald-300 text-xs text-center font-medium">
                <i class="fa-solid fa-circle-check text-emerald-400 mb-1 block text-lg"></i>
                All inventory stock levels are healthy!
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($lowStockProducts as $lsp): ?>
                    <div class="p-3.5 rounded-xl bg-slate-950 border border-slate-800 flex items-center justify-between">
                        <div class="truncate max-w-[150px]">
                            <h4 class="text-xs font-bold text-white truncate"><?= sanitize($lsp['title']) ?></h4>
                            <span class="text-[10px] text-slate-400 block"><?= sanitize($lsp['category_name']) ?></span>
                        </div>
                        <div class="text-right">
                            <span class="px-2 py-1 rounded bg-rose-950 border border-rose-800 text-rose-300 font-mono font-bold text-xs">
                                Stock: <?= $lsp['stock'] ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-800 text-center">
                <a href="/admin/products.php" class="text-xs text-indigo-400 hover:underline font-semibold">Update Product Stock</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
