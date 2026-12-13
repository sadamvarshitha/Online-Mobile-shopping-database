<?php
include __DIR__ . '/../db_connect.php';
session_start();
include_once __DIR__ . '/../includes/site_config.php';
include_once __DIR__ . '/../includes/admin_auth.php';

mobilehub_require_admin($site_base_url . 'login.php');

$stats_statement = mysqli_prepare(
    $conn,
    "SELECT
        (SELECT COUNT(*) FROM orders) AS total_orders,
        (SELECT COUNT(*) FROM users) AS total_users,
        (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status <> 'cancelled') AS total_sales,
        (SELECT COUNT(*) FROM mobiles) AS total_products"
);
if ($stats_statement === false) {
    throw new RuntimeException('Unable to prepare dashboard totals: ' . mysqli_error($conn));
}
if (!mysqli_stmt_execute($stats_statement)) {
    throw new RuntimeException('Unable to load dashboard totals: ' . mysqli_stmt_error($stats_statement));
}
if (!mysqli_stmt_bind_result($stats_statement, $total_orders, $total_users, $total_sales, $total_products)
    || mysqli_stmt_fetch($stats_statement) !== true) {
    throw new RuntimeException('Unable to read dashboard totals: ' . mysqli_stmt_error($stats_statement));
}
mysqli_stmt_close($stats_statement);

$orders_statement = mysqli_prepare(
    $conn,
    'SELECT o.order_id, u.name AS customer_name, o.total_amount, o.payment_method, o.status, o.order_date
     FROM orders o
     JOIN users u ON o.user_id = u.user_id
     ORDER BY o.order_date DESC
     LIMIT 10'
);
if ($orders_statement === false) {
    throw new RuntimeException('Unable to prepare recent orders: ' . mysqli_error($conn));
}
if (!mysqli_stmt_execute($orders_statement)) {
    throw new RuntimeException('Unable to load recent orders: ' . mysqli_stmt_error($orders_statement));
}
$orders_result = mysqli_stmt_get_result($orders_statement);
if ($orders_result === false) {
    throw new RuntimeException('Unable to read recent orders: ' . mysqli_stmt_error($orders_statement));
}
$recent_orders = mysqli_fetch_all($orders_result, MYSQLI_ASSOC);
mysqli_stmt_close($orders_statement);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo htmlspecialchars($site_base_url . 'admin/', ENT_QUOTES, 'UTF-8'); ?>">
    <title>Admin Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; display: flex; }

        /* SIDEBAR */
        .sidebar {
            width: 250px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            min-height: 100vh;
            padding: 20px 0;
            position: fixed;
        }
        .sidebar h2 {
            color: white;
            text-align: center;
            padding: 20px;
            font-size: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            margin-bottom: 20px;
        }
        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 15px 25px;
            font-size: 15px;
            transition: background 0.3s;
        }
        .sidebar a:hover { background: rgba(255,255,255,0.2); }
        .sidebar a.active { background: rgba(255,255,255,0.3); }

        /* MAIN CONTENT */
        .main {
            margin-left: 250px;
            padding: 30px;
            width: 100%;
        }

        .main h1 {
            font-size: 28px;
            color: #333;
            margin-bottom: 25px;
        }

        /* STATS CARDS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 35px;
        }
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
        }
        .stat-card .icon { font-size: 40px; margin-bottom: 10px; }
        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
        }
        .stat-card .label {
            color: #888;
            font-size: 14px;
            margin-top: 5px;
        }

        /* RECENT ORDERS TABLE */
        .section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
        }
        .section h2 {
            font-size: 20px;
            margin-bottom: 20px;
            color: #333;
            border-left: 5px solid #667eea;
            padding-left: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 12px;
            text-align: left;
            font-size: 14px;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
            color: #333;
        }
        tr:hover td { background: #f9f9f9; }

        .status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .status.pending  { background: #fff3cd; color: #856404; }
        .status.confirmed { background: #cce5ff; color: #004085; }
        .status.shipped  { background: #d4edda; color: #155724; }
        .status.delivered { background: #d4edda; color: #155724; }
        .status.cancelled { background: #f8d7da; color: #721c24; }
    </style>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>styles.css">
</head>
<body class="admin-page">
<?php include_once __DIR__ . '/../includes/ambient_decor.php'; ?>

<!-- SIDEBAR -->
<div class="sidebar">
    <h2>⚙️ Admin Panel</h2>
    <a href="dashboard.php" class="active">📊 Dashboard</a>
    <a href="add_product.php">➕ Add Product</a>
    <a href="manage_products.php">📱 Manage Products</a>
    <a href="manage_orders.php">📦 Manage Orders</a>
    <a href="manage_users.php">👥 Manage Users</a>
    <a href="../index.php">🏠 View Website</a>
    <a href="../logout.php">🚪 Logout</a>
</div>

<!-- MAIN -->
<div class="main">
    <h1>📊 Dashboard</h1>

    <!-- STATS -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="icon">📦</div>
            <div class="number"><?php echo $total_orders; ?></div>
            <div class="label">Total Orders</div>
        </div>
        <div class="stat-card">
            <div class="icon">👥</div>
            <div class="number"><?php echo $total_users; ?></div>
            <div class="label">Total Users</div>
        </div>
        <div class="stat-card">
            <div class="icon">💰</div>
            <div class="number">₹<?php echo number_format((float) $total_sales, 2); ?></div>
            <div class="label">Total Sales</div>
        </div>
        <div class="stat-card">
            <div class="icon">📱</div>
            <div class="number"><?php echo (int) $total_products; ?></div>
            <div class="label">Total Products</div>
        </div>
    </div>

    <!-- RECENT ORDERS -->
    <div class="section">
        <h2>🕐 Recent Orders</h2>
        <table>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Amount</th>
                <th>Payment</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
            <?php foreach ($recent_orders as $order): ?>
            <tr>
                <td>#<?php echo (int) $order['order_id']; ?></td>
                <td><?php echo htmlspecialchars($order['customer_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td>₹<?php echo number_format((float) $order['total_amount'], 2); ?></td>
                <td><?php echo htmlspecialchars($order['payment_method'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td>
                    <span class="status <?php echo htmlspecialchars($order['status'], ENT_QUOTES, 'UTF-8'); ?>">
                        <?php echo htmlspecialchars(ucfirst($order['status']), ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                </td>
                <td><?php echo date('d M Y', strtotime($order['order_date'])); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (count($recent_orders) === 0): ?>
            <tr>
                <td colspan="6">No orders have been placed yet.</td>
            </tr>
            <?php endif; ?>
        </table>
    </div>
</div>

</body>
</html>