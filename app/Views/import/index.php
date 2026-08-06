<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Import Data - CRM Bengkel</title>
    <style>
        body { font-family: sans-serif; max-width: 640px; margin: 40px auto; padding: 0 16px; }
        label { display: block; margin-top: 12px; font-weight: bold; }
        select, input[type=file] { width: 100%; padding: 6px; margin-top: 4px; }
        button { margin-top: 16px; padding: 8px 20px; }
        .msg { padding: 10px; margin-bottom: 16px; border-radius: 4px; }
        .msg-success { background: #d4edda; color: #155724; }
        .msg-error { background: #f8d7da; color: #721c24; }
        pre { background: #f4f4f4; padding: 10px; }
        .topnav { display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 20px; }
        .topnav a { margin-left: 12px; }
    </style>
</head>
<body>
    <div class="topnav">
        <strong>CRM Bengkel</strong>
        <span>
            <?= esc(session()->get('name')) ?> (<?= esc(session()->get('role')) ?>)
            <a href="<?= site_url('dashboard/wip-aging') ?>">WIP Aging</a>
            <a href="<?= site_url('dashboard/kpi-sa') ?>">KPI SA</a>
            <a href="<?= site_url('dashboard/kpi-mech') ?>">KPI Mekanik</a>
            <a href="<?= site_url('dashboard/kpi-journey') ?>">Journey KPI</a>
            <a href="<?= site_url('dashboard/nba-nbo') ?>">NBA/NBO</a>
            <a href="<?= site_url('dashboard/sublet') ?>">Sublet</a>
            <a href="<?= site_url('dashboard/parts') ?>">Parts</a>
            <a href="<?= site_url('users') ?>">Kelola User</a>
            <a href="<?= site_url('kpi-targets') ?>">Target KPI</a>
            <a href="<?= site_url('logout') ?>">Logout</a>
        </span>
    </div>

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
</body>
</html>
