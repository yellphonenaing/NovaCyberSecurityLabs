<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$cart = get_cart();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';


    if ($action === 'update_qty') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $quantity  = (int)($_POST['quantity'] ?? 1);

        if (isset($_SESSION['cart'][$productId])) {
            // Check stock in DB
            $db = getDB();
            $stmt = $db->prepare("SELECT stock FROM products WHERE id = ?");
            $stmt->execute([$productId]);
            $stock = (int)$stmt->fetchColumn();

            if ($quantity > $stock) {
                set_flash('warning', 'Only ' . $stock . ' items available in stock.');
                $_SESSION['cart'][$productId]['quantity'] = $stock;
            } else {
                $_SESSION['cart'][$productId]['quantity'] = $quantity;
                set_flash('success', 'Cart updated successfully.');
            }
        }
    } elseif ($action === 'remove') {
        $productId = (int)($_POST['product_id'] ?? 0);
        unset($_SESSION['cart'][$productId]);
        set_flash('info', 'Item removed from your cart.');
    } elseif ($action === 'clear') {
        unset($_SESSION['cart']);
        set_flash('info', 'Shopping cart cleared.');
    }
    redirect('/cart.php');
}

$cart = get_cart();
$subtotal = get_cart_subtotal();

$pageTitle = "Shopping Cart";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-8 flex items-center justify-between">
    <div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">Shopping Cart</h1>
        <p class="text-xs text-slate-400 mt-1">Review your selected products before proceeding to checkout</p>
    </div>
    <?php if (!empty($cart)): ?>
        <form action="/cart.php" method="POST" onsubmit="return confirm('Are you sure you want to clear your cart?');">

            <input type="hidden" name="action" value="clear">
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 border border-slate-800 text-rose-400 hover:text-rose-300 text-xs font-semibold hover:border-rose-900/60 transition-all">
                <i class="fa-solid fa-trash-can mr-1"></i> Clear Cart
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if (empty($cart)): ?>
    <div class="glass-card rounded-3xl p-12 text-center border border-slate-800 my-8">
        <div class="w-16 h-16 bg-slate-900 rounded-2xl flex items-center justify-center mx-auto mb-4 text-slate-500 text-2xl">
            <i class="fa-solid fa-cart-arrow-down"></i>
        </div>
        <h3 class="text-xl font-bold text-white mb-2">Your shopping cart is empty</h3>
        <p class="text-xs text-slate-400 max-w-sm mx-auto mb-6">Explore our store catalog to add pentesting hardware, accessories, and lab passes!</p>
        <a href="/index.php" class="px-6 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-xs shadow-lg shadow-emerald-500/20 transition-all">
            Browse Store Catalog
        </a>
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Cart Items Table -->
        <div class="lg:col-span-2 space-y-4">
            <?php foreach ($cart as $item): ?>
                <div class="glass-card rounded-2xl p-4 sm:p-5 border border-slate-800/80 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <img src="/image_proxy.php?url=<?= urlencode($item['image']) ?>" onerror="this.src='/uploads/products/default_product.png';" class="w-16 h-16 object-contain rounded-xl bg-slate-900 p-2 flex-shrink-0">

                        <div>
                            <h4 class="font-bold text-sm text-white hover:text-emerald-400 transition-colors">
                                <a href="/product.php?id=<?= $item['id'] ?>"><?= sanitize($item['title']) ?></a>
                            </h4>
                            <span class="text-xs font-mono text-slate-400 mt-1 block">Unit: <?= format_price($item['price']) ?></span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between sm:justify-end gap-6 pt-3 sm:pt-0 border-t sm:border-t-0 border-slate-800">
                        <!-- Update Quantity Form -->
                        <form action="/cart.php" method="POST" class="flex items-center gap-2">

                            <input type="hidden" name="action" value="update_qty">
                            <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                            <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" onchange="this.form.submit()" class="w-16 bg-slate-900 border border-slate-700 rounded-lg px-2 py-1 text-xs text-center text-white focus:outline-none focus:border-emerald-500">
                        </form>

                        <!-- Item Subtotal -->
                        <div class="text-right">
                            <span class="text-xs text-slate-500 block">Subtotal</span>
                            <span class="text-sm font-extrabold text-white font-mono"><?= format_price($item['price'] * $item['quantity']) ?></span>
                        </div>

                        <!-- Remove Button -->
                        <form action="/cart.php" method="POST">

                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                            <button type="submit" class="p-2 text-slate-500 hover:text-rose-400 transition-colors text-xs" title="Remove Item">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Order Summary & Checkout Card -->
        <div class="space-y-4">
            <div class="glass-card rounded-3xl p-6 border border-slate-800 shadow-2xl">
                <h3 class="text-base font-bold text-white mb-4 border-b border-slate-800 pb-3">Order Summary</h3>
                
                <div class="space-y-3 text-xs mb-6">
                    <div class="flex justify-between text-slate-300">
                        <span>Items Subtotal:</span>
                        <span class="font-mono font-bold text-white"><?= format_price($subtotal) ?></span>
                    </div>
                    <div class="flex justify-between text-slate-300">
                        <span>Shipping & Handling:</span>
                        <span class="font-mono text-emerald-400 font-bold">FREE (Lab Digital)</span>
                    </div>
                </div>

                <div class="border-t border-slate-800 pt-4 mb-6 flex justify-between items-center">
                    <span class="text-sm font-bold text-white">Estimated Total:</span>
                    <span class="text-xl font-extrabold text-emerald-400 font-mono"><?= format_price($subtotal) ?></span>
                </div>

                <a href="/checkout.php" class="w-full py-3.5 px-4 rounded-xl bg-gradient-to-r from-emerald-500 to-indigo-600 hover:from-emerald-400 hover:to-indigo-500 text-white font-bold text-sm shadow-xl shadow-emerald-500/20 hover:scale-[1.02] active:scale-[0.98] transition-all flex items-center justify-center gap-2">
                    Proceed to Checkout <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
