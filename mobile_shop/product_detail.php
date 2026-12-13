<?php
include 'db_connect.php';
session_start();
include_once 'includes/site_config.php';

$id = isset($_GET['id']) && (is_string($_GET['id']) || is_int($_GET['id']))
    ? filter_var($_GET['id'], FILTER_VALIDATE_INT)
    : false;
if ($id === false || $id < 1) {
    header('Location: ' . $site_base_url . 'index.php');
    exit();
}

$mobile_statement = mysqli_prepare(
    $conn,
    'SELECT m.*, b.brand_name FROM mobiles m JOIN brands b ON m.brand_id = b.brand_id WHERE m.mobile_id = ?'
);
if ($mobile_statement === false) {
    throw new RuntimeException('Unable to prepare product details: ' . mysqli_error($conn));
}
if (!mysqli_stmt_bind_param($mobile_statement, 'i', $id) || !mysqli_stmt_execute($mobile_statement)) {
    throw new RuntimeException('Unable to load product details: ' . mysqli_stmt_error($mobile_statement));
}
$mobile_result = mysqli_stmt_get_result($mobile_statement);
if ($mobile_result === false) {
    throw new RuntimeException('Unable to read product details: ' . mysqli_stmt_error($mobile_statement));
}
$mobile = mysqli_fetch_assoc($mobile_result);
mysqli_stmt_close($mobile_statement);

if (!$mobile) {
    header('Location: ' . $site_base_url . 'index.php');
    exit();
}

// Calculate discount
$discount_amount = round($mobile['price'] * 0.2);
$final_price = $mobile['price'] - $discount_amount;

$review_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        $review_error = 'Please sign in before submitting a review.';
    } else {
        $rating = isset($_POST['rating']) && (is_string($_POST['rating']) || is_int($_POST['rating']))
            ? filter_var($_POST['rating'], FILTER_VALIDATE_INT)
            : false;
        $comment = isset($_POST['comment']) && is_string($_POST['comment']) ? trim($_POST['comment']) : '';

        if ($rating === false || $rating < 1 || $rating > 5) {
            $review_error = 'Choose a rating from 1 to 5 stars.';
        } elseif ($comment === '' || strlen($comment) > 8000) {
            $review_error = 'Enter a comment of up to 2,000 characters.';
        } else {
            $user_id = (int) $_SESSION['user_id'];
            $purchase_statement = mysqli_prepare(
                $conn,
                "SELECT 1
                 FROM orders o
                 JOIN order_items oi ON oi.order_id = o.order_id
                 WHERE o.user_id = ? AND oi.mobile_id = ? AND o.status <> 'cancelled'
                 LIMIT 1"
            );
            if ($purchase_statement === false) {
                throw new RuntimeException('Unable to prepare purchase verification: ' . mysqli_error($conn));
            }
            if (!mysqli_stmt_bind_param($purchase_statement, 'ii', $user_id, $id)
                || !mysqli_stmt_execute($purchase_statement)) {
                throw new RuntimeException('Unable to verify purchase: ' . mysqli_stmt_error($purchase_statement));
            }
            mysqli_stmt_store_result($purchase_statement);
            $can_review = mysqli_stmt_num_rows($purchase_statement) > 0;
            mysqli_stmt_close($purchase_statement);

            if (!$can_review) {
                $review_error = 'You can review this phone after purchasing it.';
            } else {
                $review_statement = mysqli_prepare(
                    $conn,
                    'INSERT INTO reviews (user_id, mobile_id, rating, comment)
                     VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), review_date = CURRENT_TIMESTAMP'
                );
                if ($review_statement === false) {
                    throw new RuntimeException('Unable to prepare review submission: ' . mysqli_error($conn));
                }
                if (!mysqli_stmt_bind_param($review_statement, 'iiis', $user_id, $id, $rating, $comment)
                    || !mysqli_stmt_execute($review_statement)) {
                    throw new RuntimeException('Unable to save review: ' . mysqli_stmt_error($review_statement));
                }
                mysqli_stmt_close($review_statement);

                header('Location: ' . $site_base_url . 'product_detail.php?id=' . $id . '&reviewed=1');
                exit();
            }
        }
    }
}

