<?php
include 'db_connect.php';
session_start();

// Get cart count
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $sql = "SELECT SUM(quantity) as total FROM cart WHERE user_id = " . $_SESSION['user_id'];
    $result = mysqli_query($conn, $sql);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        $cart_count = $row['total'] ? $row['total'] : 0;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MobileHub - Best Mobiles Online | Shop Now</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        /* Additional inline styles for special effects */
        .deals-banner {
            background: linear-gradient(135deg, #ff6b6b 0%, #ff8787 50%, #fbb034 100%);
            color: white;
            padding: 20px;
            margin: 20px;
            border-radius: 8px;
            text-align: center;
            font-weight: 600;
            animation: pulse 2s infinite;
            box-shadow: 0 8px 20px rgba(255, 107, 107, 0.3);
            border: none;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.95; transform: scale(1.01); }
        }

        .highlight-section {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(245, 250, 255, 0.95));
            backdrop-filter: blur(10px);
            padding: 25px 20px;
            margin-bottom: 30px;
            border-radius: 8px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .highlight-section h3 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #212121;
            background: linear-gradient(135deg, #1f5cb8, #0c5ba1);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .quick-filters {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .filter-chip {
            background: linear-gradient(135deg, #f0f0f0, #e8e8e8);
            border: 2px solid #e0e0e0;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.3s;
        }

        .filter-chip:hover {
            background: linear-gradient(135deg, #e0e0e0, #d8d8d8);
            border-color: #1f5cb8;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .filter-chip.active {
            background: linear-gradient(135deg, #1f5cb8, #0c5ba1);
            color: white;
            border-color: #1f5cb8;
            box-shadow: 0 4px 15px rgba(31, 92, 184, 0.3);
        }

        .offers-carousel {
            display: flex;
            gap: 15px;
            overflow-x: auto;
            padding-bottom: 10px;
            scroll-behavior: smooth;
        }

        .offer-card {
            min-width: 200px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
            border-radius: 8px;
            white-space: nowrap;
            text-overflow: ellipsis;
            overflow: hidden;
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.3);
            transition: all 0.3s;
        }

        .offer-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        .main-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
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
        <input type="text" placeholder="Search for mobiles, brands..." id="searchInput">
        <button onclick="search()">Search</button>
    </div>

    <div class="nav-links">
        <?php if (isset($_SESSION['user_name'])): ?>
            <a href="cart.php" class="nav-link">
                🛒 Cart
                <?php if ($cart_count > 0): ?>
                    <span class="cart-badge"><?php echo $cart_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="#" class="nav-link">👤 <?php echo htmlspecialchars($_SESSION['user_name']); ?></a>
            <a href="logout.php" class="nav-link">Logout</a>
        <?php else: ?>
            <a href="cart.php" class="nav-link">🛒 Cart</a>
            <a href="login.php" class="nav-link btn-login">Login</a>
            <a href="register.php" class="nav-link btn-login">Sign Up</a>
        <?php endif; ?>
    </div>
</nav>

<!-- Hero Banner -->
<div class="hero-banner">
    <h2>⚡ Exclusive Deals on Premium Mobiles</h2>
    <p>Up to 50% off on latest smartphones</p>
    <button class="btn-primary" onclick="document.getElementById('products').scrollIntoView({behavior: 'smooth'})">
        Explore Now
    </button>
</div>

<div class="main-content">
    <!-- Promotional Banner -->
    <div class="deals-banner">
        🔥 LIMITED TIME OFFER - GET FLAT 20% OFF ON ALL PRODUCTS
    </div>

    <!-- Categories Section -->
    <div class="category-section">
        <div class="category-title">🏷️ Shop by Price Range</div>
        <div class="quick-filters">
            <span class="filter-chip" onclick="filterByPrice(10000)">Under ₹10k</span>
            <span class="filter-chip" onclick="filterByPrice(20000)">₹10k - ₹20k</span>
            <span class="filter-chip" onclick="filterByPrice(50000)">₹20k - ₹50k</span>
            <span class="filter-chip" onclick="filterByPrice(100000)">₹50k - ₹1L</span>
            <span class="filter-chip" onclick="filterByPrice(0)">Above ₹1L</span>
        </div>
    </div>

    <!-- Featured Offers -->
    <div class="highlight-section">
        <h3>✨ Featured Offers</h3>
        <div class="offers-carousel">
            <div class="offer-card">🎁 Get up to ₹5,000 cashback on HDFC cards</div>
            <div class="offer-card">📦 Free shipping on orders above ₹500</div>
            <div class="offer-card">🔄 30-day returns policy</div>
            <div class="offer-card">⚡ Same-day delivery in select cities</div>
        </div>
    </div>

    <!-- Products Section -->
    <div class="highlight-section" id="products">
        <div class="section-header">
            <h2>📱 All Mobiles</h2>
            <a href="#" class="view-all">View All →</a>
        </div>

        <div class="products-grid">
            <?php
            $sql = "SELECT m.*, b.brand_name, 
                          ROUND((m.price * 0.2), 0) as discount_amount,
                          ROUND((m.price - (m.price * 0.2)), 0) as discounted_price
                    FROM mobiles m 
                    JOIN brands b ON m.brand_id = b.brand_id 
                    ORDER BY m.mobile_id
                    LIMIT 20";
            $result = mysqli_query($conn, $sql);

            if (mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                    $original_price = $row['price'];
                    $discount = $row['discount_amount'];
                    $final_price = $row['discounted_price'];
                    $discount_percentage = 20;
                    
                    echo "
                    <div class='product-card'>
                        <div class='product-image-container'>
                            <img src='" . $row['image_url'] . "' 
                                 alt='" . htmlspecialchars($row['name']) . "'
                                 onerror=\"this.src='https://via.placeholder.com/200x200?text=" . urlencode($row['brand_name']) . "'\">
                            <span class='product-badge discount'>" . $discount_percentage . "% OFF</span>
                        </div>
                        
                        <div class='product-info'>
                            <div class='product-brand'>" . htmlspecialchars($row['brand_name']) . "</div>
                            <h3 class='product-name'>" . htmlspecialchars($row['name']) . "</h3>
                            
                            <div class='product-rating'>
                                <span class='rating-stars'>★★★★★</span>
                                <span class='rating-count'>(1.2k reviews)</span>
                            </div>
                            
                            <div class='product-specs'>
                                " . $row['ram'] . "GB RAM | " . $row['storage'] . "GB Storage | " . $row['camera'] . " Camera
                            </div>
                            
                            <div class='product-price-group'>
                                <div class='product-price'>₹" . number_format($final_price) . "</div>
                                <span class='product-original-price'>₹" . number_format($original_price) . "</span>
                                <span class='product-discount'>Save ₹" . number_format($discount) . "</span>
                            </div>
                            
                            <div class='product-actions'>
                                <form method='POST' action='cart.php' style='flex: 1;'>
                                    <input type='hidden' name='product_id' value='" . $row['mobile_id'] . "'>
                                    <button type='submit' name='add_to_cart' class='btn-add-cart'>Add to Cart</button>
                                </form>
                                <a href='product_detail.php?id=" . $row['mobile_id'] . "' class='btn-view-details'>Details</a>
                            </div>
                        </div>
                    </div>";
                }
            } else {
                echo "
                <div class='no-products'>
                    <div class='no-products-icon'>📱</div>
                    <p>No mobiles available at the moment</p>
                </div>";
            }
            ?>
        </div>
    </div>

    <!-- Info Section -->
    <div class="highlight-section">
        <h3>💡 Why Shop with MobileHub?</h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-top: 20px;">
            <div style="text-align: center;">
                <div style="font-size: 32px; margin-bottom: 10px;">✅</div>
                <div style="font-weight: 600; margin-bottom: 5px;">100% Authentic</div>
                <div style="color: #878787; font-size: 13px;">Guaranteed genuine products</div>
            </div>
            <div style="text-align: center;">
                <div style="font-size: 32px; margin-bottom: 10px;">🚚</div>
                <div style="font-weight: 600; margin-bottom: 5px;">Fast Delivery</div>
                <div style="color: #878787; font-size: 13px;">Quick shipping all across India</div>
            </div>
            <div style="text-align: center;">
                <div style="font-size: 32px; margin-bottom: 10px;">💰</div>
                <div style="font-weight: 600; margin-bottom: 5px;">Best Prices</div>
                <div style="color: #878787; font-size: 13px;">Price match guarantee on all products</div>
            </div>
            <div style="text-align: center;">
                <div style="font-size: 32px; margin-bottom: 10px;">🛡️</div>
                <div style="font-weight: 600; margin-bottom: 5px;">Secure Payment</div>
                <div style="color: #878787; font-size: 13px;">Safe and encrypted transactions</div>
            </div>
        </div>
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
                <li><a href="#">Investor Relations</a></li>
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
            <h3>Customer Service</h3>
            <ul>
                <li><a href="#">Return Policy</a></li>
                <li><a href="#">Terms & Conditions</a></li>
                <li><a href="#">Privacy Policy</a></li>
                <li><a href="#">Refund Policy</a></li>
            </ul>
        </div>
        <div class="footer-section">
            <h3>Payment Methods</h3>
            <ul>
                <li><a href="#">Credit Card</a></li>
                <li><a href="#">Debit Card</a></li>
                <li><a href="#">UPI</a></li>
                <li><a href="#">Net Banking</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; 2025 MobileHub | Your Trusted Online Mobile Store | All Rights Reserved</p>
    </div>
</footer>

<script>
    function search() {
        const searchTerm = document.getElementById('searchInput').value;
        if (searchTerm.trim()) {
            window.location.href = 'search.php?q=' + encodeURIComponent(searchTerm);
        }
    }

    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            search();
        }
    });

    function filterByPrice(maxPrice) {
        // You can implement price filtering logic here
        // For now, just show in console
        console.log('Filter by price: ' + maxPrice);
    }
</script>

</body>
</html>