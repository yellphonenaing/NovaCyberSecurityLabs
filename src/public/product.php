<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$idRaw = $_GET['id'] ?? '1';

$db = getDB();

// Vulnerable to Union-Based SQL Injection
$query = "SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.id = " . $idRaw;
$stmt = $db->query($query);
$product = $stmt ? $stmt->fetch() : null;

if (!$product) {
    set_flash('danger', 'Requested product could not be found.');
    redirect('/index.php');
}


// Fetch related products
$relStmt = $db->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? LIMIT 3");
$relStmt->execute([$product['category_id'], $product['id']]);
$related = $relStmt->fetchAll();

$pageTitle = $product['title'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-6">
    <a href="/index.php" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors">
        <i class="fa-solid fa-arrow-left"></i> Back to Catalog
    </a>
</div>

<div class="glass-card rounded-3xl p-6 sm:p-10 border border-slate-800 shadow-2xl mb-12">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
        <!-- Product Image Preview -->
        <div class="bg-slate-900/90 rounded-2xl p-8 flex items-center justify-center border border-slate-800 relative">
            <img src="/image_proxy.php?url=<?= urlencode($product['image']) ?>" 
                 onerror="this.src='/uploads/products/default_product.png';" 
                 alt="<?= sanitize($product['title']) ?>" 
                 class="max-h-80 object-contain drop-shadow-2xl">

            <span class="absolute top-4 left-4 px-3 py-1 rounded-lg bg-slate-950/80 border border-slate-700 text-xs font-mono text-emerald-400">
                <?= sanitize($product['category_name']) ?>
            </span>
        </div>

        <!-- Product Specs & Purchase Form -->
        <div class="flex flex-col justify-between space-y-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight mb-3"><?= sanitize($product['title']) ?></h1>
                
                <div class="flex items-center gap-4 mb-6">
                    <span class="text-3xl font-extrabold text-white font-mono"><?= format_price($product['price']) ?></span>
                    <?php if ($product['stock'] > 0): ?>
                        <span class="px-3 py-1 rounded-full bg-emerald-950/80 border border-emerald-700/60 text-emerald-300 text-xs font-semibold">
                            <i class="fa-solid fa-circle-check text-[10px] mr-1"></i> In Stock (<?= $product['stock'] ?> available)
                        </span>
                    <?php else: ?>
                        <span class="px-3 py-1 rounded-full bg-rose-950/80 border border-rose-700/60 text-rose-300 text-xs font-semibold">
                            Out of Stock
                        </span>
                    <?php endif; ?>
                </div>

                <div class="border-t border-b border-slate-800 py-4 my-4">
                    <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Description & Specs</h3>
                    <div class="text-sm text-slate-300 leading-relaxed">
                        <?= nl2br(render_template($product['description'])) ?>
                    </div>
                </div>

            </div>

            <!-- Add to Cart Form -->
            <?php if ($product['stock'] > 0): ?>
                <form action="/index.php" method="POST" class="space-y-4">

                    <input type="hidden" name="action" value="add_to_cart">
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                    
                    <div class="flex items-center gap-4">
                        <div class="w-32">
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">Quantity</label>
                            <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm text-center text-white focus:outline-none focus:border-emerald-500">
                        </div>
                        <div class="flex-1">
                            <label class="block text-xs font-semibold uppercase tracking-wider text-transparent mb-1">Action</label>
                            <button type="submit" class="w-full py-3.5 px-6 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-sm shadow-xl shadow-emerald-500/20 transition-all flex items-center justify-center gap-2">
                                <i class="fa-solid fa-cart-plus text-base"></i> Add to Shopping Cart
                            </button>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <div class="p-4 rounded-xl bg-slate-900/80 border border-slate-800 text-center text-slate-400 text-sm font-medium">
                    This item is currently out of stock in our security inventory.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Related Products -->
<?php if (!empty($related)): ?>
    <div class="mt-12">
        <h3 class="text-lg font-bold text-white mb-6 flex items-center gap-2">
            <i class="fa-solid fa-layer-group text-emerald-400"></i> Related Security Hardware
        </h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            <?php foreach ($related as $rel): ?>
                <a href="/product.php?id=<?= $rel['id'] ?>" class="glass-card rounded-2xl p-4 border border-slate-800 hover:border-slate-700 transition-all flex items-center gap-4 group">
                    <img src="/image_proxy.php?url=<?= urlencode($rel['image']) ?>" onerror="this.src='/uploads/products/default_product.png';" class="w-16 h-16 object-contain rounded-xl bg-slate-900 p-2">

                    <div>
                        <h4 class="text-sm font-bold text-white group-hover:text-emerald-400 transition-colors line-clamp-1"><?= sanitize($rel['title']) ?></h4>
                        <span class="text-xs font-mono text-emerald-400 font-bold mt-1 block"><?= format_price($rel['price']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
