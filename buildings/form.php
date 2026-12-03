<?php
/**
 * Tambah / edit gedung (admin). Mode edit jika ada parameter ?id=
 */
require __DIR__ . '/../includes/init.php';
require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$building = ['code' => '', 'name' => '', 'floors' => 1, 'description' => ''];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM buildings WHERE id = ?');
    $stmt->execute([$id]);
    $building = $stmt->fetch();
    if (!$building) { flash('error', __('data_not_found')); redirect('buildings/index.php'); }
}

$errors = [];
if (is_post()) {
    verify_csrf();
    $data = [
        'code'        => strtoupper(trim($_POST['code'] ?? '')),
        'name'        => trim($_POST['name'] ?? ''),
        'floors'      => (int) ($_POST['floors'] ?? 0),
        'description' => trim($_POST['description'] ?? ''),
    ];
    if ($data['code'] === '' || strlen($data['code']) > 10) $errors['code'] = __('code_invalid');
    if (mb_strlen($data['name']) < 3) $errors['name'] = __('name_min');
    if ($data['floors'] < 1 || $data['floors'] > 50) $errors['floors'] = __('floors_invalid');

    $dup = db()->prepare('SELECT id FROM buildings WHERE code = ? AND id <> ?');
    $dup->execute([$data['code'], $id]);
    if ($dup->fetch()) $errors['code'] = __('code_taken');

    if (!$errors) {
        $params = [$data['code'], $data['name'], $data['floors'], $data['description'] ?: null];
        if ($id) {
            $params[] = $id;
            db()->prepare('UPDATE buildings SET code=?, name=?, floors=?, description=? WHERE id=?')->execute($params);
        } else {
            db()->prepare('INSERT INTO buildings (code, name, floors, description) VALUES (?,?,?,?)')->execute($params);
        }
        flash('success', __('data_saved'));
        redirect('buildings/index.php');
    }
    $building = array_merge($building, $data);
}

$pageTitle = $id ? __('edit_building') : __('add_building');
require __DIR__ . '/../includes/header.php';
$err = fn ($k) => isset($errors[$k]) ? '<p class="form-error">' . e($errors[$k]) . '</p>' : '';
$inv = fn ($k) => isset($errors[$k]) ? 'is-invalid' : '';
?>
<a href="<?= e(url('buildings/index.php')) ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-800 mb-4"><?= icon('arrow-left', 'w-4 h-4') ?><?= e(__('back')) ?></a>
<h2 class="text-2xl font-bold text-slate-900 mb-6"><?= e($pageTitle) ?></h2>

<form method="post" class="card p-6 max-w-3xl space-y-5" novalidate>
    <?= csrf_field() ?>
    <div class="grid gap-5 sm:grid-cols-3">
        <div>
            <label class="form-label" for="code"><?= e(__('code')) ?> <span class="text-rose-500">*</span></label>
            <input class="form-input uppercase <?= $inv('code') ?>" id="code" name="code" maxlength="10" value="<?= e($building['code']) ?>" placeholder="FST-A">
            <?= $err('code') ?>
        </div>
        <div class="sm:col-span-2">
            <label class="form-label" for="name"><?= e(__('building_name')) ?> <span class="text-rose-500">*</span></label>
            <input class="form-input <?= $inv('name') ?>" id="name" name="name" value="<?= e($building['name']) ?>">
            <?= $err('name') ?>
        </div>
    </div>
    <div>
        <label class="form-label" for="floors"><?= e(__('floor_count')) ?> <span class="text-rose-500">*</span></label>
        <input type="number" min="1" max="50" class="form-input <?= $inv('floors') ?>" id="floors" name="floors" value="<?= e($building['floors']) ?>">
        <p class="form-hint"><?= e(__('floor_count_hint')) ?></p>
        <?= $err('floors') ?>
    </div>
    <div>
        <label class="form-label" for="description"><?= e(__('description')) ?></label>
        <textarea class="form-input" id="description" name="description" rows="3"><?= e($building['description']) ?></textarea>
    </div>
    <div class="flex justify-end gap-3 pt-2">
        <a href="<?= e(url('buildings/index.php')) ?>" class="btn btn-light"><?= e(__('cancel')) ?></a>
        <button class="btn btn-primary"><?= icon('check', 'w-4 h-4') ?><?= e(__('save')) ?></button>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
