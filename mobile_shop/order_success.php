<?php
include 'db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Placed!</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea, #764ba2);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card {
            background: white;
            border-radius: 20px;
            padding: 50px;
            text-align: center;
            max-width: 500px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .success-icon { font-size: 80px; margin-bottom: 20px; }
        h2 { font-size: 30px; color: #333; margin-bottom: 10px; }
        p { color: #666; font-size: 16px; margin-bottom: 25px; }
        .order-id {
            background: #f0f0f0;
            padding: 10px 20px;
            border-radius: 10px;
            font-size: 18px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 25px;
            display: inline-block;
        }
        .btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 12px 30px;
            border-radius: 25px;
            text-decoration: none;
            font-size: 16px;
            display: inline-block;
            margin: 5px;
        }
    </style>
</head>
<body>
<div class="card">
    <div class="success-icon">🎉</div>
    <h2>Order Placed Successfully!</h2>
    <p>Thank you for shopping with us!</p>
    <div class="order-id">
        Order ID: #<?php echo $order_id; ?>
    </div>
    <br>
    <a href="index.php" class="btn">🏠 Continue Shopping</a>
</div>
</body>
</html>