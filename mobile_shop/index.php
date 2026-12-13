<?php
include 'db_connect.php';
session_start();
include_once 'includes/site_config.php';

$read_price_filter = static function ($key) {
    if (!isset($_GET[$key]) || !is_string($_GET[$key]) || $_GET[$key] === '' || !is_numeric($_GET[$key])) {
        return null;
    }

    $value = (float) $_GET[$key];
    return is_finite($value) && $value >= 0 ? $value : null;
};

$min_price = $read_price_filter('min');
$max_price = $read_price_filter('max');
$brand_filter = isset($_GET['brand']) && is_string($_GET['brand']) ? trim($_GET['brand']) : '';
$requested_sort = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : '';
$sort_options = array(
    'featured' => 'm.mobile_id ASC',
    'price_asc' => 'discounted_price ASC, m.mobile_id ASC',
    'price_desc' => 'discounted_price DESC, m.mobile_id ASC',
    'newest' => 'm.created_at DESC, m.mobile_id DESC'
);
$sort = array_key_exists($requested_sort, $sort_options) ? $requested_sort : 'featured';

$price_ranges = array(
    array('label' => 'All', 'min' => null, 'max' => null),
    array('label' => 'Under ₹10k', 'min' => null, 'max' => 10000),
    array('label' => '₹10k – ₹20k', 'min' => 10000, 'max' => 20000),
    array('label' => '₹20k – ₹50k', 'min' => 20000, 'max' => 50000),
    array('label' => '₹50k – ₹1L', 'min' => 50000, 'max' => 100000),
    array('label' => 'Above ₹1L', 'min' => 100000, 'max' => null)
);

$price_range_is_active = static function ($range) use ($min_price, $max_price) {
    $same_min = ($min_price === null && $range['min'] === null)
        || ($min_price !== null && $range['min'] !== null && (float) $min_price === (float) $range['min']);
    $same_max = ($max_price === null && $range['max'] === null)
        || ($max_price !== null && $range['max'] !== null && (float) $max_price === (float) $range['max']);

    return $same_min && $same_max;
};

$build_filter_url = static function ($range) use ($brand_filter, $sort) {
    $parameters = array(
        'min' => $range['min'] === null ? '' : $range['min'],
        'max' => $range['max'] === null ? '' : $range['max']
    );
    if ($brand_filter !== '') {
        $parameters['brand'] = $brand_filter;
    }
    if ($sort !== 'featured') {
        $parameters['sort'] = $sort;
    }

    return 'index.php?' . http_build_query($parameters);
};

$brand_statement = mysqli_prepare($conn, 'SELECT DISTINCT brand_name FROM brands ORDER BY brand_name');
if ($brand_statement === false) {
    throw new RuntimeException('Unable to load product brands: ' . mysqli_error($conn));
}
if (!mysqli_stmt_execute($brand_statement)) {
    throw new RuntimeException('Unable to load product brands: ' . mysqli_stmt_error($brand_statement));
}
$brand_result = mysqli_stmt_get_result($brand_statement);
if ($brand_result === false) {
    throw new RuntimeException('Unable to read product brands: ' . mysqli_stmt_error($brand_statement));
}
$brands = mysqli_fetch_all($brand_result, MYSQLI_ASSOC);
mysqli_stmt_close($brand_statement);

$hero_products_statement = mysqli_prepare(
    $conn,
    'SELECT m.mobile_id, m.name, m.price, m.stock, m.image_url, b.brand_name
     FROM mobiles m
     JOIN brands b ON b.brand_id = m.brand_id
     ORDER BY m.created_at DESC, m.price DESC, m.mobile_id DESC
     LIMIT 16'
);
if ($hero_products_statement === false) {
    throw new RuntimeException('Unable to prepare featured products: ' . mysqli_error($conn));
}
if (!mysqli_stmt_execute($hero_products_statement)) {
    throw new RuntimeException('Unable to load featured products: ' . mysqli_stmt_error($hero_products_statement));
}
$hero_products_result = mysqli_stmt_get_result($hero_products_statement);
if ($hero_products_result === false) {
    throw new RuntimeException('Unable to read featured products: ' . mysqli_stmt_error($hero_products_statement));
}
$hero_products = mysqli_fetch_all($hero_products_result, MYSQLI_ASSOC);
mysqli_stmt_close($hero_products_statement);

