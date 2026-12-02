<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Master Customer — sumber tunggal data customer untuk After Sales, Gudang & Marketing */
$e = function ($s) { return html_escape((string) $s); };
$MOD = array(); foreach ($ref as $k => $r) $MOD[$k] = array($r['modul'], $r['label'], $r['link']);
?>
<style>
.cs-chips { display: flex; flex-wrap: wrap; gap: .4rem; margin-bottom: 1rem; }
.cs-chip { border: 1px solid var(--top-line); background: var(--top-surface); color: var(--top-text); border-radius: 999px; padding: .3rem .8rem; font-size: 12.5px; cursor: pointer; }
.cs-chip b { color: var(--top-muted); font-weight: 600; margin-left: .3rem; }
.cs-chip.aktif { background: var(--top-accent); border-color: var(--top-accent); color: #fff; } .cs-chip.aktif b { color: rgba(255,255,255,.85); }
.cs-alert { display: flex; flex-wrap: wrap; align-items: center; gap: .6rem; border-radius: 1rem; padding: .7rem 1rem; margin-bottom: 1rem; background: #fff7e6; border: 1px solid #fde2b3; color: #7a4b00; font-size: 13px; }
.top-dark .cs-alert { background: rgba(234,179,8,.12); border-color: rgba(234,179,8,.3); color: #fde68a; }
#tb-customer td { vertical-align: middle; font-size: 12.5px; }
.cs-nama b { display: block; font-size: 13px; } .cs-sub { color: var(--top-muted); font-size: 11.5px; }
.cs-kel { display: inline-block; font-size: 11px; font-weight: 600; padding: .15rem .55rem; border-radius: 999px; background: var(--top-accent-50); color: var(--top-accent-600); white-space: nowrap; }
.cs-kel.kosong { background: #fdecec; color: #b42318; }
.top-dark .cs-kel { background: rgba(var(--top-accent-rgb), .18); color: #fff; }
.cs-trx { display: flex; flex-wrap: wrap; gap: .25rem; }
.cs-trx span { font-size: 11px; border-radius: .5rem; padding: .1rem .45rem; white-space: nowrap; border: 1px solid var(--top-line); color: var(--top-muted); }
.cs-trx span.m-as { background: #eef6ff; color: #1d4ed8; border-color: #d6e6ff; } .cs-trx span.m-wh { background: #ecfdf3; color: #067647; border-color: #c9f0da; }
.cs-trx span.m-mk { background: #fff4ed; color: #b93815; border-color: #ffe0cc; }
.top-dark .cs-trx span { background: rgba(255,255,255,.06) !important; color: #e5e7eb !important; border-color: rgba(255,255,255,.12) !important; }
.cs-det dl { display: grid; grid-template-columns: 130px 1fr; gap: .25rem .9rem; font-size: 13px; margin: 0; }
.cs-det dt { color: var(--top-muted); font-weight: 500; } .cs-det dd { margin: 0; }
.cs-ring { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: .5rem; margin: 1rem 0; }
.cs-ring > div { border: 1px solid var(--top-line); border-radius: .8rem; padding: .55rem .75rem; cursor: pointer; }
.cs-ring > div.aktif { border-color: var(--top-accent); box-shadow: 0 0 0 1px var(--top-accent); }
.cs-ring small { display: block; color: var(--top-muted); font-size: 11px; } .cs-ring b { font-size: 17px; } .cs-ring em { font-style: normal; font-size: 11px; color: var(--top-muted); display: block; }
.cs-list td { font-size: 12.5px; vertical-align: top; }
.cs-dup { border: 1px solid var(--top-line); border-radius: .8rem; padding: .6rem .8rem; margin-bottom: .5rem; display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
.cs-dup .x { flex: 1 1 220px; font-size: 13px; }
.cs-hub td { vertical-align: middle; font-size: 12.5px; }
.cs-hub .select2-container { min-width: 220px; }
</style>

<?php if ($belum > 0) { ?>
<div class="cs-alert"><i class="fas fa-link"></i><span><b><?php echo (int) $belum; ?> nama customer</b> di data Marketing (Chasis) belum terhubung ke master customer.</span>
    <button type="button" class="btn btn-sm btn-warning ml-auto" id="cs-btn-hub">Hubungkan sekarang</button></div>
<?php } ?>

<div class="cs-chips" id="cs-chips">
    <span class="cs-chip aktif" data-k="">Semua<b><?php echo number_format($total, 0, ',', '.'); ?></b></span>
    <?php foreach ($ringkas as $r) { ?><span class="cs-chip" data-k="<?php echo $e($r->kelompok); ?>"><?php echo $e($r->kelompok === '(kosong)' ? 'Belum dikelompokkan' : $r->kelompok); ?><b><?php echo (int) $r->n; ?></b></span><?php } ?>
</div>

<div class="card">
    <div class="card-body pb-2">
        <div class="form-row align-items-end">
            <div class="col-md-4 mb-2"><input type="search" class="form-control form-control-sm" id="cs-q" placeholder="Cari kode, nama, kota, telp, bidang usaha…"></div>
            <div class="col-6 col-md-2 mb-2"><select class="form-control form-control-sm" id="cs-urut"><option value="nama">Urut nama</option><option value="kode">Urut kode</option><option value="kota">Urut kota</option><option value="baru">Terbaru</option></select></div>
            <div class="col-md-6 mb-2 d-flex flex-wrap justify-content-md-end" style="gap:.35rem">
                <?php if ($hak['add']) { ?><button type="button" class="btn btn-sm btn-primary" id="cs-tambah"><i class="fas fa-plus mr-1"></i>Customer baru</button><?php } ?>
                <button type="button" class="btn btn-sm btn-light border" id="cs-ekspor"><i class="fas fa-file-excel mr-1"></i>Excel</button>
                <?php if ($hak['edit']) { ?><button type="button" class="btn btn-sm btn-light border" id="cs-kel"><i class="fas fa-layer-group mr-1"></i>Kelompok</button><?php } ?>
                <?php if ($hak['kelola']) { ?><button type="button" class="btn btn-sm btn-light border" id="cs-dup"><i class="fas fa-clone mr-1"></i>Cek data ganda</button><?php } ?>
                <?php if ($hak['edit']) { ?><button type="button" class="btn btn-sm btn-light border" id="cs-btn-hub2"><i class="fas fa-link mr-1"></i>Hubungkan Marketing<?php echo $belum ? ' <span class="badge badge-warning">' . (int) $belum . '</span>' : ''; ?></button><?php } ?>
            </div>
        </div>
        <?php if ($hak['edit']) { ?>
        <div class="d-none align-items-center mb-2" id="cs-bulk" style="gap:.5rem">
            <span class="small"><b id="cs-nsel">0</b> dipilih — pindahkan ke kelompok</span>
            <select class="form-control form-control-sm" id="cs-bulk-kel" style="max-width:260px"><?php foreach ($kelompok as $k) { ?><option><?php echo $e($k->nama); ?></option><?php } ?></select>
            <button type="button" class="btn btn-sm btn-primary" id="cs-bulk-ok">Terapkan</button>
        </div>
        <?php } ?>
    </div>
    <div class="card-body pt-0">
        <table class="table table-hover w-100" id="tb-customer">
            <thead><tr><th style="width:26px"><?php if ($hak['edit']) { ?><input type="checkbox" id="cs-all"><?php } ?></th><th>Kode</th><th>Customer</th><th>Kelompok</th><th>Kontak</th><th>Transaksi</th><th></th></tr></thead>
        </table>
    </div>
</div>

<!-- form -->
<div class="modal fade" id="m-form" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <form id="f-cus" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title" id="f-judul">Customer baru</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <input type="hidden" name="id_cus">
        <div class="form-row">
            <div class="form-group col-md-8"><label>Nama customer <span class="text-danger">*</span></label><input class="form-control" name="nama_cus" maxlength="50" required style="text-transform:uppercase"></div>
            <div class="form-group col-md-4"><label>Singkatan / nama pendek</label><input class="form-control" name="kode_nama" maxlength="35" placeholder="mis. SJML"></div>
            <div class="form-group col-md-6"><label>Kelompok</label><select class="form-control" name="kelompok"><option value="">— pilih —</option><?php foreach ($kelompok as $k) { ?><option><?php echo $e($k->nama); ?></option><?php } ?></select></div>
            <div class="form-group col-md-6"><label>Bidang usaha</label><input class="form-control" name="detail" maxlength="50" placeholder="mis. Bus pariwisata, transportir BBM"></div>
            <div class="form-group col-12"><label>Alamat</label><textarea class="form-control" name="alamat" rows="2" maxlength="500"></textarea></div>
            <div class="form-group col-md-4"><label>Kota</label><input class="form-control" name="kota" maxlength="50"></div>
            <div class="form-group col-md-4"><label>Telepon</label><input class="form-control" name="no_tlp" maxlength="15"></div>
            <div class="form-group col-md-4"><label>Fax</label><input class="form-control" name="no_fax" maxlength="15"></div>
            <div class="form-group col-md-6 mb-0"><label>Contact person / HP</label><input class="form-control" name="tlp_person" maxlength="15"></div>
        </div>
        <div class="small text-muted mt-2">Kode customer dibuat otomatis. Perubahan nama ikut memperbarui nama di semua transaksi After Sales, Gudang & Marketing.</div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light border" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>Simpan</button></div>
    </form>
</div></div></div>

<!-- detail -->
<div class="modal fade" id="m-detail" tabindex="-1"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="d-judul">Customer</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body cs-det" id="d-isi"></div>
    <div class="modal-footer"><button type="button" class="btn btn-light border" data-dismiss="modal">Tutup</button></div>
</div></div></div>

<!-- gabung -->
<div class="modal fade" id="m-gabung" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-compress-alt mr-1"></i>Gabungkan customer</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <p class="small mb-2">Semua transaksi milik <b id="g-dari-nama"></b> dipindahkan ke customer tujuan, lalu <b id="g-dari-nama2"></b> dihapus. Data tujuan yang masih kosong (alamat, telp, dll.) dilengkapi dari data asal.</p>
        <input type="hidden" id="g-dari">
        <label class="small mb-1">Customer tujuan (yang dipertahankan)</label>
        <select id="g-ke" class="form-control" style="width:100%"></select>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light border" data-dismiss="modal">Batal</button><button type="button" class="btn btn-danger" id="g-ok">Gabungkan</button></div>
</div></div></div>

<!-- kelompok -->
<div class="modal fade" id="m-kel" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-layer-group mr-1"></i>Kelompok customer</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <table class="table table-sm mb-2"><tbody id="k-list">
            <?php foreach ($kelompok as $k) { ?><tr data-id="<?php echo (int) $k->id; ?>"><td><input class="form-control form-control-sm k-nama" value="<?php echo $e($k->nama); ?>" maxlength="40"></td>
                <td class="text-right" style="white-space:nowrap"><button type="button" class="btn btn-sm btn-light border k-simpan" title="Simpan"><i class="fas fa-save"></i></button>
                <?php if ($hak['delete']) { ?><button type="button" class="btn btn-sm btn-light border text-danger k-hapus" title="Hapus"><i class="fas fa-trash-alt"></i></button><?php } ?></td></tr><?php } ?>
        </tbody></table>
        <div class="input-group input-group-sm"><input class="form-control" id="k-baru" placeholder="Kelompok baru" maxlength="40"><div class="input-group-append"><button class="btn btn-primary" type="button" id="k-tambah">Tambah</button></div></div>
        <div class="small text-muted mt-2">Mengganti nama kelompok ikut memperbarui semua customer di kelompok itu.</div>
    </div>
</div></div></div>

<!-- data ganda -->
<div class="modal fade" id="m-dup" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-clone mr-1"></i>Kemungkinan customer ganda</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body" id="dup-isi"></div>
</div></div></div>

<!-- hubungkan marketing -->
<div class="modal fade" id="m-hub" tabindex="-1"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-link mr-1"></i>Hubungkan nama customer Marketing ke master</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <p class="small text-muted">Data Chasis lama menyimpan nama customer yang diketik bebas. Hubungkan tiap nama ke customer master (saran otomatis sudah dipilih bila mirip), buat customer baru, atau tandai <b>Bukan customer</b> untuk STOCK / DEMO / pameran.</p>
        <table class="table table-sm cs-hub"><thead><tr><th>Nama di Marketing</th><th class="text-right">Unit</th><th>Customer master</th><th style="width:330px"></th></tr></thead><tbody id="hub-isi"></tbody></table>
    </div>
</div></div></div>

<script>
$(function () {
    var MOD = <?php echo json_encode($MOD); ?>, HAK = <?php echo json_encode($hak); ?>, KELOMPOK = <?php echo json_encode(array_map(function ($k) { return $k->nama; }, $kelompok)); ?>;
    var SING = { 'After Sales': 'm-as', 'Gudang': 'm-wh', 'Marketing': 'm-mk' }, kelAktif = '';
    function esc(t) { return $('<div>').text(t == null ? '' : String(t)).html(); }
    function rp(n) { return n == null ? '' : 'Rp ' + Math.round(+n).toLocaleString('id-ID'); }
    function tgl(t) { if (!t) return ''; var d = String(t).substr(0, 10).split('-'); return d.length === 3 ? d[2] + '-' + d[1] + '-' + d[0] : esc(t); }
    function ok(r, f) { if (r && r.status) { Swal.fire({ icon: 'success', title: r.pesan, toast: true, position: 'top-end', timer: 2600, showConfirmButton: false }); if (f) f(r); } else Swal.fire('Gagal', (r && r.pesan) || 'Gagal memproses.', 'error'); }
    function post(url, d, f) { $.post(TOP.siteUrl + url, d, null, 'json').done(function (r) { ok(r, f); }).fail(function (x) { ok(x.responseJSON); }); }
    function s2(el, parent) {
        $(el).select2({ theme: 'bootstrap4', width: '100%', dropdownParent: $(parent), placeholder: 'Ketik nama / kode customer…', allowClear: true, minimumInputLength: 0,
            ajax: { url: TOP.siteUrl + 'Customer/cari', dataType: 'json', delay: 250, data: function (p) { return { q: p.term || '' }; } } });
    }

    var tb = $('#tb-customer').DataTable({
        processing: true, serverSide: true, searching: false, ordering: false, pageLength: 25, lengthMenu: [25, 50, 100, 250],
        ajax: { url: TOP.siteUrl + 'Customer/ajax_list', type: 'POST', data: function (d) { return $.extend(d, { kelompok: kelAktif, q: $('#cs-q').val(), urut: $('#cs-urut').val() }); } },
        language: { processing: 'Memuat…', emptyTable: 'Tidak ada customer.', info: '_START_–_END_ dari _TOTAL_ customer', infoEmpty: '0 customer', lengthMenu: 'Tampil _MENU_', paginate: { previous: '‹', next: '›' } },
        columns: [
            { data: 'kode_cus', render: function (v) { return HAK.edit ? '<input type="checkbox" class="cs-cek" value="' + esc(v) + '">' : ''; } },
            { data: 'kode_cus', render: function (v) { return '<b style="white-space:nowrap">' + esc(v) + '</b>'; } },
            { data: 'nama_cus', render: function (v, t, r) { return '<div class="cs-nama"><b>' + esc(v) + '</b><span class="cs-sub">' + esc([r.kode_nama, r.detail].filter(Boolean).join(' · ')) + '</span></div>'; } },
            { data: 'kelompok', render: function (v) { return v ? '<span class="cs-kel">' + esc(v) + '</span>' : '<span class="cs-kel kosong">Belum</span>'; } },
            { data: 'kota', render: function (v, t, r) { return '<div>' + esc(v) + '</div><div class="cs-sub">' + esc([r.no_tlp, r.tlp_person].filter(Boolean).join(' · ')) + '</div>'; } },
            { data: 'transaksi', render: function (v) {
                var h = ''; $.each(v || {}, function (k, n) { if (MOD[k]) h += '<span class="' + (SING[MOD[k][0]] || '') + '" title="' + esc(MOD[k][0]) + '">' + esc(MOD[k][1]) + ' <b>' + n + '</b></span>'; });
                return '<div class="cs-trx">' + (h || '<span>Belum ada</span>') + '</div>'; } },
            { data: 'id_cus', render: function (v, t, r) {
                return '<div class="btn-group btn-group-sm" style="white-space:nowrap"><button class="btn btn-light border cs-lihat" data-kode="' + esc(r.kode_cus) + '" title="Detail & transaksi"><i class="fas fa-search-plus"></i></button>'
                    + (HAK.edit ? '<button class="btn btn-light border cs-ubah" data-id="' + v + '" title="Ubah"><i class="fas fa-pen"></i></button>' : '')
                    + (HAK.kelola ? '<button class="btn btn-light border cs-gabung" data-kode="' + esc(r.kode_cus) + '" data-nama="' + esc(r.nama_cus) + '" title="Gabungkan ke customer lain"><i class="fas fa-compress-alt"></i></button>' : '')
                    + (HAK['delete'] ? '<button class="btn btn-light border text-danger cs-hapus" data-id="' + v + '" data-nama="' + esc(r.nama_cus) + '" title="Hapus"><i class="fas fa-trash-alt"></i></button>' : '') + '</div>'; } }
        ],
        createdRow: function (row, r) { $(row).data('r', r); }
    });
    function muat() { tb.ajax.reload(null, false); $('#cs-all').prop('checked', false); bulk(); }
    $('#cs-chips').on('click', '.cs-chip', function () { $(this).addClass('aktif').siblings().removeClass('aktif'); kelAktif = $(this).data('k'); tb.ajax.reload(); });
    var tq; $('#cs-q').on('input', function () { clearTimeout(tq); tq = setTimeout(function () { tb.ajax.reload(); }, 350); });
    $('#cs-urut').on('change', function () { tb.ajax.reload(); });
    $('#cs-ekspor').on('click', function () { location = TOP.siteUrl + 'Customer/ekspor?' + $.param({ kelompok: kelAktif, q: $('#cs-q').val() }); });

    // pilih banyak -> kelompok
    function bulk() { var n = $('.cs-cek:checked').length; $('#cs-nsel').text(n); $('#cs-bulk').toggleClass('d-none', !n).toggleClass('d-flex', !!n); }
    $('#tb-customer').on('change', '.cs-cek', bulk);
    $('#cs-all').on('change', function () { $('.cs-cek').prop('checked', this.checked); bulk(); });
    $('#cs-bulk-ok').on('click', function () {
        var k = $('.cs-cek:checked').map(function () { return this.value; }).get();
        post('Customer/atur_kelompok', { kode: k, kelompok: $('#cs-bulk-kel').val() }, function () { setTimeout(function () { location.reload(); }, 900); });
    });

    // form
    function isiForm(r) {
        var $f = $('#f-cus'); $f[0].reset(); $f.find('[name=id_cus]').val('');
        if (r) $.each(r, function (k, v) { $f.find('[name=' + k + ']').val(v); });
        if (r && r.kelompok && !$f.find('[name=kelompok] option').filter(function () { return this.value === r.kelompok; }).length) $f.find('[name=kelompok]').append($('<option>').text(r.kelompok)).val(r.kelompok);
        $('#f-judul').text(r ? 'Ubah customer ' + r.kode_cus : 'Customer baru'); $('#m-form').modal('show');
    }
    $('#cs-tambah').on('click', function () { isiForm(null); });
    $('#tb-customer').on('click', '.cs-ubah', function () { isiForm($(this).closest('tr').data('r')); });
    $('#f-cus').on('submit', function (e) { e.preventDefault(); post('Customer/simpan', $(this).serialize(), function () { $('#m-form').modal('hide'); muat(); }); });

    $('#tb-customer').on('click', '.cs-hapus', function () {
        var id = $(this).data('id'), n = $(this).data('nama');
        Swal.fire({ icon: 'warning', title: 'Hapus ' + n + '?', text: 'Customer yang sudah punya transaksi tidak dapat dihapus (gunakan Gabungkan).', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626', reverseButtons: true })
            .then(function (x) { if (x.isConfirmed) post('Customer/hapus', { id: id }, muat); });
    });

    // detail & transaksi lintas modul
    $('#tb-customer').on('click', '.cs-lihat', function () { lihat($(this).data('kode')); });
    function lihat(kode) {
        $.getJSON(TOP.siteUrl + 'Customer/detail/' + encodeURIComponent(kode)).done(function (d) {
            if (!d.status) { ok(d); return; }
            var c = d.c, b = function (l, v) { return v ? '<dt>' + l + '</dt><dd>' + esc(v) + '</dd>' : ''; };
            var h = '<div class="row"><div class="col-lg-6"><dl>' + b('Kode', c.kode_cus) + b('Nama', c.nama_cus) + b('Singkatan', c.kode_nama) + b('Kelompok', c.kelompok || 'Belum dikelompokkan') + b('Bidang usaha', c.detail)
                + '</dl></div><div class="col-lg-6"><dl>' + b('Alamat', c.alamat) + b('Kota', c.kota) + b('Telepon', c.no_tlp) + b('Fax', c.no_fax) + b('Contact person', c.tlp_person) + '</dl></div></div>';
            var keys = Object.keys(d.trx);
            if (!keys.length) h += '<div class="alert alert-light border mt-3 mb-0">Belum ada transaksi di After Sales, Gudang maupun Marketing.</div>';
            else {
                h += '<div class="cs-ring">';
                $.each(d.trx, function (k, t) { h += '<div data-k="' + k + '"><small>' + esc(t.modul) + '</small><b>' + t.jumlah + '</b> ' + esc(t.label) + (t.total ? '<em>' + rp(t.total) + '</em>' : '') + (t.akhir ? '<em>terakhir ' + tgl(t.akhir) + '</em>' : '') + '</div>'; });
                h += '</div><div id="d-trx"></div>';
            }
            $('#d-judul').text(c.nama_cus + ' (' + c.kode_cus + ')'); $('#d-isi').html(h); $('#m-detail').modal('show');
            function tampil(k) {
                var t = d.trx[k]; $('.cs-ring > div').removeClass('aktif').filter('[data-k=' + k + ']').addClass('aktif');
                var r = '<div class="d-flex align-items-center mb-1"><b>' + esc(t.modul + ' — ' + t.label) + '</b><a class="ml-auto small" href="' + TOP.siteUrl + t.link + '">Buka menu <i class="fas fa-external-link-alt"></i></a></div>'
                    + '<table class="table table-sm cs-list"><thead><tr><th>Tanggal</th><th>Nomor</th><th>Keterangan</th>' + (t.total != null ? '<th class="text-right">Nilai</th>' : '') + '</tr></thead><tbody>';
                $.each(t.rows, function (i, x) { r += '<tr><td style="white-space:nowrap">' + tgl(x.tgl) + '</td><td>' + esc(x.no) + '</td><td>' + esc(x.ket) + '</td>' + (t.total != null ? '<td class="text-right">' + rp(x.nilai) + '</td>' : '') + '</tr>'; });
                r += '</tbody></table>' + (t.jumlah > t.rows.length ? '<div class="small text-muted">Menampilkan ' + t.rows.length + ' terbaru dari ' + t.jumlah + '.</div>' : '');
                $('#d-trx').html(r);
            }
            $('#d-isi').off('click').on('click', '.cs-ring > div', function () { tampil($(this).data('k')); });
            if (keys.length) tampil(keys[0]);
        });
    }

    // gabung
    s2('#g-ke', '#m-gabung');
    function bukaGabung(kode, nama, ke) {
        $('#g-dari').val(kode); $('#g-dari-nama, #g-dari-nama2').text(nama + ' (' + kode + ')');
        $('#g-ke').empty(); if (ke) $('#g-ke').append(new Option(ke.nama + ' (' + ke.kode + ')', ke.kode, true, true));
        $('#g-ke').trigger('change'); $('#m-dup').modal('hide'); $('#m-gabung').modal('show');
    }
    $('#tb-customer').on('click', '.cs-gabung', function () { bukaGabung($(this).data('kode'), $(this).data('nama')); });
    $('#g-ok').on('click', function () {
        var dari = $('#g-dari').val(), ke = $('#g-ke').val();
        if (!ke) { Swal.fire('Info', 'Pilih customer tujuan.', 'info'); return; }
        if (ke === dari) { Swal.fire('Info', 'Customer tujuan harus berbeda.', 'info'); return; }
        Swal.fire({ icon: 'warning', title: 'Gabungkan sekarang?', text: dari + ' akan dihapus setelah transaksinya dipindah ke ' + ke + '. Tidak bisa dibatalkan.', showCancelButton: true, confirmButtonText: 'Gabungkan', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626', reverseButtons: true })
            .then(function (x) { if (x.isConfirmed) post('Customer/gabung', { dari: dari, ke: ke }, function () { $('#m-gabung').modal('hide'); setTimeout(function () { location.reload(); }, 1200); }); });
    });

    // kelompok
    $('#cs-kel').on('click', function () { $('#m-kel').modal('show'); });
    $('#k-list').on('click', '.k-simpan', function () { var tr = $(this).closest('tr'); post('Customer/kelompok_simpan', { id: tr.data('id'), nama: tr.find('.k-nama').val() }); })
        .on('click', '.k-hapus', function () { var tr = $(this).closest('tr'); post('Customer/kelompok_hapus', { id: tr.data('id') }, function () { tr.remove(); }); });
    $('#k-tambah').on('click', function () { post('Customer/kelompok_simpan', { id: 0, nama: $('#k-baru').val() }, function () { setTimeout(function () { location.reload(); }, 800); }); });
    $('#m-kel').on('hidden.bs.modal', function () { location.reload(); });

    // data ganda
    $('#cs-dup').on('click', function () {
        $('#dup-isi').html('<div class="text-muted">Memeriksa…</div>'); $('#m-dup').modal('show');
        $.getJSON(TOP.siteUrl + 'Customer/duplikat').done(function (d) {
            if (!d.data.length) { $('#dup-isi').html('<div class="alert alert-success mb-0"><i class="fas fa-check-circle mr-1"></i>Tidak ditemukan nama customer yang mirip.</div>'); return; }
            var h = '<p class="small text-muted">Pasangan nama yang mirip. Pilih tombol untuk menggabungkan (customer kiri/kanan dipindah ke yang lain). Periksa dulu — nama mirip belum tentu customer yang sama.</p>';
            $.each(d.data, function (i, p) {
                var a = p[0], b = p[1], t = function (x) { return '<div class="x"><b>' + esc(x.nama_cus) + '</b><div class="cs-sub">' + esc(x.kode_cus) + (x.kota ? ' · ' + esc(x.kota) : '') + ' · ' + x.transaksi + ' transaksi</div></div>'; };
                h += '<div class="cs-dup">' + t(a) + '<i class="fas fa-arrows-alt-h text-muted"></i>' + t(b) + '<div class="btn-group btn-group-sm">'
                    + '<button class="btn btn-light border dup-g" data-a="' + esc(a.kode_cus) + '" data-an="' + esc(a.nama_cus) + '" data-b="' + esc(b.kode_cus) + '" data-bn="' + esc(b.nama_cus) + '">Pertahankan kanan</button>'
                    + '<button class="btn btn-light border dup-g" data-a="' + esc(b.kode_cus) + '" data-an="' + esc(b.nama_cus) + '" data-b="' + esc(a.kode_cus) + '" data-bn="' + esc(a.nama_cus) + '">Pertahankan kiri</button></div></div>';
            });
            $('#dup-isi').html(h);
        });
    });
    $('#dup-isi').on('click', '.dup-g', function () { var x = $(this).data(); setTimeout(function () { bukaGabung(x.a, x.an, { kode: x.b, nama: x.bn }); }, 350); });

    // hubungkan data marketing
    $('#cs-btn-hub, #cs-btn-hub2').on('click', function () {
        $('#hub-isi').html('<tr><td colspan="4" class="text-muted">Memuat…</td></tr>'); $('#m-hub').modal('show');
        $.getJSON(TOP.siteUrl + 'Customer/belum_terhubung').done(function (d) {
            if (!d.data.length) { $('#hub-isi').html('<tr><td colspan="4"><div class="alert alert-success mb-0"><i class="fas fa-check-circle mr-1"></i>Semua data Marketing sudah terhubung ke master customer.</div></td></tr>'); return; }
            var opsiKel = '<option value="">Kelompok…</option>' + $.map(KELOMPOK, function (k) { return '<option>' + esc(k) + '</option>'; }).join('');
            var h = '';
            $.each(d.data, function (i, x) {
                h += '<tr data-nama="' + esc(x.nama) + '"><td><b>' + esc(x.nama) + '</b></td><td class="text-right">' + x.unit + '</td><td><select class="hub-s" style="width:100%">'
                    + (x.saran ? '<option value="' + esc(x.saran.kode) + '" selected>' + esc(x.saran.nama + ' (' + x.saran.kode + ')') + '</option>' : '') + '</select>'
                    + (x.saran ? '<div class="cs-sub">Saran otomatis · kemiripan ' + x.saran.skor + '%</div>' : '') + '</td><td style="white-space:nowrap">'
                    + '<button class="btn btn-sm btn-primary hub-a" data-a="pilih">Hubungkan</button> '
                    + '<div class="d-inline-flex" style="gap:.25rem"><select class="form-control form-control-sm hub-k" style="width:120px">' + opsiKel + '</select><button class="btn btn-sm btn-light border hub-a" data-a="baru" title="Buat customer baru dengan nama ini">Baru</button></div> '
                    + '<button class="btn btn-sm btn-light border hub-a" data-a="abaikan" title="STOCK / DEMO / pameran">Bukan customer</button></td></tr>';
            });
            $('#hub-isi').html(h);
            $('#hub-isi .hub-s').each(function () { s2(this, '#m-hub'); });
        });
    });
    $('#hub-isi').on('click', '.hub-a', function () {
        var tr = $(this).closest('tr'), a = $(this).data('a');
        if (a === 'pilih' && !tr.find('.hub-s').val()) { Swal.fire('Info', 'Pilih customer master dulu.', 'info'); return; }
        post('Customer/hubungkan', { nama: tr.data('nama'), aksi: a, kode: tr.find('.hub-s').val(), kelompok: tr.find('.hub-k').val() }, function () { tr.fadeOut(200, function () { tr.remove(); }); muat(); });
    });
    $('#m-hub').on('hidden.bs.modal', function () { location.reload(); });
});
</script>
