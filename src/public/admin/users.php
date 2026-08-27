<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';


    if ($action === 'adjust_wallet') {
        $userId      = (int)($_POST['user_id'] ?? 0);
        $adjType     = $_POST['adj_type'] ?? 'add';
        $amount      = (float)($_POST['amount'] ?? 0);
        $description = trim($_POST['description'] ?? 'Admin Manual Adjustment');

        if ($userId <= 0 || $amount <= 0) {
            set_flash('danger', 'Please select a valid user and positive adjustment amount.');
        } else {
            $uStmt = $db->prepare("SELECT wallet_balance, username FROM users WHERE id = ?");
            $uStmt->execute([$userId]);
            $usr = $uStmt->fetch();

            if ($usr) {
                try {
                    $db->beginTransaction();

                    $newBalance = ($adjType === 'add') ? ($usr['wallet_balance'] + $amount) : max(0.0, $usr['wallet_balance'] - $amount);
                    $upStmt = $db->prepare("UPDATE users SET wallet_balance = ? WHERE id = ?");
                    $upStmt->execute([$newBalance, $userId]);

                    $txStmt = $db->prepare("INSERT INTO wallet_transactions (user_id, type, amount, description) VALUES (?, 'admin_adjustment', ?, ?)");
                    $txStmt->execute([
                        $userId,
                        ($adjType === 'add' ? $amount : -$amount),
                        $description . ' (Admin Adjust)'
                    ]);

                    $db->commit();
                    set_flash('success', 'Adjusted wallet for user @' . $usr['username'] . '. New balance: ' . format_price($newBalance));
                } catch (Exception $e) {
                    $db->rollBack();
                    set_flash('danger', 'Failed to adjust wallet: ' . $e->getMessage());
                }
            }
        }
        redirect('/admin/users.php');
    } elseif ($action === 'toggle_status') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $status = $_POST['status'] ?? 'active';
        $stmt   = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
        $stmt->execute([$status, $userId]);
        set_flash('info', 'User status updated to ' . $status);
        redirect('/admin/users.php');
    }
}

// Fetch all users
$usrStmt = $db->query("SELECT * FROM users ORDER BY id DESC");
$users = $usrStmt->fetchAll();

$selectedUser = null;
if (isset($_GET['adjust_user'])) {
    $selId = (int)$_GET['adjust_user'];
    $sStmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $sStmt->execute([$selId]);
    $selectedUser = $sStmt->fetch();
}

$adminPageTitle = "Customer & Wallet Management";
require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-8">
    <h1 class="text-2xl font-extrabold text-white tracking-tight">Customer Roster & Wallet Management</h1>
    <p class="text-xs text-slate-400 mt-1">Manage user account statuses and manually credit/debit user internal wallet balances</p>
</div>

<!-- Manual Wallet Adjustment Card -->
<div id="wallet_form" class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl mb-12">
    <h3 class="text-base font-bold text-white mb-4 flex items-center gap-2">
        <i class="fa-solid fa-wallet text-indigo-400"></i> Manual Wallet Balance Adjustment
    </h3>

    <form action="/admin/users.php" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">

        <input type="hidden" name="action" value="adjust_wallet">

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1">Target Customer</label>
            <select name="user_id" required class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2.5 text-xs text-white focus:outline-none focus:border-indigo-500">
                <option value="">-- Select Customer --</option>
                <?php foreach ($users as $u): ?>
                    <option value="<?= $u['id'] ?>" <?= ($selectedUser && $selectedUser['id'] == $u['id']) ? 'selected' : '' ?>>
                        <?= sanitize($u['full_name']) ?> (@<?= sanitize($u['username']) ?>) - <?= format_price($u['wallet_balance']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1">Adjustment Type</label>
            <select name="adj_type" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2.5 text-xs text-white focus:outline-none focus:border-indigo-500">
                <option value="add">Credit (+ Add Funds)</option>
                <option value="deduct">Debit (- Deduct Funds)</option>
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1">Amount ($)</label>
            <input type="number" name="amount" step="0.01" min="0.01" required placeholder="50.00" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-3 py-2.5 text-xs text-white font-mono focus:outline-none focus:border-indigo-500">
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-transparent mb-1">Action</label>
            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-lg shadow-indigo-600/25 transition-all">
                Execute Adjustment
            </button>
        </div>
    </form>
</div>

<!-- Users Table -->
<div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl">
    <h3 class="text-base font-bold text-white mb-6">Registered Customers Roster</h3>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-slate-300">
            <thead class="bg-slate-950 text-slate-400 font-mono uppercase border-b border-slate-800">
                <tr>
                    <th class="px-4 py-3">User ID</th>
                    <th class="px-4 py-3">Customer Name</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Wallet Balance</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Joined Date</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                <?php foreach ($users as $u): ?>
                    <tr class="hover:bg-slate-800/30 transition-colors">
                        <td class="px-4 py-3 font-mono text-slate-500">#<?= $u['id'] ?></td>
                        <td class="px-4 py-3 flex items-center gap-3">
                            <img src="/uploads/avatars/<?= sanitize($u['avatar']) ?>" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($u['full_name']) ?>&background=0D9488&color=fff';" class="w-8 h-8 rounded-full object-cover">
                            <div>
                                <span class="font-bold text-white block"><?= sanitize($u['full_name']) ?></span>
                                <span class="text-[10px] text-slate-400 font-mono">@<?= sanitize($u['username']) ?></span>
                            </div>
                        </td>
                        <td class="px-4 py-3 font-mono text-slate-300"><?= sanitize($u['email']) ?></td>
                        <td class="px-4 py-3 font-mono font-extrabold text-emerald-400"><?= format_price($u['wallet_balance']) ?></td>
                        <td class="px-4 py-3">
                            <span class="px-2.5 py-1 rounded text-[10px] font-bold uppercase <?= $u['status'] === 'active' ? 'bg-emerald-950 text-emerald-400 border border-emerald-700/60' : 'bg-rose-950 text-rose-400 border border-rose-800' ?>">
                                <?= sanitize($u['status']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 font-mono text-slate-400"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                        <td class="px-4 py-3 text-right flex items-center justify-end gap-2">
                            <a href="/view_profile.php?id=<?= $u['id'] ?>" target="_blank" class="px-2.5 py-1.5 rounded-lg bg-emerald-950/80 hover:bg-emerald-900 border border-emerald-700/60 text-emerald-300 text-xs font-semibold" title="View Public Profile">
                                <i class="fa-solid fa-eye mr-1"></i> View
                            </a>
                            <a href="/admin/user_edit.php?id=<?= $u['id'] ?>" class="px-2.5 py-1.5 rounded-lg bg-indigo-950/80 hover:bg-indigo-900 border border-indigo-700/60 text-indigo-300 text-xs font-semibold" title="Edit Profile">
                                <i class="fa-solid fa-pen-to-square mr-1"></i> Edit
                            </a>

                            <a href="/admin/users.php?adjust_user=<?= $u['id'] ?>#wallet_form" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-indigo-300 text-xs font-semibold" title="Adjust Wallet">
                                <i class="fa-solid fa-wallet mr-1"></i> Balance
                            </a>

                            <form action="/admin/users.php" method="POST" class="inline">

                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                <input type="hidden" name="status" value="<?= $u['status'] === 'active' ? 'suspended' : 'active' ?>">
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">
                                    <?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?>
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
