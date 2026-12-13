<?php
$site_project_root = realpath(dirname(__DIR__));
$site_document_root = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$site_base_url = '/mobile_shop/';

if ($site_project_root !== false && $site_document_root !== false) {
    $normalized_project_root = rtrim(str_replace('\\', '/', $site_project_root), '/');
    $normalized_document_root = rtrim(str_replace('\\', '/', $site_document_root), '/');

    if (strcasecmp($normalized_project_root, $normalized_document_root) === 0) {
        $site_base_url = '/';
    } elseif (stripos($normalized_project_root, $normalized_document_root . '/') === 0) {
        $relative_project_path = substr($normalized_project_root, strlen($normalized_document_root) + 1);
        $site_base_url = '/' . trim($relative_project_path, '/') . '/';
    }
}
