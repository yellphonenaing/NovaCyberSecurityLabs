<?php
/**
 * Feedback Form Component - NovaShop Vulnerability Lab
 * Included by /form.php?page=feedback.php
 * Vulnerable to OS Command Injection in the 'email' input parameter
 */

$msg = '';
$output = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = $_POST['name'] ?? '';
    $email   = $_POST['email'] ?? '';
    $subject = $_POST['subject'] ?? 'User Feedback';
    $message = $_POST['message'] ?? '';

    if (empty($email) || empty($message)) {
        $msg = '<div class="p-4 mb-6 rounded-xl bg-rose-950/80 border border-rose-700 text-rose-300 text-xs font-mono">Email address and feedback message are required.</div>';
    } else {
        // Vulnerable OS Command Injection in $email parameter
        $cmd = "echo " . escapeshellarg($message) . " | mail -s " . escapeshellarg($subject) . " " . $email;
        
        // Execute command and capture output
        $output = shell_exec($cmd . " 2>&1");
        
        $msg = '<div class="p-4 mb-6 rounded-xl bg-emerald-950/80 border border-emerald-700 text-emerald-300 text-xs font-mono font-bold flex items-center gap-2"><i class="fa-solid fa-circle-check text-emerald-400"></i> Feedback submitted successfully! Notification sent to recipient.</div>';
    }
}
?>

<div class="glass-card rounded-3xl p-8 border border-slate-800 shadow-2xl relative overflow-hidden">
    <div class="absolute -right-12 -top-12 w-36 h-36 bg-indigo-500/10 rounded-full blur-2xl"></div>

    <div class="text-center mb-8">
        <div class="w-14 h-14 bg-indigo-950/80 border border-indigo-700/60 rounded-2xl flex items-center justify-center mx-auto mb-4 text-indigo-400 shadow-lg shadow-indigo-500/20">
            <i class="fa-solid fa-comments text-2xl"></i>
        </div>
        <h2 class="text-2xl font-extrabold text-white tracking-tight">Customer Feedback & Support</h2>
        <p class="text-xs text-slate-400 mt-1">Submit feedback, report lab bugs, or request customer assistance</p>
    </div>

    <?= $msg ?>

    <?php if ($output !== null && $output !== ''): ?>
        <div class="mb-6 p-4 rounded-xl bg-slate-900 border border-slate-800 text-xs font-mono text-emerald-400">
            <span class="text-slate-400 block mb-1 font-bold">Mail Subsystem Output Log:</span>
            <pre class="whitespace-pre-wrap text-slate-200"><?= sanitize($output) ?></pre>
        </div>
    <?php endif; ?>

    <form action="/form.php?page=feedback.php" method="POST" class="space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Your Name</label>
                <input type="text" name="name" value="<?= sanitize($_POST['name'] ?? '') ?>" placeholder="e.g. John Doe" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-indigo-500">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Email Address</label>
                <input type="text" name="email" required value="<?= sanitize($_POST['email'] ?? '') ?>" placeholder="user@example.com" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm text-white font-mono focus:outline-none focus:border-indigo-500">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Subject</label>
            <input type="text" name="subject" value="<?= sanitize($_POST['subject'] ?? '') ?>" placeholder="e.g. Platform Bug Report" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-indigo-500">
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Feedback Message</label>
            <textarea name="message" rows="4" required placeholder="Describe your experience or feedback..." class="w-full bg-slate-900 border border-slate-700 rounded-xl p-4 text-sm text-white focus:outline-none focus:border-indigo-500"><?= sanitize($_POST['message'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-gradient-to-r from-indigo-600 to-emerald-600 hover:from-indigo-500 hover:to-emerald-500 text-white font-bold text-sm shadow-xl shadow-indigo-500/20 transition-all flex items-center justify-center gap-2">
            <i class="fa-solid fa-paper-plane"></i> Send Feedback
        </button>
    </form>
</div>
