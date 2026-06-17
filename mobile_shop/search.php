<?php
include 'db_connect.php';
session_start();

$search_query = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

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
    <title>Search: <?php echo htmlspecialchars($search_query); ?> - MobileHub</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .search-results-header {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(245, 250, 255, 0.95));
            backdrop-filter: blur(10px);
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 4px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .search-results-header h2 {
            font-size: 20px;
            color: #212121;
            margin-bottom: 5px;
        }

        .search-results-count {
            color: #878787;
            font-size: 14px;
        }

        .no-results {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(245, 250, 255, 0.95));
            backdrop-filter: blur(10px);
            padding: 60px 20px;
            text-align: center;
            border-radius: 4px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .no-results-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }

        .no-results-text {
            font-size: 18px;
            color: #212121;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .no-results-subtext {
            color: #878787;
            margin-bottom: 30px;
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
        <input type="text" placeholder="Search for mobiles, brands..." id="searchInput" value="<?php echo htmlspecialchars($search_query); ?>">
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

<div style="max-width: 1200px; margin: 0 auto; padding: 20px 15px;">
    <div class="search-results-header">
        <h2>Search Results</h2>
        <div class="search-results-count">
            Searching for: <strong><?php echo htmlspecialchars($search_query); ?></strong>
        </div>
    </div>

    <?php
    if (empty($search_query)) {
        echo "<div class='no-results'>";
        echo "<div class='no-results-icon'>🔍</div>";
        echo "<div class='no-results-text'>Enter a search term</div>";
        echo "<div class='no-results-subtext'>Search by brand name or mobile model</div>";
        echo "<a href='index.php' class='shop-now-btn' style='display: inline-block; background: #1f5cb8; color: white; padding: 12px 40px; border-radius: 4px; text-decoration: none;'>Back to Home</a>";
        echo "</div>";
    } else {
        $sql = "SELECT m.*, b.brand_name, 
                          ROUND((m.price * 0.2), 0) as discount_amount,
                          ROUND((m.price - (m.price * 0.2)), 0) as discounted_price
                    FROM mobiles m 
                    JOIN brands b ON m.brand_id = b.brand_id 
                    WHERE m.name LIKE '%$search_query%' 
                       OR b.brand_name LIKE '%$search_query%'
                       OR m.description LIKE '%$search_query%'
                    ORDER BY m.mobile_id
                    LIMIT 50";
        $result = mysqli_query($conn, $sql);
        $count = mysqli_num_rows($result);

        if ($count > 0) {
            echo "<div class='search-results-count' style='margin-bottom: 20px;'>Found <strong>" . $count . " mobile" . ($count > 1 ? "s" : "") . "</strong></div>";
            echo "<div class='products-grid'>";
            
            while ($row = mysqli_fetch_assoc($result)) {
                $original_price = $row['price'];
                $discount = $row['discount_amount'];
                $final_price = $row['discounted_price'];
                $discount_percentage = 20;
                
                echo "
                <div class='product-card'>
                    <div class='product-image-container'>
                        <img src='" . htmlspecialchars($row['image_url']) . "' 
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
            echo "</div>";
        } else {
            echo "<div class='no-results'>";
            echo "<div class='no-results-icon'>🔍</div>";
            echo "<div class='no-results-text'>No products found</div>";
            echo "<div class='no-results-subtext'>We couldn't find any mobiles matching '<strong>" . htmlspecialchars($search_query) . "</strong>'</div>";
            echo "<a href='index.php' class='shop-now-btn' style='display: inline-block; background: #1f5cb8; color: white; padding: 12px 40px; border-radius: 4px; text-decoration: none;'>Back to Home</a>";
            echo "</div>";
        }
    }
    ?>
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

    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            search();
        }
    });
</script>

</body>
</html>
