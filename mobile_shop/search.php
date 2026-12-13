<?php
include 'db_connect.php';
session_start();
include_once 'includes/site_config.php';

$search_query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

$header_search_query = $search_query;
$search_result = null;
if ($search_query !== '') {
    $search_statement = mysqli_prepare(
        $conn,
        "SELECT m.*, b.brand_name,
                ROUND(m.price * 0.2, 0) AS discount_amount,
                ROUND(m.price * 0.8, 0) AS discounted_price,
                (SELECT ROUND(AVG(rv.rating), 1) FROM reviews rv WHERE rv.mobile_id = m.mobile_id) AS average_rating,
                (SELECT COUNT(*) FROM reviews rv WHERE rv.mobile_id = m.mobile_id) AS review_count
         FROM mobiles m
         JOIN brands b ON m.brand_id = b.brand_id
         WHERE m.name LIKE ? OR b.brand_name LIKE ? OR m.description LIKE ?
         ORDER BY m.mobile_id
         LIMIT 50"
    );
    if ($search_statement === false) {
        throw new RuntimeException('Unable to prepare product search: ' . mysqli_error($conn));
    }

    $search_pattern = '%' . $search_query . '%';
    if (!mysqli_stmt_bind_param($search_statement, 'sss', $search_pattern, $search_pattern, $search_pattern)) {
        throw new RuntimeException('Unable to bind product search: ' . mysqli_stmt_error($search_statement));
    }
    if (!mysqli_stmt_execute($search_statement)) {
        throw new RuntimeException('Unable to search products: ' . mysqli_stmt_error($search_statement));
    }
    $search_result = mysqli_stmt_get_result($search_statement);
    if ($search_result === false) {
        throw new RuntimeException('Unable to read product search results: ' . mysqli_stmt_error($search_statement));
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>">
    <title>Search: <?php echo htmlspecialchars($search_query); ?> - MobileHub</title>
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
    <link rel="stylesheet" href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>styles.css">
</head>
<body>

<?php include 'includes/site_header.php'; ?>

<div style="max-width: 1200px; margin: 0 auto; padding: 20px 15px;">
    <div class="search-results-header">
        <h2>Search Results</h2>
        <div class="search-results-count">
            Searching for: <strong><?php echo htmlspecialchars($search_query); ?></strong>
        </div>
    </div>

    <?php if ($search_query === ''): ?>
        <div class="no-results">
            <div class="no-results-icon">🔍</div>
            <div class="no-results-text">Enter a search term</div>
            <div class="no-results-subtext">Search by brand name or mobile model</div>
            <a href="index.php" class="clear-filters-btn">Back to Home</a>
        </div>
    <?php elseif (mysqli_num_rows($search_result) > 0): ?>
        <div class="search-results-count" style="margin-bottom: 20px;">
            Found <strong><?php echo mysqli_num_rows($search_result); ?> mobile<?php echo mysqli_num_rows($search_result) === 1 ? '' : 's'; ?></strong>
        </div>
        <div class="products-grid">
            <?php while ($row = mysqli_fetch_assoc($search_result)):
                $review_count = (int) $row['review_count'];
                $average_rating = (float) $row['average_rating'];
                $filled_stars = (int) round($average_rating);
                $stars = str_repeat('★', $filled_stars) . str_repeat('☆', 5 - $filled_stars);
            ?>
                <div class="product-card">
                    <div class="product-image-container">
                        <img src="<?php echo htmlspecialchars($row['image_url'], ENT_QUOTES, 'UTF-8'); ?>"
                             alt="<?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?>"
                             onerror="this.src='https://via.placeholder.com/200x200?text=<?php echo rawurlencode($row['brand_name']); ?>'">
                        <span class="product-badge discount">20% OFF</span>
                    </div>
                    <div class="product-info">
                        <div class="product-brand"><?php echo htmlspecialchars($row['brand_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <h3 class="product-name"><?php echo htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <div class="product-rating" aria-label="<?php echo $review_count ? htmlspecialchars(number_format($average_rating, 1) . ' out of 5', ENT_QUOTES, 'UTF-8') : 'No reviews yet'; ?>">
                            <span class="rating-stars"><?php echo $stars; ?></span>
                            <span class="rating-count">
                                <?php echo $review_count ? number_format($average_rating, 1) . ' (' . $review_count . ')' : 'No reviews yet'; ?>
                            </span>
                        </div>
                        <div class="product-specs">
                            <?php echo htmlspecialchars($row['ram'], ENT_QUOTES, 'UTF-8'); ?> RAM |
                            <?php echo htmlspecialchars($row['storage'], ENT_QUOTES, 'UTF-8'); ?> Storage |
                            <?php echo htmlspecialchars($row['camera'], ENT_QUOTES, 'UTF-8'); ?> Camera
                        </div>
                        <div class="product-price-group">
                            <div class="product-price">₹<?php echo number_format($row['discounted_price']); ?></div>
                            <span class="product-original-price">₹<?php echo number_format($row['price']); ?></span>
                            <span class="product-discount">Save ₹<?php echo number_format($row['discount_amount']); ?></span>
                        </div>
                        <div class="product-actions">
                            <form method="POST" action="cart.php" style="flex: 1;">
                                <input type="hidden" name="product_id" value="<?php echo (int) $row['mobile_id']; ?>">
                                <button type="submit" name="add_to_cart" class="btn-add-cart">Add to Cart</button>
                            </form>
                            <a href="product_detail.php?id=<?php echo (int) $row['mobile_id']; ?>" class="btn-view-details">Details</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="no-results">
            <div class="no-results-icon">🔍</div>
            <div class="no-results-text">No products found</div>
            <div class="no-results-subtext">
                We couldn't find any mobiles matching "<strong><?php echo htmlspecialchars($search_query, ENT_QUOTES, 'UTF-8'); ?></strong>"
            </div>
            <a href="index.php" class="clear-filters-btn">Back to Home</a>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/site_footer.php'; ?>

<script>
    function search() {
        const searchTerm = document.getElementById('searchInput').value;
        if (searchTerm.trim()) {
            window.location.href = new URL('search.php?q=' + encodeURIComponent(searchTerm), document.baseURI).href;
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
