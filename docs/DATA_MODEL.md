# CRM Bengkel Mobil — Data Model & Business Rules

Dokumen ini adalah backup hasil diskusi perancangan data sebelum implementasi CodeIgniter 4 dimulai. Status: **desain data & business rules (belum coding)**.

## 1. Konteks Bisnis

- Aplikasi CRM untuk **bengkel resmi Toyota/Daihatsu**, dengan **2 lokasi**: bengkel **Induk** dan bengkel **Satelit**.
- Tujuan utama: menghasilkan **NBA (Next Best Action)** dan **NBO (Next Best Offer)** bulanan dari data transaksi historis, untuk mendukung marketing dan mengundang pelanggan servis kembali.
- Selain itu, aplikasi juga menyediakan monitoring operasional: WIP aging, KPI SA, dan KPI Mekanik.
- Sumber data: 7 file Excel (prefix "6L "), diupload manual secara berkala: `wip`, `pdp`, `uein`, `rev`, `inf`, `scc`, `har`.

## 2. Ringkasan Tiap File Sumber

### 2.1 wip.xlsx — Work In Progress (order terbuka)
Kolom: `No, Tanggal, No Polisi, No WO, Customer, No Rangka, Model Kendaraan, SA, Mech, KLP, Pekerjaan`

- `Tanggal` = tanggal order **dibuka**.
- Berisi order yang **masih terbuka** (belum invoice).
- **Order dianggap closed** kalau sudah tidak muncul lagi di upload wip terbaru — tidak ada field status eksplisit.

### 2.2 pdp.xlsx — Potensi Revenue (order terbuka)
Kolom: `No., No. Order, No. Polisi, Nama Customer, SA, Tgl. Pakai, Total Omset, Rasio`

- Join ke `wip` via `No. Order` = `No WO`.
- `Total Omset` = estimasi potensi revenue dari order yang masih terbuka.
- SA di pdp dan wip **konsisten 100%** (diverifikasi, tidak ada mismatch pada WO yang match).

### 2.3 uein.xlsx — Unit Entry (order closed/invoiced)
Kolom: `No, Tanggal, No Polisi, No WO, No Inv, Customer, No Rangka, Model Kendaraan, SA, Mech, KLP, Pekerjaan, Rate, ARate`

- Representasi WO yang **sudah closed/invoice**.
- `Tanggal` ditambahkan oleh user khusus untuk keperluan RFM (awalnya file ini tidak punya tanggal).
- Setiap No WO hanya punya **1 baris pekerjaan / 1 Mech** (diverifikasi: 2631 WO unik = 2631 baris, tidak ada WO dengan >1 Mech).
- `Rate` = jam terjual (flat rate), `ARate` = jam aktual kerja mekanik (satuan **jam**, bukan uang).

### 2.4 rev.xlsx — Revenue per Invoice
Kolom: `No. Invoice, No. Polisi, Customer, No. WO, SBI, SBE, GRP, TWC, PDS, LUB, JASA, PART, OLI, SUBLET, MATERAI, G. TOTAL, Kredit, Cash, NETTO, PAJAK, Faktur Part, HPP Sublet, SA`

- Nominal breakdown per kategori KLP (SBI/SBE/GRP/TWC/PDS/LUB), per invoice/WO.
- **Tidak punya tanggal sendiri** — mengandalkan `uein.Tanggal` via join `No WO`.
- Digunakan bersama `uein` untuk KPI Mekanik dan RFM.

### 2.5 inf.xlsx — Penjualan Sublet
Kolom: `Tanggal, No. PO, Supplier, Nama Supplier, No. Invoice Supplier, No. Order, No. Invoice, No. Polisi, Kode Pekerjaan, Pekerjaan, Jumlah, HPP, Harga Jual`

- Data sublet (pekerjaan yang dikerjakan vendor luar), semua baris **sudah closed/final**.
- `Kode Pekerjaan → Pekerjaan` = katalog item sublet, 1:1 bersih (49 item unik, mis. "SPOORING...", "ENGINE CARE").
- 9 vendor unik, didominasi PT. EKA STAR MOBILINDO.
- `Tanggal` = tanggal input, ekstrak selalu MTD (month-to-date, mulai tanggal 1 bulan berjalan).

**Laporan:**
1. Item: group by Kode Pekerjaan/Pekerjaan → total Qty + total Harga Jual.
2. Vendor: group by Supplier → total Qty, HPP, Harga Jual, **margin** (Harga Jual − HPP).

### 2.6 scc.xlsx — Penjualan Part (Oli, Genuine Part, Aditif, Non-Genuine Part)
Kolom: `Tgl. Faktur, No. Faktur, Kode Cust., No. WO, Kode Item, Nama Barang, SCC, Satuan, Harga, Qty., Disc, Disc, DPP, PPN, Jumlah, Harga Pokok, Laba`

- Ini laporan penjualan part **umum**, bukan cuma oli — sample yang diterima kebetulan cuma berisi kategori TMO (oli); TGP/ADT/NGP belum pernah dilihat datanya langsung.
- **Kode SCC = `[KATEGORI][DIGIT CABANG]`**: `TMO`=Oli, `TGP`=Toyota Genuine Part, `ADT`=Aditif, `NGP`=Non Genuine Part; digit `1`=Induk, `3`=Satelit.
- `Satuan` (LITER/LT/LTR/GL/GLN) **tidak reliable**, tidak bisa dipakai hitung volume — harus pakai tabel master manual.

**Deteksi kategori khusus:**
- Battery: `Kode Item` mengandung `28800`.
- Ban (TGP): `Kode Item` mengandung `4265H`.
- Ban (NGP): `Nama Barang` mengandung kata "BAN".
- Ban TGP + NGP **dijumlah jadi satu** untuk laporan ban.

**Master Oli (liter_per_qty, tipe gasoline/diesel)** — key by Kode Item suffix (angka setelah prefix cabang C-/1-):

