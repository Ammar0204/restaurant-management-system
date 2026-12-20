<?php
/**
 * Admin — Delete Food Item Handler (/admin/menu/delete.php)
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';

$admin = require_admin_login(['super_admin', 'manager']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/menu/index.php');
}

require_valid_csrf('admin/menu/index.php');

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid food item ID.');
    redirect('admin/menu/index.php');
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT id, name, image FROM menu_items WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$item = $stmt->fetch();

if (!$item) {
    set_flash('error', 'Food item not found.');
    redirect('admin/menu/index.php');
}

$del = $pdo->prepare('DELETE FROM menu_items WHERE id = :id');
$del->execute([':id' => $id]);
delete_uploaded_food_image($item['image']);

set_flash('success', 'Food item "' . $item['name'] . '" was deleted.');
redirect('admin/menu/index.php');

