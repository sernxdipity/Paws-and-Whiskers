<?php
require_once __DIR__ . '/includes/helpers.php';
startAppSession();
require_once __DIR__ . '/config/db_connect.php';

$currentUser = fetchAuthenticatedUser($pdo);
if ($currentUser !== null && $currentUser['Role'] === 'Admin') {
    header('Location: admin.php');
    exit;
}

$csrfToken = getCsrfToken('admin_login_csrf_token');
$error = '';
$emailOld = '';
$infoNotice = '';

if (($_GET['logged_out'] ?? '') === '1') {
    $infoNotice = 'Administrator session ended safely.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '', 'admin_login_csrf_token')) {
        $error = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $emailOld = $email;

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Please enter a valid administrator email and password.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT UserID, FullName, HashedPassword, Role
                 FROM users
                 WHERE Email = ?
                 LIMIT 1'
            );
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (
                !$user ||
                $user['Role'] !== 'Admin' ||
                !password_verify($password, $user['HashedPassword'])
            ) {
                $error = 'Invalid administrator credentials.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['UserID'];
                $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));

                header('Location: admin.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal Login | Paws &amp; Whiskers</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/global.css">
    <style>
        body {
            background-color: #f4f1ea;
        }
        .admin-login-wrapper {
            max-width: 480px;
            margin: 80px auto;
            padding: 0 20px;
        }
        .admin-portal-card {
            background: white;
            border-radius: 25px;
            padding: 44px 40px;
            box-shadow: 0 12px 40px rgba(47, 53, 47, 0.12);
            border-top: 6px solid #2f352f;
        }
        .portal-badge {
            display: inline-block;
            background: #2f352f;
            color: #e4eee2;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.8px;
            padding: 6px 14px;
            border-radius: 20px;
            margin-bottom: 16px;
        }
        .admin-portal-card h1 {
            font-size: 34px;
            color: #2f352f;
            margin-bottom: 8px;
        }
        .admin-portal-card p.portal-subtitle {
            color: #666;
            font-size: 14px;
            margin-bottom: 28px;
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
        }
        .form-group input {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #ddd;
            border-radius: 12px;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            transition: 0.25s;
        }
        .form-group input:focus {
            border-color: #456b4f;
            box-shadow: 0 0 0 3px rgba(69, 107, 79, 0.14);
        }
        .form-group input.invalid {
            border-color: #dc2626;
            background: #fff5f5;
        }
        .field-error {
            color: #c53030;
            font-size: 12px;
            margin-top: 6px;
            font-weight: 500;
            display: none;
        }
        .field-error.visible {
            display: block;
        }
        .alert-success {
            background: #edf7ed;
            color: #2c5e2e;
            border: 1px solid #b9dfc0;
            border-radius: 12px;
            padding: 13px 16px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-error {
            background: #fff1f0;
            color: #a33232;
            border: 1px solid #f1c0c0;
            border-radius: 12px;
            padding: 13px 16px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-warning {
            background: #fff8e8;
            color: #795d29;
            border: 1px solid #ead9ad;
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 22px;
            font-size: 14px;
        }
        .admin-submit-btn {
            width: 100%;
            padding: 14px;
            background: #2f352f;
            color: white;
            border: none;
            border-radius: 25px;
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
            margin-top: 6px;
            transition: 0.25s;
            font-family: inherit;
        }
        .admin-submit-btn:hover {
            background: #456b4f;
        }
        .portal-links {
            display: flex;
            justify-content: space-between;
            margin-top: 24px;
            font-size: 13px;
            color: #666;
        }
        .portal-links a {
            color: #456b4f;
            font-weight: 600;
        }
        .portal-links a:hover {
            text-decoration: underline;
        }
        @media (max-width: 520px) {
            .admin-portal-card {
                padding: 32px 22px;
            }
        }
    </style>
</head>
<body>
    <main class="admin-login-wrapper">
        <div class="admin-portal-card">
            <span class="portal-badge">AUTHORIZED STAFF ONLY</span>
            <h1>Admin Portal</h1>
            <p class="portal-subtitle">
                Sign in with your Paws &amp; Whiskers administrator account to manage salon bookings.
            </p>

            <?php if ($currentUser !== null && $currentUser['Role'] === 'Customer'): ?>
                <div class="alert-warning">
                    You are currently signed in as customer <strong><?= e($currentUser['FullName']) ?></strong>.
                    Please <a href="logout.php" style="text-decoration: underline; font-weight: 600;">sign out</a>
                    first or return to your <a href="dashboard.php" style="text-decoration: underline; font-weight: 600;">Customer Dashboard</a>.
                </div>
            <?php else: ?>

                <?php if ($infoNotice !== ''): ?>
                    <div class="alert-success" role="status">
                        <?= e($infoNotice) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <div class="alert-error" role="alert">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form id="adminLoginForm" method="POST" action="admin_login.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <div class="form-group">
                        <label for="email">Administrator Email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="admin@pawsandwhiskers.my"
                            value="<?= e($emailOld) ?>"
                            required
                        >
                        <span class="field-error" id="emailError">Please enter a valid administrator email.</span>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter administrator password"
                            required
                        >
                        <span class="field-error" id="passwordError">Please enter your password.</span>
                    </div>

                    <button type="submit" class="admin-submit-btn">Access Admin Dashboard</button>
                </form>

            <?php endif; ?>

            <div class="portal-links">
                <a href="index.html">← Back to Website</a>
                <a href="login.php">Customer Sign In</a>
            </div>
        </div>
    </main>

    <script>
        (function () {
            const form = document.getElementById('adminLoginForm');
            if (!form) {
                return;
            }

            const email = document.getElementById('email');
            const password = document.getElementById('password');

            form.addEventListener('submit', function (event) {
                const emailValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim());
                const passwordValid = password.value.length > 0;

                email.classList.toggle('invalid', !emailValid);
                document.getElementById('emailError').classList.toggle('visible', !emailValid);

                password.classList.toggle('invalid', !passwordValid);
                document.getElementById('passwordError').classList.toggle('visible', !passwordValid);

                if (!emailValid || !passwordValid) {
                    event.preventDefault();
                }
            });
        })();
    </script>
</body>
</html>
