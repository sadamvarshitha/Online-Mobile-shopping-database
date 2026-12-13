<?php
include __DIR__ . '/../db_connect.php';
session_start();
include_once __DIR__ . '/../includes/site_config.php';
include_once __DIR__ . '/../includes/admin_auth.php';

mobilehub_require_admin($site_base_url . 'login.php');

// DELETE USER
if (isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    mysqli_query($conn, "DELETE FROM users WHERE user_id=$delete_id AND role='customer'");
    header("Location: manage_users.php");
    exit();
}

// GET ALL USERS
$sql    = "SELECT * FROM users ORDER BY created_at DESC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo htmlspecialchars($site_base_url . 'admin/', ENT_QUOTES, 'UTF-8'); ?>">
    <title>Manage Users - Admin</title>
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

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
        }
        .stat-card .icon { font-size: 35px; margin-bottom: 8px; }
        .stat-card .number {
            font-size: 28px;
            font-weight: bold;
            color: #667eea;
        }
        .stat-card .label {
            color: #888;
            font-size: 13px;
            margin-top: 5px;
        }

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

        .role {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .role.admin    { background: #667eea; color: white; }
        .role.customer { background: #d4edda; color: #155724; }

        .btn-delete {
            background: #ff4444;
            color: white;
            border: none;
            padding: 6px 14px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 12px;
            text-decoration: none;
        }
        .btn-delete:hover { opacity: 0.8; }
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
    <a href="manage_orders.php">📦 Manage Orders</a>
    <a href="manage_users.php" class="active">👥 Manage Users</a>
    <a href="../index.php">🏠 View Website</a>
    <a href="../logout.php">🚪 Logout</a>
</div>

<!-- MAIN -->
<div class="main">
    <h1>👥 Manage Users</h1>

    <?php
    $total_users    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM users"))['t'];
    $total_customers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM users WHERE role='customer'"))['t'];
    $total_admins   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as t FROM users WHERE role='admin'"))['t'];
    ?>

    <!-- STATS -->
    <div class="stats">
        <div class="stat-card">
            <div class="icon">👥</div>
            <div class="number"><?php echo $total_users; ?></div>
            <div class="label">Total Users</div>
        </div>
        <div class="stat-card">
            <div class="icon">🛒</div>
            <div class="number"><?php echo $total_customers; ?></div>
            <div class="label">Customers</div>
        </div>
        <div class="stat-card">
            <div class="icon">⚙️</div>
            <div class="number"><?php echo $total_admins; ?></div>
            <div class="label">Admins</div>
        </div>
    </div>

    <!-- USERS TABLE -->
    <div class="section">
        <h2>👥 All Users</h2>
        <table>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Joined</th>
                <th>Action</th>
            </tr>
            <?php while ($user = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td>#<?php echo $user['user_id']; ?></td>
                <td><?php echo $user['name']; ?></td>
                <td><?php echo $user['email']; ?></td>
                <td><?php echo $user['phone'] ?? 'N/A'; ?></td>
                <td>
                    <span class="role <?php echo $user['role']; ?>">
                        <?php echo ucfirst($user['role']); ?>
                    </span>
                </td>
                <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                <td>
                    <?php if ($user['role'] != 'admin'): ?>
                        <a href="manage_users.php?delete=<?php echo $user['user_id']; ?>"
                           class="btn-delete"
                           onclick="return confirm('Delete this user?')">
                           🗑 Delete
                        </a>
                    <?php else: ?>
                        <span style="color:#888; font-size:12px;">Protected</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

</body>
</html>