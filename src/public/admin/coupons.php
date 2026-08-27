<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';


    if ($action === 'create') {
        $code          = strtoupper(trim($_POST['code'] ?? ''));
        $discountType  = $_POST['discount_type'] ?? 'percent';
        $discountValue = (float)($_POST['discount_value'] ?? 0);
        $minSpend      = (float)($_POST['min_spend'] ?? 0);
        $maxUses       = (int)($_POST['max_uses'] ?? 100);
        $expiresAt     = !empty($_POST['expires_at']) ? $_POST['expires_at'] . ' 23:59:59' : null;

        if (empty($code) || $discountValue <= 0) {
            set_flash('danger', 'Coupon code and positive discount value are required.');
        } else {
            $stmt = $db->prepare("INSERT INTO coupons (code, discount_type, discount_value, min_spend, max_uses, expires_at) VALUES (?, ?, ?, ?, ?, ?)");
            try {
                if ($stmt->execute([$code, $discountType, $discountValue, $minSpend, $maxUses, $expiresAt])) {
                    set_flash('success', 'Coupon code "' . $code . '" created!');
                }
            } catch (PDOException $e) {
                set_flash('danger', 'Coupon code already exists.');
            }
        }
        redirect('/admin/coupons.php');
    } elseif ($action === 'toggle_status') {
        $id     = (int)($_POST['coupon_id'] ?? 0);
        $status = (int)($_POST['status'] ?? 0);
        $stmt   = $db->prepare("UPDATE coupons SET is_active = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        set_flash('info', 'Coupon status updated.');
        redirect('/admin/coupons.php');
    } elseif ($action === 'delete') {
        $id   = (int)($_POST['coupon_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM coupons WHERE id = ?");
        $stmt->execute([$id]);
        set_flash('info', 'Coupon deleted.');
        redirect('/admin/coupons.php');
    }
}

// Fetch all coupons
$cpnStmt = $db->query("SELECT * FROM coupons ORDER BY created_at DESC");
$coupons = $cpnStmt->fetchAll();

$adminPageTitle = "Discount Coupons";
require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-8">
    <h1 class="text-2xl font-extrabold text-white tracking-tight">Coupon & Discount Management</h1>
    <p class="text-xs text-slate-400 mt-1">Create promo codes, set percentage or fixed discounts, and track usage counts</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Create Coupon Form -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl h-fit">
        <h3 class="text-base font-bold text-white mb-4 flex items-center gap-2">
            <i class="fa-solid fa-ticket text-indigo-400"></i> Create Promo Coupon
        </h3>

        <form action="/admin/coupons.php" method="POST" class="space-y-4">

            <input type="hidden" name="action" value="create">

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1">Coupon Code</label>
                <input type="text" name="code" required placeholder="e.g. HACKER20" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-sm text-white uppercase font-mono focus:outline-none focus:border-indigo-500">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1">Discount Type</label>
                    <select name="discount_type" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-indigo-500">
                        <option value="percent">Percentage (%)</option>
                        <option value="fixed">Fixed Amount ($)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1">Discount Value</label>
                    <input type="number" name="discount_value" step="0.01" min="0.01" required placeholder="15.00" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-mono focus:outline-none focus:border-indigo-500">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1">Min Spend ($)</label>
                    <input type="number" name="min_spend" step="0.01" value="0.00" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-mono focus:outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1">Max Usage Cap</label>
                    <input type="number" name="max_uses" value="100" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2 text-xs text-white font-mono focus:outline-none focus:border-indigo-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1">Expiration Date</label>
                <input type="date" name="expires_at" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-xs text-white focus:outline-none focus:border-indigo-500">
            </div>

            <button type="submit" class="w-full py-3 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-lg shadow-indigo-600/25 transition-all">
                Publish Coupon
            </button>
        </form>
    </div>

    <!-- Coupons Table -->
    <div class="lg:col-span-2 bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl">
        <h3 class="text-base font-bold text-white mb-6">Existing Coupon Codes</h3>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-slate-950 text-slate-400 font-mono uppercase border-b border-slate-800">
                    <tr>
                        <th class="px-3 py-2.5">Code</th>
                        <th class="px-3 py-2.5">Discount</th>
                        <th class="px-3 py-2.5">Min Spend</th>
                        <th class="px-3 py-2.5">Uses / Max</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-3 py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    <?php foreach ($coupons as $cpn): ?>
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="px-3 py-3 font-mono font-bold text-white"><?= sanitize($cpn['code']) ?></td>
                            <td class="px-3 py-3 font-mono text-emerald-400 font-bold">
                                <?= $cpn['discount_type'] === 'percent' ? (float)$cpn['discount_value'] . '%' : format_price($cpn['discount_value']) ?>
                            </td>
                            <td class="px-3 py-3 font-mono text-slate-400"><?= format_price($cpn['min_spend']) ?></td>
                            <td class="px-3 py-3 font-mono text-slate-300"><?= $cpn['used_count'] ?> / <?= $cpn['max_uses'] ?></td>
                            <td class="px-3 py-3">
                                <form action="/admin/coupons.php" method="POST" class="inline">

                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="coupon_id" value="<?= $cpn['id'] ?>">
                                    <input type="hidden" name="status" value="<?= $cpn['is_active'] ? 0 : 1 ?>">
                                    <button type="submit" class="px-2.5 py-1 rounded text-[10px] font-bold uppercase transition-all <?= $cpn['is_active'] ? 'bg-emerald-950 text-emerald-400 border border-emerald-700/60' : 'bg-rose-950 text-rose-400 border border-rose-800' ?>">
                                        <?= $cpn['is_active'] ? 'Active' : 'Disabled' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="px-3 py-3 text-right">
                                <form action="/admin/coupons.php" method="POST" onsubmit="return confirm('Delete coupon?');" class="inline">

                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="coupon_id" value="<?= $cpn['id'] ?>">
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
