<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_user();

$user = get_current_user_data();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');

    $email    = trim($_POST['email'] ?? '');
    $avatar   = $user['avatar'];

    if (empty($fullName) || empty($email)) {
        set_flash('danger', 'Full name and email are required.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', 'Invalid email address format.');
    } else {
        // Handle avatar upload if provided
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = handle_image_upload($_FILES['avatar'], __DIR__ . '/uploads/avatars/', 'avatar');
            if ($uploadResult) {
                $avatar = $uploadResult;
            }
        }

        $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ?, avatar = ? WHERE id = ?");
        if ($stmt->execute([$fullName, $email, $avatar, $user['id']])) {
            set_flash('success', 'Profile updated successfully.');
            redirect('/profile.php');
        } else {
            set_flash('danger', 'Failed to update profile.');
        }
    }
}

$pageTitle = "My Profile Settings";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-2xl mx-auto my-8">
    <div class="glass-card rounded-3xl p-8 border border-slate-800 shadow-2xl">
        <div class="flex items-center gap-6 mb-8 border-b border-slate-800 pb-6">
            <div class="relative group">
                <img src="/uploads/avatars/<?= sanitize($user['avatar']) ?>" 
                     onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($user['full_name']) ?>&background=0D9488&color=fff';" 
                     alt="Avatar" class="w-20 h-20 rounded-2xl object-cover border-2 border-emerald-500/50 shadow-xl">
            </div>
            <div>
                <h2 class="text-2xl font-extrabold text-white tracking-tight"><?= sanitize($user['full_name']) ?></h2>
                <p class="text-xs text-slate-400 font-mono mt-0.5">@<?= sanitize($user['username']) ?></p>
                <span class="inline-block mt-2 px-3 py-1 rounded-full bg-emerald-950/80 border border-emerald-700/60 text-emerald-400 text-xs font-mono font-bold">
                    Wallet: <?= format_price($user['wallet_balance']) ?>
                </span>
            </div>
        </div>

        <form action="/profile.php" method="POST" enctype="multipart/form-data" class="space-y-6">


            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Username (Immutable)</label>
                <input type="text" value="<?= sanitize($user['username']) ?>" disabled class="w-full bg-slate-900/60 border border-slate-800 rounded-xl px-4 py-3 text-sm text-slate-500 font-mono cursor-not-allowed">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Full Name</label>
                <input type="text" name="full_name" required value="<?= sanitize($user['full_name']) ?>" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Email Address</label>
                <input type="email" name="email" required value="<?= sanitize($user['email']) ?>" class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm text-white focus:outline-none focus:border-emerald-500">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-300 mb-2">Upload Profile Avatar Photo</label>
                <input type="file" name="avatar" accept="image/*" class="block w-full text-xs text-slate-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-slate-800 file:text-emerald-400 hover:file:bg-slate-700 cursor-pointer">
                <p class="text-[11px] text-slate-500 mt-1">Supported formats: JPG, PNG, WEBP, GIF. Max 5MB.</p>
            </div>

            <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-sm shadow-xl shadow-emerald-500/20 transition-all flex items-center justify-center gap-2">
                <i class="fa-solid fa-floppy-disk"></i> Save Profile Changes
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
