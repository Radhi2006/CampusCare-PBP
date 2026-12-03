<?php
/**
 * Pengelolaan pengguna & hak akses (admin).
 */
require __DIR__ . '/../includes/init.php';
require_role('admin');

$q    = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';

$where = []; $params = [];
if ($q !== '') { $where[] = '(name LIKE ? OR email LIKE ? OR identity_number LIKE ?)'; array_push($params, "%$q%", "%$q%", "%$q%"); }
if (in_array($role, ['admin', 'petugas', 'pelapor'], true)) { $where[] = 'role = ?'; $params[] = $role; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$count = db()->prepare("SELECT COUNT(*) FROM users $whereSql");
$count->execute($params);
$pager = paginate((int) $count->fetchColumn());

$stmt = db()->prepare("SELECT u.*, (SELECT COUNT(*) FROM reports r WHERE r.user_id = u.id) report_count,
                              (SELECT COUNT(*) FROM reports r WHERE r.assigned_to = u.id) handled_count
                       FROM users u $whereSql ORDER BY FIELD(role,'admin','petugas','pelapor'), name
                       LIMIT {$pager['per_page']} OFFSET {$pager['offset']}");
$stmt->execute($params);
$users = $stmt->fetchAll();

$roleCounts = array_fill_keys(['admin', 'petugas', 'pelapor'], 0);
foreach (db()->query('SELECT role, COUNT(*) n FROM users GROUP BY role') as $r) $roleCounts[$r['role']] = (int) $r['n'];

$roleStyle = ['admin' => 'bg-violet-50 text-violet-700', 'petugas' => 'bg-sky-50 text-sky-700', 'pelapor' => 'bg-slate-100 text-slate-700'];

$pageTitle = __('users');
require __DIR__ . '/../includes/header.php';
?>
<div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-slate-900"><?= e(__('users')) ?></h2>
        <p class="text-sm text-slate-500 mt-1"><?= e(__('users_subtitle')) ?></p>
    </div>
    <a href="<?= e(url('users/form.php')) ?>" class="btn btn-primary"><?= icon('plus', 'w-4 h-4') ?><?= e(__('add_user')) ?></a>
</div>

<div class="flex flex-wrap gap-2 mb-4">
    <a href="?" class="rounded-full px-4 py-1.5 text-sm font-semibold <?= $role === '' ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' ?>"><?= e(__('all')) ?> (<?= array_sum($roleCounts) ?>)</a>
    <?php foreach ($roleCounts as $r => $n): ?>
        <a href="?role=<?= $r ?>" class="rounded-full px-4 py-1.5 text-sm font-semibold <?= $role === $r ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' ?>"><?= e(role_label($r)) ?> (<?= $n ?>)</a>
    <?php endforeach; ?>
</div>

<form method="get" class="mb-6 relative max-w-md">
    <?php if ($role): ?><input type="hidden" name="role" value="<?= e($role) ?>"><?php endif; ?>
    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= icon('search', 'w-5 h-5') ?></span>
    <input type="search" name="q" value="<?= e($q) ?>" class="form-input pl-10" placeholder="<?= e(__('search_user')) ?>">
</form>

<div class="card overflow-x-auto">
    <table class="min-w-full divide-y divide-slate-100">
        <thead class="bg-slate-50/80">
            <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <th class="px-5 py-3.5"><?= e(__('user')) ?></th>
                <th class="px-5 py-3.5"><?= e(__('role')) ?></th>
                <th class="px-5 py-3.5"><?= e(__('user_type')) ?></th>
                <th class="px-5 py-3.5 text-center"><?= e(__('activity')) ?></th>
                <th class="px-5 py-3.5 text-right"><?= e(__('action')) ?></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php if (!$users): ?><tr><td colspan="5" class="px-5 py-12 text-center text-sm text-slate-400"><?= e(__('no_data')) ?></td></tr><?php endif; ?>
            <?php foreach ($users as $u): ?>
                <tr class="hover:bg-slate-50/60">
                    <td class="px-5 py-4">
                        <div class="flex items-center gap-3">
                            <?= avatar($u['name']) ?>
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-900"><?= e($u['name']) ?><?= (int) $u['id'] === user_id() ? ' <span class="text-xs font-normal text-slate-400">(' . e(__('you')) . ')</span>' : '' ?></p>
                                <p class="text-xs text-slate-500"><?= e($u['email']) ?> · <?= e($u['identity_number'] ?: '-') ?></p>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= $roleStyle[$u['role']] ?>"><?= e(role_label($u['role'])) ?></span></td>
                    <td class="px-5 py-4 text-sm text-slate-600"><?= e(__('type_' . $u['user_type'])) ?></td>
                    <td class="px-5 py-4 text-center text-xs text-slate-500">
                        <?= $u['role'] === 'petugas' ? e(__('n_handled', ['n' => $u['handled_count']])) : e(__('n_reports', ['n' => $u['report_count']])) ?>
                    </td>
                    <td class="px-5 py-4">
                        <div class="flex justify-end items-center gap-1">
                            <a href="<?= e(url('users/form.php?id=' . $u['id'])) ?>" class="p-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800" title="<?= e(__('edit')) ?>"><?= icon('pencil', 'w-4 h-4') ?></a>
                            <?php if ((int) $u['id'] !== user_id()): ?>
                                <form method="post" action="<?= e(url('users/delete.php')) ?>" data-confirm="<?= e(__('confirm_delete_user', ['name' => $u['name']])) ?>">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>">
                                    <button class="p-2 rounded-lg text-rose-500 hover:bg-rose-50" title="<?= e(__('delete')) ?>"><?= icon('trash', 'w-4 h-4') ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<div class="mt-6"><?= render_pagination($pager) ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
