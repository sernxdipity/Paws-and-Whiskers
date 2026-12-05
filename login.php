<?php
require_once __DIR__ . '/includes/helpers.php';
startAppSession();
require_once __DIR__ . '/config/db_connect.php';

$nextUrl = sanitizeLocalNextUrl($_GET['next'] ?? ($_POST['next'] ?? ''));

$currentUser = fetchAuthenticatedUser($pdo);
if ($currentUser !== null) {
    redirectAuthenticatedUser($currentUser['Role'], $nextUrl);
}

$csrfToken = getCsrfToken('csrf_token');
$error = '';
$emailOld = '';
$infoNotice = '';

if (($_GET['registered'] ?? '') === '1') {
    $infoNotice = 'Account created successfully! Please sign in with your email and password.';
} elseif (($_GET['logged_out'] ?? '') === '1') {
    $infoNotice = 'You have been signed out safely.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '', 'csrf_token')) {
        $error = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $emailOld = $email;

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Please enter a valid email address and password.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT UserID, FullName, HashedPassword, Role
                 FROM users
                 WHERE Email = ?
                 LIMIT 1'
            );
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['HashedPassword'])) {
                $error = 'Invalid email address or password.';
            } elseif ($user['Role'] === 'Admin') {
                // Admins must authenticate via the dedicated Admin Portal.
                $error = 'Staff accounts must sign in through the Admin Portal.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['UserID'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                redirectAuthenticatedUser($user['Role'], $nextUrl);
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
    <title>Customer Login | Paws &amp; Whiskers</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/global.css">
    <style>
        .auth-header {
            text-align: center;
            padding: 75px 30px 35px;
        }
        .section-label {
            color: #789b75;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 2px;
            margin-bottom: 10px;
        }
        .auth-header h1 {
            font-size: 44px;
            margin-bottom: 12px;
            color: #2f352f;
        }
        .auth-header p.subtitle {
            color: #666;
            max-width: 520px;
            margin: 0 auto;
        }
        .auth-wrapper {
            max-width: 520px;
            margin: 0 auto 100px;
            padding: 0 20px;
        }
        .auth-card {
            background: white;
            padding: 45px;
            border-radius: 25px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
        }
        .form-group {
            margin-bottom: 20px;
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
            border-color: #789b75;
            box-shadow: 0 0 0 3px rgba(120, 155, 117, 0.14);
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
            padding: 14px 18px;
            margin-bottom: 22px;
            font-size: 14px;
            font-weight: 500;
        }
        .alert-error {
            background: #fff1f0;
            color: #a33232;
            border: 1px solid #f1c0c0;
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 22px;
            font-size: 14px;
            font-weight: 500;
        }
        .submit-btn {
            width: 100%;
            padding: 15px;
            background: #789b75;
            color: white;
            border: none;
            border-radius: 25px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            margin-top: 6px;
            transition: 0.3s;
            font-family: inherit;
        }
        .submit-btn:hover {
            background: #5f815c;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(120, 155, 117, 0.28);
        }
        .auth-footer-link {
            text-align: center;
            margin-top: 22px;
            font-size: 14px;
            color: #666;
        }
        .auth-footer-link a {
            color: #567353;
            font-weight: 600;
        }
        .auth-footer-link a:hover {
            text-decoration: underline;
        }
        @media (max-width: 600px) {
            .auth-card {
                padding: 30px 22px;
            }
        }
    </style>
</head>
<body>

    <header>
        <nav class="navbar">
            <a href="index.html" class="logo">🐾Paws &amp; Whiskers</a>
            <button class="menu-toggle" id="menuToggle">☰</button>
            <div class="nav-links" id="navLinks">
                <a href="index.html">Home</a>
                <a href="service.html">Services</a>
                <a href="packages.php">Packages</a>
                <a href="groomers.html">Our Groomers</a>
                <a href="contact.html">Contact</a>
                <a href="booking.php" class="book-btn">Book Appointment</a>
            </div>
        </nav>
    </header>

    <main>
        <section class="auth-header">
            <p class="section-label">WELCOME BACK</p>
            <h1>Customer Sign In</h1>
            <p class="subtitle">
                Access your pet profiles, schedule a spa session, and check real-time booking updates.
            </p>
        </section>

        <section class="auth-wrapper">
            <div class="auth-card">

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

                <form id="loginForm" method="POST" action="login.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="next" value="<?= e($nextUrl) ?>">

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="you@example.com"
                            value="<?= e($emailOld) ?>"
                            required
                        >
                        <span class="field-error" id="emailError">Please enter a valid email address.</span>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            required
                        >
                        <span class="field-error" id="passwordError">Please enter your password.</span>
                    </div>

                    <button type="submit" class="submit-btn">Sign In</button>
                </form>

                <p class="auth-footer-link">
                    New to Paws &amp; Whiskers?
                    <a href="register.php<?= $nextUrl !== '' ? '?next=' . rawurlencode($nextUrl) : '' ?>">
                        Create an account
                    </a>
                </p>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="footer-bottom">
            <p>&copy; 2026 Paws &amp; Whiskers Pet Care &amp; Grooming Centre. All rights reserved.</p>
        </div>
    </footer>

    <script src="js/navigation.js"></script>
    <script>
        (function () {
            const form = document.getElementById('loginForm');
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
