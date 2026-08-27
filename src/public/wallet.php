<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_user();

$user = get_current_user_data();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float)($_POST['amount'] ?? 0);
    $referenceNote = trim($_POST['reference_note'] ?? '');
    $proofFilename = null;

    if ($amount <= 0 || $amount > 10000) {
        set_flash('danger', 'Invalid deposit amount! Please enter an amount between $1 and $10,000.');
    } else {
        // Arbitrary File Upload: No extension or MIME type validation
        if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
            $origName = basename($_FILES['payment_proof']['name']);
            $randomHex = bin2hex(random_bytes(4));
            $proofFilename = $randomHex . '_' . $origName;
            
            $targetDir = __DIR__ . '/uploads/proofs/';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            move_uploaded_file($_FILES['payment_proof']['tmp_name'], $targetDir . $proofFilename);
        }

        try {
            $stmt = $db->prepare("INSERT INTO deposit_requests (user_id, amount, reference_note, proof_file, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->execute([$user['id'], $amount, $referenceNote, $proofFilename]);

            set_flash('success', 'Deposit request submitted for ' . format_price($amount) . '! Awaiting admin review.');
            redirect('/wallet.php');
        } catch (Exception $e) {
            set_flash('danger', 'Failed to submit deposit request: ' . $e->getMessage());
        }
    }
}

// Fetch user deposit requests
$depStmt = $db->prepare("SELECT * FROM deposit_requests WHERE user_id = ? ORDER BY created_at DESC");
$depStmt->execute([$user['id']]);
$depositRequests = $depStmt->fetchAll();

// Fetch user wallet transaction history
$txStmt = $db->prepare("SELECT * FROM wallet_transactions WHERE user_id = ? ORDER BY created_at DESC");
$txStmt->execute([$user['id']]);
$transactions = $txStmt->fetchAll();


$pageTitle = "In-App Wallet";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-8">
    <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">In-App Digital Wallet</h1>
    <p class="text-xs text-slate-400 mt-1">Deposit virtual lab funds and inspect your financial transaction audit history</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 mb-12">
    <!-- Current Balance Card -->
    <div class="glass-card rounded-3xl p-8 border border-slate-800 shadow-2xl relative overflow-hidden flex flex-col justify-between">
        <div class="absolute -right-12 -top-12 w-40 h-40 bg-emerald-500/10 rounded-full blur-2xl"></div>
        <div>
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Account Balance</span>
                <span class="p-2.5 rounded-xl bg-emerald-950/80 border border-emerald-700/60 text-emerald-400">
                    <i class="fa-solid fa-wallet text-lg"></i>
                </span>
            </div>
            <div class="text-4xl font-black text-white font-mono tracking-tight mb-2">
                <?= format_price($user['wallet_balance']) ?>
            </div>
            <p class="text-xs text-slate-400">Available to spend instantly on storefront checkout</p>
        </div>

        <div class="mt-8 pt-6 border-t border-slate-800/80 flex items-center justify-between text-xs text-slate-400">
            <span>Account Holder:</span>
            <span class="text-white font-bold"><?= sanitize($user['full_name']) ?></span>
        </div>
    </div>

    <!-- Deposit Form Card -->
    <div class="lg:col-span-2 glass-card rounded-3xl p-8 border border-slate-800 shadow-2xl">
        <h3 class="text-base font-bold text-white mb-2 flex items-center gap-2">
            <i class="fa-solid fa-circle-dollar-to-slot text-emerald-400"></i> Deposit Dummy Funds
        </h3>
        <p class="text-xs text-slate-400 mb-6">Select a quick preset amount or input custom dummy funds to top up your balance</p>

        <form action="/wallet.php" method="POST" enctype="multipart/form-data" class="space-y-6">
            <!-- Quick Preset Amount Buttons -->
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Quick Presets</label>
                <div class="grid grid-cols-4 gap-3">
                    <button type="button" onclick="document.getElementById('custom_amount').value=50" class="py-2.5 rounded-xl bg-slate-900 border border-slate-800 hover:border-emerald-500 text-xs font-bold text-slate-300 hover:text-white transition-all">$50</button>
                    <button type="button" onclick="document.getElementById('custom_amount').value=100" class="py-2.5 rounded-xl bg-slate-900 border border-slate-800 hover:border-emerald-500 text-xs font-bold text-slate-300 hover:text-white transition-all">$100</button>
                    <button type="button" onclick="document.getElementById('custom_amount').value=250" class="py-2.5 rounded-xl bg-slate-900 border border-slate-800 hover:border-emerald-500 text-xs font-bold text-slate-300 hover:text-white transition-all">$250</button>
                    <button type="button" onclick="document.getElementById('custom_amount').value=500" class="py-2.5 rounded-xl bg-slate-900 border border-slate-800 hover:border-emerald-500 text-xs font-bold text-slate-300 hover:text-white transition-all">$500</button>
                </div>
            </div>

            <!-- Custom Amount & Note Input -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Custom Amount ($)</label>
                    <div class="relative">
                        <input type="number" id="custom_amount" name="amount" step="0.01" min="1" max="10000" required value="100.00" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 pl-10 text-sm text-white font-mono focus:outline-none focus:border-emerald-500">
                        <span class="absolute left-4 top-3 text-slate-500 font-mono text-sm">$</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Reference Note (Optional)</label>
                    <input type="text" name="reference_note" placeholder="e.g. Bank Transfer Ref #12345" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-emerald-500">
                </div>
            </div>

            <!-- Payment Proof Screenshot Input -->
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Payment Proof Screenshot</label>
                <input type="file" name="payment_proof" class="block w-full text-xs text-slate-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-800 file:text-emerald-400 hover:file:bg-slate-700 cursor-pointer border border-slate-700 rounded-xl bg-slate-900 p-1">
                <span class="text-[11px] text-slate-500 mt-1 block">Upload image or document proof of transaction to accelerate admin approval.</span>
            </div>

            <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-sm shadow-xl shadow-emerald-500/20 transition-all flex items-center justify-center gap-2">
                <i class="fa-solid fa-paper-plane"></i> Submit Deposit Request
            </button>
        </form>
    </div>
