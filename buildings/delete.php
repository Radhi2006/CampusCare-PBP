<?php
require __DIR__ . '/../includes/init.php';
require_role('admin');
if (!is_post()) redirect('buildings/index.php');
verify_csrf();

try {
    db()->prepare('DELETE FROM buildings WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
    flash('success', __('data_deleted'));
} catch (PDOException $e) {
    // Gagal karena masih dipakai oleh fasilitas / laporan (foreign key RESTRICT)
    flash('error', __('delete_in_use'));
}
redirect('buildings/index.php');
