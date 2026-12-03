<?php
/**
 * Profil user: ubah data diri dan ganti password.
 */
require __DIR__ . '/includes/init.php';
require_login();

$user   = current_user();
$errors = [];

if (is_post()) {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $identity = trim($_POST['identity_number'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');

        if (mb_strlen($name) < 3) $errors['name'] = __('name_min');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = __('email_invalid');
        } else {
            $check = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
            $check->execute([$email, $user['id']]);
            if ($check->fetch()) $errors['email'] = __('email_taken');
        }
        if (!$errors) {
            db()->prepare('UPDATE users SET name = ?, email = ?, identity_number = ?, phone = ? WHERE id = ?')
                ->execute([$name, $email, $identity ?: null, $phone ?: null, $user['id']]);
            flash('success', __('profile_updated'));
            redirect('profile.php');
        }
    }

    if ($action === 'password') {
        $stmt = db()->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $hash = $stmt->fetchColumn();

        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['new_password_confirm'] ?? '';

        if (!password_verify($current, $hash)) $errors['current_password'] = __('current_password_wrong');
        if (strlen($new) < 6)                  $errors['new_password'] = __('password_min');
        if ($new !== $confirm)                 $errors['new_password_confirm'] = __('password_mismatch');

        if (!$errors) {
            db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            flash('success', __('password_updated'));
            redirect('profile.php');
        }
    }
}

// Statistik singkat user
$stmt = db()->prepare('SELECT COUNT(*) FROM reports WHERE user_id = ?');
$stmt->execute([$user['id']]);
$myReports = (int) $stmt->fetchColumn();
$stmt = db()->prepare('SELECT COUNT(*) FROM comments WHERE user_id = ?');
$stmt->execute([$user['id']]);
$myComments = (int) $stmt->fetchColumn();

$pageTitle = __('my_profile');
require __DIR__ . '/includes/header.php';

$err = fn ($k) => isset($errors[$k]) ? '<p class="form-error">' . e($errors[$k]) . '</p>' : '';
$inv = fn ($k) => isset($errors[$k]) ? 'is-invalid' : '';
$isProfile = ($_POST['action'] ?? '') === 'profile';
?>
<div class="max-w-5xl mx-auto grid gap-6 lg:grid-cols-3">
    <!-- Kartu profil -->
    <div class="card p-6 text-center h-fit">
        <div class="flex justify-center"><?= avatar($user['name'], 'w-24 h-24 text-3xl') ?></div>
        <h2 class="mt-4 text-lg font-bold text-slate-900"><?= e($user['name']) ?></h2>
        <p class="text-sm text-slate-500"><?= e($user['email']) ?></p>
        <div class="mt-3 flex justify-center gap-2">
            <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700"><?= e(role_label($user['role'])) ?></span>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600"><?= e(__('type_' . $user['user_type'])) ?></span>
        </div>
        <div class="mt-6 grid grid-cols-2 gap-3 border-t border-slate-100 pt-5">
            <div><p class="text-xl font-bold text-slate-900"><?= $myReports ?></p><p class="text-xs text-slate-500"><?= e(__('reports')) ?></p></div>
            <div><p class="text-xl font-bold text-slate-900"><?= $myComments ?></p><p class="text-xs text-slate-500"><?= e(__('comments')) ?></p></div>
        </div>
        <p class="mt-5 text-xs text-slate-400"><?= e(__('member_since', ['date' => format_date($user['created_at'])])) ?></p>
    </div>

    <div class="lg:col-span-2 space-y-6">
        <form method="post" class="card p-6" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <h3 class="font-semibold text-slate-900"><?= e(__('personal_info')) ?></h3>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="form-label" for="name"><?= e(__('full_name')) ?></label>
                    <input class="form-input <?= $inv('name') ?>" id="name" name="name" value="<?= e($isProfile ? old('name') : $user['name']) ?>">
                    <?= $err('name') ?>
                </div>
                <div class="sm:col-span-2">
                    <label class="form-label" for="email"><?= e(__('email')) ?></label>
                    <input type="email" class="form-input <?= $inv('email') ?>" id="email" name="email" value="<?= e($isProfile ? old('email') : $user['email']) ?>">
                    <?= $err('email') ?>
                </div>
                <div>
                    <label class="form-label" for="identity_number"><?= e(__('identity_number')) ?></label>
                    <input class="form-input" id="identity_number" name="identity_number" value="<?= e($isProfile ? old('identity_number') : $user['identity_number']) ?>">
                </div>
                <div>
                    <label class="form-label" for="phone"><?= e(__('phone')) ?></label>
                    <input class="form-input" id="phone" name="phone" value="<?= e($isProfile ? old('phone') : $user['phone']) ?>">
                </div>
            </div>
            <div class="mt-6 flex justify-end"><button class="btn btn-primary"><?= icon('check', 'w-4 h-4') ?><?= e(__('save_changes')) ?></button></div>
        </form>

        <form method="post" class="card p-6" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <h3 class="font-semibold text-slate-900"><?= e(__('change_password')) ?></h3>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="form-label" for="current_password"><?= e(__('current_password')) ?></label>
                    <input type="password" class="form-input <?= $inv('current_password') ?>" id="current_password" name="current_password" autocomplete="current-password">
                    <?= $err('current_password') ?>
                </div>
                <div>
                    <label class="form-label" for="new_password"><?= e(__('new_password')) ?></label>
                    <input type="password" class="form-input <?= $inv('new_password') ?>" id="new_password" name="new_password" autocomplete="new-password">
                    <?= $err('new_password') ?>
                </div>
                <div>
                    <label class="form-label" for="new_password_confirm"><?= e(__('password_confirm')) ?></label>
                    <input type="password" class="form-input <?= $inv('new_password_confirm') ?>" id="new_password_confirm" name="new_password_confirm" autocomplete="new-password">
                    <?= $err('new_password_confirm') ?>
                </div>
            </div>
            <div class="mt-6 flex justify-end"><button class="btn btn-primary"><?= icon('lock', 'w-4 h-4') ?><?= e(__('update_password')) ?></button></div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