</div>

<!-- Deposit Requests History Card -->
<?php if (!empty($depositRequests)): ?>
<div class="glass-card rounded-3xl p-6 sm:p-8 border border-slate-800 shadow-2xl mb-12">
    <h3 class="text-base font-bold text-white mb-6 flex items-center gap-2">
        <i class="fa-solid fa-file-invoice-dollar text-emerald-400"></i> My Deposit Requests
    </h3>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-slate-300">
            <thead class="bg-slate-900/80 text-slate-400 uppercase font-mono border-b border-slate-800">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Amount</th>
                    <th class="px-4 py-3">Reference Note</th>
                    <th class="px-4 py-3">Payment Proof</th>
                    <th class="px-4 py-3 text-right">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/60">
                <?php foreach ($depositRequests as $req): ?>
                    <tr class="hover:bg-slate-800/40 transition-colors">
                        <td class="px-4 py-3.5 font-mono text-slate-400"><?= date('M d, Y H:i', strtotime($req['created_at'])) ?></td>
                        <td class="px-4 py-3.5 font-mono font-extrabold text-emerald-400"><?= format_price($req['amount']) ?></td>
                        <td class="px-4 py-3.5 text-slate-300"><?= sanitize($req['reference_note'] ?? 'N/A') ?></td>
                        <td class="px-4 py-3.5">
                            <?php if (1==2): ?>
                                <a href="/uploads/proofs/<?= sanitize($req['proof_file']) ?>" target="_blank" class="text-indigo-400 hover:underline font-mono text-xs flex items-center gap-1">
                                    <i class="fa-solid fa-file-arrow-down text-xs"></i> <?= sanitize($req['proof_file']) ?>
                                </a>
                            <?php else: ?>
                                <span class="text-slate-500">None</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            <?php if ($req['status'] === 'approved'): ?>
                                <span class="px-2.5 py-1 rounded-md bg-emerald-950/80 border border-emerald-700/60 text-emerald-400 font-bold uppercase text-[10px]">Approved</span>
                            <?php elseif ($req['status'] === 'rejected'): ?>
                                <span class="px-2.5 py-1 rounded-md bg-rose-950/80 border border-rose-800 text-rose-400 font-bold uppercase text-[10px]">Rejected</span>
                            <?php else: ?>
                                <span class="px-2.5 py-1 rounded-md bg-amber-950/80 border border-amber-700/60 text-amber-300 font-bold uppercase text-[10px]">Pending</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>


<!-- Transaction Audit History -->
<div class="glass-card rounded-3xl p-6 sm:p-8 border border-slate-800 shadow-2xl">
    <h3 class="text-base font-bold text-white mb-6 flex items-center gap-2">
        <i class="fa-solid fa-clock-rotate-left text-indigo-400"></i> Wallet Transaction Audit Log
    </h3>

    <?php if (empty($transactions)): ?>
        <div class="text-center py-8 text-slate-500 text-xs font-medium">
            No transactions logged yet.
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-slate-900/80 text-slate-400 uppercase font-mono border-b border-slate-800">
                    <tr>
                        <th class="px-4 py-3">Date & Time</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Description</th>
                        <th class="px-4 py-3 text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    <?php foreach ($transactions as $tx): ?>
                        <tr class="hover:bg-slate-800/40 transition-colors">
                            <td class="px-4 py-3.5 font-mono text-slate-400"><?= date('M d, Y H:i', strtotime($tx['created_at'])) ?></td>
                            <td class="px-4 py-3.5">
                                <?php if ($tx['type'] === 'deposit'): ?>
                                    <span class="px-2.5 py-1 rounded-md bg-emerald-950/80 border border-emerald-700/60 text-emerald-400 font-bold uppercase text-[10px]">Deposit</span>
                                <?php elseif ($tx['type'] === 'purchase'): ?>
                                    <span class="px-2.5 py-1 rounded-md bg-indigo-950/80 border border-indigo-700/60 text-indigo-300 font-bold uppercase text-[10px]">Purchase</span>
                                <?php elseif ($tx['type'] === 'admin_adjustment'): ?>
                                    <span class="px-2.5 py-1 rounded-md bg-amber-950/80 border border-amber-700/60 text-amber-400 font-bold uppercase text-[10px]">Admin Adjust</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-1 rounded-md bg-slate-800 text-slate-300 font-bold uppercase text-[10px]"><?= sanitize($tx['type']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3.5"><?= sanitize($tx['description']) ?></td>
                            <td class="px-4 py-3.5 text-right font-mono font-bold <?= in_array($tx['type'], ['deposit', 'refund', 'admin_adjustment']) ? 'text-emerald-400' : 'text-slate-300' ?>">
                                <?= in_array($tx['type'], ['deposit', 'refund', 'admin_adjustment']) ? '+' : '-' ?><?= format_price($tx['amount']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
