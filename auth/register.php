<?php
require __DIR__ . '/../includes/init.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
if (is_post()) {
    verify_csrf();
    $name     = trim($_POST['name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $type     = $_POST['user_type'] ?? '';
    $identity = trim($_POST['identity_number'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['password_confirm'] ?? '';

    // Validasi input
    if (mb_strlen($name) < 3)                          $errors['name'] = __('name_min');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))    $errors['email'] = __('email_invalid');
    if (!in_array($type, ['mahasiswa', 'dosen', 'tendik'], true)) $errors['user_type'] = __('field_required');
    if ($identity === '')                              $errors['identity_number'] = __('field_required');
    if (strlen($password) < 6)                         $errors['password'] = __('password_min');
    if ($password !== $confirm)                        $errors['password_confirm'] = __('password_mismatch');

    if (!isset($errors['email'])) {
        $check = db()->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) $errors['email'] = __('email_taken');
    }

    if (!$errors) {
        // Semua akun hasil registrasi otomatis ber-role "pelapor"
        $stmt = db()->prepare('INSERT INTO users (name, email, password, role, user_type, identity_number, phone) VALUES (?, ?, ?, "pelapor", ?, ?, ?)');
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $type, $identity, $phone ?: null]);

        $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([db()->lastInsertId()]);
        login_user($stmt->fetch());
        flash('success', __('register_success'));
        redirect('dashboard.php');
    }
}

$pageTitle = __('register');
$layout = 'guest';
require __DIR__ . '/../includes/header.php';

$field = function (string $name, string $label, string $type = 'text', string $placeholder = '', string $iconName = '') use ($errors) {
    $invalid = isset($errors[$name]) ? 'is-invalid' : '';
    $value = in_array($type, ['password'], true) ? '' : e(old($name));
    $html  = '<div><label for="' . $name . '" class="form-label">' . e($label) . '</label><div class="relative">';
    if ($iconName) $html .= '<span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">' . icon($iconName, 'w-5 h-5') . '</span>';
    $html .= '<input type="' . $type . '" id="' . $name . '" name="' . $name . '" value="' . $value . '" placeholder="' . e($placeholder) . '" class="form-input ' . ($iconName ? 'pl-10 ' : '') . $invalid . '">';
    $html .= '</div>';
    if ($invalid) $html .= '<p class="form-error">' . e($errors[$name]) . '</p>';
    return $html . '</div>';
};
?>
<div class="flex min-h-screen">
    <?php require __DIR__ . '/../includes/auth_layout.php'; ?>

    <div class="flex flex-1 flex-col justify-center px-6 py-12 sm:px-12">
        <div class="mx-auto w-full max-w-lg">
            <div class="flex items-center justify-between mb-8">
                <a href="<?= e(url('index.php')) ?>" class="lg:hidden flex items-center gap-2 font-extrabold text-slate-900">
                    <img src="<?= e(url('assets/img/logo.svg')) ?>" class="w-9 h-9" alt=""><?= e(APP_NAME) ?>
                </a>
                <div class="ml-auto flex items-center rounded-lg bg-slate-100 p-0.5 text-xs font-semibold">
                    <a href="<?= e(url('lang.php?l=id')) ?>" class="px-2.5 py-1.5 rounded-md <?= current_lang() === 'id' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500' ?>">ID</a>
                    <a href="<?= e(url('lang.php?l=en')) ?>" class="px-2.5 py-1.5 rounded-md <?= current_lang() === 'en' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500' ?>">EN</a>
                </div>
            </div>

            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900"><?= e(__('register_title')) ?></h1>
            <p class="mt-2 text-slate-500"><?= e(__('register_subtitle')) ?></p>

            <form method="post" class="mt-8 space-y-5" novalidate>
                <?= csrf_field() ?>
                <?= $field('name', __('full_name'), 'text', 'Andi Pratama', 'user') ?>
                <?= $field('email', __('email'), 'email', 'nama@campus.test', 'envelope') ?>

                <div>
                    <span class="form-label"><?= e(__('user_type')) ?></span>
                    <div class="grid grid-cols-3 gap-3">
                        <?php foreach (['mahasiswa', 'dosen', 'tendik'] as $t): ?>
                            <label class="cursor-pointer">
                                <input type="radio" name="user_type" value="<?= $t ?>" class="peer sr-only" <?= old('user_type', 'mahasiswa') === $t ? 'checked' : '' ?>>
                                <span class="flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-600 transition peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-300">
                                    <?= e(__('type_' . $t)) ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?php if (isset($errors['user_type'])): ?><p class="form-error"><?= e($errors['user_type']) ?></p><?php endif; ?>
                </div>

                <div class="grid sm:grid-cols-2 gap-5">
                    <?= $field('identity_number', __('identity_number'), 'text', '12409011010004') ?>
                    <?= $field('phone', __('phone') . ' (' . __('optional') . ')', 'tel', '08xxxxxxxxxx') ?>
                </div>
                <div class="grid sm:grid-cols-2 gap-5">
                    <?= $field('password', __('password'), 'password', __('password_min_short'), 'lock') ?>
                    <?= $field('password_confirm', __('password_confirm'), 'password', '••••••', 'lock') ?>
                </div>

                <button type="submit" class="btn btn-primary w-full py-3"><?= e(__('create_account')) ?> <?= icon('arrow-right', 'w-4 h-4') ?></button>
            </form>

            <p class="mt-8 text-center text-sm text-slate-500">
                <?= e(__('have_account')) ?>
                <a href="<?= e(url('auth/login.php')) ?>" class="font-semibold text-brand-600 hover:text-brand-500"><?= e(__('login_here')) ?></a>
            </p>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
