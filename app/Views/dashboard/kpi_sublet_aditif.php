<?php
/**
 * @var string $tab
 * @var string|null $period            present only when $tab is 'sublet'
 * @var string[] $availablePeriods     present only when $tab is 'sublet'
 * @var string|null $supplierCode      present only when $tab is 'sublet'
 * @var array $availableSuppliers      present only when $tab is 'sublet'
 * @var array $items                   present only when $tab is 'sublet'
 * @var string[] $saCodes              present only when $tab is 'sublet'
 * @var array<string,float> $saTotals  present only when $tab is 'sublet'
 * @var float $grandTotal              present only when $tab is 'sublet'
 * @var float $unmapped                present only when $tab is 'sublet'
 */
function angka(float $v): string
{
    return number_format($v, 0, ',', '.');
}

$tabs = [
    'sublet' => 'Sublet',
    'aditif' => 'Aditif',
];

function tabUrl(string $tab, ?string $period = null, ?string $supplier = null): string
{
    $url = site_url('dashboard/kpi-sublet-aditif') . '?tab=' . urlencode($tab);
    if ($period !== null) {
        $url .= '&period=' . urlencode($period);
    }
    if ($supplier !== null) {
        $url .= '&supplier=' . urlencode($supplier);
    }

    return $url;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>KPI Sublet & Aditif - CRM Bengkel</title>
    <style>
        .viz-root {
            color-scheme: light;
            display: flex; min-height: 100vh;
            --page:           #f9f9f7;
            --surface:        #fcfcfb;
            --text-primary:   #0b0b0b;
            --text-secondary: #52514e;
            --text-muted:     #898781;
            --gridline:       #e1e0d9;
            --border:         rgba(11,11,11,0.10);
            --status-good:     #0ca30c;
            --status-warning:  #fab219;
            --status-serious:  #ec835a;
            --status-critical: #d03b3b;
            --status-muted:    #898781;
        }
        @media (prefers-color-scheme: dark) {
            :root:where(:not([data-theme="light"])) .viz-root {
                color-scheme: dark;
                --page: #0d0d0d; --surface: #1a1a19; --text-primary: #ffffff;
                --text-secondary: #c3c2b7; --text-muted: #898781;
                --gridline: #2c2c2a; --border: rgba(255,255,255,0.10);
            }
        }
        :root[data-theme="dark"] .viz-root {
            color-scheme: dark;
            --page: #0d0d0d; --surface: #1a1a19; --text-primary: #ffffff;
            --text-secondary: #c3c2b7; --text-muted: #898781;
            --gridline: #2c2c2a; --border: rgba(255,255,255,0.10);
        }

        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: var(--page); color: var(--text-primary); }
        .wrap { flex: 1; min-width: 0; max-width: 1180px; margin: 0 auto; padding: 32px 20px 64px; }
        h1 { font-size: 1.5rem; margin: 0 0 4px; }
        .subtitle, .section-sub { color: var(--text-secondary); font-size: 0.88rem; margin: 0 0 16px; }

        .tabs { display: flex; gap: 4px; border-bottom: 1px solid var(--border); margin: 4px 0 20px; flex-wrap: wrap; }
        .tab-link { padding: 8px 14px; font-size: 0.86rem; color: var(--text-secondary); text-decoration: none; border-bottom: 2px solid transparent; }
        .tab-link:hover { color: var(--text-primary); }
        .tab-link.active { color: var(--text-primary); font-weight: 600; border-bottom-color: var(--text-primary); }

        .placeholder { background: var(--surface); border: 1px dashed var(--border); border-radius: 8px; padding: 40px 20px; text-align: center; color: var(--text-muted); font-size: 0.9rem; }

        .filter-form { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; margin-bottom: 20px; }
        .filter-form label { font-size: 0.86rem; color: var(--text-secondary); margin-right: 6px; }
        .filter-form select { padding: 6px 10px; font-size: 0.86rem; }

        table { width: 100%; border-collapse: collapse; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; overflow: hidden; font-size: 0.84rem; }
        th, td { padding: 7px 10px; text-align: right; border-bottom: 1px solid var(--gridline); font-variant-numeric: tabular-nums; white-space: nowrap; }
        th:nth-child(-n+3), td:nth-child(-n+3) { text-align: left; font-variant-numeric: normal; }
        thead th { color: var(--text-secondary); font-weight: 600; font-size: 0.74rem; text-transform: uppercase; letter-spacing: 0.02em; border-bottom: 1px solid var(--border); }
        tbody tr:last-child td { border-bottom: none; }
        tfoot td { font-weight: 700; border-top: 1px solid var(--border); border-bottom: none; }
        .table-wrap { overflow-x: auto; border-radius: 8px; margin-bottom: 8px; }

        .col-target { color: var(--text-muted); }
        .col-total { font-weight: 700; }
        .over-target { color: #fff; background: var(--status-serious); border-radius: 4px; }
        .unmapped-note { color: var(--text-muted); font-size: 0.78rem; margin-top: 8px; }
        .meta { color: var(--text-muted); font-size: 0.78rem; margin-top: 28px; }

        table.sortable thead th { cursor: pointer; user-select: none; }
        table.sortable thead th:hover { color: var(--text-primary); }
        table.sortable thead th .sort-arrow { display: inline-block; width: 0.9em; opacity: 0.4; }
        table.sortable thead th.sort-asc .sort-arrow, table.sortable thead th.sort-desc .sort-arrow { opacity: 1; }
        table.sortable thead th.sort-asc .sort-arrow::after { content: '▲'; }
        table.sortable thead th.sort-desc .sort-arrow::after { content: '▼'; }
    </style>
</head>
<body>
<div class="viz-root">
    <?= view('partials/sidebar', ['active' => 'kpi-sublet-aditif']) ?>
    <div class="wrap">
        <h1>KPI Sublet &amp; Aditif</h1>
        <p class="subtitle">Target pekerjaan sublet per supplier, qty per SA. Kelola target di Setting &rarr; Target Pekerjaan Sublet.</p>

        <div class="tabs">
            <?php foreach ($tabs as $key => $label): ?>
                <a href="<?= tabUrl($key, $period ?? null, $supplierCode ?? null) ?>" class="tab-link<?= $tab === $key ? ' active' : '' ?>"><?= esc($label) ?></a>
            <?php endforeach; ?>
        </div>

        <?php if ($tab === 'sublet'): ?>

            <?php if ($period === null): ?>
                <div class="placeholder">Belum ada data sublet (inf).</div>
            <?php else: ?>
                <form class="filter-form" method="get" action="<?= site_url('dashboard/kpi-sublet-aditif') ?>">
                    <input type="hidden" name="tab" value="sublet">
                    <span>
                        <label for="supplier">Supplier:</label>
                        <select name="supplier" id="supplier" onchange="this.form.submit()">
                            <?php foreach ($availableSuppliers as $s): ?>
                                <option value="<?= esc($s['supplier_code']) ?>" <?= $s['supplier_code'] === $supplierCode ? 'selected' : '' ?>><?= esc($s['nama_supplier']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </span>
                    <span>
                        <label for="period">Periode:</label>
                        <select name="period" id="period" onchange="this.form.submit()">
                            <?php foreach ($availablePeriods as $p): ?>
                                <option value="<?= esc($p) ?>" <?= $p === $period ? 'selected' : '' ?>><?= esc($p) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </span>
                </form>

                <?php if (empty($items)): ?>
                    <div class="placeholder">Tidak ada pekerjaan tercatat untuk supplier ini.</div>
                <?php else: ?>
                    <div class="table-wrap">
                    <table class="sortable" id="table-sublet-matrix">
                        <thead>
                            <tr>
                                <th>No<span class="sort-arrow"></span></th>
                                <th>Kode<span class="sort-arrow"></span></th>
                                <th>Pekerjaan<span class="sort-arrow"></span></th>
                                <th>TGT<span class="sort-arrow"></span></th>
                                <?php foreach ($saCodes as $saCode): ?>
                                    <th><?= esc($saCode) ?><span class="sort-arrow"></span></th>
                                <?php endforeach; ?>
                                <th>SUM<span class="sort-arrow"></span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($items as $kode => $item):
                                $isOver = $item['target'] !== null && $item['total'] > $item['target'];
                            ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= esc($kode) ?></td>
                                    <td><?= esc($item['pekerjaan']) ?></td>
                                    <td class="col-target" data-sort="<?= $item['target'] ?? -1 ?>"><?= $item['target'] !== null ? angka((float) $item['target']) : '∞' ?></td>
                                    <?php foreach ($saCodes as $saCode):
                                        $qty = $item['bySa'][$saCode] ?? 0;
                                    ?>
                                        <td data-sort="<?= $qty ?>"><?= $qty > 0 ? angka($qty) : '' ?></td>
                                    <?php endforeach; ?>
                                    <td class="col-total<?= $isOver ? ' over-target' : '' ?>" data-sort="<?= $item['total'] ?>"><?= angka($item['total']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4">Total</td>
                                <?php foreach ($saCodes as $saCode): ?>
                                    <td><?= angka($saTotals[$saCode] ?? 0) ?></td>
                                <?php endforeach; ?>
                                <td><?= angka($grandTotal) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                    <?php if ($unmapped > 0): ?>
                        <p class="unmapped-note">Tidak teratribusi ke SA manapun (WO tidak ditemukan di data uein): <?= angka($unmapped) ?> qty.</p>
                    <?php endif; ?>
                    <p class="unmapped-note">Sel SUM disorot jika qty melebihi TGT bulan ini (TGT kosong/∞ = tak terbatas, tidak pernah disorot).</p>
                <?php endif; ?>

                <p class="meta">Periode: <?= esc($period) ?> — Supplier: <?= esc($supplierCode) ?></p>
            <?php endif; ?>

        <?php else: ?>
            <div class="placeholder">Konten Aditif belum dibangun.</div>
        <?php endif; ?>
    </div>
</div>
<script>
(function () {
    function cellValue(cell) {
        if (cell.dataset.sort !== undefined) {
            return { num: parseFloat(cell.dataset.sort), text: null };
        }
        return { num: null, text: cell.textContent.trim().toLowerCase() };
    }

    function sortTable(table, colIdx, th) {
        var tbody = table.querySelector('tbody');
        var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
        var dir = th.classList.contains('sort-asc') ? 'desc' : 'asc';

        table.querySelectorAll('thead th').forEach(function (h) {
            h.classList.remove('sort-asc', 'sort-desc');
        });
        th.classList.add(dir === 'asc' ? 'sort-asc' : 'sort-desc');

        rows.sort(function (a, b) {
            var va = cellValue(a.children[colIdx]);
            var vb = cellValue(b.children[colIdx]);
            var cmp;
            if (va.num !== null && vb.num !== null) {
                cmp = va.num - vb.num;
            } else {
                cmp = String(va.text).localeCompare(String(vb.text));
            }
            return dir === 'asc' ? cmp : -cmp;
        });

        rows.forEach(function (r) { tbody.appendChild(r); });
    }

    document.querySelectorAll('table.sortable').forEach(function (table) {
        table.querySelectorAll('thead th').forEach(function (th, idx) {
            th.addEventListener('click', function () { sortTable(table, idx, th); });
        });
    });
})();
</script>
</body>
</html>
