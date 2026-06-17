<?php
include '../db_connect.php';
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// GET BRANDS AND CATEGORIES
$brands     = mysqli_query($conn, "SELECT * FROM brands");
$categories = mysqli_query($conn, "SELECT * FROM categories");

$success = "";
$error   = "";

// ADD PRODUCT
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $brand_id    = $_POST['brand_id'];
    $category_id = $_POST['category_id'];
    $name        = mysqli_real_escape_string($conn, $_POST['name']);
    $price       = $_POST['price'];
    $stock       = $_POST['stock'];
    $ram         = mysqli_real_escape_string($conn, $_POST['ram']);
    $storage     = mysqli_real_escape_string($conn, $_POST['storage']);
    $camera      = mysqli_real_escape_string($conn, $_POST['camera']);
    $battery     = mysqli_real_escape_string($conn, $_POST['battery']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);

    // Handle image upload
    $image_url = "";
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $image_name = time() . "_" . $_FILES['image']['name'];
        $upload_path = "../images/" . $image_name;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
            $image_url = "images/" . $image_name;
        }
    }

    $sql = "INSERT INTO mobiles 
            (brand_id, category_id, name, price, stock, ram, storage, camera, battery, description, image_url)
            VALUES 
            ($brand_id, $category_id, '$name', $price, $stock, '$ram', '$storage', '$camera', '$battery', '$description', '$image_url')";

    if (mysqli_query($conn, $sql)) {
        $success = "✅ Product added successfully!";
    } else {
        $error = "❌ Failed to add product!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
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
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h2>⚙️ Admin Panel</h2>
    <a href="dashboard.php">📊 Dashboard</a>
    <a href="add_product.php" class="active">➕ Add Product</a>
    <a href="manage_orders.php">📦 Manage Orders</a>
    <a href="manage_users.php">👥 Manage Users</a>
    <a href="../index.php">🏠 View Website</a>
    <a href="../logout.php">🚪 Logout</a>
</div>

<!-- MAIN -->
<div class="main">
    <h1>➕ Add New Product</h1>

    <?php if ($success) echo "<div class='success'>$success</div>"; ?>
    <?php if ($error) echo "<div class='error'>$error</div>"; ?>

    <div class="card">
        <form method="POST" enctype="multipart/form-data">
            <div class="form-grid">

                <div class="form-group">
                    <label>Brand</label>
                    <select name="brand_id" required>
                        <option value="">Select Brand</option>
                        <?php while ($brand = mysqli_fetch_assoc($brands)): ?>
                            <option value="<?php echo $brand['brand_id']; ?>">
                                <?php echo $brand['brand_name']; ?>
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
                                <?php echo $cat['category_name']; ?>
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