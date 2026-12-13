<?php
include 'db_connect.php';
session_start();
include_once 'includes/site_config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
    $confirm = isset($_POST['confirm']) ? (string) $_POST['confirm'] : '';

    if ($password !== $confirm) {
        $error = 'Passwords do not match!';
    } else {
        $check_statement = mysqli_prepare($conn, 'SELECT user_id FROM users WHERE email = ? LIMIT 1');
        if ($check_statement === false) {
            throw new RuntimeException('Unable to prepare the email check: ' . mysqli_error($conn));
        }
        if (!mysqli_stmt_bind_param($check_statement, 's', $email) || !mysqli_stmt_execute($check_statement)) {
            throw new RuntimeException('Unable to check the email address: ' . mysqli_stmt_error($check_statement));
        }
        $check_result = mysqli_stmt_get_result($check_statement);
        if ($check_result === false) {
            throw new RuntimeException('Unable to read the email check result: ' . mysqli_stmt_error($check_statement));
        }
        $email_exists = mysqli_num_rows($check_result) > 0;
        mysqli_stmt_close($check_statement);

        if ($email_exists) {
            $error = 'Email already registered!';
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $insert_statement = mysqli_prepare(
                $conn,
                "INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, 'customer')"
            );
            if ($insert_statement === false) {
                throw new RuntimeException('Unable to prepare account registration: ' . mysqli_error($conn));
            }
            if (!mysqli_stmt_bind_param($insert_statement, 'ssss', $name, $email, $phone, $password_hash)
                || !mysqli_stmt_execute($insert_statement)) {
                throw new RuntimeException('Unable to create the account: ' . mysqli_stmt_error($insert_statement));
            }
            mysqli_stmt_close($insert_statement);
            $success = 'Account created successfully! Redirecting to login...';
            header('refresh: 2; url=' . $site_base_url . 'login.php');
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>">
    <title>Sign Up - MobileHub</title>
    <style>
        body {
            background: #f4f7fb;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding: 0;
            font-family: '-apple-system', 'Segoe UI', 'Roboto', sans-serif;
        }

        .register-container {
            background: rgba(255, 255, 255, 0.97);
            backdrop-filter: blur(20px);
            border-radius: 12px;
            box-shadow: 0 8px 32px rgba(31, 92, 184, 0.2), 0 2px 8px rgba(0, 0, 0, 0.15);
            width: 100%;
            max-width: 450px;
            padding: 40px;
            animation: slideUp 0.5s ease-out;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .register-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .register-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .register-logo span {
            font-size: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #1f5cb8, #0c5ba1);
            border-radius: 12px;
            box-shadow: 0 6px 20px rgba(31, 92, 184, 0.3);
            animation: logoFloat 3s ease-in-out infinite;
        }

        @keyframes logoFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
        }

        .register-logo a {
            font-size: 28px;
            font-weight: 700;
            color: #1f5cb8;
            text-decoration: none;
        }

        .register-header h2 {
            font-size: 22px;
            color: #212121;
            margin-bottom: 5px;
        }

        .register-header p {
            color: #878787;
            font-size: 14px;
        }

        .success-banner {
            background: #c8e6c9;
            color: #2e7d32;
            padding: 12px 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 13px;
            text-align: center;
            border-left: 4px solid #2e7d32;
        }

        .error-banner {
            background: #ffebee;
            color: #c62828;
            padding: 12px 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            font-size: 13px;
            text-align: center;
            border-left: 4px solid #c62828;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #212121;
            font-size: 13px;
            font-weight: 600;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #d4d4d4;
            border-radius: 4px;
            font-size: 14px;
            transition: border 0.3s;
            font-family: inherit;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(31, 92, 184, 0.1);
        }

        .form-group input::placeholder {
            color: #ccc;
        }

        .password-tips {
            background: #f5f5f5;
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 12px;
            color: #666;
        }

        .password-tips ul {
            margin-left: 20px;
            margin-top: 5px;
        }

        .password-tips li {
            margin-bottom: 3px;
        }

        .register-btn {
            width: 100%;
            padding: 14px;
            background: var(--primary-blue);
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            margin-bottom: 15px;
        }

        .register-btn:hover {
            background: var(--secondary-blue);
        }

        .terms {
            font-size: 12px;
            color: #878787;
            text-align: center;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .terms a {
            color: var(--primary-blue);
            text-decoration: none;
        }

        .terms a:hover {
            text-decoration: underline;
        }

        .login-section {
            background: #f8f8f8;
            padding: 20px;
            border-radius: 4px;
            text-align: center;
        }

        .login-section p {
            color: #878787;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .login-btn {
            width: 100%;
            padding: 12px;
            background: white;
            color: var(--primary-blue);
            border: 2px solid var(--primary-blue);
            border-radius: 4px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            transition: all 0.3s;
        }

        .login-btn:hover {
            background: var(--primary-blue);
            color: white;
        }

        @media (max-width: 480px) {
            .register-container {
                padding: 30px 20px;
            }

            .register-header h2 {
                font-size: 20px;
            }

            .password-tips {
                font-size: 11px;
            }
        }
    </style>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>styles.css">
</head>
<body class="auth-page auth-register-page">
<?php include 'includes/site_header.php'; ?>

<div class="auth-shell">
    <section class="auth-showcase">
        <div class="auth-showcase-copy">
            <a class="auth-brand" href="index.php">
                <span aria-hidden="true">📱</span>
                <strong>MobileHub</strong>
            </a>
            <p class="auth-eyebrow">A BETTER WAY TO SHOP FOR PHONES</p>
            <h1>Join MobileHub</h1>
            <p class="auth-intro-copy">Create your account for great prices, easy browsing, and a smoother checkout.</p>
            <div class="auth-tagline-rotator" data-auth-taglines aria-label="MobileHub benefits">
                <span class="is-active">20% off on every phone</span>
                <span>Free shipping above ₹500</span>
                <span>Easy 30-day returns</span>
            </div>
            <div class="auth-stats" aria-label="MobileHub highlights">
                <div class="auth-stat">
                    <strong class="auth-stat-number" data-count-up="10" data-count-suffix="k+" data-count-decimals="0">0k+</strong>
                    <span>happy customers</span>
                </div>
                <div class="auth-stat">
                    <strong class="auth-stat-number" data-count-up="4.8" data-count-suffix="★" data-count-decimals="1">0.0★</strong>
                    <span>shopper rating</span>
                </div>
                <div class="auth-stat">
                    <strong class="auth-stat-number">Free</strong>
                    <span>delivery over ₹500</span>
                </div>
            </div>
        </div>
        <div class="auth-phone-stage" aria-hidden="true">
            <div class="auth-phone-orbit auth-phone-orbit-one"></div>
            <div class="auth-phone-orbit auth-phone-orbit-two"></div>
            <span class="auth-mini-phone auth-mini-phone-one"></span>
            <span class="auth-mini-phone auth-mini-phone-two"></span>
            <span class="auth-mini-phone auth-mini-phone-three"></span>
            <span class="auth-mini-phone auth-mini-phone-four"></span>
            <span class="auth-mini-phone auth-mini-phone-five"></span>
            <div class="auth-phone-mockup">
                <div class="auth-phone-speaker"></div>
                <div class="auth-phone-screen">
                    <span class="auth-phone-status">9:41 <span>5G · 100%</span></span>
                    <span class="auth-phone-logo">mh</span>
                    <span class="auth-phone-art">📱</span>
                    <span class="auth-phone-copy">Find your next favorite</span>
                    <span class="auth-phone-button">Explore phones</span>
                </div>
            </div>
            <span class="auth-tech-chip auth-tech-chip-one">5G</span>
            <span class="auth-tech-chip auth-tech-chip-two">120Hz</span>
            <span class="auth-tech-chip auth-tech-chip-three">108MP</span>
            <span class="auth-tech-chip auth-tech-chip-four">5000mAh</span>
        </div>
    </section>

    <main class="auth-panel">
        <div class="register-container auth-card">
            <div class="register-header auth-form-header">
                <h2>Create your account</h2>
                <p>Join the MobileHub community</p>
            </div>

            <?php if (isset($success)): ?>
                <div class="success-banner<?php echo $success === '' ? ' is-empty' : ''; ?>" role="status">✅ <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="error-banner<?php echo $error === '' ? ' is-empty' : ''; ?>" data-auth-error role="alert">❌ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form class="auth-form" method="POST" action="<?php echo htmlspecialchars($site_base_url . 'register.php', ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form-group">
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon" aria-hidden="true">◉</span>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            placeholder=" "
                            autocomplete="name"
                            required
                            autofocus>
                        <label for="name">Full Name</label>
                    </div>
                </div>

                <div class="form-group">
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon" aria-hidden="true">✉</span>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder=" "
                            autocomplete="email"
                            required>
                        <label for="email">Email Address</label>
                    </div>
                </div>

                <div class="form-group">
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon" aria-hidden="true">☎</span>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            placeholder=" "
                            pattern="[0-9]{10}"
                            autocomplete="tel"
                            required>
                        <label for="phone">Phone Number</label>
                    </div>
                </div>

                <div class="form-group">
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon" aria-hidden="true">●</span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder=" "
                            autocomplete="new-password"
                            data-password-strength-input
                            required>
                        <label for="password">Password</label>
                        <button class="auth-password-toggle" type="button" data-toggle-password="password" aria-label="Show password" aria-pressed="false">Show</button>
                    </div>
                    <div class="auth-strength" data-password-strength aria-live="polite">
                        <div class="auth-strength-track"><span></span></div>
                        <span class="auth-strength-label">Password strength</span>
                    </div>
                </div>

                <div class="form-group">
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon" aria-hidden="true">✓</span>
                        <input
                            type="password"
                            id="confirm"
                            name="confirm"
                            placeholder=" "
                            autocomplete="new-password"
                            data-confirm-password
                            required>
                        <label for="confirm">Confirm Password</label>
                        <button class="auth-password-toggle" type="button" data-toggle-password="confirm" aria-label="Show password" aria-pressed="false">Show</button>
                    </div>
                    <span class="auth-match-message" data-password-match aria-live="polite"></span>
                </div>

                <div class="password-tips">
                    <strong>Password must contain:</strong>
                    <ul>
                        <li>At least 8 characters</li>
                        <li>A mix of letters and numbers</li>
                    </ul>
                </div>

                <button type="submit" class="register-btn auth-submit" data-auth-submit>
                    <span>Create Account</span><span class="auth-spinner" aria-hidden="true"></span>
                </button>

                <p class="terms">
                    By creating an account, I agree to the<br>
                    <a href="#">Terms &amp; Conditions</a> and <a href="#">Privacy Policy</a>
                </p>
            </form>

            <div class="auth-social-divider"><span>or continue with</span></div>
            <div class="auth-social-actions">
                <button class="auth-provider-button" type="button" aria-label="Google sign-in, coming soon">
                    <span class="auth-provider-mark auth-google-mark" aria-hidden="true">G</span>
                    <span>Google</span>
                    <span class="auth-provider-tooltip" role="tooltip">Coming soon</span>
                </button>
                <button class="auth-provider-button" type="button" aria-label="Phone OTP sign-in, coming soon">
                    <span class="auth-provider-mark" aria-hidden="true">☎</span>
                    <span>Phone OTP</span>
                    <span class="auth-provider-tooltip" role="tooltip">Coming soon</span>
                </button>
            </div>

            <div class="login-section">
                <p>Already have an account?</p>
                <a href="login.php" class="login-btn">Sign In</a>
            </div>
        </div>
    </main>
</div>

<?php include 'includes/site_footer.php'; ?>
</body>
</html>