| Suffix | Nama (acuan Induk) | Liter/Qty | Tipe |
|---|---|---|---|
| 80117 | TMO 10W-40 SN NEWF 1L | 1 | Gasoline |
| 80118 | TMO 10W-40 SN NEWF 4L | 4 | Gasoline |
| 80119 | TMO 10W-40 20L (dijual ecer/liter) | 1 | Gasoline |
| 80199 | TMO 15W-40 CI-4 1LTR | 1 | Diesel |
| 80201 | TMO 15W-40 CI-4 4LTR | 4 | Diesel |
| 84044 | TMO 5W-30 A5/B5 CF 1L | 1 | Diesel |
| 84045 | TMO 5W-30 A5/B5 CF 4L | 4 | Diesel |
| 85365 | TMO 0W-20 SP GF6 4L | 4 | Gasoline |
| 85366 | TMO 0W-20 SP GF6 1L | 1 | Gasoline |
| 85475 | TMO5W-30 GF5 NEWF 4L | 4 | Gasoline |
| 85476 | TMO5W-30 GF5 NEWF 1L | 1 | Gasoline |
| 85666 | TMO 0W-16 SP GF6 1L | 1 | Gasoline |
| 85984 | TMO 10W-30 SN 3.5L | 3.5 | Gasoline |
| 85986 | TMO 10W-30 SN 1L | 1 | Gasoline |
| 86503 | TMO 15W-40 CI-4 20L (dijual ecer/liter) | 1 | Diesel |

Aturan tipe bahan bakar: API "S..." (SN/SP) = Gasoline, API "C..." (CI/CI-4) = Diesel, ILSAC GF5/GF6 = Gasoline, ACEA A5/B5 = Diesel (khusus bisnis ini).

**Grade (sintetis/full sintetis)**: tidak bisa diturunkan dari nama — perlu tabel master terpisah, diisi manual via admin.

**Laporan**: total gabungan dulu (kedua cabang), lalu breakdown per outlet (Induk vs Satelit) di bawahnya. Volume dalam **liter** (Qty × liter_per_qty dari master).

### 2.7 har.xlsx — Performa Harian per SA
Kolom: `No., Tanggal, SA, SO, INV, JASA, GENUINE, NON GENUINE, SUBLET, OTHER, Revenue, PDS, SBI, TWC, RTJ, SBE, GRP, LUB`

- Satu baris per SA per hari.
- Verified: `Revenue = JASA+GENUINE+NON GENUINE+SUBLET+OTHER`; `PDS+SBI+TWC+RTJ+SBE+GRP+LUB = INV`.
- `SO` = Service Order dibuka hari itu, `INV` = invoice/closing hari itu.

**Glossary KLP** (berlaku di manapun kolom KLP muncul — wip/uein/har):
- PDS = Pre Delivery Service
- SBI = Servis Berkala Internal
- SBE = Servis Berkala Eksternal
- GRP = General Repair
- LUB = Lubing/ganti oli
- TWC = Toyota Warranty Claim
- RTJ = Retur Job

## 3. Aturan Penyimpanan / Upload

| File | Mekanisme | Key |
|---|---|---|
| wip, pdp | **Full replace** tiap upload | — |
| uein, rev | **Upsert** | No WO |
| inf | **Upsert** | (No. Invoice, Kode Pekerjaan) |
| scc | **Upsert** | (No. Faktur, Kode Item) |
| har | **Upsert** | (Tanggal, SA) |

- **wip/pdp**: full replace karena "closed" didefinisikan sebagai *ketidakhadiran* di snapshot terbaru — butuh replace untuk mendeteksi WO yang hilang.
- Sebelum replace, sistem **diff** snapshot lama vs baru → WO yang hilang dicatat ke tabel riwayat `wip_closed_log` (No WO, SA, tanggal buka, tanggal terdeteksi closed, usia saat closed, omset terakhir dari pdp). Riwayat ini basis pengukuran performa closing SA dari waktu ke waktu.
- **uein/rev/inf/scc/har**: upsert (update jika key sudah ada, insert jika baru) — tidak pernah delete massal, otomatis terakumulasi jadi histori multi-bulan/tahun.

## 4. Monitoring WIP

- **Aging bucket**: 1–30, 31–60, 61–90, >90 hari, dihitung dari `wip.Tanggal` vs hari ini.
- **Dua tampilan laporan**:
  1. Agregat potensi revenue (dari pdp) per bucket usia — untuk manajemen.
  2. Breakdown per SA per bucket usia — untuk dorongan closing individual.
- Riwayat closing (`wip_closed_log`) → basis analisis performa closing SA dari waktu ke waktu.

## 5. KPI SA (dari har.xlsx)

**Struktur KPI:**
- **Unit Entry** = `INV`
- **CPUS** (Customer Paid Unit Service) = SBE + GRP + LUB
- **NON CPUS** = PDS + TWC + SBI
- **RTJ** = berdiri sendiri (card terpisah, tidak masuk CPUS/NON CPUS)
- **Revenue breakdown**: Jasa, Part Genuine, Part Non-Genuine (termasuk Aditif), Sublet → total Revenue
- Setiap item KPI ditampilkan **individual** (bukan cuma di-bundle ke Revenue), karena masing-masing punya target sendiri.

**Tabel Target KPI** (admin-editable):
- 1 baris per bulan, disiapkan untuk **1 tahun penuh** (agar bisa lihat tren & YTD).
- Tiap baris berisi: **Jumlah SA** (manual input, bisa beda tiap bulan), **Hari Kerja** (manual input), dan **target besaran** untuk tiap item KPI (Unit Entry, CPUS, NON CPUS, RTJ, Jasa, Genuine, Non-Genuine, Sublet, Revenue).
- **Target per SA** = target besaran ÷ Jumlah SA bulan itu.

## 6. KPI Mekanik (dari uein.xlsx + rev.xlsx)

- Join `uein` ↔ `rev` via No WO — clean 1:1 (setiap WO cuma 1 Mech).
- **Kategori dihitung**: SBE, GRP, TWC, PDS, LUB (SBI **tidak** dihitung; RTJ berdiri sendiri, sama seperti KPI SA).
- **Rate** = jam terjual, **ARate** = jam aktual.
- Nominal per kategori (dari rev) + Jasa + Part + Revenue grand total, dengan **persentase terhadap total keseluruhan bengkel** (bukan terhadap total individu mekanik).

