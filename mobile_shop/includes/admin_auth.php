<?php
function mobilehub_require_admin($login_url)
{
    $role = isset($_SESSION['user_role']) ? strtolower(trim((string) $_SESSION['user_role'])) : '';

    if (!isset($_SESSION['user_id']) || $role !== 'admin') {
        header('Location: ' . $login_url);
        exit();
    }
}
