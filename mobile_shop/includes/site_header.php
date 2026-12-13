<?php
$cart_count = 0;
if (isset($_SESSION['user_id'])) {
    $cart_count_statement = mysqli_prepare($conn, 'SELECT COALESCE(SUM(quantity), 0) AS total FROM cart WHERE user_id = ?');
    if ($cart_count_statement === false) {
        throw new RuntimeException('Unable to prepare the cart count query: ' . mysqli_error($conn));
    }

    $user_id = (int) $_SESSION['user_id'];
    if (!mysqli_stmt_bind_param($cart_count_statement, 'i', $user_id)) {
        throw new RuntimeException('Unable to bind the cart count query: ' . mysqli_stmt_error($cart_count_statement));
    }
    if (!mysqli_stmt_execute($cart_count_statement)) {
        throw new RuntimeException('Unable to load the cart count: ' . mysqli_stmt_error($cart_count_statement));
    }

    if (!mysqli_stmt_bind_result($cart_count_statement, $cart_count)) {
        throw new RuntimeException('Unable to read the cart count: ' . mysqli_stmt_error($cart_count_statement));
    }
    if (mysqli_stmt_fetch($cart_count_statement) !== true) {
        throw new RuntimeException('Unable to fetch the cart count: ' . mysqli_stmt_error($cart_count_statement));
    }
    $cart_count = (int) $cart_count;
    mysqli_stmt_close($cart_count_statement);
}

$header_search_query = isset($header_search_query) ? $header_search_query : '';
$header_is_admin = isset($_SESSION['user_role'])
    && strtolower(trim((string) $_SESSION['user_role'])) === 'admin';
?>
<?php include_once __DIR__ . '/ambient_decor.php'; ?>
<nav class="navbar" data-sticky-nav>
    <a href="index.php" class="navbar-brand" aria-label="MobileHub home">
        <span aria-hidden="true">📱</span>
        <span class="brand-name">MobileHub</span>
    </a>

    <form class="search-container" action="search.php" method="get" role="search">
        <input
            type="search"
            name="q"
            id="searchInput"
            placeholder="Search mobiles and brands"
            value="<?php echo htmlspecialchars($header_search_query, ENT_QUOTES, 'UTF-8'); ?>"
            aria-label="Search mobiles and brands">
        <button type="submit">Search</button>
    </form>

    <div class="nav-links">
        <a href="cart.php" class="nav-link cart-link">
            <span aria-hidden="true">🛒</span> Cart
            <span class="cart-badge"><?php echo $cart_count; ?></span>
        </a>
        <?php if (isset($_SESSION['user_name'])): ?>
            <details class="account-menu">
                <summary class="nav-link">
                    <span aria-hidden="true">👤</span>
                    <?php echo htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8'); ?>
                    <span class="account-caret" aria-hidden="true">▾</span>
                </summary>
                <div class="account-menu-panel">
                    <a href="index.php">Continue shopping</a>
                    <?php if ($header_is_admin): ?>
                        <a href="admin/dashboard.php">Admin Dashboard</a>
                        <a href="admin/add_product.php">Add Product</a>
                    <?php endif; ?>
                    <a href="logout.php">Sign out</a>
                </div>
            </details>
        <?php else: ?>
            <a href="login.php" class="nav-link btn-login">Sign in</a>
            <a href="register.php" class="nav-link nav-register">Create account</a>
        <?php endif; ?>
    </div>
</nav>
