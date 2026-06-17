<?php
include 'db_connect.php';
session_start();

// If not logged in redirect to login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ADD TO CART
if (isset($_POST['add_to_cart'])) {
    $mobile_id = intval($_POST['product_id']);

    // Check if already in cart
    $check = mysqli_query($conn, "SELECT * FROM cart 
                                  WHERE user_id=$user_id 
                                  AND mobile_id=$mobile_id");
    if (mysqli_num_rows($check) > 0) {
        // Increase quantity
        mysqli_query($conn, "UPDATE cart SET quantity = quantity + 1 
                             WHERE user_id=$user_id 
                             AND mobile_id=$mobile_id");
    } else {
        // Add new item
        mysqli_query($conn, "INSERT INTO cart (user_id, mobile_id, quantity) 
                             VALUES ($user_id, $mobile_id, 1)");
    }
    header("Location: cart.php?added=1");
    exit();
}

// REMOVE FROM CART
if (isset($_GET['action']) && $_GET['action'] == 'remove') {
    $cart_id = intval($_GET['cart_id']);
    mysqli_query($conn, "DELETE FROM cart WHERE cart_id=$cart_id AND user_id=$user_id");
    header("Location: cart.php");
    exit();
}

// UPDATE QUANTITY
if (isset($_GET['action']) && $_GET['action'] == 'update') {
    $cart_id  = intval($_GET['cart_id']);
    $quantity = intval($_GET['qty']);
    if ($quantity < 1) $quantity = 1;
    mysqli_query($conn, "UPDATE cart SET quantity=$quantity 
                         WHERE cart_id=$cart_id AND user_id=$user_id");
    header("Location: cart.php");
    exit();
}

// GET CART ITEMS
$sql = "SELECT c.*, m.name, m.price, m.image_url, m.stock, b.brand_name
        FROM cart c
        JOIN mobiles m ON c.mobile_id = m.mobile_id
        JOIN brands b ON m.brand_id = b.brand_id
        WHERE c.user_id = $user_id";
$result = mysqli_query($conn, $sql);

$total = 0;
$total_discount = 0;
$items = [];
while ($row = mysqli_fetch_assoc($result)) {
    $items[] = $row;
    $discount = round($row['price'] * 0.2);
    $final_price = $row['price'] - $discount;
    $total += $final_price * $row['quantity'];
    $total_discount += $discount * $row['quantity'];
}

$grand_total = $total;
$delivery_charge = $total > 500 ? 0 : 99;
$grand_total += $delivery_charge;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - MobileHub</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .cart-container {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 20px;
            margin-bottom: 40px;
        }

        .cart-items-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 4px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            padding: 20px;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .cart-header {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #212121;
            border-bottom: 1px solid #ececec;
            padding-bottom: 15px;
        }

        .cart-item {
            display: flex;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #ececec;
            transition: background 0.3s;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .cart-item:hover {
            background: #f8f8f8;
            padding: 15px;
            margin: 0 -15px;
        }

        .cart-item-image {
            width: 100px;
            height: 100px;
            background: #f8f8f8;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .cart-item-image img {
            max-width: 90%;
            max-height: 90%;
            object-fit: contain;
        }

        .cart-item-details {
            flex: 1;
        }

        .cart-item-brand {
            font-size: 12px;
            color: #878787;
            margin-bottom: 5px;
        }

        .cart-item-name {
            font-size: 14px;
            font-weight: 600;
            color: #212121;
            margin-bottom: 8px;
        }

        .cart-item-price-section {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .cart-item-final-price {
            font-weight: 700;
            color: #212121;
        }

        .cart-item-original-price {
            color: #878787;
            text-decoration: line-through;
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .qty-btn {
            width: 32px;
            height: 32px;
            border: 1px solid #d4d4d4;
            background: white;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }

        .qty-btn:hover {
            background: #f0f0f0;
        }

        .qty-display {
            font-weight: 600;
            min-width: 30px;
            text-align: center;
        }

        .cart-item-actions {
            display: flex;
            gap: 15px;
            font-size: 13px;
        }

        .action-link {
            color: #1f5cb8;
            text-decoration: none;
            cursor: pointer;
            transition: color 0.3s;
        }

        .action-link:hover {
            color: #0c5ba1;
            text-decoration: underline;
        }

        .action-link.remove {
            color: #ff523c;
        }

        .action-link.remove:hover {
            color: #d41f0f;
        }

        /* Price Summary Sidebar */
        .price-details-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(245, 250, 255, 0.95));
            backdrop-filter: blur(10px);
            border-radius: 4px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            padding: 20px;
            position: sticky;
            top: 80px;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .price-details-card h3 {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 15px;
            color: #212121;
        }

        .price-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            font-size: 13px;
            color: #404040;
        }

        .price-row.total {
            background: #f8f8f8;
            padding: 12px;
            border-radius: 4px;
            margin-top: 10px;
            font-weight: 700;
            color: #212121;
            border-top: 1px solid #ececec;
            font-size: 15px;
        }

        .price-row .discount {
            color: #388e3c;
            font-weight: 600;
        }

        .checkout-btn {
            width: 100%;
            background: #fbb034;
            color: #212121;
            border: none;
            padding: 14px;
            border-radius: 4px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 15px;
            transition: background 0.3s;
        }

        .checkout-btn:hover {
            background: #f0963f;
        }

        .continue-shopping {
            width: 100%;
            background: white;
            color: #1f5cb8;
            border: 1px solid #1f5cb8;
            padding: 12px;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 10px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            transition: all 0.3s;
        }

        .continue-shopping:hover {
            background: #f0f6ff;
        }

        .empty-cart-container {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(245, 250, 255, 0.95));
            backdrop-filter: blur(10px);
            border-radius: 4px;
            padding: 60px 20px;
            text-align: center;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .empty-cart-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }

        .empty-cart-text {
            font-size: 18px;
            color: #212121;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .empty-cart-subtext {
            color: #878787;
            margin-bottom: 30px;
        }

        .shop-now-btn {
            display: inline-block;
            background: #1f5cb8;
            color: white;
            padding: 12px 40px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.3s;
        }

        .shop-now-btn:hover {
            background: #0c5ba1;
        }

        .success-banner {
            background: linear-gradient(135deg, #c8e6c9, #a5d6a7);
            color: #2e7d32;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            text-align: center;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(44, 125, 50, 0.2);
            border-left: 4px solid #2e7d32;
        }

        @media (max-width: 768px) {
            .cart-container {
                grid-template-columns: 1fr;
            }

            .price-details-card {
                position: static;
            }
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <a href="index.php" class="navbar-brand">
        <span>📱</span> MobileHub
    </a>
    
    <div class="search-container">
        <input type="text" placeholder="Search for mobiles..." id="searchInput">
        <button onclick="search()">Search</button>
    </div>

    <div class="nav-links">
        <a href="index.php" class="nav-link">Home</a>
        <a href="cart.php" class="nav-link">
            🛒 Cart (<?php echo count($items); ?>)
        </a>
        <?php if (isset($_SESSION['user_name'])): ?>
            <a href="#" class="nav-link">👤 <?php echo htmlspecialchars($_SESSION['user_name']); ?></a>
            <a href="logout.php" class="nav-link">Logout</a>
        <?php else: ?>
            <a href="login.php" class="nav-link btn-login">Login</a>
        <?php endif; ?>
    </div>
</nav>

<div style="max-width: 1200px; margin: 0 auto; padding: 20px 15px;">
    <!-- Success Message -->
    <?php if (isset($_GET['added'])): ?>
        <div class="success-banner">✅ Item added to cart successfully!</div>
    <?php endif; ?>

    <?php if (count($items) == 0): ?>
        <!-- Empty Cart -->
        <div class="empty-cart-container">
            <div class="empty-cart-icon">🛒</div>
            <div class="empty-cart-text">Your cart is empty</div>
            <div class="empty-cart-subtext">Add items to your cart to proceed with checkout</div>
            <a href="index.php" class="shop-now-btn">Continue Shopping</a>
        </div>
    <?php else: ?>
        <!-- Cart with Items -->
        <div class="cart-container">
            <!-- Cart Items -->
            <div class="cart-items-section">
                <div class="cart-header">
                    Order Summary (<?php echo count($items); ?> item<?php echo count($items) > 1 ? 's' : ''; ?>)
                </div>

                <?php foreach ($items as $item): 
                    $discount = round($item['price'] * 0.2);
                    $final_price = $item['price'] - $discount;
                ?>
                <div class="cart-item">
                    <div class="cart-item-image">
                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>"
                             alt="<?php echo htmlspecialchars($item['name']); ?>"
                             onerror="this.src='https://via.placeholder.com/100x100'">
                    </div>

                    <div class="cart-item-details">
                        <div class="cart-item-brand"><?php echo htmlspecialchars($item['brand_name']); ?></div>
                        <div class="cart-item-name"><?php echo htmlspecialchars($item['name']); ?></div>

                        <div class="cart-item-price-section">
                            <span class="cart-item-final-price">₹<?php echo number_format($final_price); ?></span>
                            <span class="cart-item-original-price">₹<?php echo number_format($item['price']); ?></span>
                        </div>

                        <div class="quantity-selector">
                            <a href="cart.php?action=update&cart_id=<?php echo $item['cart_id']; ?>&qty=<?php echo $item['quantity']-1; ?>" 
                               class="qty-btn">−</a>
                            <span class="qty-display"><?php echo $item['quantity']; ?></span>
                            <a href="cart.php?action=update&cart_id=<?php echo $item['cart_id']; ?>&qty=<?php echo $item['quantity']+1; ?>" 
                               class="qty-btn">+</a>
                        </div>

                        <div class="cart-item-actions">
                            <a href="cart.php?action=remove&cart_id=<?php echo $item['cart_id']; ?>" 
                               class="action-link remove"
                               onclick="return confirm('Remove this item from cart?')">Remove</a>
                            <a href="product_detail.php?id=<?php echo $item['mobile_id']; ?>" 
                               class="action-link">Save for Later</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Price Details Sidebar -->
            <div class="price-details-card">
                <h3>Price Details</h3>

                <div class="price-row">
                    <span>Price (<?php echo count($items); ?> item<?php echo count($items) > 1 ? 's' : ''; ?>)</span>
                    <span>₹<?php echo number_format($total + $total_discount); ?></span>
                </div>

                <div class="price-row">
                    <span>Discount</span>
                    <span class="discount">−₹<?php echo number_format($total_discount); ?></span>
                </div>

                <div class="price-row">
                    <span>Delivery Charges</span>
                    <span><?php echo $delivery_charge == 0 ? '<span style="color: #388e3c; font-weight: 600;">FREE</span>' : '₹' . $delivery_charge; ?></span>
                </div>

                <div class="price-row total">
                    <span>Total Amount</span>
                    <span>₹<?php echo number_format($grand_total); ?></span>
                </div>

                <a href="checkout.php" class="checkout-btn">
                    Proceed to Checkout
                </a>

                <a href="index.php" class="continue-shopping">
                    Continue Shopping
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Footer -->
<footer>
    <div class="footer-content">
        <div class="footer-section">
            <div class="footer-brand">
                <span>📱</span>
                <strong>MobileHub</strong>
            </div>
            <p style="font-size: 13px; color: #ccc; margin-bottom: 15px;">Your Trusted Online Mobile Store</p>
            <ul>
                <li><a href="#">About Us</a></li>
                <li><a href="#">Careers</a></li>
                <li><a href="#">Blog</a></li>
            </ul>
        </div>
        <div class="footer-section">
            <h3>Help Center</h3>
            <ul>
                <li><a href="#">Track Orders</a></li>
                <li><a href="#">Shipping Info</a></li>
                <li><a href="#">FAQ</a></li>
                <li><a href="#">Contact Us</a></li>
            </ul>
        </div>
        <div class="footer-section">
            <h3>Policies</h3>
            <ul>
                <li><a href="#">Return Policy</a></li>
                <li><a href="#">Terms & Conditions</a></li>
                <li><a href="#">Privacy Policy</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; 2025 MobileHub | Your Trusted Online Mobile Store</p>
    </div>
</footer>

<script>
    function search() {
        const searchTerm = document.getElementById('searchInput').value;
        if (searchTerm.trim()) {
            window.location.href = 'search.php?q=' + encodeURIComponent(searchTerm);
        }
    }
</script>

</body>
</html>