**Formula Produktivitas (standar bengkel):**
- Efisiensi = Rate ÷ ARate × 100%
- Utilisasi = ARate ÷ Jam Tersedia × 100%
- Produktivitas (overall) = Rate ÷ Jam Tersedia × 100% (= Efisiensi × Utilisasi)
- Jam Tersedia = **Hari Kerja × 7,25 jam** (Hari Kerja dari tabel Target KPI yang sama di atas)

## 7. RFM & NBA/NBO (inti aplikasi)

**Scope**: per **No Rangka** (VIN — bukan No Polisi, karena bisa berubah), dihitung **terpisah per kategori KLP: SBE, GRP, LUB**.

**Filter kualitas data**: transaksi dengan nominal **< Rp50.000 diabaikan sepenuhnya** (tidak dihitung F, tidak dihitung M) — **khusus kategori GRP saja** (SBE dan LUB tidak difilter). Ini menyaring baris nilai nyaris-nol seperti "FREE JASA SBE" yang muncul di GRP.

**F (Frequency)**: jumlah kunjungan, window rolling **8 tahun** (misal sekarang 2026 → data dari 2018), per kategori.

**Status (pengganti skor Recency numerik)**, per kategori:
- **Aktif**: transaksi terakhir ≤ 12 bulan
- **Pasif1**: ≤ 18 bulan
- **Pasif2**: ≤ 24 bulan
- **Pasif3**: > 24 bulan

**M (Monetary)**: total nominal **all-time** (bukan windowed), dari rev (join No WO), setelah filter Rp50k (GRP only).

**Segmentasi NBA/NBO**: **Status (4) × Nilai M tertile (Tinggi/Sedang/Rendah)** = 12 segmen per kategori (36 total karena 3 kategori). Nilai M tertile dihitung **relatif** (33% teratas/tengah/bawah dari sebaran M kategori itu), bukan nominal tetap.

**Channel NBA yang tersedia**: WA/SMS blast, Call oleh SA. (tidak ada email)
**Jenis NBO yang tersedia**: diskon jasa/part, paket bundling, free check/inspeksi, voucher/poin loyalitas — semua bisa dipakai, segmen yang menentukan pilihan mana yang dipakai.

**Matriks pola aksi (confirmed):**

| Status \ Nilai M | Tinggi | Sedang | Rendah |
|---|---|---|---|
| Aktif | WA: apresiasi + upsell paket premium | WA: reminder + bundling ringan | WA blast: promo umum |
| Pasif1 | Call SA: personal, tawaran menarik | WA: reminder + voucher diskon menengah | WA blast: reminder standar |
| Pasif2 | Call SA prioritas: free check/inspeksi + diskon besar | WA: voucher/diskon menengah | WA blast: promo diskon |
| Pasif3 | Call SA/manajemen: win-back terbaik, personal | WA blast agresif: voucher/paket besar | WA blast massal: promo umum (biaya rendah) |

Prinsip: makin pasif + makin bernilai tinggi → follow-up makin personal/mahal (Call). Makin aktif/rendah nilai → cukup WA massal murah.

Isi/redaksi tawaran spesifik per sel masih akan difinalisasi — kemungkinan admin-editable, konsisten dengan filosofi desain aplikasi ini (banyak master table yang dikelola manual, bukan hardcoded).

## 8. Environment

- PHP 8.2.12 + composer.phar tersedia di `C:\xampp\php`.
- CodeIgniter 4.7.4 sudah di-scaffold di root project (via `composer create-project codeigniter4/appstarter`).
- Database MySQL `crm_bengkel` sudah dibuat, `.env` dikonfigurasi (development, MySQLi, localhost).
- 18 migration sudah dibuat di `app/Database/Migrations/` dan sudah dijalankan (`php spark migrate`) — lihat Bagian 10 untuk daftar tabel final.

## 9. Hal yang Masih Terbuka

- Redaksi/isi spesifik tiap sel matriks NBO (persentase diskon, jenis bundling) — sudah diseed dengan draft awal di `nba_nbo_rules`, masih bisa diedit lewat admin nanti.
- TGP/ADT/NGP di scc.xlsx belum pernah dilihat data aslinya — pola SCC/Kode Item untuk kategori ini baru asumsi berdasar pola TMO & battery/ban.
- Detail laporan har lain (ranking SA, tren, closing rate SO vs INV) belum dibahas mendalam di luar struktur KPI/Target.
- Belum ada fitur lupa password/reset password (mandiri oleh user) — reset password user lain hanya bisa via halaman Kelola User oleh admin, atau bikin ulang lewat CLI `php spark user:create`.
- **`scc_code` = `TGB1`** muncul di data scc terbaru (5 baris, item "CLIP") — bukan salah satu dari 4 kategori yang sudah disepakati (TMO/TGP/ADT/NGP). Belum ditanyakan ke user artinya apa; laporan Parts tidak mengklasifikasikannya kemana pun (tidak masuk Oli/Battery/Ban, cuma tidak muncul di laporan sama sekali karena tidak ada rule untuknya).
- Ditemukan juga 1 baris `oil_products`-relevant dengan prefix cabang **`B-08880-84044`** (bukan `C-` atau `1-` yang sudah dikenal) — kemungkinan varian/typo cabang ketiga. Tidak diseed ke `oil_products` (hanya C-/1- yang diseed), jadi baris scc dengan kode ini akan otomatis muncul di tabel "Oli Belum Terpetakan" pada laporan Parts.

## 11. Models & Import Pipeline (implementasi)

