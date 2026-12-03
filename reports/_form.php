<?php
/**
 * Form laporan (create & edit).
 * Variabel: $report (array nilai awal), $errors (array), $isEdit (bool)
 */
$categories = all_categories();
$buildings  = all_buildings();
$facilities = db()->query('SELECT f.*, b.code AS building_code FROM facilities f JOIN buildings b ON b.id = f.building_id ORDER BY b.code, f.floor, f.name')->fetchAll();

$val = fn (string $k) => is_post() ? ($_POST[$k] ?? '') : ($report[$k] ?? '');
$err = fn (string $k) => isset($errors[$k]) ? '<p class="form-error">' . e($errors[$k]) . '</p>' : '';
$inv = fn (string $k) => isset($errors[$k]) ? 'is-invalid' : '';
?>
<form method="post" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-3" novalidate>
    <?= csrf_field() ?>

    <div class="lg:col-span-2 space-y-6">
        <!-- Langkah 1: Detail masalah -->
        <section class="card p-5 sm:p-6">
            <div class="flex items-center gap-3 mb-5">
                <span class="w-8 h-8 rounded-full bg-brand-600 text-white text-sm font-bold flex items-center justify-center">1</span>
                <div>
                    <h3 class="font-semibold text-slate-900"><?= e(__('step_problem')) ?></h3>
                    <p class="text-xs text-slate-500"><?= e(__('step_problem_hint')) ?></p>
                </div>
            </div>

            <div class="space-y-5">
                <div>
                    <label for="title" class="form-label"><?= e(__('report_title')) ?> <span class="text-rose-500">*</span></label>
                    <input type="text" id="title" name="title" maxlength="150" value="<?= e($val('title')) ?>" class="form-input <?= $inv('title') ?>" placeholder="<?= e(__('report_title_placeholder')) ?>">
                    <?= $err('title') ?>
                </div>

                <div>
                    <span class="form-label"><?= e(__('category')) ?> <span class="text-rose-500">*</span></span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <?php foreach ($categories as $c): ?>
                            <label class="cursor-pointer">
                                <input type="radio" name="category_id" value="<?= $c['id'] ?>" class="peer sr-only cat-radio" <?= (int) $val('category_id') === (int) $c['id'] ? 'checked' : '' ?>>
                                <span class="flex flex-col items-center gap-2 rounded-xl border border-slate-200 bg-white p-3 text-center text-xs font-medium text-slate-600 transition hover:border-slate-300 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-checked:ring-2 peer-checked:ring-brand-100">
                                    <span class="w-9 h-9 rounded-lg flex items-center justify-center" style="background: <?= e($c['color']) ?>1a; color: <?= e($c['color']) ?>"><?= icon($c['icon'], 'w-5 h-5') ?></span>
                                    <?= e(cat_name($c)) ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <!-- select tersembunyi untuk sinkronisasi dengan pilihan fasilitas -->
                    <select id="category_id" class="hidden" aria-hidden="true" tabindex="-1">
                        <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"></option><?php endforeach; ?>
                    </select>
                    <?= $err('category_id') ?>
                </div>

                <div>
                    <label for="description" class="form-label"><?= e(__('description')) ?> <span class="text-rose-500">*</span></label>
                    <textarea id="description" name="description" rows="5" class="form-input <?= $inv('description') ?>" placeholder="<?= e(__('description_placeholder')) ?>"><?= e($val('description')) ?></textarea>
                    <?= $err('description') ?>
                </div>

                <div>
                    <span class="form-label"><?= e(__('priority')) ?></span>
                    <div class="flex flex-wrap gap-2.5">
                        <?php foreach (['rendah' => 'emerald', 'sedang' => 'amber', 'tinggi' => 'rose'] as $p => $color): ?>
                            <label class="cursor-pointer">
                                <input type="radio" name="priority" value="<?= $p ?>" class="peer sr-only" <?= ($val('priority') ?: 'sedang') === $p ? 'checked' : '' ?>>
                                <span class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 transition peer-checked:border-<?= $color ?>-500 peer-checked:bg-<?= $color ?>-50 peer-checked:text-<?= $color ?>-700">
                                    <span class="w-2 h-2 rounded-full bg-<?= $color ?>-500"></span><?= e(__('priority_' . $p)) ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="form-hint"><?= e(__('priority_hint')) ?></p>
                </div>
            </div>
        </section>

        <!-- Langkah 2: Lokasi -->
        <section class="card p-5 sm:p-6">
            <div class="flex items-center gap-3 mb-5">
                <span class="w-8 h-8 rounded-full bg-brand-600 text-white text-sm font-bold flex items-center justify-center">2</span>
                <div>
                    <h3 class="font-semibold text-slate-900"><?= e(__('step_location')) ?></h3>
                    <p class="text-xs text-slate-500"><?= e(__('step_location_hint')) ?></p>
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="facility_id" class="form-label"><?= e(__('facility')) ?> <span class="font-normal text-slate-400">(<?= e(__('optional')) ?>)</span></label>
                    <select id="facility_id" name="facility_id" class="form-input <?= $inv('facility_id') ?>">
                        <option value=""><?= e(__('choose_facility')) ?></option>
                        <?php foreach ($facilities as $f): ?>
                            <option value="<?= $f['id'] ?>" data-building="<?= $f['building_id'] ?>" data-floor="<?= $f['floor'] ?>" data-room="<?= e($f['room']) ?>" data-category="<?= $f['category_id'] ?>"
                                <?= (int) $val('facility_id') === (int) $f['id'] ? 'selected' : '' ?>>
                                <?= e($f['building_code']) ?> · <?= e($f['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="form-hint"><?= e(__('facility_hint')) ?></p>
                    <?= $err('facility_id') ?>
                </div>
                <div class="sm:col-span-2">
                    <label for="building_id" class="form-label"><?= e(__('building')) ?> <span class="text-rose-500">*</span></label>
                    <select id="building_id" name="building_id" class="form-input <?= $inv('building_id') ?>">
                        <option value=""><?= e(__('choose_building')) ?></option>
                        <?php foreach ($buildings as $b): ?>
                            <option value="<?= $b['id'] ?>" data-floors="<?= $b['floors'] ?>" <?= (int) $val('building_id') === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['code']) ?> — <?= e($b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= $err('building_id') ?>
                </div>
                <div>
                    <label for="floor" class="form-label"><?= e(__('floor')) ?> <span class="text-rose-500">*</span></label>
                    <input type="number" id="floor" name="floor" min="1" value="<?= e($val('floor') ?: 1) ?>" class="form-input <?= $inv('floor') ?>">
                    <?= $err('floor') ?>
                </div>
                <div>
                    <label for="room" class="form-label"><?= e(__('room')) ?> <span class="text-rose-500">*</span></label>
                    <input type="text" id="room" name="room" maxlength="50" value="<?= e($val('room')) ?>" class="form-input <?= $inv('room') ?>" placeholder="A.201">
                    <?= $err('room') ?>
                </div>
            </div>
        </section>
    </div>

    <!-- Langkah 3: Foto -->
    <div class="space-y-6">
        <section class="card p-5 sm:p-6 lg:sticky lg:top-24">
            <div class="flex items-center gap-3 mb-5">
                <span class="w-8 h-8 rounded-full bg-brand-600 text-white text-sm font-bold flex items-center justify-center">3</span>
                <div>
                    <h3 class="font-semibold text-slate-900"><?= e(__('step_photo')) ?></h3>
                    <p class="text-xs text-slate-500"><?= e(__('photo_rules')) ?></p>
                </div>
            </div>

            <label data-upload data-max-size="<?= MAX_UPLOAD_SIZE ?>" data-msg-type="<?= e(__('upload_invalid_type')) ?>" data-msg-size="<?= e(__('upload_too_big')) ?>"
                   class="relative flex flex-col items-center justify-center rounded-2xl border-2 border-dashed <?= isset($errors['photo']) ? 'border-rose-300 bg-rose-50/40' : 'border-slate-300 bg-slate-50' ?> p-4 text-center cursor-pointer transition hover:border-brand-400 hover:bg-brand-50/40 min-h-[220px]">
                <input type="file" name="photo" accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="sr-only">
                <img data-upload-preview src="<?= !empty($report['photo']) ? e(photo_url($report['photo'])) : '' ?>" alt="" class="<?= !empty($report['photo']) ? '' : 'hidden' ?> w-full max-h-64 object-cover rounded-xl">
                <div data-upload-placeholder class="<?= !empty($report['photo']) ? 'hidden' : '' ?>">
                    <div class="mx-auto w-14 h-14 rounded-2xl bg-white shadow-sm ring-1 ring-slate-200 text-brand-500 flex items-center justify-center"><?= icon('upload', 'w-7 h-7') ?></div>
                    <p class="mt-3 text-sm font-semibold text-slate-700"><?= e(__('upload_cta')) ?></p>
                    <p class="text-xs text-slate-500"><?= e(__('upload_drag')) ?></p>
                </div>
                <p data-upload-name class="mt-3 text-xs font-medium text-slate-500"><?= $isEdit ? e(__('upload_keep_hint')) : '' ?></p>
            </label>
            <p data-upload-error class="form-error"><?= e($errors['photo'] ?? '') ?></p>

            <div class="mt-6 flex flex-col gap-3">
                <button type="submit" class="btn btn-primary w-full py-3"><?= icon($isEdit ? 'check' : 'send', 'w-4 h-4') ?><?= e($isEdit ? __('save_changes') : __('submit_report')) ?></button>
                <a href="<?= e($isEdit ? url('reports/view.php?id=' . (int) $report['id']) : url('reports/history.php')) ?>" class="btn btn-light w-full"><?= e(__('cancel')) ?></a>
            </div>
        </section>
    </div>
</form>

<script>
// Sinkronkan radio kategori dengan select tersembunyi (agar pilihan fasilitas bisa mengisi kategori otomatis)
document.addEventListener('DOMContentLoaded', () => {
    const hidden = document.getElementById('category_id');
    hidden.addEventListener('change', () => {
        const r = document.querySelector('.cat-radio[value="' + hidden.value + '"]');
        if (r) r.checked = true;
    });
    // Dipanggil oleh app.js ketika fasilitas dipilih
    const fac = document.getElementById('facility_id');
    fac.addEventListener('change', () => setTimeout(() => hidden.dispatchEvent(new Event('change')), 0));
});
</script>
