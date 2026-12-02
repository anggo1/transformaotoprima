<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Dashboard Marketing Sales — gaya Sinar Express (token --sx-*, kartu bulat, ikon lembut, grafik SVG ringan) */
$e = function ($s) { return html_escape((string) $s); };
$bolehTarget = $akses->edit_level === 'Y';
$jam = (int) date('G');
$salam = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
$PU = site_url('PenjualanUnit');
?>
<style>
.sx { --sx-primary:var(--top-accent,#2563eb); --sx-primary-50:var(--top-accent-50,#eef3ff); --sx-oranye:#f97316; --sx-hijau:#16a34a; --sx-merah:#dc2626; --sx-kuning:#d97706; --sx-ungu:#7c3aed; --sx-tosca:#0d9488; --sx-abu:#64748b;
      --sx-bg:#f4f6fa; --sx-card:#fff; --sx-garis:#e8ebf1; --sx-hover:#f3f5f9; --sx-teks:#111827; --sx-teks-2:#6b7280; --sx-r-kartu:1rem; --sx-r-ctl:.65rem;
      --sx-font:"Inter","Plus Jakarta Sans","Segoe UI",system-ui,-apple-system,Roboto,Arial,sans-serif; font-family:var(--sx-font); color:var(--sx-teks); font-weight:500 }
html.top-dark .sx { --sx-primary-50:#17223b; --sx-bg:#0f172a; --sx-card:#111a2e; --sx-garis:#1f2a44; --sx-hover:#17223b; --sx-teks:#e5e7eb; --sx-teks-2:#94a3b8 }
.sx .sx-card { background:var(--sx-card); border:1px solid var(--sx-garis); border-radius:var(--sx-r-kartu); box-shadow:0 1px 2px rgba(15,23,42,.04); margin-bottom:1rem }
.sx .sx-card__h { display:flex; align-items:center; gap:.6rem; padding:.85rem 1.1rem; border-bottom:1px solid var(--sx-garis) }
.sx .sx-card__h h3 { font-size:14px; font-weight:600; margin:0; color:var(--sx-teks) }
.sx .sx-card__h .sx-kanan { margin-left:auto; display:flex; gap:.35rem; align-items:center }
.sx .sx-card__b { padding:1rem 1.1rem }
.sx .btn { border-radius:var(--sx-r-ctl); font-weight:500 }
.sx .btn-primary, .sx a.btn-primary, .sx a.btn-primary:hover { background:var(--sx-primary); border-color:var(--sx-primary); color:#fff !important }
.sx .btn-primary:hover { filter:brightness(.94) }
.sx .btn-outline-primary, .sx a.btn-outline-primary { color:var(--sx-primary) !important; border-color:var(--sx-primary); background:transparent }
.sx .btn-outline-primary:hover, .sx a.btn-outline-primary:hover { background:var(--sx-primary-50) }
.sx .btn-light { background:var(--sx-card); border-color:var(--sx-garis) !important; color:var(--sx-teks) }
.sx .btn-light:hover { background:var(--sx-hover); color:var(--sx-teks) }
.sx h2, .sx h3, .sx b, .sx .sx-teks { color:var(--sx-teks) !important }
.sx .form-control, .sx .form-control:focus { color:var(--sx-teks) !important; background-color:var(--sx-card) !important }
html.top-dark .sx input[type=month] { color-scheme:dark }
.sx .form-control { border-radius:var(--sx-r-ctl); background:var(--sx-card); color:var(--sx-teks); border-color:var(--sx-garis) }
.sx .sx-muted { color:var(--sx-teks-2) }
.sx .sx-angka { font-variant-numeric:tabular-nums }
/* warna ikon lembut */
.sx .w-biru{--c:var(--sx-primary)} .sx .w-oranye{--c:var(--sx-oranye)} .sx .w-hijau{--c:var(--sx-hijau)} .sx .w-merah{--c:var(--sx-merah)}
.sx .w-ungu{--c:var(--sx-ungu)} .sx .w-tosca{--c:var(--sx-tosca)} .sx .w-abu{--c:var(--sx-abu)} .sx .w-kuning{--c:var(--sx-kuning)}
.sx .sx-ico { width:44px; height:44px; border-radius:.85rem; display:inline-flex; align-items:center; justify-content:center; color:var(--c); background:color-mix(in srgb, var(--c) 13%, transparent); font-size:17px; flex:0 0 auto }
.sx .sx-ico.kecil { width:30px; height:30px; border-radius:.6rem; font-size:13px }
/* sapaan */
.sx .sx-sapa { display:flex; flex-wrap:wrap; align-items:flex-end; gap:.75rem; margin-bottom:1rem }
.sx .sx-sapa small { color:var(--sx-teks-2) }
.sx .sx-sapa h2 { font-size:26px; font-weight:600; margin:.1rem 0 .35rem; color:var(--sx-teks) }
.sx .sx-chip { display:inline-flex; align-items:center; gap:.35rem; background:var(--sx-hover); color:var(--sx-teks-2); border-radius:999px; padding:.2rem .65rem; font-size:12px }
.sx .sx-chip.bahaya { background:color-mix(in srgb, var(--sx-merah) 12%, transparent); color:var(--sx-merah) }
.sx .sx-chip.aman { background:color-mix(in srgb, var(--sx-hijau) 12%, transparent); color:var(--sx-hijau) }
.sx .sx-aksi-atas { margin-left:auto; display:flex; flex-wrap:wrap; gap:.4rem; align-items:center }
.sx .sx-aksi-atas .form-control { width:auto; height:34px; font-size:13px }
/* aksi cepat */
.sx .sx-cepat { display:grid; grid-template-columns:repeat(8, minmax(0,1fr)); gap:.5rem; padding:1rem }
.sx .sx-cepat a { display:flex; flex-direction:column; align-items:center; gap:.5rem; padding:.6rem .25rem; border-radius:.85rem; color:var(--sx-teks); font-size:12.5px; text-align:center; text-decoration:none }
.sx .sx-cepat a:hover { background:var(--sx-hover); color:var(--sx-teks) }
/* KPI */
.sx .sx-kpi { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:1rem; margin-bottom:1rem }
.sx .sx-kpi .sx-card { margin:0; padding:1rem 1.1rem; position:relative; display:flex; flex-direction:column; gap:.2rem }
.sx .sx-kpi .lbl { font-size:12.5px; color:var(--sx-teks-2); margin-top:.7rem }
.sx .sx-kpi .nil { font-size:26px; font-weight:600; line-height:1.15; color:var(--sx-teks) }
.sx .sx-kpi .sub { font-size:11.5px; color:var(--sx-teks-2) }
.sx .sx-kpi .ke { position:absolute; top:1rem; right:1rem; width:30px; height:30px; border-radius:.55rem; border:1px solid var(--sx-garis); display:flex; align-items:center; justify-content:center; color:var(--sx-teks-2); font-size:12px }
.sx .sx-kpi .ke:hover { background:var(--sx-hover); color:var(--sx-primary) }
.sx .sx-tren { display:inline-flex; align-items:center; gap:.2rem; font-size:11px; padding:.1rem .45rem; border-radius:999px; margin-left:.35rem; vertical-align:middle; font-weight:500 }
.sx .sx-tren.naik { background:color-mix(in srgb, var(--sx-hijau) 13%, transparent); color:var(--sx-hijau) }
.sx .sx-tren.turun { background:color-mix(in srgb, var(--sx-merah) 13%, transparent); color:var(--sx-merah) }
.sx .sx-tren.datar { background:var(--sx-hover); color:var(--sx-teks-2) }
.sx .sx-bar { height:6px; background:var(--sx-hover); border-radius:99px; overflow:hidden; margin-top:.35rem }
.sx .sx-bar > i { display:block; height:100%; background:var(--c, var(--sx-primary)); border-radius:99px }
/* tab kecil */
.sx .sx-seg { display:inline-flex; border:1px solid var(--sx-garis); border-radius:.6rem; overflow:hidden }
.sx .sx-seg button { border:0; background:transparent; color:var(--sx-teks-2); font-size:12px; padding:.25rem .65rem }
.sx .sx-seg button.aktif { background:var(--sx-hover); color:var(--sx-teks); font-weight:600 }
/* grafik */
.sx .sx-leg { display:flex; flex-wrap:wrap; gap:1rem; font-size:12px; color:var(--sx-teks-2); margin-bottom:.35rem }
.sx .sx-leg i { display:inline-block; width:9px; height:9px; border-radius:50%; margin-right:.35rem }
.sx .sx-grafik { position:relative; height:270px }
.sx .sx-grafik svg { width:100%; height:100%; display:block; overflow:visible }
.sx .sx-grafik text { fill:var(--sx-teks-2); font-size:11px; font-family:var(--sx-font) }
.sx .sx-tip { position:absolute; pointer-events:none; background:var(--sx-card); border:1px solid var(--sx-garis); border-radius:.6rem; padding:.45rem .6rem; font-size:12px; box-shadow:0 8px 24px rgba(15,23,42,.12); white-space:nowrap; display:none; z-index:2 }
.sx .sx-donat { position:relative; width:200px; height:200px; margin:.5rem auto 1rem }
.sx .sx-donat .tengah { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center }
.sx .sx-donat .tengah b { font-size:26px; font-weight:600 } .sx .sx-donat .tengah small { color:var(--sx-teks-2); font-size:11.5px }
.sx .sx-daftar { list-style:none; margin:0; padding:0 }
.sx .sx-daftar li { display:flex; align-items:center; gap:.5rem; padding:.32rem 0; font-size:12.5px }
.sx .sx-daftar li .t { margin-left:auto; color:var(--sx-teks-2) }
.sx .sx-titik { width:9px; height:9px; border-radius:50%; flex:0 0 auto }
/* tabel */
.sx .sx-tbl { width:100%; font-size:12.5px; margin:0 }
.sx .sx-tbl th { position:sticky; top:0; background:var(--sx-card); color:var(--sx-teks-2); font-size:11px; font-weight:500; text-transform:uppercase; letter-spacing:.03em; padding:.55rem .8rem; border-bottom:1px solid var(--sx-garis); white-space:nowrap }
.sx .sx-tbl td { padding:.6rem .8rem; border-bottom:1px solid var(--sx-garis); vertical-align:middle; white-space:nowrap }
.sx .sx-tbl tbody tr { cursor:pointer } .sx .sx-tbl tbody tr:hover td { background:var(--sx-hover) }
.sx .sx-tbl tr:last-child td { border-bottom:0 }
.sx .r { text-align:right }
.sx .sx-pil { display:inline-block; font-size:11px; padding:.12rem .55rem; border-radius:999px; white-space:nowrap; background:color-mix(in srgb, var(--c) 13%, transparent); color:var(--c) }
.sx .sx-peringkat li { display:block; padding:.55rem 0; border-bottom:1px dashed var(--sx-garis) } .sx .sx-peringkat li:last-child { border:0 }
.sx .sx-no { display:inline-flex; width:22px; height:22px; border-radius:50%; align-items:center; justify-content:center; font-size:11px; background:var(--sx-hover); color:var(--sx-teks-2); margin-right:.4rem }
.sx .sx-no.emas { background:color-mix(in srgb, var(--sx-kuning) 18%, transparent); color:var(--sx-kuning) }
.sx .sx-perlu a { display:flex; align-items:center; gap:.6rem; padding:.55rem .4rem; border-radius:.6rem; color:var(--sx-teks); text-decoration:none; font-size:12.5px }
.sx .sx-perlu a:hover { background:var(--sx-hover) } .sx .sx-perlu a b { margin-left:auto; font-size:15px }
.sx .sx-kosong { text-align:center; color:var(--sx-teks-2); padding:1.5rem .5rem; font-size:12.5px }
.sx .sx-kosong i { display:block; font-size:22px; margin-bottom:.4rem; opacity:.5 }
.sx .sx-muat { opacity:.55; transition:opacity .15s }
/* modal target */
.sx-modal .modal-content { border-radius:var(--sx-r-kartu, 1rem); border:0 }
.sx-modal .modal-body { overflow:auto; min-height:0 }
.sx-modal .modal-footer { background:var(--bs-body-bg, #fff) }
@media (max-width: 1199px) { .sx .sx-cepat { grid-template-columns:repeat(4, minmax(0,1fr)) } }
@media (max-width: 991px) {
  .sx .sx-kpi { grid-template-columns:repeat(2, minmax(0,1fr)); gap:.6rem }
  .sx .sx-kpi .nil { font-size:20px } .sx .sx-kpi .lbl { margin-top:.5rem }
  .sx .sx-sapa h2 { font-size:21px }
  .sx .sx-aksi-atas { margin-left:0; width:100%; display:grid; grid-template-columns:1fr 1fr; gap:.45rem }
  .sx .sx-aksi-atas .form-control, .sx .sx-aksi-atas .btn { width:100%; min-height:42px; font-size:16px }
  .sx .sx-aksi-atas .btn { font-size:13px; display:flex; align-items:center; justify-content:center }
  .sx .sx-aksi-atas #f-periode, .sx .sx-aksi-atas .btn-primary { grid-column:1 / -1 }
  .sx .sx-grafik { height:220px }
  .sx-modal .modal-dialog { position:fixed; bottom:0; left:0; right:0; margin:0; max-width:none }
  .sx-modal .modal-content { border-radius:1rem 1rem 0 0; max-height:94dvh; display:flex; flex-direction:column }
  .sx-modal input { font-size:16px !important }
}
@media (max-width: 575px) { .sx .sx-cepat { grid-template-columns:repeat(4, minmax(0,1fr)); padding:.6rem; gap:.2rem } .sx .sx-cepat a { font-size:11.5px } .sx .sx-ico { width:40px; height:40px } }
@media (prefers-reduced-motion: reduce) { .sx * { transition:none !important } }
</style>

<section class="content sx"><div class="container-fluid" id="mkd">

<!-- sapaan + filter + aksi utama -->
<div class="sx-sapa">
    <div>
        <small>Halo, <?php echo $e($nama); ?></small>
        <h2 id="mkd-salam"><?php echo $salam; ?></h2>
        <span class="sx-chip"><i class="far fa-calendar"></i><span id="mkd-tgl"><?php echo date('d-m-Y'); ?></span></span>
        <span class="sx-chip" id="mkd-info"><i class="fas fa-circle-notch fa-spin"></i> Memuat…</span>
    </div>
    <div class="sx-aksi-atas">
        <input type="month" class="form-control" id="f-periode" value="<?php echo date('Y-m'); ?>" max="<?php echo date('Y-m'); ?>" title="Periode">
        <select class="form-control" id="f-wilayah" title="Cabang"><?php if ($wil_semua) echo '<option value="">Semua cabang</option>'; foreach ($wilayah as $w) echo '<option>' . $e($w) . '</option>'; ?></select>
        <select class="form-control" id="f-sales" title="Sales"><option value="">Semua sales</option><?php foreach ($sales as $s) echo '<option>' . $e($s) . '</option>'; ?></select>
        <button class="btn btn-light border" id="mkd-muat" title="Muat ulang"><i class="fas fa-sync-alt mr-1"></i>Muat ulang</button>
        <?php if ($bolehTarget) { ?><button class="btn btn-light border" id="mkd-target-btn"><i class="fas fa-bullseye mr-1"></i>Atur target</button><?php } ?>
        <?php if ($bolehLap) { ?><a class="btn btn-outline-primary" id="mkd-lap" href="<?php echo site_url('LaporanSales'); ?>"><i class="fas fa-file-invoice-dollar mr-1"></i>Laporan bulanan</a><?php } ?>
        <?php if ($bolehBaru) { ?><a class="btn btn-primary" href="<?php echo $PU; ?>?baru=1"><i class="fas fa-plus mr-1"></i>Penjualan baru</a><?php } ?>
    </div>
</div>

<?php if ($cepat) { ?>
<div class="sx-card"><div class="sx-cepat">
    <?php foreach ($cepat as $c) { ?>
    <a href="<?php echo site_url($c[0]); ?>"><span class="sx-ico w-<?php echo $c[3]; ?>"><i class="<?php echo $c[1]; ?>"></i></span><?php echo $e($c[2]); ?></a>
    <?php } ?>
</div></div>
<?php } ?>

<!-- KPI -->
<div class="sx-kpi" id="mkd-kpi">
    <div class="sx-card"><span class="sx-ico w-biru"><i class="fas fa-truck-moving"></i></span><a class="ke" data-ke="jual" href="#" title="Lihat rincian"><i class="fas fa-arrow-right"></i></a>
        <div class="lbl">Unit terjual <span class="k-per"></span></div><div class="nil sx-angka"><span id="k-unit">0</span><span id="k-unit-t"></span></div><div class="sub" id="k-unit-s">&nbsp;</div><div class="sx-bar w-biru d-none" id="k-unit-b"><i></i></div></div>
    <div class="sx-card"><span class="sx-ico w-ungu"><i class="fas fa-coins"></i></span><a class="ke" data-ke="lap" href="#" title="Laporan bulanan"><i class="fas fa-arrow-right"></i></a>
        <div class="lbl">Penjualan netto</div><div class="nil sx-angka"><span id="k-netto">0</span><span id="k-netto-t"></span></div><div class="sub" id="k-netto-s">&nbsp;</div><div class="sx-bar w-ungu d-none" id="k-netto-b"><i></i></div></div>
    <div class="sx-card"><span class="sx-ico w-hijau"><i class="fas fa-hand-holding-usd"></i></span><a class="ke" data-ke="lap" href="#" title="Penerimaan kas"><i class="fas fa-arrow-right"></i></a>
        <div class="lbl">Uang diterima</div><div class="nil sx-angka"><span id="k-terima">0</span><span id="k-terima-t"></span></div><div class="sub" id="k-terima-s">&nbsp;</div></div>
    <div class="sx-card"><span class="sx-ico w-merah"><i class="fas fa-file-invoice"></i></span><a class="ke" data-ke="piutang" href="#" title="Daftar piutang"><i class="fas fa-arrow-right"></i></a>
        <div class="lbl">Sisa piutang</div><div class="nil sx-angka" id="k-piutang">0</div><div class="sub" id="k-piutang-s">&nbsp;</div></div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="sx-card">
            <div class="sx-card__h"><h3>Penjualan dari waktu ke waktu</h3>
                <div class="sx-kanan"><div class="sx-seg" id="g-mode"><button data-m="harian" class="aktif">Harian</button><button data-m="bulanan">12 bulan</button></div></div></div>
            <div class="sx-card__b">
                <div class="sx-leg"><span><i style="background:var(--sx-primary)"></i>Unit terjual · <b id="lg-unit">0</b></span><span><i style="background:var(--sx-oranye)"></i>Penjualan netto · <b id="lg-netto">Rp0</b></span><span><i style="background:var(--sx-hijau)"></i>Uang diterima · <b id="lg-terima">Rp0</b></span></div>
                <div class="sx-grafik" id="g-tren"><div class="sx-tip"></div></div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="sx-card">
            <div class="sx-card__h"><h3>Status pembayaran <span class="sx-muted k-per"></span></h3></div>
            <div class="sx-card__b">
                <div class="sx-donat"><svg viewBox="0 0 42 42" id="g-donat"></svg><div class="tengah"><b id="dn-total">0</b><small>unit</small></div></div>
                <ul class="sx-daftar" id="dn-leg"></ul>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="sx-card">
            <div class="sx-card__h"><h3>Penjualan terbaru</h3><div class="sx-kanan"><a class="small" href="<?php echo $PU; ?>">Lihat semua <i class="fas fa-arrow-right"></i></a></div></div>
            <div class="table-responsive"><table class="sx-tbl"><thead><tr><th>SPK</th><th>Konsumen / unit</th><th>Sales / bayar</th><th class="r">Netto</th><th style="min-width:96px">Terbayar</th><th>Status</th></tr></thead>
                <tbody id="t-baru"></tbody></table></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="sx-card">
            <div class="sx-card__h"><h3>Peringkat <span class="sx-muted k-per"></span></h3>
                <div class="sx-kanan"><div class="sx-seg" id="pr-mode"><button data-m="sales" class="aktif">Sales</button><button data-m="tipe">Tipe unit</button><button data-m="bayar">Bayar</button></div></div></div>
            <div class="sx-card__b pt-1"><ul class="sx-daftar sx-peringkat" id="pr-list"></ul></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-5">
        <div class="sx-card">
            <div class="sx-card__h"><span class="sx-ico kecil w-merah"><i class="fas fa-bell"></i></span><h3>Piutang perlu ditagih</h3><div class="sx-kanan"><a class="small" href="<?php echo $PU; ?>?piutang=Y">Semua piutang <i class="fas fa-arrow-right"></i></a></div></div>
            <div class="table-responsive"><table class="sx-tbl"><thead><tr><th>SPK / konsumen</th><th class="r">Sisa</th><th>Keterangan</th></tr></thead><tbody id="t-tagih"></tbody></table></div>
            <div class="sx-card__b border-top" style="border-color:var(--sx-garis)!important"><div class="small sx-muted mb-1">Umur piutang (dari tanggal SPK)</div><div id="umur-bar"></div></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="sx-card">
            <div class="sx-card__h"><span class="sx-ico kecil w-oranye"><i class="fas fa-truck"></i></span><h3>Stok chasis</h3><div class="sx-kanan"><a class="small" href="<?php echo site_url('Chasis'); ?>">Buka <i class="fas fa-arrow-right"></i></a></div></div>
            <div class="sx-card__b" id="stok-box"></div>
        </div>
    </div>
    <div class="col-lg-3">
        <div class="sx-card">
            <div class="sx-card__h"><span class="sx-ico kecil w-kuning"><i class="fas fa-exclamation-triangle"></i></span><h3>Perlu perhatian</h3></div>
            <div class="sx-card__b py-2 sx-perlu" id="perlu-box"></div>
        </div>
    </div>
</div>

</div></section>

<?php if ($bolehTarget) { ?>
<!-- modal target -->
<div class="modal fade sx-modal sx" id="mkd-target" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-scrollable"><form class="modal-content" id="mkd-target-f" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-bullseye text-primary mr-2"></i>Target penjualan <span id="tg-per"></span></h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup">&times;</button></div>
    <div class="modal-body">
        <p class="small text-muted mb-2">Isi target per sales untuk bulan ini. Kosongkan (0) untuk menghapus. Target dipakai di kartu KPI dan peringkat sales.</p>
        <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Sales</th><th style="width:110px" class="text-right">Unit</th><th style="width:200px" class="text-right">Nilai netto (Rp)</th></tr></thead><tbody id="tg-body"></tbody>
            <tfoot><tr><th>Total</th><th class="text-right" id="tg-tu">0</th><th class="text-right" id="tg-tn">0</th></tr></tfoot></table></div>
        <button type="button" class="btn btn-sm btn-link px-0 mt-2" id="tg-tambah"><i class="fas fa-plus mr-1"></i>Tambah nama sales</button>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light mr-auto" id="tg-salin"><i class="fas fa-copy mr-1"></i>Salin dari bulan lalu</button><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-primary"><i class="fas fa-save mr-1"></i>Simpan</button></div>
</form></div></div>
<?php } ?>

<script>
$(function () {
    var URL = '<?php echo site_url('MarketingDashboard'); ?>/', PU = '<?php echo $PU; ?>', LAP = '<?php echo site_url('LaporanSales'); ?>';
    var BLN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    var D = null, MODE = 'harian', PR = 'sales';
    var WARNA_ST = { 'BELUM BAYAR': 'var(--sx-merah)', 'SEBAGIAN': 'var(--sx-kuning)', 'TUNGGU LEASING': 'var(--sx-primary)', 'LUNAS': 'var(--sx-hijau)', 'LEBIH BAYAR': 'var(--sx-ungu)', 'BATAL': 'var(--sx-abu)' };
    var LABEL_ST = { 'BELUM BAYAR': 'Belum bayar', 'SEBAGIAN': 'Bayar sebagian', 'TUNGGU LEASING': 'Tunggu pencairan leasing', 'LUNAS': 'Lunas', 'LEBIH BAYAR': 'Lebih bayar', 'BATAL': 'Batal' };

    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function rp(n) { return 'Rp' + Math.round(Number(n || 0)).toLocaleString('id-ID'); }
    function singkat(n) {
        n = Number(n || 0); var a = Math.abs(n), s;
        if (a >= 1e9) s = (n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' M';
        else if (a >= 1e6) s = (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
        else if (a >= 1e3) s = (n / 1e3).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' rb';
        else s = Math.round(n).toLocaleString('id-ID');
        return s;
    }
    function tgl(s) { if (!s) return '-'; var p = String(s).split('-'); return p.length === 3 ? p[2] + '-' + p[1] + '-' + p[0] : s; }
    function tren(p, balik) {
        if (p === null) return '<span class="sx-tren naik">baru</span>';
        if (p === undefined || p === false) return '';
        var naik = p > 0, cls = p === 0 ? 'datar' : ((naik !== !!balik) ? 'naik' : 'turun');
        return '<span class="sx-tren ' + cls + '"><i class="fas fa-arrow-' + (p === 0 ? 'right' : (naik ? 'up' : 'down')) + '"></i>' + Math.abs(p).toLocaleString('id-ID') + '%</span>';
    }
    function pil(st) { return '<span class="sx-pil" style="--c:' + (WARNA_ST[st] || 'var(--sx-abu)') + '">' + esc(LABEL_ST[st] || st) + '</span>'; }
    function kosong(ikon, t) { return '<div class="sx-kosong"><i class="' + ikon + '"></i>' + esc(t) + '</div>'; }
    function filter() { return { periode: $('#f-periode').val(), wilayah: $('#f-wilayah').val() || '', sales: $('#f-sales').val() || '' }; }
    (function () { var j = new Date().getHours(); $('#mkd-salam').text(j < 11 ? 'Selamat pagi' : (j < 15 ? 'Selamat siang' : (j < 18 ? 'Selamat sore' : 'Selamat malam'))); })();  // jam perangkat pengguna
    function pesan(ok, t) { if (window.Swal) Swal.fire(ok ? { icon: 'success', title: t, toast: true, position: 'top-end', timer: 1600, showConfirmButton: false } : { icon: 'error', title: 'Gagal', text: t, confirmButtonText: 'Tutup' }); }

    /* ================= muat data ================= */
    function muat() {
        $('#mkd').addClass('sx-muat');
        $.getJSON(URL + 'data', filter()).done(function (r) {
            if (!r || !r.status) return pesan(false, (r && r.pesan) || 'Data tidak dapat dimuat.');
            D = r.data; gambar();
        }).fail(function (x) { pesan(false, (x.responseJSON && x.responseJSON.pesan) || 'Data tidak dapat dimuat. Periksa koneksi lalu coba lagi.'); })
          .always(function () { $('#mkd').removeClass('sx-muat'); });
    }

    function gambar() {
        var k = D.kpi, per = D.periode.split('-'), namaBln = BLN[+per[1] - 1] + ' ' + per[0];
        $('.k-per').text('(' + (D.berjalan ? 'bulan ini' : namaBln) + ')');
        var banding = D.berjalan ? 'di periode sama bulan lalu (1–' + (+D.banding[1].slice(8)) + ' ' + BLN[+D.banding[1].slice(5, 7) - 1].slice(0, 3) + ')' : 'bulan lalu';
        // info chip
        var info = k.telat > 0 ? ['bahaya', 'fas fa-exclamation-circle', k.telat + ' piutang lewat jatuh tempo · ' + rp(k.telat_nilai)]
                 : ['aman', 'fas fa-check-circle', 'Tidak ada piutang lewat jatuh tempo'];
        $('#mkd-info').attr('class', 'sx-chip ' + info[0]).html('<i class="' + info[1] + '"></i>' + esc(info[2]));
        // KPI
        $('#k-unit').text(k.unit.toLocaleString('id-ID')); $('#k-unit-t').html(tren(k.unit_pct));
        $('#k-unit-s').text(k.target_unit ? 'Target ' + k.target_unit + ' unit · tercapai ' + k.capai_unit.toLocaleString('id-ID') + '%' : (k.unit_lalu + ' unit ' + banding + ' · ' + k.tunai + ' tunai, ' + k.kredit + ' kredit'));
        $('#k-unit-b').toggleClass('d-none', !k.target_unit).find('i').css('width', Math.min(100, k.capai_unit || 0) + '%');
        $('#k-netto').text(singkat(k.netto)).attr('title', rp(k.netto)); $('#k-netto-t').html(tren(k.netto_pct));
        $('#k-netto-s').text(k.target_nilai ? 'Target ' + singkat(k.target_nilai) + ' · tercapai ' + k.capai_nilai.toLocaleString('id-ID') + '%' : 'Diskon ' + rp(k.diskon) + ' (' + k.diskon_pct.toLocaleString('id-ID') + '% dari OTR)');
        $('#k-netto-b').toggleClass('d-none', !k.target_nilai).find('i').css('width', Math.min(100, k.capai_nilai || 0) + '%');
        $('#k-terima').text(singkat(k.terima)).attr('title', rp(k.terima)); $('#k-terima-t').html(tren(k.terima_pct));
        $('#k-terima-s').text(k.n_terima + ' transaksi pembayaran · ' + singkat(k.terima_lalu) + ' ' + banding);
        $('#k-piutang').text(singkat(k.piutang)).attr('title', rp(k.piutang));
        $('#k-piutang-s').html(k.n_piutang + ' SPK' + (k.telat ? ' · <span style="color:var(--sx-merah)">' + k.telat + ' lewat jatuh tempo</span>' : '') + (k.tunggu_leasing ? ' · leasing ' + singkat(k.tunggu_leasing) : ''));
        // legenda grafik
        $('#lg-unit').text(k.unit); $('#lg-netto').text(rp(k.netto)); $('#lg-terima').text(rp(k.terima));
        grafik(); donat(); terbaru(); peringkat(); tagih(); stok(); perlu();
    }

    /* ================= grafik garis (SVG, tanpa pustaka) ================= */
    function jalur(pt) {
        if (!pt.length) return '';
        var d = 'M' + pt[0][0] + ',' + pt[0][1];
        for (var i = 0; i < pt.length - 1; i++) {
            var p0 = pt[i - 1] || pt[i], p1 = pt[i], p2 = pt[i + 1], p3 = pt[i + 2] || p2, t = 0.18;
            var c1y = p1[1] + (p2[1] - p0[1]) * t, c2y = p2[1] - (p3[1] - p1[1]) * t, lo = Math.min(p1[1], p2[1]), hi = Math.max(p1[1], p2[1]);
            if (p1[1] === p2[1]) { c1y = c2y = p1[1]; }           // datar tetap datar (tidak "melendung" di bawah 0)
            c1y = Math.max(Math.min(c1y, hi + 4), lo - 30); c2y = Math.max(Math.min(c2y, hi + 4), lo - 30);
            d += ' C' + (p1[0] + (p2[0] - p0[0]) * t).toFixed(1) + ',' + c1y.toFixed(1) + ' ' + (p2[0] - (p3[0] - p1[0]) * t).toFixed(1) + ',' + c2y.toFixed(1) + ' ' + p2[0] + ',' + p2[1];
        }
        return d;
    }
    function skala(maks, n) { var raw = maks / n || 1, mag = Math.pow(10, Math.floor(Math.log10(raw))), st = [1, 2, 2.5, 5, 10].map(function (x) { return x * mag; }).filter(function (x) { return x >= raw; })[0]; return st * n; }
    function grafik() {
        var el = document.getElementById('g-tren'), rows = MODE === 'harian' ? D.harian : D.bulanan;
        var W = el.clientWidth || 600, H = el.clientHeight || 260, kiri = 34, kanan = 52, atas = 10, bawah = 30, iw = W - kiri - kanan, ih = H - atas - bawah, N = 5;
        var mU = skala(Math.max.apply(null, rows.map(function (r) { return r.unit; }).concat([4])), N);
        var mR = skala(Math.max.apply(null, rows.map(function (r) { return Math.max(r.netto, r.terima); }).concat([1e6])), N);
        var x = function (i) { return +(kiri + (rows.length < 2 ? iw / 2 : i * iw / (rows.length - 1))).toFixed(1); };
        var yU = function (v) { return +(atas + ih - v / mU * ih).toFixed(1); }, yR = function (v) { return +(atas + ih - v / mR * ih).toFixed(1); };
        var s = '<defs><linearGradient id="gU" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="var(--sx-primary)" stop-opacity=".28"/><stop offset="1" stop-color="var(--sx-primary)" stop-opacity="0"/></linearGradient></defs>';
        for (var g = 0; g <= N; g++) {
            var yy = atas + ih - g * ih / N;
            s += '<line x1="' + kiri + '" x2="' + (kiri + iw) + '" y1="' + yy + '" y2="' + yy + '" stroke="var(--sx-garis)"/>';
            s += '<text x="' + (kiri - 8) + '" y="' + (yy + 4) + '" text-anchor="end">' + (mU / N * g).toLocaleString('id-ID') + '</text>';
            s += '<text x="' + (kiri + iw + 8) + '" y="' + (yy + 4) + '">' + (g ? singkat(mR / N * g) : '0') + '</text>';
        }
        var lompat = Math.max(1, Math.ceil(rows.length / Math.max(4, Math.floor(iw / 58))));
        rows.forEach(function (r, i) { if (i % lompat === 0 || i === rows.length - 1 && MODE === 'bulanan') s += '<text x="' + x(i) + '" y="' + (H - 8) + '" text-anchor="middle">' + esc(r.l) + '</text>'; });
        var pU = rows.map(function (r, i) { return [x(i), yU(r.unit)]; }), pN = rows.map(function (r, i) { return [x(i), yR(r.netto)]; }), pT = rows.map(function (r, i) { return [x(i), yR(r.terima)]; });
        if (pU.length) s += '<path d="' + jalur(pU) + ' L' + x(rows.length - 1) + ',' + (atas + ih) + ' L' + x(0) + ',' + (atas + ih) + ' Z" fill="url(#gU)"/>';
        s += '<path d="' + jalur(pT) + '" fill="none" stroke="var(--sx-hijau)" stroke-width="1.6" stroke-opacity=".8"/>';
        s += '<path d="' + jalur(pN) + '" fill="none" stroke="var(--sx-oranye)" stroke-width="2" stroke-dasharray="5 4"/>';
        s += '<path d="' + jalur(pU) + '" fill="none" stroke="var(--sx-primary)" stroke-width="2.4"/>';
        if (rows.length <= 31) rows.forEach(function (r, i) { if (r.unit) s += '<circle cx="' + pU[i][0] + '" cy="' + pU[i][1] + '" r="3" fill="var(--sx-card)" stroke="var(--sx-primary)" stroke-width="2"/>'; });
        s += '<line id="g-garis" y1="' + atas + '" y2="' + (atas + ih) + '" stroke="var(--sx-teks-2)" stroke-dasharray="3 3" opacity="0"/><rect x="' + kiri + '" y="' + atas + '" width="' + iw + '" height="' + ih + '" fill="transparent" id="g-area"/>';
        $(el).find('svg').remove(); el.insertAdjacentHTML('afterbegin', '<svg>' + s + '</svg>');
        var tip = $(el).find('.sx-tip');
        $(el).find('#g-area').on('mousemove touchstart', function (ev) {
            var o = ev.originalEvent, cx = (o.touches ? o.touches[0].clientX : o.clientX) - el.getBoundingClientRect().left;
            var i = Math.max(0, Math.min(rows.length - 1, Math.round((cx - kiri) / (iw / Math.max(1, rows.length - 1))))), r = rows[i];
            $('#g-garis').attr({ x1: x(i), x2: x(i), opacity: 1 });
            tip.html('<b>' + esc(r.l) + '</b><br><span style="color:var(--sx-primary)">●</span> ' + r.unit + ' unit<br><span style="color:var(--sx-oranye)">●</span> ' + rp(r.netto) + '<br><span style="color:var(--sx-hijau)">●</span> diterima ' + rp(r.terima)).show();
            var tw = tip.outerWidth(); tip.css({ left: Math.min(Math.max(0, x(i) + 12), W - tw) , top: 4 });
        }).on('mouseleave', function () { tip.hide(); $('#g-garis').attr('opacity', 0); });
    }

    /* ================= donat status ================= */
    function donat() {
        var st = D.status, tot = 0, s = '<circle cx="21" cy="21" r="15.9" fill="none" stroke="var(--sx-hover)" stroke-width="5"/>', mulai = 25, leg = '';
        $.each(st, function (k, v) { tot += v; });
        $.each(st, function (k, v) {
            var pct = tot ? v / tot * 100 : 0;
            if (pct > 0) s += '<circle cx="21" cy="21" r="15.9" fill="none" stroke="' + WARNA_ST[k] + '" stroke-width="5" stroke-dasharray="' + pct.toFixed(2) + ' ' + (100 - pct).toFixed(2) + '" stroke-dashoffset="' + mulai.toFixed(2) + '"><title>' + esc(LABEL_ST[k]) + ': ' + v + '</title></circle>';
            mulai -= pct;
            leg += '<li><span class="sx-titik" style="background:' + WARNA_ST[k] + '"></span>' + esc(LABEL_ST[k]) + '<span class="t">' + v + ' (' + (tot ? (v / tot * 100) : 0).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + '%)</span></li>';
        });
        $('#g-donat').html(s); $('#dn-total').text(tot); $('#dn-leg').html(leg);
    }

    /* ================= tabel & daftar ================= */
    function terbaru() {
        var h = '';
        D.terbaru.forEach(function (r) {
            h += '<tr data-id="' + r.id + '" title="Buka rincian"><td><b>' + esc(r.no_spk) + '</b><div class="small sx-muted">' + tgl(r.tgl) + '</div></td>'
               + '<td><div class="text-truncate" style="max-width:220px" title="' + esc(r.konsumen) + '">' + esc(r.konsumen) + '</div><div class="small sx-muted text-truncate" style="max-width:220px">' + esc(r.tipe) + '</div></td>'
               + '<td>' + esc(r.sales) + '<div>' + (r.cara === 'KREDIT' ? '<span class="sx-pil" style="--c:var(--sx-ungu)">' + esc(r.leasing || 'Kredit') + '</span>' : '<span class="sx-pil" style="--c:var(--sx-tosca)">Tunai</span>') + '</div></td>'
               + '<td class="r sx-angka">' + singkat(r.netto) + '</td><td title="' + rp(r.diterima) + '"><div class="small">' + r.pct + '%</div><div class="sx-bar" style="--c:' + (r.pct >= 100 ? 'var(--sx-hijau)' : 'var(--sx-primary)') + ';margin-top:.15rem"><i style="width:' + r.pct + '%"></i></div></td><td>' + pil(r.status) + '</td></tr>';
        });
        $('#t-baru').html(h || '<tr><td colspan="6">' + kosong('fas fa-inbox', 'Belum ada penjualan.') + '</td></tr>');
    }
    function peringkat() {
        var h = '', rows = PR === 'sales' ? D.sales : (PR === 'tipe' ? D.tipe : $.map(D.bayar, function (v, k) { return { nama: k, unit: v }; }));
        var maks = Math.max.apply(null, rows.map(function (r) { return r.unit; }).concat([1]));
        rows.forEach(function (r, i) {
            var t = PR === 'sales' && (r.t_unit || r.t_nilai), pct = t ? (r.t_unit ? r.unit / r.t_unit : r.netto / r.t_nilai) * 100 : r.unit / maks * 100;
            h += '<li><div class="d-flex align-items-center"><span class="sx-no' + (i < 3 && r.unit ? ' emas' : '') + '">' + (i + 1) + '</span><span class="text-truncate" style="max-width:60%" title="' + esc(r.nama) + '">' + esc(r.nama) + '</span>'
               + '<span class="ml-auto sx-angka"><b>' + r.unit + '</b> unit' + (r.netto !== undefined ? ' <span class="sx-muted">· ' + singkat(r.netto) + '</span>' : '') + '</span></div>'
               + '<div class="sx-bar" style="--c:' + (t ? (pct >= 100 ? 'var(--sx-hijau)' : 'var(--sx-ungu)') : 'var(--sx-primary)') + '"><i style="width:' + Math.min(100, pct).toFixed(1) + '%"></i></div>'
               + (t ? '<div class="small sx-muted mt-1">Target ' + (r.t_unit ? r.t_unit + ' unit' : '') + (r.t_unit && r.t_nilai ? ' / ' : '') + (r.t_nilai ? singkat(r.t_nilai) : '') + ' · ' + Math.round(pct) + '%</div>' : '') + '</li>';
        });
        $('#pr-list').html(h || '<li>' + kosong('fas fa-trophy', 'Belum ada penjualan pada periode ini.') + '</li>');
    }
    function tagih() {
        var h = '';
        D.tagih.forEach(function (r) {
            var ket = r.telat > 0 ? '<span class="sx-pil" style="--c:var(--sx-merah)">Telat ' + r.telat + ' hari</span>'
                    : (r.est ? '<span class="small sx-muted">Est. lunas ' + tgl(r.est) + '</span>' : '<span class="sx-pil" style="--c:var(--sx-kuning)">Belum ada est. lunas</span>');
            h += '<tr data-id="' + r.id + '"><td><b>' + esc(r.no_spk) + '</b><div class="small sx-muted text-truncate" style="max-width:180px">' + esc(r.konsumen) + ' · ' + esc(r.sales) + '</div></td><td class="r sx-angka">' + rp(r.sisa) + '</td><td>' + ket + '<div class="small sx-muted">' + esc(LABEL_ST[r.status] || r.status) + ' · umur ' + r.umur + ' hr</div></td></tr>';
        });
        $('#t-tagih').html(h || '<tr><td colspan="3">' + kosong('fas fa-check-circle', 'Tidak ada piutang terbuka.') + '</td></tr>');
        var tot = 0, w = { '0-30': 'var(--sx-hijau)', '31-60': 'var(--sx-kuning)', '61-90': 'var(--sx-oranye)', '> 90': 'var(--sx-merah)' }, bar = '', leg = '';
        $.each(D.umur, function (k, v) { tot += v; });
        $.each(D.umur, function (k, v) { if (tot && v) bar += '<i title="' + k + ' hari: ' + rp(v) + '" style="display:inline-block;height:100%;width:' + (v / tot * 100) + '%;background:' + w[k] + '"></i>'; leg += '<span class="mr-3"><span class="sx-titik d-inline-block mr-1" style="background:' + w[k] + '"></span>' + k + ' hr: <b>' + singkat(v) + '</b></span>'; });
        $('#umur-bar').html('<div class="sx-bar" style="height:10px;display:flex">' + bar + '</div><div class="small mt-2">' + leg + '</div>');
    }
    function stok() {
        var s = D.stok;
        if (!s) return $('#stok-box').html(kosong('fas fa-truck', 'Data stok chasis belum tersedia.'));
        var h = '<div class="d-flex align-items-end mb-2"><div><div class="small sx-muted">Unit di stok</div><div style="font-size:26px;font-weight:600" class="sx-angka">' + s.total + '</div></div>'
              + '<div class="ml-auto text-right small"><div><span class="sx-titik d-inline-block mr-1" style="background:var(--sx-primary)"></span>Sudah ada pemesan <b>' + s.dipesan + '</b></div><div><span class="sx-titik d-inline-block mr-1" style="background:var(--sx-abu)"></span>Siap dijual <b>' + s.bebas + '</b></div></div></div>'
              + '<div class="sx-bar" style="height:8px;display:flex"><i style="width:' + (s.total ? s.dipesan / s.total * 100 : 0) + '%;background:var(--sx-primary);border-radius:0"></i></div>'
              + '<div class="d-flex text-center mt-3 mb-2" style="gap:.4rem">';
        var w = { '0-30': 'var(--sx-hijau)', '31-90': 'var(--sx-kuning)', '> 90': 'var(--sx-merah)' };
        $.each(s.umur, function (k, v) { h += '<div class="flex-fill rounded p-2" style="background:var(--sx-hover)"><div class="sx-angka" style="font-size:17px;font-weight:600;color:' + w[k] + '">' + v + '</div><div class="small sx-muted">' + k + ' hari</div></div>'; });
        h += '</div><div class="small sx-muted mt-2 mb-1">Tipe terbanyak di stok</div><ul class="sx-daftar">';
        $.each(s.tipe, function (k, v) { h += '<li><span class="text-truncate" style="max-width:75%" title="' + esc(k) + '">' + esc(k) + '</span><span class="t">' + v + '</span></li>'; });
        $('#stok-box').html(h + '</ul>');
    }
    function perlu() {
        var p = D.perhatian, item = [
            ['fas fa-clock', 'merah', 'Piutang lewat jatuh tempo', p.telat, PU + '?piutang=Y'],
            ['fas fa-file-export', 'ungu', 'Penjualan belum diposting ke akuntansi', p.belum_posting, LAP + '?periode=' + D.periode],
            ['fas fa-calendar-times', 'kuning', 'Piutang tanpa estimasi tanggal lunas', p.tanpa_est, PU + '?piutang=Y'],
            ['fas fa-file-signature', 'biru', 'SPK 60 hari terakhir belum dicatat penjualan', p.spk_belum, '<?php echo site_url('ListSpk'); ?>'],
            ['fas fa-hourglass-half', 'oranye', 'Chasis di stok lebih dari 90 hari', p.stok_lama, '<?php echo site_url('Chasis'); ?>']
        ], h = '';
        item.forEach(function (i) { if (i[3] === null || i[3] === undefined) return; h += '<a href="' + i[4] + '"><span class="sx-ico kecil w-' + (i[3] ? i[1] : 'hijau') + '"><i class="' + (i[3] ? i[0] : 'fas fa-check') + '"></i></span><span>' + esc(i[2]) + '</span><b class="sx-angka" style="color:' + (i[3] ? 'var(--sx-teks)' : 'var(--sx-hijau)') + '">' + i[3] + '</b></a>'; });
        $('#perlu-box').html(h || kosong('fas fa-check-circle', 'Semua beres.'));
    }

    /* ================= interaksi ================= */
    $('#f-periode, #f-wilayah, #f-sales').on('change', muat);
    $('#mkd-muat').on('click', muat);
    $('#g-mode').on('click', 'button', function () { $(this).addClass('aktif').siblings().removeClass('aktif'); MODE = $(this).data('m'); if (D) grafik(); });
    $('#pr-mode').on('click', 'button', function () { $(this).addClass('aktif').siblings().removeClass('aktif'); PR = $(this).data('m'); if (D) peringkat(); });
    $('#t-baru, #t-tagih').on('click', 'tr[data-id]', function () { location.href = PU + '?id=' + $(this).data('id'); });
    $('#mkd-kpi').on('click', '.ke', function (e) {
        e.preventDefault(); var k = $(this).data('ke'), f = filter();
        location.href = k === 'piutang' ? PU + '?piutang=Y' : (k === 'jual' ? PU + '?bulan=' + f.periode : LAP + '?periode=' + f.periode + (f.wilayah ? '&wilayah=' + encodeURIComponent(f.wilayah) : ''));
    });
    $('#mkd-lap').on('click', function () { this.href = LAP + '?periode=' + $('#f-periode').val(); });
    var tunda; $(window).on('resize', function () { clearTimeout(tunda); tunda = setTimeout(function () { if (D) grafik(); }, 150); });
    // dalam mode gelap / terang yang diganti tanpa muat ulang, warna mengikuti token CSS otomatis

    /* ================= target ================= */
    function angka(v) { return Number(String(v || '').replace(/[^\d]/g, '')) || 0; }
    function barisTarget(r) {
        return '<tr><td><input name="nama[]" class="form-control form-control-sm" value="' + esc(r.nama) + '" maxlength="60"' + (r.nama ? ' readonly' : '') + ' required></td>'
             + '<td><input name="unit[]" type="number" min="0" class="form-control form-control-sm text-right tg-u" value="' + (r.unit || '') + '" placeholder="0"></td>'
             + '<td><input name="nilai[]" inputmode="numeric" class="form-control form-control-sm text-right tg-n" value="' + (r.nilai ? Math.round(r.nilai).toLocaleString('id-ID') : '') + '" placeholder="0"></td></tr>';
    }
    function totalTarget() { var u = 0, n = 0; $('.tg-u').each(function () { u += +this.value || 0; }); $('.tg-n').each(function () { n += angka(this.value); }); $('#tg-tu').text(u); $('#tg-tn').text(rp(n)); }
    function bukaTarget(salin) {
        var p = $('#f-periode').val(), b = p.split('-');
        $('#tg-per').text(BLN[+b[1] - 1] + ' ' + b[0]);
        $.getJSON(URL + 'target', { periode: p, salin: salin ? 'Y' : '' }).done(function (r) {
            $('#tg-body').html(r.data.map(barisTarget).join('')); totalTarget(); $('#mkd-target').modal('show');
        }).fail(function () { pesan(false, 'Target tidak dapat dimuat.'); });
    }
    $('#mkd-target-btn').on('click', function () { bukaTarget(false); });
    $('#tg-salin').on('click', function () { bukaTarget(true); });
    $('#tg-tambah').on('click', function () { $('#tg-body').append(barisTarget({ nama: '' })); $('#tg-body tr:last input:first').focus(); });
    $('#mkd-target-f').on('input', '.tg-u, .tg-n', totalTarget)
        .on('blur', '.tg-n', function () { var v = angka(this.value); this.value = v ? v.toLocaleString('id-ID') : ''; })
        .on('submit', function (e) {
            e.preventDefault();
            var d = $(this).serializeArray().map(function (x) { if (x.name === 'nilai[]') x.value = angka(x.value); return x; });
            d.push({ name: 'periode', value: $('#f-periode').val() });
            $.post(URL + 'target_simpan', $.param(d), null, 'json').done(function (r) {
                if (!r.status) return pesan(false, r.pesan);
                $('#mkd-target').modal('hide'); pesan(true, r.pesan); muat();
            }).fail(function (x) { pesan(false, (x.responseJSON && x.responseJSON.pesan) || 'Target gagal disimpan.'); });
        });

    muat();
});
</script>
