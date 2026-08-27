<?php
/**
 * Bot Simulation Portal - NovaShop Vulnerability Lab
 * Allows testing automated admin and user bot actions (XSS / SSRF / CSRF triggers).
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$title = 'Bot Simulator - NovaShop Lab';

$result = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role      = $_POST['role'] ?? 'admin';
    $action    = $_POST['action'] ?? '';
    $customUrl = trim($_POST['custom_url'] ?? '');

    if (!empty($customUrl)) {
        $action = 'custom_url';
        $targetUrl = $customUrl;
    } else {
        if ($action === 'admin_users') {
            $targetUrl = 'http://127.0.0.1/admin/users.php';
        } elseif ($action === 'admin_deposits') {
            $targetUrl = 'http://127.0.0.1/admin/deposits.php';
        } elseif ($action === 'user_profile') {
            $targetUrl = 'http://127.0.0.1/view_profile.php?id=1';
        } else {
            $action = 'custom_url';
            $targetUrl = 'http://127.0.0.1/index.php';
        }
    }

    // Role Restriction: Customer bot (john_doe) cannot visit admin panel URLs (/admin/)
    if ($role === 'user' && (strpos(strtolower($targetUrl), '/admin') !== false)) {
        $error = "Access Restricted: Standard customer bot (john_doe) is not authorized to visit admin panel URLs (/admin/). Please choose a public user URL.";
    } else {
        // Call local Python Bot API Service on 127.0.0.1:5000
        $botApiUrl = 'http://127.0.0.1:5000/visit';
        $postPayload = json_encode([
            'role'   => $role,
            'url'    => $targetUrl,
            'action' => $action
        ]);

        $ch = curl_init($botApiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postPayload,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 15
        ]);

        $response = curl_exec($ch);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            $error = "Bot service error: " . $curlErr;
        } else {
            $result = json_decode($response, true);
        }
    }
}


require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-5xl mx-auto space-y-8 py-6">
    <!-- Header Title -->
    <div class="glass-card rounded-3xl p-8 border border-slate-800 shadow-2xl relative overflow-hidden">
        <div class="absolute -right-16 -top-16 w-48 h-48 bg-emerald-500/10 rounded-full blur-3xl"></div>
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-emerald-500 to-indigo-600 flex items-center justify-center text-white text-2xl font-bold shadow-lg shadow-emerald-500/20">
                <i class="fa-solid fa-robot"></i>
            </div>
            <div>
                <h1 class="text-3xl font-extrabold text-white tracking-tight">Bot Simulation Portal</h1>
                <p class="text-sm text-slate-400 mt-1">Simulate automated visits by Administrator or Customer bots to test lab vulnerability payloads (XSS, CSRF, SSRF).</p>
            </div>
        </div>
    </div>

    <!-- Simulator Form -->
    <div class="glass-card rounded-3xl p-8 border border-slate-800 shadow-xl">
        <form action="/bot_simulator.php" method="POST" class="space-y-6">
            <!-- Bot Role Selector -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-3">
                    <i class="fa-solid fa-user-shield text-emerald-400 mr-1"></i> Select Bot Actor Profile
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <label class="relative flex items-center p-4 rounded-2xl bg-slate-900/80 border border-slate-700/80 cursor-pointer hover:border-emerald-500/50 transition-all">
                        <input type="radio" name="role" value="admin" checked class="w-4 h-4 text-emerald-500 bg-slate-800 border-slate-600 focus:ring-emerald-500">
                        <div class="ml-3">
                            <span class="block text-sm font-bold text-white">Administrator Bot</span>
                            <span class="block text-xs text-slate-400 mt-0.5">Visits pages authenticated with superadmin JWT (`admin_token`)</span>
                        </div>
                    </label>

                    <label class="relative flex items-center p-4 rounded-2xl bg-slate-900/80 border border-slate-700/80 cursor-pointer hover:border-indigo-500/50 transition-all">
                        <input type="radio" name="role" value="user" class="w-4 h-4 text-indigo-500 bg-slate-800 border-slate-600 focus:ring-indigo-500">
                        <div class="ml-3">
                            <span class="block text-sm font-bold text-white">Customer Bot (john_doe)</span>
                            <span class="block text-xs text-slate-400 mt-0.5">Visits pages authenticated as standard user JWT (`user_token`)</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Target Action / URL -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-300 mb-3">
                    <i class="fa-solid fa-link text-indigo-400 mr-1"></i> Target Simulation Action
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 mb-4">
                    <button type="button" onclick="setPreset('admin_users', 'http://127.0.0.1/admin/users.php')" class="p-3 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-white hover:border-slate-700 text-left text-xs font-semibold flex items-center gap-2 transition-all">
                        <i class="fa-solid fa-users text-emerald-400"></i> Admin: Users
                    </button>

                    <button type="button" onclick="setPreset('admin_deposits', 'http://127.0.0.1/admin/deposits.php')" class="p-3 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-white hover:border-slate-700 text-left text-xs font-semibold flex items-center gap-2 transition-all">
                        <i class="fa-solid fa-wallet text-indigo-400"></i> Admin: Proofs
                    </button>

                    <button type="button" onclick="setPreset('user_profile', 'http://127.0.0.1/view_profile.php?id=1')" class="p-3 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-white hover:border-slate-700 text-left text-xs font-semibold flex items-center gap-2 transition-all">
                        <i class="fa-solid fa-id-card text-sky-400"></i> User: Profile
                    </button>

                    <button type="button" onclick="setPreset('custom_url', '')" class="p-3 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-white hover:border-slate-700 text-left text-xs font-semibold flex items-center gap-2 transition-all">
                        <i class="fa-solid fa-terminal text-amber-400"></i> Custom URL
                    </button>
                </div>

                <div class="relative">
                    <input type="text" id="custom_url" name="custom_url" placeholder="http://127.0.0.1/form.php?page=feedback.php or custom payload URL" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm text-white font-mono focus:outline-none focus:border-emerald-500">
                    <input type="hidden" id="action" name="action" value="custom_url">
                </div>

            </div>

            <!-- Submit Button -->
            <button type="submit" class="w-full py-4 px-6 rounded-2xl bg-gradient-to-r from-emerald-500 via-teal-600 to-indigo-600 hover:from-emerald-400 hover:to-indigo-500 text-white font-extrabold text-sm shadow-xl shadow-emerald-500/20 transition-all flex items-center justify-center gap-2">
                <i class="fa-solid fa-play"></i> Trigger Bot Simulation
            </button>
        </form>
    </div>

    <!-- Error Alert -->
    <?php if ($error): ?>
        <div class="p-4 rounded-2xl bg-rose-950/80 border border-rose-800 text-rose-300 text-xs font-mono flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation text-rose-400 text-sm"></i>
            <?= sanitize($error) ?>
        </div>
    <?php endif; ?>

    <!-- Simulation Results Log -->
    <?php if ($result): ?>
        <div class="glass-card rounded-3xl p-8 border border-slate-800 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-4">
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-emerald-500 animate-ping"></span>
                    <h3 class="text-lg font-bold text-white">Browser Execution Log Report</h3>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 rounded-lg text-xs font-mono font-bold bg-indigo-950/80 border border-indigo-700/80 text-indigo-300">
                        Mode: <?= sanitize($result['mode'] ?? 'playwright_chromium') ?>
                    </span>
                    <span class="px-3 py-1 rounded-lg text-xs font-mono font-bold bg-slate-900 border border-slate-800 text-emerald-400">
                        Duration: <?= sanitize($result['response_time_ms'] ?? 0) ?> ms
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 text-xs font-mono">
                <div class="p-3 bg-slate-900 rounded-xl border border-slate-800">
                    <span class="text-slate-500 block mb-1">Actor Role</span>
                    <span class="text-indigo-400 font-bold uppercase"><?= sanitize($result['role'] ?? '') ?></span>
                </div>
                <div class="p-3 bg-slate-900 rounded-xl border border-slate-800">
                    <span class="text-slate-500 block mb-1">HTTP Status Code</span>
                    <span class="text-emerald-400 font-bold"><?= sanitize($result['http_status'] ?? '200') ?></span>
                </div>
                <div class="p-3 bg-slate-900 rounded-xl border border-slate-800">
                    <span class="text-slate-500 block mb-1">Page Title</span>
                    <span class="text-slate-200 font-bold truncate block"><?= sanitize($result['page_title'] ?? 'N/A') ?></span>
                </div>
                <div class="p-3 bg-slate-900 rounded-xl border border-slate-800">
                    <span class="text-slate-500 block mb-1">Cookies Acquired via Web Login</span>
                    <span class="text-sky-400 font-bold"><?= sanitize(implode(', ', $result['cookies_acquired'] ?? $result['cookies_sent'] ?? [])) ?></span>
                </div>

            </div>


            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-2">Target URL Visited</span>
                <div class="p-3 rounded-xl bg-slate-900 border border-slate-800 text-xs font-mono text-emerald-300 break-all">
                    <?= sanitize($result['target_url'] ?? '') ?>
                </div>
            </div>

           
        </div>
    <?php endif; ?>

</div>

<script>
function setPreset(actionName, url) {
    document.getElementById('action').value = actionName;
    document.getElementById('custom_url').value = url;
}
</script>

<?php require_once __DIR__ . '/../includes/header.php'; ?>