- **18 Models** di `app/Models/` (satu per tabel), thin wrapper CI4 Model dengan `$allowedFields` sesuai migration. `ServiceAdvisorModel`/`MechanicModel` punya method `ensureExists()` untuk auto-mendaftarkan kode SA/Mech baru yang muncul saat import (nama diisi admin belakangan).
- **`app/Services/Import/`**:
  - `SpreadsheetReader` — baca xlsx jadi array asosiatif per baris (key = header dinormalisasi). Menangani: trim whitespace, sel rich-text (unwrap ke plain text dulu), sel tanggal Excel (dikonversi ke DateTime), header duplikat (kasus scc.xlsx yang punya 2 kolom "Disc " → dideduplikasi jadi `disc`/`disc_2`), dan iterasi kolom eksplisit per posisi (bukan CellIterator) supaya baris dengan sel kosong tidak menggeser kolom-kolom berikutnya.
  - `ImportSupport` — helper bersama: stamp timestamp manual (upsertBatch tidak lewat fitur timestamp Model), chunking batch, konversi desimal (termasuk format koma Indonesia di pdp.xlsx "Rasio"), konversi tanggal.
  - `AbstractUpsertImportService` — basis untuk 5 importer upsert (uein/rev/inf/scc/har): baca file → map tiap baris → `upsertBatch()` per chunk 500 baris.
  - `WipImportService` — **diff-before-replace**: query snapshot lama, diff No WO lama vs baru, log yang hilang ke `wip_closed_log` (termasuk lookup `last_total_omset` dari `pdp` saat ini), baru truncate+insert snapshot baru.
  - `PdpImportService` — full replace sederhana (tidak ada logging).
  - Header khusus `har.xlsx`: kolom Tanggal berupa teks Indonesia ("01-Juli-2026"), bukan sel tanggal Excel — di-parse manual via lookup nama bulan.
- **`ImportController`** (`GET /import`, `POST /import/upload`) — form upload web sederhana, pilih jenis file lalu upload .xlsx.
- **`php spark import:file <jenis> <path>`** — command CLI (juga berguna untuk testing/ops), resolve path relatif terhadap root project (spark mengubah CWD ke `public/`).
- **Sudah diuji end-to-end terhadap 7 file data asli di `data/`** (lihat isi commit ini) — semua row count cocok, termasuk skenario simulasi WO closing (diff-log wip diverifikasi benar).

## 12. Kalkulasi RFM & NBA/NBO (implementasi)

- **`app/Services/Rfm/RfmCalculationService.php`** — implementasi persis sesuai desain di Bagian 7:
  - Per kategori KLP (SBE/GRP/LUB) dihitung terpisah, join `uein` ⋈ `rev` via `no_wo`, nominal diambil dari kolom rev yang sesuai kategori (`rev.sbe`/`rev.grp`/`rev.lub`).
  - Filter `< Rp50.000` diterapkan di level query (`WHERE r.grp >= 50000`) **khusus GRP** — otomatis mengecualikan baris itu dari F maupun M sekaligus.
  - **F**: dihitung hanya dari transaksi dalam window rolling 8 tahun. **M**: dijumlah all-time (tidak dibatasi window), termasuk transaksi di luar 8 tahun kalau ada.
  - **Status**: Aktif/Pasif1/Pasif2/Pasif3 dihitung dari `last_transaction_date` (all-time, tidak dibatasi 8 tahun) vs tanggal referensi, pakai aritmatika kalender (`DateTime::modify('+N months')`) supaya akurat lintas panjang bulan.
  - **Value tier**: tertile relatif (sepertiga jumlah kendaraan per kategori, bukan rentang nilai), dihitung ulang tiap kali job jalan dari distribusi Monetary saat itu.
  - Hasil disimpan ke `rfm_summary` (upsert by no_rangka+klp_code+period), lalu di-join ke `nba_nbo_rules` untuk menghasilkan `nba_nbo_output`.
- **`php spark rfm:calculate [period] [asOfDate]`** — command CLI. `period` default bulan berjalan (YYYY-MM), `asOfDate` default hari ini (YYYY-MM-DD) — parameter kedua ini terutama untuk testing/backfill periode lampau.
- **Sudah diuji end-to-end** terhadap data asli (1632 kendaraan lintas 3 kategori untuk periode 2026-08): distribusi tertile terverifikasi rata (mis. GRP 140/141/141), filter Rp50k GRP terverifikasi (nilai minimum tier Rendah GRP = Rp51.282, di atas ambang), dan keempat bucket status (Aktif/Pasif1/Pasif2/Pasif3) divalidasi benar dengan mensimulasikan tanggal referensi yang berbeda-beda. Semua 1632 baris `nba_nbo_output` berhasil ter-mapping ke rule (tidak ada yang kosong).

## 13. Dashboard WIP Aging (implementasi)

- **`app/Services/Report/WipAgingReportService.php`** — query `wip` LEFT JOIN `pdp` (via no_order = no_wo), hitung `DATEDIFF(CURDATE(), tanggal)` lalu bucket ke 1-30/31-60/61-90/>90, agregasi macro (semua cabang) dan per-SA di PHP (dataset WIP kecil, ~100-200 baris, agregasi PHP lebih simpel daripada 2 query SQL terpisah).
- **`DashboardController::wipAging()`** di route `GET /dashboard/wip-aging`.
- **View** `app/Views/dashboard/wip_aging.php` — dua bagian sesuai desain: (1) stat tile ringkasan 4 bucket usia (memakai skema warna status good/warning/serious/critical dari skill dataviz, light/dark aware), (2) tabel breakdown per SA dengan baris Total di footer.
- **Diverifikasi**: hasil render (114/14/7/3 order per bucket, total Rp151.475.898) cocok persis dengan perhitungan manual di awal diskusi data, dan baris Total tabel breakdown = angka tile ringkasan. Dicek visual via browser (light & dark mode, tidak ada overflow/layout rusak).

## 14. Autentikasi (implementasi)

- **Custom, bukan CI4 Shield** (keputusan eksplisit: lebih ringan untuk aplikasi internal dengan user terbatas) — 2 role: **admin** (upload data + kelola master) dan **viewer** (lihat dashboard saja).
- **Tabel `users`** (migration ke-19): name, email (unique), password_hash (bcrypt via `password_hash()`), role, active.
- **`AuthController`**: `GET/POST /login`, `GET /logout`. Session menyimpan `isLoggedIn`, `userId`, `name`, `email`, `role`; `session()->regenerate()` dipanggil setelah login sukses (proteksi session fixation).
- **Filter**: `AuthFilter` (wajib login, redirect ke `/login`) dibungkus di seluruh route `dashboard/*` dan `import*`; `AdminFilter` (wajib role=admin, redirect ke dashboard + pesan error) khusus di route `import*`. Didaftarkan sebagai alias `auth`/`admin` di `Config/Filters.php`, dipasang lewat route group di `Config/Routes.php` (bukan `$globals`, supaya `/login` sendiri tetap publik).
- **`php spark user:create "<name>" <email> <password> [admin|viewer]`** — cara bikin user pertama kali (sebelum UI Kelola User ada, lihat Bagian 20); admin pertama sudah dibuat.
- **`Config\App::$indexPage`** diset ke string kosong supaya URL bersih (`/login` bukan `/index.php/login`) — berlaku baik di `php spark serve` maupun nanti di production dengan mod_rewrite/.htaccess standar CI4.
- **Diuji end-to-end via browser**: (1) akses dashboard tanpa login → redirect ke `/login`; (2) login admin → dashboard tampil dengan link "Import Data"; (3) admin bisa buka `/import`; (4) logout → kembali ke `/login`; (5) login sebagai user role viewer → dashboard tampil TANPA link Import, dan navigasi langsung ke `/import` otomatis di-redirect balik ke dashboard (AdminFilter bekerja).

