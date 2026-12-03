<?php
/**
 * Tambah / edit fasilitas (admin).
 */
require __DIR__ . '/../includes/init.php';
require_role('admin');

$id = (int) ($_GET['id'] ?? 0);
$facility = ['name' => '', 'category_id' => 0, 'building_id' => 0, 'floor' => 1, 'room' => '', 'condition' => 'baik', 'description' => ''];
if ($id) {
    $stmt = db()->prepare('SELECT * FROM facilities WHERE id = ?');
    $stmt->execute([$id]);
    $facility = $stmt->fetch();
    if (!$facility) { flash('error', __('data_not_found')); redirect('facilities/index.php'); }
}

$conditions = ['baik', 'rusak_ringan', 'rusak_berat'];
$errors = [];
if (is_post()) {
    verify_csrf();
    $data = [
        'name'        => trim($_POST['name'] ?? ''),
        'category_id' => (int) ($_POST['category_id'] ?? 0),
        'building_id' => (int) ($_POST['building_id'] ?? 0),
        'floor'       => (int) ($_POST['floor'] ?? 0),
        'room'        => trim($_POST['room'] ?? ''),
        'condition'   => $_POST['condition'] ?? '',
        'description' => trim($_POST['description'] ?? ''),
    ];
    if (mb_strlen($data['name']) < 3) $errors['name'] = __('name_min');
    if ($data['room'] === '') $errors['room'] = __('field_required');
    if (!in_array($data['condition'], $conditions, true)) $errors['condition'] = __('field_required');

    $chk = db()->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
    $chk->execute([$data['category_id']]);
    if (!$chk->fetchColumn()) $errors['category_id'] = __('field_required');

    $chk = db()->prepare('SELECT floors FROM buildings WHERE id = ?');
    $chk->execute([$data['building_id']]);
    $max = $chk->fetchColumn();
    if ($max === false) $errors['building_id'] = __('field_required');
    elseif ($data['floor'] < 1 || $data['floor'] > (int) $max) $errors['floor'] = __('floor_range', ['max' => $max]);

    if (!$errors) {
        $params = [$data['name'], $data['category_id'], $data['building_id'], $data['floor'], $data['room'], $data['condition'], $data['description'] ?: null];
        if ($id) {
            $params[] = $id;
            db()->prepare('UPDATE facilities SET name=?, category_id=?, building_id=?, floor=?, room=?, `condition`=?, description=? WHERE id=?')->execute($params);
        } else {
            db()->prepare('INSERT INTO facilities (name, category_id, building_id, floor, room, `condition`, description) VALUES (?,?,?,?,?,?,?)')->execute($params);
        }
        flash('success', __('data_saved'));
        redirect('facilities/index.php');
    }
    $facility = array_merge($facility, $data);
}

$pageTitle = $id ? __('edit_facility') : __('add_facility');
require __DIR__ . '/../includes/header.php';
$err = fn ($k) => isset($errors[$k]) ? '<p class="form-error">' . e($errors[$k]) . '</p>' : '';
$inv = fn ($k) => isset($errors[$k]) ? 'is-invalid' : '';
?>
<a href="<?= e(url('facilities/index.php')) ?>" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-slate-800 mb-4"><?= icon('arrow-left', 'w-4 h-4') ?><?= e(__('back')) ?></a>
<h2 class="text-2xl font-bold text-slate-900 mb-6"><?= e($pageTitle) ?></h2>

<form method="post" class="card p-6 max-w-3xl space-y-5" novalidate>
    <?= csrf_field() ?>
    <div>
        <label class="form-label" for="name"><?= e(__('facility_name')) ?> <span class="text-rose-500">*</span></label>
        <input class="form-input <?= $inv('name') ?>" id="name" name="name" value="<?= e($facility['name']) ?>" placeholder="Proyektor Ruang A.201">
        <?= $err('name') ?>
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label class="form-label" for="category_id"><?= e(__('category')) ?> <span class="text-rose-500">*</span></label>
            <select class="form-input <?= $inv('category_id') ?>" id="category_id" name="category_id">
                <option value=""><?= e(__('choose')) ?></option>
                <?php foreach (all_categories() as $c): ?><option value="<?= $c['id'] ?>" <?= (int) $facility['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e(cat_name($c)) ?></option><?php endforeach; ?>
            </select>
            <?= $err('category_id') ?>
        </div>
        <div>
            <label class="form-label" for="building_id"><?= e(__('building')) ?> <span class="text-rose-500">*</span></label>
            <select class="form-input <?= $inv('building_id') ?>" id="building_id" name="building_id">
                <option value=""><?= e(__('choose')) ?></option>
                <?php foreach (all_buildings() as $b): ?><option value="<?= $b['id'] ?>" <?= (int) $facility['building_id'] === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['code']) ?> — <?= e($b['name']) ?></option><?php endforeach; ?>
            </select>
            <?= $err('building_id') ?>
        </div>
        <div>
            <label class="form-label" for="floor"><?= e(__('floor')) ?> <span class="text-rose-500">*</span></label>
            <input type="number" min="1" class="form-input <?= $inv('floor') ?>" id="floor" name="floor" value="<?= e($facility['floor']) ?>">
            <?= $err('floor') ?>
        </div>
        <div>
            <label class="form-label" for="room"><?= e(__('room')) ?> <span class="text-rose-500">*</span></label>
            <input class="form-input <?= $inv('room') ?>" id="room" name="room" value="<?= e($facility['room']) ?>" placeholder="A.201">
            <?= $err('room') ?>
        </div>
    </div>
    <div>
        <span class="form-label"><?= e(__('condition')) ?></span>
        <div class="flex flex-wrap gap-2.5">
            <?php foreach (['baik' => 'emerald', 'rusak_ringan' => 'amber', 'rusak_berat' => 'rose'] as $cond => $color): ?>
                <label class="cursor-pointer">
                    <input type="radio" name="condition" value="<?= $cond ?>" class="peer sr-only" <?= $facility['condition'] === $cond ? 'checked' : '' ?>>
                    <span class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 peer-checked:border-<?= $color ?>-500 peer-checked:bg-<?= $color ?>-50 peer-checked:text-<?= $color ?>-700">
                        <span class="w-2 h-2 rounded-full bg-<?= $color ?>-500"></span><?= e(__('cond_' . $cond)) ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>
    <div>
        <label class="form-label" for="description"><?= e(__('description')) ?></label>
        <textarea class="form-input" id="description" name="description" rows="3"><?= e($facility['description']) ?></textarea>
    </div>
    <div class="flex justify-end gap-3 pt-2">
        <a href="<?= e(url('facilities/index.php')) ?>" class="btn btn-light"><?= e(__('cancel')) ?></a>
        <button class="btn btn-primary"><?= icon('check', 'w-4 h-4') ?><?= e(__('save')) ?></button>
    </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
