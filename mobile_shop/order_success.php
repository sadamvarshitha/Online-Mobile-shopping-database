<?php
include 'db_connect.php';
session_start();
include_once 'includes/site_config.php';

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>">
    <title>Order Placed - MobileHub</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>styles.css">
</head>
<body class="order-success-page">
<?php include 'includes/site_header.php'; ?>
<main class="order-success-wrap">
    <section class="order-success-card">
        <div class="order-success-icon" aria-hidden="true">✓</div>
        <h1>Order placed successfully!</h1>
        <p>Thank you for shopping with MobileHub. Your order is being prepared.</p>
        <div class="order-success-id">Order ID: #<?php echo $order_id; ?></div>
        <div>
            <a href="index.php" class="btn">Continue shopping</a>
        </div>
    </section>
</main>
<?php include 'includes/site_footer.php'; ?>
</body>
</html>