<?php
function mobilehub_store_product_image($file)
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('The image upload did not complete successfully.');
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Product images must be 5 MB or smaller.');
    }

    $image_info = getimagesize($file['tmp_name']);
    if ($image_info === false) {
        throw new RuntimeException('The uploaded file is not a valid image.');
    }

    $mime_type = $image_info['mime'];
    $allowed_types = array(
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    );
    if (!isset($allowed_types[$mime_type])) {
        throw new RuntimeException('Upload a JPG, PNG, or WebP image.');
    }

    $upload_directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'images';
    if (!is_dir($upload_directory) || !is_writable($upload_directory)) {
        throw new RuntimeException('The product image folder is not writable.');
    }

    $file_name = bin2hex(random_bytes(16)) . '.' . $allowed_types[$mime_type];
    $destination = $upload_directory . DIRECTORY_SEPARATOR . $file_name;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('The uploaded image could not be saved.');
    }

    return 'images/' . $file_name;
}
