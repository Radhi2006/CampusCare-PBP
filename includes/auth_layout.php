<?php
/**
 * Panel kiri bergambar untuk halaman login & register (split screen).
 * Dipanggil di dalam <main> setelah header.php dengan $layout = 'guest'.
 */
?>
<div class="hidden lg:flex relative w-1/2 xl:w-[45%] flex-col justify-between overflow-hidden bg-gradient-to-br from-brand-600 via-brand-700 to-violet-800 p-12 text-white">
    <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-white/10 blur-2xl"></div>
    <div class="absolute bottom-0 -left-20 w-80 h-80 rounded-full bg-violet-400/20 blur-3xl"></div>

    <a href="<?= e(url('index.php')) ?>" class="relative flex items-center gap-3">
        <img src="<?= e(url('assets/img/logo.svg')) ?>" alt="" class="w-11 h-11 rounded-xl ring-2 ring-white/30">
        <div>
            <p class="text-xl font-extrabold tracking-tight"><?= e(APP_NAME) ?></p>
            <p class="text-sm text-brand-100"><?= e(APP_TAGLINE) ?></p>
        </div>
    </a>

    <div class="relative">
        <h2 class="text-4xl font-extrabold leading-tight"><?= e(__('auth_hero_title')) ?></h2>
        <p class="mt-4 text-brand-100 text-lg max-w-md"><?= e(__('auth_hero_text')) ?></p>
        <ul class="mt-8 space-y-3">
            <?php foreach (['auth_point_1' => 'photo', 'auth_point_2' => 'clock', 'auth_point_3' => 'chat'] as $k => $ic): ?>
                <li class="flex items-center gap-3">
                    <span class="w-9 h-9 rounded-lg bg-white/15 flex items-center justify-center"><?= icon($ic, 'w-5 h-5') ?></span>
                    <span class="font-medium"><?= e(__($k)) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <p class="relative text-sm text-brand-200"><?= e(__('footer_text')) ?></p>
</div>
