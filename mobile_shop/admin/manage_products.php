<?php
include __DIR__ . '/../db_connect.php';
session_start();
include_once __DIR__ . '/../includes/site_config.php';
include_once __DIR__ . '/../includes/admin_auth.php';
include_once __DIR__ . '/../includes/product_images.php';

mobilehub_require_admin($site_base_url . 'login.php');

$csrf_token = isset($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
$error = '';
$success = '';
$edit_id = isset($_GET['edit']) ? filter_var($_GET['edit'], FILTER_VALIDATE_INT) : false;
$edit_product = null;

if (isset($_GET['deleted'])) {
    $success = 'Product deleted successfully.';
} elseif (isset($_GET['updated'])) {
    $success = 'Product updated successfully.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_token = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    $action = isset($_POST['action']) ? (string) $_POST['action'] : '';

    if (!hash_equals($csrf_token, $submitted_token)) {
        $error = 'Your form session expired. Please reload and try again.';
    } elseif ($action === 'delete') {
        $mobile_id = isset($_POST['mobile_id']) ? filter_var($_POST['mobile_id'], FILTER_VALIDATE_INT) : false;
        if (!$mobile_id || $mobile_id < 1) {
            $error = 'Invalid product selected.';
        } else {
            $references_statement = mysqli_prepare($conn, 'SELECT COUNT(*) FROM order_items WHERE mobile_id = ?');
            if ($references_statement === false) {
                throw new RuntimeException('Unable to prepare product order check: ' . mysqli_error($conn));
            }
            if (!mysqli_stmt_bind_param($references_statement, 'i', $mobile_id)
                || !mysqli_stmt_execute($references_statement)
                || !mysqli_stmt_bind_result($references_statement, $order_item_count)
                || mysqli_stmt_fetch($references_statement) !== true) {
                throw new RuntimeException('Unable to check product order history: ' . mysqli_stmt_error($references_statement));
            }
            mysqli_stmt_close($references_statement);

            if ((int) $order_item_count > 0) {
                $error = 'This product has order history and cannot be deleted.';
            } else {
                mysqli_begin_transaction($conn);
                try {
                    foreach (array('DELETE FROM cart WHERE mobile_id = ?', 'DELETE FROM reviews WHERE mobile_id = ?') as $delete_sql) {
                        $related_statement = mysqli_prepare($conn, $delete_sql);
                        if ($related_statement === false) {
                            throw new RuntimeException('Unable to prepare related product cleanup: ' . mysqli_error($conn));
                        }
                        if (!mysqli_stmt_bind_param($related_statement, 'i', $mobile_id)
                            || !mysqli_stmt_execute($related_statement)) {
                            throw new RuntimeException('Unable to remove related product data: ' . mysqli_stmt_error($related_statement));
                        }
                        mysqli_stmt_close($related_statement);
                    }

                    $delete_statement = mysqli_prepare($conn, 'DELETE FROM mobiles WHERE mobile_id = ?');
                    if ($delete_statement === false) {
                        throw new RuntimeException('Unable to prepare product deletion: ' . mysqli_error($conn));
                    }
                    if (!mysqli_stmt_bind_param($delete_statement, 'i', $mobile_id)
                        || !mysqli_stmt_execute($delete_statement)) {
                        throw new RuntimeException('Unable to delete the product: ' . mysqli_stmt_error($delete_statement));
                    }
                    $deleted_rows = mysqli_stmt_affected_rows($delete_statement);
                    mysqli_stmt_close($delete_statement);
                    if ($deleted_rows !== 1) {
                        throw new RuntimeException('The selected product no longer exists.');
                    }
                    if (!mysqli_commit($conn)) {
                        throw new RuntimeException('Unable to complete product deletion: ' . mysqli_error($conn));
                    }
                } catch (Throwable $exception) {
                    mysqli_rollback($conn);
                    throw $exception;
                }

                header('Location: ' . $site_base_url . 'admin/manage_products.php?deleted=1');
                exit();
            }
        }
    } elseif ($action === 'update') {
        $mobile_id = isset($_POST['mobile_id']) ? filter_var($_POST['mobile_id'], FILTER_VALIDATE_INT) : false;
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

        if (!$mobile_id || $mobile_id < 1 || !$brand_id || !$category_id || $name === ''
            || strlen($name) > 100 || $price < 0 || $stock === false || $stock < 0) {
            $error = 'Enter a valid brand, category, product name, price, and stock quantity.';
        } else {
            $current_image_statement = mysqli_prepare($conn, 'SELECT image_url FROM mobiles WHERE mobile_id = ?');
            if ($current_image_statement === false) {
                throw new RuntimeException('Unable to prepare product image lookup: ' . mysqli_error($conn));
            }
            if (!mysqli_stmt_bind_param($current_image_statement, 'i', $mobile_id)
                || !mysqli_stmt_execute($current_image_statement)
                || !mysqli_stmt_bind_result($current_image_statement, $image_url)
                || mysqli_stmt_fetch($current_image_statement) !== true) {
                throw new RuntimeException('Unable to load the product being edited: ' . mysqli_stmt_error($current_image_statement));
            }
            mysqli_stmt_close($current_image_statement);

            try {
                $uploaded_image_url = mobilehub_store_product_image(isset($_FILES['image']) ? $_FILES['image'] : array());
                if ($uploaded_image_url !== null) {
                    $image_url = $uploaded_image_url;
                }
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }

            if ($error === '') {
                $update_statement = mysqli_prepare(
                    $conn,
                    'UPDATE mobiles
                     SET brand_id = ?, category_id = ?, name = ?, price = ?, stock = ?, ram = ?, storage = ?,
                         camera = ?, battery = ?, description = ?, image_url = ?
                     WHERE mobile_id = ?'
                );
                if ($update_statement === false) {
                    throw new RuntimeException('Unable to prepare product update: ' . mysqli_error($conn));
                }
                $update_types = 'iisdi' . str_repeat('s', 6) . 'i';
                if (!mysqli_stmt_bind_param(
                    $update_statement,
                    $update_types,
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
                    $image_url,
                    $mobile_id
                ) || !mysqli_stmt_execute($update_statement)) {
                    throw new RuntimeException('Unable to update the product: ' . mysqli_stmt_error($update_statement));
                }
                mysqli_stmt_close($update_statement);
                header('Location: ' . $site_base_url . 'admin/manage_products.php?updated=1&edit=' . $mobile_id);
                exit();
            }
            $edit_id = $mobile_id;
        }
    }
}

$brands_statement = mysqli_prepare($conn, 'SELECT brand_id, brand_name FROM brands ORDER BY brand_name');
if ($brands_statement === false || !mysqli_stmt_execute($brands_statement)) {
    throw new RuntimeException('Unable to load product brands: ' . mysqli_error($conn));
}
$brands_result = mysqli_stmt_get_result($brands_statement);
if ($brands_result === false) {
    throw new RuntimeException('Unable to read product brands: ' . mysqli_stmt_error($brands_statement));
}
$brands = mysqli_fetch_all($brands_result, MYSQLI_ASSOC);
mysqli_stmt_close($brands_statement);

$categories_statement = mysqli_prepare($conn, 'SELECT category_id, category_name FROM categories ORDER BY category_name');
if ($categories_statement === false || !mysqli_stmt_execute($categories_statement)) {
    throw new RuntimeException('Unable to load product categories: ' . mysqli_error($conn));
}
$categories_result = mysqli_stmt_get_result($categories_statement);
if ($categories_result === false) {
    throw new RuntimeException('Unable to read product categories: ' . mysqli_stmt_error($categories_statement));
}
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);
mysqli_stmt_close($categories_statement);

