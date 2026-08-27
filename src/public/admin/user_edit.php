<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin();

$db = getDB();

$userId = (int)($_GET['id'] ?? 0);
$error = '';

if ($userId <= 0) {
    set_flash('danger', 'Invalid user ID specified.');
    redirect('/admin/users.php');
}

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    set_flash('danger', 'User not found.');
    redirect('/admin/users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $balance  = (float)($_POST['wallet_balance'] ?? 0);
    $status   = $_POST['status'] ?? 'active';
    $password = $_POST['password'] ?? '';

    if (empty($fullName) || empty($username) || empty($email)) {
        $error = 'Full name, username, and email are required.';
    } else {
        try {
            if (!empty($password)) {
                $pwdHash = password_hash($password, PASSWORD_DEFAULT);
                $upStmt = $db->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, wallet_balance = ?, status = ?, password_hash = ? WHERE id = ?");
                $upStmt->execute([$fullName, $username, $email, $balance, $status, $pwdHash, $userId]);
            } else {
                $upStmt = $db->prepare("UPDATE users SET full_name = ?, username = ?, email = ?, wallet_balance = ?, status = ? WHERE id = ?");
                $upStmt->execute([$fullName, $username, $email, $balance, $status, $userId]);
            }

            set_flash('success', 'Updated user profile for @' . $username);
            redirect('/admin/user_edit.php?id=' . $userId);
        } catch (Exception $e) {
            $error = 'Failed to update profile: ' . $e->getMessage();
        }
    }
}

// Fetch user transactions
$txStmt = $db->prepare("SELECT * FROM wallet_transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$txStmt->execute([$userId]);
$userTransactions = $txStmt->fetchAll();

$adminPageTitle = "Edit Customer Profile - @" . $user['username'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-8 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-extrabold text-white tracking-tight">Customer Account Profile Editor</h1>
        <p class="text-xs text-slate-400 mt-1">Modify account identity, contact email, wallet balance, and authentication security</p>
    </div>
    <a href="/admin/users.php" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold">
        <i class="fa-solid fa-arrow-left mr-1"></i> Back to Customers Roster
    </a>
</div>

<?php if ($error): ?>
    <div class="mb-6 p-4 rounded-xl bg-rose-950/60 border border-rose-800 text-rose-300 text-sm flex items-center gap-3">
        <i class="fa-solid fa-circle-exclamation flex-shrink-0 text-rose-400"></i>
        <span><?= sanitize($error) ?></span>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Edit Form Card -->
    <div class="lg:col-span-2 bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl">
        <h3 class="text-base font-bold text-white mb-6 flex items-center gap-2">
            <i class="fa-solid fa-user-pen text-indigo-400"></i> Edit Profile Information (#<?= $user['id'] ?>)
        </h3>

        <form action="/admin/user_edit.php?id=<?= $user['id'] ?>" method="POST" class="space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Full Name</label>
                    <input type="text" name="full_name" required value="<?= sanitize($user['full_name']) ?>" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Username</label>
                    <input type="text" name="username" required value="<?= sanitize($user['username']) ?>" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Email Address</label>
                    <input type="email" name="email" required value="<?= sanitize($user['email']) ?>" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Account Status</label>
                    <select name="status" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500">
                        <option value="active" <?= $user['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="suspended" <?= $user['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Wallet Balance ($)</label>
                    <input type="number" name="wallet_balance" step="0.01" min="0" required value="<?= $user['wallet_balance'] ?>" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white font-mono focus:outline-none focus:border-indigo-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Reset Password (Leave blank to keep)</label>
                    <input type="password" name="password" placeholder="••••••••" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-white focus:outline-none focus:border-indigo-500">
                </div>
            </div>

            <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-xs shadow-lg shadow-indigo-600/25 transition-all">
                Save Profile Changes
            </button>
        </form>
    </div>

    <!-- User Details Summary -->
    <div class="space-y-6">
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl text-center">
            <img src="/uploads/avatars/<?= sanitize($user['avatar']) ?>" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($user['full_name']) ?>&background=0D9488&color=fff';" class="w-20 h-20 rounded-full mx-auto mb-4 object-cover border-2 border-indigo-500">
            <h4 class="font-extrabold text-lg text-white"><?= sanitize($user['full_name']) ?></h4>
            <span class="text-xs text-slate-400 font-mono block mt-0.5">@<?= sanitize($user['username']) ?></span>
            
            <div class="mt-4 pt-4 border-t border-slate-800 grid grid-cols-2 gap-2 text-xs">
                <div>
                    <span class="text-slate-500 block">Balance</span>
                    <span class="font-mono font-bold text-emerald-400"><?= format_price($user['wallet_balance']) ?></span>
                </div>
                <div>
                    <span class="text-slate-500 block">Joined</span>
                    <span class="font-mono text-slate-300"><?= date('M d, Y', strtotime($user['created_at'])) ?></span>
                </div>
            </div>
        </div>

        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 shadow-xl">
            <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-4 border-b border-slate-800 pb-2">Recent Transactions</h4>
            <?php if (empty($userTransactions)): ?>
                <span class="text-xs text-slate-500">No recent transactions.</span>
            <?php else: ?>
                <div class="space-y-3 text-xs">
                    <?php foreach ($userTransactions as $tx): ?>
                        <div class="flex justify-between items-center border-b border-slate-800/50 pb-2">
                            <div>
                                <span class="text-white block font-medium"><?= sanitize($tx['description']) ?></span>
                                <span class="text-[10px] font-mono text-slate-500"><?= date('M d, Y', strtotime($tx['created_at'])) ?></span>
                            </div>
                            <span class="font-mono font-bold <?= in_array($tx['type'], ['deposit', 'refund', 'admin_adjustment']) ? 'text-emerald-400' : 'text-slate-300' ?>">
                                <?= format_price($tx['amount']) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
