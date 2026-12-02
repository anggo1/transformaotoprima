<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Penjualan Unit: daftar SPK terjual + form + pembayaran + posting akuntansi */
$e = function ($s) { return html_escape((string) $s); };
$bolehTambah = $akses->add_level === 'Y'; $bolehUbah = $akses->edit_level === 'Y'; $bolehHapus = $akses->delete_level === 'Y';
$wilDefault = in_array($wil_user, $wilayah, true) ? $wil_user : ($wilayah[0] ?? '');
?>
<style>
.pu-bar { background: #fff; border-radius: .7rem; box-shadow: 0 1px 3px rgba(15,23,42,.08); padding: .75rem 1rem; display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; margin-bottom: .75rem; }
.pu-bar .form-control { width: auto; }
.pu-kpi { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: .6rem; margin-bottom: .75rem; }
.pu-kpi > div { background: #fff; border-radius: .7rem; padding: .7rem .9rem; box-shadow: 0 1px 3px rgba(15,23,42,.08); }
.pu-kpi small { color: #64748b; display: block; font-size: 11.5px; }
.pu-kpi b { font-size: 1.15rem; color: #0f172a; }
.pu-card { background: #fff; border-radius: .7rem; box-shadow: 0 1px 3px rgba(15,23,42,.08); overflow: hidden; }
.pu-tbl { width: 100%; font-size: 12.5px; }
.pu-tbl th { background: #f8fafc; color: #475569; font-size: 11px; text-transform: uppercase; padding: .5rem .6rem; border-bottom: 1px solid #e2e8f0; white-space: nowrap; }
.pu-tbl td { padding: .5rem .6rem; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
.pu-tbl tr { cursor: pointer; } .pu-tbl tbody tr:hover td { background: #f8fafc; }
.pu-tbl .r { text-align: right; white-space: nowrap; }
.pu-st { font-size: 11px; font-weight: 600; padding: .1rem .45rem; border-radius: 99px; white-space: nowrap; }
.st-LUNAS { background: #dcfce7; color: #166534; } .st-SEBAGIAN { background: #fef3c7; color: #92400e; } .st-TUNGGU { background: #e0e7ff; color: #3730a3; }
.st-BELUM { background: #fee2e2; color: #b91c1c; } .st-BATAL { background: #e2e8f0; color: #475569; } .st-LEBIH { background: #fce7f3; color: #9d174d; }
.pu-sec { font-size: 11px; font-weight: 700; color: #0f766e; text-transform: uppercase; letter-spacing: .04em; margin: .4rem 0 .5rem; border-bottom: 1px dashed #cbd5e1; padding-bottom: .25rem; }
.pu-calc { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: .5rem; padding: .6rem .8rem; font-size: 12.5px; }
.pu-calc div { display: flex; justify-content: space-between; } .pu-calc div b { font-variant-numeric: tabular-nums; }
.pu-calc .t { border-top: 1px solid #cbd5e1; margin-top: .25rem; padding-top: .25rem; font-weight: 700; }
.pu-pay { border-left: 3px solid #0f766e; padding: .35rem .6rem; margin-bottom: .35rem; background: #f8fafc; border-radius: 0 .4rem .4rem 0; font-size: 12.5px; display: flex; gap: .5rem; align-items: center; }
.pu-prog { height: 8px; background: #e2e8f0; border-radius: 99px; overflow: hidden; } .pu-prog > div { height: 100%; background: #0f766e; }
.rp-in { text-align: right; font-variant-numeric: tabular-nums; }
@media (max-width: 991px) { .pu-kpi { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>

<section class="content"><div class="container-fluid">
<div class="pu-bar">
    <input type="month" class="form-control form-control-sm" id="f-bulan" value="<?php echo date('Y-m'); ?>">
    <div class="custom-control custom-switch"><input type="checkbox" class="custom-control-input" id="f-piutang"><label class="custom-control-label small" for="f-piutang">Semua piutang terbuka</label></div>
    <select class="form-control form-control-sm" id="f-wilayah"><?php if ($wil_semua) echo '<option value="">Semua cabang</option>'; foreach ($wilayah as $w) echo '<option>' . $e($w) . '</option>'; ?></select>
    <select class="form-control form-control-sm" id="f-sales"><option value="">Semua sales</option><?php foreach ($sales as $s) echo '<option>' . $e($s) . '</option>'; ?></select>
    <select class="form-control form-control-sm" id="f-status"><option value="">Semua status</option><option>BELUM BAYAR</option><option>SEBAGIAN</option><option>TUNGGU LEASING</option><option>LUNAS</option><option>BATAL</option></select>
    <input type="search" class="form-control form-control-sm" id="f-cari" placeholder="SPK / konsumen / no. rangka" style="min-width:200px">
    <div class="ml-auto d-flex" style="gap:.35rem">
        <a class="btn btn-sm btn-outline-primary" id="pu-lap" href="<?php echo site_url('LaporanSales'); ?>"><i class="fas fa-file-invoice-dollar mr-1"></i>Laporan bulanan</a>
        <?php if ($bolehTambah) { ?><button class="btn btn-sm btn-primary" id="pu-baru"><i class="fas fa-plus mr-1"></i>Penjualan baru</button><?php } ?>
    </div>
</div>
<div class="pu-kpi">
    <div><small>Unit terjual</small><b id="k-unit">0</b></div>
    <div><small>Penjualan netto</small><b id="k-netto">0</b></div>
    <div><small>Uang diterima (SPK ini)</small><b id="k-terima">0</b></div>
    <div><small>Sisa piutang</small><b id="k-sisa" class="text-danger">0</b></div>
    <div><small>Belum diposting</small><b id="k-post">0</b></div>
</div>
<div class="pu-card"><div class="table-responsive">
    <table class="pu-tbl tb-asli"><thead><tr><th>Tgl SPK</th><th>No. SPK</th><th>Konsumen</th><th>Tipe / No. rangka</th><th>Sales</th><th>Bayar</th><th class="r">Netto</th><th class="r">Diterima</th><th class="r">Sisa</th><th>Status</th><th></th></tr></thead>
    <tbody id="pu-body"><tr><td colspan="11" class="text-center text-muted p-4"><i class="fas fa-spinner fa-spin"></i></td></tr></tbody></table>
</div></div>
</div></section>

<!-- form penjualan -->
<div class="modal fade" id="pu-modal" tabindex="-1"><div class="modal-dialog modal-xl"><form class="modal-content" id="pu-form" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title">Penjualan unit</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <input type="hidden" name="id"><input type="hidden" name="chasis_id"><input type="hidden" name="id_spk"><input type="hidden" name="kode_cus">
        <div class="form-row mb-1">
            <div class="form-group col-md-6"><label class="small mb-1"><i class="fas fa-magic text-primary mr-1"></i>Isi otomatis dari Stock Chasis</label><select class="form-control pu-ref" data-jenis="chasis" style="width:100%"></select></div>
            <div class="form-group col-md-6"><label class="small mb-1"><i class="fas fa-magic text-primary mr-1"></i>atau dari SPK yang sudah dibuat</label><select class="form-control pu-ref" data-jenis="spk" style="width:100%"></select></div>
        </div>
        <div class="row">
            <div class="col-lg-8">
                <div class="pu-sec">SPK &amp; konsumen</div>
                <div class="form-row">
                    <div class="form-group col-md-3"><label>No. SPK *</label><input name="no_spk" class="form-control" maxlength="30" required></div>
                    <div class="form-group col-md-3"><label>Tanggal SPK *</label><input type="date" name="tgl_spk" class="form-control" required></div>
                    <div class="form-group col-md-3"><label>Cabang *</label><select name="wilayah" class="form-control"><?php foreach ($wilayah as $w) echo '<option>' . $e($w) . '</option>'; ?></select></div>
                    <div class="form-group col-md-3"><label>Sales *</label><input name="nama_sales" class="form-control" list="pu-dl-sales" maxlength="60" required><datalist id="pu-dl-sales"><?php foreach ($sales as $s) echo '<option value="' . $e($s) . '">'; ?></datalist></div>
                    <div class="form-group col-md-6"><label>Konsumen * <small class="text-muted">(pilih dari master customer atau ketik baru)</small></label><select name="cus_pilih" class="form-control pu-ref" data-jenis="customer" style="width:100%"></select><input name="nama_konsumen" class="form-control mt-1" maxlength="150" placeholder="Nama konsumen" required></div>
                    <div class="form-group col-md-6"><label>NPWP / NIK <small class="text-muted">(untuk faktur pajak)</small></label><input name="npwp" class="form-control" maxlength="30"></div>
                </div>
                <div class="pu-sec">Unit</div>
                <div class="form-row">
                    <div class="form-group col-md-5"><label>Tipe kendaraan *</label><input name="tipe_kendaraan" class="form-control" maxlength="150" required></div>
                    <div class="form-group col-md-4"><label>No. rangka</label><input name="no_rangka" class="form-control text-uppercase" maxlength="50"></div>
                    <div class="form-group col-md-3"><label>No. mesin</label><input name="no_mesin" class="form-control text-uppercase" maxlength="50"></div>
                    <div class="form-group col-md-2"><label>Tahun</label><input name="thn_produksi" class="form-control" maxlength="5"></div>
                    <div class="form-group col-md-3"><label>Warna</label><input name="warna" class="form-control" maxlength="30"></div>
                    <div class="form-group col-md-3"><label>Serah terima unit</label><input type="date" name="tgl_serah" class="form-control"><small class="text-muted">tgl pengakuan penjualan</small></div>
                </div>
                <div class="pu-sec">Cara bayar &amp; jadwal</div>
                <div class="form-row">
                    <div class="form-group col-md-3"><label class="d-block">Cara bayar</label><div class="btn-group btn-group-toggle w-100" data-toggle="buttons">
                        <label class="btn btn-outline-primary btn-sm active"><input type="radio" name="cara_bayar" value="TUNAI" checked> Tunai</label>
                        <label class="btn btn-outline-primary btn-sm"><input type="radio" name="cara_bayar" value="KREDIT"> Kredit</label></div></div>
                    <div class="form-group col-md-3 pu-kredit"><label>Leasing *</label><input name="leasing" class="form-control" list="pu-dl-leasing" maxlength="100"><datalist id="pu-dl-leasing"><?php foreach ($leasing as $l) echo '<option value="' . $e($l) . '">'; ?></datalist></div>
                    <div class="form-group col-md-2 pu-kredit"><label>Tenor (bln)</label><input type="number" name="tenor" class="form-control" min="0"></div>
                    <div class="form-group col-md-2"><label>Est. DP</label><input type="date" name="tgl_est_dp" class="form-control"></div>
                    <div class="form-group col-md-2"><label>Est. pelunasan</label><input type="date" name="tgl_est_lunas" class="form-control"></div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="pu-sec">Harga &amp; pajak</div>
                <div class="form-group"><label>Harga jual (OTR) *</label><input name="harga_otr" class="form-control rp-in" required></div>
                <div class="form-row">
                    <div class="form-group col-6"><label>Diskon</label><input name="diskon" class="form-control rp-in"></div>
                    <div class="form-group col-6"><label>BBN / biro jasa</label><input name="bbn" class="form-control rp-in"></div>
                    <div class="form-group col-7"><label>Harga</label><select name="termasuk_ppn" class="form-control"><option value="Y">Termasuk PPN</option><option value="N">Belum termasuk PPN</option></select></div>
                    <div class="form-group col-5"><label>PPN %</label><input type="number" name="ppn_persen" class="form-control" step="0.01" min="0" max="100"></div>
                </div>
                <div class="pu-calc mb-3">
                    <div><span>Harga netto</span><b id="c-netto">0</b></div><div><span>Off the road</span><b id="c-off">0</b></div>
                    <div><span>DPP</span><b id="c-dpp">0</b></div><div><span>PPN</span><b id="c-ppn">0</b></div><div><span>BBN titipan</span><b id="c-bbn">0</b></div>
                    <div class="t"><span>Total tagihan</span><b id="c-tag">0</b></div>
                </div>
                <div class="pu-sec">Biaya penjualan</div>
                <div class="form-group"><label>Nama mediator</label><input name="nama_mediator" class="form-control" maxlength="100"></div>
                <div class="form-row"><div class="form-group col-6"><label>Fee mediator</label><input name="fee_mediator" class="form-control rp-in"></div>
                    <div class="form-group col-6"><label>Komisi sales</label><input name="komisi_sales" class="form-control rp-in"></div></div>
                <div class="form-group mb-0"><label>Keterangan</label><textarea name="keterangan" class="form-control" rows="2" maxlength="255"></textarea></div>
            </div>
        </div>
    </div>
    <div class="modal-footer"><span class="text-muted small mr-auto">* wajib. Pembayaran (tanda jadi, DP, pelunasan, pencairan leasing) dicatat setelah disimpan.</span>
        <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-primary"><i class="fas fa-save mr-1"></i>Simpan</button></div>
</form></div></div>

<!-- detail & pembayaran -->
<div class="modal fade" id="pu-detail" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><div><h5 class="modal-title mb-0" id="d-judul"></h5><small class="text-muted" id="d-sub"></small></div><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body" id="d-body"></div>
    <div class="modal-footer" id="d-foot"></div>
</div></div></div>

<script>
$(function () {
    var URL = '<?php echo site_url('PenjualanUnit'); ?>/', DATA = [], AKTIF = null;
    var BOLEH = { tambah: <?php echo $bolehTambah ? 'true' : 'false'; ?>, ubah: <?php echo $bolehUbah ? 'true' : 'false'; ?>, hapus: <?php echo $bolehHapus ? 'true' : 'false'; ?> };
    var JENIS = <?php echo json_encode($BAYAR); ?>, KAS = <?php echo json_encode($kas); ?>, KAS0 = <?php echo json_encode($set['mk_akun_kas']); ?>;
    var PPN0 = <?php echo json_encode($ppn_default); ?>, WIL0 = <?php echo json_encode($wilDefault); ?>;
    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function rp(n) { return Math.round(Number(n || 0)).toLocaleString('id-ID'); }
    function tg(d) { return d ? d.split('-').reverse().join('/') : '–'; }
    function angka(v) { v = String(v || '').replace(/rp/i, '').trim(); if (/^-?\d{1,3}(\.\d{3})+(,\d+)?$/.test(v)) v = v.replace(/\./g, '').replace(',', '.'); else v = v.replace(/,/g, ''); return parseFloat(v) || 0; }
    function pesan(ok, t) { if (window.Swal) Swal.fire(ok ? { icon: 'success', title: t, toast: true, position: 'top-end', timer: 1600, showConfirmButton: false } : { icon: 'error', title: 'Gagal', text: t, confirmButtonText: 'Tutup' }); else if (window.toastr) toastr[ok ? 'success' : 'error'](t); }
    /* konfirmasi gaya Sinar Express (SweetAlert2) — pengganti confirm()/prompt() yang tidak tampil di aplikasi Android */
    function tanya(judul, teks, lanjut, bahaya) {
        if (!window.Swal) { if (window.confirm(judul + (teks ? '\n' + teks : ''))) lanjut(); return; }
        Swal.fire({ icon: 'warning', title: judul, text: teks || '', showCancelButton: true, confirmButtonText: 'Ya', cancelButtonText: 'Batal', reverseButtons: true,
            confirmButtonColor: bahaya ? '#dc2626' : '#2563eb', focusCancel: !!bahaya }).then(function (r) { if (r.isConfirmed) lanjut(); });
    }
    function tanyaAlasan(judul, lanjut) {
        if (!window.Swal) { var a = window.prompt(judul); if (a !== null) lanjut(a); return; }
        Swal.fire({ icon: 'warning', title: judul, input: 'text', inputPlaceholder: 'Tulis alasan…', showCancelButton: true, confirmButtonText: 'Batalkan SPK', cancelButtonText: 'Tutup',
            confirmButtonColor: '#dc2626', reverseButtons: true, inputValidator: function (v) { return v && v.trim() ? null : 'Alasan wajib diisi.'; } }).then(function (r) { if (r.isConfirmed) lanjut(r.value); });
    }
    function post(u, d) { return $.post(URL + u, d, null, 'json').fail(function (x) { pesan(false, (x.responseJSON && x.responseJSON.pesan) || 'Gagal memproses.'); }); }
    function st(s) { var k = s.split(' ')[0]; return '<span class="pu-st st-' + k + '">' + esc(s) + '</span>'; }

    function muat() {
        var d = { bulan: $('#f-piutang').is(':checked') ? '' : $('#f-bulan').val(), piutang: $('#f-piutang').is(':checked') ? 'Y' : '', wilayah: $('#f-wilayah').val(), sales: $('#f-sales').val(), status: $('#f-status').val(), cari: $('#f-cari').val() };
        $('#pu-lap').attr('href', '<?php echo site_url('LaporanSales'); ?>?periode=' + $('#f-bulan').val() + '&wilayah=' + encodeURIComponent($('#f-wilayah').val()) + '&sales=' + encodeURIComponent($('#f-sales').val()));
        $.getJSON(URL + 'data', d, function (r) {
            DATA = r.data; var akt = DATA.filter(function (x) { return x.status === 'AKTIF'; });
            var sum = function (k) { return akt.reduce(function (a, x) { return a + Number(x[k] || 0); }, 0); };
            $('#k-unit').text(akt.length); $('#k-netto').text(rp(sum('netto'))); $('#k-terima').text(rp(sum('diterima'))); $('#k-sisa').text(rp(sum('sisa')));
            $('#k-post').text(akt.filter(function (x) { return !x.posting; }).length);
            $('#pu-body').html(DATA.length ? DATA.map(function (x) {
                return '<tr data-id="' + x.id + '"' + (x.status === 'BATAL' ? ' class="text-muted"' : '') + '><td>' + tg(x.tgl_spk) + '</td><td><b>' + esc(x.no_spk) + '</b></td><td>' + esc(x.konsumen) + '<div class="small text-muted">' + esc(x.wilayah) + '</div></td>' +
                    '<td>' + esc(x.tipe) + '<div class="small text-muted">' + esc(x.rangka || '') + '</div></td><td>' + esc(x.sales) + '</td><td>' + (x.cara === 'KREDIT' ? 'Kredit<div class="small text-muted">' + esc(x.leasing) + '</div>' : 'Tunai') + '</td>' +
                    '<td class="r">' + rp(x.netto) + '</td><td class="r">' + rp(x.diterima) + '</td><td class="r ' + (x.sisa > 0.5 ? 'text-danger font-weight-bold' : '') + '">' + rp(x.sisa) + '</td>' +
                    '<td>' + st(x.status_bayar) + (x.telat ? '<div class="small text-danger">telat ' + x.telat + ' hr</div>' : '') + '</td>' +
                    '<td>' + (x.posting ? '<i class="fas fa-check-circle text-success" title="Sudah dijurnal"></i>' : '<i class="far fa-circle text-muted" title="Belum dijurnal"></i>') + '</td></tr>';
            }).join('') : '<tr><td colspan="11" class="text-center text-muted p-4">Belum ada penjualan pada filter ini.</td></tr>');
        });
    }
    $('#f-bulan, #f-wilayah, #f-sales, #f-status, #f-piutang').on('change', muat);
    var tc; $('#f-cari').on('input', function () { clearTimeout(tc); tc = setTimeout(muat, 300); });

    /* ---------- form ---------- */
    var $f = $('#pu-form');
    function hitung() {
        var otr = angka($f.find('[name=harga_otr]').val()), dk = angka($f.find('[name=diskon]').val()), bbn = angka($f.find('[name=bbn]').val()), p = (parseFloat($f.find('[name=ppn_persen]').val()) || 0) / 100;
        var net = otr - dk, off = net - bbn, dpp, ppn;
        if ($f.find('[name=termasuk_ppn]').val() === 'Y') { dpp = Math.round(off / (1 + p)); ppn = off - dpp; } else { dpp = off; ppn = Math.round(off * p); }
        $('#c-netto').text(rp(net)); $('#c-off').text(rp(off)); $('#c-dpp').text(rp(dpp)); $('#c-ppn').text(rp(ppn)); $('#c-bbn').text(rp(bbn)); $('#c-tag').text(rp(dpp + ppn + bbn));
    }
    function cara() { var k = $f.find('[name=cara_bayar]:checked').val() === 'KREDIT'; $f.find('.pu-kredit').toggle(k); }
    $f.on('input change', '.rp-in, [name=termasuk_ppn], [name=ppn_persen]', hitung).on('change', '[name=cara_bayar]', cara)
      .on('blur', '.rp-in', function () { var v = angka(this.value); this.value = v ? rp(v) : ''; });
    if ($.fn.select2) $f.find('.pu-ref').each(function () {
        var j = $(this).data('jenis');
        $(this).select2({ dropdownParent: $('#pu-modal'), allowClear: true, placeholder: j === 'chasis' ? 'Cari no. rangka / tipe / customer…' : (j === 'spk' ? 'Cari no. SPK / pemesan…' : 'Cari customer…'),
            ajax: { url: URL + 'referensi', dataType: 'json', delay: 250, data: function (p) { return { q: p.term || '', jenis: j }; } }, width: '100%' });
    });
    $f.on('select2:select', '.pu-ref', function (ev) {
        var d = ev.params.data.d, j = $(this).data('jenis'), set = function (k, v) { if (v != null && v !== '') $f.find('[name=' + k + ']').val(v); };
        if (j === 'chasis') { set('chasis_id', d.chasis_id); set('tipe_kendaraan', d.type_body); set('no_rangka', d.no_rangka); set('no_mesin', d.no_mesin); set('thn_produksi', d.thn_produksi); set('nama_sales', (d.sales || '').toUpperCase()); if (!$f.find('[name=nama_konsumen]').val()) set('nama_konsumen', d.nama_customer); }
        if (j === 'spk') { set('id_spk', d.id_spk); set('no_spk', d.no_spk); set('tgl_spk', d.tgl_spk); set('nama_konsumen', d.nama_pemesan); set('npwp', d.npwp_pemesan); set('tipe_kendaraan', d.type_kendaraan); set('warna', d.warna); set('thn_produksi', d.thn_produksi); if (+d.harga_retail) set('harga_otr', rp(d.harga_retail)); }
        if (j === 'customer') { set('kode_cus', d.kode_cus); $f.find('[name=nama_konsumen]').val(d.nama_cus); }
        hitung();
    });
    function form(d) {
        $f[0].reset(); $f.find('.pu-ref').val(null).trigger('change'); $f.find('input[type=hidden]').val('');
        $f.find('[name=tgl_spk]').val(new Date().toISOString().slice(0, 10)); $f.find('[name=ppn_persen]').val(PPN0); $f.find('[name=wilayah]').val(WIL0);
        if (d) {
            Object.keys(d).forEach(function (k) { var $i = $f.find('[name=' + k + ']').not('[type=radio]'); if ($i.length && d[k] != null) $i.val($i.hasClass('rp-in') ? (Number(d[k]) ? rp(d[k]) : '') : d[k]); });
            $f.find('[name=ppn_persen]').val(parseFloat(d.ppn_persen));
        }
        var c = d ? d.cara_bayar : 'TUNAI'; $f.find('[name=cara_bayar]').each(function () { this.checked = this.value === c; $(this).parent().toggleClass('active', this.checked); });
        cara(); hitung(); $('#pu-modal .modal-title').text(d ? 'Ubah penjualan ' + d.no_spk : 'Penjualan unit baru'); $('#pu-modal').modal('show');
    }
    $('#pu-baru').on('click', function () { form(null); });
    $f.on('submit', function (e) {
        e.preventDefault(); var d = $f.serializeArray().map(function (x) { if ($f.find('[name=' + x.name + ']').hasClass('rp-in')) x.value = angka(x.value); return x; });
        post('simpan', $.param(d)).done(function (r) { if (!r.status) return pesan(false, r.pesan); $('#pu-modal').modal('hide'); pesan(true, r.pesan); muat(); detail(r.id); });
    });

    /* ---------- detail & pembayaran ---------- */
    function detail(id) {
        $.getJSON(URL + 'detail/' + id, function (o) {
            if (!o.status) return pesan(false, o.pesan);
            var r = o.data; AKTIF = r; var pct = r.tagihan > 0 ? Math.min(100, Math.round(100 * r.diterima / r.tagihan)) : 0;
            $('#d-judul').html(esc(r.no_spk) + ' · ' + esc(r.nama_konsumen) + ' ' + st(r.status_bayar));
            $('#d-sub').text(tg(r.tgl_spk) + ' · ' + r.tipe_kendaraan + (r.no_rangka ? ' · ' + r.no_rangka : '') + ' · Sales ' + r.nama_sales + ' · ' + r.wilayah);
            var h = '<div class="row"><div class="col-md-6"><div class="pu-calc">' +
                '<div><span>Harga jual (OTR)</span><b>' + rp(r.harga_otr) + '</b></div><div><span>Diskon</span><b>− ' + rp(r.diskon) + '</b></div><div><span>Netto</span><b>' + rp(r.netto) + '</b></div>' +
                '<div><span>DPP</span><b>' + rp(r.dpp) + '</b></div><div><span>PPN ' + parseFloat(r.ppn_persen) + '%</span><b>' + rp(r.ppn) + '</b></div><div><span>BBN titipan</span><b>' + rp(r.bbn) + '</b></div>' +
                '<div class="t"><span>Total tagihan</span><b>' + rp(r.tagihan) + '</b></div></div></div>' +
                '<div class="col-md-6"><div class="pu-calc"><div><span>Cara bayar</span><b>' + (r.cara_bayar === 'KREDIT' ? 'Kredit · ' + esc(r.leasing) + (r.tenor ? ' · ' + r.tenor + ' bln' : '') : 'Tunai') + '</b></div>' +
                '<div><span>Est. DP / pelunasan</span><b>' + tg(r.tgl_est_dp) + ' / ' + tg(r.tgl_est_lunas) + '</b></div><div><span>Fee mediator ' + esc(r.nama_mediator || '') + '</span><b>' + rp(r.fee_mediator) + '</b></div>' +
                '<div><span>Komisi sales</span><b>' + rp(r.komisi_sales) + '</b></div><div><span>Diterima</span><b class="text-success">' + rp(r.diterima) + '</b></div>' +
                '<div class="t"><span>Sisa piutang</span><b class="' + (r.sisa > 0.5 ? 'text-danger' : 'text-success') + '">' + rp(r.sisa) + '</b></div></div>' +
                '<div class="pu-prog mt-2"><div style="width:' + pct + '%"></div></div><small class="text-muted">' + pct + '% terbayar</small></div></div>';
            h += '<div class="pu-sec mt-3">Pembayaran</div>' + (r.bayar.length ? r.bayar.map(function (b) {
                return '<div class="pu-pay"><div class="flex-fill"><b>' + esc(JENIS[b.jenis] + (b.angsuran_ke ? ' ke-' + b.angsuran_ke : '')) + '</b> · ' + tg(b.tanggal) + ' · ' + esc(b.metode) + (b.no_bukti ? ' · ' + esc(b.no_bukti) : '') +
                    (b.keterangan ? '<div class="small text-muted">' + esc(b.keterangan) + '</div>' : '') + '</div><b>' + rp(b.jumlah) + '</b>' +
                    (b.id_pelunasan ? '<i class="fas fa-check-circle text-success" title="Sudah dijurnal"></i>' : '') +
                    (BOLEH.hapus ? '<button class="btn btn-xs btn-light border d-hapus-bayar" data-id="' + b.id + '" title="Hapus"><i class="fas fa-trash text-danger"></i></button>' : '') + '</div>';
            }).join('') : '<div class="text-muted small mb-2">Belum ada pembayaran.</div>');
            if (r.status === 'AKTIF' && r.sisa > 0.5 && (BOLEH.tambah || BOLEH.ubah)) {
                var opsi = Object.keys(JENIS).map(function (k) { return '<option value="' + k + '">' + JENIS[k] + '</option>'; }).join('');
                var kas = Object.keys(KAS).map(function (k) { return '<option value="' + k + '"' + (k === KAS0 ? ' selected' : '') + '>' + esc(KAS[k]) + '</option>'; }).join('');
                h += '<form id="d-bayar" class="border rounded p-2 mt-2" style="background:#f8fafc"><div class="form-row">' +
                    '<div class="col-md-3 mb-1"><select name="jenis" class="form-control form-control-sm">' + opsi + '</select></div>' +
                    '<div class="col-md-3 mb-1"><input type="date" name="tanggal" class="form-control form-control-sm" value="' + new Date().toISOString().slice(0, 10) + '"></div>' +
                    '<div class="col-md-3 mb-1"><input name="jumlah" class="form-control form-control-sm rp-in" placeholder="Jumlah"></div>' +
                    '<div class="col-md-3 mb-1"><select name="metode" class="form-control form-control-sm"><option>TRANSFER</option><option>TUNAI</option><option>CEK/GIRO</option><option>LEASING</option></select></div>' +
                    '<div class="col-md-4 mb-1"><select name="kode_akun_kas" class="form-control form-control-sm">' + kas + '</select></div>' +
                    '<div class="col-md-3 mb-1"><input name="no_bukti" class="form-control form-control-sm" placeholder="No. bukti / ref bank"></div>' +
                    '<div class="col-md-3 mb-1"><input name="keterangan" class="form-control form-control-sm" placeholder="Keterangan"></div>' +
                    '<div class="col-md-2 mb-1"><button class="btn btn-sm btn-success btn-block"><i class="fas fa-plus"></i> Catat</button></div></div>' +
                    '<small class="text-muted">Sisa tagihan Rp ' + rp(r.sisa) + '. <a href="#" class="d-lunas">Isi sisa</a>' + (r.id_faktur ? ' · Penerimaan langsung dijurnal otomatis.' : '') + '</small></form>';
            }
            h += '<div class="pu-sec mt-3">Akuntansi</div><div class="small">' + (o.faktur ? '<i class="fas fa-check-circle text-success mr-1"></i>Diposting: faktur <b>' + esc(o.faktur.no_faktur) + '</b> (jurnal ' + esc(o.faktur.no_ref_jurnal) + ') · status piutang ' + esc(o.faktur.status) :
                '<i class="far fa-circle text-muted mr-1"></i>Belum diposting. Posting membuat faktur piutang (DPP, PPN keluaran, titipan BBN), jurnal fee/komisi dan jurnal setiap penerimaan.') + '</div>';
            $('#d-body').html(h);
            var ft = '';
            if (BOLEH.hapus && r.status === 'AKTIF' && !r.id_faktur && !r.bayar.length) ft += '<button class="btn btn-outline-danger mr-auto d-batal"><i class="fas fa-ban mr-1"></i>Batalkan SPK</button>';
            if (BOLEH.ubah && r.status === 'AKTIF') ft += r.id_faktur ? '<button class="btn btn-outline-secondary d-post" data-batal="Y"><i class="fas fa-undo mr-1"></i>Batalkan posting</button>' : '<button class="btn btn-outline-success d-post"><i class="fas fa-file-export mr-1"></i>Posting ke akuntansi</button>';
            if (BOLEH.ubah && r.status === 'AKTIF') ft += '<button class="btn btn-primary d-ubah"><i class="fas fa-pen mr-1"></i>Ubah</button>';
            $('#d-foot').html(ft + '<button class="btn btn-light" data-dismiss="modal">Tutup</button>');
            $('#pu-detail').modal('show');
        });
    }
    $('#pu-body').on('click', 'tr[data-id]', function () { detail($(this).data('id')); });
    $('#pu-detail')
        .on('click', '.d-lunas', function (e) { e.preventDefault(); $('#d-bayar [name=jumlah]').val(rp(AKTIF.sisa)); $('#d-bayar [name=jenis]').val(AKTIF.cara_bayar === 'KREDIT' && AKTIF.leasing_cair <= 0 && AKTIF.diterima > 0 ? 'LEASING' : 'PELUNASAN'); })
        .on('blur', '.rp-in', function () { var v = angka(this.value); this.value = v ? rp(v) : ''; })
        .on('submit', '#d-bayar', function (e) {
            e.preventDefault(); var d = $(this).serializeArray(); d.forEach(function (x) { if (x.name === 'jumlah') x.value = angka(x.value); }); d.push({ name: 'id_penjualan', value: AKTIF.id });
            post('bayar_simpan', $.param(d)).done(function (r) { if (!r.status) return pesan(false, r.pesan); pesan(true, r.pesan); detail(AKTIF.id); muat(); });
        })
        .on('click', '.d-hapus-bayar', function () { var idb = $(this).data('id'); tanya('Hapus pembayaran ini?', AKTIF.id_faktur ? 'Jurnal penerimaannya ikut dihapus.' : '', function () { post('bayar_hapus', { id: idb }).done(function (r) { pesan(r.status, r.pesan); detail(AKTIF.id); muat(); }); }, true); })
        .on('click', '.d-post', function () {
            var batal = $(this).data('batal') === 'Y';
            tanya(batal ? 'Batalkan posting?' : 'Posting SPK ini ke akuntansi?', batal ? 'Faktur, jurnal penjualan, fee dan penerimaan SPK ini dihapus dari akuntansi.' : 'Faktur piutang, PPN, titipan BBN, fee dan penerimaan akan dijurnal.', function () {
                post('posting', { id: AKTIF.id, batal: batal ? 'Y' : '' }).done(function (r) { pesan(r.status, r.pesan); detail(AKTIF.id); muat(); });
            }, batal);
        })
        .on('click', '.d-ubah', function () { $('#pu-detail').modal('hide'); form(AKTIF); })
        .on('click', '.d-batal', function () {
            tanyaAlasan('Alasan pembatalan SPK ' + AKTIF.no_spk, function (a) {
                post('batal', { id: AKTIF.id, alasan: a }).done(function (r) { pesan(r.status, r.pesan); $('#pu-detail').modal('hide'); muat(); });
            });
        });
    /* tautan langsung dari Dashboard Marketing: ?baru=1, ?id=…, ?piutang=Y, ?status=…, ?bulan=YYYY-MM */
    (function () {
        var q = new URLSearchParams(location.search);
        if (/^\d{4}-\d{2}$/.test(q.get('bulan') || '')) $('#f-bulan').val(q.get('bulan'));
        if (q.get('piutang') === 'Y') $('#f-piutang').prop('checked', true);
        if (q.get('status')) $('#f-status').val(q.get('status'));
        if (q.get('baru') === '1' && $('#pu-baru').length) setTimeout(function () { $('#pu-baru').trigger('click'); }, 250);
        if (+q.get('id')) setTimeout(function () { detail(+q.get('id')); }, 250);
        if (q.toString() && window.history && history.replaceState) history.replaceState(null, '', location.pathname);  // agar muat ulang tidak membuka modal lagi
    })();
    muat();
});
</script>
