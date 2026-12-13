<?php
include __DIR__ . '/../db_connect.php';
session_start();
include_once __DIR__ . '/../includes/site_config.php';
include_once __DIR__ . '/../includes/admin_auth.php';

mobilehub_require_admin($site_base_url . 'login.php');

// UPDATE ORDER STATUS
if (isset($_GET['update_status'])) {
    $order_id  = $_GET['order_id'];
    $new_status = mysqli_real_escape_string($conn, $_GET['status']);
    mysqli_query($conn, "UPDATE orders SET status='$new_status' WHERE order_id=$order_id");
    header("Location: manage_orders.php");
    exit();
}

// GET ALL ORDERS
$sql = "SELECT o.*, u.name as customer_name, u.email, u.phone,
               a.full_address, a.city, a.state, a.pincode
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        JOIN addresses a ON o.address_id = a.address_id
        ORDER BY o.order_date DESC";
$orders_result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo htmlspecialchars($site_base_url . 'admin/', ENT_QUOTES, 'UTF-8'); ?>">
    <title>Manage Orders - Admin</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; display: flex; }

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
        }
        .sidebar a:hover { background: rgba(255,255,255,0.2); }
        .sidebar a.active { background: rgba(255,255,255,0.3); }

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

        .section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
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
            font-size: 13px;
            color: #333;
            vertical-align: top;
        }
        tr:hover td { background: #f9f9f9; }

        .status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .status.pending   { background: #fff3cd; color: #856404; }
        .status.confirmed { background: #cce5ff; color: #004085; }
        .status.shipped   { background: #d1ecf1; color: #0c5460; }
        .status.delivered { background: #d4edda; color: #155724; }
        .status.cancelled { background: #f8d7da; color: #721c24; }

        .status-form select {
            padding: 6px 10px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 12px;
            cursor: pointer;
        }
        .status-form button {
            background: #667eea;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 12px;
            margin-left: 5px;
        }
        .status-form button:hover { opacity: 0.9; }

        .customer-info { font-size: 12px; color: #666; margin-top: 3px; }
        .address-info  { font-size: 11px; color: #888; margin-top: 3px; }

        .view-items {
            background: #667eea;
            color: white;
            padding: 5px 12px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
        }
    </style>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>styles.css">
</head>
<body class="admin-page">
<?php include_once __DIR__ . '/../includes/ambient_decor.php'; ?>

<!-- SIDEBAR -->
<div class="sidebar">
    <h2>⚙️ Admin Panel</h2>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="add_product.php">➕ Add Product</a>
    <a href="manage_products.php">📱 Manage Products</a>
    <a href="manage_orders.php" class="active">📦 Manage Orders</a>
    <a href="manage_users.php">👥 Manage Users</a>
    <a href="../index.php">🏠 View Website</a>
    <a href="../logout.php">🚪 Logout</a>
</div>

<!-- MAIN -->
<div class="main">
    <h1>📦 Manage Orders</h1>

    <div class="section">
        <table>
            <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Amount</th>
                <th>Payment</th>
                <th>Delivery Address</th>
                <th>Status</th>
                <th>Update Status</th>
                <th>Date</th>
            </tr>

            <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
            <tr>
                <td><b>#<?php echo $order['order_id']; ?></b></td>
                <td>
                    <?php echo $order['customer_name']; ?>
                    <div class="customer-info">
                        📧 <?php echo $order['email']; ?><br>
                        📱 <?php echo $order['phone']; ?>
                    </div>
                </td>
                <td><b>₹<?php echo number_format($order['total_amount']); ?></b></td>
                <td><?php echo $order['payment_method']; ?></td>
                <td>
                    <div class="address-info">
                        <?php echo $order['full_address']; ?>,
                        <?php echo $order['city']; ?>,
                        <?php echo $order['state']; ?> -
                        <?php echo $order['pincode']; ?>
                    </div>
                </td>
                <td>
                    <span class="status <?php echo $order['status']; ?>">
                        <?php echo ucfirst($order['status']); ?>
                    </span>
                </td>
                <td>
                    <div class="status-form">
                        <select id="status_<?php echo $order['order_id']; ?>">
                            <option value="pending"   <?php if($order['status']=='pending')   echo 'selected'; ?>>Pending</option>
                            <option value="confirmed" <?php if($order['status']=='confirmed') echo 'selected'; ?>>Confirmed</option>
                            <option value="shipped"   <?php if($order['status']=='shipped')   echo 'selected'; ?>>Shipped</option>
                            <option value="delivered" <?php if($order['status']=='delivered') echo 'selected'; ?>>Delivered</option>
                            <option value="cancelled" <?php if($order['status']=='cancelled') echo 'selected'; ?>>Cancelled</option>
                        </select>
                        <button onclick="updateStatus(<?php echo $order['order_id']; ?>)">
                            Update
                        </button>
                    </div>
                </td>
                <td><?php echo date('d M Y', strtotime($order['order_date'])); ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<script>
function updateStatus(orderId) {
    var status = document.getElementById('status_' + orderId).value;
    window.location.href = new URL(
        'manage_orders.php?update_status=1&order_id=' + orderId + '&status=' + status,
        document.baseURI
    ).href;
}
</script>

</body>
</html>