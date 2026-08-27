<?php

require_once __DIR__ . '/config.php';

if (
    !isset($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) ||
    !hash_equals($ADMIN_USER, $_SERVER['PHP_AUTH_USER']) ||
    !hash_equals($ADMIN_PASSWORD, $_SERVER['PHP_AUTH_PW'])
) {
    header('WWW-Authenticate: Basic realm="Admin Area"');
    header('HTTP/1.1 401 Unauthorized');
    header('Content-Type: text/plain; charset=UTF-8');

    echo "Authentication required.\n";
    exit;
}

echo "Welcome, " . htmlspecialchars($ADMIN_USER, ENT_QUOTES, 'UTF-8') . "!\n";