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
$errors = [];
$old = [
    'full_name' => '',
    'email' => '',
    'phone_number' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '', 'csrf_token')) {
        $errors[] = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $phoneNumber = trim((string) ($_POST['phone_number'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        $old['full_name'] = $fullName;
        $old['email'] = $email;
        $old['phone_number'] = $phoneNumber;

        if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
            $errors[] = 'Full name must be between 2 and 100 characters.';
        }

        if ($email === '' || mb_strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        $digitsOnly = preg_replace('/\D+/', '', $phoneNumber) ?? '';
        if (
            $phoneNumber === '' ||
            strlen($phoneNumber) > 20 ||
            !preg_match('/^[0-9+\-\s()]{8,20}$/', $phoneNumber) ||
            strlen($digitsOnly) < 8
        ) {
            $errors[] = 'Please enter a valid contact phone number (8 to 20 characters).';
        }

        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must be at least 8 characters and include both letters and numbers.';
        }

        if ($password !== $confirmPassword) {
            $errors[] = 'Password confirmation does not match.';
        }

        if (empty($errors)) {
            $checkStmt = $pdo->prepare('SELECT UserID FROM users WHERE Email = ? LIMIT 1');
            $checkStmt->execute([$email]);

            if ($checkStmt->fetch()) {
                $errors[] = 'An account with this email address is already registered.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                try {
                    $insertStmt = $pdo->prepare(
                        "INSERT INTO users (FullName, Email, HashedPassword, PhoneNumber, Role)
                         VALUES (?, ?, ?, ?, 'Customer')"
                    );
                    $insertStmt->execute([
                        $fullName,
                        $email,
                        $hashedPassword,
                        $phoneNumber,
                    ]);

                    $redirectParams = ['registered' => '1'];
                    if ($nextUrl !== '') {
                        $redirectParams['next'] = $nextUrl;
                    }

                    header('Location: login.php?' . http_build_query($redirectParams));
                    exit;
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        $errors[] = 'An account with this email address is already registered.';
                    } else {
                        error_log($e->getMessage());
                        $errors[] = 'Unable to create your account right now. Please try again.';
                    }
                }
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
    <title>Register Account | Paws &amp; Whiskers</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/global.css">
    <style>
        .auth-header {
            text-align: center;
            padding: 70px 30px 35px;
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
            max-width: 560px;
            margin: 0 auto;
        }
        .auth-wrapper {
            max-width: 620px;
            margin: 0 auto 90px;
            padding: 0 20px;
        }
        .auth-card {
            background: white;
            padding: 45px;
            border-radius: 25px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
        }
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        .form-group label {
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
        .field-hint {
            font-size: 12px;
            color: #777;
            margin-top: 6px;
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
        .alert-error {
            background: #fff1f0;
            color: #a33232;
            border: 1px solid #f1c0c0;
            border-radius: 12px;
            padding: 14px 18px;
            margin-bottom: 22px;
            font-size: 14px;
        }
        .alert-error ul {
            margin-left: 18px;
        }
        .submit-btn {
            grid-column: 1 / -1;
            padding: 15px;
            background: #789b75;
            color: white;
            border: none;
            border-radius: 25px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            margin-top: 8px;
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
            margin-top: 24px;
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
            .form-grid {
                grid-template-columns: 1fr;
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
            <p class="section-label">JOIN PAWS &amp; WHISKERS</p>
            <h1>Create Customer Account</h1>
            <p class="subtitle">
                Register once to manage your pet profiles, book grooming appointments, and track your visits in real time.
            </p>
        </section>

        <section class="auth-wrapper">
            <div class="auth-card">

                <?php if (!empty($errors)): ?>
                    <div class="alert-error" role="alert">
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="registerForm" class="form-grid" method="POST" action="register.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="next" value="<?= e($nextUrl) ?>">

                    <div class="form-group full-width">
                        <label for="fullName">Full Name</label>
                        <input
                            type="text"
                            id="fullName"
                            name="full_name"
                            maxlength="100"
                            placeholder="e.g., Aina Sofea"
                            value="<?= e($old['full_name']) ?>"
                            required
                        >
                        <span class="field-error" id="fullNameError">Please enter your full name (at least 2 characters).</span>
                    </div>

                    <div class="form-group full-width">
                        <label for="email">Email Address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            maxlength="255"
                            placeholder="you@example.com"
                            value="<?= e($old['email']) ?>"
                            required
                        >
                        <span class="field-error" id="emailError">Please enter a valid email address.</span>
                    </div>

                    <div class="form-group full-width">
                        <label for="phoneNumber">Phone Number</label>
                        <input
                            type="tel"
                            id="phoneNumber"
                            name="phone_number"
                            maxlength="20"
                            placeholder="e.g., 012-345 6789"
                            value="<?= e($old['phone_number']) ?>"
                            required
                        >
                        <span class="field-error" id="phoneError">Please enter a valid phone number (8–20 characters).</span>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            minlength="8"
                            placeholder="Min. 8 chars"
                            required
                        >
                        <span class="field-hint">At least 8 characters with letters and numbers.</span>
                        <span class="field-error" id="passwordError">Use 8+ characters with at least one letter and one number.</span>
                    </div>

                    <div class="form-group">
                        <label for="confirmPassword">Confirm Password</label>
                        <input
                            type="password"
                            id="confirmPassword"
                            name="confirm_password"
                            minlength="8"
                            placeholder="Re-enter password"
                            required
                        >
                        <span class="field-error" id="confirmPasswordError">Passwords do not match.</span>
                    </div>

                    <button type="submit" class="submit-btn">Create Account</button>
                </form>

                <p class="auth-footer-link">
                    Already registered?
                    <a href="login.php<?= $nextUrl !== '' ? '?next=' . rawurlencode($nextUrl) : '' ?>">
                        Sign in here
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
            const form = document.getElementById('registerForm');
            const fullName = document.getElementById('fullName');
            const email = document.getElementById('email');
            const phone = document.getElementById('phoneNumber');
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirmPassword');

            function setFieldState(input, errorEl, isValid) {
                input.classList.toggle('invalid', !isValid);
                errorEl.classList.toggle('visible', !isValid);
                return isValid;
            }

            form.addEventListener('submit', function (event) {
                const nameVal = fullName.value.trim();
                const emailVal = email.value.trim();
                const phoneVal = phone.value.trim();
                const phoneDigits = phoneVal.replace(/\D/g, '');
                const passVal = password.value;

                const validName = setFieldState(
                    fullName,
                    document.getElementById('fullNameError'),
                    nameVal.length >= 2 && nameVal.length <= 100
                );

                const validEmail = setFieldState(
                    email,
                    document.getElementById('emailError'),
                    /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)
                );

                const validPhone = setFieldState(
                    phone,
                    document.getElementById('phoneError'),
                    /^[0-9+\-\s()]{8,20}$/.test(phoneVal) && phoneDigits.length >= 8
                );

                const validPass = setFieldState(
                    password,
                    document.getElementById('passwordError'),
                    passVal.length >= 8 && /[A-Za-z]/.test(passVal) && /[0-9]/.test(passVal)
                );

                const validConfirm = setFieldState(
                    confirmPassword,
                    document.getElementById('confirmPasswordError'),
                    confirmPassword.value !== '' && confirmPassword.value === passVal
                );

                if (!validName || !validEmail || !validPhone || !validPass || !validConfirm) {
                    event.preventDefault();
                }
            });
        })();
    </script>
</body>
</html>
