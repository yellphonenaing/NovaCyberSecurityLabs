<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';


    if ($action === 'create') {
        $name        = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $slug        = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));

        if (empty($name)) {
            set_flash('danger', 'Category name is required.');
        } else {
            $stmt = $db->prepare("INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)");
            try {
                if ($stmt->execute([$name, $slug, $description])) {
                    set_flash('success', 'Category "' . $name . '" created.');
                }
            } catch (PDOException $e) {
                set_flash('danger', 'Category name or slug already exists.');
            }
        }
        redirect('/admin/categories.php');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['category_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
        if ($stmt->execute([$id])) {
            set_flash('info', 'Category deleted.');
        } else {
            set_flash('danger', 'Failed to delete category.');
        }
        redirect('/admin/categories.php');
    }
}

// Fetch categories with product counts
$catStmt = $db->query("SELECT c.*, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON c.id = p.category_id GROUP BY c.id ORDER BY c.name ASC");
$categories = $catStmt->fetchAll();

$adminPageTitle = "Product Categories";
require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-8">
    <h1 class="text-2xl font-extrabold text-white tracking-tight">Category Management</h1>
    <p class="text-xs text-slate-400 mt-1">Organize products into hardware, software, and accessory departments</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Add Category Form -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl h-fit">
        <h3 class="text-base font-bold text-white mb-4 flex items-center gap-2">
            <i class="fa-solid fa-plus-circle text-indigo-400"></i> Add New Category
        </h3>

        <form action="/admin/categories.php" method="POST" class="space-y-4">

            <input type="hidden" name="action" value="create">

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Category Name</label>
                <input type="text" name="name" required placeholder="e.g. Wireless Adapters" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Description</label>
                <textarea name="description" rows="3" placeholder="Brief summary of items in this category..." class="w-full bg-slate-950 border border-slate-700 rounded-xl p-3 text-sm text-white focus:outline-none focus:border-indigo-500"></textarea>
            </div>

            <button type="submit" class="w-full py-3 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-lg shadow-indigo-600/25 transition-all">
                Save Category
            </button>
        </form>
    </div>

    <!-- Category Roster Table -->
    <div class="lg:col-span-2 bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl">
        <h3 class="text-base font-bold text-white mb-6">Existing Categories</h3>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-slate-950 text-slate-400 font-mono uppercase border-b border-slate-800">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Slug</th>
                        <th class="px-4 py-3">Items Count</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    <?php foreach ($categories as $cat): ?>
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="px-4 py-3.5 font-mono text-slate-500">#<?= $cat['id'] ?></td>
                            <td class="px-4 py-3.5 font-bold text-white"><?= sanitize($cat['name']) ?></td>
                            <td class="px-4 py-3.5 font-mono text-slate-400"><?= sanitize($cat['slug']) ?></td>
                            <td class="px-4 py-3.5 font-mono font-bold text-emerald-400"><?= $cat['product_count'] ?> products</td>
                            <td class="px-4 py-3.5 text-right">
                                <form action="/admin/categories.php" method="POST" onsubmit="return confirm('Delete category? Associated products may be removed.');" class="inline">

                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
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
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
