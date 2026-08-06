<?php
/**
 * @var array $rows
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Target Pekerjaan Sublet - CRM Bengkel</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; margin: 0; display: flex; min-height: 100vh; }
        .wrap { flex: 1; min-width: 0; max-width: 900px; margin: 0 auto; padding: 16px 16px 40px; }
        h1 { font-size: 1.4rem; }
        .subtitle { color: #666; font-size: 0.88rem; margin-top: -8px; }
        .msg { padding: 10px; margin-bottom: 16px; border-radius: 4px; font-size: 0.88rem; }
        .msg-success { background: #d4edda; color: #155724; }
        .msg-error { background: #f8d7da; color: #721c24; }
        table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
        th, td { padding: 8px 10px; text-align: left; border-bottom: 1px solid #ddd; }
        td.num, th.num { text-align: right; }
        .badge-inf { color: #999; font-style: italic; }
    </style>
</head>
<body>
    <?= view('partials/sidebar', ['active' => 'sublet-job-targets']) ?>
    <div class="wrap">
    <h1>Target Pekerjaan Sublet</h1>
    <p class="subtitle">Target jumlah per jenis pekerjaan (dari data sublet/inf). Kosong = tanpa batas (∞).</p>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="msg msg-success"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="msg msg-error"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Pekerjaan</th>
                <th class="num">Target</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= esc($row['kode_pekerjaan']) ?></td>
                    <td><?= esc($row['pekerjaan']) ?></td>
                    <td class="num"><?= $row['target_qty'] !== null ? esc($row['target_qty']) : '<span class="badge-inf">∞</span>' ?></td>
                    <td><a href="<?= site_url('sublet-job-targets/' . $row['id'] . '/edit') ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</body>
</html>
