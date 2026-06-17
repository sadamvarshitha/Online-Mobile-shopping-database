<?php
include 'db_connect.php';
session_start();

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id     = intval($_GET['id']);
$sql    = "SELECT m.*, b.brand_name 
           FROM mobiles m 
           JOIN brands b ON m.brand_id = b.brand_id 
           WHERE m.mobile_id = $id";
$result = mysqli_query($conn, $sql);
$mobile = mysqli_fetch_assoc($result);

if (!$mobile) {
    header("Location: index.php");
    exit();
}

// Calculate discount
$discount_amount = round($mobile['price'] * 0.2);
$final_price = $mobile['price'] - $discount_amount;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($mobile['name']); ?> - MobileHub</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .breadcrumb {
            background: white;
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-size: 13px;
        }

        .breadcrumb a {
            color: #1f5cb8;
            text-decoration: none;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        .product-detail-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 4px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
            margin-bottom: 20px;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .product-detail-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            padding: 30px;
        }

        .product-gallery {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .product-image-large {
            width: 100%;
            height: 400px;
            background: #f8f8f8;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .product-image-large img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            padding: 20px;
        }

        .product-badge-detail {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #ff523c;
            color: white;
            padding: 10px 15px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 14px;
        }

        .product-details-info h1 {
            font-size: 26px;
            color: #212121;
            margin-bottom: 8px;
            line-height: 1.3;
        }

        .product-details-brand {
            color: #878787;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .product-rating-detail {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .rating-stars-detail {
            color: #ffb800;
        }

        .price-section {
            display: flex;
            align-items: baseline;
            gap: 15px;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #ececec;
        }

        .final-price {
            font-size: 28px;
            font-weight: 700;
            color: #212121;
        }

        .original-price {
            font-size: 18px;
            color: #878787;
            text-decoration: line-through;
        }

        .discount-badge-detail {
            background: #388e3c;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-weight: 600;
            font-size: 14px;
        }

        .stock-info {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .stock-info.in-stock {
            color: #388e3c;
        }

        .stock-info.out-of-stock {
            color: #ff523c;
        }

        .offers-list {
            background: #f8f8f8;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .offers-list h3 {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 12px;
            color: #212121;
        }

        .offer-item {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
            font-size: 13px;
            color: #404040;
        }

        .offer-item:last-child {
            margin-bottom: 0;
        }

        .specifications-table {
            margin-bottom: 20px;
        }

        .specifications-table h3 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 15px;
            color: #212121;
        }

        .spec-table {
            width: 100%;
            border-collapse: collapse;
        }

        .spec-table tr {
            border-bottom: 1px solid #ececec;
        }

        .spec-table td {
            padding: 12px 0;
            font-size: 14px;
        }

        .spec-table td:first-child {
            color: #878787;
            width: 40%;
        }

        .spec-table td:last-child {
            color: #212121;
            font-weight: 500;
        }

        .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 20px;
        }

        .btn-cart-detail,
        .btn-buy-detail {
            padding: 14px 20px;
            border: none;
            border-radius: 4px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .btn-cart-detail {
            background: white;
            color: #1f5cb8;
            border: 2px solid #1f5cb8;
        }

        .btn-cart-detail:hover:not(:disabled) {
            background: #f0f6ff;
        }

        .btn-buy-detail {
            background: #fbb034;
            color: #212121;
        }

        .btn-buy-detail:hover:not(:disabled) {
            background: #f0963f;
        }

        .btn-cart-detail:disabled,
        .btn-buy-detail:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .description-box {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(245, 250, 255, 0.95));
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 4px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .description-box h2 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 15px;
            color: #212121;
        }

        .description-box p {
            color: #404040;
            line-height: 1.6;
            font-size: 14px;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            text-align: center;
        }

        @media (max-width: 768px) {
            .product-detail-content {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .action-buttons {
                grid-template-columns: 1fr;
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
        <input type="text" placeholder="Search for mobiles...">
        <button>Search</button>
    </div>

    <div class="nav-links">
        <?php if (isset($_SESSION['user_name'])): ?>
            <a href="cart.php" class="nav-link">🛒 Cart</a>
            <a href="#" class="nav-link">👤 <?php echo htmlspecialchars($_SESSION['user_name']); ?></a>
            <a href="logout.php" class="nav-link">Logout</a>
        <?php else: ?>
            <a href="cart.php" class="nav-link">🛒 Cart</a>
            <a href="login.php" class="nav-link btn-login">Login</a>
            <a href="register.php" class="nav-link btn-login">Sign Up</a>
        <?php endif; ?>
    </div>
</nav>

<div style="max-width: 1200px; margin: 0 auto; padding: 0 15px;">
    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <a href="index.php">Home</a> / 
        <a href="index.php"><?php echo htmlspecialchars($mobile['brand_name']); ?></a> / 
        <?php echo htmlspecialchars($mobile['name']); ?>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div class="success-message">✅ Product added to cart successfully!</div>
    <?php endif; ?>

    <!-- Product Detail -->
    <div class="product-detail-container">
        <div class="product-detail-content">
            <!-- Image Section -->
            <div class="product-gallery">
                <div class="product-image-large">
                    <span class="product-badge-detail">20% OFF</span>
                    <img src="<?php echo htmlspecialchars($mobile['image_url']); ?>"
                         alt="<?php echo htmlspecialchars($mobile['name']); ?>"
                         onerror="this.src='https://via.placeholder.com/300x400?text=" . urlencode($mobile['brand_name']) . "'">
                </div>
            </div>

            <!-- Details Section -->
            <div>
                <div class="product-details-brand"><?php echo htmlspecialchars($mobile['brand_name']); ?></div>
                <h1><?php echo htmlspecialchars($mobile['name']); ?></h1>

                <div class="product-rating-detail">
                    <span class="rating-stars-detail">★★★★★</span>
                    <span>(2.5k reviews)</span>
                </div>

                <div class="price-section">
                    <div class="final-price">₹<?php echo number_format($final_price); ?></div>
                    <div class="original-price">₹<?php echo number_format($mobile['price']); ?></div>
                    <div class="discount-badge-detail">Save ₹<?php echo number_format($discount_amount); ?></div>
                </div>

                <?php if ($mobile['stock'] > 0): ?>
                    <div class="stock-info in-stock">✅ In Stock — <?php echo $mobile['stock']; ?> units available</div>
                <?php else: ?>
                    <div class="stock-info out-of-stock">❌ Out of Stock</div>
                <?php endif; ?>

                <!-- Offers -->
                <div class="offers-list">
                    <h3>🏷️ Offers</h3>
                    <div class="offer-item">✓ Get ₹5,000 cashback on HDFC Credit Card</div>
                    <div class="offer-item">✓ Free delivery on orders above ₹500</div>
                    <div class="offer-item">✓ 30-day easy returns</div>
                    <div class="offer-item">✓ 1-year manufacturer warranty included</div>
                </div>

                <!-- Specifications -->
                <div class="specifications-table">
                    <h3>📋 Key Specifications</h3>
                    <table class="spec-table">
                        <tr>
                            <td>RAM</td>
                            <td><?php echo htmlspecialchars($mobile['ram']); ?></td>
                        </tr>
                        <tr>
                            <td>Internal Storage</td>
                            <td><?php echo htmlspecialchars($mobile['storage']); ?></td>
                        </tr>
                        <tr>
                            <td>Rear Camera</td>
                            <td><?php echo htmlspecialchars($mobile['camera']); ?></td>
                        </tr>
                        <tr>
                            <td>Battery</td>
                            <td><?php echo htmlspecialchars($mobile['battery']); ?></td>
                        </tr>
                    </table>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <?php if ($mobile['stock'] > 0): ?>
                        <form method="POST" action="cart.php" style="width: 100%;">
                            <input type="hidden" name="product_id" value="<?php echo $mobile['mobile_id']; ?>">
                            <button type="submit" name="add_to_cart" class="btn-cart-detail">🛒 Add to Cart</button>
                        </form>
                        <a href="checkout.php?id=<?php echo $mobile['mobile_id']; ?>" class="btn-buy-detail">⚡ Buy Now</a>
                    <?php else: ?>
                        <button class="btn-cart-detail" disabled>Add to Cart</button>
                        <button class="btn-buy-detail" disabled>Out of Stock</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Description -->
    <div class="description-box">
        <h2>📝 Product Description</h2>
        <p><?php echo nl2br(htmlspecialchars($mobile['description'])); ?></p>
    </div>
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

</body>
</html>