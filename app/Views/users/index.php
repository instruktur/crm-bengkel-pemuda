<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kelola User - CRM Bengkel</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; max-width: 780px; margin: 0 auto; padding: 0 16px 40px; }
        .topnav { display: flex; justify-content: space-between; font-size: 0.85rem; margin: 16px 0 20px; }
        .topnav a { margin-left: 12px; }
        h1 { font-size: 1.4rem; }
        .msg { padding: 10px; margin-bottom: 16px; border-radius: 4px; font-size: 0.88rem; }
        .msg-success { background: #d4edda; color: #155724; }
        .msg-error { background: #f8d7da; color: #721c24; }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        th, td { padding: 8px 10px; text-align: left; border-bottom: 1px solid #ddd; }
        .badge { display: inline-block; padding: 1px 8px; border-radius: 8px; font-size: 0.76rem; font-weight: 700; color: #fff; }
        .badge-admin { background: #2a78d6; }
        .badge-viewer { background: #898781; }
        .badge-active { background: #0ca30c; }
        .badge-inactive { background: #d03b3b; }
        .actions a, .actions button { font-size: 0.82rem; margin-right: 8px; }
        .actions button { background: none; border: none; color: #d03b3b; cursor: pointer; padding: 0; text-decoration: underline; font: inherit; }
        .add-btn { display: inline-block; margin-bottom: 16px; padding: 8px 16px; text-decoration: none; border: 1px solid #ccc; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="topnav">
        <strong>CRM Bengkel</strong>
        <span>
            <?= esc(session()->get('name')) ?> (<?= esc(session()->get('role')) ?>)
            <a href="<?= site_url('dashboard/wip-aging') ?>">Dashboard</a>
            <a href="<?= site_url('import') ?>">Import Data</a>
            <a href="<?= site_url('users') ?>">Kelola User</a>
            <a href="<?= site_url('kpi-targets') ?>">Target KPI</a>
            <a href="<?= site_url('logout') ?>">Logout</a>
        </span>
    </div>

    <h1>Kelola User</h1>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="msg msg-success"><?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="msg msg-error"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <a class="add-btn" href="<?= site_url('users/create') ?>">+ Tambah User</a>

    <table>
        <thead>
            <tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
                <tr>
                    <td><?= esc($user['name']) ?></td>
                    <td><?= esc($user['email']) ?></td>
                    <td><span class="badge badge-<?= $user['role'] ?>"><?= esc($user['role']) ?></span></td>
                    <td><span class="badge badge-<?= $user['active'] ? 'active' : 'inactive' ?>"><?= $user['active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
                    <td class="actions">
                        <a href="<?= site_url('users/' . $user['id'] . '/edit') ?>">Edit</a>
                        <?php if ((int) $user['id'] !== (int) session()->get('userId')): ?>
                            <form action="<?= site_url('users/' . $user['id'] . '/toggle-active') ?>" method="post" style="display:inline">
                                <?= csrf_field() ?>
                                <button type="submit" onclick="return confirm('<?= $user['active'] ? 'Nonaktifkan' : 'Aktifkan' ?> user <?= esc($user['name']) ?>?')">
                                    <?= $user['active'] ? 'Nonaktifkan' : 'Aktifkan' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
