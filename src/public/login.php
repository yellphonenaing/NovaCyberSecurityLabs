<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (is_user_logged_in()) {
    redirect('/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginInput = trim($_POST['login_input'] ?? '');

    $password   = $_POST['password'] ?? '';

    if (empty($loginInput) || empty($password)) {
        $error = 'Please enter your username or email and password.';
    } else {
        $db = getDB();
        try {
            // Vulnerable unescaped string concatenation for Error-Based SQL Injection testing
            $sql = "SELECT * FROM users WHERE username = '$loginInput' OR email = '$loginInput'";
            $result = $db->query($sql);

            if ($result === false) {
                $errInfo = $db->errorInfo();
                $error = "SQL Error: " . $errInfo[2];
            } else {
                $user = $result->fetch();
                if ($user && password_verify($password, $user['password_hash'])) {
                    if ($user['status'] === 'suspended') {
                        $error = 'Your account has been suspended. Please contact customer support.';
                    } else {
                        login_user($user['id'], $user['username']);
                        set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
                        redirect('/index.php');
                    }
                } else {
                    $error = 'Invalid credentials. Please try again.';
                }
            }
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}


$pageTitle = "Sign In";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-md mx-auto my-12">
    <div class="glass-card rounded-3xl p-8 shadow-2xl border border-slate-800 relative overflow-hidden">
        <div class="absolute -right-12 -top-12 w-36 h-36 bg-emerald-500/10 rounded-full blur-2xl"></div>
        <div class="text-center mb-8">
            <div class="w-14 h-14 bg-emerald-950/80 border border-emerald-700/60 rounded-2xl flex items-center justify-center mx-auto mb-4 text-emerald-400 shadow-lg shadow-emerald-500/20">
                <i class="fa-solid fa-right-to-bracket text-2xl"></i>
            </div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight">Customer Login</h2>
            <p class="text-xs text-slate-400 mt-1">Access your NovaShop wallet, order history & sandbox lab tools</p>
        </div>

        <?php if ($error): ?>
            <div class="mb-6 p-4 rounded-xl bg-rose-950/80 border border-rose-700 text-rose-300 text-xs font-mono flex items-start gap-3 overflow-x-auto">
                <i class="fa-solid fa-bug flex-shrink-0 text-rose-400 mt-0.5"></i>
                <span class="whitespace-pre-wrap font-mono"><?= $error ?></span>
            </div>
        <?php endif; ?>


        <form action="/login.php" method="POST" class="space-y-5">

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Username or Email</label>
                <div class="relative">
                    <input type="text" name="login_input" required value="<?= sanitize($_POST['login_input'] ?? '') ?>" placeholder="e.g. john_doe or john@example.com" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 pl-11 text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition-all">
                    <i class="fa-solid fa-user absolute left-4 top-3.5 text-slate-500 text-sm"></i>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Password</label>
                <div class="relative">
                    <input type="password" name="password" required placeholder="••••••••" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 pl-11 text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-emerald-500 transition-all">
                    <i class="fa-solid fa-lock absolute left-4 top-3.5 text-slate-500 text-sm"></i>
                </div>
            </div>

            <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-gradient-to-r from-emerald-500 to-indigo-600 hover:from-emerald-400 hover:to-indigo-500 text-white font-bold text-sm shadow-xl shadow-emerald-500/20 hover:scale-[1.02] active:scale-[0.98] transition-all">
                Sign In to Account
            </button>
        </form>

        <div class="mt-8 pt-6 border-t border-slate-800 text-center text-xs text-slate-400">
            Don't have an account? <a href="/register.php" class="text-emerald-400 font-semibold hover:underline">Register now</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
