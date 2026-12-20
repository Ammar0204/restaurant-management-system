<?php
/**
 * Admin — Delete Category Handler (/admin/categories/delete.php)
 * Strictly prevents deleting any category that still has food items assigned.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';

$admin = require_admin_login(['super_admin', 'manager']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/categories/index.php');
}

require_valid_csrf('admin/categories/index.php');

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid category ID.');
    redirect('admin/categories/index.php');
}

$pdo = get_db();

// Server-side guard: check if any menu_items reference this category
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM menu_items WHERE category_id = :id');
$countStmt->execute([':id' => $id]);
$inUseCount = (int) $countStmt->fetchColumn();

if ($inUseCount > 0) {
    set_flash('error', "Cannot delete this category because {$inUseCount} food item(s) still belong to it. Reassign or delete those dishes first.");
    redirect('admin/categories/index.php');
}

$del = $pdo->prepare('DELETE FROM categories WHERE id = :id');
$del->execute([':id' => $id]);

set_flash('success', 'Category deleted successfully.');
redirect('admin/categories/index.php');

