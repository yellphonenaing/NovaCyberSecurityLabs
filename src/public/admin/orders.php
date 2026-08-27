<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $orderId = (int)($_POST['order_id'] ?? 0);

    $status  = $_POST['order_status'] ?? 'Pending';

    $allowedStatuses = ['Pending', 'Processing', 'Completed', 'Cancelled'];
    if (in_array($status, $allowedStatuses)) {
        $stmt = $db->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
        $stmt->execute([$status, $orderId]);
        set_flash('success', 'Order status updated to ' . $status);
    }
    redirect('/admin/orders.php' . ($orderId ? '?order_id=' . $orderId : ''));
}

$viewOrderId = (int)($_GET['order_id'] ?? 0);
$selectedOrder = null;
$selectedItems = [];

if ($viewOrderId > 0) {
    $stmt = $db->prepare("SELECT o.*, u.full_name, u.email, u.username FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
    $stmt->execute([$viewOrderId]);
    $selectedOrder = $stmt->fetch();

    if ($selectedOrder) {
        $itemStmt = $db->prepare("SELECT oi.*, p.title, p.image FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
        $itemStmt->execute([$selectedOrder['id']]);
        $selectedItems = $itemStmt->fetchAll();
    }
}

// Fetch all orders
$ordersStmt = $db->query("SELECT o.*, u.full_name, u.username FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC");
$allOrders = $ordersStmt->fetchAll();

$adminPageTitle = "Order Fulfillment & Management";
require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-8">
    <h1 class="text-2xl font-extrabold text-white tracking-tight">Customer Order Fulfillment</h1>
    <p class="text-xs text-slate-400 mt-1">Review customer hardware orders, inspect line items, and update fulfillment status</p>
</div>

<?php if ($selectedOrder): ?>
    <!-- Single Order Inspector Card -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl mb-12">
        <div class="flex items-center justify-between border-b border-slate-800 pb-4 mb-6">
            <div>
                <h3 class="text-base font-bold text-white">Inspecting Order #<?= sanitize($selectedOrder['order_number']) ?></h3>
                <span class="text-xs text-slate-400 font-mono">Placed on <?= date('M d, Y H:i', strtotime($selectedOrder['created_at'])) ?> by <?= sanitize($selectedOrder['full_name']) ?> (@<?= sanitize($selectedOrder['username']) ?>)</span>
            </div>
            <a href="/admin/orders.php" class="text-xs text-slate-400 hover:text-white font-semibold">Close Inspector</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <!-- Shipping & Status Update Form -->
            <div class="md:col-span-2 bg-slate-950 p-4 rounded-2xl border border-slate-800">
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block mb-1">Shipping & Contact Address</span>
                <p class="text-xs text-slate-300 mb-4"><?= nl2br(sanitize($selectedOrder['shipping_address'])) ?></p>

                <form action="/admin/orders.php" method="POST" class="flex items-center gap-3">

                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="order_id" value="<?= $selectedOrder['id'] ?>">

                    <label class="text-xs text-slate-300 font-bold whitespace-nowrap">Fulfillment Status:</label>
                    <select name="order_status" class="bg-slate-900 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-indigo-500">
                        <option value="Pending" <?= $selectedOrder['order_status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="Processing" <?= $selectedOrder['order_status'] === 'Processing' ? 'selected' : '' ?>>Processing</option>
                        <option value="Completed" <?= $selectedOrder['order_status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="Cancelled" <?= $selectedOrder['order_status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>

                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-md transition-all">
                        Update Status
                    </button>
                </form>
            </div>

            <!-- Financial Summary -->
            <div class="bg-slate-950 p-4 rounded-2xl border border-slate-800 text-xs space-y-2">
                <span class="text-slate-400 font-semibold uppercase tracking-wider block mb-2">Financial Breakdown</span>
                <div class="flex justify-between text-slate-300">
                    <span>Payment Status:</span>
                    <span class="text-emerald-400 font-bold uppercase"><?= sanitize($selectedOrder['payment_status']) ?></span>
                </div>
                <div class="flex justify-between text-slate-300">
                    <span>Discount Applied:</span>
                    <span class="font-mono text-emerald-400">-<?= format_price($selectedOrder['discount_amount']) ?></span>
                </div>
                <div class="flex justify-between text-sm font-bold text-white font-mono pt-2 border-t border-slate-800">
                    <span>Total Paid:</span>
                    <span><?= format_price($selectedOrder['total_amount']) ?></span>
                </div>
            </div>
        </div>

        <!-- Order Items -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-slate-950 text-slate-400 font-mono uppercase border-b border-slate-800">
                    <tr>
                        <th class="px-3 py-2">Item Product</th>
                        <th class="px-3 py-2 text-center">Price</th>
                        <th class="px-3 py-2 text-center">Quantity</th>
                        <th class="px-3 py-2 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    <?php foreach ($selectedItems as $item): ?>
                        <tr>
                            <td class="px-3 py-2.5 flex items-center gap-3">
                                <img src="/image_proxy.php?url=<?= urlencode($item['image']) ?>" onerror="this.src='/uploads/products/default_product.png';" class="w-8 h-8 object-contain rounded bg-slate-950 p-1">

                                <span class="font-bold text-white"><?= sanitize($item['title']) ?></span>
                            </td>
                            <td class="px-3 py-2.5 text-center font-mono text-slate-400"><?= format_price($item['price']) ?></td>
                            <td class="px-3 py-2.5 text-center font-mono font-bold text-white"><?= $item['quantity'] ?></td>
                            <td class="px-3 py-2.5 text-right font-mono font-bold text-white"><?= format_price($item['subtotal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- All Orders Table -->
<div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl">
    <h3 class="text-base font-bold text-white mb-6">Customer Orders Log</h3>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-slate-300">
            <thead class="bg-slate-950 text-slate-400 font-mono uppercase border-b border-slate-800">
                <tr>
                    <th class="px-4 py-3">Order #</th>
                    <th class="px-4 py-3">Customer</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                <?php foreach ($allOrders as $ord): ?>
                    <tr class="hover:bg-slate-800/30 transition-colors">
                        <td class="px-4 py-3.5 font-mono font-bold text-white"><?= sanitize($ord['order_number']) ?></td>
                        <td class="px-4 py-3.5 font-medium text-slate-200"><?= sanitize($ord['full_name']) ?> (@<?= sanitize($ord['username']) ?>)</td>
                        <td class="px-4 py-3.5 font-mono text-slate-400"><?= date('M d, Y H:i', strtotime($ord['created_at'])) ?></td>
                        <td class="px-4 py-3.5 font-mono font-extrabold text-emerald-400"><?= format_price($ord['total_amount']) ?></td>
                        <td class="px-4 py-3.5">
                            <span class="px-2.5 py-1 rounded text-[10px] font-bold uppercase <?= $ord['order_status'] === 'Completed' ? 'bg-emerald-950 text-emerald-400 border border-emerald-700/60' : 'bg-amber-950 text-amber-300 border border-amber-700/60' ?>">
                                <?= sanitize($ord['order_status']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            <a href="/admin/orders.php?order_id=<?= $ord['id'] ?>" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-indigo-300 font-semibold text-xs transition-colors">
                                Inspect Order
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
