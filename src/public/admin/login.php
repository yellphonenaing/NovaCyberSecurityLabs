<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if (is_admin_logged_in()) {
    redirect('/admin/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginInput = trim($_POST['login_input'] ?? '');

    $password   = $_POST['password'] ?? '';

    if (empty($loginInput) || empty($password)) {
        $error = 'Please enter admin username/email and password.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM admins WHERE username = ? OR email = ?");
        $stmt->execute([$loginInput, $loginInput]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            login_admin($admin['id'], $admin['username']);
            set_flash('success', 'Authenticated as Admin: ' . $admin['full_name']);
            redirect('/admin/index.php');

        } else {
            $error = 'Invalid admin credentials.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal Sign In - NovaShop</title>
    <script src="/assets/js/tailwindcss.js"></script>
    <link rel="stylesheet" href="/assets/css/fontawesome.min.css">
    <link rel="stylesheet" href="/assets/css/fonts.css">

    <style> body { font-family: 'Plus Jakarta Sans', sans-serif; } </style>
</head>
<body class="bg-slate-950 text-slate-100 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full">
        <div class="bg-slate-900/90 border border-slate-800 rounded-3xl p-8 shadow-2xl relative overflow-hidden backdrop-blur-xl">
            <div class="absolute -right-12 -top-12 w-36 h-36 bg-indigo-500/10 rounded-full blur-2xl"></div>

            <div class="text-center mb-8">
                <div class="w-14 h-14 bg-indigo-950/80 border border-indigo-700/60 rounded-2xl flex items-center justify-center mx-auto mb-4 text-indigo-400 shadow-lg shadow-indigo-500/20">
                    <i class="fa-solid fa-user-shield text-2xl"></i>
                </div>
                <h2 class="text-2xl font-extrabold text-white tracking-tight">Admin Portal</h2>
                <p class="text-xs text-slate-400 mt-1">Authorized access to NovaShop control panel</p>
            </div>

            <?php if ($error): ?>
                <div class="mb-6 p-4 rounded-xl bg-rose-950/60 border border-rose-800 text-rose-300 text-sm flex items-center gap-3">
                    <i class="fa-solid fa-circle-exclamation flex-shrink-0 text-rose-400"></i>
                    <span><?= sanitize($error) ?></span>
                </div>
            <?php endif; ?>

            <form action="/admin/login.php" method="POST" class="space-y-5">

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Admin Username / Email</label>
                    <div class="relative">
                        <input type="text" name="login_input" required value="<?= sanitize($_POST['login_input'] ?? '') ?>" placeholder="e.g. admin" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 pl-11 text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-indigo-500 transition-all">
                        <i class="fa-solid fa-user-shield absolute left-4 top-3.5 text-slate-500 text-sm"></i>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Password</label>
                    <div class="relative">
                        <input type="password" name="password" required placeholder="••••••••" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 pl-11 text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:border-indigo-500 transition-all">
                        <i class="fa-solid fa-key absolute left-4 top-3.5 text-slate-500 text-sm"></i>
                    </div>
                </div>

                <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-gradient-to-r from-indigo-600 to-emerald-600 hover:from-indigo-500 hover:to-emerald-500 text-white font-bold text-sm shadow-xl shadow-indigo-500/20 hover:scale-[1.02] active:scale-[0.98] transition-all">
                    Sign In to Dashboard
                </button>
            </form>

            <div class="mt-8 pt-6 border-t border-slate-800 text-center text-xs text-slate-400">
                <a href="/index.php" class="text-slate-400 hover:text-white font-semibold flex items-center justify-center gap-1">
                    <i class="fa-solid fa-arrow-left text-[10px]"></i> Return to Customer Storefront
                </a>
            </div>
        </div>
    </div>

</body>
</html>