if ($edit_id && $edit_id > 0) {
    $edit_statement = mysqli_prepare(
        $conn,
        'SELECT mobile_id, brand_id, category_id, name, price, stock, ram, storage, camera, battery, description, image_url
         FROM mobiles WHERE mobile_id = ?'
    );
    if ($edit_statement === false) {
        throw new RuntimeException('Unable to prepare product editor: ' . mysqli_error($conn));
    }
    if (!mysqli_stmt_bind_param($edit_statement, 'i', $edit_id) || !mysqli_stmt_execute($edit_statement)) {
        throw new RuntimeException('Unable to load the product editor: ' . mysqli_stmt_error($edit_statement));
    }
    $edit_result = mysqli_stmt_get_result($edit_statement);
    if ($edit_result === false) {
        throw new RuntimeException('Unable to read the product editor: ' . mysqli_stmt_error($edit_statement));
    }
    $edit_product = mysqli_fetch_assoc($edit_result);
    mysqli_stmt_close($edit_statement);
    if ($edit_product === null) {
        $error = 'That product could not be found.';
        $edit_id = false;
    }
}

$products_statement = mysqli_prepare(
    $conn,
    'SELECT m.mobile_id, m.name, m.price, m.stock, m.ram, m.storage, m.image_url,
            b.brand_name, c.category_name,
            (SELECT COUNT(*) FROM order_items oi WHERE oi.mobile_id = m.mobile_id) AS order_count
     FROM mobiles m
     LEFT JOIN brands b ON b.brand_id = m.brand_id
     LEFT JOIN categories c ON c.category_id = m.category_id
     ORDER BY m.mobile_id DESC'
);
if ($products_statement === false || !mysqli_stmt_execute($products_statement)) {
    throw new RuntimeException('Unable to load products: ' . mysqli_error($conn));
}
$products_result = mysqli_stmt_get_result($products_statement);
if ($products_result === false) {
    throw new RuntimeException('Unable to read products: ' . mysqli_stmt_error($products_statement));
}
$products = mysqli_fetch_all($products_result, MYSQLI_ASSOC);
mysqli_stmt_close($products_statement);

