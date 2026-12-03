<?php
/**
 * Validasi input form laporan (dipakai create.php dan edit.php).
 * Menghasilkan $data (input yang sudah bersih) dan $errors (pesan per field).
 */
$data = [
    'title'       => trim($_POST['title'] ?? ''),
    'category_id' => (int) ($_POST['category_id'] ?? 0),
    'building_id' => (int) ($_POST['building_id'] ?? 0),
    'facility_id' => (int) ($_POST['facility_id'] ?? 0) ?: null,
    'floor'       => (int) ($_POST['floor'] ?? 0),
    'room'        => trim($_POST['room'] ?? ''),
    'priority'    => $_POST['priority'] ?? 'sedang',
    'description' => trim($_POST['description'] ?? ''),
];
$errors = [];

if (mb_strlen($data['title']) < 5 || mb_strlen($data['title']) > 150) $errors['title'] = __('title_length');
if (mb_strlen($data['description']) < 10) $errors['description'] = __('description_min');
if ($data['room'] === '') $errors['room'] = __('field_required');
if (!in_array($data['priority'], PRIORITIES, true)) $errors['priority'] = __('field_required');

$stmt = db()->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
$stmt->execute([$data['category_id']]);
if (!$stmt->fetchColumn()) $errors['category_id'] = __('field_required');

$stmt = db()->prepare('SELECT floors FROM buildings WHERE id = ?');
$stmt->execute([$data['building_id']]);
$maxFloor = $stmt->fetchColumn();
if ($maxFloor === false) {
    $errors['building_id'] = __('field_required');
} elseif ($data['floor'] < 1 || $data['floor'] > (int) $maxFloor) {
    $errors['floor'] = __('floor_range', ['max' => $maxFloor]);
}

if ($data['facility_id']) {
    $stmt = db()->prepare('SELECT building_id FROM facilities WHERE id = ?');
    $stmt->execute([$data['facility_id']]);
    $facBuilding = $stmt->fetchColumn();
    if ($facBuilding === false) {
        $data['facility_id'] = null;
    } elseif ((int) $facBuilding !== $data['building_id']) {
        $errors['facility_id'] = __('facility_building_mismatch');
    }
}
