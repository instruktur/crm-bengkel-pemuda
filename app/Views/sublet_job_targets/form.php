<?php
/**
 * @var array $row
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Target - CRM Bengkel</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; margin: 0; display: flex; min-height: 100vh; }
        .wrap { flex: 1; min-width: 0; max-width: 460px; margin: 0 auto; padding: 16px 16px 40px; }
        h1 { font-size: 1.3rem; }
        .subtitle { color: #666; font-size: 0.85rem; margin-top: -8px; }
        label { display: block; margin-top: 14px; font-weight: 600; font-size: 0.88rem; }
        input { width: 100%; padding: 7px; margin-top: 4px; box-sizing: border-box; }
        .hint { color: #777; font-size: 0.78rem; margin-top: 3px; }
        button { margin-top: 20px; padding: 9px 20px; }
        a.cancel { margin-left: 12px; font-size: 0.88rem; }
    </style>
</head>
<body>
    <?= view('partials/sidebar', ['active' => 'sublet-job-targets']) ?>
    <div class="wrap">
    <h1>Edit Target</h1>
    <p class="subtitle"><?= esc($row['kode_pekerjaan']) ?> — <?= esc($row['pekerjaan']) ?></p>

    <form action="<?= site_url('sublet-job-targets/' . $row['id']) ?>" method="post">
        <?= csrf_field() ?>

        <label for="target_qty">Target</label>
        <input type="number" name="target_qty" id="target_qty" value="<?= esc(old('target_qty', $row['target_qty'] ?? '')) ?>" min="0" step="1">
        <p class="hint">Kosongkan untuk tanpa batas (∞).</p>

        <button type="submit">Simpan</button>
        <a class="cancel" href="<?= site_url('sublet-job-targets') ?>">Batal</a>
    </form>
    </div>
</body>
</html>
