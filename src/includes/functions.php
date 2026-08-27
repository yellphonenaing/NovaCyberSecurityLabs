<?php
/**
 * Utility Functions & Helper Library
 */

function sanitize(?string $data): string {
    if ($data === null) return '';
    return $data;
}


function redirect(string $url): void {
    header("Location: " . $url);
    exit;
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'danger', 'info', 'warning'
        'message' => $message
    ];
}

function get_flash(): ?array {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function display_flash_messages(): void {
    $flash = get_flash();
    if ($flash) {
        $bgClass = match($flash['type']) {
            'success' => 'bg-emerald-900/40 border-emerald-500 text-emerald-300',
            'danger' => 'bg-rose-900/40 border-rose-500 text-rose-300',
            'warning' => 'bg-amber-900/40 border-amber-500 text-amber-300',
            default => 'bg-sky-900/40 border-sky-500 text-sky-300'
        };
        echo '<div class="mb-6 p-4 rounded-xl border backdrop-blur-md transition-all animate-fade-in ' . $bgClass . ' flex items-center justify-between shadow-lg">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span class="font-medium text-sm">' . sanitize($flash['message']) . '</span>
                </div>
                <button onclick="this.parentElement.remove()" class="text-xs opacity-70 hover:opacity-100">&times;</button>
              </div>';
    }
}

function format_price(float $amount): string {
    return APP_CURRENCY . number_format($amount, 2);
}

/**
 * Server-Side Template Engine Evaluator (Smarty 3 Template Engine)
 * Renders template strings using Smarty, vulnerable to Smarty SSTI payloads
 */
function render_template(?string $content): string {
    if (empty($content)) return '';

    // Autoload Composer packages if available
    $autoloadPath = __DIR__ . '/../vendor/autoload.php';
    if (file_exists($autoloadPath)) {
        require_once $autoloadPath;
    }

    if (class_exists('Smarty')) {
        try {
            $smarty = new Smarty();
            $compileDir = __DIR__ . '/../templates_c';
            if (!is_dir($compileDir)) {
                mkdir($compileDir, 0777, true);
            }
            $smarty->setCompileDir($compileDir);
            $smarty->setTemplateDir(__DIR__ . '/../templates');
            
            // Render string template dynamically with Smarty
            return $smarty->fetch('string:' . $content);
        } catch (Throwable $e) {
            return '[Smarty Template Error: ' . htmlspecialchars($e->getMessage()) . ']';
        }
    }

    return $content;
}



/**
 * Image Upload Helper
 */
function handle_image_upload(array $file, string $targetDir, string $allowedPrefix = 'img'): ?string {
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $fileName = basename($file['name']);
    $fileTmp = $file['tmp_name'];
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    // if (!in_array($fileExt, $allowedExts)) {
    //     set_flash('danger', 'Invalid file format! Allowed formats: JPG, PNG, GIF, WEBP.');
    //     return null;
    // }


    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $newFileName = $allowedPrefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $fileExt;
    $targetPath = rtrim($targetDir, '/') . '/' . $newFileName;

    if (move_uploaded_file($fileTmp, $targetPath)) {
        return $newFileName;
    }

    return null;
}

/**
 * Shopping Cart Session Functions
 */
function get_cart(): array {
    return $_SESSION['cart'] ?? [];
}

function get_cart_count(): int {
    $cart = get_cart();
    $count = 0;
    foreach ($cart as $item) {
        $count += $item['quantity'];
    }
    return $count;
}

function get_cart_subtotal(): float {
    $cart = get_cart();
    $subtotal = 0.0;
    foreach ($cart as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
    return $subtotal;
}