## 15. Dashboard KPI SA (implementasi)

- **`app/Services/Report/KpiSaReportService.php`** — agregasi `har` per SA untuk periode terpilih (`GROUP BY sa_code`, filter `DATE_FORMAT(tanggal,'%Y-%m') = period`), hitung `unit_entry=inv`, `cpus=sbe+grp+lub`, `non_cpus=pds+twc+sbi` di PHP, lalu jumlahkan across SA untuk total perusahaan. Ambil baris `kpi_targets` yang cocok (tahun, bulan) — bisa `null` kalau belum diisi.
- **`DashboardController::kpiSa()`**, route `GET /dashboard/kpi-sa?period=YYYY-MM` — dropdown periode otomatis terisi dari periode yang ada di `har` (saat ini cuma 2026-07).
- **View** `app/Views/dashboard/kpi_sa.php` — 9 stat tile ringkasan perusahaan (Unit Entry, CPUS, NON CPUS, RTJ, Jasa, Genuine, Non-Genuine, Sublet, Revenue), masing-masing dengan badge pencapaian % (warna status: ≥100=good, 90-99=warning, 75-89=serious, <75=critical — ambang ini asumsi pragmatis, belum dikonfirmasi user, bisa disesuaikan) kalau target tersedia. Dua tabel per-SA: Unit Entry (dengan target/% khusus Unit Entry) dan Revenue (dengan target/% khusus Revenue) — item KPI lain (CPUS/NON CPUS/RTJ/Jasa/Genuine/dst) ditampilkan actual-only di level per-SA untuk menghindari tabel terlalu padat; target-per-item lengkap tetap ada di tile ringkasan level perusahaan.
- **Kalau `kpi_targets` kosong untuk periode itu** (kondisi saat ini, karena user belum pernah isi target), dashboard menampilkan pesan "Belum ada target KPI" dan hanya kolom aktual, tanpa error.
- **Diverifikasi**: seluruh angka company-wide (Unit Entry 2619, CPUS 2397, NON CPUS 222, RTJ 0, Jasa Rp1.209.039.973, dst) dicocokkan dengan query SQL langsung — sama persis. Sempat diuji juga dengan baris target dummy (lalu dihapus lagi) untuk memastikan badge %, warna status, dan kolom target-per-SA (besaran ÷ jumlah_sa) berfungsi benar sebelum dikembalikan ke kondisi bersih tanpa target.

## 16. Dashboard KPI Mekanik (implementasi)

- **`app/Services/Report/KpiMechReportService.php`** — join `uein` **LEFT JOIN** `rev` via no_wo (bukan INNER JOIN — ditemukan saat verifikasi bahwa ~5% baris uein/2631 tidak punya pasangan rev, 136 dari 2631 baris di periode 2026-07; kalau pakai INNER JOIN jam kerja mekanik-mekanik itu akan hilang dari perhitungan meski job-nya nyata). Kategori dihitung: SBE/GRP/TWC/PDS/LUB (SBI dikecualikan dari breakdown kategori, tapi tetap ikut dihitung di total Rate/ARate karena itu representasi total jam kerja, bukan breakdown per kategori). RTJ berdiri sendiri.
  - Rate/ARate dijumlah dari SEMUA baris job (bukan cuma 5 kategori di atas) — mencerminkan total jam kerja mekanik yang sebenarnya.
  - Nominal per kategori pakai `SUM(CASE WHEN klp_code='X' THEN rev.x ELSE 0 END)`, valid karena tiap WO di uein cuma py 1 baris/1 kategori (clean 1:1, sudah diverifikasi sebelumnya).
  - **Persentase = nominal ÷ Revenue total keseluruhan bengkel** (satu angka pembagi yang sama untuk semua mekanik dan semua kategori) — sesuai konfirmasi user, bukan terhadap total mekanik itu sendiri.
  - **Formula produktivitas**: Efisiensi = Rate÷ARate, Utilisasi = ARate÷JamTersedia, Produktivitas = Rate÷JamTersedia. JamTersedia = Hari Kerja (dari `kpi_targets` periode itu) × 7,25. Kalau Hari Kerja belum diisi, Utilisasi/Produktivitas tampil "—" (Efisiensi tetap tampil karena tidak butuh Jam Tersedia).
  - **Catatan data quality ditemukan saat verifikasi**: 16 dari 2631 baris uein (periode 2026-07) punya `KLP = "0"` di file sumber asli (bukan kode kategori valid) — ini genuinely ada di data mentah, bukan bug import. Baris-baris ini otomatis tidak masuk ke breakdown kategori manapun (sama seperti SBI), tapi tetap kontribusi ke total Rate/ARate/Revenue.
- **`DashboardController::kpiMech()`**, route `GET /dashboard/kpi-mech?period=YYYY-MM`.
- **View** `app/Views/dashboard/kpi_mech.php` — 4 tile ringkasan (Rate, ARate, Efisiensi, Revenue), lalu 2 tabel per-mekanik: "Job & Jam Kerja" (count kategori + Rate/ARate/Efisiensi/Utilisasi/Produktivitas) dan "Nominal & Revenue" (nominal per kategori + Jasa/Part, masing-masing dengan % terhadap revenue total bengkel).
- **Diverifikasi lengkap terhadap SQL langsung**: total Rate 3.873,9 jam, ARate 3.056,6 jam, Efisiensi 126,7%, Revenue Rp3.932.843.511 — sama persis. Footer total tabel nominal (SBE Rp941.561.818, Jasa Rp1.145.153.985, Part Rp1.361.399.381) juga cocok. Formula Utilisasi/Produktivitas diuji dengan Hari Kerja dummy=25 (Jam Tersedia=181,25) — ADT: ARate 144,1→Utilisasi 79,5% ✓, Rate 158,2→Produktivitas 87,3% ✓ — lalu data dummy dihapus lagi.
- **Bug ditemukan & diperbaiki selama pengujian**: kesalahan penamaan key array (`nominal_jasa`/`nominal_part` vs field asli `jasa`/`part` dari query) menyebabkan `ErrorException` saat pertama kali dibuka — diperbaiki dengan mapping eksplisit key→field sebelum dirilis.

