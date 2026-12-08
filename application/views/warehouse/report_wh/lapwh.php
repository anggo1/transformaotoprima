<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Tampilan report gudang v14 (dipakai 8 report). Definisi kolom/kartu/rekap: libraries/Lapwh_report.php */
$e = function ($s) { return html_escape((string) $s); };
$adaLok = false; foreach ($d['kolom'] as $c) if ($c[2] === 'lok') $adaLok = true;
$adaLok = $adaLok || $base === 'ReportWhPerbarang';
?>
<style>
.lw-kpi { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: .75rem; margin-bottom: 1rem; }
.lw-kpi > div { background: var(--top-surface); border: 1px solid var(--top-line); border-radius: 1rem; padding: .75rem 1rem; box-shadow: var(--top-shadow); }
.lw-kpi small { display: block; color: var(--top-muted); font-size: 11.5px; } .lw-kpi b { display: block; font-size: 18px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.lw-kpi em { font-style: normal; font-size: 11px; color: var(--top-muted); } .lw-kpi .warn b { color: #b45309; }
.lw-tab { display: flex; flex-wrap: wrap; gap: .3rem; border-bottom: 1px solid var(--top-line); margin-bottom: .75rem; }
.lw-tab button { border: 0; background: none; padding: .5rem .85rem; color: var(--top-muted); font-weight: 500; border-bottom: 2px solid transparent; margin-bottom: -1px; }
.lw-tab button.aktif { color: var(--top-accent); border-bottom-color: var(--top-accent); }
.lw-pane { display: none; } .lw-pane.aktif { display: block; }
.lw-t { font-size: 12.5px; } .lw-t th { font-size: 11px; white-space: nowrap; cursor: pointer; user-select: none; } .lw-t th.urut::after { content: ' ▾'; } .lw-t th.urut.naik::after { content: ' ▴'; }
.lw-t td { vertical-align: middle; } .lw-t .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; } .lw-t .nw { white-space: nowrap; }
.lw-t tfoot td { font-weight: 600; border-top: 2px solid var(--top-line); background: var(--top-line-2); }
.lw-t tbody tr { cursor: pointer; }
.lw-sub { color: var(--top-muted); font-size: 11.5px; }
.lw-st { display: inline-block; font-size: 11px; font-weight: 600; padding: .12rem .5rem; border-radius: 999px; white-space: nowrap; background: #eef0f3; color: #475467; }
.lw-st.hijau { background: #e7f6ee; color: #0f7a46; } .lw-st.kuning { background: #fff4e5; color: #b54708; } .lw-st.merah { background: #fdecec; color: #b42318; } .lw-st.biru { background: #e8f0fd; color: #1d4ed8; }
.top-dark .lw-st { background: rgba(255,255,255,.08) !important; color: #e5e7eb !important; }
.lw-cek { color: #b45309; font-size: 11.5px; } .lw-merah { color: #b91c1c; font-weight: 600; }
.lw-bar { position: relative; height: 15px; min-width: 70px; background: var(--top-line-2); border-radius: 999px; overflow: hidden; }
.lw-bar span { position: absolute; left: 0; top: 0; bottom: 0; background: var(--top-accent); opacity: .85; } .lw-bar em { position: relative; font-style: normal; font-size: 10.5px; padding-left: .4rem; line-height: 15px; }
.lw-rk { display: flex; flex-wrap: wrap; gap: .35rem; margin-bottom: .6rem; }
.lw-rk button { border: 1px solid var(--top-line); background: var(--top-surface); color: var(--top-muted); border-radius: 999px; padding: .2rem .75rem; font-size: 12.5px; }
.lw-rk button.aktif { background: var(--top-accent); border-color: var(--top-accent); color: #fff; }
.lw-catatan { font-size: 12px; color: var(--top-muted); }
@media (max-width: 1199.98px) { .lw-kpi { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 575.98px) { .lw-kpi { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media print {
  .main-sidebar, .main-header, .top-footer, .sx-nav-bawah, .lw-filter, .lw-tab, .lw-noprint, .breadcrumb { display: none !important; }
  .content-wrapper { margin: 0 !important; } .card { box-shadow: none !important; } .lw-t { font-size: 9.5px; } .lw-pane { display: none !important; } .lw-pane.aktif { display: block !important; }
}
</style>

<div class="card lw-filter"><div class="card-body pb-2">
    <form class="form-row align-items-end" id="lw-f" onsubmit="return false" autocomplete="off">
        <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Dari</label><input type="date" class="form-control form-control-sm" name="dari" value="<?php echo $e($f['dari']); ?>"></div>
        <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Sampai</label><input type="date" class="form-control form-control-sm" name="sampai" value="<?php echo $e($f['sampai']); ?>"></div>
        <?php if ($adaLok) { ?><div class="col-6 col-md-2 mb-2"><label class="small mb-1">Gudang</label><select class="form-control form-control-sm" name="lokasi"><option value="">Semua gudang</option>
            <?php foreach ($lokasi as $k => $v) { ?><option value="<?php echo $k; ?>"><?php echo $e($v); ?></option><?php } ?></select></div><?php } ?>
        <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Status / jenis</label><select class="form-control form-control-sm" name="status">
            <?php if (empty($d['status_wajib'])) { ?><option value="">Semua</option><?php } ?>
            <?php foreach ($d['status'] as $k => $v) { ?><option value="<?php echo $e($k); ?>"><?php echo $e($v); ?></option><?php } ?></select></div>
        <?php if ($d['kontak'] !== '' && $kontak) { ?><div class="col-md-2 mb-2"><label class="small mb-1"><?php echo $e($d['kontak']); ?></label><select class="form-control form-control-sm" name="kontak"><option value="">Semua</option>
            <?php foreach ($kontak as $k) { ?><option value="<?php echo $e($k[0]); ?>"><?php echo $e($k[1]); ?></option><?php } ?></select></div><?php } ?>
        <div class="col-md-2 mb-2"><label class="small mb-1">Cari</label><input type="search" class="form-control form-control-sm" name="q" placeholder="No. dokumen, nama, ref…"></div>
        <div class="col-12 col-xl-auto mb-2 d-flex flex-wrap" style="gap:.35rem">
            <button type="button" class="btn btn-sm btn-primary" id="lw-cari"><i class="fas fa-search mr-1"></i>Tampilkan</button>
            <div class="btn-group btn-group-sm"><button type="button" class="btn btn-light border dropdown-toggle" data-toggle="dropdown"><i class="fas fa-file-excel mr-1"></i>Excel</button>
                <div class="dropdown-menu"><a class="dropdown-item lw-xls" href="#" data-j="daftar">Daftar (sesuai filter)</a><a class="dropdown-item lw-xls" href="#" data-j="item">Semua item / rincian</a><a class="dropdown-item lw-xls" href="#" data-j="rekap">Rekap yang sedang dibuka</a></div></div>
            <button type="button" class="btn btn-sm btn-light border" id="lw-print"><i class="fas fa-print mr-1"></i>Cetak</button>
        </div>
    </form>
</div></div>

<div class="lw-kpi" id="lw-kpi"></div>

<div class="card"><div class="card-body">
    <div class="lw-tab">
        <button type="button" class="aktif" data-t="daftar"><i class="fas fa-list mr-1"></i>Daftar</button>
        <button type="button" data-t="rekap"><i class="fas fa-layer-group mr-1"></i>Rekap</button>
        <span class="ml-auto align-self-center lw-noprint"><label class="small mb-0"><input type="checkbox" id="lw-hanyacek"> Hanya yang perlu dicek</label></span>
    </div>
    <div class="lw-pane aktif" data-p="daftar">
        <div class="table-responsive"><table class="table table-sm table-hover lw-t mb-1"><thead id="lw-h"></thead><tbody id="lw-b"></tbody><tfoot id="lw-ft"></tfoot></table></div>
        <div class="d-flex align-items-center lw-noprint"><span class="lw-sub" id="lw-info"></span><button type="button" class="btn btn-sm btn-link d-none" id="lw-semua">Tampilkan semua</button></div>
    </div>
    <div class="lw-pane" data-p="rekap">
        <div class="lw-rk" id="lw-rk"><?php $i = 0; foreach ($d['rekap'] as $k => $v) { ?><button type="button" class="<?php echo $i++ ? '' : 'aktif'; ?>" data-k="<?php echo $e($k); ?>"><?php echo $e($v); ?></button><?php } ?></div>
        <div class="table-responsive"><table class="table table-sm lw-t"><thead id="rk-h"></thead><tbody id="rk-b"></tbody><tfoot id="rk-ft"></tfoot></table></div>
    </div>
    <div class="lw-catatan mt-2"><i class="fas fa-info-circle mr-1"></i><?php echo $e($d['catatan']); ?> Report ini hanya untuk melihat & mencetak ulang — ubah / hapus dokumen di menu transaksinya.</div>
</div></div>

<div class="modal fade" id="lw-m" tabindex="-1"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="lw-m-j"></h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body" id="lw-m-b"></div>
    <div class="modal-footer"><span id="lw-m-cetak" class="mr-2"></span><a class="btn btn-light border mr-auto" id="lw-m-menu" target="_blank"><i class="fas fa-external-link-alt mr-1"></i>Buka menu transaksi</a><button type="button" class="btn btn-light border" data-dismiss="modal">Tutup</button></div>
</div></div></div>

<div id="lw-cetak"></div>
<?php
// v25: kop & footer cetak report gudang mengikuti dokumen After Sales (logo bintang, judul, nama & status dealer, footer)
$aplK = $this->db->get_where('aplikasi', array('lokasi' => (string) $this->session->userdata('lokasi')))->row() ?: $this->db->get('aplikasi', 1)->row();
$stK = $e($aplK ? preg_replace('/\s+/', ' ', trim((string) $aplK->status)) : '');
$stK = preg_replace('/(Mercedes-Benz)\s+/i', '$1<br>', $stK, 1);
$stK = preg_replace('/\b(Truck|Bus)\b/', '<span class="merah">$1</span>', $stK);
?>
<template id="lw-kop-tpl">
    <div class="kop">
        <div class="logo"><img src="<?php echo base_url('assets/dist/img/logo_mercedes.png'); ?>" alt="" onerror="this.style.visibility='hidden'"></div>
        <div class="baris">
            <div class="judul"><b><?php echo $e(strtoupper($d['judul'])); ?></b><span class="kop-sub"></span></div>
            <div class="pt"><b><?php echo $e($aplK ? $aplK->nama_owner : ''); ?></b><?php echo $stK; ?></div>
        </div>
    </div>
</template>
<template id="lw-foot-tpl"><?php if ($aplK && trim((string) $aplK->footer) !== '') { ?><div class="foot"><img src="<?php echo base_url('assets/foto/logo/' . rawurlencode($aplK->footer)); ?>" alt="" onerror="this.parentNode.style.display='none'"></div><?php } ?></template>

<script>
$(function () {
    var BASE = TOP.siteUrl + <?php echo json_encode($base . '/'); ?>, D = <?php echo json_encode(array('kolom' => $d['kolom'], 'kartu' => $d['kartu'], 'detail' => $d['detail'], 'rekap' => $d['rekap'], 'jumlah' => $d['jumlah'], 'menu' => $d['menu'], 'judul' => $d['judul'])); ?>;
    var LOK = <?php echo json_encode($lokasi); ?>, LBL = { item: 'Item', qty: 'Qty', diterima: 'Diterima / terkirim', nilai: 'Nilai', nilai_sisa: 'Nilai sisa', bo: 'Item BO', bruto: 'Harga list', diskon: 'Diskon', masuk: 'Qty masuk', keluar: 'Qty keluar', nilai_masuk: 'Nilai masuk', nilai_keluar: 'Nilai keluar', nilai_stok: 'Nilai stok' };
    var CETAK = <?php echo json_encode($base !== 'ReportWhPerbarang'); ?>, NK = D.kolom.length + (CETAK ? 1 : 0);
    var ROWS = [], REKAP = {}, rk = Object.keys(D.rekap)[0], urut = null, naik = false, batas = 300;
    function esc(t) { return $('<div>').text(t == null ? '' : String(t)).html(); }
    function n(x, d) { if (x == null || x === '') return ''; return (+x).toLocaleString('id-ID', { maximumFractionDigits: d == null ? 2 : d }); }
    function rp(x) { x = +x || 0; if (Math.abs(x) < 0.5) return '-'; return (x < 0 ? '(' : '') + Math.round(Math.abs(x)).toLocaleString('id-ID') + (x < 0 ? ')' : ''); }
    function tgl(t) { if (!t || t === '0000-00-00') return ''; var d = String(t).substr(0, 10).split('-'); return d.length === 3 ? d[2] + '-' + d[1] + '-' + d[0] : esc(t); }
    function st(v) {
        var c = { Lengkap: 'hijau', Invoice: 'hijau', 'Dengan PO': 'biru', 'DO / dikirim': 'biru', Sebagian: 'kuning', Belum: 'merah', Kosong: 'merah', 'WO service': 'biru', 'PO customer': 'hijau', 'Antar gudang': 'kuning' }[v] || '';
        return v ? '<span class="lw-st ' + c + '">' + esc(v) + '</span>' : '';
    }
    function sel(c, r) {
        var v = r[c[0]];
        switch (c[2]) {
            case 'b': return '<td class="nw"><b>' + esc(v) + '</b></td>';
            case 'tgl': return '<td class="nw">' + tgl(v) + '</td>';
            case 'num': return '<td class="num">' + (+v === 0 ? '<span class="lw-sub">0</span>' : n(v)) + '</td>';
            case 'rp': return '<td class="num">' + (Math.abs(+v || 0) < 0.5 ? '<span class="lw-sub">-</span>' : rp(v)) + '</td>';
            case 'lok': return '<td class="nw">' + esc(LOK[v] || v || '') + '</td>';
            case 'st': return '<td>' + st(v) + '</td>';
            case 'sub': return '<td class="lw-sub">' + esc(v) + '</td>';
            case 'cek': return '<td>' + (v ? '<span class="lw-cek"><i class="fas fa-exclamation-triangle mr-1"></i>' + esc(v) + '</span>' : '') + '</td>';
            case 'bar': return '<td><div class="lw-bar"><span style="width:' + Math.min(100, +v || 0) + '%"></span><em>' + n(v, 0) + '%</em></div></td>';
            case 'umur': return '<td class="num">' + (v == null ? '' : '<span class="' + (v > 30 ? 'lw-merah' : '') + '">' + v + '</span>') + '</td>';
            default: return '<td style="min-width:170px">' + esc(v) + '</td>';
        }
    }
    /* ---------- cetak ulang dokumen ---------- */
    function tombolCetak(r, ix, ukuran) {
        return (r.cetak || []).map(function (c, j) {
            return '<button type="button" class="btn ' + ukuran + ' ' + (j ? 'btn-light border' : 'btn-info') + ' lw-ct mr-1" data-r="' + ix + '" data-j="' + j + '" title="Cetak ulang ' + esc(c[0]) + '"><i class="fas fa-print mr-1"></i>' + esc(c[0]) + '</button>';
        }).join('');
    }
    function cetakUlang(c) {
        if (c[2] === 'tab') { window.open(TOP.siteUrl + c[1], '_blank'); return; }
        $('#lw-cetak').html('<div class="text-muted small p-2">Menyiapkan cetakan…</div>');
        $.post(TOP.siteUrl + c[1], { id: c[3], id_po_masuk: c[3] }).done(function (h) {
            $('#lw-cetak').html(h);
            var m = $('#lw-cetak .modal').first();
            if (m.length) { $('#lw-m').modal('hide'); m.modal('show'); m.on('hidden.bs.modal', function () { $('#lw-cetak').empty(); }); }
            else if (!$.trim($('#lw-cetak').text())) $('#lw-cetak').empty();
        }).fail(function (x) { $('#lw-cetak').empty(); alert('Cetakan tidak dapat dibuka (' + x.status + ').'); });
    }
    $(document).on('click', '.lw-ct', function (e) {
        e.stopPropagation();
        var r = ROWS[$(this).data('r')]; if (r && r.cetak) cetakUlang(r.cetak[$(this).data('j')]);
    });

    /* ---------- cetak report (v25): kop & footer seperti dokumen After Sales ---------- */
    var CSS_CETAK = '@page{size:A4 landscape;margin:8mm 9mm 10mm}*{box-sizing:border-box}body{font-family:Arial,Helvetica,sans-serif;font-size:9.5px;color:#000;margin:0}'
        + '.kop{margin-bottom:8px}.kop .logo{text-align:center;height:15mm}.kop .logo img{height:15mm}.kop .baris{display:flex;justify-content:space-between;align-items:flex-end;margin-top:3mm;border-bottom:2px solid #000;padding-bottom:4px}'
        + '.kop .pt{text-align:left;font-size:10.5px;line-height:1.35}.kop .pt b{font-family:"Corporate A","Times New Roman",Georgia,serif;font-weight:400;font-size:16px;display:block;margin-bottom:2px}.kop .pt .merah{color:#d0021b}'
        + '.kop .judul b{font-size:14px;display:block}.kop .judul span{font-size:9.5px;color:#333}'
        + '.kpi{display:grid;grid-template-columns:repeat(6,1fr);gap:5px;margin-bottom:6px}.kpi>div{border:1px solid #999;border-radius:4px;padding:3px 6px}.kpi small{display:block;font-size:8.5px;color:#444}.kpi b{display:block;font-size:12px}.kpi em{font-style:normal;font-size:8px;color:#555}'
        + 'table{width:100%;border-collapse:collapse}th,td{border:1px solid #777;padding:2.5px 4px;vertical-align:top}th{background:#e9eef3;font-size:8.5px;text-transform:uppercase;text-align:left}thead{display:table-header-group}tr{page-break-inside:avoid}'
        + '.num{text-align:right;white-space:nowrap}tfoot td{font-weight:700;background:#f2f4f7}.lw-sub{color:#444;font-size:8.5px}.lw-cek{color:#b45309}.lw-merah{color:#b91c1c;font-weight:600}'
        + '.lw-st{display:inline-block;font-size:8.5px;font-weight:600;padding:0 5px;border-radius:8px;background:#eef0f3}.lw-bar{position:relative;height:11px;min-width:60px;background:#eee;border-radius:6px;overflow:hidden}.lw-bar span{position:absolute;left:0;top:0;bottom:0;background:#0e7c86;opacity:.8}.lw-bar em{position:relative;font-style:normal;font-size:8px;padding-left:3px}'
        + '.ttd{display:flex;justify-content:flex-end;gap:40px;margin-top:14px;page-break-inside:avoid}.ttd div{width:55mm;text-align:center}.ttd span{display:block;margin-top:36px;border-top:1px solid #000}'
        + '.foot{margin-top:8px}.foot img{width:100%;display:block}.ket{font-size:8.5px;color:#444;margin-top:4px}'
        + '@media screen{body{padding:50px 14px 14px;background:#e9edf2}.lembar{background:#fff;padding:8mm;max-width:297mm;margin:0 auto;box-shadow:0 2px 10px rgba(0,0,0,.12)}.bar{position:fixed;top:0;left:0;right:0;background:#0f172a;color:#fff;padding:9px 14px;font:13px "Segoe UI",Arial;z-index:9}.bar button{background:#0e7c86;color:#fff;border:0;padding:6px 14px;border-radius:6px;font-weight:600;cursor:pointer}}@media print{.bar{display:none}}';
    function teksFilter() {
        var fm = document.getElementById('lw-f'), b = [];
        var tgl = function (v) { return v ? v.split('-').reverse().join('/') : ''; };
        b.push('Periode ' + tgl(fm.dari.value) + ' s/d ' + tgl(fm.sampai.value));
        ['lokasi', 'status', 'kontak'].forEach(function (n) { var el = fm[n]; if (el && el.value) b.push(el.options[el.selectedIndex].text); });
        if (fm.q && fm.q.value) b.push('Cari: "' + fm.q.value + '"');
        if ($('#lw-hanyacek').is(':checked')) b.push('hanya yang perlu dicek');
        return b.join(' · ');
    }
    function cetakReport() {
        if ($('#lw-semua').is(':visible')) $('#lw-semua').trigger('click');
        setTimeout(function () {
            var pane = $('.lw-pane.aktif'), rekap = pane.data('p') === 'rekap';
            var t = pane.find('table.lw-t').first().clone();
            t.find('.lw-noprint').remove(); t.removeAttr('class').find('[id]').removeAttr('id');
            var kop = $($('#lw-kop-tpl').html()); kop.find('.kop-sub').text(teksFilter() + (rekap ? ' · Rekap: ' + $('#lw-rk button.aktif').text() : ''));
            var kpi = $('<div class="kpi"></div>').html($('#lw-kpi').html()); kpi.find('[id]').removeAttr('id');
            var user = <?php echo json_encode((string) $this->session->userdata('full_name')); ?>;
            var w = window.open('', '_blank');
            if (!w) { alert('Izinkan pop-up untuk mencetak report.'); return; }
            w.document.write('<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>' + esc(D.judul) + '</title><style>' + CSS_CETAK + '</style></head><body>'
                + '<div class="bar"><button onclick="window.print()">Cetak</button> &nbsp; A4 landscape</div><div class="lembar">'
                + $('<div>').append(kop).html() + $('<div>').append(kpi).html() + $('<div>').append(t).html()
                + '<div class="ttd"><div>Dibuat oleh<span>' + esc(user) + '</span></div><div>Mengetahui<span>( ........................ )</span></div></div>'
                + '<div class="ket">Dicetak ' + new Date().toLocaleString('id-ID') + '.</div>'
                + $('#lw-foot-tpl').html() + '</div></body></html>');
            w.document.close();
            var go = function () { w.focus(); w.print(); }, im = w.document.images, n = im.length, k = 0;
            if (!n) setTimeout(go, 250); else for (var i = 0; i < n; i++) { if (im[i].complete) { if (++k === n) setTimeout(go, 250); } else im[i].onload = im[i].onerror = function () { if (++k === n) setTimeout(go, 250); }; }
        }, 150);
    }
    $('#lw-print').on('click', cetakReport);

    function f() { var o = {}; $.each($('#lw-f').serializeArray(), function (i, x) { o[x.name] = x.value; }); return o; }
    function dataTampil() { var r = ROWS; if ($('#lw-hanyacek').is(':checked')) r = r.filter(function (x) { return x.cek; }); return r; }

    function kartu() {
        var R = dataTampil(), h = '';
        $.each(D.kartu, function (i, k) {
            var v = '', sub = '', cls = '';
            var sum = function (fl, rows) { return (rows || R).reduce(function (a, x) { return a + (+x[fl] || 0); }, 0); };
            if (k[1] === 'count') v = n(R.length, 0);
            else if (k[1] === 'sum') { var s = sum(k[2]); v = k[3] === 'rp' ? rp(s) : n(s); }
            else if (k[1] === 'avg') { v = R.length ? rp(sum(k[2]) / R.length) : '-'; }
            else if (k[1] === 'countif') { var m = R.filter(function (x) { return k[3] === '*' ? !!x[k[2]] : k[3].indexOf(x[k[2]]) > -1; }).length; v = n(m, 0); if (k[3] === '*' && m) cls = 'warn'; sub = R.length ? n(m / R.length * 100, 1) + '% dari daftar' : ''; }
            else if (k[1] === 'pctif') { var m2 = R.filter(function (x) { return x[k[2]] === k[3]; }).length; v = R.length ? n(m2 / R.length * 100, 1) + '%' : '-'; sub = n(m2, 0) + ' dari ' + n(R.length, 0); }
            else if (k[1] === 'rasio') { var a = sum(k[2]), b = sum(k[3]); v = b ? n(a / b * 100, 1) + '%' : '-'; sub = n(a) + ' dari ' + n(b); }
            else if (k[1] === 'sumif') { var rr = R.filter(function (x) { return x[k[2]] === k[3]; }); v = rp(sum(k[4], rr)); sub = n(rr.length, 0) + ' dokumen'; }
            h += '<div class="' + cls + '"><small>' + esc(k[0]) + '</small><b>' + v + '</b><em>' + sub + '</em></div>';
        });
        $('#lw-kpi').html(h);
    }
    function daftar() {
        var R = dataTampil().slice();
        if (urut) { var c = D.kolom[urut]; R.sort(function (a, b) { var x = a[c[0]], y = b[c[0]]; var r = (typeof x === 'number' || typeof y === 'number') ? (+x || 0) - (+y || 0) : String(x || '').localeCompare(String(y || '')); return naik ? r : -r; }); }
        $('#lw-h').html('<tr>' + D.kolom.map(function (c, i) { return '<th data-i="' + i + '" class="' + (['num', 'rp', 'umur'].indexOf(c[2]) > -1 ? 'num ' : '') + (urut === i ? 'urut' + (naik ? ' naik' : '') : '') + '">' + esc(c[1]) + '</th>'; }).join('') + (CETAK ? '<th class="lw-noprint" style="cursor:default">Cetak ulang</th>' : '') + '</tr>');
        var tampil = R.slice(0, batas), h = '';
        $.each(tampil, function (i, r) { var ix = ROWS.indexOf(r); h += '<tr data-i="' + ix + '">' + D.kolom.map(function (c) { return sel(c, r); }).join('') + (CETAK ? '<td class="lw-noprint nw">' + tombolCetak(r, ix, 'btn-xs') + '</td>' : '') + '</tr>'; });
        $('#lw-b').html(h || '<tr><td colspan="' + NK + '" class="text-center text-muted py-4">Tidak ada data pada filter ini.</td></tr>');
        var ft = '<tr>' + D.kolom.map(function (c, i) {
            if (i === 0) return '<td>Total (' + n(R.length, 0) + ')</td>';
            if (['num', 'rp'].indexOf(c[2]) > -1 && c[0] !== 'harga') { var s = R.reduce(function (a, x) { return a + (+x[c[0]] || 0); }, 0); return '<td class="num">' + (c[2] === 'rp' ? rp(s) : n(s)) + '</td>'; }
            return '<td></td>'; }).join('') + (CETAK ? '<td class="lw-noprint"></td>' : '') + '</tr>';
        $('#lw-ft').html(R.length ? ft : '');
        $('#lw-info').text(R.length > batas ? 'Menampilkan ' + n(batas, 0) + ' dari ' + n(R.length, 0) + ' baris.' : n(R.length, 0) + ' baris · klik baris untuk rincian, klik judul kolom untuk mengurutkan.');
        $('#lw-semua').toggleClass('d-none', R.length <= batas);
    }
    function rekap() {
        var rows = REKAP[rk] || [];
        if ($('#lw-hanyacek').is(':checked')) { $('#rk-b').html('<tr><td class="text-muted">Rekap selalu memakai seluruh daftar sesuai filter (tanpa "hanya yang perlu dicek").</td></tr>'); }
        var tot = { dok: 0 }; D.jumlah.forEach(function (j) { tot[j] = 0; });
        $('#rk-h').html('<tr><th>' + esc(D.rekap[rk]) + '</th><th class="num">Dokumen</th>' + D.jumlah.map(function (j) { return '<th class="num">' + esc(LBL[j] || j) + '</th>'; }).join('') + '<th>Porsi nilai</th></tr>');
        var nk = D.jumlah.indexOf('nilai') > -1 ? 'nilai' : (D.jumlah.indexOf('nilai_keluar') > -1 ? 'nilai_keluar' : null);
        var totN = nk ? rows.reduce(function (a, r) { return a + (+r[nk] || 0); }, 0) : 0, h = '';
        $.each(rows, function (i, r) {
            tot.dok += r.dok; D.jumlah.forEach(function (j) { tot[j] += +r[j] || 0; });
            var nama = rk === 'lokasi' ? (LOK[r.nama] || r.nama) : (rk === 'bulan' ? r.nama.split('-').reverse().join('-') : r.nama), p = nk && totN ? r[nk] / totN * 100 : 0;
            h += '<tr><td>' + esc(nama) + '</td><td class="num">' + n(r.dok, 0) + '</td>' + D.jumlah.map(function (j) { return '<td class="num">' + (/nilai|bruto|diskon/.test(j) ? rp(r[j]) : n(r[j])) + '</td>'; }).join('')
                + '<td style="min-width:110px">' + (nk ? '<div class="lw-bar"><span style="width:' + p + '%"></span><em>' + n(p, 1) + '%</em></div>' : '') + '</td></tr>';
        });
        $('#rk-b').html(h || '<tr><td colspan="9" class="text-muted">Tidak ada data.</td></tr>');
        $('#rk-ft').html(rows.length ? '<tr><td>Total</td><td class="num">' + n(tot.dok, 0) + '</td>' + D.jumlah.map(function (j) { return '<td class="num">' + (/nilai|bruto|diskon/.test(j) ? rp(tot[j]) : n(tot[j])) + '</td>'; }).join('') + '<td></td></tr>' : '');
    }
    function muat() {
        $('#lw-b').html('<tr><td colspan="' + NK + '" class="text-muted">Memuat…</td></tr>');
        $.getJSON(BASE + 'data', f()).done(function (d) { ROWS = d.rows || []; REKAP = d.rekap || {}; batas = 300; kartu(); daftar(); rekap(); })
            .fail(function (x) { $('#lw-b').html('<tr><td colspan="' + NK + '" class="text-danger">Gagal memuat: ' + esc((x.responseJSON && x.responseJSON.pesan) || x.statusText) + '</td></tr>'); });
    }
    $('#lw-cari').on('click', muat);
    $('#lw-f').on('change', 'select, input[type=date]', muat);
    $('#lw-f').on('keydown', 'input[name=q]', function (e) { if (e.key === 'Enter') { e.preventDefault(); muat(); } });
    $('#lw-hanyacek').on('change', function () { kartu(); daftar(); });
    $('#lw-semua').on('click', function () { batas = 1e9; daftar(); });
    $('#lw-h').on('click', 'th', function () { var i = +$(this).data('i'); if (urut === i) naik = !naik; else { urut = i; naik = false; } daftar(); });
    $('.lw-tab').on('click', 'button', function () { $(this).addClass('aktif').siblings('button').removeClass('aktif'); $('.lw-pane').removeClass('aktif').filter('[data-p=' + $(this).data('t') + ']').addClass('aktif'); });
    $('#lw-rk').on('click', 'button', function () { $(this).addClass('aktif').siblings().removeClass('aktif'); rk = $(this).data('k'); rekap(); });
    $('.lw-xls').on('click', function (e) { e.preventDefault(); location = BASE + 'ekspor?' + $.param($.extend(f(), { jenis: $(this).data('j'), rekap: rk })); });

    // rincian
    $('#lw-b').on('click', 'tr[data-i]', function () {
        var r = ROWS[$(this).data('i')]; if (!r) return;
        $('#lw-m-j').text((r.no || '') + (r.nama ? ' — ' + r.nama : (r.kontak ? ' — ' + r.kontak : '')));
        $('#lw-m-cetak').html(CETAK ? tombolCetak(r, $(this).data('i'), 'btn-sm') : '');
        $('#lw-m-menu').attr('href', TOP.siteUrl + D.menu + (D.menu.indexOf('kartu_stok') > -1 ? '?part=' + encodeURIComponent(r.no) : ''));
        $('#lw-m-b').html('<div class="text-muted">Memuat…</div>'); $('#lw-m').modal('show');
        $.getJSON(BASE + 'detail', $.extend(f(), { id: r.id })).done(function (d) {
            var info = '<div class="d-flex flex-wrap mb-2" style="gap:1.2rem;font-size:13px">' + (r.tgl ? '<span><span class="lw-sub">Tanggal</span><br>' + tgl(r.tgl) + '</span>' : '')
                + (r.kontak ? '<span><span class="lw-sub">Kontak</span><br>' + esc(r.kontak) + '</span>' : '') + (r.status ? '<span><span class="lw-sub">Status</span><br>' + st(r.status) + '</span>' : '')
                + (r.jenis ? '<span><span class="lw-sub">Jenis</span><br>' + st(r.jenis) + '</span>' : '') + (r.ref ? '<span><span class="lw-sub">Referensi</span><br>' + esc(r.ref) + '</span>' : '')
                + (r.stok != null ? '<span><span class="lw-sub">Stok sekarang</span><br>' + n(r.stok) + ' ' + esc(r.satuan || '') + '</span>' : '')
                + (r.cek ? '<span class="lw-cek"><span class="lw-sub">Perlu dicek</span><br><i class="fas fa-exclamation-triangle mr-1"></i>' + esc(r.cek) + '</span>' : '') + '</div>';
            var h = '<table class="table table-sm lw-t"><thead><tr>' + D.detail.map(function (c) { return '<th class="' + (['num', 'rp'].indexOf(c[2]) > -1 ? 'num' : '') + '">' + esc(c[1]) + '</th>'; }).join('') + '</tr></thead><tbody>';
            var tot = {};
            $.each(d.rows, function (i, x) { h += '<tr style="cursor:default">' + D.detail.map(function (c) { if (['num', 'rp'].indexOf(c[2]) > -1 && c[0] !== 'harga' && c[0] !== 'diskon') tot[c[0]] = (tot[c[0]] || 0) + (+x[c[0]] || 0); return sel(c, x); }).join('') + '</tr>'; });
            h += '</tbody><tfoot><tr>' + D.detail.map(function (c, i) { return i === 0 ? '<td>' + d.rows.length + ' baris</td>' : (tot[c[0]] != null ? '<td class="num">' + (c[2] === 'rp' ? rp(tot[c[0]]) : n(tot[c[0]])) + '</td>' : '<td></td>'); }).join('') + '</tr></tfoot></table>';
            $('#lw-m-b').html(info + (d.rows.length ? h : '<div class="alert alert-light border">Tidak ada rincian.</div>'));
        });
    });
    muat();
});
</script>
