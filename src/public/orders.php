<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_user();

$user = get_current_user_data();
$db = getDB();

$orderId = (int)($_GET['order_id'] ?? 0);
$singleOrder = null;
$orderItems = [];

if ($orderId > 0) {
    $stmt = $db->prepare("SELECT o.*, u.full_name, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ? AND o.user_id = ?");
    $stmt->execute([$orderId, $user['id']]);
    $singleOrder = $stmt->fetch();


    if ($singleOrder) {
        $itemStmt = $db->prepare("SELECT oi.*, p.title, p.image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
        $itemStmt->execute([$singleOrder['id']]);
        $orderItems = $itemStmt->fetchAll();
    } else {
        set_flash('danger', 'Order not found or access restricted.');
        redirect('/orders.php');
    }
}

// Fetch all orders for current user
$ordersStmt = $db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$ordersStmt->execute([$user['id']]);
$userOrders = $ordersStmt->fetchAll();

$pageTitle = $singleOrder ? "Invoice #" . $singleOrder['order_number'] : "Order History";
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($singleOrder): ?>
    <!-- Single Order Invoice Detailed View -->
    <div class="mb-6 flex justify-between items-center">
        <a href="/orders.php" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors">
            <i class="fa-solid fa-arrow-left"></i> Back to Order History
        </a>
        <button onclick="window.print()" class="px-4 py-2 rounded-xl bg-slate-900 border border-slate-800 text-xs font-semibold text-slate-300 hover:text-white hover:border-slate-700 transition-all flex items-center gap-2">
            <i class="fa-solid fa-print"></i> Print Invoice
        </button>
    </div>

    <div class="glass-card rounded-3xl p-8 sm:p-12 border border-slate-800 shadow-2xl max-w-4xl mx-auto">
        <!-- Invoice Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start border-b border-slate-800 pb-8 gap-6">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <div class="w-8 h-8 rounded-lg bg-emerald-500 flex items-center justify-center text-slate-950 font-bold">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <span class="font-extrabold text-xl text-white">Nova<span class="text-emerald-400">Shop</span></span>
                </div>
                <p class="text-xs text-slate-400">Official Security Lab Order Receipt & Invoice</p>
            </div>

            <div class="sm:text-right font-mono text-xs">
                <span class="text-slate-500 block uppercase tracking-wider">Invoice / Order #</span>
                <span class="text-lg font-bold text-white"><?= sanitize($singleOrder['order_number']) ?></span>
                <span class="text-slate-400 block mt-1">Date: <?= date('M d, Y H:i', strtotime($singleOrder['created_at'])) ?></span>
            </div>
        </div>

        <!-- Meta Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 my-8 text-xs">
            <div>
                <span class="text-slate-500 font-semibold uppercase tracking-wider block mb-1">Billed To</span>
                <p class="font-bold text-white text-sm"><?= sanitize($singleOrder['full_name']) ?></p>
                <p class="text-slate-400"><?= sanitize($singleOrder['email']) ?></p>
            </div>
            <div>
                <span class="text-slate-500 font-semibold uppercase tracking-wider block mb-1">Shipping & Contact Address</span>
                <p class="text-slate-300 leading-relaxed"><?= nl2br(sanitize($singleOrder['shipping_address'])) ?></p>
            </div>
            <div>
                <span class="text-slate-500 font-semibold uppercase tracking-wider block mb-1">Payment Status</span>
                <span class="px-2.5 py-1 rounded-md bg-emerald-950/80 border border-emerald-700/60 text-emerald-400 font-bold uppercase text-[10px]">
                    <?= sanitize($singleOrder['payment_status']) ?> (Wallet)
                </span>
            </div>
            <div>
                <span class="text-slate-500 font-semibold uppercase tracking-wider block mb-1">Fulfillment Status</span>
                <span class="px-2.5 py-1 rounded-md bg-indigo-950/80 border border-indigo-700/60 text-indigo-300 font-bold uppercase text-[10px]">
                    <?= sanitize($singleOrder['order_status']) ?>
                </span>
            </div>
        </div>

        <!-- Order Items Table -->
        <div class="overflow-x-auto mb-8">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-slate-900/90 text-slate-400 uppercase font-mono border-b border-slate-800">
                    <tr>
                        <th class="px-4 py-3">Product Item</th>
                        <th class="px-4 py-3 text-center">Unit Price</th>
                        <th class="px-4 py-3 text-center">Qty</th>
                        <th class="px-4 py-3 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    <?php foreach ($orderItems as $item): ?>
                        <tr>
                            <td class="px-4 py-3.5 flex items-center gap-3">
                                <img src="/image_proxy.php?url=<?= urlencode($item['image']) ?>" onerror="this.src='/uploads/products/default_product.png';" class="w-10 h-10 object-contain rounded-lg bg-slate-900 p-1">

                                <span class="font-bold text-white"><?= sanitize($item['title']) ?></span>
                            </td>
                            <td class="px-4 py-3.5 text-center font-mono text-slate-400"><?= format_price($item['price']) ?></td>
                            <td class="px-4 py-3.5 text-center font-mono font-bold text-white"><?= $item['quantity'] ?></td>
                            <td class="px-4 py-3.5 text-right font-mono font-bold text-white"><?= format_price($item['subtotal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Totals Summary -->
        <div class="border-t border-slate-800 pt-6 flex flex-col items-end text-xs space-y-2">
            <?php if ($singleOrder['discount_amount'] > 0): ?>
                <div class="flex justify-between w-64 text-emerald-400 font-mono">
                    <span>Discount (<?= sanitize($singleOrder['coupon_code'] ?? 'Promo') ?>):</span>
                    <span>-<?= format_price($singleOrder['discount_amount']) ?></span>
                </div>
            <?php endif; ?>
            <div class="flex justify-between w-64 text-sm font-extrabold text-white font-mono pt-2 border-t border-slate-800">
                <span>Total Paid:</span>
                <span class="text-emerald-400"><?= format_price($singleOrder['total_amount']) ?></span>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- All Orders List -->
    <div class="mb-8">
        <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">Order History</h1>
        <p class="text-xs text-slate-400 mt-1">Track and manage your past orders and view itemized invoices</p>
    </div>

    <div class="glass-card rounded-3xl p-6 sm:p-8 border border-slate-800 shadow-2xl">
        <?php if (empty($userOrders)): ?>
            <div class="text-center py-12">
                <div class="w-16 h-16 bg-slate-900 rounded-2xl flex items-center justify-center mx-auto mb-4 text-slate-500 text-2xl">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <h3 class="text-base font-bold text-white mb-1">No orders found</h3>
                <p class="text-xs text-slate-400 max-w-sm mx-auto mb-6">You haven't placed any orders yet. Visit the catalog store to place your first order!</p>
                <a href="/index.php" class="px-5 py-2.5 rounded-xl bg-emerald-500 text-slate-950 font-bold text-xs shadow-lg shadow-emerald-500/20">Browse Store</a>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-300">
                    <thead class="bg-slate-900/80 text-slate-400 uppercase font-mono border-b border-slate-800">
                        <tr>
                            <th class="px-4 py-3">Order Number</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Total Amount</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/60">
                        <?php foreach ($userOrders as $ord): ?>
                            <tr class="hover:bg-slate-800/40 transition-colors">
                                <td class="px-4 py-3.5 font-mono font-bold text-white"><?= sanitize($ord['order_number']) ?></td>
                                <td class="px-4 py-3.5 font-mono text-slate-400"><?= date('M d, Y', strtotime($ord['created_at'])) ?></td>
                                <td class="px-4 py-3.5">
                                    <?php if ($ord['order_status'] === 'Completed'): ?>
                                        <span class="px-2.5 py-1 rounded-md bg-emerald-950/80 border border-emerald-700/60 text-emerald-400 font-bold text-[10px]">Completed</span>
                                    <?php elseif ($ord['order_status'] === 'Processing'): ?>
                                        <span class="px-2.5 py-1 rounded-md bg-amber-950/80 border border-amber-700/60 text-amber-300 font-bold text-[10px]">Processing</span>
                                    <?php else: ?>
                                        <span class="px-2.5 py-1 rounded-md bg-indigo-950/80 border border-indigo-700/60 text-indigo-300 font-bold text-[10px]"><?= sanitize($ord['order_status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3.5 font-mono font-extrabold text-white"><?= format_price($ord['total_amount']) ?></td>
                                <td class="px-4 py-3.5 text-right">
                                    <a href="/orders.php?order_id=<?= $ord['id'] ?>" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition-colors">
                                        View Invoice
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
