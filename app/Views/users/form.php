<?php
/** @var array|null $user */
/** @var array $allowedKeys */
use App\Libraries\MenuRegistry;

$isEdit = $user !== null;
$checkedKeys = old('menu_keys', $allowedKeys);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $isEdit ? 'Edit User' : 'Tambah User' ?> - CRM Bengkel</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; margin: 0; display: flex; min-height: 100vh; }
        .wrap { flex: 1; min-width: 0; max-width: 640px; margin: 0 auto; padding: 16px 16px 40px; }
        h1 { font-size: 1.3rem; }
        .msg { padding: 10px; margin-bottom: 16px; border-radius: 4px; font-size: 0.88rem; }
        .msg-error { background: #f8d7da; color: #721c24; }
        label { display: block; margin-top: 14px; font-weight: 600; font-size: 0.88rem; }
        input, select { width: 100%; padding: 7px; margin-top: 4px; box-sizing: border-box; }
        .hint { color: #777; font-size: 0.78rem; margin-top: 3px; }
        button { margin-top: 20px; padding: 9px 20px; }
        a.cancel { margin-left: 12px; font-size: 0.88rem; }
        .menu-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-top: 8px; padding: 12px; border: 1px solid #ddd; border-radius: 6px; }
        .menu-grid-group h4 { margin: 0 0 6px; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.02em; color: #777; }
        .menu-grid-group label { display: flex; align-items: center; gap: 6px; font-weight: 400; margin-top: 6px; font-size: 0.88rem; }
        .menu-grid-group input[type=checkbox] { width: auto; margin: 0; }
    </style>
</head>
<body>
    <?= view('partials/sidebar', ['active' => 'users']) ?>
    <div class="wrap">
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

        <label>Menu Laporan yang Bisa Diakses</label>
        <p class="hint">Berlaku untuk role Viewer saja — Admin selalu bisa akses semua menu. Ini hanya menyembunyikan link di sidebar, bukan pengaman akses langsung lewat URL.</p>
        <div class="menu-grid">
            <?php foreach (MenuRegistry::REPORT_MENUS as $groupLabel => $items): ?>
                <div class="menu-grid-group">
                    <h4><?= esc($groupLabel) ?></h4>
                    <?php foreach ($items as [$key, $label, $path]): ?>
                        <label>
                            <input type="checkbox" name="menu_keys[]" value="<?= esc($key) ?>" <?= in_array($key, $checkedKeys, true) ? 'checked' : '' ?>>
                            <?= esc($label) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <label for="password">Password<?= $isEdit ? ' (kosongkan jika tidak ingin diubah)' : '' ?></label>
        <input type="password" name="password" id="password" minlength="8" <?= $isEdit ? '' : 'required' ?>>
        <p class="hint">Minimal 8 karakter.</p>

        <button type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Buat User' ?></button>
        <a class="cancel" href="<?= site_url('users') ?>">Batal</a>
    </form>
    </div>
</body>
</html>
