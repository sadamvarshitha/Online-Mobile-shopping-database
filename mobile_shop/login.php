<?php
include 'db_connect.php';
session_start();
include_once 'includes/site_config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
    $login_statement = mysqli_prepare($conn, 'SELECT user_id, name, password, role FROM users WHERE email = ? LIMIT 1');
    if ($login_statement === false) {
        throw new RuntimeException('Unable to prepare the login query: ' . mysqli_error($conn));
    }
    if (!mysqli_stmt_bind_param($login_statement, 's', $email) || !mysqli_stmt_execute($login_statement)) {
        throw new RuntimeException('Unable to check the login credentials: ' . mysqli_stmt_error($login_statement));
    }

    $login_result = mysqli_stmt_get_result($login_statement);
    if ($login_result === false) {
        throw new RuntimeException('Unable to read the login result: ' . mysqli_stmt_error($login_statement));
    }
    $user = mysqli_fetch_assoc($login_result);
    mysqli_stmt_close($login_statement);

    $stored_password = $user ? (string) $user['password'] : '';
    $password_is_valid = $user && password_verify($password, $stored_password);
    $is_legacy_md5 = $user && preg_match('/^[a-f0-9]{32}$/i', $stored_password) === 1;
    if (!$password_is_valid && $is_legacy_md5) {
        $password_is_valid = hash_equals(strtolower($stored_password), md5($password));
        if ($password_is_valid) {
            $upgraded_password = password_hash($password, PASSWORD_DEFAULT);
            $upgrade_statement = mysqli_prepare($conn, 'UPDATE users SET password = ? WHERE user_id = ? AND password = ?');
            if ($upgrade_statement === false) {
                throw new RuntimeException('Unable to prepare password upgrade: ' . mysqli_error($conn));
            }
            $user_id = (int) $user['user_id'];
            if (!mysqli_stmt_bind_param($upgrade_statement, 'sis', $upgraded_password, $user_id, $stored_password)
                || !mysqli_stmt_execute($upgrade_statement)) {
                throw new RuntimeException('Unable to upgrade the account password: ' . mysqli_stmt_error($upgrade_statement));
            }
            mysqli_stmt_close($upgrade_statement);
        }
    }

    if ($password_is_valid) {
        session_regenerate_id(true);
        $user_role = strtolower(trim((string) $user['role']));
        $_SESSION['user_id'] = (int) $user['user_id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user_role;

        $destination = $user_role === 'admin' ? 'admin/dashboard.php' : 'index.php';
        header('Location: ' . $site_base_url . $destination);
        exit();
    }

    $error = 'Invalid email or password!';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>">
    <title>Login - MobileHub</title>
    <style>
        body {
            background: #f4f7fb;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            padding: 0;
            font-family: '-apple-system', 'Segoe UI', 'Roboto', sans-serif;
        }

        .login-container {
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

        .login-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .login-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .login-logo span {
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

        .login-logo a {
            font-size: 28px;
            font-weight: 700;
            color: #1f5cb8;
            text-decoration: none;
        }

        .login-header h2 {
            font-size: 22px;
            color: #212121;
            margin-bottom: 5px;
        }

        .login-header p {
            color: #878787;
            font-size: 14px;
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

        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .remember-forgot input[type="checkbox"] {
            margin-right: 5px;
        }

        .remember-forgot a {
            color: var(--primary-blue);
            text-decoration: none;
        }

        .remember-forgot a:hover {
            text-decoration: underline;
        }

        .login-btn {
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

        .login-btn:hover {
            background: var(--secondary-blue);
        }

        .login-divider {
            text-align: center;
            margin: 20px 0;
            color: #ccc;
            font-size: 13px;
        }

        .signup-section {
            background: #f8f8f8;
            padding: 20px;
            border-radius: 4px;
            text-align: center;
        }

        .signup-section p {
            color: #878787;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .signup-btn {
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

        .signup-btn:hover {
            background: var(--primary-blue);
            color: white;
        }

        .home-link {
            text-align: center;
            margin-top: 20px;
        }

        .home-link a {
            color: var(--primary-blue);
            font-size: 13px;
            text-decoration: none;
        }

        .home-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 30px 20px;
            }

            .login-header h2 {
                font-size: 20px;
            }
        }
    </style>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>styles.css">
</head>
<body class="auth-page auth-login-page">
<?php include 'includes/site_header.php'; ?>

<div class="auth-shell">
    <section class="auth-showcase">
        <div class="auth-showcase-copy">
            <a class="auth-brand" href="index.php">
                <span aria-hidden="true">📱</span>
                <strong>MobileHub</strong>
            </a>
            <p class="auth-eyebrow">YOUR NEXT UPGRADE STARTS HERE</p>
            <h1>Welcome back</h1>
            <p class="auth-intro-copy">Sign in to pick up where you left off and find a phone that fits your life.</p>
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
        <div class="login-container auth-card">
            <div class="login-header auth-form-header">
                <h2>Login to your account</h2>
                <p>Welcome back to MobileHub</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="error-banner" data-auth-error role="alert">❌ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form class="auth-form" method="POST" action="<?php echo htmlspecialchars($site_base_url . 'login.php', ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form-group">
                    <div class="auth-input-wrap">
                        <span class="auth-input-icon" aria-hidden="true">✉</span>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder=" "
                            autocomplete="email"
                            required
                            autofocus>
                        <label for="email">Email Address</label>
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
                            autocomplete="current-password"
                            required>
                        <label for="password">Password</label>
                        <button class="auth-password-toggle" type="button" data-toggle-password="password" aria-label="Show password" aria-pressed="false">Show</button>
                    </div>
                </div>

                <div class="remember-forgot">
                    <label>
                        <input type="checkbox" name="remember"> Remember me
                    </label>
                    <a href="#">Forgot password?</a>
                </div>

                <button type="submit" class="login-btn auth-submit" data-auth-submit>
                    <span>Login</span><span class="auth-spinner" aria-hidden="true"></span>
                </button>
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

            <div class="login-divider">Don't have an account?</div>

            <div class="signup-section">
                <p>New to MobileHub? Create an account to shop</p>
                <a href="register.php" class="signup-btn">Create Account</a>
            </div>

            <div class="home-link">
                <a href="index.php">← Continue shopping as guest</a>
            </div>
        </div>
    </main>
</div>

<?php include 'includes/site_footer.php'; ?>
</body>
</html>