<?php
/**
 * Daftar notifikasi milik user + tandai sudah dibaca.
 */
require __DIR__ . '/includes/init.php';
require_login();

$uid = user_id();

if (is_post()) {
    verify_csrf();
    if (($_POST['action'] ?? '') === 'read_all') {
        db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$uid]);
        flash('success', __('all_marked_read'));
    }
    redirect('notifications.php');
}

// Klik notifikasi: tandai dibaca lalu buka laporannya
if (isset($_GET['open'])) {
    $stmt = db()->prepare('SELECT report_id FROM notifications WHERE id = ? AND user_id = ?');
    $stmt->execute([(int) $_GET['open'], $uid]);
    $reportId = $stmt->fetchColumn();
    db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([(int) $_GET['open'], $uid]);
    redirect($reportId ? 'reports/view.php?id=' . $reportId : 'notifications.php');
}

$filter = ($_GET['filter'] ?? '') === 'unread' ? 'unread' : 'all';
$where  = 'WHERE user_id = ?' . ($filter === 'unread' ? ' AND is_read = 0' : '');

$count = db()->prepare("SELECT COUNT(*) FROM notifications $where");
$count->execute([$uid]);
$pager = paginate((int) $count->fetchColumn(), 15);

$stmt = db()->prepare("SELECT * FROM notifications $where ORDER BY created_at DESC, id DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}");
$stmt->execute([$uid]);
$notifications = $stmt->fetchAll();

$typeStyle = [
    'status'     => ['arrow-path', 'bg-sky-50 text-sky-600'],
    'comment'    => ['chat', 'bg-violet-50 text-violet-600'],
    'new_report' => ['document', 'bg-amber-50 text-amber-600'],
    'rating'     => ['star', 'bg-emerald-50 text-emerald-600'],
];

$pageTitle = __('notifications');
require __DIR__ . '/includes/header.php';
$unreadNow = unread_notifications_count($uid);
?>
<div class="max-w-3xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
        <div>
            <h2 class="text-2xl font-bold text-slate-900"><?= e(__('notifications')) ?></h2>
            <p class="text-sm text-slate-500 mt-1"><?= e(__('unread_count', ['n' => $unreadNow])) ?></p>
        </div>
        <?php if ($unreadNow): ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="read_all">
                <button class="btn btn-light"><?= icon('check', 'w-4 h-4') ?><?= e(__('mark_all_read')) ?></button>
            </form>
        <?php endif; ?>
    </div>

    <div class="flex gap-2 mb-4">
        <?php foreach (['all' => __('all'), 'unread' => __('unread')] as $k => $label): ?>
            <a href="?filter=<?= $k ?>" class="rounded-full px-4 py-1.5 text-sm font-semibold <?= $filter === $k ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>

    <div class="card divide-y divide-slate-100 overflow-hidden">
        <?php if (!$notifications): ?>
            <div class="px-6 py-16 text-center">
                <div class="mx-auto w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center"><?= icon('bell', 'w-7 h-7') ?></div>
                <p class="mt-4 font-semibold text-slate-700"><?= e(__('no_notifications')) ?></p>
            </div>
        <?php endif; ?>
        <?php foreach ($notifications as $n): [$ic, $cls] = $typeStyle[$n['type']] ?? $typeStyle['status']; ?>
            <a href="?open=<?= $n['id'] ?>" class="flex items-start gap-4 px-5 py-4 transition hover:bg-slate-50 <?= $n['is_read'] ? '' : 'bg-brand-50/40' ?>">
                <span class="w-10 h-10 shrink-0 rounded-xl flex items-center justify-center <?= $cls ?>"><?= icon($ic, 'w-5 h-5') ?></span>
                <div class="flex-1 min-w-0">
                    <p class="text-sm <?= $n['is_read'] ? 'text-slate-600' : 'font-semibold text-slate-900' ?>"><?= e(current_lang() === 'en' ? $n['message_en'] : $n['message_id']) ?></p>
                    <p class="mt-0.5 text-xs text-slate-400"><?= e(time_ago($n['created_at'])) ?></p>
                </div>
                <?php if (!$n['is_read']): ?><span class="mt-2 w-2.5 h-2.5 rounded-full bg-brand-500 shrink-0"></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
    <div class="mt-6"><?= render_pagination($pager) ?></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
