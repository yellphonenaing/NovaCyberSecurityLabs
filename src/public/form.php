<?php
/**
 * Form Container Page - NovaShop Vulnerability Lab
 * Vulnerable to File Inclusion (LFI / RFI / Path Traversal) via 'page' parameter
 * Example: /form.php?page=feedback.php
 * Example LFI: /form.php?page=../../../../etc/passwd or php://filter/...
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$page = $_GET['page'] ?? 'feedback.php';

$pageTitle = "Form Portal";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="max-w-4xl mx-auto my-8">
    <?php
    // Vulnerable File Inclusion Implementation
    if (!empty($page)) {
        if (file_exists(__DIR__ . '/' . $page)) {
            include(__DIR__ . '/' . $page);
        } else {
            // Direct un-sanitized include for LFI/RFI/wrapper payloads
            @include($page);
        }
    } else {
        echo '<div class="glass-card rounded-2xl p-6 text-center text-rose-400 text-xs font-mono">Error: No page parameter specified.</div>';
    }
    ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
