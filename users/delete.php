<?php
require __DIR__ . '/../includes/init.php';
require_role('admin');
if (!is_post()) redirect('users/index.php');
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
if ($id === user_id()) {
    flash('error', __('cannot_delete_self'));
    redirect('users/index.php');
}

// Hapus foto-foto laporan milik user ini dari server sebelum datanya terhapus (CASCADE)
$photos = db()->prepare('SELECT photo FROM reports WHERE user_id = ?');
$photos->execute([$id]);
foreach ($photos->fetchAll(PDO::FETCH_COLUMN) as $p) delete_image($p);

db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
flash('success', __('data_deleted'));
redirect('users/index.php');
