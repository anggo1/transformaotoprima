<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Cetak Label QR: keranjang label (tambah dari pencarian, part masuk, filter/rak, stock opname), pratinjau langsung, cetak di modal */
$L = Mod_lapgudang::$LOKASI;
$e = function ($s) { return html_escape((string) $s); };
?>
<style>
.lb-step { display: inline-flex; width: 22px; height: 22px; border-radius: 50%; background: var(--primary, #0e7c86); color: #fff; font-size: 12px; align-items: center; justify-content: center; margin-right: .35rem; }
.lb-hasil { max-height: 260px; overflow: auto; }
.lb-hasil .list-group-item { padding: .4rem .6rem; font-size: 12.5px; cursor: pointer; }
.lb-hasil .list-group-item:hover { background: #f1f6ff; }
.lb-pv { background: repeating-conic-gradient(#f1f5f9 0% 25%, #fff 0% 50%) 50% / 16px 16px; border-radius: .5rem; padding: 14px; display: flex; justify-content: center; align-items: center; min-height: 150px; }
.lb-pv .lbl { background: #fff; box-shadow: 0 2px 8px rgba(15,23,42,.18); display: flex; gap: 6px; align-items: center; overflow: hidden; font-family: Arial, sans-serif; color: #000; transform-origin: center; }
.lb-pv .qr { flex: 0 0 auto; } .lb-pv .qr svg { width: 100%; height: 100%; display: block; }
.lb-pv .no { font-weight: 700; } .lb-pv .rak { border: 1px solid #000; padding: 0 3px; border-radius: 2px; font-weight: 700; }
.lb-opsi label { display: inline-flex; align-items: center; gap: .3rem; margin: 0 .9rem .35rem 0; font-weight: 400; font-size: 13px; }
#lb-tabel td { vertical-align: middle; }
#lb-tabel .lb-n { width: 74px; }
.lb-kosong { padding: 46px 10px; text-align: center; color: #94a3b8; }
</style>
<div class="row">
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><span class="lb-step">1</span> Tambah barang ke daftar label</h3></div>
            <div class="card-body">
                <div class="form-group mb-2"><label class="small text-muted mb-1">Gudang</label>
                    <select id="lb-lok" class="form-control form-control-sm"><?php foreach ($L as $k => $v) { ?><option value="<?php echo $k; ?>" <?php echo $lok === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php } ?></select></div>
                <ul class="nav nav-pills nav-fill small mb-2" role="tablist" style="gap:.25rem">
                    <li class="nav-item"><a class="nav-link active py-1" data-toggle="pill" href="#lb-s-cari"><i class="fas fa-search"></i> Cari</a></li>
                    <li class="nav-item"><a class="nav-link py-1" data-toggle="pill" href="#lb-s-masuk"><i class="fas fa-dolly-flatbed"></i> Part masuk</a></li>
                    <li class="nav-item"><a class="nav-link py-1" data-toggle="pill" href="#lb-s-filter"><i class="fas fa-filter"></i> Rak</a></li>
                    <li class="nav-item"><a class="nav-link py-1" data-toggle="pill" href="#lb-s-so"><i class="fas fa-clipboard-check"></i> Opname</a></li>
                </ul>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="lb-s-cari">
                        <input id="lb-q" class="form-control" placeholder="Ketik / scan no. part atau nama barang…" autocomplete="off">
                        <small class="text-muted">Enter = tambahkan hasil pertama. Scanner barcode/QR juga bisa dipakai di kotak ini.</small>
                        <div class="list-group lb-hasil mt-2"></div>
                    </div>
                    <div class="tab-pane fade" id="lb-s-masuk">
                        <select id="lb-masuk" class="form-control form-control-sm mb-2" size="9">
                            <?php foreach ($masuk as $m) { ?><option value="<?php echo $e($m->id_masuk); ?>"><?php echo $e($m->id_masuk . ' · ' . tgl_singkat($m->tgl_masuk) . ' · ' . ($m->nama_supplier ?: '-') . ($m->no_po ? ' · ' . $m->no_po : '')); ?></option><?php } ?>
                        </select>
                        <button type="button" class="btn btn-sm btn-primary btn-block lb-ambil" data-s="masuk"><i class="fas fa-plus mr-1"></i> Tambahkan (jumlah = qty diterima)</button>
                    </div>
                    <div class="tab-pane fade" id="lb-s-filter">
                        <div class="form-group mb-2"><select id="lb-kat" class="form-control form-control-sm"><option value="">— Semua kategori —</option><?php foreach ($kategori as $k) { ?><option value="<?php echo $e($k->kode_kategori); ?>"><?php echo $e($k->kategori); ?></option><?php } ?></select></div>
                        <div class="form-row">
                            <div class="form-group col-6 mb-2"><input id="lb-rak" class="form-control form-control-sm" placeholder="Awalan rak, mis. D01"></div>
                            <div class="form-group col-6 mb-2"><input id="lb-fq" class="form-control form-control-sm" placeholder="Kata kunci"></div>
                        </div>
                        <div class="custom-control custom-checkbox mb-2"><input type="checkbox" class="custom-control-input" id="lb-saldo" checked><label class="custom-control-label" for="lb-saldo">Hanya barang bersaldo</label></div>
                        <button type="button" class="btn btn-sm btn-primary btn-block lb-ambil" data-s="filter"><i class="fas fa-plus mr-1"></i> Tambahkan semua yang cocok</button>
                    </div>
                    <div class="tab-pane fade" id="lb-s-so">
                        <select id="lb-so" class="form-control form-control-sm mb-2" size="8"><?php foreach ($so as $s) { ?><option value="<?php echo $s->id; ?>"><?php echo $e($s->no_so . ' · ' . tgl_singkat($s->tgl) . ' · ' . ($L[$s->lokasi] ?? $s->lokasi)); ?></option><?php } ?></select>
                        <button type="button" class="btn btn-sm btn-primary btn-block lb-ambil" data-s="so"><i class="fas fa-plus mr-1"></i> Tambahkan barang opname</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title"><span class="lb-step">2</span> Ukuran & isi label</h3></div>
            <div class="card-body">
                <select id="lb-tpl" class="form-control form-control-sm mb-2">
                    <?php foreach (LabelBarang::$TEMPLATE as $k => $t) { ?><option value="<?php echo $k; ?>" data-w="<?php echo $t[1]; ?>" data-h="<?php echo $t[2]; ?>" data-a4="<?php echo $t[3] ? $t[3] * $t[4] : 0; ?>" <?php echo $tpl_default === $k ? 'selected' : ''; ?>><?php echo $t[0]; ?></option><?php } ?>
                </select>
                <div class="lb-pv mb-2"><div class="lbl"><div class="qr" data-qr="A0004772302"></div><div class="tx"><div class="no">A000 477 23 02</div><div class="nm">FUEL FILTER ELEMENT</div><div class="kc"></div></div></div></div>
                <div class="lb-opsi">
                    <?php foreach (array('nama' => 'Nama barang', 'rak' => 'Kode rak', 'gudang' => 'Gudang', 'kategori' => 'Kategori', 'harga' => 'Harga jual', 'tanggal' => 'Tanggal cetak', 'perusahaan' => 'Nama perusahaan') as $k => $v) { ?>
                    <label><input type="checkbox" class="lb-o" value="<?php echo $k; ?>" <?php echo in_array($k, array('nama', 'rak', 'gudang'), true) ? 'checked' : ''; ?>> <?php echo $v; ?></label><?php } ?>
                </div>
                <div class="form-row align-items-center lb-a4" style="display:none">
                    <div class="col-7 small">Mulai dari label ke- <small class="text-muted">(pakai sisa lembar stiker)</small></div>
                    <div class="col-5"><input type="number" id="lb-mulai" min="1" max="40" value="1" class="form-control form-control-sm"></div>
                </div>
                <div class="custom-control custom-checkbox mt-2"><input type="checkbox" class="custom-control-input" id="lb-simpan"><label class="custom-control-label small" for="lb-simpan">Jadikan ukuran ini bawaan</label></div>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card">
            <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem">
                <h3 class="card-title mr-auto"><span class="lb-step">3</span> Daftar label <small class="text-muted" id="lb-total"></small></h3>
                <div class="input-group input-group-sm" style="width:auto">
                    <div class="input-group-prepend"><span class="input-group-text">Jumlah</span></div>
                    <div class="input-group-append">
                        <button type="button" class="btn btn-outline-secondary lb-isi" data-isi="1">1</button>
                        <button type="button" class="btn btn-outline-secondary lb-isi" data-isi="2">2</button>
                        <button type="button" class="btn btn-outline-secondary lb-isi" data-isi="stok" title="Sesuai stok">= stok</button>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger" id="lb-kosongkan"><i class="fas fa-trash-alt mr-1"></i> Kosongkan</button>
                <?php if ($boleh_cetak) { ?><button type="button" class="btn btn-sm btn-primary" id="lb-cetak"><i class="fas fa-print mr-1"></i> Pratinjau &amp; cetak</button><?php } ?>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive" style="max-height:62vh">
                    <table class="table table-sm table-hover mb-0 tb-asli" id="lb-tabel">
                        <thead class="thead-light" style="position:sticky;top:0;z-index:1"><tr><th>No. part</th><th>Nama barang</th><th>Rak</th><th class="text-right">Stok</th><th class="text-center">Jumlah label</th><th></th></tr></thead>
                        <tbody></tbody>
                    </table>
                    <div class="lb-kosong"><i class="fas fa-tags fa-2x d-block mb-2"></i>Belum ada barang. Cari / scan no. part di panel kiri, atau ambil dari Part Masuk, Rak, atau Stock Opname.<br><small>Daftar tersimpan otomatis di browser ini sampai dikosongkan.</small></div>
                </div>
            </div>
            <div class="card-footer small text-muted"><i class="fas fa-info-circle"></i> Isi QR = no. part (dibaca menu <a href="<?php echo site_url('LabelBarang/scan'); ?>">Scan Barang</a>, Stock Opname, kamera HP, atau scanner). Printer thermal: ukuran kertas di driver = ukuran template, margin 0, skala 100%.</div>
        </div>
    </div>
</div>
<script src="<?php echo base_url('assets/js/top-qr.js?v=3.0.0'); ?>"></script>
<script>
(function () {
    var SITE = '<?php echo rtrim(site_url(), '/'); ?>/', KEY = 'top_label_keranjang', daftar = [], tm;
    try { daftar = JSON.parse(localStorage.getItem(KEY) || '[]') || []; } catch (e) { daftar = []; }
    function simpan() { try { localStorage.setItem(KEY, JSON.stringify(daftar)); } catch (e) { } }
    function txt(s) { return $('<div>').text(s == null ? '' : s).html(); }
    function lok() { return $('#lb-lok').val(); }
    function pesan(ok, t) { if (window.toastr) toastr[ok ? 'success' : 'warning'](t); else if (window.Swal) Swal.fire({ icon: ok ? 'success' : 'warning', title: t, timer: 1400, showConfirmButton: false }); }
    function tambah(items) {
        var n = 0;
        items.forEach(function (it) {
            var ada = daftar.filter(function (x) { return x.no_part === it.no_part; })[0];
            if (ada) ada.n = Math.min(500, ada.n + (it.n || 1)); else { daftar.push(it); n++; }
        });
        simpan(); gambar(); return n;
    }
    function gambar() {
        var $b = $('#lb-tabel tbody').empty(), tot = 0;
        daftar.forEach(function (it, i) {
            tot += +it.n || 0;
            $b.append('<tr data-i="' + i + '"><td><b>' + txt(it.no_part) + '</b></td><td>' + txt(it.nama) + '</td><td>' + (it.rak ? '<span class="badge badge-light border">' + txt(it.rak) + '</span>' : '') + '</td><td class="text-right">' + (+it.stok || 0).toLocaleString('id-ID') + '</td>' +
                '<td class="text-center"><div class="d-inline-flex align-items-center" style="gap:2px"><button type="button" class="btn btn-xs btn-light lb-min">−</button><input type="number" min="0" max="500" class="form-control form-control-sm text-center lb-n" value="' + (+it.n || 0) + '"><button type="button" class="btn btn-xs btn-light lb-plus">+</button></div></td>' +
                '<td class="text-right"><button type="button" class="btn btn-xs btn-outline-danger lb-del" title="Hapus"><i class="fas fa-times"></i></button></td></tr>');
        });
        $('.lb-kosong').toggle(!daftar.length);
        $('#lb-total').text(daftar.length ? '· ' + daftar.length + ' barang · ' + tot + ' label' : '');
    }
    // cari / scan
    $('#lb-q').on('input', function () {
        var q = this.value.trim(); clearTimeout(tm);
        if (q.length < 2) { $('.lb-hasil').empty(); return; }
        tm = setTimeout(function () {
            $.getJSON(SITE + 'LabelBarang/cari', { q: q, lok: lok() }, function (o) {
                var $h = $('.lb-hasil').empty();
                if (!o.data.length) { $h.html('<div class="list-group-item text-muted">Tidak ditemukan.</div>'); return; }
                o.data.forEach(function (it) { $h.append($('<a class="list-group-item list-group-item-action">').data('it', it).html('<div class="d-flex justify-content-between"><b>' + txt(it.no_part) + '</b><span class="text-muted">' + txt(it.rak) + ' · stok ' + (+it.stok).toLocaleString('id-ID') + '</span></div><div class="small">' + txt(it.nama) + '</div>')); });
            });
        }, 220);
    }).on('keydown', function (e) {
        if (e.key !== 'Enter') return; e.preventDefault();
        var q = this.value.trim(); if (!q) return;
        $.getJSON(SITE + 'LabelBarang/cari', { q: q, lok: lok() }, function (o) {
            var p = o.data.filter(function (x) { return x.no_part.toUpperCase() === q.toUpperCase(); })[0] || o.data[0];
            if (p) { tambah([p]); pesan(true, p.no_part + ' ditambahkan'); $('#lb-q').val('').trigger('input'); } else pesan(false, 'No. part tidak ditemukan');
        });
    });
    $(document).on('click', '.lb-hasil a', function () { var it = $(this).data('it'); tambah([it]); pesan(true, it.no_part + ' ditambahkan'); });
    // ambil dari sumber
    $('.lb-ambil').on('click', function () {
        var s = $(this).data('s'), p = { sumber: s, lok: lok() }, $b = $(this).prop('disabled', true);
        if (s === 'masuk') p.dok = $('#lb-masuk').val(); if (s === 'so') p.dok = $('#lb-so').val();
        if (s === 'filter') { p.kategori = $('#lb-kat').val(); p.rak = $('#lb-rak').val(); p.q = $('#lb-fq').val(); p.bersaldo = $('#lb-saldo').is(':checked') ? 1 : 0; }
        if ((s === 'masuk' || s === 'so') && !p.dok) { pesan(false, 'Pilih dokumen dahulu'); $b.prop('disabled', false); return; }
        $.getJSON(SITE + 'LabelBarang/sumber', p, function (o) {
            if (!o.data.length) { pesan(false, o.pesan || 'Tidak ada barang'); return; }
            if (o.lok && o.lok !== lok()) $('#lb-lok').val(o.lok);
            var n = tambah(o.data); pesan(true, o.data.length + ' barang dari ' + (o.judul || s) + (n < o.data.length ? ' (' + (o.data.length - n) + ' sudah ada, jumlah ditambah)' : ''));
        }).always(function () { $b.prop('disabled', false); });
    });
    // ubah jumlah / hapus
    $('#lb-tabel').on('input change', '.lb-n', function () { var i = $(this).closest('tr').data('i'); daftar[i].n = Math.max(0, Math.min(500, parseInt(this.value, 10) || 0)); simpan(); $('#lb-total').text('· ' + daftar.length + ' barang · ' + daftar.reduce(function (a, x) { return a + (+x.n || 0); }, 0) + ' label'); })
        .on('click', '.lb-plus, .lb-min', function () { var i = $(this).closest('tr').data('i'); daftar[i].n = Math.max(0, Math.min(500, (+daftar[i].n || 0) + ($(this).hasClass('lb-plus') ? 1 : -1))); simpan(); gambar(); })
        .on('click', '.lb-del', function () { daftar.splice($(this).closest('tr').data('i'), 1); simpan(); gambar(); });
    $('.lb-isi').on('click', function () { var v = $(this).data('isi'); daftar.forEach(function (x) { x.n = v === 'stok' ? Math.max(0, Math.round(+x.stok || 0)) : +v; }); simpan(); gambar(); });
    $('#lb-kosongkan').on('click', function () { if (daftar.length && confirm('Kosongkan daftar label?')) { daftar = []; simpan(); gambar(); } });
    // pratinjau label
    function pv() {
        var o = $('#lb-tpl option:selected'), w = +o.data('w'), h = +o.data('h'), sk = Math.min(4.2, 300 / w), op = {};
        $('.lb-o:checked').each(function () { op[this.value] = 1; });
        var $l = $('.lb-pv .lbl').css({ width: w * sk + 'px', height: h * sk + 'px', padding: (1.5 * sk) + 'px ' + (2 * sk) + 'px', fontSize: (h <= 22 ? 6.5 : h <= 31 ? 7.5 : 9) * sk * 0.353 + 'px' });
        var q = Math.min(h - 4, w * 0.45) * sk; $l.find('.qr').css({ width: q + 'px', height: q + 'px' });
        $l.find('.nm').toggle(!!op.nama);
        $l.find('.kc').html((op.rak ? '<span class="rak">D01-02</span> ' : '') + (op.gudang ? lok().toUpperCase() + ' ' : '') + (op.kategori ? 'SPAREPART ' : '') + (op.harga ? '<div><b>Rp 125.000</b></div>' : '') + (op.tanggal ? '<div>' + new Date().toLocaleDateString('id-ID') + '</div>' : '') + (op.perusahaan ? '<div>PT Transforma Oto Prima</div>' : ''));
        $('.lb-a4').toggle(+o.data('a4') > 0); $('#lb-mulai').attr('max', +o.data('a4') || 1);
    }
    $('#lb-tpl, .lb-o, #lb-lok').on('change', pv);
    // cetak di modal
    $('#lb-cetak').on('click', function () {
        var isi = daftar.filter(function (x) { return +x.n > 0; });
        if (!isi.length) { pesan(false, 'Daftar label masih kosong'); return; }
        var d = [{ name: 'tpl', value: $('#lb-tpl').val() }, { name: 'lok', value: lok() }, { name: 'mulai', value: $('#lb-mulai').val() || 1 }];
        if ($('#lb-simpan').is(':checked')) d.push({ name: 'simpan_tpl', value: 1 });
        $('.lb-o:checked').each(function () { d.push({ name: 'opsi[]', value: this.value }); });
        isi.forEach(function (x) { d.push({ name: 'no[]', value: x.no_part }); d.push({ name: 'n[]', value: x.n }); });
        var tot = isi.reduce(function (a, x) { return a + (+x.n); }, 0);
        if (window.TOP && TOP.cetakPost) TOP.cetakPost(SITE + 'LabelBarang/cetak', $.param(d), 'Label QR · ' + tot + ' label');
    });
    gambar(); pv(); if (window.TOPQR) TOPQR.render();
})();
</script>