$find_featured_product = static function ($products, $brand_name, $name_fragment = '') {
    foreach ($products as $product) {
        if (strcasecmp($product['brand_name'], $brand_name) === 0
            && ($name_fragment === '' || stripos($product['name'], $name_fragment) !== false)) {
            return $product;
        }
    }

    return null;
};

$latest_product = isset($hero_products[0]) ? $hero_products[0] : null;
$hero_slides = array(
    array(
        'eyebrow' => 'MOBILEHUB EXCLUSIVE',
        'title' => 'Exclusive Deals on Premium Mobiles',
        'description' => 'Discover your next upgrade with great prices on top phones.',
        'product' => $latest_product
    ),
    array(
        'eyebrow' => 'GALAXY SPOTLIGHT',
        'title' => 'Up to 50% off on Samsung',
        'description' => 'Find a Galaxy phone to match your style and budget.',
        'product' => $find_featured_product($hero_products, 'Samsung')
    ),
    array(
        'eyebrow' => 'IPHONE 16 OFFERS',
        'title' => 'iPhone 16 offers',
        'description' => 'Explore the latest iPhone deals and make the switch.',
        'product' => $find_featured_product($hero_products, 'Apple', 'iPhone 16')
            ?: $find_featured_product($hero_products, 'Apple')
    ),
    array(
        'eyebrow' => 'DELIVERY ON US',
        'title' => 'Free shipping above ₹500',
        'description' => 'Shop your favorite phone and enjoy free delivery.',
        'product' => $latest_product
    )
);
$deal_product = $latest_product;
$trending_products = array_slice($hero_products, 0, 10);

$build_brand_url = static function ($selected_brand) use ($min_price, $max_price, $sort) {
    $parameters = array(
        'min' => $min_price === null ? '' : $min_price,
        'max' => $max_price === null ? '' : $max_price
    );
    if ($selected_brand !== '') {
        $parameters['brand'] = $selected_brand;
    }
    if ($sort !== 'featured') {
        $parameters['sort'] = $sort;
    }

    return 'index.php?' . http_build_query($parameters);
};

