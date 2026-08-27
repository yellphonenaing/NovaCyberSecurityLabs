<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin();

$db = getDB();

// Handle Approve / Reject Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $requestId = (int)($_POST['request_id'] ?? 0);

    if ($requestId > 0) {
        $stmt = $db->prepare("SELECT dr.*, u.username, u.wallet_balance FROM deposit_requests dr JOIN users u ON dr.user_id = u.id WHERE dr.id = ?");
        $stmt->execute([$requestId]);
        $req = $stmt->fetch();

        if ($req && $req['status'] === 'pending') {
            if ($action === 'approve') {
                try {
                    $db->beginTransaction();

                    // 1. Mark request approved
                    $upStmt = $db->prepare("UPDATE deposit_requests SET status = 'approved' WHERE id = ?");
                    $upStmt->execute([$requestId]);

                    // 2. Add wallet balance to user
                    $newBalance = $req['wallet_balance'] + $req['amount'];
                    $balStmt = $db->prepare("UPDATE users SET wallet_balance = ? WHERE id = ?");
                    $balStmt->execute([$newBalance, $req['user_id']]);

                    // 3. Insert transaction log
                    $txStmt = $db->prepare("INSERT INTO wallet_transactions (user_id, type, amount, description) VALUES (?, 'deposit', ?, ?)");
                    $txStmt->execute([
                        $req['user_id'],
                        $req['amount'],
                        'Approved Deposit Request #' . $requestId . ($req['reference_note'] ? ' (' . $req['reference_note'] . ')' : '')
                    ]);

                    $db->commit();
                    set_flash('success', 'Deposit request #' . $requestId . ' approved! Added ' . format_price($req['amount']) . ' to @' . $req['username']);
                } catch (Exception $e) {
                    $db->rollBack();
                    set_flash('danger', 'Failed to approve request: ' . $e->getMessage());
                }
            } elseif ($action === 'reject') {
                $upStmt = $db->prepare("UPDATE deposit_requests SET status = 'rejected' WHERE id = ?");
                $upStmt->execute([$requestId]);
                set_flash('info', 'Deposit request #' . $requestId . ' rejected.');
            }
        }
    }
    redirect('/admin/deposits.php');
}

// Fetch all deposit requests
$requestsStmt = $db->query("SELECT dr.*, u.full_name, u.username, u.email FROM deposit_requests dr JOIN users u ON dr.user_id = u.id ORDER BY dr.created_at DESC");
$requests = $requestsStmt->fetchAll();

$adminPageTitle = "Deposit Requests Management";
require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-8">
    <h1 class="text-2xl font-extrabold text-white tracking-tight">Deposit Requests & Payment Proofs</h1>
    <p class="text-xs text-slate-400 mt-1">Review submitted user payment proof attachments and approve or reject wallet credit requests</p>
</div>

<div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl">
    <h3 class="text-base font-bold text-white mb-6">User Deposit Requests Roster</h3>

    <?php if (empty($requests)): ?>
        <div class="text-center py-12 text-slate-500 text-xs">
            No deposit requests submitted yet.
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-slate-950 text-slate-400 font-mono uppercase border-b border-slate-800">
                    <tr>
                        <th class="px-4 py-3">ID</th>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Amount</th>
                        <th class="px-4 py-3">Reference Note</th>
                        <th class="px-4 py-3">Payment Proof File</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    <?php foreach ($requests as $r): ?>
                        <tr class="hover:bg-slate-800/30 transition-colors">
                            <td class="px-4 py-3.5 font-mono text-slate-500">#<?= $r['id'] ?></td>
                            <td class="px-4 py-3.5">
                                <span class="font-bold text-white block"><?= sanitize($r['full_name']) ?></span>
                                <span class="text-[10px] text-slate-400 font-mono">@<?= sanitize($r['username']) ?></span>
                            </td>
                            <td class="px-4 py-3.5 font-mono font-extrabold text-emerald-400"><?= format_price($r['amount']) ?></td>
                            <td class="px-4 py-3.5 text-slate-300"><?= sanitize($r['reference_note'] ?? 'N/A') ?></td>
                            <td class="px-4 py-3.5">
                               <?php if ($r['proof_file']): ?>
                                <a
                                    href="/uploads/proofs/<?= sanitize($r['proof_file']) ?>"
                                    target="_blank"
                                    class="block"
                                >
                                    <img
                                        src="/uploads/proofs/<?= sanitize($r['proof_file']) ?>"
                                        alt="Proof"
                                        class="w-24 h-24 object-cover rounded-lg border border-slate-700 hover:border-indigo-500 transition-all"
                                        onerror="this.style.display='none';"
                                    >
                                </a>
                            <?php else: ?>
                                <span class="text-slate-500">No Attachment</span>
                            <?php endif; ?>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-slate-400"><?= date('M d, Y H:i', strtotime($r['created_at'])) ?></td>
                            <td class="px-4 py-3.5">
                                <?php if ($r['status'] === 'approved'): ?>
                                    <span class="px-2.5 py-1 rounded text-[10px] font-bold uppercase bg-emerald-950 text-emerald-400 border border-emerald-700/60">Approved</span>
                                <?php elseif ($r['status'] === 'rejected'): ?>
                                    <span class="px-2.5 py-1 rounded text-[10px] font-bold uppercase bg-rose-950 text-rose-400 border border-rose-800">Rejected</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 rounded text-[10px] font-bold uppercase bg-amber-950 text-amber-300 border border-amber-700/60">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <?php if ($r['status'] === 'pending'): ?>
                                    <div class="flex items-center justify-end gap-2">
                                        <form action="/admin/deposits.php" method="POST" class="inline">
                                            <input type="hidden" name="action" value="approve">
                                            <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm transition-colors">
                                                Approve
                                            </button>
                                        </form>
                                        <form action="/admin/deposits.php" method="POST" class="inline">
                                            <input type="hidden" name="action" value="reject">
                                            <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-rose-400 text-xs font-bold transition-colors">
                                                Reject
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="text-slate-500 text-xs">Processed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
