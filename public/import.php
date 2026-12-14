<?php
// Upload a CSV of orders. The file is read from PHP's temporary folder and never saved.
require __DIR__ . '/../src/bootstrap.php';
$user = require_role('courier');

const MAX_BYTES = 100 * 1024;
const MAX_ROWS = 500;
$problems = [];

if (is_post()) {
    require_post_with_csrf();
    $file = $_FILES['csv'] ?? null;
    $rows = [];

    if (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        $problems[] = 'Choose a CSV file to upload.';
    } elseif ($file['size'] > MAX_BYTES || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {
        $problems[] = 'The file must be a .csv of at most 100 KB.';
    } else {
        $handle = fopen($file['tmp_name'], 'r');
        $header = fgetcsv($handle, null, ',', '"', '') ?: [];
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0] ?? ''); // Excel byte-order mark
        if (array_slice($header, 0, 8) !== ['platform', 'delivered_at', 'duration_min', 'distance_km', 'area', 'base_pay', 'bonus', 'tip']) {
            $problems[] = 'The first line must be the column names shown below.';
        } else {
            $platformIds = array_change_key_case(array_column(platforms(), 'id', 'name'));
            for ($line = 2; ($cells = fgetcsv($handle, null, ',', '"', '')) !== false; $line++) {
                if ($cells === [null]) {
                    continue; // empty line
                }
                if (count($rows) >= MAX_ROWS) {
                    $problems[] = 'At most ' . MAX_ROWS . ' orders per file.';
                    break;
                }
                $cells = array_pad($cells, 8, '');
                $data = array_combine(ORDER_FIELDS, array_map('trim', array_slice($cells, 0, 8)));
                $data['platform_id'] = (string) ($platformIds[strtolower($data['platform_id'])] ?? '');
                $data['delivered_at'] = str_replace(' ', 'T', $data['delivered_at']);
                $errors = mb_check_encoding($data['area'], 'UTF-8') ? validate_order($data) : ['area' => 'not UTF-8'];
                if ($errors) {
                    $problems[] = "Line $line: check " . implode(', ', array_keys($errors)) . '.';
                } else {
                    $rows[] = $data;
                }
                if (count($problems) >= 10) {
                    break;
                }
            }
        }
        fclose($handle);
    }

    if (!$problems && $rows) {
        db()->beginTransaction(); // all rows or none
        foreach ($rows as $data) {
            save_order($data, (int) $user['id']);
        }
        db()->commit();
        flash(count($rows) . ' orders imported.');
        redirect('orders.php');
    }
    if (!$problems) {
        $problems[] = 'The file has no orders.';
    }
}

render_header('Import orders', 'orders');
?>
<section class="section">
    <div class="container narrow">
        <h1>Import orders</h1>
        <?php if ($problems): ?>
            <div class="flash flash-error" role="alert">
                <p>Nothing was imported.</p>
                <ul><?php foreach ($problems as $problem): ?><li><?= e($problem) ?></li><?php endforeach ?></ul>
            </div>
        <?php endif ?>
        <p>First line of the file:</p>
        <p><code>platform,delivered_at,duration_min,distance_km,area,base_pay,bonus,tip</code></p>
        <p>Example row:</p>
        <p><code>Wolt,2026-12-07 18:30,22,3.4,Centras,3.20,0,1.00</code></p>
        <form method="post" enctype="multipart/form-data" class="form">
            <?= csrf_field() ?>
            <div class="field">
                <label for="csv">CSV file (max 100 KB)</label>
                <input type="file" id="csv" name="csv" accept=".csv" required>
            </div>
            <button class="btn" type="submit">Import</button>
            <a href="orders.php">Cancel</a>
        </form>
    </div>
</section>
<?php render_footer(); ?>
