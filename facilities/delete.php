<?php
require __DIR__ . '/../includes/init.php';
require_role('admin');
if (!is_post()) redirect('facilities/index.php');
verify_csrf();

// Laporan yang merujuk fasilitas ini tetap ada (facility_id menjadi NULL / ON DELETE SET NULL)
db()->prepare('DELETE FROM facilities WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
flash('success', __('data_deleted'));
redirect('facilities/index.php');
