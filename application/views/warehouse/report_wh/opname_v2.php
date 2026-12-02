<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Report Stock Opname — ringkasan, barang selisih, analisis, arsip lama */
$e = function ($s) { return html_escape((string) $s); };
?>
<style>
.so-kpi { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: .75rem; margin-bottom: 1rem; }
.so-kpi > div { background: var(--top-surface); border: 1px solid var(--top-line); border-radius: 1rem; padding: .8rem 1rem; box-shadow: var(--top-shadow); }
.so-kpi small { display: block; color: var(--top-muted); font-size: 11.5px; } .so-kpi b { font-size: 19px; font-weight: 600; display: block; }
.so-kpi em { font-style: normal; font-size: 11.5px; color: var(--top-muted); }
.so-kpi .plus { color: #15803d; } .so-kpi .min { color: #b91c1c; }
.so-tab { display: flex; flex-wrap: wrap; gap: .3rem; border-bottom: 1px solid var(--top-line); margin: -.25rem 0 1rem; }
.so-tab button { border: 0; background: none; padding: .55rem .9rem; color: var(--top-muted); font-weight: 500; border-bottom: 2px solid transparent; margin-bottom: -1px; }
.so-tab button.aktif { color: var(--top-accent); border-bottom-color: var(--top-accent); }
.so-pane { display: none; } .so-pane.aktif { display: block; }
.so-t { font-size: 12.5px; } .so-t th { font-size: 11px; white-space: nowrap; } .so-t td { vertical-align: middle; }
.so-t .nw, .so-t td:first-child { white-space: nowrap; }
.so-t .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
.so-plus { color: #15803d; } .so-min { color: #b91c1c; } .so-sub { color: var(--top-muted); font-size: 11px; }
.so-bar { position: relative; height: 16px; min-width: 90px; background: var(--top-line-2); border-radius: 999px; overflow: hidden; }
.so-bar span { position: absolute; left: 0; top: 0; bottom: 0; background: var(--top-accent); opacity: .85; }
.so-bar em { position: relative; font-style: normal; font-size: 10.5px; padding-left: .4rem; color: var(--top-text); line-height: 16px; }
.so-akurasi { font-weight: 600; } .so-akurasi.baik { color: #15803d; } .so-akurasi.sedang { color: #b45309; } .so-akurasi.buruk { color: #b91c1c; }
.so-rek { font-size: 12.5px; color: var(--top-muted); } .so-rek li { margin-bottom: .25rem; }
tr.so-klik { cursor: pointer; }
@media (max-width: 1199.98px) { .so-kpi { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 575.98px) { .so-kpi { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media print {
  .main-sidebar, .main-header, .top-footer, .sx-nav-bawah, .so-filter, .so-tab, .so-noprint, .top-content-header .breadcrumb { display: none !important; }
  .content-wrapper { margin: 0 !important; padding: 0 !important; } .so-pane { display: none !important; } .so-pane.aktif { display: block !important; }
  .card { box-shadow: none !important; border: 1px solid #ddd !important; } .so-t { font-size: 10px; }
}
</style>

<div class="card so-filter">
    <div class="card-body pb-2">
        <form class="form-row align-items-end" id="so-f" onsubmit="return false" autocomplete="off">
            <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Dari</label><input type="date" class="form-control form-control-sm" name="dari" value="<?php echo $e($f['dari']); ?>"></div>
            <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Sampai</label><input type="date" class="form-control form-control-sm" name="sampai" value="<?php echo $e($f['sampai']); ?>"></div>
            <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Gudang</label><select class="form-control form-control-sm" name="lokasi"><option value="">Semua gudang</option>
                <?php foreach ($lokasi as $k => $v) { ?><option value="<?php echo $k; ?>"<?php echo $f['lokasi'] === $k ? ' selected' : ''; ?>><?php echo $e($v); ?></option><?php } ?></select></div>
            <div class="col-6 col-md-3 mb-2"><label class="small mb-1">Status dokumen</label><select class="form-control form-control-sm" name="status">
                <option value="">Semua status</option><option value="AKTIF"<?php echo $f['status'] === 'AKTIF' ? ' selected' : ''; ?>>Semua kecuali Batal</option>
                <?php foreach ($status as $k => $v) { ?><option value="<?php echo $k; ?>"<?php echo $f['status'] === $k ? ' selected' : ''; ?>><?php echo $e($v); ?></option><?php } ?></select></div>
            <div class="col-md-3 mb-2 d-flex" style="gap:.35rem">
                <button type="button" class="btn btn-sm btn-primary" id="so-cari"><i class="fas fa-search mr-1"></i>Tampilkan</button>
                <button type="button" class="btn btn-sm btn-light border" id="so-xls"><i class="fas fa-file-excel mr-1"></i>Excel</button>
                <button type="button" class="btn btn-sm btn-light border" onclick="window.print()"><i class="fas fa-print mr-1"></i>Cetak</button>
            </div>
        </form>
    </div>
</div>

<div class="so-kpi">
    <div><small>Dokumen</small><b id="k-dok">–</b><em id="k-dok2"></em></div>
    <div><small>Item dihitung</small><b id="k-item">–</b><em id="k-item2"></em></div>
    <div><small>Akurasi item</small><b id="k-akur">–</b><em>item cocok ÷ item dihitung</em></div>
    <div><small>Selisih lebih</small><b class="plus" id="k-lebih">–</b><em id="k-lebih2"></em></div>
    <div><small>Selisih kurang</small><b class="min" id="k-kurang">–</b><em id="k-kurang2"></em></div>
    <div><small>Neto · akurasi nilai</small><b id="k-neto">–</b><em id="k-akurn"></em></div>
</div>

<div class="card"><div class="card-body">
    <div class="so-tab" id="so-tab">
        <button type="button" class="aktif" data-t="dok"><i class="fas fa-file-alt mr-1"></i>Ringkasan dokumen</button>
        <button type="button" data-t="brg"><i class="fas fa-boxes mr-1"></i>Barang selisih</button>
        <button type="button" data-t="ana"><i class="fas fa-chart-bar mr-1"></i>Analisis</button>
        <?php if ($ada_arsip) { ?><button type="button" data-t="lama"><i class="fas fa-archive mr-1"></i>Arsip opname lama</button><?php } ?>
    </div>

    <div class="so-pane aktif" data-p="dok">
        <div class="table-responsive"><table class="table table-sm table-hover so-t mb-2"><thead><tr>
            <th>No. SO</th><th>Tanggal</th><th>Gudang · cakupan</th><th>Status</th><th>Progres hitung</th><th class="num">Cocok</th><th class="num">Selisih</th>
            <th class="num">Akurasi item</th><th class="num">Nilai sistem</th><th class="num">Lebih / kurang</th><th class="num">Neto</th><th class="num">Akurasi nilai</th><th>Posting</th>
        </tr></thead><tbody id="t-dok"></tbody></table></div>
        <div class="so-sub so-noprint">Klik baris untuk melihat barang selisih dokumen itu. Nilai = selisih × harga saat penghitungan dimulai (snapshot). Dokumen <b>Batal</b> tidak ikut dihitung di kartu atas.</div>
    </div>

    <div class="so-pane" data-p="brg">
        <form class="form-row align-items-end mb-2 so-noprint" id="so-fb" onsubmit="return false">
            <input type="hidden" name="id" id="fb-id" value="">
            <div class="col-6 col-md-2 mb-1"><label class="small mb-1">Tampilkan</label><select class="form-control form-control-sm" name="tampil">
                <option value="selisih">Semua selisih</option><option value="kurang">Selisih kurang</option><option value="lebih">Selisih lebih</option><option value="ulang">Dihitung ulang</option><option value="belum">Belum dihitung</option><option value="semua">Semua barang</option></select></div>
            <div class="col-6 col-md-3 mb-1"><label class="small mb-1">Kategori</label><select class="form-control form-control-sm" name="kategori"><option value="">Semua kategori</option>
                <?php foreach ($kategori as $k) { ?><option><?php echo $e($k->kategori); ?></option><?php } ?></select></div>
            <div class="col-6 col-md-2 mb-1"><label class="small mb-1">Urutkan</label><select class="form-control form-control-sm" name="urut">
                <option value="nilai">Nilai selisih terbesar</option><option value="qty">Qty selisih terbesar</option><option value="rak">Dokumen &amp; rak</option><option value="part">No. part</option></select></div>
            <div class="col-6 col-md-3 mb-1"><label class="small mb-1">Cari</label><input type="search" class="form-control form-control-sm" name="q" placeholder="No. part, nama, rak"></div>
            <div class="col-md-2 mb-1"><span class="badge badge-info d-none" id="fb-dok"></span></div>
        </form>
        <div class="table-responsive"><table class="table table-sm table-hover so-t mb-1"><thead><tr>
            <th>No. SO</th><th>Gudang</th><th>Rak</th><th>No. part</th><th>Nama part</th><th>Kategori</th><th class="num">Stok sistem</th><th class="num">Hitung 1</th><th class="num">Hitung 2</th><th class="num">Fisik</th>
            <th class="num">Selisih</th><th class="num">Harga</th><th class="num">Nilai selisih</th><th>Penghitung</th>
        </tr></thead><tbody id="t-brg"></tbody></table></div>
        <div class="so-sub" id="brg-info"></div>
    </div>

    <div class="so-pane" data-p="ana">
        <div class="row">
            <div class="col-xl-7">
                <h6 class="font-weight-bold">Per kategori</h6>
                <div class="table-responsive"><table class="table table-sm so-t"><thead><tr><th>Kategori</th><th class="num">Dihitung</th><th class="num">Selisih</th><th>Akurasi item</th><th class="num">Lebih</th><th class="num">Kurang</th><th class="num">Neto</th><th class="num">Akurasi nilai</th></tr></thead><tbody id="t-kat"></tbody></table></div>
            </div>
            <div class="col-xl-5">
                <h6 class="font-weight-bold">Rak paling bermasalah</h6>
                <div class="table-responsive"><table class="table table-sm so-t"><thead><tr><th>Gudang</th><th>Rak (3 huruf awal)</th><th class="num">Dihitung</th><th class="num">Selisih</th><th class="num">Akurasi</th><th class="num">Nilai kotor</th></tr></thead><tbody id="t-rak"></tbody></table></div>
                <div class="card bg-light border-0 mt-2 so-noprint"><div class="card-body py-2">
                    <div class="font-weight-bold small mb-1"><i class="fas fa-lightbulb text-warning mr-1"></i>Cara membaca &amp; tindak lanjut</div>
                    <ul class="so-rek pl-3 mb-0">
                        <li>Target akurasi item gudang suku cadang yang sehat ≥ <b>95%</b>; akurasi nilai ≥ <b>98%</b>.</li>
                        <li>Barang yang <b>berulang selisih</b> di beberapa opname biasanya karena satuan salah, part pengganti/superseded, atau pengeluaran tanpa dokumen. Telusuri di Kartu Stok.</li>
                        <li>Rak dengan akurasi rendah: rapikan label QR rak &amp; jadwalkan <b>cycle count</b> lebih sering (cakupan "Per kode rak").</li>
                        <li>Barang kelas A dihitung tiap bulan (cakupan "Barang kelas A"), sisanya per kuartal.</li>
                    </ul>
                </div></div>
            </div>
        </div>
        <h6 class="font-weight-bold mt-3">Barang berulang selisih (≥ 2 dokumen)</h6>
        <div class="table-responsive"><table class="table table-sm so-t"><thead><tr><th>No. part</th><th>Nama part</th><th>Kategori</th><th class="num">Dihitung</th><th class="num">Selisih</th><th class="num">Qty neto</th><th class="num">Nilai neto</th><th>Dokumen</th></tr></thead><tbody id="t-ulang"></tbody></table></div>
    </div>

    <?php if ($ada_arsip) { ?>
    <div class="so-pane" data-p="lama">
        <div class="alert alert-light border small">Data dari menu Stock Opname <b>lama</b> (sudah tidak dipakai). Hanya untuk dibaca; tidak ada lagi tombol "generate" yang menimpa stok tanpa jejak.</div>
        <div class="table-responsive"><table class="table table-sm table-hover so-t"><thead><tr><th>No. opname</th><th>Tanggal</th><th>Kelompok</th><th>Keterangan</th><th class="num">Item</th><th class="num">Selisih</th><th>Status</th><th>Pembuat</th></tr></thead><tbody id="t-lama"></tbody></table></div>
        <div id="t-lama-d"></div>
    </div>
    <?php } ?>
</div></div>

<script>
$(function () {
    var BASE = TOP.siteUrl + <?php echo json_encode($base . '/'); ?>, OPNAME = TOP.siteUrl + 'OpnameStok/lihat/';
    var LOK = <?php echo json_encode($lokasi); ?>, ST = <?php echo json_encode($status); ?>;
    var WARNA = { DRAFT: 'secondary', HITUNG: 'info', REVIEW: 'warning', DISETUJUI: 'success', BATAL: 'dark' };
    var tab = 'dok', muatTab = {};
    function esc(t) { return $('<div>').text(t == null ? '' : String(t)).html(); }
    function n(x, d) { return x == null || x === '' ? '' : (+x).toLocaleString('id-ID', { minimumFractionDigits: d || 0, maximumFractionDigits: d == null ? 3 : d }); }
    function rp(x) { x = +x || 0; if (Math.abs(x) < 0.5) return '-'; return (x < 0 ? '(' : '') + Math.round(Math.abs(x)).toLocaleString('id-ID') + (x < 0 ? ')' : ''); }
    function sgn(x) { x = +x || 0; return '<span class="' + (x > 0 ? 'so-plus' : x < 0 ? 'so-min' : '') + '">' + rp(x) + '</span>'; }
    function tgl(t) { if (!t) return ''; var d = String(t).substr(0, 10).split('-'); return d[2] + '-' + d[1] + '-' + d[0]; }
    function akur(x) { if (x == null) return '<span class="so-sub">–</span>'; var c = x >= 95 ? 'baik' : x >= 85 ? 'sedang' : 'buruk'; return '<span class="so-akurasi ' + c + '">' + n(x, 1) + '%</span>'; }
    function f() { var o = {}; $.each($('#so-f').serializeArray(), function (i, x) { o[x.name] = x.value; }); return o; }
    function fb() { var o = f(); $.each($('#so-fb').serializeArray(), function (i, x) { o[x.name] = x.value; }); return o; }

    function ringkasan() {
        $('#t-dok').html('<tr><td colspan="14" class="text-muted">Memuat…</td></tr>');
        $.getJSON(BASE + 'ringkasan', f()).done(function (d) {
            var t = d.total;
            $('#k-dok').text(n(t.dokumen, 0)); $('#k-dok2').text(n(t.disetujui, 0) + ' disetujui');
            $('#k-item').text(n(t.dihitung, 0)); $('#k-item2').text('dari ' + n(t.item, 0) + ' item · ' + n(t.hitung_ulang, 0) + ' hitung ulang');
            $('#k-akur').html(akur(t.akurasi_item));
            $('#k-lebih').text(rp(t.nilai_lebih)); $('#k-lebih2').text('+' + n(t.qty_lebih) + ' unit');
            $('#k-kurang').text(rp(t.nilai_kurang)); $('#k-kurang2').text(n(t.qty_kurang) + ' unit');
            $('#k-neto').html(sgn(t.nilai_neto)); $('#k-akurn').html('akurasi nilai ' + (t.akurasi_nilai == null ? '–' : n(t.akurasi_nilai, 1) + '%') + ' · nilai sistem ' + rp(t.nilai_buku));
            var h = '';
            $.each(d.dokumen, function (i, r) {
                h += '<tr class="so-klik" data-id="' + r.id + '" data-no="' + esc(r.no_so) + '"><td><b>' + esc(r.no_so) + '</b><div class="so-sub">' + esc(r.dibuat_oleh) + '</div></td><td class="nw">' + tgl(r.tgl) + '</td>'
                    + '<td>' + esc(LOK[r.lokasi] || r.lokasi) + '<div class="so-sub">' + esc(r.cakupan) + (r.filter && r.cakupan !== 'PILIH' ? ' · ' + esc(r.filter) : '') + '</div></td>'
                    + '<td><span class="badge badge-' + (WARNA[r.status] || 'light') + '">' + esc(ST[r.status] || r.status) + '</span></td>'
                    + '<td><div class="so-bar"><span style="width:' + r.progres + '%"></span><em>' + n(r.dihitung, 0) + ' / ' + n(r.item, 0) + '</em></div></td>'
                    + '<td class="num">' + n(r.cocok, 0) + '</td><td class="num">' + n(r.selisih, 0) + (r.hitung_ulang ? '<div class="so-sub">' + n(r.hitung_ulang, 0) + ' hitung ulang</div>' : '') + '</td><td class="num">' + akur(r.akurasi_item) + '</td>'
                    + '<td class="num">' + rp(r.nilai_buku) + '</td><td class="num"><span class="so-plus">' + rp(r.nilai_lebih) + '</span><br><span class="so-min">' + rp(r.nilai_kurang) + '</span></td><td class="num">' + sgn(r.nilai_neto) + '</td>'
                    + '<td class="num">' + akur(r.akurasi_nilai) + '</td><td>' + (r.tgl_posting ? tgl(r.tgl_posting) + '<div class="so-sub">' + esc(r.disetujui_oleh) + (r.no_ref_jurnal ? ' · ' + esc(r.no_ref_jurnal) : '') + '</div>' : '<span class="so-sub">belum</span>')
                    + ' <a class="so-noprint" href="' + OPNAME + r.id + '" target="_blank" title="Buka dokumen" onclick="event.stopPropagation()"><i class="fas fa-external-link-alt"></i></a></td></tr>';
            });
            $('#t-dok').html(h || '<tr><td colspan="14" class="text-center text-muted py-4">Tidak ada dokumen stock opname pada filter ini.</td></tr>');
        });
    }
    function barang() {
        $('#t-brg').html('<tr><td colspan="14" class="text-muted">Memuat…</td></tr>');
        $.getJSON(BASE + 'barang', fb()).done(function (d) {
            var h = '';
            $.each(d.rows, function (i, r) {
                h += '<tr><td>' + esc(r.no_so) + '<div class="so-sub">' + tgl(r.tgl) + '</div></td><td>' + esc(LOK[r.lokasi] || r.lokasi) + '</td><td>' + esc(r.rak) + '</td><td><b>' + esc(r.no_part) + '</b></td>'
                    + '<td>' + esc(r.nama_part) + (r.catatan ? '<div class="so-sub">' + esc(r.catatan) + '</div>' : '') + '</td><td>' + esc(r.kategori) + '</td>'
                    + '<td class="num">' + n(r.stok_snapshot) + '</td><td class="num">' + n(r.hitung1) + '</td><td class="num">' + n(r.hitung2) + '</td><td class="num"><b>' + (r.fisik == null ? '<span class="so-sub">belum</span>' : n(r.fisik)) + '</b></td>'
                    + '<td class="num">' + (r.sel == null ? '' : '<b class="' + (+r.sel > 0 ? 'so-plus' : +r.sel < 0 ? 'so-min' : '') + '">' + (+r.sel > 0 ? '+' : '') + n(r.sel) + '</b>') + '</td>'
                    + '<td class="num">' + rp(r.harga) + '</td><td class="num">' + (r.nilai == null ? '' : sgn(r.nilai)) + '</td><td class="so-sub nw">' + esc(r.penghitung) + '</td></tr>';
            });
            $('#t-brg').html(h || '<tr><td colspan="14" class="text-center text-muted py-4">Tidak ada barang pada filter ini.</td></tr>');
            $('#brg-info').text(d.jumlah > d.rows.length ? 'Menampilkan ' + d.rows.length + ' dari ' + n(d.jumlah, 0) + ' baris. Gunakan Excel untuk semua baris.' : n(d.jumlah, 0) + ' baris.');
        });
    }
    function analisis() {
        $.getJSON(BASE + 'analisis', f()).done(function (d) {
            var h = '';
            $.each(d.kategori, function (i, r) { h += '<tr><td>' + esc(r.kategori) + '</td><td class="num">' + n(r.dihitung, 0) + '</td><td class="num">' + n(r.selisih, 0) + '</td><td><div class="so-bar"><span style="width:' + (r.akurasi_item || 0) + '%"></span><em>' + (r.akurasi_item == null ? '–' : n(r.akurasi_item, 1) + '%') + '</em></div></td><td class="num so-plus">' + rp(r.nilai_lebih) + '</td><td class="num so-min">' + rp(r.nilai_kurang) + '</td><td class="num">' + sgn(r.nilai_neto) + '</td><td class="num">' + akur(r.akurasi_nilai) + '</td></tr>'; });
            $('#t-kat').html(h || '<tr><td colspan="8" class="text-muted">Belum ada data.</td></tr>');
            h = '';
            $.each(d.rak, function (i, r) { h += '<tr><td>' + esc(LOK[r.lokasi] || r.lokasi) + '</td><td><b>' + esc(r.rak) + '</b></td><td class="num">' + n(r.dihitung, 0) + '</td><td class="num">' + n(r.selisih, 0) + '</td><td class="num">' + akur(r.akurasi_item) + '</td><td class="num">' + rp(r.nilai_lebih - r.nilai_kurang) + '</td></tr>'; });
            $('#t-rak').html(h || '<tr><td colspan="6" class="text-muted">Tidak ada selisih.</td></tr>');
            h = '';
            $.each(d.berulang, function (i, r) { h += '<tr><td><b>' + esc(r.no_part) + '</b></td><td>' + esc(r.nama_part) + '</td><td>' + esc(r.kategori) + '</td><td class="num">' + r.dok_dihitung + '</td><td class="num"><b class="so-min">' + r.dok_selisih + '×</b></td><td class="num">' + n(r.qty_neto) + '</td><td class="num">' + sgn(r.nilai_neto) + '</td><td class="so-sub">' + esc(r.dokumen) + '</td></tr>'; });
            $('#t-ulang').html(h || '<tr><td colspan="8" class="text-muted">Tidak ada barang yang selisih di lebih dari satu dokumen.</td></tr>');
        });
    }
    function lama() {
        $.getJSON(BASE + 'arsip', f()).done(function (d) {
            var h = '';
            $.each(d.rows || [], function (i, r) { h += '<tr class="so-klik" data-lama="' + esc(r.id_opname) + '"><td><b>' + esc(r.id_opname) + '</b></td><td>' + tgl(r.tgl_opname) + '</td><td>' + esc(r.kelompok) + '</td><td>' + esc(r.keterangan) + '</td><td class="num">' + n(r.item, 0) + '</td><td class="num">' + n(r.selisih, 0) + '</td><td>' + (r.status === 'Y' ? 'Sudah generate' : 'Belum') + '</td><td>' + esc(r.pembuat) + '</td></tr>'; });
            $('#t-lama').html(h || '<tr><td colspan="8" class="text-muted">Tidak ada arsip pada periode ini (ubah tanggal "Dari").</td></tr>'); $('#t-lama-d').empty();
        });
    }
    var fungsi = { dok: ringkasan, brg: barang, ana: analisis, lama: lama };
    function segarkan() { muatTab = {}; ringkasan(); if (tab !== 'dok') { fungsi[tab](); } muatTab[tab] = 1; }
    $('#so-tab').on('click', 'button', function () {
        tab = $(this).data('t'); $(this).addClass('aktif').siblings().removeClass('aktif');
        $('.so-pane').removeClass('aktif').filter('[data-p=' + tab + ']').addClass('aktif');
        if (!muatTab[tab]) { fungsi[tab](); muatTab[tab] = 1; }
    });
    $('#so-cari').on('click', segarkan);
    $('#so-f').on('change', 'select, input', segarkan);
    var tq; $('#so-fb').on('change', 'select', barang).on('input', 'input[name=q]', function () { clearTimeout(tq); tq = setTimeout(barang, 350); });
    $('#t-dok').on('click', 'tr.so-klik', function () {
        $('#fb-id').val($(this).data('id')); $('#fb-dok').removeClass('d-none').html(esc($(this).data('no')) + ' <a href="#" id="fb-lepas" class="text-white ml-1">&times;</a>');
        muatTab.brg = 0; $('#so-tab button[data-t=brg]').trigger('click');
    });
    $('#so-fb').on('click', '#fb-lepas', function (e) { e.preventDefault(); $('#fb-id').val(''); $('#fb-dok').addClass('d-none'); barang(); });
    $('#t-lama').on('click', 'tr.so-klik', function () {
        var id = $(this).data('lama');
        $.getJSON(BASE + 'arsip', { id_opname: id }).done(function (d) {
            var h = '<h6 class="font-weight-bold mt-2">' + esc(id) + '</h6><div class="table-responsive"><table class="table table-sm so-t"><thead><tr><th>No. part</th><th>Nama</th><th>Kelompok</th><th>Lokasi</th><th class="num">Stok lama</th><th class="num">Fisik</th><th class="num">Selisih</th></tr></thead><tbody>';
            $.each(d.rows, function (i, r) { h += '<tr><td>' + esc(r.no_part) + '</td><td>' + esc(r.nama_part) + '</td><td>' + esc(r.kelompok) + '</td><td>' + esc(r.lokasi) + '</td><td class="num">' + n(r.stok_lama) + '</td><td class="num">' + n(r.stok_fisik) + '</td><td class="num">' + sgn(r.sel) + '</td></tr>'; });
            $('#t-lama-d').html(h + '</tbody></table></div>');
        });
    });
    $('#so-xls').on('click', function () {
        var j = tab === 'brg' ? 'barang' : tab === 'ana' ? 'analisis' : 'ringkasan';
        location = BASE + 'ekspor?' + $.param($.extend(tab === 'brg' ? fb() : f(), { jenis: j }));
    });
    ringkasan(); muatTab.dok = 1;
});
</script>
