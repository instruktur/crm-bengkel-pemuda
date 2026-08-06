<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Import Data - CRM Bengkel</title>
    <style>
        body { font-family: sans-serif; margin: 0; display: flex; min-height: 100vh; }
        .wrap { flex: 1; min-width: 0; max-width: 640px; margin: 40px auto; padding: 0 16px; }
        label { display: block; margin-top: 12px; font-weight: bold; }
        select, input[type=file] { width: 100%; padding: 6px; margin-top: 4px; }
        button { margin-top: 16px; padding: 8px 20px; }
        .msg { padding: 10px; margin-bottom: 16px; border-radius: 4px; }
        .msg-success { background: #d4edda; color: #155724; }
        .msg-error { background: #f8d7da; color: #721c24; }
        pre { background: #f4f4f4; padding: 10px; }
    </style>
</head>
<body>
    <?= view('partials/sidebar', ['active' => 'import']) ?>
    <div class="wrap">
    <h1>Import Data</h1>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="msg msg-success"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="msg msg-error"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <?php if ($result = session()->getFlashdata('result')): ?>
        <pre><?= esc(print_r($result, true)) ?></pre>
    <?php endif; ?>

    <form action="<?= site_url('import/upload') ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <label for="jenis">Jenis File</label>
        <select name="jenis" id="jenis" required>
            <?php foreach ($jenisList as $jenis): ?>
                <option value="<?= esc($jenis) ?>">6L <?= esc($jenis) ?>.xlsx</option>
            <?php endforeach; ?>
        </select>

        <label for="file">File (.xlsx)</label>
        <input type="file" name="file" id="file" accept=".xlsx" required>

        <button type="submit">Upload &amp; Import</button>
    </form>
    </div>
</body>
</html>
