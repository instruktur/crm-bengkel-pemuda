<?php
/**
 * @var int $tahun
 * @var int $bulan
 * @var string $bulanNama
 * @var array|null $target
 */
function val(string $field, $target, $default = ''): string
{
    return old($field, $target[$field] ?? $default);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Target KPI <?= esc($bulanNama) ?> <?= esc($tahun) ?> - CRM Bengkel</title>
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; max-width: 520px; margin: 0 auto; padding: 0 16px 40px; }
        .topnav { display: flex; justify-content: space-between; font-size: 0.85rem; margin: 16px 0 20px; }
        .topnav a { margin-left: 12px; }
        h1 { font-size: 1.3rem; margin-bottom: 4px; }
        .subtitle { color: #666; font-size: 0.85rem; margin-top: 0; }
        fieldset { border: 1px solid #ddd; border-radius: 6px; margin-top: 18px; padding: 4px 14px 14px; }
        legend { font-weight: 700; font-size: 0.85rem; padding: 0 6px; }
        label { display: block; margin-top: 12px; font-weight: 600; font-size: 0.85rem; }
        input { width: 100%; padding: 7px; margin-top: 4px; box-sizing: border-box; }
        .hint { color: #777; font-size: 0.76rem; margin-top: 3px; }
        button { margin-top: 22px; padding: 9px 20px; }
        a.cancel { margin-left: 12px; font-size: 0.88rem; }
    </style>
</head>
<body>
    <div class="topnav">
        <strong>CRM Bengkel</strong>
        <span>
            <a href="<?= site_url('dashboard/wip-aging') ?>">Dashboard</a>
            <a href="<?= site_url('kpi-targets') ?>">Target KPI</a>
            <a href="<?= site_url('logout') ?>">Logout</a>
        </span>
    </div>

    <h1>Target KPI — <?= esc($bulanNama) ?> <?= esc($tahun) ?></h1>
    <p class="subtitle">Isi target besaran (total bengkel). Target per SA/mekanik dihitung otomatis di dashboard (besaran ÷ jumlah SA).</p>

    <form action="<?= site_url('kpi-targets/' . $tahun . '/' . $bulan) ?>" method="post">
        <?= csrf_field() ?>

        <fieldset>
            <legend>Dasar</legend>
            <label for="jumlah_sa">Jumlah SA</label>
            <input type="number" name="jumlah_sa" id="jumlah_sa" value="<?= esc(val('jumlah_sa', $target, 0)) ?>" min="0" required>

            <label for="hari_kerja">Hari Kerja</label>
            <input type="number" step="0.5" name="hari_kerja" id="hari_kerja" value="<?= esc(val('hari_kerja', $target, 0)) ?>" min="0" required>
            <p class="hint">Dipakai untuk Jam Tersedia mekanik = Hari Kerja × 7,25 jam.</p>
        </fieldset>

        <fieldset>
            <legend>KPI SA — Unit Entry</legend>
            <label for="target_unit_entry">Target Unit Entry</label>
            <input type="number" step="1" name="target_unit_entry" id="target_unit_entry" value="<?= esc(val('target_unit_entry', $target, 0)) ?>" min="0">

            <label for="target_cpus">Target CPUS</label>
            <input type="number" step="1" name="target_cpus" id="target_cpus" value="<?= esc(val('target_cpus', $target, 0)) ?>" min="0">

            <label for="target_non_cpus">Target NON CPUS</label>
            <input type="number" step="1" name="target_non_cpus" id="target_non_cpus" value="<?= esc(val('target_non_cpus', $target, 0)) ?>" min="0">

            <label for="target_rtj">Target RTJ</label>
            <input type="number" step="1" name="target_rtj" id="target_rtj" value="<?= esc(val('target_rtj', $target, 0)) ?>" min="0">
        </fieldset>

        <fieldset>
            <legend>KPI SA — Revenue</legend>
            <label for="target_jasa">Target Jasa (Rp)</label>
            <input type="number" step="1" name="target_jasa" id="target_jasa" value="<?= esc(val('target_jasa', $target, 0)) ?>" min="0">

            <label for="target_genuine">Target Part Genuine (Rp)</label>
            <input type="number" step="1" name="target_genuine" id="target_genuine" value="<?= esc(val('target_genuine', $target, 0)) ?>" min="0">

            <label for="target_non_genuine">Target Part Non-Genuine (Rp)</label>
            <input type="number" step="1" name="target_non_genuine" id="target_non_genuine" value="<?= esc(val('target_non_genuine', $target, 0)) ?>" min="0">

            <label for="target_sublet">Target Sublet (Rp)</label>
            <input type="number" step="1" name="target_sublet" id="target_sublet" value="<?= esc(val('target_sublet', $target, 0)) ?>" min="0">

            <label for="target_revenue">Target Revenue Total (Rp)</label>
            <input type="number" step="1" name="target_revenue" id="target_revenue" value="<?= esc(val('target_revenue', $target, 0)) ?>" min="0">
        </fieldset>

        <button type="submit">Simpan</button>
        <a class="cancel" href="<?= site_url('kpi-targets?tahun=' . $tahun) ?>">Batal</a>
    </form>
</body>
</html>
