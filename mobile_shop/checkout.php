<?php
include 'db_connect.php';
session_start();
include_once 'includes/site_config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT c.*, m.name, m.price, m.image_url, b.brand_name
        FROM cart c
        JOIN mobiles m ON c.mobile_id = m.mobile_id
        JOIN brands b ON m.brand_id = b.brand_id
        WHERE c.user_id = $user_id";
$result = mysqli_query($conn, $sql);

$total = 0;
$items = [];
while ($row = mysqli_fetch_assoc($result)) {
    $items[] = $row;
    $total  += $row['price'] * $row['quantity'];
}

if (count($items) == 0) {
    header("Location: cart.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_address = mysqli_real_escape_string($conn, $_POST['address']);
    $city         = mysqli_real_escape_string($conn, $_POST['city']);
    $state        = mysqli_real_escape_string($conn, $_POST['state']);
    $pincode      = mysqli_real_escape_string($conn, $_POST['pincode']);
    $payment      = mysqli_real_escape_string($conn, $_POST['payment']);

    $addr_sql = "INSERT INTO addresses (user_id, full_address, city, state, pincode)
                 VALUES ($user_id, '$full_address', '$city', '$state', '$pincode')";
    mysqli_query($conn, $addr_sql);
    $address_id = mysqli_insert_id($conn);

    $order_sql = "INSERT INTO orders (user_id, address_id, total_amount, payment_method)
                  VALUES ($user_id, $address_id, $total, '$payment')";
    mysqli_query($conn, $order_sql);
    $order_id = mysqli_insert_id($conn);

    foreach ($items as $item) {
        mysqli_query($conn, "INSERT INTO order_items 
                            (order_id, mobile_id, quantity, price)
                            VALUES ($order_id, {$item['mobile_id']}, 
                            {$item['quantity']}, {$item['price']})");
        mysqli_query($conn, "UPDATE mobiles 
                            SET stock = stock - {$item['quantity']}
                            WHERE mobile_id = {$item['mobile_id']}");
    }

    mysqli_query($conn, "INSERT INTO payments (order_id, amount, payment_status)
                         VALUES ($order_id, $total, 'success')");

    mysqli_query($conn, "DELETE FROM cart WHERE user_id=$user_id");

    header("Location: order_success.php?order_id=$order_id");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>">
    <title>Checkout - Mobile Shop</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .navbar {
            background: linear-gradient(135deg, #667eea, #764ba2);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
        }
        .navbar h1 { font-size: 24px; }
        .nav-links a {
            color: white;
            text-decoration: none;
            margin-left: 20px;
        }
        .container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 30px;
        }
        .back-btn {
            display: block;
            max-width: 1000px;
            margin: 20px auto 0;
            padding: 0 20px;
            color: #667eea;
            text-decoration: none;
        }
        h2 {
            font-size: 22px;
            margin-bottom: 20px;
            color: #333;
            border-left: 5px solid #667eea;
            padding-left: 10px;
        }
        .card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .form-group { margin-bottom: 15px; }
        label {
            display: block;
            margin-bottom: 6px;
            color: #555;
            font-weight: bold;
            font-size: 14px;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }
        input:focus { border-color: #667eea; outline: none; }
        .payment-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            margin-bottom: 10px;
            cursor: pointer;
        }
        .payment-option:hover { border-color: #667eea; }
        .payment-option input { width: auto; }
        .order-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .order-item img {
            width: 60px;
            height: 60px;
            object-fit: contain;
        }
        .order-item-info { flex: 1; }
        .order-item-info h4 { color: #333; font-size: 14px; }
        .order-item-info p { color: #888; font-size: 12px; }
        .order-item-price { font-weight: bold; color: #667eea; }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .summary-row.total {
            font-size: 20px;
            font-weight: bold;
            color: #667eea;
            border: none;
            margin-top: 10px;
        }
        .btn-order {
            background: linear-gradient(135deg, #f093fb, #f5576c);
            color: white;
            border: none;
            padding: 15px;
            border-radius: 25px;
            font-size: 18px;
            cursor: pointer;
            width: 100%;
            margin-top: 15px;
        }
        .btn-order:hover { opacity: 0.9; }
        footer {
            background: #333;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }
    </style>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>styles.css">
</head>
<body class="checkout-page">

<?php include 'includes/site_header.php'; ?>

<a href="cart.php" class="checkout-back-link">← Back to Cart</a>

<form method="POST" action="<?php echo htmlspecialchars($site_base_url . 'checkout.php', ENT_QUOTES, 'UTF-8'); ?>">
<div class="checkout-container">
    <div>
        <div class="checkout-card">
            <h2>📍 Delivery Address</h2>
            <div class="form-group">
                <label>Full Address</label>
                <input type="text" name="address" 
                       placeholder="House no, Street, Area" required>
            </div>
            <div class="form-group">
                <label>City</label>
                <input type="text" name="city" placeholder="City" required>
            </div>
            <div class="form-group">
                <label>State</label>
                <input type="text" name="state" placeholder="State" required>
            </div>
            <div class="form-group">
                <label>Pincode</label>
                <input type="text" name="pincode" placeholder="Pincode" required>
            </div>
        </div>

        <div class="checkout-card">
            <h2>💳 Payment Method</h2>
            <label class="payment-option">
                <input type="radio" name="payment" 
                       value="Cash on Delivery" checked>
                💵 Cash on Delivery
            </label>
            <label class="payment-option">
                <input type="radio" name="payment" value="UPI">
                📱 UPI Payment
            </label>
            <label class="payment-option">
                <input type="radio" name="payment" value="Credit/Debit Card">
                💳 Credit / Debit Card
            </label>
            <label class="payment-option">
                <input type="radio" name="payment" value="Net Banking">
                🏦 Net Banking
            </label>
        </div>
    </div>

    <div>
        <div class="checkout-card">
            <h2>🧾 Order Summary</h2>
            <?php foreach ($items as $item): ?>
            <div class="order-item">
                <img src="<?php echo $item['image_url']; ?>"
                     alt="<?php echo $item['name']; ?>"
                     onerror="this.src='https://via.placeholder.com/60?text=M'">
                <div class="order-item-info">
                    <h4><?php echo $item['name']; ?></h4>
                    <p>Qty: <?php echo $item['quantity']; ?></p>
                </div>
                <div class="order-item-price">
                    ₹<?php echo number_format($item['price'] * $item['quantity']); ?>
                </div>
            </div>
            <?php endforeach; ?>
            <br>
            <div class="summary-row">
                <span>Subtotal</span>
                <span>₹<?php echo number_format($total); ?></span>
            </div>
            <div class="summary-row">
                <span>Delivery</span>
                <span style="color:green;">FREE</span>
            </div>
            <div class="summary-row total">
                <span>Total</span>
                <span>₹<?php echo number_format($total); ?></span>
            </div>
            <button type="submit" class="btn-order">
                🎉 Place Order
            </button>
        </div>
    </div>
</div>
</form>

<?php include 'includes/site_footer.php'; ?>

</body>
</html>