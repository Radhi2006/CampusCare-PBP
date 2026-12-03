<?php
/**
 * Hapus laporan (POST). Foto di server ikut dihapus.
 * Data terkait (timeline, komentar, rating, notifikasi) terhapus otomatis lewat ON DELETE CASCADE.
 */
require __DIR__ . '/../includes/init.php';
require_login();

if (!is_post()) {
    redirect('reports/index.php');
}
verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM reports WHERE id = ?');
$stmt->execute([$id]);
$report = $stmt->fetch();

if (!$report) {
    flash('error', __('report_not_found'));
    redirect('reports/index.php');
}
if (!can_edit_report($report)) {
    flash('error', __('cannot_delete_report'));
    redirect('reports/view.php?id=' . $id);
}

db()->prepare('DELETE FROM reports WHERE id = ?')->execute([$id]);
delete_image($report['photo']);

flash('success', __('report_deleted', ['code' => $report['code']]));
redirect(has_role('admin') ? 'reports/index.php' : 'reports/history.php');
