<?php
include __DIR__ . '/../db_connect.php';
session_start();
include_once __DIR__ . '/../includes/site_config.php';
include_once __DIR__ . '/../includes/admin_auth.php';
include_once __DIR__ . '/../includes/product_images.php';

mobilehub_require_admin($site_base_url . 'login.php');

$brands_statement = mysqli_prepare($conn, 'SELECT brand_id, brand_name FROM brands ORDER BY brand_name');
if ($brands_statement === false || !mysqli_stmt_execute($brands_statement)) {
    throw new RuntimeException('Unable to load product brands: ' . mysqli_error($conn));
}
$brands = mysqli_stmt_get_result($brands_statement);
if ($brands === false) {
    throw new RuntimeException('Unable to read product brands: ' . mysqli_stmt_error($brands_statement));
}

$categories_statement = mysqli_prepare($conn, 'SELECT category_id, category_name FROM categories ORDER BY category_name');
if ($categories_statement === false || !mysqli_stmt_execute($categories_statement)) {
    throw new RuntimeException('Unable to load product categories: ' . mysqli_error($conn));
}
$categories = mysqli_stmt_get_result($categories_statement);
if ($categories === false) {
    throw new RuntimeException('Unable to read product categories: ' . mysqli_stmt_error($categories_statement));
}

$success = "";
$error   = "";
$csrf_token = isset($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    if (!hash_equals($csrf_token, $submitted_token)) {
        $error = 'Your form session expired. Please reload and try again.';
    } else {
        $brand_id = isset($_POST['brand_id']) ? filter_var($_POST['brand_id'], FILTER_VALIDATE_INT) : false;
        $category_id = isset($_POST['category_id']) ? filter_var($_POST['category_id'], FILTER_VALIDATE_INT) : false;
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $price = isset($_POST['price']) && is_numeric($_POST['price']) ? (float) $_POST['price'] : -1;
        $stock = isset($_POST['stock']) ? filter_var($_POST['stock'], FILTER_VALIDATE_INT) : false;
        $ram = isset($_POST['ram']) ? trim($_POST['ram']) : '';
        $storage = isset($_POST['storage']) ? trim($_POST['storage']) : '';
        $camera = isset($_POST['camera']) ? trim($_POST['camera']) : '';
        $battery = isset($_POST['battery']) ? trim($_POST['battery']) : '';
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';

        if (!$brand_id || !$category_id || $name === '' || strlen($name) > 100 || $price < 0 || $stock === false || $stock < 0) {
            $error = 'Enter a valid brand, category, product name, price, and stock quantity.';
        } else {
            try {
                $image_url = mobilehub_store_product_image(isset($_FILES['image']) ? $_FILES['image'] : array());
                if ($image_url === null) {
                    $image_url = '';
                }
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }

            if ($error === '') {
                $insert_statement = mysqli_prepare(
                    $conn,
                    'INSERT INTO mobiles
                        (brand_id, category_id, name, price, stock, ram, storage, camera, battery, description, image_url)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                if ($insert_statement === false) {
                    throw new RuntimeException('Unable to prepare product creation: ' . mysqli_error($conn));
                }
                $insert_types = 'iisdi' . str_repeat('s', 6);
                if (!mysqli_stmt_bind_param(
                    $insert_statement,
                    $insert_types,
                    $brand_id,
                    $category_id,
                    $name,
                    $price,
                    $stock,
                    $ram,
                    $storage,
                    $camera,
                    $battery,
                    $description,
                    $image_url
                ) || !mysqli_stmt_execute($insert_statement)) {
                    throw new RuntimeException('Unable to add the product: ' . mysqli_stmt_error($insert_statement));
                }
                mysqli_stmt_close($insert_statement);
                $success = 'Product added successfully.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo htmlspecialchars($site_base_url . 'admin/', ENT_QUOTES, 'UTF-8'); ?>">
    <title>Add Product - Admin</title>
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
            transition: background 0.3s;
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

        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            max-width: 700px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .form-group { margin-bottom: 5px; }
        .form-group.full { grid-column: span 2; }

        label {
            display: block;
            margin-bottom: 6px;
            color: #555;
            font-weight: bold;
            font-size: 14px;
        }
        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }
        input:focus, select:focus, textarea:focus {
            border-color: #667eea;
            outline: none;
        }
        textarea { height: 100px; resize: vertical; }

        .btn-submit {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            padding: 14px 40px;
            border-radius: 25px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 20px;
            width: 100%;
        }
        .btn-submit:hover { opacity: 0.9; }

        .success {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 15px;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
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
    <a href="add_product.php" class="active">➕ Add Product</a>
    <a href="manage_products.php">📱 Manage Products</a>
    <a href="manage_orders.php">📦 Manage Orders</a>
    <a href="manage_users.php">👥 Manage Users</a>
    <a href="../index.php">🏠 View Website</a>
    <a href="../logout.php">🚪 Logout</a>
</div>

<!-- MAIN -->
<div class="main">
    <h1>➕ Add New Product</h1>

    <?php if ($success !== ''): ?>
        <div class="success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" action="<?php echo htmlspecialchars($site_base_url . 'admin/add_product.php', ENT_QUOTES, 'UTF-8'); ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
            <div class="form-grid">

                <div class="form-group">
                    <label>Brand</label>
                    <select name="brand_id" required>
                        <option value="">Select Brand</option>
                        <?php while ($brand = mysqli_fetch_assoc($brands)): ?>
                            <option value="<?php echo $brand['brand_id']; ?>">
                                <?php echo htmlspecialchars($brand['brand_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" required>
                        <option value="">Select Category</option>
                        <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                            <option value="<?php echo $cat['category_id']; ?>">
                                <?php echo htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group full">
                    <label>Mobile Name</label>
                    <input type="text" name="name" 
                           placeholder="e.g. Samsung Galaxy S24" required>
                </div>

                <div class="form-group">
                    <label>Price (₹)</label>
                    <input type="number" name="price" placeholder="e.g. 79999" required>
                </div>

                <div class="form-group">
                    <label>Stock</label>
                    <input type="number" name="stock" placeholder="e.g. 50" required>
                </div>

                <div class="form-group">
                    <label>RAM</label>
                    <input type="text" name="ram" placeholder="e.g. 8GB" required>
                </div>

                <div class="form-group">
                    <label>Storage</label>
                    <input type="text" name="storage" placeholder="e.g. 128GB" required>
                </div>

                <div class="form-group">
                    <label>Camera</label>
                    <input type="text" name="camera" placeholder="e.g. 50MP" required>
                </div>

                <div class="form-group">
                    <label>Battery</label>
                    <input type="text" name="battery" placeholder="e.g. 5000mAh" required>
                </div>

                <div class="form-group full">
                    <label>Product Image</label>
                    <input type="file" name="image" accept="image/*">
                </div>

                <div class="form-group full">
                    <label>Description</label>
                    <textarea name="description" 
                              placeholder="Enter product description"></textarea>
                </div>

            </div>
            <button type="submit" class="btn-submit">
                ➕ Add Product
            </button>
        </form>
    </div>
</div>

</body>
</html>