<?php
require __DIR__ . '/../includes/init.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
if (is_post()) {
    verify_csrf();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '')    $errors['email'] = __('field_required');
    if ($password === '') $errors['password'] = __('field_required');

    if (!$errors) {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            login_user($user);
            flash('success', __('welcome_back', ['name' => $user['name']]));
            redirect('dashboard.php');
        }
        $errors['general'] = __('login_failed');
    }
}

$pageTitle = __('login');
$layout = 'guest';
require __DIR__ . '/../includes/header.php';
?>
<div class="flex min-h-screen">
    <?php require __DIR__ . '/../includes/auth_layout.php'; ?>

    <div class="flex flex-1 flex-col justify-center px-6 py-12 sm:px-12">
        <div class="mx-auto w-full max-w-md">
            <div class="flex items-center justify-between mb-10">
                <a href="<?= e(url('index.php')) ?>" class="lg:hidden flex items-center gap-2 font-extrabold text-slate-900">
                    <img src="<?= e(url('assets/img/logo.svg')) ?>" class="w-9 h-9" alt=""><?= e(APP_NAME) ?>
                </a>
                <div class="ml-auto flex items-center rounded-lg bg-slate-100 p-0.5 text-xs font-semibold">
                    <a href="<?= e(url('lang.php?l=id')) ?>" class="px-2.5 py-1.5 rounded-md <?= current_lang() === 'id' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500' ?>">ID</a>
                    <a href="<?= e(url('lang.php?l=en')) ?>" class="px-2.5 py-1.5 rounded-md <?= current_lang() === 'en' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500' ?>">EN</a>
                </div>
            </div>

            <h1 class="text-3xl font-extrabold tracking-tight text-slate-900"><?= e(__('login_title')) ?></h1>
            <p class="mt-2 text-slate-500"><?= e(__('login_subtitle')) ?></p>

            <?php if (!empty($errors['general'])): ?>
                <div class="mt-6 flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <?= icon('x-circle', 'w-5 h-5 shrink-0') ?><?= e($errors['general']) ?>
                </div>
            <?php endif; ?>

            <form method="post" class="mt-8 space-y-5" novalidate>
                <?= csrf_field() ?>
                <div>
                    <label for="email" class="form-label"><?= e(__('email')) ?></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= icon('envelope', 'w-5 h-5') ?></span>
                        <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" autocomplete="email" autofocus
                               class="form-input pl-10 <?= isset($errors['email']) ? 'is-invalid' : '' ?>" placeholder="nama@campus.test">
                    </div>
                    <?php if (isset($errors['email'])): ?><p class="form-error"><?= e($errors['email']) ?></p><?php endif; ?>
                </div>
                <div>
                    <label for="password" class="form-label"><?= e(__('password')) ?></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><?= icon('lock', 'w-5 h-5') ?></span>
                        <input type="password" id="password" name="password" autocomplete="current-password"
                               class="form-input pl-10 pr-11 <?= isset($errors['password']) ? 'is-invalid' : '' ?>" placeholder="••••••••">
                        <button type="button" class="absolute inset-y-0 right-3 flex items-center text-slate-400 hover:text-slate-600"
                                onclick="const i=document.getElementById('password'); i.type = i.type==='password' ? 'text' : 'password';" aria-label="Show password">
                            <?= icon('eye', 'w-5 h-5') ?>
                        </button>
                    </div>
                    <?php if (isset($errors['password'])): ?><p class="form-error"><?= e($errors['password']) ?></p><?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary w-full py-3"><?= e(__('login')) ?> <?= icon('arrow-right', 'w-4 h-4') ?></button>
            </form>

            <p class="mt-8 text-center text-sm text-slate-500">
                <?= e(__('no_account')) ?>
                <a href="<?= e(url('auth/register.php')) ?>" class="font-semibold text-brand-600 hover:text-brand-500"><?= e(__('register_here')) ?></a>
            </p>

            <div class="mt-8 rounded-xl border border-dashed border-slate-300 bg-white p-4 text-xs text-slate-500">
                <p class="font-semibold text-slate-700 mb-1"><?= e(__('demo_accounts')) ?></p>
                <p><?= e(__('demo_accounts_hint')) ?> <code class="text-brand-700">README.md</code></p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
