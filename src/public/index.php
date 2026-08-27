<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();

// Handle quick add to cart post action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    $productId = (int)($_POST['product_id'] ?? 0);

    $qty       = max(1, (int)($_POST['quantity'] ?? 1));

    $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if ($product) {
        if ($product['stock'] < $qty) {
            set_flash('danger', 'Sorry! Insufficient stock for ' . $product['title']);
        } else {
            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }

            if (isset($_SESSION['cart'][$productId])) {
                $_SESSION['cart'][$productId]['quantity'] += $qty;
            } else {
                $_SESSION['cart'][$productId] = [
                    'id' => $product['id'],
                    'title' => $product['title'],
                    'price' => (float)$product['price'],
                    'image' => $product['image'],
                    'quantity' => $qty
                ];
            }
            set_flash('success', 'Added ' . $product['title'] . ' to your cart!');
        }
    }
    redirect($_SERVER['REQUEST_URI']);
}

// Search and Filter Params
$search     = trim($_GET['search'] ?? '');
$categoryId = (int)($_GET['category'] ?? 0);
$sortBy     = $_GET['sort'] ?? 'newest';

// Fetch Categories
$catStmt = $db->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $catStmt->fetchAll();

// Build Query
$query = "SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($categoryId > 0) {
    $query .= " AND p.category_id = ?";
    $params[] = $categoryId;
}

$query .= match($sortBy) {
    'price_low' => " ORDER BY p.price ASC",
    'price_high' => " ORDER BY p.price DESC",
    default => " ORDER BY p.created_at DESC"
};

$stmt = $db->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = "Store Catalog";
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Hero Banner -->
<div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-slate-900 via-indigo-950/80 to-slate-900 border border-slate-800 p-8 sm:p-12 mb-12 shadow-2xl">
    <div class="absolute -right-20 -top-20 w-80 h-80 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none"></div>
    <div class="relative z-10 max-w-2xl">
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-950/80 border border-emerald-700/60 text-emerald-400 text-xs font-mono mb-4">
            <i class="fa-solid fa-bolt"></i> Cyber Hardware & Security Tools
        </span>
        <h1 class="text-3xl sm:text-5xl font-black text-white tracking-tight leading-tight">
            Equip Your <span class="bg-gradient-to-r from-emerald-400 via-teal-300 to-indigo-400 bg-clip-text text-transparent">Security Lab</span>
        </h1>
        <p class="mt-4 text-sm sm:text-base text-slate-300 leading-relaxed">
            Browse penetration testing devices, RFID keycloners, wireless adapters, and hardware lab equipment. Test application flows with our in-app wallet system!
        </p>
        <div class="mt-6 flex flex-wrap items-center gap-4">
            <a href="#catalog" class="px-6 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-sm shadow-lg shadow-emerald-500/25 transition-all">
                Explore Catalog
            </a>
            <?php if (!$currentUser): ?>
                <a href="/register.php" class="px-6 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white font-semibold text-sm transition-all">
                    Claim Free $100 Demo Wallet
                </a>
            <?php else: ?>
                <a href="/wallet.php" class="px-6 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-emerald-400 font-semibold text-sm transition-all flex items-center gap-2">
                    <i class="fa-solid fa-wallet"></i> My Wallet: <?= format_price($currentUser['wallet_balance']) ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Catalog Controls -->