$form_values = $edit_product ? $edit_product : array(
    'brand_id' => '',
    'category_id' => '',
    'name' => '',
    'price' => '',
    'stock' => '',
    'ram' => '',
    'storage' => '',
    'camera' => '',
    'battery' => '',
    'description' => '',
    'image_url' => ''
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?php echo htmlspecialchars($site_base_url . 'admin/', ENT_QUOTES, 'UTF-8'); ?>">
    <title>Manage Products - Admin</title>
    <link rel="stylesheet" href="<?php echo htmlspecialchars($site_base_url, ENT_QUOTES, 'UTF-8'); ?>styles.css">
</head>
<body class="admin-page admin-products-page">
<?php include_once __DIR__ . '/../includes/ambient_decor.php'; ?>
<div class="sidebar">
    <h2>Admin Panel</h2>
    <a href="dashboard.php">Dashboard</a>
    <a href="add_product.php">Add Product</a>
    <a href="manage_products.php" class="active">Manage Products</a>
    <a href="manage_orders.php">Manage Orders</a>
    <a href="manage_users.php">Manage Users</a>
    <a href="../index.php">View Website</a>
    <a href="../logout.php">Sign out</a>
</div>

<main class="main">
    <h1>Manage Products</h1>

    <?php if ($success !== ''): ?>
        <div class="product-admin-message success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="product-admin-message error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <?php if ($edit_product): ?>
    <section class="section product-edit-form">
        <h2>Edit Product</h2>
        <form method="post" action="manage_products.php?edit=<?php echo (int) $edit_product['mobile_id']; ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="mobile_id" value="<?php echo (int) $edit_product['mobile_id']; ?>">
            <div class="product-form-grid">
                <label>Brand
                    <select name="brand_id" required>
                        <option value="">Select brand</option>
                        <?php foreach ($brands as $brand): ?>
                            <option value="<?php echo (int) $brand['brand_id']; ?>" <?php echo (int) $form_values['brand_id'] === (int) $brand['brand_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($brand['brand_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Category
                    <select name="category_id" required>
                        <option value="">Select category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo (int) $category['category_id']; ?>" <?php echo (int) $form_values['category_id'] === (int) $category['category_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['category_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="product-form-wide">Product name
                    <input type="text" name="name" maxlength="100" required value="<?php echo htmlspecialchars((string) $form_values['name'], ENT_QUOTES, 'UTF-8'); ?>">
                </label>
                <label>Price (₹)
                    <input type="number" name="price" min="0" step="0.01" required value="<?php echo htmlspecialchars((string) $form_values['price'], ENT_QUOTES, 'UTF-8'); ?>">
                </label>
                <label>Stock
                    <input type="number" name="stock" min="0" step="1" required value="<?php echo htmlspecialchars((string) $form_values['stock'], ENT_QUOTES, 'UTF-8'); ?>">
                </label>
                <label>RAM
                    <input type="text" name="ram" maxlength="20" value="<?php echo htmlspecialchars((string) $form_values['ram'], ENT_QUOTES, 'UTF-8'); ?>">
                </label>
                <label>Storage
                    <input type="text" name="storage" maxlength="20" value="<?php echo htmlspecialchars((string) $form_values['storage'], ENT_QUOTES, 'UTF-8'); ?>">
                </label>
                <label>Camera
                    <input type="text" name="camera" maxlength="50" value="<?php echo htmlspecialchars((string) $form_values['camera'], ENT_QUOTES, 'UTF-8'); ?>">
                </label>
                <label>Battery
                    <input type="text" name="battery" maxlength="20" value="<?php echo htmlspecialchars((string) $form_values['battery'], ENT_QUOTES, 'UTF-8'); ?>">
                </label>
                <label class="product-form-wide">Product image (JPG, PNG, or WebP; up to 5 MB)
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
                </label>
                <?php if (!empty($form_values['image_url'])): ?>
                    <div class="product-form-wide product-current-image">
                        Current image:
                        <img src="<?php echo htmlspecialchars($site_base_url . $form_values['image_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="Current product image">
                    </div>
                <?php endif; ?>
                <label class="product-form-wide">Description
                    <textarea name="description" rows="4"><?php echo htmlspecialchars((string) $form_values['description'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                </label>
            </div>
            <button type="submit" class="btn-submit">Save Changes</button>
            <a class="product-cancel-link" href="manage_products.php">Cancel edit</a>
        </form>
    </section>
    <?php endif; ?>

    <section class="section product-list-section">
        <h2>Products (<?php echo count($products); ?>)</h2>
        <div class="product-admin-table-wrap">
            <table class="product-admin-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Brand / Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Orders</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td>
                            <div class="product-admin-name">
                                <?php if (!empty($product['image_url'])): ?>
                                    <img src="<?php echo htmlspecialchars($site_base_url . $product['image_url'], ENT_QUOTES, 'UTF-8'); ?>" alt="">
                                <?php endif; ?>
                                <span><?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars((string) $product['brand_name'] . ' / ' . (string) $product['category_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>₹<?php echo number_format((float) $product['price'], 2); ?></td>
                        <td><?php echo (int) $product['stock']; ?></td>
                        <td><?php echo (int) $product['order_count']; ?></td>
                        <td class="product-admin-actions">
                            <a class="product-edit-link" href="manage_products.php?edit=<?php echo (int) $product['mobile_id']; ?>">Edit</a>
                            <form method="post" action="manage_products.php" onsubmit="return confirm('Delete this product? Products with order history cannot be deleted.');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="mobile_id" value="<?php echo (int) $product['mobile_id']; ?>">
                                <button type="submit" class="product-delete-button">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($products) === 0): ?>
                    <tr><td colspan="6">No products have been added yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
