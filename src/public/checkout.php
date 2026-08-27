<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_user();


$user = get_current_user_data();
$cart = get_cart();

if (empty($cart)) {
    set_flash('warning', 'Your shopping cart is empty.');
    redirect('/cart.php');
}

$subtotal = get_cart_subtotal();
$appliedCoupon = $_SESSION['applied_coupon'] ?? null;
$discountAmount = 0.0;

// Re-verify applied coupon if present
if ($appliedCoupon) {
    if ($appliedCoupon['discount_type'] === 'percent') {
        $discountAmount = ($subtotal * ($appliedCoupon['discount_value'] / 100));
    } else {
        $discountAmount = min($subtotal, (float)$appliedCoupon['discount_value']);
    }
}

$finalTotal = $subtotal - $discountAmount;
$error = '';

// Handle Coupon Post Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];


    if ($action === 'apply_coupon') {
        $code = $_POST['coupon_code'] ?? '';
        if (empty($code)) {
            $error = 'Please enter a valid coupon code.';
        } else {
            $db = getDB();
            // Vulnerable to Blind-Based SQL Injection
            $query = "SELECT * FROM coupons WHERE code = '$code' AND is_active = 1";
            $stmt = $db->query($query);
            $coupon = $stmt ? $stmt->fetch() : null;


            if (!$coupon) {
                $error = 'Invalid or inactive coupon code.';
            } elseif ($coupon['expires_at'] && strtotime($coupon['expires_at']) < time()) {
                $error = 'This coupon code has expired.';
            } elseif ($coupon['used_count'] >= $coupon['max_uses']) {
                $error = 'This coupon code has reached its maximum usage limit.';
            } elseif ($subtotal < $coupon['min_spend']) {
                $error = 'Minimum spend of ' . format_price($coupon['min_spend']) . ' required for this coupon.';
            } else {
                $_SESSION['applied_coupon'] = [
                    'code' => $coupon['code'],
                    'discount_type' => $coupon['discount_type'],
                    'discount_value' => (float)$coupon['discount_value']
                ];
                set_flash('success', 'Coupon promo code "' . $coupon['code'] . '" applied!');
                redirect('/checkout.php');
            }
        }
    } elseif ($action === 'remove_coupon') {
        unset($_SESSION['applied_coupon']);
        set_flash('info', 'Coupon removed.');
        redirect('/checkout.php');
    } elseif ($action === 'place_order') {
        $shippingAddress = trim($_POST['shipping_address'] ?? '');

        if (empty($shippingAddress)) {
            $error = 'Shipping and lab contact address is required.';
        } elseif ($user['wallet_balance'] < $finalTotal) {
            $error = 'Insufficient wallet balance. You need ' . format_price($finalTotal - $user['wallet_balance']) . ' more in your wallet.';
        } else {
            // Process Atomic Order Creation
            $db = getDB();
            try {
                $db->beginTransaction();

                // 1. Deduct wallet balance
                $newBalance = $user['wallet_balance'] - $finalTotal;
                $stmt = $db->prepare("UPDATE users SET wallet_balance = ? WHERE id = ?");
                $stmt->execute([$newBalance, $user['id']]);

                // 2. Log wallet transaction
                $txStmt = $db->prepare("INSERT INTO wallet_transactions (user_id, type, amount, description) VALUES (?, 'purchase', ?, ?)");
                $txStmt->execute([
                    $user['id'], 
                    $finalTotal, 
                    'Order Purchase payment' . ($appliedCoupon ? ' (Coupon: ' . $appliedCoupon['code'] . ')' : '')
                ]);

                // 3. Create Order
                $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                $orderStmt = $db->prepare("INSERT INTO orders (user_id, order_number, total_amount, discount_amount, coupon_code, payment_status, order_status, shipping_address) VALUES (?, ?, ?, ?, ?, 'paid', 'Pending', ?)");
                $orderStmt->execute([
                    $user['id'],
                    $orderNumber,
                    $finalTotal,
                    $discountAmount,
                    $appliedCoupon['code'] ?? null,
                    $shippingAddress
                ]);
                $orderId = $db->lastInsertId();

                // 4. Insert Order Items & Decrement Stock
                $itemStmt = $db->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stockStmt = $db->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

                foreach ($cart as $item) {
                    $itemSubtotal = $item['price'] * $item['quantity'];
                    $itemStmt->execute([
                        $orderId,
                        $item['id'],
                        $item['quantity'],
                        $item['price'],
                        $itemSubtotal
                    ]);
                    $stockStmt->execute([$item['quantity'], $item['id']]);
                }

                // 5. Update coupon usage
                if ($appliedCoupon) {
                    $cpnStmt = $db->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE code = ?");
                    $cpnStmt->execute([$appliedCoupon['code']]);
                }

                $db->commit();

                // Clear cart & session coupon
                unset($_SESSION['cart']);
                unset($_SESSION['applied_coupon']);

                set_flash('success', 'Order placed successfully! Order #' . $orderNumber);
                redirect('/orders.php?order_id=' . $orderId);
            } catch (Exception $e) {
                $db->rollBack();
                $error = 'Failed to process checkout: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = "Checkout Order";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-8">
    <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">Checkout Order</h1>
    <p class="text-xs text-slate-400 mt-1">Finalize your items, apply promo codes, and pay using your internal wallet</p>
</div>

<?php if ($error): ?>
    <div class="mb-6 p-4 rounded-xl bg-rose-950/60 border border-rose-800 text-rose-300 text-sm flex items-center gap-3">
        <i class="fa-solid fa-circle-exclamation flex-shrink-0 text-rose-400"></i>
        <span><?= sanitize($error) ?></span>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Left Column: Shipping Address & Coupon Form -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Coupon Form -->
        <div class="glass-card rounded-3xl p-6 border border-slate-800 shadow-xl">
            <h3 class="text-sm font-bold text-white mb-3 flex items-center gap-2">
                <i class="fa-solid fa-ticket text-emerald-400"></i> Have a Promo Coupon Code?
            </h3>
            
            <?php if ($appliedCoupon): ?>
                <div class="flex items-center justify-between p-3.5 rounded-xl bg-emerald-950/60 border border-emerald-700/60 text-emerald-300 text-xs">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-400"></i>
                        <span>Active Coupon: <strong class="font-mono text-white"><?= sanitize($appliedCoupon['code']) ?></strong> (-<?= format_price($discountAmount) ?>)</span>
                    </div>
                    <form action="/checkout.php" method="POST">

                        <input type="hidden" name="action" value="remove_coupon">
                        <button type="submit" class="text-rose-400 hover:underline font-semibold">Remove</button>
                    </form>
                </div>
            <?php else: ?>
                <form action="/checkout.php" method="POST" class="flex items-center gap-3">

                    <input type="hidden" name="action" value="apply_coupon">
                    <input type="text" name="coupon_code" placeholder="Enter code (e.g. WELCOME10, HACKER50)" class="flex-1 bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-xs text-white uppercase tracking-wider focus:outline-none focus:border-emerald-500 font-mono">
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white font-bold text-xs border border-slate-700 transition-all">
                        Apply
                    </button>
                </form>
                <div class="mt-2 text-[11px] text-slate-500 font-mono">
                    Available Lab Codes: <code class="text-slate-400">WELCOME10</code> (10% off), <code class="text-slate-400">HACKER50</code> ($50 off)
                </div>
            <?php endif; ?>
        </div>

        <!-- Checkout & Shipping Address Form -->
        <form action="/checkout.php" method="POST" class="glass-card rounded-3xl p-6 sm:p-8 border border-slate-800 shadow-xl space-y-6">

            <input type="hidden" name="action" value="place_order">

            <div>
                <h3 class="text-base font-bold text-white mb-1 flex items-center gap-2">
                    <i class="fa-solid fa-location-dot text-indigo-400"></i> Lab Shipping & Contact Information
                </h3>
                <p class="text-xs text-slate-400 mb-4">Specify the destination address for hardware tools or license delivery</p>
                
                <textarea name="shipping_address" rows="3" required placeholder="Enter full street address, city, and lab contact number..." class="w-full bg-slate-900 border border-slate-700 rounded-xl p-4 text-sm text-white focus:outline-none focus:border-emerald-500 placeholder-slate-500">123 Hacker Street, Suite 404, Security Lab</textarea>
            </div>

            <!-- In-App Wallet Payment Method -->
            <div>
                <h3 class="text-base font-bold text-white mb-3 flex items-center gap-2">
                    <i class="fa-solid fa-wallet text-emerald-400"></i> Payment Method: NovaShop Wallet Balance
                </h3>

                <div class="p-5 rounded-2xl bg-slate-900/90 border border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <span class="text-xs text-slate-400 block">Available Wallet Balance</span>
                        <span class="text-2xl font-extrabold font-mono <?= $user['wallet_balance'] >= $finalTotal ? 'text-emerald-400' : 'text-rose-400' ?>">
                            <?= format_price($user['wallet_balance']) ?>
                        </span>
                    </div>

                    <?php if ($user['wallet_balance'] < $finalTotal): ?>
                        <a href="/wallet.php" class="px-4 py-2.5 rounded-xl bg-rose-950/80 border border-rose-800 text-rose-300 text-xs font-bold hover:bg-rose-900/80 transition-all flex items-center gap-2">
                            <i class="fa-solid fa-plus-circle"></i> Add Funds to Wallet
                        </a>
                    <?php else: ?>
                        <span class="px-3 py-1.5 rounded-xl bg-emerald-950/80 border border-emerald-700 text-emerald-400 text-xs font-semibold">
                            <i class="fa-solid fa-shield-check mr-1"></i> Balance Sufficient
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit" <?= $user['wallet_balance'] < $finalTotal ? 'disabled' : '' ?> 
                    class="w-full py-4 px-6 rounded-xl bg-gradient-to-r from-emerald-500 to-indigo-600 hover:from-emerald-400 hover:to-indigo-500 text-white font-extrabold text-sm shadow-xl shadow-emerald-500/20 transition-all disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                <i class="fa-solid fa-lock text-xs"></i> Confirm Order & Pay <?= format_price($finalTotal) ?>
            </button>
        </form>
    </div>

    <!-- Right Column: Cart Item Summary -->
    <div>
        <div class="glass-card rounded-3xl p-6 border border-slate-800 shadow-2xl space-y-4">
            <h3 class="text-base font-bold text-white border-b border-slate-800 pb-3">Items in Order</h3>

            <div class="space-y-3 max-h-60 overflow-y-auto pr-1">
                <?php foreach ($cart as $item): ?>
                    <div class="flex items-center justify-between text-xs py-1 border-b border-slate-800/50">
                        <div class="truncate max-w-[160px]">
                            <span class="text-white font-medium block truncate"><?= sanitize($item['title']) ?></span>
                            <span class="text-slate-400">Qty: <?= $item['quantity'] ?></span>
                        </div>
                        <span class="font-mono text-slate-200 font-bold"><?= format_price($item['price'] * $item['quantity']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="space-y-2 text-xs pt-3 border-t border-slate-800">
                <div class="flex justify-between text-slate-400">
                    <span>Subtotal:</span>
                    <span class="font-mono text-white"><?= format_price($subtotal) ?></span>
                </div>

                <?php if ($discountAmount > 0): ?>
                    <div class="flex justify-between text-emerald-400">
                        <span>Coupon Discount:</span>
                        <span class="font-mono">-<?= format_price($discountAmount) ?></span>
                    </div>
                <?php endif; ?>

                <div class="flex justify-between text-slate-400">
                    <span>Lab Shipping:</span>
                    <span class="text-emerald-400 font-bold">Free</span>
                </div>
            </div>

            <div class="border-t border-slate-800 pt-3 flex justify-between items-center">
                <span class="text-sm font-bold text-white">Final Total:</span>
                <span class="text-2xl font-extrabold text-emerald-400 font-mono"><?= format_price($finalTotal) ?></span>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