## 17. Listing NBA/NBO untuk Marketing (implementasi)

- **`app/Services/Report/NbaNboListingService.php`** — baca `nba_nbo_output` (hasil kalkulasi RFM bulanan), di-enrich dengan data kendaraan **terbaru** (customer, no_polisi, model_kendaraan) dari `uein` via subquery `ROW_NUMBER() OVER (PARTITION BY no_rangka ORDER BY tanggal DESC)` (didukung MariaDB 10.4.32 yang dipakai XAMPP). `nba_nbo_output` sendiri cuma punya `no_rangka`, tidak punya nama/plat.
  - **Tidak ada nomor telepon di data sumber sama sekali** (7 file sumber tidak ada yang membawa kontak) — listing ini memberi No Polisi + Nama untuk dicocokkan manual ke sistem lain oleh tim marketing, bukan siap-kirim otomatis.
  - Filter: periode, kategori (SBE/GRP/LUB), status (Aktif/Pasif1/2/3), nilai (Tinggi/Sedang/Rendah), channel, dan pencarian bebas (plat/nama/no rangka).
  - Diurutkan: value_tier Tinggi dulu, lalu status paling pasif dulu (Pasif3→Aktif) — supaya target paling prioritas (bernilai tinggi + lama tidak balik) muncul di atas.
  - Paginasi manual (50 baris/halaman, bukan pakai CI4 Pager library) supaya query string filter tetap terjaga di link halaman.
  - Tile ringkasan jumlah target per channel (WA Blast vs Call SA).
- **`DashboardController::nbaNbo()`** (halaman) dan **`nbaNboExport()`** (unduh CSV, tanpa paginasi — semua baris sesuai filter), route `GET /dashboard/nba-nbo` dan `GET /dashboard/nba-nbo/export`.
- **View** `app/Views/dashboard/nba_nbo.php` — form filter, tile ringkasan channel, tabel hasil, tombol Export CSV yang otomatis membawa filter aktif.
- **Bug ditemukan & diperbaiki**: `select('DISTINCT period')` (tanpa tanda kurung) di-escape salah oleh Query Builder CI4 jadi `` `DISTINCT` `period` `` (dua identifier terpisah, bukan satu ekspresi) → `DatabaseException`. Beda dengan service lain yang pakai `"DISTINCT DATE_FORMAT(...)"` (ada tanda kurung, CI4 mendeteksinya sebagai raw expression dan tidak di-escape). Diperbaiki pakai method `->distinct()` bawaan CI4. Juga sempat ada query builder yang salah reuse `select()` (nambah kolom, bukan replace) antara listing utama dan ringkasan channel — diperbaiki dengan memisahkan base query (FROM/JOIN/WHERE) dari select masing-masing pemanggil.
- **Diuji end-to-end**: 1.632 baris total periode 2026-08, semua channel "WA Blast" (masuk akal — data cuma 1 bulan, jadi semua status masih Aktif, belum ada yang jatuh ke Pasif1/2/3 yang men-trigger Call SA). Filter kategori+nilai+pencarian diuji kombinasi (GRP+Rendah+"H-1" → 81 hasil, 2 halaman), paginasi math benar (1632/50→33 halaman). Export CSV diuji lewat sesi login curl sungguhan (browser otomatis tidak bisa dipakai untuk uji file download karena memicu dialog Save yang membekukan automation) — 140 baris (GRP+Rendah tanpa filter tambahan), isi & urutan kolom cocok dengan tampilan web.

## 18. Laporan Sublet & Parts (implementasi)

