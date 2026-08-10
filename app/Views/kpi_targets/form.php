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
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; margin: 0; display: flex; min-height: 100vh; }
        .wrap { flex: 1; min-width: 0; max-width: 520px; margin: 0 auto; padding: 16px 16px 40px; }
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
    <?= view('partials/sidebar', ['active' => 'kpi-targets']) ?>
    <div class="wrap">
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
            <legend>KPI Unit — NON CPUS</legend>
            <label for="target_pds">Target PDS</label>
            <input type="number" step="1" name="target_pds" id="target_pds" value="<?= esc(val('target_pds', $target, 0)) ?>" min="0">

            <label for="target_sbi">Target SBI</label>
            <input type="number" step="1" name="target_sbi" id="target_sbi" value="<?= esc(val('target_sbi', $target, 0)) ?>" min="0">

            <label for="target_twc">Target TWC</label>
            <input type="number" step="1" name="target_twc" id="target_twc" value="<?= esc(val('target_twc', $target, 0)) ?>" min="0">

            <p class="hint">NON CPUS = PDS + SBI + TWC (otomatis) = <strong id="calc-non-cpus">0</strong></p>
        </fieldset>

        <fieldset>
            <legend>KPI Unit — CPUS</legend>
            <label for="target_sbe">Target SBE</label>
            <input type="number" step="1" name="target_sbe" id="target_sbe" value="<?= esc(val('target_sbe', $target, 0)) ?>" min="0">

            <label for="target_cpus">Target CPUS</label>
            <input type="number" step="1" name="target_cpus" id="target_cpus" value="<?= esc(val('target_cpus', $target, 0)) ?>" min="0">

            <label for="pct_grp">% GRP (dari sisa CPUS − SBE)</label>
            <input type="number" step="0.01" name="pct_grp" id="pct_grp" value="<?= esc(val('pct_grp', $target, 98)) ?>" min="0" max="100">

            <label for="pct_lub">% LUB (dari sisa CPUS − SBE)</label>
            <input type="number" step="0.01" name="pct_lub" id="pct_lub" value="<?= esc(val('pct_lub', $target, 2)) ?>" min="0" max="100">

            <p class="hint">GRP = (CPUS − SBE) × %GRP = <strong id="calc-grp">0</strong>. LUB = (CPUS − SBE) × %LUB = <strong id="calc-lub">0</strong>.</p>
        </fieldset>

        <fieldset>
            <legend>KPI Unit — Total</legend>
            <p class="hint">Unit Entry = CPUS + NON CPUS (otomatis) = <strong id="calc-unit-entry">0</strong></p>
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

        <fieldset>
            <legend>TMO Sales</legend>
            <label for="target_tmo">Target TMO (Liter)</label>
            <input type="number" step="0.01" name="target_tmo" id="target_tmo" value="<?= esc(val('target_tmo', $target, 0)) ?>" min="0">
        </fieldset>

        <button type="submit">Simpan</button>
        <a class="cancel" href="<?= site_url('kpi-targets?tahun=' . $tahun) ?>">Batal</a>
    </form>
<script>
(function () {
    function num(id) { return parseFloat(document.getElementById(id).value) || 0; }
    function fmt(n) { return new Intl.NumberFormat('id-ID').format(Math.round(n)); }

    function recalc() {
        var pds = num('target_pds'), sbi = num('target_sbi'), twc = num('target_twc');
        var sbe = num('target_sbe'), cpus = num('target_cpus');
        var pctGrp = num('pct_grp'), pctLub = num('pct_lub');

        var nonCpus = pds + sbi + twc;
        var sisa = cpus - sbe;
        var grp = sisa * pctGrp / 100;
        var lub = sisa * pctLub / 100;
        var unitEntry = cpus + nonCpus;

        document.getElementById('calc-non-cpus').textContent = fmt(nonCpus);
        document.getElementById('calc-grp').textContent = fmt(grp);
        document.getElementById('calc-lub').textContent = fmt(lub);
        document.getElementById('calc-unit-entry').textContent = fmt(unitEntry);
    }

    ['target_pds', 'target_sbi', 'target_twc', 'target_sbe', 'target_cpus', 'pct_grp', 'pct_lub'].forEach(function (id) {
        document.getElementById(id).addEventListener('input', recalc);
    });
    recalc();
})();
</script>
    </div>
</body>
</html>