$rating_statement = mysqli_prepare(
    $conn,
    'SELECT COALESCE(ROUND(AVG(rating), 1), 0), COUNT(*) FROM reviews WHERE mobile_id = ?'
);
if ($rating_statement === false) {
    throw new RuntimeException('Unable to prepare review summary: ' . mysqli_error($conn));
}
if (!mysqli_stmt_bind_param($rating_statement, 'i', $id) || !mysqli_stmt_execute($rating_statement)) {
    throw new RuntimeException('Unable to load review summary: ' . mysqli_stmt_error($rating_statement));
}
if (!mysqli_stmt_bind_result($rating_statement, $average_rating, $review_count)
    || mysqli_stmt_fetch($rating_statement) !== true) {
    throw new RuntimeException('Unable to read review summary: ' . mysqli_stmt_error($rating_statement));
}
mysqli_stmt_close($rating_statement);
$average_rating = (float) $average_rating;
$review_count = (int) $review_count;
$filled_stars = (int) round($average_rating);
$rating_stars = str_repeat('★', $filled_stars) . str_repeat('☆', 5 - $filled_stars);

$can_review = false;
if (isset($_SESSION['user_id'])) {
    $purchase_statement = mysqli_prepare(
        $conn,
        "SELECT 1
         FROM orders o
         JOIN order_items oi ON oi.order_id = o.order_id
         WHERE o.user_id = ? AND oi.mobile_id = ? AND o.status <> 'cancelled'
         LIMIT 1"
    );
    if ($purchase_statement === false) {
        throw new RuntimeException('Unable to prepare purchase verification: ' . mysqli_error($conn));
    }
    $review_user_id = (int) $_SESSION['user_id'];
    if (!mysqli_stmt_bind_param($purchase_statement, 'ii', $review_user_id, $id)
        || !mysqli_stmt_execute($purchase_statement)) {
        throw new RuntimeException('Unable to verify purchase: ' . mysqli_stmt_error($purchase_statement));
    }
    mysqli_stmt_store_result($purchase_statement);
    $can_review = mysqli_stmt_num_rows($purchase_statement) > 0;
    mysqli_stmt_close($purchase_statement);
}

$reviews_statement = mysqli_prepare(
    $conn,
    'SELECT u.name, r.rating, r.comment, r.review_date
     FROM reviews r
     JOIN users u ON u.user_id = r.user_id
     WHERE r.mobile_id = ?
     ORDER BY r.review_date DESC, r.review_id DESC
     LIMIT 50'
);
if ($reviews_statement === false) {
    throw new RuntimeException('Unable to prepare product reviews: ' . mysqli_error($conn));
}
if (!mysqli_stmt_bind_param($reviews_statement, 'i', $id) || !mysqli_stmt_execute($reviews_statement)) {
    throw new RuntimeException('Unable to load product reviews: ' . mysqli_stmt_error($reviews_statement));
}
$reviews_result = mysqli_stmt_get_result($reviews_statement);
if ($reviews_result === false) {
    throw new RuntimeException('Unable to read product reviews: ' . mysqli_stmt_error($reviews_statement));
}
$reviews = mysqli_fetch_all($reviews_result, MYSQLI_ASSOC);
mysqli_stmt_close($reviews_statement);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>">
    <title><?php echo htmlspecialchars($mobile['name']); ?> - MobileHub</title>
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
    <link rel="stylesheet" href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>styles.css">
</head>
<body>

