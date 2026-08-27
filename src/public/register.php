<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (is_user_logged_in()) {
    redirect('/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim($_POST['username'] ?? '');

    $email     = trim($_POST['email'] ?? '');
    $fullName  = trim($_POST['full_name'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirmPw = $_POST['confirm_password'] ?? '';

    if (empty($username) || empty($email) || empty($fullName) || empty($password)) {
        $error = 'All fields are required.';
    } elseif ($password !== $confirmPw) {
        $error = 'Passwords do not match.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $error = 'Username or Email is already taken.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, full_name, wallet_balance, status) VALUES (?, ?, ?, ?, 100.00, 'active')");
            if ($stmt->execute([$username, $email, $passwordHash, $fullName])) {
                $newUserId = $db->lastInsertId();
                
                // Add initial deposit record
                $txStmt = $db->prepare("INSERT INTO wallet_transactions (user_id, type, amount, description) VALUES (?, 'deposit', 100.00, 'New Account Welcome Gift Deposit')");
                $txStmt->execute([$newUserId]);

                login_user($newUserId, $username);
                set_flash('success', 'Registration successful! $100 welcome balance added to your wallet.');
                redirect('/index.php');

            } else {
                $error = 'Account creation failed. Please try again.';
            }
        }
    }
}

$pageTitle = "Create Account";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-md mx-auto my-8">
    <div class="glass-card rounded-3xl p-8 shadow-2xl border border-slate-800 relative overflow-hidden">
        <div class="absolute -left-12 -bottom-12 w-36 h-36 bg-indigo-500/10 rounded-full blur-2xl"></div>
        <div class="text-center mb-8">
            <div class="w-14 h-14 bg-indigo-950/80 border border-indigo-700/60 rounded-2xl flex items-center justify-center mx-auto mb-4 text-indigo-400 shadow-lg shadow-indigo-500/20">
                <i class="fa-solid fa-user-plus text-2xl"></i>
            </div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight">Create Account</h2>
            <p class="text-xs text-slate-400 mt-1">Get instant access with $100 starting dummy wallet balance</p>
        </div>

        <?php if ($error): ?>
            <div class="mb-6 p-4 rounded-xl bg-rose-950/60 border border-rose-800 text-rose-300 text-sm flex items-center gap-3">
                <i class="fa-solid fa-circle-exclamation flex-shrink-0 text-rose-400"></i>
                <span><?= sanitize($error) ?></span>
            </div>
        <?php endif; ?>

        <form action="/register.php" method="POST" class="space-y-4">

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Full Name</label>
                <input type="text" name="full_name" required value="<?= sanitize($_POST['full_name'] ?? '') ?>" placeholder="e.g. Alex Mercer" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition-all">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Username</label>
                <input type="text" name="username" required value="<?= sanitize($_POST['username'] ?? '') ?>" placeholder="e.g. alex_hacker" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition-all">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Email Address</label>
                <input type="email" name="email" required value="<?= sanitize($_POST['email'] ?? '') ?>" placeholder="e.g. alex@example.com" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition-all">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Password</label>
                <input type="password" name="password" required placeholder="••••••••" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition-all">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-1.5">Confirm Password</label>
                <input type="password" name="confirm_password" required placeholder="••••••••" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition-all">
            </div>

            <button type="submit" class="w-full mt-2 py-3.5 px-4 rounded-xl bg-gradient-to-r from-emerald-500 to-indigo-600 hover:from-emerald-400 hover:to-indigo-500 text-white font-bold text-sm shadow-xl shadow-emerald-500/20 hover:scale-[1.02] active:scale-[0.98] transition-all">
                Complete Registration
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-800 text-center text-xs text-slate-400">
            Already registered? <a href="/login.php" class="text-emerald-400 font-semibold hover:underline">Sign In</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
