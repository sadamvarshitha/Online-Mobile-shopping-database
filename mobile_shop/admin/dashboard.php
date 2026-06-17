<?php
include '../db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// Total Stats
$total_orders   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM orders"))['total'];
$total_users    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role='customer'"))['total'];
$total_products = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM mobiles"))['total'];
$total_revenue  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_amount) as total FROM orders"))['total'];

// Recent Orders
$orders_sql = "SELECT o.*, u.name as customer_name 
               FROM orders o 
               JOIN users u ON o.user_id = u.user_id 
               ORDER BY o.order_date DESC 
               LIMIT 10";
$orders_result = mysqli_query($conn, $orders_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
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
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h2>⚙️ Admin Panel</h2>
    <a href="dashboard.php" class="active">📊 Dashboard</a>
    <a href="add_product.php">➕ Add Product</a>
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
            <div class="icon">📱</div>
            <div class="number"><?php echo $total_products; ?></div>
            <div class="label">Total Products</div>
        </div>
        <div class="stat-card">
            <div class="icon">💰</div>
            <div class="number">₹<?php echo number_format($total_revenue ?? 0); ?></div>
            <div class="label">Total Revenue</div>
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
            <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
            <tr>
                <td>#<?php echo $order['order_id']; ?></td>
                <td><?php echo $order['customer_name']; ?></td>
                <td>₹<?php echo number_format($order['total_amount']); ?></td>
                <td><?php echo $order['payment_method']; ?></td>
                <td>
                    <span class="status <?php echo $order['status']; ?>">
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                </td>
                <td><?php echo date('d M Y', strtotime($order['order_date'])); ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

</body>
</html>