<?php
/**
 * Landing page (halaman publik).
 */
require __DIR__ . '/includes/init.php';

$stats = db()->query("SELECT COUNT(*) total,
                             SUM(status = 'selesai') done,
                             SUM(status IN ('menunggu','diproses')) active
                      FROM reports")->fetch();
$avg = db()->query('SELECT ROUND(AVG(score),1) FROM ratings')->fetchColumn();
$categories = all_categories();

$pageTitle = APP_TAGLINE;
$layout = 'guest';
require __DIR__ . '/includes/header.php';
?>
<!-- Navbar -->
<header class="sticky top-0 z-40 border-b border-slate-200/70 bg-white/80 backdrop-blur">
    <div class="mx-auto max-w-7xl flex h-16 items-center gap-4 px-4 sm:px-6 lg:px-8">
        <a href="<?= e(url('index.php')) ?>" class="flex items-center gap-2.5">
            <img src="<?= e(url('assets/img/logo.svg')) ?>" class="w-9 h-9" alt="">
            <span class="text-lg font-extrabold tracking-tight text-slate-900"><?= e(APP_NAME) ?></span>
        </a>
        <nav class="hidden md:flex items-center gap-6 ml-8 text-sm font-medium text-slate-600">
            <a href="#features" class="hover:text-slate-900"><?= e(__('nav_features')) ?></a>
            <a href="#how" class="hover:text-slate-900"><?= e(__('nav_how')) ?></a>
            <a href="#categories" class="hover:text-slate-900"><?= e(__('categories')) ?></a>
        </nav>
        <div class="ml-auto flex items-center gap-2 sm:gap-3">
            <div class="flex items-center rounded-lg bg-slate-100 p-0.5 text-xs font-semibold">
                <a href="<?= e(url('lang.php?l=id')) ?>" class="px-2.5 py-1.5 rounded-md <?= current_lang() === 'id' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500' ?>">ID</a>
                <a href="<?= e(url('lang.php?l=en')) ?>" class="px-2.5 py-1.5 rounded-md <?= current_lang() === 'en' ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-500' ?>">EN</a>
            </div>
            <?php if (is_logged_in()): ?>
                <a href="<?= e(url('dashboard.php')) ?>" class="btn btn-primary"><?= e(__('dashboard')) ?></a>
            <?php else: ?>
                <a href="<?= e(url('auth/login.php')) ?>" class="hidden sm:inline-flex btn btn-light"><?= e(__('login')) ?></a>
                <a href="<?= e(url('auth/register.php')) ?>" class="btn btn-primary"><?= e(__('register')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</header>

<!-- Hero -->
<section class="relative overflow-hidden">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_top_right,_#e0e7ff,_transparent_55%),radial-gradient(ellipse_at_bottom_left,_#ede9fe,_transparent_50%)]"></div>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-16 lg:py-24 grid gap-12 lg:grid-cols-2 items-center">
        <div>
            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-slate-900 leading-[1.05]">
                <?= e(__('hero_title_1')) ?> <span class="bg-gradient-to-r from-brand-600 to-violet-600 bg-clip-text text-transparent"><?= e(__('hero_title_2')) ?></span>
            </h1>
            <p class="mt-5 text-lg text-slate-600 max-w-xl"><?= e(__('hero_text')) ?></p>
            <div class="mt-8 flex flex-col sm:flex-row gap-3">
                <a href="<?= e(url(is_logged_in() ? 'reports/create.php' : 'auth/register.php')) ?>" class="btn btn-primary px-6 py-3.5 text-base"><?= icon('plus', 'w-5 h-5') ?><?= e(__('hero_cta')) ?></a>
                <a href="<?= e(url(is_logged_in() ? 'reports/index.php' : 'auth/login.php')) ?>" class="btn btn-light px-6 py-3.5 text-base"><?= icon('search', 'w-5 h-5') ?><?= e(__('hero_cta_2')) ?></a>
            </div>
            <dl class="mt-10 grid grid-cols-3 gap-6 max-w-md">
                <div><dt class="text-xs text-slate-500"><?= e(__('total_reports')) ?></dt><dd class="text-2xl font-extrabold text-slate-900"><?= (int) $stats['total'] ?></dd></div>
                <div><dt class="text-xs text-slate-500"><?= e(__('status_selesai')) ?></dt><dd class="text-2xl font-extrabold text-emerald-600"><?= (int) $stats['done'] ?></dd></div>
                <div><dt class="text-xs text-slate-500"><?= e(__('satisfaction')) ?></dt><dd class="text-2xl font-extrabold text-amber-500"><?= $avg ? e($avg) . '/5' : '-' ?></dd></div>
            </dl>
        </div>

        <!-- Ilustrasi kartu laporan -->
        <div class="relative">
            <div class="absolute -inset-4 rounded-[2rem] bg-gradient-to-tr from-brand-200/60 to-violet-200/60 blur-2xl"></div>
            <div class="relative card p-6 shadow-xl">
                <div class="flex items-center justify-between">
                    <span class="font-mono text-sm text-slate-500">RPT-20261202-0014</span>
                    <?= status_badge('diproses') ?>
                </div>
                <p class="mt-3 text-lg font-bold text-slate-900"><?= e(__('demo_card_title')) ?></p>
                <p class="text-sm text-slate-500 flex items-center gap-1.5 mt-1"><?= icon('map-pin', 'w-4 h-4') ?>Gedung A · Lantai 3 · A.305</p>
                <div class="mt-5 space-y-4">
                    <?php foreach ([['menunggu', __('demo_step_1'), '08:12'], ['diproses', __('demo_step_2'), '09:30'], ['selesai', __('demo_step_3'), '—']] as $i => [$s, $label, $time]): $st = status_style($s); ?>
                        <div class="flex items-center gap-3 <?= $i === 2 ? 'opacity-40' : '' ?>">
                            <span class="w-8 h-8 rounded-full flex items-center justify-center <?= $st['bg'] ?> <?= $st['text'] ?>"><?= icon($st['icon'], 'w-4 h-4') ?></span>
                            <span class="text-sm font-medium text-slate-700 flex-1"><?= e($label) ?></span>
                            <span class="text-xs text-slate-400"><?= $time ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-5 flex items-center gap-3 rounded-xl bg-slate-50 p-3">
                    <?= avatar('Budi Santoso', 'w-8 h-8 text-xs') ?>
                    <p class="text-sm text-slate-600"><?= e(__('demo_comment')) ?></p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Fitur -->
<section id="features" class="py-20 bg-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl">
            <p class="text-sm font-bold uppercase tracking-wider text-brand-600"><?= e(__('nav_features')) ?></p>
            <h2 class="mt-2 text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900"><?= e(__('features_title')) ?></h2>
        </div>
        <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ([
                ['photo', 'feat_1_t', 'feat_1_d', 'bg-indigo-50 text-indigo-600'],
                ['clock', 'feat_2_t', 'feat_2_d', 'bg-sky-50 text-sky-600'],
                ['bell', 'feat_3_t', 'feat_3_d', 'bg-rose-50 text-rose-600'],
                ['chat', 'feat_4_t', 'feat_4_d', 'bg-violet-50 text-violet-600'],
                ['chart', 'feat_5_t', 'feat_5_d', 'bg-emerald-50 text-emerald-600'],
                ['language', 'feat_6_t', 'feat_6_d', 'bg-amber-50 text-amber-600'],
            ] as [$ic, $t, $d, $cls]): ?>
                <div class="rounded-2xl border border-slate-200 p-6 hover:shadow-soft hover:-translate-y-0.5 transition">
                    <span class="w-12 h-12 rounded-xl flex items-center justify-center <?= $cls ?>"><?= icon($ic, 'w-6 h-6') ?></span>
                    <h3 class="mt-4 font-bold text-slate-900"><?= e(__($t)) ?></h3>
                    <p class="mt-1.5 text-sm text-slate-500 leading-relaxed"><?= e(__($d)) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Cara kerja -->
<section id="how" class="py-20">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto">
            <p class="text-sm font-bold uppercase tracking-wider text-brand-600"><?= e(__('nav_how')) ?></p>
            <h2 class="mt-2 text-3xl sm:text-4xl font-extrabold tracking-tight text-slate-900"><?= e(__('how_title')) ?></h2>
        </div>
        <div class="mt-12 grid gap-6 md:grid-cols-3">
            <?php foreach ([1, 2, 3] as $n): ?>
                <div class="card p-6 text-center">
                    <span class="mx-auto w-12 h-12 rounded-full bg-brand-600 text-white text-lg font-extrabold flex items-center justify-center shadow-lg shadow-brand-600/30"><?= $n ?></span>
                    <h3 class="mt-4 font-bold text-slate-900"><?= e(__('how_' . $n . '_t')) ?></h3>
                    <p class="mt-1.5 text-sm text-slate-500"><?= e(__('how_' . $n . '_d')) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Kategori -->
<section id="categories" class="py-20 bg-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h2 class="text-3xl font-extrabold tracking-tight text-slate-900 text-center"><?= e(__('categories_title')) ?></h2>
        <div class="mt-10 grid grid-cols-2 sm:grid-cols-4 gap-4">
            <?php foreach ($categories as $c): ?>
                <div class="flex items-center gap-3 rounded-2xl border border-slate-200 p-4">
                    <span class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0" style="background: <?= e($c['color']) ?>1a; color: <?= e($c['color']) ?>"><?= icon($c['icon'], 'w-6 h-6') ?></span>
                    <span class="font-semibold text-slate-700 text-sm"><?= e(cat_name($c)) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- CTA -->
<section class="py-20">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-r from-brand-600 to-violet-600 px-8 py-14 text-center text-white">
            <div class="absolute -top-16 -left-16 w-56 h-56 rounded-full bg-white/10"></div>
            <h2 class="relative text-3xl font-extrabold"><?= e(__('cta_title')) ?></h2>
            <p class="relative mt-3 text-brand-100 max-w-xl mx-auto"><?= e(__('cta_text')) ?></p>
            <a href="<?= e(url(is_logged_in() ? 'reports/create.php' : 'auth/register.php')) ?>" class="relative mt-8 inline-flex items-center gap-2 rounded-xl bg-white px-6 py-3.5 font-bold text-brand-700 hover:bg-brand-50"><?= e(__('hero_cta')) ?><?= icon('arrow-right', 'w-5 h-5') ?></a>
        </div>
    </div>
</section>

<footer class="border-t border-slate-200 bg-white py-8">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-sm text-slate-500">
        <div class="flex items-center gap-2"><img src="<?= e(url('assets/img/logo.svg')) ?>" class="w-6 h-6" alt=""><span class="font-semibold text-slate-700"><?= e(APP_NAME) ?></span></div>
        <p>&copy; <?= date('Y') ?> <?= e(__('footer_text')) ?></p>
    </div>
</footer>
<?php require __DIR__ . '/includes/footer.php'; ?>
