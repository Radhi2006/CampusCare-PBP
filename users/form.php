<?php
/**
 * Tambah / edit pengguna dan atur hak akses (role).
 */
require __DIR__ . '/../includes/init.php';
require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$account = ['name' => '', 'email' => '', 'role' => 'pelapor', 'user_type' => 'mahasiswa', 'identity_number' => '', 'phone' => ''];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $account = $stmt->fetch();
    if (!$account) { flash('error', __('data_not_found')); redirect('users/index.php'); }
}

$roles = ['admin', 'petugas', 'pelapor'];
$types = ['mahasiswa', 'dosen', 'tendik'];
$errors = [];

if (is_post()) {
    verify_csrf();
    $data = [
        'name'            => trim($_POST['name'] ?? ''),
        'email'           => trim($_POST['email'] ?? ''),
        'role'            => $_POST['role'] ?? '',
        'user_type'       => $_POST['user_type'] ?? '',
        'identity_number' => trim($_POST['identity_number'] ?? ''),
        'phone'           => trim($_POST['phone'] ?? ''),
    ];
    $password = $_POST['password'] ?? '';

    if (mb_strlen($data['name']) < 3) $errors['name'] = __('name_min');
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = __('email_invalid');
    if (!in_array($data['role'], $roles, true)) $errors['role'] = __('field_required');
    if (!in_array($data['user_type'], $types, true)) $errors['user_type'] = __('field_required');
    if (!$id && strlen($password) < 6) $errors['password'] = __('password_min');
    if ($id && $password !== '' && strlen($password) < 6) $errors['password'] = __('password_min');
    // Admin tidak boleh menurunkan role dirinya sendiri (agar tidak terkunci)
    if ($id === user_id() && $data['role'] !== 'admin') $errors['role'] = __('cannot_change_own_role');

    $dup = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
    $dup->execute([$data['email'], $id]);
    if ($dup->fetch()) $errors['email'] = __('email_taken');

    if (!$errors) {
        $params = [$data['name'], $data['email'], $data['role'], $data['user_type'], $data['identity_number'] ?: null, $data['phone'] ?: null];
        if ($id) {
            db()->prepare('UPDATE users SET name=?, email=?, role=?, user_type=?, identity_number=?, phone=? WHERE id=?')->execute([...$params, $id]);
            if ($password !== '') {
                db()->prepare('UPDATE users SET password=? WHERE id=?')->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            }
        } else {
            db()->prepare('INSERT INTO users (name, email, role, user_type, identity_number, phone, password) VALUES (?,?,?,?,?,?,?)')
                ->execute([...$params, password_hash($password, PASSWORD_DEFAULT)]);
        }
        flash('success', __('data_saved'));
        redirect('users/index.php');
    }
    $account = array_merge($account, $data);
}

$pageTitle = $id ? __('edit_user') : __('add_user');
require __DIR__ . '/../includes/header.php';
$err = fn ($k) => isset($errors[$k]) ? '<p class="form-error">' . e($errors[$k]) . '</p>' : '';
$inv = fn ($k) => isset($errors[$k]) ? 'is-invalid' : '';
$roleDesc = ['admin' => 'role_admin_desc', 'petugas' => 'role_petugas_desc', 'pelapor' => 'role_pelapor_desc'];
?>
<a href="<?= e(url('users/index.php')) ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-800 mb-4"><?= icon('arrow-left', 'w-4 h-4') ?><?= e(__('back')) ?></a>
<h2 class="text-2xl font-bold text-slate-900 mb-6"><?= e($pageTitle) ?></h2>

<form method="post" class="card p-6 max-w-3xl space-y-5" novalidate>
    <?= csrf_field() ?>
    <div class="grid gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label class="form-label" for="name"><?= e(__('full_name')) ?> <span class="text-rose-500">*</span></label>
            <input class="form-input <?= $inv('name') ?>" id="name" name="name" value="<?= e($account['name']) ?>">
            <?= $err('name') ?>
        </div>
        <div>
            <label class="form-label" for="email"><?= e(__('email')) ?> <span class="text-rose-500">*</span></label>
            <input type="email" class="form-input <?= $inv('email') ?>" id="email" name="email" value="<?= e($account['email']) ?>">
            <?= $err('email') ?>
        </div>
        <div>
            <label class="form-label" for="password"><?= e(__('password')) ?> <?= $id ? '' : '<span class="text-rose-500">*</span>' ?></label>
            <input type="password" class="form-input <?= $inv('password') ?>" id="password" name="password" autocomplete="new-password" placeholder="<?= e($id ? __('password_keep_hint') : __('password_min_short')) ?>">
            <?= $err('password') ?>
        </div>
        <div>
            <label class="form-label" for="identity_number"><?= e(__('identity_number')) ?></label>
            <input class="form-input" id="identity_number" name="identity_number" value="<?= e($account['identity_number']) ?>">
        </div>
        <div>
            <label class="form-label" for="phone"><?= e(__('phone')) ?></label>
            <input class="form-input" id="phone" name="phone" value="<?= e($account['phone']) ?>">
        </div>
        <div class="sm:col-span-2">
            <label class="form-label" for="user_type"><?= e(__('user_type')) ?></label>
            <select class="form-input" id="user_type" name="user_type">
                <?php foreach ($types as $t): ?><option value="<?= $t ?>" <?= $account['user_type'] === $t ? 'selected' : '' ?>><?= e(__('type_' . $t)) ?></option><?php endforeach; ?>
            </select>
        </div>
    </div>

    <div>
        <span class="form-label"><?= e(__('access_rights')) ?></span>
        <div class="grid gap-3 sm:grid-cols-3">
            <?php foreach ($roles as $r): ?>
                <label class="cursor-pointer">
                    <input type="radio" name="role" value="<?= $r ?>" class="peer sr-only" <?= $account['role'] === $r ? 'checked' : '' ?>>
                    <span class="block h-full rounded-xl border border-slate-200 p-4 transition peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:ring-2 peer-checked:ring-brand-100">
                        <span class="flex items-center gap-2 font-semibold text-slate-800"><?= icon($r === 'admin' ? 'shield' : ($r === 'petugas' ? 'wrench' : 'user'), 'w-5 h-5 text-brand-600') ?><?= e(role_label($r)) ?></span>
                        <span class="mt-1 block text-xs text-slate-500"><?= e(__($roleDesc[$r])) ?></span>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
        <?= $err('role') ?>
    </div>

    <div class="flex justify-end gap-3 pt-2">
        <a href="<?= e(url('users/index.php')) ?>" class="btn btn-light"><?= e(__('cancel')) ?></a>
        <button class="btn btn-primary"><?= icon('check', 'w-4 h-4') ?><?= e(__('save')) ?></button>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
