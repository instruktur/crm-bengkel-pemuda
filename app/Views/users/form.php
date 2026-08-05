<?php
/** @var array|null $user */
$isEdit = $user !== null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEdit ? 'Edit User' : 'Tambah User' ?> - CRM Bengkel</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; max-width: 460px; margin: 0 auto; padding: 0 16px 40px; }
        .topnav { display: flex; justify-content: space-between; font-size: 0.85rem; margin: 16px 0 20px; }
        .topnav a { margin-left: 12px; }
        h1 { font-size: 1.3rem; }
        .msg { padding: 10px; margin-bottom: 16px; border-radius: 4px; font-size: 0.88rem; }
        .msg-error { background: #f8d7da; color: #721c24; }
        label { display: block; margin-top: 14px; font-weight: 600; font-size: 0.88rem; }
        input, select { width: 100%; padding: 7px; margin-top: 4px; box-sizing: border-box; }
        .hint { color: #777; font-size: 0.78rem; margin-top: 3px; }
        button { margin-top: 20px; padding: 9px 20px; }
        a.cancel { margin-left: 12px; font-size: 0.88rem; }
    </style>
</head>
<body>
    <div class="topnav">
        <strong>CRM Bengkel</strong>
        <span>
            <a href="<?= site_url('dashboard/wip-aging') ?>">Dashboard</a>
            <a href="<?= site_url('users') ?>">Kelola User</a>
            <a href="<?= site_url('logout') ?>">Logout</a>
        </span>
    </div>

    <h1><?= $isEdit ? 'Edit User' : 'Tambah User' ?></h1>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="msg msg-error"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if ($errors = session()->getFlashdata('errors')): ?>
        <div class="msg msg-error"><?php foreach ($errors as $e) echo esc($e) . '<br>'; ?></div>
    <?php endif; ?>

    <form action="<?= $isEdit ? site_url('users/' . $user['id']) : site_url('users') ?>" method="post">
        <?= csrf_field() ?>

        <label for="name">Nama</label>
        <input type="text" name="name" id="name" value="<?= esc(old('name', $user['name'] ?? '')) ?>" required>

        <label for="email">Email</label>
        <input type="email" name="email" id="email" value="<?= esc(old('email', $user['email'] ?? '')) ?>" required>

        <label for="role">Role</label>
        <select name="role" id="role" required <?= $isEdit && (int) $user['id'] === (int) session()->get('userId') ? 'disabled' : '' ?>>
            <?php $currentRole = old('role', $user['role'] ?? 'viewer'); ?>
            <option value="viewer" <?= $currentRole === 'viewer' ? 'selected' : '' ?>>Viewer</option>
            <option value="admin" <?= $currentRole === 'admin' ? 'selected' : '' ?>>Admin</option>
        </select>
        <?php if ($isEdit && (int) $user['id'] === (int) session()->get('userId')): ?>
            <input type="hidden" name="role" value="<?= esc($user['role']) ?>">
            <p class="hint">Tidak bisa mengubah role akun sendiri.</p>
        <?php endif; ?>

        <label for="password">Password<?= $isEdit ? ' (kosongkan jika tidak ingin diubah)' : '' ?></label>
        <input type="password" name="password" id="password" minlength="8" <?= $isEdit ? '' : 'required' ?>>
        <p class="hint">Minimal 8 karakter.</p>

        <button type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Buat User' ?></button>
        <a class="cancel" href="<?= site_url('users') ?>">Batal</a>
    </form>
</body>
</html>
