<?php
include 'db_connect.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name     = mysqli_real_escape_string($conn, $_POST['name']);
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $phone    = mysqli_real_escape_string($conn, $_POST['phone']);
    $password = MD5($_POST['password']);
    $confirm  = isset($_POST['confirm']) ? MD5($_POST['confirm']) : '';

    // Validation
    if ($password !== $confirm && !empty($_POST['confirm'])) {
        $error = "Passwords do not match!";
    } else {
        // Check if email already exists
        $check = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");
        if (mysqli_num_rows($check) > 0) {
            $error = "Email already registered!";
        } else {
            $sql = "INSERT INTO users (name, email, phone, password, role) 
                    VALUES ('$name', '$email', '$phone', '$password', 'customer')";
            if (mysqli_query($conn, $sql)) {
                $success = "Account created successfully! Redirecting to login...";
                header("refresh: 2; url=login.php");
            } else {
                $error = "Registration failed. Please try again.";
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
    <title>Sign Up - MobileHub</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        body {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--secondary-blue) 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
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
</head>
<body>

<div class="register-container">
    <div class="register-header">
        <div class="register-logo">
            <span>📱</span>
            <a href="index.php">MobileHub</a>
        </div>
        <h2>Create your account</h2>
        <p>Join millions of shoppers on MobileHub</p>
    </div>

    <?php if (isset($success)): ?>
        <div class="success-banner">✅ <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="error-banner">❌ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="name">Full Name</label>
            <input 
                type="text" 
                id="name" 
                name="name" 
                placeholder="Enter your full name" 
                required
                autofocus>
        </div>

        <div class="form-group">
            <label for="email">Email Address</label>
            <input 
                type="email" 
                id="email" 
                name="email" 
                placeholder="Enter your email" 
                required>
        </div>

        <div class="form-group">
            <label for="phone">Phone Number</label>
            <input 
                type="tel" 
                id="phone" 
                name="phone" 
                placeholder="Enter your 10-digit mobile number" 
                pattern="[0-9]{10}"
                required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input 
                type="password" 
                id="password" 
                name="password" 
                placeholder="Create a strong password" 
                required>
        </div>

        <div class="form-group">
            <label for="confirm">Confirm Password</label>
            <input 
                type="password" 
                id="confirm" 
                name="confirm" 
                placeholder="Re-enter your password" 
                required>
        </div>

        <div class="password-tips">
            <strong>Password must contain:</strong>
            <ul>
                <li>At least 8 characters</li>
                <li>A mix of letters and numbers</li>
            </ul>
        </div>

        <button type="submit" class="register-btn">Create Account</button>

        <p class="terms">
            By creating an account, I agree to the<br>
            <a href="#">Terms & Conditions</a> and <a href="#">Privacy Policy</a>
        </p>
    </form>

    <div class="login-section">
        <p>Already have an account?</p>
        <a href="login.php" class="login-btn">Sign In</a>
    </div>
</div>

</body>
</html>