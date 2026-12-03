<?php
/**
 * Data master Kategori Pengaduan (admin).
 * Tambah & edit dilakukan di halaman yang sama (form di sisi kanan).
 */
require __DIR__ . '/../includes/init.php';
require_role('admin');

$iconOptions = ['academic-cap', 'beaker', 'computer', 'wifi', 'sun', 'presentation', 'arrows-updown', 'squares', 'wrench', 'building', 'cube', 'tag'];

$editId = (int) ($_GET['edit'] ?? 0);
$form = ['name_id' => '', 'name_en' => '', 'icon' => 'squares', 'color' => '#6366f1'];
if ($editId) {
    $stmt = db()->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$editId]);
    $form = $stmt->fetch() ?: $form;
}

$errors = [];
if (is_post()) {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $form = [
        'name_id' => trim($_POST['name_id'] ?? ''),
        'name_en' => trim($_POST['name_en'] ?? ''),
        'icon'    => in_array($_POST['icon'] ?? '', $iconOptions, true) ? $_POST['icon'] : 'squares',
        'color'   => preg_match('/^#[0-9a-fA-F]{6}$/', $_POST['color'] ?? '') ? $_POST['color'] : '#6366f1',
    ];
    if (mb_strlen($form['name_id']) < 2) $errors['name_id'] = __('field_required');
    if (mb_strlen($form['name_en']) < 2) $errors['name_en'] = __('field_required');

    if (!$errors) {
        if ($id) {
            db()->prepare('UPDATE categories SET name_id=?, name_en=?, icon=?, color=? WHERE id=?')->execute([...array_values($form), $id]);
        } else {
            db()->prepare('INSERT INTO categories (name_id, name_en, icon, color) VALUES (?,?,?,?)')->execute(array_values($form));
        }
        flash('success', __('data_saved'));
        redirect('categories/index.php');
    }
    $editId = $id;
}

$categories = db()->query('SELECT c.*, (SELECT COUNT(*) FROM reports r WHERE r.category_id = c.id) report_count,
                                  (SELECT COUNT(*) FROM facilities f WHERE f.category_id = c.id) facility_count
                           FROM categories c ORDER BY c.id')->fetchAll();

$pageTitle = __('categories');
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-6">
    <h2 class="text-2xl font-bold text-slate-900"><?= e(__('categories')) ?></h2>
    <p class="text-sm text-slate-500 mt-1"><?= e(__('categories_subtitle')) ?></p>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 card overflow-hidden">
        <ul class="divide-y divide-slate-100">
            <?php foreach ($categories as $c): ?>
                <li class="flex items-center gap-4 px-5 py-4 <?= $editId === (int) $c['id'] ? 'bg-brand-50/50' : '' ?>">
                    <span class="w-11 h-11 shrink-0 rounded-xl flex items-center justify-center" style="background: <?= e($c['color']) ?>1a; color: <?= e($c['color']) ?>"><?= icon($c['icon'], 'w-6 h-6') ?></span>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-slate-900"><?= e($c['name_id']) ?> <span class="font-normal text-slate-400">/ <?= e($c['name_en']) ?></span></p>
                        <p class="text-xs text-slate-500"><?= (int) $c['report_count'] ?> <?= e(__('reports')) ?> · <?= (int) $c['facility_count'] ?> <?= e(__('facilities')) ?></p>
                    </div>
                    <a href="?edit=<?= $c['id'] ?>" class="p-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800" title="<?= e(__('edit')) ?>"><?= icon('pencil', 'w-4 h-4') ?></a>
                    <form method="post" action="<?= e(url('categories/delete.php')) ?>" data-confirm="<?= e(__('confirm_delete_item', ['name' => $c['name_id']])) ?>">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <button class="p-2 rounded-lg text-rose-500 hover:bg-rose-50" title="<?= e(__('delete')) ?>"><?= icon('trash', 'w-4 h-4') ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <form method="post" class="card p-6 h-fit lg:sticky lg:top-24" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $editId ?>">
        <h3 class="font-semibold text-slate-900"><?= e($editId ? __('edit_category') : __('add_category')) ?></h3>
        <div class="mt-5 space-y-4">
            <div>
                <label class="form-label" for="name_id"><?= e(__('name_indonesian')) ?></label>
                <input class="form-input <?= isset($errors['name_id']) ? 'is-invalid' : '' ?>" id="name_id" name="name_id" value="<?= e($form['name_id']) ?>" placeholder="Ruang Kelas">
                <?php if (isset($errors['name_id'])): ?><p class="form-error"><?= e($errors['name_id']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="form-label" for="name_en"><?= e(__('name_english')) ?></label>
                <input class="form-input <?= isset($errors['name_en']) ? 'is-invalid' : '' ?>" id="name_en" name="name_en" value="<?= e($form['name_en']) ?>" placeholder="Classroom">
                <?php if (isset($errors['name_en'])): ?><p class="form-error"><?= e($errors['name_en']) ?></p><?php endif; ?>
            </div>
            <div>
                <span class="form-label"><?= e(__('icon')) ?></span>
                <div class="grid grid-cols-6 gap-2">
                    <?php foreach ($iconOptions as $ic): ?>
                        <label class="cursor-pointer">
                            <input type="radio" name="icon" value="<?= $ic ?>" class="peer sr-only" <?= $form['icon'] === $ic ? 'checked' : '' ?>>
                            <span class="flex items-center justify-center h-10 rounded-lg border border-slate-200 text-slate-500 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-600"><?= icon($ic, 'w-5 h-5') ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <label class="form-label" for="color"><?= e(__('color')) ?></label>
                <input type="color" id="color" name="color" value="<?= e($form['color']) ?>" class="h-11 w-full rounded-xl border border-slate-200 bg-white p-1 cursor-pointer">
            </div>
        </div>
        <div class="mt-6 flex gap-3">
            <?php if ($editId): ?><a href="?" class="btn btn-light flex-1"><?= e(__('cancel')) ?></a><?php endif; ?>
            <button class="btn btn-primary flex-1"><?= icon($editId ? 'check' : 'plus', 'w-4 h-4') ?><?= e($editId ? __('save') : __('add')) ?></button>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