<div id="catalog" class="mb-8 space-y-4">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <!-- Category Filter Pills -->
        <div class="flex items-center gap-2 overflow-x-auto pb-2 md:pb-0 scrollbar-none">
            <a href="/index.php?<?= http_build_query(array_merge($_GET, ['category' => 0])) ?>" 
               class="px-4 py-2 rounded-xl text-xs font-semibold whitespace-nowrap transition-all <?= $categoryId === 0 ? 'bg-emerald-500 text-slate-950 font-bold shadow-md shadow-emerald-500/20' : 'bg-slate-900 text-slate-400 hover:text-white border border-slate-800' ?>">
                All Products
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="/index.php?<?= http_build_query(array_merge($_GET, ['category' => $cat['id']])) ?>" 
                   class="px-4 py-2 rounded-xl text-xs font-semibold whitespace-nowrap transition-all <?= $categoryId === (int)$cat['id'] ? 'bg-emerald-500 text-slate-950 font-bold shadow-md shadow-emerald-500/20' : 'bg-slate-900 text-slate-400 hover:text-white border border-slate-800' ?>">
                    <?= sanitize($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Sorting Select -->
        <form action="/index.php" method="GET" class="flex items-center gap-3">
            <?php if ($categoryId > 0): ?><input type="hidden" name="category" value="<?= $categoryId ?>"><?php endif; ?>
            <?php if (!empty($search)): ?><input type="hidden" name="search" value="<?= sanitize($search) ?>"><?php endif; ?>
            <label class="text-xs text-slate-400 font-medium whitespace-nowrap">Sort By:</label>
            <select name="sort" onchange="this.form.submit()" class="bg-slate-900 border border-slate-800 rounded-xl px-3 py-2 text-xs text-slate-200 focus:outline-none focus:border-emerald-500">
                <option value="newest" <?= $sortBy === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
                <option value="price_low" <?= $sortBy === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_high" <?= $sortBy === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
            </select>
        </form>
    </div>
</div>

<!-- Products Grid -->
<?php if (empty($products)): ?>
    <div class="glass-card rounded-3xl p-12 text-center border border-slate-800 my-8">
        <div class="w-16 h-16 bg-slate-900 rounded-2xl flex items-center justify-center mx-auto mb-4 text-slate-500 text-2xl">
            <i class="fa-solid fa-box-open"></i>
        </div>
        <h3 class="text-lg font-bold text-white mb-1">No products found</h3>
        <p class="text-xs text-slate-400 max-w-sm mx-auto mb-6">We couldn't find any items matching your filter criteria. Try searching for something else!</p>
        <a href="/index.php" class="px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold transition-all">Clear Filters</a>
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        <?php foreach ($products as $prod): ?>
            <div class="glass-card rounded-2xl overflow-hidden border border-slate-800/80 hover:border-slate-700 transition-all duration-300 flex flex-col group hover:-translate-y-1 shadow-lg">
                <!-- Product Thumbnail -->
                <div class="relative h-48 bg-slate-900/90 overflow-hidden flex items-center justify-center p-4">
                    <img src="/image_proxy.php?url=<?= urlencode($prod['image']) ?>" 
                         onerror="this.src='/uploads/products/default_product.png';" 
                         alt="<?= sanitize($prod['title']) ?>" 
                         class="max-h-full max-w-full object-contain group-hover:scale-105 transition-transform duration-300">

                    
                    <span class="absolute top-3 left-3 px-2.5 py-1 rounded-md bg-slate-950/80 border border-slate-800 text-[10px] font-mono text-slate-300 backdrop-blur-md">
                        <?= sanitize($prod['category_name']) ?>
                    </span>

                    <?php if ($prod['stock'] <= 0): ?>
                        <span class="absolute top-3 right-3 px-2.5 py-1 rounded-md bg-rose-950/90 border border-rose-800 text-[10px] font-bold text-rose-400 backdrop-blur-md">
                            Out of Stock
                        </span>
                    <?php elseif ($prod['stock'] <= 5): ?>
                        <span class="absolute top-3 right-3 px-2.5 py-1 rounded-md bg-amber-950/90 border border-amber-800 text-[10px] font-bold text-amber-400 backdrop-blur-md">
                            Only <?= $prod['stock'] ?> Left
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Product Body -->
                <div class="p-5 flex-grow flex flex-col justify-between">
                    <div>
                        <h3 class="font-bold text-base text-white group-hover:text-emerald-400 transition-colors line-clamp-1">
                            <a href="/product.php?id=<?= $prod['id'] ?>"><?= sanitize($prod['title']) ?></a>
                        </h3>
                        <p class="text-xs text-slate-400 mt-2 line-clamp-2 leading-relaxed">
                            <?= sanitize($prod['description']) ?>
                        </p>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-800/80 flex items-center justify-between">
                        <div>
                            <span class="text-xs text-slate-500 block">Price</span>
                            <span class="text-lg font-extrabold text-white font-mono"><?= format_price($prod['price']) ?></span>
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="/product.php?id=<?= $prod['id'] ?>" class="p-2.5 rounded-xl bg-slate-800/80 hover:bg-slate-700 text-slate-300 hover:text-white transition-colors text-xs font-semibold" title="View Details">
                                <i class="fa-solid fa-eye"></i>
                            </a>
                            
                            <?php if ($prod['stock'] > 0): ?>
                                <form action="/index.php" method="POST">

                                    <input type="hidden" name="action" value="add_to_cart">
                                    <input type="hidden" name="product_id" value="<?= $prod['id'] ?>">
                                    <button type="submit" class="px-3.5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-xs shadow-md shadow-emerald-500/20 transition-all flex items-center gap-1.5">
                                        <i class="fa-solid fa-cart-plus"></i> Add
                                    </button>
                                </form>
                            <?php else: ?>
                                <button disabled class="px-3 py-2.5 rounded-xl bg-slate-800/50 text-slate-600 text-xs font-semibold cursor-not-allowed">
                                    Sold Out
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