$order_by = $sort_options[$sort];
$min_filter = $min_price === null ? -1 : $min_price;
$max_filter = $max_price === null ? -1 : $max_price;
$products_statement = mysqli_prepare(
    $conn,
    "SELECT m.*, b.brand_name,
            ROUND(m.price * 0.2, 0) AS discount_amount,
            ROUND(m.price * 0.8, 0) AS discounted_price,
            (SELECT ROUND(AVG(rv.rating), 1) FROM reviews rv WHERE rv.mobile_id = m.mobile_id) AS average_rating,
            (SELECT COUNT(*) FROM reviews rv WHERE rv.mobile_id = m.mobile_id) AS review_count
     FROM mobiles m
     JOIN brands b ON m.brand_id = b.brand_id
     WHERE (? < 0 OR m.price * 0.8 >= ?)
       AND (? < 0 OR m.price * 0.8 < ?)
       AND (? = '' OR b.brand_name = ?)
     ORDER BY $order_by
     LIMIT 20"
);
if ($products_statement === false) {
    throw new RuntimeException('Unable to prepare the product listing: ' . mysqli_error($conn));
}
if (!mysqli_stmt_bind_param(
    $products_statement,
    'ddddss',
    $min_filter,
    $min_filter,
    $max_filter,
    $max_filter,
    $brand_filter,
    $brand_filter
)) {
    throw new RuntimeException('Unable to bind product filters: ' . mysqli_stmt_error($products_statement));
}
if (!mysqli_stmt_execute($products_statement)) {
    throw new RuntimeException('Unable to load products: ' . mysqli_stmt_error($products_statement));
}
$products_result = mysqli_stmt_get_result($products_statement);
if ($products_result === false) {
    throw new RuntimeException('Unable to read products: ' . mysqli_stmt_error($products_statement));
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>">
    <title>MobileHub - Best Mobiles Online | Shop Now</title>
    <script>
        if (window.matchMedia('(prefers-reduced-motion: no-preference)').matches) {
            try {
                if (!window.sessionStorage.getItem('mobilehubIntroSeen')) {
                    window.sessionStorage.setItem('mobilehubIntroSeen', '1');
                    document.documentElement.classList.add('show-home-intro');
                }
            } catch (storageError) {
                console.warn('MobileHub intro could not use session storage.', storageError);
            }
        }
    </script>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>styles.css">
</head>
<body>

<div class="home-intro" data-home-intro role="dialog" aria-modal="true" aria-label="Welcome to MobileHub" aria-hidden="true">
    <div class="home-intro-glow home-intro-glow-one"></div>
    <div class="home-intro-glow home-intro-glow-two"></div>
    <div class="home-intro-content">
        <div class="home-intro-logo"><span aria-hidden="true">M</span><strong>MobileHub</strong></div>
        <div class="home-intro-phone" aria-hidden="true">📱</div>
        <p class="home-intro-tagline">Find your next phone</p>
        <div class="home-intro-progress" aria-hidden="true"><span></span></div>
    </div>
    <button class="home-intro-skip" type="button" data-home-intro-skip>Skip</button>
</div>

<?php include 'includes/site_header.php'; ?>

<div class="offers-ticker" role="region" aria-label="Current MobileHub offers">
    <div class="offers-ticker-track">
        <div class="offers-ticker-group">
            <span>⚡ Up to 20% off on every phone</span>
            <span>🚚 Free shipping above ₹500</span>
            <span>📱 New arrivals added regularly</span>
            <span>🎁 Extra bank offers on selected phones</span>
        </div>
        <div class="offers-ticker-group" aria-hidden="true">
            <span>⚡ Up to 20% off on every phone</span>
            <span>🚚 Free shipping above ₹500</span>
            <span>📱 New arrivals added regularly</span>
            <span>🎁 Extra bank offers on selected phones</span>
        </div>
    </div>
</div>

<div class="home-ambient" aria-hidden="true">
    <span class="ambient-phone ambient-phone-one"></span>
    <span class="ambient-phone ambient-phone-two"></span>
    <span class="ambient-phone ambient-phone-three"></span>
    <span class="ambient-orb ambient-orb-one"></span>
    <span class="ambient-orb ambient-orb-two"></span>
    <span class="ambient-orb ambient-orb-three"></span>
    <span class="ambient-orb ambient-orb-four"></span>
</div>

<section class="hero-banner hero-slider" data-hero-slider role="region" aria-label="Featured mobile offers">
    <div class="hero-slider-track">
        <?php foreach ($hero_slides as $slide_index => $slide):
            $slide_product = $slide['product'];
            $slide_image = $slide_product && !empty($slide_product['image_url']) ? trim($slide_product['image_url']) : '';
        ?>
            <article
                class="hero-slide<?php echo $slide_index === 0 ? ' is-active' : ''; ?>"
                data-hero-slide
                aria-hidden="<?php echo $slide_index === 0 ? 'false' : 'true'; ?>">
                <div class="hero-slide-copy">
                    <span class="hero-eyebrow"><?php echo htmlspecialchars($slide['eyebrow'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <h1><?php echo htmlspecialchars($slide['title'], ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p><?php echo htmlspecialchars($slide['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <button class="btn-primary" type="button" data-scroll-products>Explore Now</button>
                </div>
                <div class="hero-slide-visual">
                    <?php if ($slide_image !== ''): ?>
                        <img
                            src="<?php echo htmlspecialchars($site_base_url . ltrim($slide_image, '/'), ENT_QUOTES, 'UTF-8'); ?>"
                            alt="<?php echo htmlspecialchars($slide_product['name'], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php else: ?>
                        <span class="hero-phone-fallback" aria-hidden="true">📱</span>
                    <?php endif; ?>
                    <?php if ($slide_product): ?>
                        <span class="hero-product-caption">
                            <?php echo htmlspecialchars($slide_product['name'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <div class="hero-slider-controls" role="group" aria-label="Choose a featured offer">
        <button type="button" class="hero-slider-arrow" data-slide-previous aria-label="Previous offer">‹</button>
        <div class="hero-slider-dots">
            <?php foreach ($hero_slides as $slide_index => $slide): ?>
                <button
                    type="button"
                    class="hero-slider-dot<?php echo $slide_index === 0 ? ' is-active' : ''; ?>"
                    data-slide-to="<?php echo (int) $slide_index; ?>"
                    aria-label="Show offer <?php echo (int) ($slide_index + 1); ?>"
                    aria-current="<?php echo $slide_index === 0 ? 'true' : 'false'; ?>"></button>
            <?php endforeach; ?>
        </div>
        <button type="button" class="hero-slider-arrow" data-slide-next aria-label="Next offer">›</button>
    </div>
</section>

<div class="main-content">
    <section class="top-brands-section" aria-labelledby="top-brands-title">
        <div class="home-section-heading">
            <div>
                <span class="section-eyebrow">SHOP YOUR FAVORITES</span>
                <h2 id="top-brands-title">Top Brands</h2>
            </div>
            <span class="horizontal-hint">Swipe to explore <span aria-hidden="true">→</span></span>
        </div>
        <div class="top-brands-track" aria-label="Filter products by brand">
            <a
                class="brand-tile<?php echo $brand_filter === '' ? ' is-active' : ''; ?>"
                href="<?php echo htmlspecialchars($build_brand_url(''), ENT_QUOTES, 'UTF-8'); ?>"
                <?php echo $brand_filter === '' ? 'aria-current="true"' : ''; ?>>
                <span class="brand-tile-mark" aria-hidden="true">✦</span>
                <span>All brands</span>
            </a>
            <?php foreach ($brands as $brand): ?>
                <a
                    class="brand-tile<?php echo $brand_filter === $brand['brand_name'] ? ' is-active' : ''; ?>"
                    href="<?php echo htmlspecialchars($build_brand_url($brand['brand_name']), ENT_QUOTES, 'UTF-8'); ?>"
                    <?php echo $brand_filter === $brand['brand_name'] ? 'aria-current="true"' : ''; ?>>
                    <span class="brand-tile-mark" aria-hidden="true"><?php echo htmlspecialchars(strtoupper(substr($brand['brand_name'], 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
                    <span><?php echo htmlspecialchars($brand['brand_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($deal_product): ?>
        <section class="deal-of-day-section" aria-labelledby="deal-of-day-title">
            <div class="deal-of-day-copy">
                <span class="deal-badge">TODAY'S PICK</span>
                <h2 id="deal-of-day-title">Deal of the Day</h2>
                <p>One standout phone. A limited-time price.</p>
                <div class="deal-countdown-label">Deal ends in</div>
                <div class="deal-countdown" data-deal-countdown aria-label="Time remaining today">
                    <span data-countdown-hours>00</span><b>:</b><span data-countdown-minutes>00</span><b>:</b><span data-countdown-seconds>00</span>
                </div>
                <a class="deal-view-link" href="<?php echo htmlspecialchars($site_base_url . 'product_detail.php?id=' . (int) $deal_product['mobile_id'], ENT_QUOTES, 'UTF-8'); ?>">Shop this deal <span aria-hidden="true">→</span></a>
            </div>
            <a class="deal-product" href="<?php echo htmlspecialchars($site_base_url . 'product_detail.php?id=' . (int) $deal_product['mobile_id'], ENT_QUOTES, 'UTF-8'); ?>">
                <?php if (!empty($deal_product['image_url'])): ?>
                    <img src="<?php echo htmlspecialchars($site_base_url . ltrim($deal_product['image_url'], '/'), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($deal_product['name'], ENT_QUOTES, 'UTF-8'); ?>">
                <?php else: ?>
                    <span class="deal-phone-fallback" aria-hidden="true">📱</span>
                <?php endif; ?>
                <span class="deal-product-info">
                    <strong><?php echo htmlspecialchars($deal_product['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                    <span class="deal-price">₹<?php echo number_format(round((float) $deal_product['price'] * 0.8)); ?></span>
                    <del>₹<?php echo number_format((float) $deal_product['price']); ?></del>
                </span>
            </a>
        </section>
    <?php endif; ?>

    <?php if (count($trending_products) > 0): ?>
        <section class="trending-section" aria-labelledby="trending-title">
            <div class="home-section-heading trending-heading">
                <div>
                    <span class="section-eyebrow">CUSTOMER FAVORITES</span>
                    <h2 id="trending-title">Trending Phones</h2>
                </div>
                <div class="trending-controls">
                    <button type="button" data-trending-scroll="-1" aria-label="Scroll trending phones left">‹</button>
                    <button type="button" data-trending-scroll="1" aria-label="Scroll trending phones right">›</button>
                </div>
            </div>
            <div class="trending-track" data-trending-track tabindex="0" aria-label="Trending phones">
                <?php foreach ($trending_products as $trending_product):
                    $trending_brand_is_in_name = stripos($trending_product['name'], $trending_product['brand_name']) === 0;
                ?>
                    <a class="trending-card" href="<?php echo htmlspecialchars($site_base_url . 'product_detail.php?id=' . (int) $trending_product['mobile_id'], ENT_QUOTES, 'UTF-8'); ?>">
                        <span class="trending-card-image">
                            <?php if (!empty($trending_product['image_url'])): ?>
                                <img src="<?php echo htmlspecialchars($site_base_url . ltrim($trending_product['image_url'], '/'), ENT_QUOTES, 'UTF-8'); ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <span aria-hidden="true">📱</span>
                            <?php endif; ?>
                        </span>
                        <?php if (!$trending_brand_is_in_name): ?>
                            <span class="trending-card-brand"><?php echo htmlspecialchars($trending_product['brand_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php endif; ?>
                        <strong><?php echo htmlspecialchars($trending_product['name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                        <span class="trending-card-price">₹<?php echo number_format(round((float) $trending_product['price'] * 0.8)); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Promotional Banner -->
    <div class="deals-banner">
        🔥 LIMITED TIME OFFER - GET FLAT 20% OFF ON ALL PRODUCTS
    </div>

    <!-- Categories Section -->
    <div class="category-section">
        <div class="category-title">🏷️ Shop by Price Range</div>
        <div class="quick-filters">
            <?php foreach ($price_ranges as $range): ?>
                <a
                    class="filter-chip<?php echo $price_range_is_active($range) ? ' active' : ''; ?>"
                    href="<?php echo htmlspecialchars($build_filter_url($range), ENT_QUOTES, 'UTF-8'); ?>"
                    <?php echo $price_range_is_active($range) ? 'aria-current="true"' : ''; ?>>
                    <?php echo htmlspecialchars($range['label'], ENT_QUOTES, 'UTF-8'); ?>
                </a>
            <?php endforeach; ?>
        </div>
        <form class="catalog-controls" method="get" action="index.php">
            <input type="hidden" name="min" value="<?php echo $min_price === null ? '' : htmlspecialchars((string) $min_price, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="max" value="<?php echo $max_price === null ? '' : htmlspecialchars((string) $max_price, ENT_QUOTES, 'UTF-8'); ?>">
            <label>
                <span>Brand</span>
                <select name="brand">
                    <option value="">All brands</option>
                    <?php foreach ($brands as $brand): ?>
                        <option value="<?php echo htmlspecialchars($brand['brand_name'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo $brand_filter === $brand['brand_name'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($brand['brand_name'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Sort by</span>
                <select name="sort">
                    <option value="featured" <?php echo $sort === 'featured' ? 'selected' : ''; ?>>Featured</option>
                    <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: low to high</option>
                    <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: high to low</option>
                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
                </select>
            </label>
            <button type="submit" class="filter-apply">Apply</button>
        </form>
    </div>

    <!-- Featured Offers -->
    <div class="highlight-section" data-scroll-reveal>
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
            <span class="product-total"><?php echo mysqli_num_rows($products_result); ?> products shown</span>
        </div>

        <div class="products-grid">
            <?php if (mysqli_num_rows($products_result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($products_result)):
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
            <?php else: ?>
                <div class="no-products">
                    <div class="no-products-icon">📱</div>
                    <h3>No mobiles found</h3>
                    <p>Try a different price range or clear your filters to browse all mobiles.</p>
                    <a href="index.php?min=&amp;max=" class="clear-filters-btn">Clear filters</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Info Section -->
    <div class="highlight-section why-shop-section" data-scroll-reveal>
        <h3>💡 Why Shop with MobileHub?</h3>
        <div class="why-shop-grid">
            <div class="why-shop-item">
                <div class="why-shop-icon" aria-hidden="true">✅</div>
                <div class="why-shop-title">100% Authentic</div>
                <div class="why-shop-copy">Guaranteed genuine products</div>
            </div>
            <div class="why-shop-item">
                <div class="why-shop-icon" aria-hidden="true">🚚</div>
                <div class="why-shop-title">Fast Delivery</div>
                <div class="why-shop-copy">Quick shipping all across India</div>
            </div>
            <div class="why-shop-item">
                <div class="why-shop-icon" aria-hidden="true">💰</div>
                <div class="why-shop-title">Best Prices</div>
                <div class="why-shop-copy">Price match guarantee on all products</div>
            </div>
            <div class="why-shop-item">
                <div class="why-shop-icon" aria-hidden="true">🛡️</div>
                <div class="why-shop-title">Secure Payment</div>
                <div class="why-shop-copy">Safe and encrypted transactions</div>
            </div>
        </div>
    </div>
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