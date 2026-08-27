<?php
/**
 * Image Proxy Endpoint - NovaShop Vulnerability Component
 * Vulnerable to Server-Side Request Forgery (SSRF) and Local File Inclusion (LFI)
 * Usage: /image_proxy.php?url=<url_or_filepath>
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$url = $_GET['url'] ?? $_GET['file'] ?? '';

if (empty($url)) {
    header("HTTP/1.1 400 Bad Request");
    header("Content-Type: text/plain");
    echo "Error: Missing 'url' parameter. Usage: /image_proxy.php?url=<image_url_or_path>";
    exit;
}

$data = false;

// 1. Try fetching directly via file_get_contents (Vulnerable SSRF & LFI)
$data = @file_get_contents($url);

// 2. Fallback to local upload directory if relative filename provided
if ($data === false) {
    $localFile = __DIR__ . '/uploads/products/' . ltrim($url, '/');
    if (file_exists($localFile)) {
        $data = @file_get_contents($localFile);
    }
}

// 3. Fallback default image
if ($data === false) {
    $defaultFile = __DIR__ . '/uploads/products/default_product.png';
    if (file_exists($defaultFile)) {
        $data = @file_get_contents($defaultFile);
    }
}

if ($data !== false) {
    // Detect MIME type dynamically
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->buffer($data);

    if (!$mime || $mime === 'text/plain' || $mime === 'application/x-empty') {
        // Infer image type by file extension or content snippet
        if (str_contains($data, '<svg')) {
            $mime = 'image/svg+xml';
        } else {
            $mime = 'image/jpeg';
        }
    }

    header("Content-Type: " . $mime);
    header("Content-Length: " . strlen($data));
    echo $data;
    exit;
}

header("HTTP/1.1 404 Not Found");
header("Content-Type: text/plain");
echo "Error: Could not retrieve resource from " . htmlspecialchars($url);
