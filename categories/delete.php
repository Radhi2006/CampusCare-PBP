<?php
require __DIR__ . '/../includes/init.php';
require_role('admin');
if (!is_post()) redirect('categories/index.php');
verify_csrf();

try {
    db()->prepare('DELETE FROM categories WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
    flash('success', __('data_deleted'));
} catch (PDOException $e) {
    flash('error', __('delete_in_use'));
}
redirect('categories/index.php');
