<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin();

$db = getDB();

// Handle POST actions: Add, Edit, Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';


    if ($action === 'create') {
        $title       = trim($_POST['title'] ?? '');
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $price       = (float)($_POST['price'] ?? 0);
        $stock       = (int)($_POST['stock'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $imageName   = 'default_product.png';

        $remoteImageUrl = trim($_POST['remote_image_url'] ?? '');
        if (!empty($remoteImageUrl)) {
            // SSRF Vulnerability: Unvalidated file_get_contents on user-supplied URL
            $remoteData = @file_get_contents($remoteImageUrl);
            if ($remoteData !== false) {
                $ext = pathinfo(parse_url($remoteImageUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
                $imageName = 'remote_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                @file_put_contents(__DIR__ . '/../uploads/products/' . $imageName, $remoteData);
                set_flash('info', 'Remote image fetched successfully (' . strlen($remoteData) . ' bytes).');
            } else {
                set_flash('warning', 'Failed to fetch remote image URL.');
            }
        } elseif (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploaded = handle_image_upload($_FILES['image'], __DIR__ . '/../uploads/products/', 'prod');
            if ($uploaded) {
                $imageName = $uploaded;
            }
        }

        if (empty($title) || $categoryId <= 0 || $price < 0) {
            set_flash('danger', 'Please provide valid title, category, and price.');
        } else {
            $stmt = $db->prepare("INSERT INTO products (category_id, title, description, price, stock, image) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$categoryId, $title, $description, $price, $stock, $imageName])) {
                set_flash('success', 'New product created successfully.');
            } else {
                set_flash('danger', 'Failed to create product.');
            }
        }
        redirect('/admin/products.php');
    } elseif ($action === 'update') {
        $id          = (int)($_POST['product_id'] ?? 0);
        $title       = trim($_POST['title'] ?? '');
        $categoryId  = (int)($_POST['category_id'] ?? 0);
        $price       = (float)($_POST['price'] ?? 0);
        $stock       = (int)($_POST['stock'] ?? 0);
        $description = trim($_POST['description'] ?? '');

        // Fetch existing
        $stmt = $db->prepare("SELECT image FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $existingImage = $stmt->fetchColumn();
        $imageName = $existingImage ?: 'default_product.png';

        $remoteImageUrl = trim($_POST['remote_image_url'] ?? '');
        if (!empty($remoteImageUrl)) {
            // SSRF Vulnerability: Unvalidated file_get_contents on user-supplied URL
            $remoteData = @file_get_contents($remoteImageUrl);
            if ($remoteData !== false) {
                $ext = pathinfo(parse_url($remoteImageUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg';
                $imageName = 'remote_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                @file_put_contents(__DIR__ . '/../uploads/products/' . $imageName, $remoteData);
                set_flash('info', 'Remote image fetched successfully (' . strlen($remoteData) . ' bytes).');
            } else {
                set_flash('warning', 'Failed to fetch remote image URL.');
            }
        } elseif (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploaded = handle_image_upload($_FILES['image'], __DIR__ . '/../uploads/products/', 'prod');
            if ($uploaded) {
                $imageName = $uploaded;
            }
        }


        $stmt = $db->prepare("UPDATE products SET category_id = ?, title = ?, description = ?, price = ?, stock = ?, image = ? WHERE id = ?");
        if ($stmt->execute([$categoryId, $title, $description, $price, $stock, $imageName, $id])) {
            set_flash('success', 'Product updated successfully.');
        } else {
            set_flash('danger', 'Failed to update product.');
        }
        redirect('/admin/products.php');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['product_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
        if ($stmt->execute([$id])) {
            set_flash('info', 'Product deleted.');
        } else {
            set_flash('danger', 'Failed to delete product.');
        }
        redirect('/admin/products.php');
    }
}

// Fetch all categories for select dropdown
$catStmt = $db->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $catStmt->fetchAll();

// Fetch all products
$prdStmt = $db->query("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC");
$products = $prdStmt->fetchAll();

$editProduct = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $editStmt = $db->prepare("SELECT * FROM products WHERE id = ?");
    $editStmt->execute([$editId]);
    $editProduct = $editStmt->fetch();
}

$adminPageTitle = "Product Inventory Management";
require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-8 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-extrabold text-white tracking-tight">Product Inventory Management</h1>
        <p class="text-xs text-slate-400 mt-1">Add, update, or remove hardware tools and digital security items</p>
    </div>
    <a href="#product_form" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-lg shadow-indigo-600/25 transition-all">
        <i class="fa-solid fa-plus mr-1"></i> Add New Product
    </a>
</div>

<!-- Product Create / Edit Form -->
<div id="product_form" class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl mb-12">
    <h3 class="text-base font-bold text-white mb-6 flex items-center gap-2">
        <i class="fa-solid fa-pen-to-square text-indigo-400"></i> <?= $editProduct ? 'Edit Product #' . $editProduct['id'] : 'Create New Product Item' ?>
    </h3>

    <form action="/admin/products.php" method="POST" enctype="multipart/form-data" class="space-y-6">

        <input type="hidden" name="action" value="<?= $editProduct ? 'update' : 'create' ?>">
        <?php if ($editProduct): ?>
            <input type="hidden" name="product_id" value="<?= $editProduct['id'] ?>">
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Product Title</label>
                <input type="text" name="title" required value="<?= sanitize($editProduct['title'] ?? '') ?>" placeholder="e.g. Alfa Wireless Adapter" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Category</label>
                <select name="category_id" required class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500">
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($editProduct && $editProduct['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                            <?= sanitize($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Price ($)</label>
                <input type="number" name="price" step="0.01" min="0" required value="<?= $editProduct['price'] ?? '49.99' ?>" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-indigo-500">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Stock Inventory Quantity</label>
                <input type="number" name="stock" min="0" required value="<?= $editProduct['stock'] ?? '10' ?>" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-indigo-500">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Detailed Description</label>
            <textarea name="description" rows="3" placeholder="Enter specs, features, hardware capabilities..." class="w-full bg-slate-950 border border-slate-700 rounded-xl p-4 text-sm text-white focus:outline-none focus:border-indigo-500"><?= sanitize($editProduct['description'] ?? '') ?></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Upload Image File</label>
                <input type="file" name="image" accept="image/*" class="block w-full text-xs text-slate-400 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-800 file:text-indigo-400 hover:file:bg-slate-700 cursor-pointer">
                <?php if ($editProduct && $editProduct['image']): ?>
                    <span class="text-[11px] text-slate-400 mt-1 block">Current file: <code><?= sanitize($editProduct['image']) ?></code></span>
                <?php endif; ?>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">OR Remote Image URL (SSRF Target)</label>
                <input type="text" name="remote_image_url" placeholder="http://127.0.0.1:8001/admin/ or http://..." class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-xs text-white font-mono focus:outline-none focus:border-indigo-500">
                <span class="text-[10px] text-slate-500 mt-1 block">Fetches image directly via server HTTP request</span>
            </div>
        </div>


        <div class="flex items-center gap-4 pt-2">
            <button type="submit" class="px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-lg shadow-indigo-600/25 transition-all">
                <i class="fa-solid fa-floppy-disk mr-1"></i> <?= $editProduct ? 'Save Product Changes' : 'Publish Product' ?>
            </button>
            <?php if ($editProduct): ?>
                <a href="/admin/products.php" class="px-6 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">Cancel Edit</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Products Table -->
<div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl">
    <h3 class="text-base font-bold text-white mb-6">Existing Product Roster</h3>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-slate-300">
            <thead class="bg-slate-950 text-slate-400 font-mono uppercase border-b border-slate-800">
                <tr>
                    <th class="px-4 py-3">ID</th>
                    <th class="px-4 py-3">Thumbnail</th>
                    <th class="px-4 py-3">Title</th>
                    <th class="px-4 py-3">Category</th>
                    <th class="px-4 py-3">Price</th>
                    <th class="px-4 py-3">Stock</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                <?php foreach ($products as $p): ?>
                    <tr class="hover:bg-slate-800/30 transition-colors">
                        <td class="px-4 py-3 font-mono text-slate-500">#<?= $p['id'] ?></td>
                        <td class="px-4 py-3">
                            <img src="/image_proxy.php?url=<?= urlencode($p['image']) ?>" onerror="this.src='/uploads/products/default_product.png';" class="w-10 h-10 object-contain rounded-lg bg-slate-950 p-1">

                        </td>
                        <td class="px-4 py-3 font-bold text-white"><?= sanitize($p['title']) ?></td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-800 text-slate-300 font-mono text-[11px]"><?= sanitize($p['category_name']) ?></span></td>
                        <td class="px-4 py-3 font-mono font-bold text-emerald-400"><?= format_price($p['price']) ?></td>
                        <td class="px-4 py-3 font-mono font-bold <?= $p['stock'] <= 5 ? 'text-rose-400' : 'text-slate-200' ?>"><?= $p['stock'] ?></td>
                        <td class="px-4 py-3 text-right flex items-center justify-end gap-2">
                            <a href="/admin/products.php?edit=<?= $p['id'] ?>#product_form" class="p-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-indigo-400 text-xs font-semibold" title="Edit">
                                <i class="fa-solid fa-pen"></i>
                            </a>
                            <form action="/admin/products.php" method="POST" onsubmit="return confirm('Delete this product permanently?');">

                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <button type="submit" class="p-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-rose-400 text-xs" title="Delete">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
