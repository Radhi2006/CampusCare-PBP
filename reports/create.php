<?php
/**
 * Form pelaporan kerusakan fasilitas + upload foto.
 */
require __DIR__ . '/../includes/init.php';
require_role('pelapor', 'admin');

$errors = [];
$report = ['floor' => 1, 'priority' => 'sedang'];

// Pra-isi dari link fasilitas (?facility=ID)
if (!is_post() && !empty($_GET['facility'])) {
    $stmt = db()->prepare('SELECT id AS facility_id, category_id, building_id, floor, room FROM facilities WHERE id = ?');
    $stmt->execute([(int) $_GET['facility']]);
    $report = array_merge($report, $stmt->fetch() ?: []);
}

if (is_post()) {
    verify_csrf();
    require __DIR__ . '/_validate.php';

    // Upload foto wajib saat membuat laporan
    $photo = null;
    if (!$errors) {
        $uploadError = null;
        $photo = upload_image($_FILES['photo'] ?? [], $uploadError);
        if (!$photo) $errors['photo'] = $uploadError;
    } elseif (($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $errors['photo'] = __('upload_required');
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO reports (user_id, category_id, building_id, facility_id, floor, room, title, description, photo, priority)
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([user_id(), $data['category_id'], $data['building_id'], $data['facility_id'], $data['floor'],
                            $data['room'], $data['title'], $data['description'], $photo, $data['priority']]);
            $id = (int) $pdo->lastInsertId();

            // Kode laporan unik: RPT-YYYYMMDD-0001
            $code = 'RPT-' . date('Ymd') . '-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE reports SET code = ? WHERE id = ?')->execute([$code, $id]);

            // Catat ke timeline
            $pdo->prepare('INSERT INTO report_logs (report_id, status, note, changed_by) VALUES (?, "menunggu", ?, ?)')
                ->execute([$id, 'Laporan dibuat oleh pelapor.', user_id()]);

            // Beri tahu semua petugas & admin bahwa ada laporan baru
            $staff = $pdo->query("SELECT id FROM users WHERE role IN ('petugas','admin')")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($staff as $sid) {
                if ((int) $sid === user_id()) continue;
                notify((int) $sid, $id, 'new_report',
                    "Laporan baru {$code}: {$data['title']}",
                    "New report {$code}: {$data['title']}");
            }
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            delete_image($photo);
            throw $ex;
        }

        flash('success', __('report_created', ['code' => $code]));
        redirect('reports/view.php?id=' . $id);
    }
    // Jika ada error lain, foto yang terlanjur diupload dihapus agar tidak jadi sampah
    if (!empty($photo)) delete_image($photo);
}

$pageTitle = __('create_report');
$isEdit = false;
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-6">
    <h2 class="text-2xl font-bold text-slate-900"><?= e(__('create_report_title')) ?></h2>
    <p class="text-sm text-slate-500 mt-1"><?= e(__('create_report_subtitle')) ?></p>
</div>

<?php if ($errors): ?>
    <div class="mb-6 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        <?= icon('warning', 'w-5 h-5 shrink-0') ?><span><?= e(__('form_has_errors')) ?></span>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/_form.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
