<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - CRM Bengkel</title>
    <style>
        body {
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            display: flex; align-items: center; justify-content: center;
            min-height: 100vh; margin: 0; background: #f9f9f7;
        }
        .card {
            width: 100%; max-width: 340px; padding: 28px;
            background: #fcfcfb; border: 1px solid rgba(11,11,11,0.10); border-radius: 10px;
        }
        h1 { font-size: 1.2rem; margin: 0 0 20px; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-top: 14px; }
        input { width: 100%; padding: 8px; margin-top: 4px; box-sizing: border-box; }
        button { width: 100%; margin-top: 20px; padding: 9px; }
        .msg { padding: 9px; margin-bottom: 14px; border-radius: 4px; font-size: 0.85rem; }
        .msg-error { background: #f8d7da; color: #721c24; }
        .msg-success { background: #d4edda; color: #155724; }
    </style>
</head>
<body>
    <div class="card">
        <h1>CRM Bengkel — Login</h1>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="msg msg-error"><?= esc(session()->getFlashdata('error')) ?></div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('success')): ?>
            <div class="msg msg-success"><?= esc(session()->getFlashdata('success')) ?></div>
        <?php endif; ?>

        <form action="<?= site_url('login') ?>" method="post">
            <?= csrf_field() ?>
            <label for="email">Email</label>
            <input type="email" name="email" id="email" value="<?= esc(old('email')) ?>" required autofocus>

            <label for="password">Password</label>
            <input type="password" name="password" id="password" required>

            <button type="submit">Login</button>
        </form>
    </div>
</body>
</html>