<?php include 'includes/site_header.php'; ?>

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
                    <img src="<?php echo htmlspecialchars($mobile['image_url'], ENT_QUOTES, 'UTF-8'); ?>"
                         alt="<?php echo htmlspecialchars($mobile['name'], ENT_QUOTES, 'UTF-8'); ?>"
                         onerror="this.onerror=null;this.src='https://via.placeholder.com/300x400?text=Mobile+image+unavailable';">
                </div>
            </div>

            <!-- Details Section -->
            <div>
                <div class="product-details-brand"><?php echo htmlspecialchars($mobile['brand_name']); ?></div>
                <h1><?php echo htmlspecialchars($mobile['name']); ?></h1>

                <div class="product-rating-detail">
                    <span class="rating-stars-detail"><?php echo $rating_stars; ?></span>
                    <span>
                        <?php echo $review_count > 0
                            ? number_format($average_rating, 1) . ' / 5 · ' . $review_count . ' review' . ($review_count === 1 ? '' : 's')
                            : 'No reviews yet'; ?>
                    </span>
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
                        <a href="checkout.php?id=<?php echo (int) $mobile['mobile_id']; ?>" class="btn-buy-detail">⚡ Buy Now</a>
                    <?php else: ?>
                        <button class="btn-cart-detail" disabled>Add to Cart</button>
                        <button class="btn-buy-detail" disabled>Out of Stock</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <section class="reviews-section">
        <div class="reviews-heading">
            <div>
                <h2>Customer reviews</h2>
                <p>Ratings and comments from customers who purchased this phone.</p>
            </div>
            <div class="reviews-overview">
                <span class="rating-stars-detail"><?php echo $rating_stars; ?></span>
                <strong><?php echo $review_count > 0 ? number_format($average_rating, 1) . ' / 5' : 'Not rated yet'; ?></strong>
                <span><?php echo $review_count; ?> review<?php echo $review_count === 1 ? '' : 's'; ?></span>
            </div>
        </div>

        <?php if (isset($_GET['reviewed'])): ?>
            <div class="review-notice success">Thanks! Your review has been saved.</div>
        <?php endif; ?>
        <?php if ($review_error !== ''): ?>
            <div class="review-notice error"><?php echo htmlspecialchars($review_error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <?php if (isset($_SESSION['user_id']) && $can_review): ?>
            <form class="review-form" method="post" action="product_detail.php?id=<?php echo (int) $mobile['mobile_id']; ?>">
                <h3>Write a review</h3>
                <label for="review-rating">Your rating</label>
                <select id="review-rating" name="rating" required>
                    <option value="">Select a rating</option>
                    <option value="5">★★★★★ — Excellent</option>
                    <option value="4">★★★★ — Good</option>
                    <option value="3">★★★ — Average</option>
                    <option value="2">★★ — Below average</option>
                    <option value="1">★ — Poor</option>
                </select>
                <label for="review-comment">Your comment</label>
                <textarea id="review-comment" name="comment" rows="4" maxlength="2000" required
                          placeholder="Share your experience with this phone"></textarea>
                <button type="submit" name="submit_review" class="btn-submit-review">Submit review</button>
                <p class="review-help">You can submit one review per phone; submitting again updates it.</p>
            </form>
        <?php elseif (!isset($_SESSION['user_id'])): ?>
            <p class="review-help"><a href="login.php">Sign in</a> to review this phone after purchasing it.</p>
        <?php else: ?>
            <p class="review-help">Reviews are available to customers after purchasing this phone.</p>
        <?php endif; ?>

        <?php if (count($reviews) > 0): ?>
            <div class="review-list">
                <?php foreach ($reviews as $review):
                    $review_stars = str_repeat('★', (int) $review['rating'])
                        . str_repeat('☆', 5 - (int) $review['rating']);
                ?>
                    <article class="review-item">
                        <div class="review-item-header">
                            <strong><?php echo htmlspecialchars($review['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            <time datetime="<?php echo htmlspecialchars(date('c', strtotime($review['review_date'])), ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo htmlspecialchars(date('d M Y', strtotime($review['review_date'])), ENT_QUOTES, 'UTF-8'); ?>
                            </time>
                        </div>
                        <div class="rating-stars-detail" aria-label="<?php echo (int) $review['rating']; ?> out of 5">
                            <?php echo $review_stars; ?>
                        </div>
                        <p><?php echo nl2br(htmlspecialchars($review['comment'], ENT_QUOTES, 'UTF-8')); ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="review-help">No customer reviews yet. Be the first after your purchase.</p>
        <?php endif; ?>
    </section>

    <!-- Description -->
    <div class="description-box">
        <h2>📝 Product Description</h2>
        <p><?php echo nl2br(htmlspecialchars($mobile['description'])); ?></p>
    </div>
</div>

<?php include 'includes/site_footer.php'; ?>

</body>
</html>