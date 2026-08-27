<?php
declare(strict_types=1);

session_start();

/*
 * Generate this once:
 *
 * echo password_hash('YOUR_PASSWORD_HERE', PASSWORD_ARGON2ID);
 *
 * Then paste the resulting hash here.
 */
const ADMIN_PASSWORD_HASH = '$argon2id$v=19$m=65536,t=4,p=1$LmxYOHBIcjVpNFdPR3NkVw$DbHUzT78tPjg0Gq0KdA5Vwehjw04YRdMvllArstZ5tc';

if (isset($_SESSION['username']) && $_SESSION['username'] === 'admin') {
    $authenticated = true;
} else {
    $authenticated = false;
    $error = null;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $password = $_POST['password'] ?? '';

        if (password_verify($password, ADMIN_PASSWORD_HASH)) {
            session_regenerate_id(true);

            $_SESSION['username'] = 'admin';

            $authenticated = true;
        } else {
            $error = 'Authentication failed. Invalid credentials.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $authenticated ? 'System Compromised' : 'Restricted Area' ?></title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background:
                radial-gradient(circle at top, #182235 0%, #080b12 45%, #05070b 100%);
            color: #e5e7eb;
            font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .card {
            width: min(460px, calc(100% - 32px));
            padding: 38px;
            border: 1px solid #263244;
            border-radius: 18px;
            background: rgba(10, 15, 24, .92);
            box-shadow: 0 25px 80px rgba(0, 0, 0, .45);
        }

        .icon {
            width: 64px;
            height: 64px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-size: 30px;
            background: #172033;
            border: 1px solid #334155;
        }

        h1 {
            margin: 0 0 10px;
            font-size: 27px;
            letter-spacing: -.5px;
        }

        p {
            color: #94a3b8;
            line-height: 1.6;
        }

        label {
            display: block;
            margin: 25px 0 8px;
            font-size: 14px;
            color: #cbd5e1;
        }

        input {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #334155;
            border-radius: 9px;
            outline: none;
            background: #0f172a;
            color: white;
            font-size: 15px;
        }

        input:focus {
            border-color: #64748b;
        }

        button {
            width: 100%;
            margin-top: 16px;
            padding: 13px;
            border: 0;
            border-radius: 9px;
            background: #e2e8f0;
            color: #0f172a;
            font-weight: 700;
            cursor: pointer;
        }

        button:hover {
            background: white;
        }

        .error {
            margin-top: 16px;
            padding: 12px;
            border-radius: 8px;
            background: #2a1215;
            border: 1px solid #7f1d1d;
            color: #fca5a5;
            font-size: 14px;
        }

        .success {
            border-color: #14532d;
        }

        .success .icon {
            background: #052e16;
            border-color: #166534;
        }

        .success h1 {
            color: #86efac;
        }

        .status {
            margin-top: 25px;
            padding: 16px;
            border-radius: 10px;
            background: #07140d;
            border: 1px solid #14532d;
        }

        .status-title {
            color: #86efac;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .status-text {
            margin: 0;
            font-size: 14px;
        }

        .details {
            margin-top: 20px;
            font-family: monospace;
            font-size: 12px;
            color: #64748b;
        }
    </style>
</head>

<body>

<?php if (!$authenticated): ?>

    <div class="card">
        <div class="icon">🔐</div>

        <h1>Restricted Area</h1>

        <p>
            This resource requires administrator authentication.
            Please provide the administrator credentials to continue.
        </p>

        <form method="POST">
            <label for="password">Administrator Password</label>

            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                required
            >

            <button type="submit">
                Authenticate
            </button>
        </form>

        <?php if ($error !== null): ?>
            <div class="error">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
    </div>

<?php else: ?>

    <div class="card success">

        <div class="icon">✓</div>

        <h1>System Compromised</h1>

        <p>
            Administrator access has been successfully obtained.
            The target application is no longer considered secure.
        </p>

        <div class="status">
            <div class="status-title">
                ⚠ Privileged Access Confirmed
            </div>

            <p class="status-text">
                You have successfully compromised this application
                and obtained administrative-level access.
            </p>
        </div>

        <div class="details">
            USER: admin<br>
            STATUS: AUTHENTICATED<br>
            ACCESS: ADMINISTRATOR<br>
            RESULT: PWNED
        </div>

    </div>

<?php endif; ?>

</body>
</html>