<?php
/**
 * Detail laporan: foto, informasi, peta lokasi, timeline status,
 * update status (petugas/admin), komentar, dan rating.
 */
require __DIR__ . '/../includes/init.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);

function load_report(int $id): ?array
{
    $stmt = db()->prepare(
        'SELECT r.*, c.name_id AS cat_name_id, c.name_en AS cat_name_en, c.icon AS cat_icon, c.color AS cat_color,
                b.name AS building_name, b.code AS building_code,
                f.name AS facility_name, u.name AS reporter_name, u.email AS reporter_email, u.user_type AS reporter_type,
                a.name AS officer_name
         FROM reports r
         JOIN categories c ON c.id = r.category_id
         JOIN buildings  b ON b.id = r.building_id
         JOIN users      u ON u.id = r.user_id
         LEFT JOIN facilities f ON f.id = r.facility_id
         LEFT JOIN users      a ON a.id = r.assigned_to
         WHERE r.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

$report = load_report($id);
if (!$report) {
    flash('error', __('report_not_found'));
    redirect('reports/index.php');
}

$statusNames = [
    'menunggu' => ['Menunggu', 'Pending'],
    'diproses' => ['Diproses', 'In Progress'],
    'selesai'  => ['Selesai', 'Completed'],
    'ditolak'  => ['Ditolak', 'Rejected'],
];

/* ============================ AKSI (POST) ============================ */
if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $code   = $report['code'];

    // 1) Ubah status laporan (petugas & admin)
    if ($action === 'status' && can_manage_report()) {
        $newStatus = $_POST['status'] ?? '';
        $note      = trim($_POST['note'] ?? '');
        $assigned  = $report['assigned_to'];

        if (has_role('admin') && isset($_POST['assigned_to'])) {
            $assigned = (int) $_POST['assigned_to'] ?: null;
        } elseif (has_role('petugas') && !$assigned) {
            $assigned = user_id(); // petugas yang memproses otomatis menjadi penanggung jawab
        }

        if (!in_array($newStatus, REPORT_STATUSES, true)) {
            flash('error', __('invalid_status'));
        } elseif ($newStatus === 'ditolak' && $note === '') {
            flash('error', __('reject_needs_note'));
        } else {
            $changed = $newStatus !== $report['status'];
            db()->prepare('UPDATE reports SET status = ?, assigned_to = ? WHERE id = ?')->execute([$newStatus, $assigned, $id]);

            if ($changed || $note !== '') {
                db()->prepare('INSERT INTO report_logs (report_id, status, note, changed_by) VALUES (?, ?, ?, ?)')
                    ->execute([$id, $newStatus, $note ?: null, user_id()]);
            }
            // Notifikasi ke pelapor ketika status berubah
            if ($changed && (int) $report['user_id'] !== user_id()) {
                notify((int) $report['user_id'], $id, 'status',
                    "Status laporan {$code} berubah menjadi {$statusNames[$newStatus][0]}.",
                    "Report {$code} status changed to {$statusNames[$newStatus][1]}.");
            }
            // Notifikasi ke petugas yang baru ditugaskan
            if ($assigned && (int) $assigned !== (int) $report['assigned_to'] && (int) $assigned !== user_id()) {
                notify((int) $assigned, $id, 'status',
                    "Anda ditugaskan menangani laporan {$code}.",
                    "You have been assigned to report {$code}.");
            }
            flash('success', __('status_updated'));
        }
        redirect('reports/view.php?id=' . $id);
    }

    // 2) Tambah komentar
    if ($action === 'comment' && can_comment_report($report)) {
        $message = trim($_POST['message'] ?? '');
        if ($message === '' || mb_strlen($message) > 1000) {
            flash('error', __('comment_invalid'));
        } else {
            db()->prepare('INSERT INTO comments (report_id, user_id, message) VALUES (?, ?, ?)')->execute([$id, user_id(), $message]);

            // Kirim notifikasi ke pihak lawan bicara
            $me = current_user()['name'];
            $targets = [];
            if (!is_report_owner($report)) {
                $targets[] = (int) $report['user_id'];
            } else {
                if ($report['assigned_to']) {
                    $targets[] = (int) $report['assigned_to'];
                } else {
                    $targets = array_map('intval', db()->query("SELECT id FROM users WHERE role IN ('petugas','admin')")->fetchAll(PDO::FETCH_COLUMN));
                }
            }
            foreach (array_unique($targets) as $t) {
                if ($t === user_id()) continue;
                notify($t, $id, 'comment', "{$me} mengomentari laporan {$code}.", "{$me} commented on report {$code}.");
            }
            flash('success', __('comment_sent'));
        }
        redirect('reports/view.php?id=' . $id . '#comments');
    }

    // 3) Rating hasil penanganan (pelapor pemilik laporan, status selesai)
    if ($action === 'rate' && is_report_owner($report) && $report['status'] === 'selesai') {
        $score    = (int) ($_POST['score'] ?? 0);
        $feedback = trim($_POST['feedback'] ?? '');
        $exists = db()->prepare('SELECT COUNT(*) FROM ratings WHERE report_id = ?');
        $exists->execute([$id]);

        if ($score < 1 || $score > 5) {
            flash('error', __('rating_invalid'));
        } elseif ($exists->fetchColumn()) {
            flash('warning', __('rating_exists'));
        } else {
            db()->prepare('INSERT INTO ratings (report_id, user_id, score, feedback) VALUES (?, ?, ?, ?)')
                ->execute([$id, user_id(), $score, $feedback ?: null]);
            if ($report['assigned_to']) {
                notify((int) $report['assigned_to'], $id, 'rating',
                    "Laporan {$code} mendapat rating {$score}/5.", "Report {$code} received a {$score}/5 rating.");
            }
            flash('success', __('rating_thanks'));
        }
        redirect('reports/view.php?id=' . $id . '#rating');
    }

    flash('error', __('forbidden_text'));
    redirect('reports/view.php?id=' . $id);
}

/* ============================ DATA TAMPILAN ============================ */
// Tandai notifikasi terkait laporan ini sebagai sudah dibaca
db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND report_id = ?')->execute([user_id(), $id]);

$logs = db()->prepare('SELECT l.*, u.name AS user_name, u.role AS user_role FROM report_logs l LEFT JOIN users u ON u.id = l.changed_by WHERE l.report_id = ? ORDER BY l.created_at, l.id');
$logs->execute([$id]);
$logs = $logs->fetchAll();

$comments = db()->prepare('SELECT c.*, u.name AS user_name, u.role AS user_role FROM comments c JOIN users u ON u.id = c.user_id WHERE c.report_id = ? ORDER BY c.created_at, c.id');
$comments->execute([$id]);
$comments = $comments->fetchAll();

$rating = db()->prepare('SELECT * FROM ratings WHERE report_id = ?');
$rating->execute([$id]);
$rating = $rating->fetch();

$officers = has_role('admin') ? db()->query("SELECT id, name FROM users WHERE role = 'petugas' ORDER BY name")->fetchAll() : [];

$pageTitle = $report['code'];
require __DIR__ . '/../includes/header.php';
?>
<a href="<?= e(url(is_report_owner($report) ? 'reports/history.php' : 'reports/index.php')) ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-800 mb-4">
    <?= icon('arrow-left', 'w-4 h-4') ?><?= e(__('back')) ?>
</a>

<!-- Judul -->
<div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4 mb-6">
    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2 mb-2">
            <span class="text-sm font-mono font-semibold text-slate-500"><?= e($report['code']) ?></span>
            <?= status_badge($report['status']) ?>
            <?= priority_badge($report['priority']) ?>
        </div>
        <h2 class="text-2xl font-bold text-slate-900 break-words"><?= e($report['title']) ?></h2>
        <p class="mt-1 text-sm text-slate-500"><?= e(__('reported_by_on', ['name' => $report['reporter_name'], 'date' => format_date($report['created_at'], true)])) ?></p>
    </div>
    <?php if (can_edit_report($report)): ?>
        <div class="flex gap-2 shrink-0">
            <a href="<?= e(url('reports/edit.php?id=' . $id)) ?>" class="btn btn-light"><?= icon('pencil', 'w-4 h-4') ?><?= e(__('edit')) ?></a>
            <form method="post" action="<?= e(url('reports/delete.php')) ?>" data-confirm="<?= e(__('confirm_delete_report')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <button class="btn btn-danger"><?= icon('trash', 'w-4 h-4') ?><?= e(__('delete')) ?></button>
            </form>
        </div>
    <?php endif; ?>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <!-- ================= Kolom kiri ================= -->
    <div class="lg:col-span-2 space-y-6">
        <div class="card overflow-hidden">
            <a href="<?= e(photo_url($report['photo'])) ?>" target="_blank" class="block bg-slate-100">
                <img src="<?= e(photo_url($report['photo'])) ?>" alt="<?= e($report['title']) ?>" class="w-full max-h-[460px] object-contain">
            </a>
            <div class="p-5 sm:p-6">
                <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-400 mb-2"><?= e(__('description')) ?></h3>
                <p class="text-slate-700 leading-relaxed whitespace-pre-line"><?= e($report['description']) ?></p>
            </div>
        </div>

        <!-- Komentar -->
        <div id="comments" class="card">
            <div class="flex items-center gap-2 px-5 sm:px-6 py-4 border-b border-slate-100">
                <?= icon('chat', 'w-5 h-5 text-brand-600') ?>
                <h3 class="font-semibold text-slate-900"><?= e(__('discussion')) ?></h3>
                <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600"><?= count($comments) ?></span>
            </div>
            <div id="comment-thread" class="thin-scroll max-h-[420px] overflow-y-auto px-5 sm:px-6 py-5 space-y-4">
                <?php if (!$comments): ?>
                    <p class="text-center text-sm text-slate-400 py-6"><?= e(__('no_comments')) ?></p>
                <?php endif; ?>
                <?php foreach ($comments as $c): $mine = (int) $c['user_id'] === user_id(); ?>
                    <div class="flex gap-3 <?= $mine ? 'flex-row-reverse' : '' ?>">
                        <?= avatar($c['user_name'], 'w-9 h-9 text-xs') ?>
                        <div class="max-w-[80%] <?= $mine ? 'text-right' : '' ?>">
                            <div class="flex items-center gap-2 mb-1 <?= $mine ? 'justify-end' : '' ?>">
                                <span class="text-xs font-semibold text-slate-700"><?= e($c['user_name']) ?></span>
                                <?php if ($c['user_role'] !== 'pelapor'): ?>
                                    <span class="rounded bg-brand-50 px-1.5 py-0.5 text-[10px] font-semibold text-brand-700"><?= e(role_label($c['user_role'])) ?></span>
                                <?php endif; ?>
                                <span class="text-[11px] text-slate-400"><?= e(time_ago($c['created_at'])) ?></span>
                            </div>
                            <div class="inline-block text-left rounded-2xl px-4 py-2.5 text-sm whitespace-pre-line <?= $mine ? 'bg-brand-600 text-white rounded-tr-md' : 'bg-slate-100 text-slate-700 rounded-tl-md' ?>"><?= e($c['message']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (can_comment_report($report)): ?>
                <form method="post" class="flex items-end gap-3 border-t border-slate-100 px-5 sm:px-6 py-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="comment">
                    <textarea name="message" rows="1" maxlength="1000" required class="form-input resize-none" placeholder="<?= e(__('write_comment')) ?>"
                              oninput="this.style.height='auto';this.style.height=Math.min(this.scrollHeight,140)+'px'"></textarea>
                    <button class="btn btn-primary shrink-0" aria-label="<?= e(__('send')) ?>"><?= icon('send', 'w-4 h-4') ?><span class="hidden sm:inline"><?= e(__('send')) ?></span></button>
                </form>
            <?php else: ?>
                <p class="border-t border-slate-100 px-6 py-4 text-xs text-slate-400"><?= e(__('comment_only_involved')) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- ================= Kolom kanan ================= -->
    <div class="space-y-6">
        <?php if (can_manage_report()): ?>
            <!-- Update status -->
            <form method="post" class="card p-5 sm:p-6 ring-2 ring-brand-100">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="status">
                <h3 class="font-semibold text-slate-900 flex items-center gap-2"><?= icon('wrench', 'w-5 h-5 text-brand-600') ?><?= e(__('handle_report')) ?></h3>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <?php foreach (REPORT_STATUSES as $s): $st = status_style($s); ?>
                        <label class="cursor-pointer">
                            <input type="radio" name="status" value="<?= $s ?>" class="peer sr-only" <?= $report['status'] === $s ? 'checked' : '' ?>>
                            <span class="flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 px-2 py-2 text-xs font-semibold text-slate-600 transition peer-checked:<?= str_replace(' ', ' peer-checked:', $st['bg'] . ' ' . $st['text']) ?> peer-checked:border-current">
                                <?= icon($st['icon'], 'w-4 h-4') ?><?= e(__('status_' . $s)) ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?php if (has_role('admin')): ?>
                    <label for="assigned_to" class="form-label mt-4"><?= e(__('assigned_officer')) ?></label>
                    <select id="assigned_to" name="assigned_to" class="form-input">
                        <option value=""><?= e(__('not_assigned')) ?></option>
                        <?php foreach ($officers as $o): ?>
                            <option value="<?= $o['id'] ?>" <?= (int) $report['assigned_to'] === (int) $o['id'] ? 'selected' : '' ?>><?= e($o['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <label for="note" class="form-label mt-4"><?= e(__('handling_note')) ?></label>
                <textarea id="note" name="note" rows="3" class="form-input" placeholder="<?= e(__('handling_note_placeholder')) ?>"></textarea>
                <p class="form-hint"><?= e(__('reject_note_hint')) ?></p>
                <button class="btn btn-primary w-full mt-4"><?= icon('check', 'w-4 h-4') ?><?= e(__('update_status')) ?></button>
            </form>
        <?php endif; ?>

        <!-- Informasi -->
        <div class="card p-5 sm:p-6">
            <h3 class="font-semibold text-slate-900 mb-4"><?= e(__('report_info')) ?></h3>
            <dl class="space-y-4 text-sm">
                <div class="flex items-start gap-3">
                    <span class="w-9 h-9 shrink-0 rounded-lg flex items-center justify-center" style="background: <?= e($report['cat_color']) ?>1a; color: <?= e($report['cat_color']) ?>"><?= icon($report['cat_icon'], 'w-5 h-5') ?></span>
                    <div><dt class="text-xs text-slate-500"><?= e(__('category')) ?></dt><dd class="font-semibold text-slate-800"><?= e(cat_name($report, 'cat_')) ?></dd></div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="w-9 h-9 shrink-0 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center"><?= icon('map-pin', 'w-5 h-5') ?></span>
                    <div>
                        <dt class="text-xs text-slate-500"><?= e(__('location')) ?></dt>
                        <dd class="font-semibold text-slate-800"><?= e($report['building_name']) ?></dd>
                        <dd class="text-slate-600"><?= e(__('floor')) ?> <?= (int) $report['floor'] ?> · <?= e(__('room')) ?> <?= e($report['room']) ?></dd>
                        <?php if ($report['facility_name']): ?><dd class="text-slate-500 text-xs mt-0.5"><?= e(__('facility')) ?>: <?= e($report['facility_name']) ?></dd><?php endif; ?>
                    </div>
                </div>
                <div class="flex items-start gap-3">
                    <?= avatar($report['reporter_name']) ?>
                    <div><dt class="text-xs text-slate-500"><?= e(__('reporter')) ?></dt><dd class="font-semibold text-slate-800"><?= e($report['reporter_name']) ?></dd><dd class="text-xs text-slate-500"><?= e(__('type_' . $report['reporter_type'])) ?></dd></div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="w-9 h-9 shrink-0 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center"><?= icon('wrench', 'w-5 h-5') ?></span>
                    <div><dt class="text-xs text-slate-500"><?= e(__('assigned_officer')) ?></dt><dd class="font-semibold text-slate-800"><?= e($report['officer_name'] ?: __('not_assigned')) ?></dd></div>
                </div>
                <div class="flex items-start gap-3">
                    <span class="w-9 h-9 shrink-0 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center"><?= icon('calendar', 'w-5 h-5') ?></span>
                    <div><dt class="text-xs text-slate-500"><?= e(__('last_updated')) ?></dt><dd class="font-semibold text-slate-800"><?= e(format_date($report['updated_at'], true)) ?></dd></div>
                </div>
            </dl>
        </div>

        <!-- Timeline status -->
        <div class="card p-5 sm:p-6">
            <h3 class="font-semibold text-slate-900 mb-5"><?= e(__('status_timeline')) ?></h3>
            <ol class="space-y-5">
                <?php foreach ($logs as $log): $st = status_style($log['status']); ?>
                    <li class="timeline-item relative flex gap-4">
                        <span class="relative z-10 w-8 h-8 shrink-0 rounded-full flex items-center justify-center ring-4 ring-white <?= $st['bg'] ?> <?= $st['text'] ?>"><?= icon($st['icon'], 'w-4 h-4') ?></span>
                        <div class="min-w-0 pb-1">
                            <p class="text-sm font-semibold text-slate-800"><?= e(__('status_' . $log['status'])) ?></p>
                            <p class="text-xs text-slate-500"><?= e(format_date($log['created_at'], true)) ?><?= $log['user_name'] ? ' · ' . e($log['user_name']) : '' ?></p>
                            <?php if ($log['note']): ?><p class="mt-1.5 text-sm text-slate-600 bg-slate-50 rounded-lg px-3 py-2"><?= e($log['note']) ?></p><?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>

        <!-- Rating -->
        <?php if ($report['status'] === 'selesai'): ?>
            <div id="rating" class="card p-5 sm:p-6">
                <h3 class="font-semibold text-slate-900 flex items-center gap-2"><?= icon('star', 'w-5 h-5 text-amber-400') ?><?= e(__('rating_title')) ?></h3>
                <?php if ($rating): ?>
                    <div class="mt-3 flex items-center gap-3">
                        <?= stars((int) $rating['score'], 'w-6 h-6') ?>
                        <span class="text-lg font-bold text-slate-800"><?= (int) $rating['score'] ?>/5</span>
                    </div>
                    <?php if ($rating['feedback']): ?><p class="mt-3 text-sm text-slate-600 italic">“<?= e($rating['feedback']) ?>”</p><?php endif; ?>
                    <p class="mt-2 text-xs text-slate-400"><?= e(format_date($rating['created_at'], true)) ?></p>
                <?php elseif (is_report_owner($report)): ?>
                    <p class="mt-1 text-sm text-slate-500"><?= e(__('rating_prompt')) ?></p>
                    <form method="post" class="mt-4 space-y-4">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="rate">
                        <div data-rating class="flex gap-1">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <input type="radio" name="score" id="score<?= $i ?>" value="<?= $i ?>" class="sr-only" required>
                                <label for="score<?= $i ?>" class="cursor-pointer text-slate-300 transition hover:scale-110" title="<?= $i ?>"><?= str_replace(['text-amber-400', 'text-slate-300'], '', star_icon(true, 'w-9 h-9')) ?></label>
                            <?php endfor; ?>
                        </div>
                        <textarea name="feedback" rows="3" class="form-input" placeholder="<?= e(__('rating_feedback_placeholder')) ?>"></textarea>
                        <button class="btn btn-primary w-full"><?= e(__('send_rating')) ?></button>
                    </form>
                <?php else: ?>
                    <p class="mt-2 text-sm text-slate-400"><?= e(__('rating_not_yet')) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
