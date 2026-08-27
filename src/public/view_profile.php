<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$userId = (int)($_GET['id'] ?? 0);

if ($userId <= 0) {
    set_flash('danger', 'Invalid or missing user ID.');
    redirect('/index.php');
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$profileUser = $stmt->fetch();

if (!$profileUser) {
    set_flash('danger', 'The requested user profile does not exist.');
    redirect('/index.php');
}

// Fetch user order statistics for profile display
$orderStmt = $db->prepare("SELECT COUNT(*) as total_orders, COALESCE(SUM(total_amount), 0) as total_spent FROM orders WHERE user_id = ?");
$orderStmt->execute([$userId]);
$orderStats = $orderStmt->fetch();

$currentUser = get_current_user_data();
$isOwnProfile = $currentUser && ((int)$currentUser['id'] === (int)$profileUser['id']);

$pageTitle = sanitize($profileUser['full_name']) . " (@" . sanitize($profileUser['username']) . ")";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-6">
    <a href="/index.php" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-400 hover:text-white transition-colors">
        <i class="fa-solid fa-arrow-left"></i> Back to Storefront
    </a>
</div>

<div class="max-w-3xl mx-auto my-6">
    <div class="glass-card rounded-3xl p-8 border border-slate-800 shadow-2xl relative overflow-hidden">
        <div class="absolute -right-16 -top-16 w-48 h-48 bg-emerald-500/10 rounded-full blur-3xl"></div>

        <!-- Profile Header -->
        <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6 mb-8 border-b border-slate-800 pb-8 text-center sm:text-left">
            <div class="relative">
                <img src="/uploads/avatars/<?= sanitize($profileUser['avatar']) ?>" 
                     onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($profileUser['full_name']) ?>&background=0D9488&color=fff';" 
                     alt="<?= sanitize($profileUser['full_name']) ?>" 
                     class="w-24 h-24 rounded-2xl object-cover border-2 border-emerald-500/50 shadow-2xl">
                <span class="absolute -bottom-2 -right-2 px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase tracking-wider <?= $profileUser['status'] === 'active' ? 'bg-emerald-950 text-emerald-400 border border-emerald-700/60' : 'bg-rose-950 text-rose-400 border border-rose-700/60' ?>">
                    <?= sanitize($profileUser['status']) ?>
                </span>
            </div>

            <div class="flex-1 space-y-2">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h1 class="text-2xl font-extrabold text-white tracking-tight"><?= sanitize($profileUser['full_name']) ?></h1>
                        <p class="text-sm text-emerald-400 font-mono font-semibold">@<?= sanitize($profileUser['username']) ?></p>
                    </div>
                    <?php if ($isOwnProfile): ?>
                        <a href="/profile.php" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-emerald-300 text-xs font-bold border border-slate-700 inline-flex items-center gap-2 self-center sm:self-start">
                            <i class="fa-solid fa-pen-to-square"></i> Edit Profile
                        </a>
                    <?php endif; ?>
                </div>

                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-4 pt-2 text-xs text-slate-400">
                    <span class="flex items-center gap-1.5">
                        <i class="fa-solid fa-envelope text-slate-500"></i> <?= sanitize($profileUser['email']) ?>
                    </span>
                    <span class="flex items-center gap-1.5">
                        <i class="fa-solid fa-calendar-days text-slate-500"></i> Joined <?= date('M d, Y', strtotime($profileUser['created_at'])) ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Metrics & Details Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
            <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-5 text-center">
                <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider block mb-1">Wallet Balance</span>
                <span class="text-2xl font-extrabold text-emerald-400 font-mono"><?= format_price($profileUser['wallet_balance']) ?></span>
            </div>

            <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-5 text-center">
                <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider block mb-1">Total Orders</span>
                <span class="text-2xl font-extrabold text-white font-mono"><?= (int)$orderStats['total_orders'] ?></span>
            </div>

            <div class="bg-slate-900/80 border border-slate-800 rounded-2xl p-5 text-center">
                <span class="text-xs uppercase font-semibold text-slate-400 tracking-wider block mb-1">Total Spent</span>
                <span class="text-2xl font-extrabold text-indigo-400 font-mono"><?= format_price((float)$orderStats['total_spent']) ?></span>
            </div>
        </div>

        <!-- Account Metadata -->
        <div class="bg-slate-900/40 border border-slate-800 rounded-2xl p-6">
            <h3 class="text-xs font-bold text-slate-300 uppercase tracking-wider mb-4 flex items-center gap-2">
                <i class="fa-solid fa-id-card text-emerald-400"></i> Public Profile Summary
            </h3>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <dt class="text-slate-500 font-medium mb-1">User ID</dt>
                    <dd class="text-slate-200 font-mono">#<?= (int)$profileUser['id'] ?></dd>
                </div>
                <div>
                    <dt class="text-slate-500 font-medium mb-1">Account Role</dt>
                    <dd class="text-emerald-400 font-semibold uppercase font-mono">Verified Customer</dd>
                </div>
                <div>
                    <dt class="text-slate-500 font-medium mb-1">Registered Email</dt>
                    <dd class="text-slate-200 font-mono"><?= sanitize($profileUser['email']) ?></dd>
                </div>
                <div>
                    <dt class="text-slate-500 font-medium mb-1">Account Status</dt>
                    <dd class="font-semibold uppercase font-mono <?= $profileUser['status'] === 'active' ? 'text-emerald-400' : 'text-rose-400' ?>">
                        <?= sanitize($profileUser['status']) ?>
                    </dd>
                </div>
            </dl>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
