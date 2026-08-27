<?php
/**
 * Database Reset Script
 * NovaShop Security Testing Lab
 *
 * Resets the MySQL database using schema.sql and assigns cryptographically random hex passwords
 * to admin and user accounts, storing credentials strictly in Environment Variables.
 */

require_once __DIR__ . '/config/database.php';

echo "========================================================\n";
echo "       NovaShop Security Lab - Database Reset           \n";
echo "========================================================\n\n";

// Helper for generating cryptographically random hex strings
function generate_hex_password(int $bytes = 16): string {
    return bin2hex(random_bytes($bytes));
}

// Check if MariaDB root password file exists at /root/.mysql_password
$rootPassFromFile = null;
if (file_exists('/root/.mysql_password') && is_readable('/root/.mysql_password')) {
    $content = trim(file_get_contents('/root/.mysql_password'));
    if (preg_match('/MYSQL_ROOT_PASSWORD=(.*)/', $content, $m)) {
        $rootPassFromFile = trim($m[1]);
    } else {
        $rootPassFromFile = $content;
    }
}

// 1. Connect to MySQL Server
$connectUser = getenv('DB_ADMIN_USER') ?: ($rootPassFromFile ? 'root' : DB_USER);
$connectPass = getenv('DB_ADMIN_PASS') !== false ? getenv('DB_ADMIN_PASS') : ($rootPassFromFile ?: DB_PASS);

$pdo = null;
$connectionAttempts = [
    [$connectUser, $connectPass],
    ['root', 'root'],
    ['root', ''],
    [DB_USER, DB_PASS]
];

foreach ($connectionAttempts as $cred) {
    list($u, $p) = $cred;
    try {
        $dsnNoDb = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsnNoDb, $u, $p, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => true
        ]);
        echo "[+] Connected to MySQL server as '{$u}' successfully.\n";
        break;
    } catch (PDOException $e) {
        continue;
    }
}

if (!$pdo) {
    die("[-] Error: Could not connect to MySQL server with any configured credentials.\n");
}


// 2. Read schema.sql
$schemaFile = __DIR__ . '/schema.sql';
if (!file_exists($schemaFile)) {
    die("[-] Error: schema.sql file not found at " . $schemaFile . "\n");
}

$sql = file_get_contents($schemaFile);

echo "[*] Importing schema.sql and re-creating database tables...\n";
try {
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec($sql);
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "[+] Database schema imported successfully.\n";
} catch (PDOException $e) {
    die("[-] Schema Import Failed: " . $e->getMessage() . "\n");
}

$db = $pdo;
$db->exec("USE `" . DB_NAME . "`;");

// 3. Generate or use Environment Passwords
$envAdminPass = getenv('ADMIN_PASSWORD');
$envUserPass  = getenv('USER_PASSWORD') ?: getenv('JOHN_DOE_PASSWORD');
$envAlicePass = getenv('ALICE_PASSWORD') ?: getenv('ALICE_SMITH_PASSWORD');

$adminPassword = $envAdminPass ?: generate_hex_password(16);
$userPassword  = $envUserPass  ?: generate_hex_password(16);
$alicePassword = $envAlicePass ?: generate_hex_password(16);

$adminHash = password_hash($adminPassword, PASSWORD_DEFAULT);
$userHash  = password_hash($userPassword, PASSWORD_DEFAULT);
$aliceHash = password_hash($alicePassword, PASSWORD_DEFAULT);

// 4. Update Passwords in Database
try {
    // Update Admin password
    $stmt = $db->prepare("UPDATE admins SET password_hash = ? WHERE username = 'admin'");
    $stmt->execute([$adminHash]);

    // Update User john_doe password
    $stmtUser = $db->prepare("UPDATE users SET password_hash = ? WHERE username = 'john_doe'");
    $stmtUser->execute([$userHash]);

    // Update User alice_smith password
    $stmtAlice = $db->prepare("UPDATE users SET password_hash = ? WHERE username = 'alice_smith'");
    $stmtAlice->execute([$aliceHash]);

    echo "[+] Web application account passwords updated with secure random hex hashes.\n\n";
} catch (PDOException $e) {
    die("[-] Failed to update account passwords: " . $e->getMessage() . "\n");
}

// 5. Export User & App Environment Variables to /etc/environment (Excluding Root Password)
if (file_exists('/etc/environment') && is_writable('/etc/environment')) {
    $envContent = "ADMIN_USERNAME=admin\n" .
                 "ADMIN_PASSWORD={$adminPassword}\n" .
                 "USER_USERNAME=john_doe\n" .
                 "USER_PASSWORD={$userPassword}\n" .
                 "ALICE_USERNAME=alice_smith\n" .
                 "ALICE_PASSWORD={$alicePassword}\n" .
                 "DB_NAME=" . DB_NAME . "\n" .
                 "DB_USER=" . DB_USER . "\n" .
                 "DB_PASS=" . DB_PASS . "\n";
    @file_put_contents('/etc/environment', $envContent);
}

echo "Database reset complete!\n\n";