**Temuan penting sebelum membangun**: data `scc` di database (setelah reimport terbaru) ternyata jauh lebih kaya dari sample awal — sekarang ada `scc_code` TMO1/TMO3/**TGP1/TGP3/ADT1/NGP1/NGP3/TGB1** (10.268 baris total, 2 bulan: Juni & Juli 2026), bukan cuma TMO seperti sample pertama. `oil_products` (master oli) ternyata **belum pernah diseed** — kosong sejak migration dibuat, baru diisi sekarang.

- **`app/Database/Seeds/OilProductSeeder.php`** — seed 30 baris (15 produk kanonik × 2 cabang C-/1-) ke `oil_products`, `grade` dikosongkan (diisi admin nanti). Dijalankan via `php spark db:seed OilProductSeeder`.
- **`app/Services/Report/SubletReportService.php`** — laporan Item (group Kode Pekerjaan/Pekerjaan) dan Vendor (group Supplier, dengan margin) dari `inf`, difilter per periode (data tersedia April–Juli 2026).
- **`app/Services/Report/PartsReportService.php`** — 3 bagian dari `scc`:
  - **Oli**: join `scc` (scc_code awalan `TMO`) ke `oil_products` via kode_item, liter = qty × liter_per_qty. Total gabungan ditampilkan dulu, breakdown per outlet (INDUK/SATELIT) di bawahnya (sesuai layout yang disepakati). Item dengan kode_item yang **tidak ada** di `oil_products` (mis. prefix `B-` yang aneh) ditampilkan terpisah di tabel "Oli Belum Terpetakan" — tidak didiamkan/didrop begitu saja.
  - **Battery** & **Ban**: query dibangun **dinamis dari tabel `item_category_rules`** (bukan hardcode ulang di service) — jadi satu sumber kebenaran dengan `ItemCategoryRuleModel::categorize()`. Ban = TGP+NGP digabung sesuai kesepakatan.
- **`DashboardController::sublet()`** / **`parts()`**, route `GET /dashboard/sublet` dan `GET /dashboard/parts`.
- **2 bug ditemukan & diperbaiki selama verifikasi terhadap data asli**:
  1. **False positive kata "BAN"**: rule keyword nama_barang pakai `stripos()` (substring biasa) — otomatis salah mencocokkan "BAND SA FUEL TANK" (bukan ban/tire) karena mengandung substring "BAN". Diperbaiki di `ItemCategoryRuleModel::categorize()` DAN `PartsReportService` jadi regex word-boundary `(^|[^A-Z0-9])BAN([^A-Z0-9]|$)`. Diverifikasi: setelah fix, item "BAND SA FUEL TANK" tidak lagi muncul di laporan Ban, sementara item ban asli (DUNLOP, BRIDGESTONE, GT RADIAL) tetap muncul.
  2. **REGEXP di Query Builder CI4**: `->where('kolom REGEXP', $value)` menghasilkan SQL tidak valid (`REGEXP = 'value'`, CI4 tidak mengenali REGEXP sebagai operator) → `DatabaseException`. Diperbaiki dengan membangun kondisi REGEXP sebagai raw string ter-escape (`$this->db->escape()`) lalu `where($rawCondition, null, false)`.
- **Diverifikasi terhadap SQL langsung**: Battery periode 2026-06 → Qty 37, Nominal Rp42.433.239 (cocok). Ban (TGP saja, karena NGP kosong di data ini) → Qty 38, Nominal Rp61.925.702 (cocok, pembulatan benar). Oli periode 2026-07 → Total 6.726,5 L / Rp755.973.408, breakdown INDUK 5.806,0L + SATELIT 920,5L = 6.726,5L (cocok). Sublet periode 2026-07 → Qty 2.513, Harga Jual Rp600.720.834, HPP Rp322.966.391, Margin Rp277.754.443 = Harga Jual − HPP (cocok persis).

## 19. Scheduler Otomatis RFM (implementasi)

- **`scripts/run_rfm_calculate.bat`** — memanggil `php spark rfm:calculate` (tanpa argumen, sehingga selalu beroperasi di periode/tanggal berjalan) lewat `C:\xampp\php\php.exe`, log ke `writable/logs/rfm-scheduler.log`. Sudah diuji manual — berjalan sukses (exit code 0).
- **3 Windows Scheduled Task** terdaftar via `schtasks`, masing-masing untuk tanggal **1, 10, dan 20** tiap bulan jam 02:00 (frekuensi ini permintaan eksplisit user — bukan sekali sebulan seperti asumsi awal, supaya data RFM bulan berjalan ter-update beberapa kali, bukan cuma sekali di awal bulan):
  - `CRM Bengkel - RFM Calculate (Tgl 1)`
  - `CRM Bengkel - RFM Calculate (Tgl 10)`
  - `CRM Bengkel - RFM Calculate (Tgl 20)`
  - **Kenapa 3 task terpisah, bukan 1 task dengan 3 hari**: `schtasks /sc MONTHLY /d 1,10,20` (daftar hari dipisah koma) ditolak oleh versi schtasks di mesin ini ("Invalid value for /D option"), dan `New-ScheduledTaskTrigger -Monthly` juga tidak tersedia di versi modul PowerShell ScheduledTasks di sini (cuma ada Once/Daily/Weekly/Startup/Logon). 3 task terpisah adalah solusi paling sederhana dan andal yang terbukti bekerja.
- **Keterbatasan penting**: task terdaftar dengan **LogonType Interactive**, berjalan sebagai user Windows saat ini (bukan SYSTEM), karena registrasi task dengan `/RU SYSTEM` butuh hak Administrator yang tidak tersedia di sesi kerja ini ("Access is denied"). Konsekuensinya: **task hanya jalan kalau user sedang login** saat jam 02:00 di tanggal terjadwal — kalau PC mati/logout total, task dilewati.
- **`scripts/upgrade_scheduler_to_unattended.ps1`** — disiapkan untuk upgrade ke SYSTEM (jalan tanpa perlu login) kalau nanti mesin ini jadi server produksi. Harus dijalankan manual dari PowerShell **elevated/Run as Administrator** oleh user, belum dijalankan.
- **Diverifikasi**: ketiga task terdaftar dengan status "Ready", Next Run Time benar (01/09/2026, 10/08/2026, 20/08/2026, masing-masing 02:00 — tanggal 1 lompat ke September karena tanggal 1 Agustus sudah lewat).

## 20. UI Kelola User (implementasi)

- **`UserManagementController`** — `index()` (daftar), `createForm()`/`store()`, `editForm()`/`update()`, `toggleActive()`. Semua di-proteksi filter `auth`+`admin` (route group sama dengan `/import`).
- **Proteksi diri sendiri** (safety guard supaya admin tidak terkunci dari sistemnya sendiri):
  - Tidak bisa menonaktifkan akun sendiri (field aksi "Nonaktifkan" disembunyikan di UI untuk baris akun sendiri, DAN dicek ulang di server).
  - Tidak bisa mengubah role akun sendiri dari admin ke viewer (dropdown role di-disable untuk akun sendiri di form edit, DAN dicek ulang di server).
- **View**: `app/Views/users/index.php` (tabel + badge role/status + tombol nonaktifkan), `app/Views/users/form.php` (dipakai bareng untuk create & edit, password kosong = tidak diubah saat edit).
- **Bug ditemukan & diperbaiki**: rule validasi model `is_unique[users.email,id,{id}]` gagal resolve placeholder `{id}` saat `update()`, sehingga email milik user itu sendiri (tidak berubah) salah dianggap duplikat, bikin update SELALU gagal. Diperbaiki dengan cek uniqueness manual di controller (`WHERE email = ? AND id != ?`) dan `skipValidation(true)` saat update, alih-alih mengandalkan placeholder model yang bermasalah.
- **Diuji end-to-end** pakai akun admin sementara (dibuat & dihapus lagi setelah testing, tidak ada data palsu tertinggal): create user baru berhasil, edit (ubah nama+role) berhasil setelah fix, toggle-active berhasil, proteksi tidak-bisa-nonaktifkan-diri-sendiri terverifikasi (percobaan ditolak, status tetap aktif), proteksi tidak-bisa-ubah-role-sendiri terverifikasi (percobaan ditolak, role tetap admin), dan role viewer terverifikasi diblokir total dari `/users` (auto-redirect ke dashboard).
- **Catatan**: email akun admin asli berubah dari yang dipakai saat pembuatan awal — ditemukan sudah berubah sebelum fitur Kelola User ini dibangun (jadi perubahannya terjadi di luar aplikasi, kemungkinan langsung di database, bukan lewat UI ini). Email sesungguhnya tidak dicantumkan di sini, cek tabel `users` langsung kalau perlu.

## 21. Form Target KPI (implementasi)

- **`KpiTargetController`** — `index()` (daftar 12 bulan untuk tahun terpilih, default tahun berjalan), `editForm()`/`save()` per bulan. Admin-only (route group sama dengan `/import`, `/users`).
- **Upsert per (tahun, bulan)**: `save()` cek dulu apakah baris untuk bulan itu sudah ada — kalau ada, `update()`; kalau belum, `insert()`. Jadi form yang sama dipakai untuk isi pertama kali maupun edit ulang, dan tidak akan pernah menghasilkan baris duplikat untuk bulan yang sama (constraint unique(tahun,bulan) di skema juga jadi pengaman kedua).
- **View**: `app/Views/kpi_targets/index.php` (tabel 12 bulan, kolom ringkas: Jumlah SA/Hari Kerja/Target Unit Entry/Target Revenue, badge "belum diisi" untuk bulan kosong), `app/Views/kpi_targets/form.php` (form lengkap semua field, dikelompokkan: Dasar / KPI SA Unit Entry / KPI SA Revenue).
- **Diuji end-to-end** pakai akun admin sementara (dibuat & dihapus lagi): (1) tahun baru (2027) menampilkan 12 bulan kosong dengan link "Isi"; (2) isi bulan Januari 2027 → tersimpan benar, muncul pesan sukses, list menampilkan angkanya; (3) edit ulang bulan yang sama dengan nilai baru → ter-update (bukan bikin baris baru, `COUNT(*)` tetap 1 untuk kombinasi tahun+bulan itu). Data test sudah dihapus, tabel `kpi_targets` kembali ke isi asli (1 baris nyata untuk 2026-07 yang sudah ada sebelum fitur ini dibangun).

## 22. Redesign Target KPI SA — PDS/SBI/TWC/SBE/GRP/LUB individual (implementasi, 2026-08-05)

Menggantikan cara input target CPUS/NON CPUS di Bagian 21 (disepakati sebelumnya, awalnya ditunda, sekarang sudah dikoding & diuji).

- **Migration** `2026-01-01-000020_AlterKpiTargetsCategorySplit.php` — ALTER tabel `kpi_targets` (bukan ubah migration lama yang sudah jalan): tambah `target_pds`, `target_sbi`, `target_twc`, `target_sbe`, `target_grp`, `target_lub`, `pct_grp` (default 98), `pct_lub` (default 2); hapus `target_rtj`.
- **Formula turunan** (dihitung di `KpiTargetController::save()`, bukan input manual):
  ```
  target_non_cpus   = target_pds + target_sbi + target_twc
  target_unit_entry = target_cpus + target_non_cpus
  target_grp = round((target_cpus - target_sbe) × pct_grp / 100)
  target_lub = round((target_cpus - target_sbe) × pct_lub / 100)
  ```
- **Form** (`app/Views/kpi_targets/form.php`) — input langsung: PDS, SBI, TWC, SBE, CPUS, %GRP, %LUB (Jumlah SA/Hari Kerja/Revenue tidak berubah). NON CPUS/GRP/LUB/Unit Entry ditampilkan sebagai **preview hitung otomatis** (JS live-calculate saat mengetik, `<strong id="calc-...">`) — bukan field input. RTJ dihapus dari form.
- **Dashboard KPI SA**: tile RTJ dihapus dari ringkasan perusahaan. Tabel KPI Unit (lihat Bagian 15) sudah dirancang forward-compatible sebelumnya (referensi `target_sbe`/`target_grp` sudah ada di kode) — begitu kolom ini terisi lewat form baru, %SBE dan %GRP otomatis muncul tanpa perlu ubah tampilan lagi.
- **Diuji end-to-end** terhadap periode dengan data asli (2026-07, setelah backup & restore nilai aslinya): submit PDS=50/SBI=50/TWC=54/SBE=1100/CPUS=2354/%GRP=98/%LUB=2 → tersimpan `target_non_cpus=154` (cocok), `target_unit_entry=2508` (cocok), `target_grp=1229`, `target_lub=25` (pembulatan benar). Dashboard KPI Unit terverifikasi menampilkan %SBE dan %GRP yang benar untuk tiap SA (mis. ABI: SBE 98/target-per-SA 91,67 = 107%; GRP 86/target-per-SA 102,4 = 84% — cocok dengan hitungan manual). Data target 2026-07 dikembalikan persis ke nilai asli setelah pengujian (via SQL restore, bukan lewat form, karena form tidak bisa merekonstruksi breakdown PDS/SBI/TWC yang belum pernah ada sebelumnya — kolom itu akan kosong/0 sampai user isi ulang sendiri lewat form baru).
- **Urutan & isi tile "KPI Cabang" diperbarui** (2026-08-05): Unit Entry, NON CPUS, CPUS, SBE, GRP, Jasa, Part Sales (data `genuine`, dulu berlabel "Part Genuine"), Aditif (data `non_genuine`, dulu berlabel "Part Non-Genuine"), Sublet, Revenue. Murni perubahan label & urutan array `$kpiItems` di view, tidak ada perubahan service/skema.

## 10. Tabel Database (implementasi final)

Master: `branches`, `klp_categories` (seeded), `service_advisors`, `mechanics`, `oil_products`, `item_category_rules` (seeded), `kpi_targets`, `nba_nbo_rules` (seeded, 36 baris).

Snapshot (full replace): `wip`, `pdp`, `wip_closed_log` (log riwayat, append-only).

Upsert (akumulasi histori): `uein`, `rev`, `inf`, `scc`, `har`.

Hasil kalkulasi: `rfm_summary`, `nba_nbo_output`.

File migration ada di `app/Database/Migrations/2026-01-01-0000{01..18}_*.php`.
