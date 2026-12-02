<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Riwayat Pengguna — daftar aktivitas, detail, ekspor & pembersihan otomatis */
$e = function ($s) { return html_escape((string) $s); };
$KAT = $kategori;
$fmtByte = function ($b) { return $b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : number_format($b / 1024, 0, ',', '.') . ' KB'; };
?>
<style>
.rw-stat { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: .75rem; margin-bottom: 1rem; }
.rw-stat > div { background: var(--top-surface); border: 1px solid var(--top-line); border-radius: 1rem; padding: .8rem 1rem; box-shadow: var(--top-shadow); }
.rw-stat small { display: block; color: var(--top-muted); font-size: 11.5px; }
.rw-stat b { font-size: 20px; font-weight: 600; color: var(--top-text); }
.rw-stat i { float: right; color: var(--top-accent); opacity: .8; margin-top: 3px; }
.rw-stat .merah i, .rw-stat .merah b { color: #dc2626; }
.rw-filter .form-control, .rw-filter .custom-select { font-size: 13px; }
.rw-pil { display: flex; flex-wrap: wrap; gap: .35rem; margin-bottom: .75rem; }
.rw-pil button { border: 1px solid var(--top-line); background: var(--top-surface); color: var(--top-muted); border-radius: 999px; padding: .25rem .75rem; font-size: 12.5px; }
.rw-pil button.aktif { background: var(--top-accent); border-color: var(--top-accent); color: #fff; }
#tb-riwayat td { vertical-align: middle; font-size: 12.5px; }
.rw-user { display: flex; flex-direction: column; line-height: 1.25; }
.rw-user small, .rw-sub { color: var(--top-muted); font-size: 11px; }
.rw-kat { display: inline-flex; align-items: center; gap: .3rem; font-size: 11px; font-weight: 600; padding: .15rem .55rem; border-radius: 999px; white-space: nowrap; }
.rw-kat.k-success { background: #e7f6ee; color: #0f7a46; } .rw-kat.k-secondary { background: #eef0f3; color: #475467; }
.rw-kat.k-danger { background: #fdecec; color: #b42318; } .rw-kat.k-light { background: #f4f6fa; color: #667085; }
.rw-kat.k-primary { background: var(--top-accent-50); color: var(--top-accent-600); } .rw-kat.k-info { background: #e6f6fa; color: #0e7490; }
.rw-kat.k-warning { background: #fff4e5; color: #b54708; } .rw-kat.k-dark { background: #e4e7ec; color: #1d2939; }
.top-dark .rw-kat { background: rgba(255,255,255,.08) !important; color: #e5e7eb !important; }
.rw-st-gagal { color: #dc2626; font-weight: 600; } .rw-st-ok { color: #16a34a; }
.rw-detail dl { display: grid; grid-template-columns: 140px 1fr; gap: .3rem .9rem; font-size: 13px; margin: 0 0 1rem; }
.rw-detail dt { color: var(--top-muted); font-weight: 500; } .rw-detail dd { margin: 0; word-break: break-word; }
.rw-data { width: 100%; font-size: 12.5px; } .rw-data td { border-top: 1px solid var(--top-line); padding: .35rem .5rem; vertical-align: top; word-break: break-word; }
.rw-data td:first-child { color: var(--top-muted); width: 34%; font-family: SFMono-Regular, Consolas, monospace; font-size: 12px; }
.rw-ringkas { font-size: 12.5px; } .rw-ringkas li { display: flex; justify-content: space-between; padding: .2rem 0; border-bottom: 1px dashed var(--top-line); }
@media (max-width: 1199.98px) { .rw-stat { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 575.98px) { .rw-stat { grid-template-columns: repeat(2, minmax(0, 1fr)); } .rw-detail dl { grid-template-columns: 110px 1fr; } }
</style>

<div class="rw-stat">
    <div><i class="fas fa-stream"></i><small>Aktivitas</small><b id="st-total">–</b></div>
    <div><i class="fas fa-users"></i><small>Pengguna aktif</small><b id="st-pengguna">–</b></div>
    <div><i class="fas fa-pen"></i><small>Perubahan data</small><b id="st-perubahan">–</b></div>
    <div class="merah"><i class="fas fa-trash-alt"></i><small>Hapus / batal</small><b id="st-hapus">–</b></div>
    <div class="merah"><i class="fas fa-exclamation-triangle"></i><small>Gagal</small><b id="st-gagal">–</b></div>
    <div class="merah"><i class="fas fa-user-lock"></i><small>Gagal masuk</small><b id="st-login_gagal">–</b></div>
</div>

<div class="card">
    <div class="card-body rw-filter">
        <div class="rw-pil" id="rw-pil">
            <button type="button" class="aktif" data-k="">Semua</button>
            <button type="button" data-k="perubahan">Perubahan data</button>
            <button type="button" data-k="hapus">Hapus</button>
            <button type="button" data-k="batal">Batal / void</button>
            <button type="button" data-k="approval">Approval</button>
            <button type="button" data-k="akses">Masuk / keluar</button>
            <button type="button" data-k="lihat">Buka halaman</button>
            <button type="button" data-k="cetak">Cetak</button>
            <button type="button" data-k="ekspor">Ekspor</button>
        </div>
        <form id="rw-form" class="form-row" autocomplete="off" onsubmit="return false">
            <input type="hidden" name="kategori" id="f-kategori" value="">
            <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Dari</label><input type="date" class="form-control form-control-sm" name="dari" value="<?php echo date('Y-m-d', strtotime('-6 days')); ?>"></div>
            <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Sampai</label><input type="date" class="form-control form-control-sm" name="sampai" value="<?php echo date('Y-m-d'); ?>"></div>
            <div class="col-md-3 mb-2"><label class="small mb-1">Pengguna</label>
                <select class="form-control form-control-sm" name="id_user"><option value="">Semua pengguna</option>
                <?php foreach ($users as $u) { ?><option value="<?php echo (int) $u->id_user; ?>"><?php echo $e($u->full_name . ' (' . $u->username . ')' . ($u->nama_level ? ' · ' . $u->nama_level : '')); ?></option><?php } ?></select></div>
            <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Level</label>
                <select class="form-control form-control-sm" name="id_level"><option value="">Semua level</option>
                <?php foreach ($levels as $l) { ?><option value="<?php echo (int) $l->id_level; ?>"><?php echo $e($l->nama_level); ?></option><?php } ?></select></div>
            <div class="col-6 col-md-3 mb-2"><label class="small mb-1">Menu</label>
                <select class="form-control form-control-sm" name="modul"><option value="">Semua menu</option>
                <?php foreach ($modul as $m) { ?><option value="<?php echo $e($m->modul); ?>"><?php echo $e($m->nama !== '' ? $m->nama : $m->modul); ?></option><?php } ?></select></div>
            <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Status</label>
                <select class="form-control form-control-sm" name="status"><option value="">Semua</option><option value="berhasil">Berhasil</option><option value="gagal">Gagal</option></select></div>
            <div class="col-6 col-md-6 mb-2"><label class="small mb-1">Cari</label>
                <input type="search" class="form-control form-control-sm" name="q" placeholder="No. WO / SPK / PO, nama, IP, isi data…"></div>
            <div class="col-md-4 mb-2 d-flex align-items-end" style="gap:.4rem">
                <button type="button" class="btn btn-sm btn-primary" id="rw-cari"><i class="fas fa-search mr-1"></i>Tampilkan</button>
                <button type="button" class="btn btn-sm btn-light border" id="rw-ekspor"><i class="fas fa-file-csv mr-1"></i>Ekspor CSV</button>
            </div>
        </form>
    </div>
    <div class="card-body pt-0">
        <table class="table table-hover w-100" id="tb-riwayat">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Menu / referensi</th><th>Status</th><th></th></tr></thead>
        </table>
    </div>
</div>

<div class="row">
<div class="col-lg-4">
    <div class="card"><div class="card-header"><h3 class="card-title"><i class="fas fa-user-clock mr-1"></i>Paling aktif</h3></div>
        <div class="card-body"><ul class="list-unstyled rw-ringkas mb-0" id="rw-top"><li class="text-muted">–</li></ul></div></div>
    <div class="card"><div class="card-header"><h3 class="card-title"><i class="fas fa-th-list mr-1"></i>Menu paling sering</h3></div>
        <div class="card-body"><ul class="list-unstyled rw-ringkas mb-0" id="rw-menu"><li class="text-muted">–</li></ul></div></div>
</div>
<div class="col-lg-8">

    <div class="card"><div class="card-header"><h3 class="card-title"><i class="fas fa-broom mr-1"></i>Pembersihan otomatis</h3></div>
    <div class="card-body small">
        <div class="mb-2 text-muted">Tersimpan <b class="text-body"><?php echo number_format($total, 0, ',', '.'); ?></b> riwayat<?php echo $awal ? ' sejak ' . $e(date('d-m-Y', strtotime($awal))) : ''; ?>.
            File log error sistem: <b class="text-body"><?php echo (int) $log_file; ?></b> file (<?php echo $fmtByte($log_byte); ?>).</div>
        <?php if ($set['hasil_bersih'] !== '') { ?><div class="mb-2 text-muted"><i class="fas fa-check-circle text-success mr-1"></i>Terakhir: <?php echo $e($set['hasil_bersih']); ?></div><?php } ?>
        <?php if ($pengelola) { ?>
        <form id="rw-set" autocomplete="off" onsubmit="return false">
            <div class="form-group mb-2"><label class="mb-1">Simpan riwayat selama</label>
                <select class="form-control form-control-sm" name="simpan_hari">
                <?php foreach ($masa as $h => $lb) { ?><option value="<?php echo $h; ?>"<?php echo (int) $set['simpan_hari'] === $h ? ' selected' : ''; ?>><?php echo $e($lb); ?></option><?php } ?></select>
                <div class="text-muted mt-1">Riwayat yang lebih lama dihapus otomatis sekali sehari.</div></div>
            <div class="form-group mb-2"><label class="mb-1">Hapus file log error sistem setelah</label>
                <select class="form-control form-control-sm" name="log_error_hari">
                <?php foreach (array(7, 14, 30, 60, 90) as $h) { ?><option value="<?php echo $h; ?>"<?php echo (int) $set['log_error_hari'] === $h ? ' selected' : ''; ?>><?php echo $h; ?> hari</option><?php } ?></select></div>
            <div class="custom-control custom-checkbox mb-2">
                <input type="checkbox" class="custom-control-input" id="rw-hal" name="catat_halaman" value="Y"<?php echo $set['catat_halaman'] === 'Y' ? ' checked' : ''; ?>>
                <label class="custom-control-label" for="rw-hal">Catat juga halaman yang dibuka</label>
                <div class="text-muted">Matikan bila hanya ingin mencatat perubahan data, masuk/keluar, cetak & ekspor.</div></div>
            <button type="button" class="btn btn-sm btn-primary btn-block" id="rw-simpan-set"><i class="fas fa-save mr-1"></i>Simpan pengaturan</button>
        </form>
        <hr>
        <button type="button" class="btn btn-sm btn-light border btn-block mb-2" id="rw-bersih-now"><i class="fas fa-broom mr-1"></i>Jalankan pembersihan sekarang</button>
        <div class="mb-1 font-weight-600">Hapus periode tertentu</div>
        <div class="form-row">
            <div class="col-6 mb-1"><input type="date" class="form-control form-control-sm" id="rb-dari"></div>
            <div class="col-6 mb-1"><input type="date" class="form-control form-control-sm" id="rb-sampai" max="<?php echo date('Y-m-d', strtotime('-8 days')); ?>"></div>
        </div>
        <div class="text-muted mb-2">Unduh dulu CSV periode itu bila ingin diarsipkan. Riwayat 7 hari terakhir tidak bisa dihapus.</div>
        <button type="button" class="btn btn-sm btn-outline-danger btn-block" id="rw-bersih-periode"><i class="fas fa-trash-alt mr-1"></i>Hapus periode</button>
        <?php } else { ?>
        <div class="text-muted">Masa simpan: <?php echo $e(isset($masa[(int) $set['simpan_hari']]) ? $masa[(int) $set['simpan_hari']] : $set['simpan_hari'] . ' hari'); ?>. Pengaturan hanya dapat diubah Administrator.</div>
        <?php } ?>
    </div></div>
</div>
</div>

<div class="modal fade" id="modal-riwayat" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="fas fa-history mr-1"></i>Detail riwayat</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body rw-detail" id="rw-detail-isi"></div>
        <div class="modal-footer"><button type="button" class="btn btn-light border" data-dismiss="modal">Tutup</button></div>
    </div></div>
</div>

<script>
$(function () {
    var KAT = <?php echo json_encode($KAT); ?>, $f = $('#rw-form');
    function esc(t) { return $('<div>').text(t == null ? '' : String(t)).html(); }
    function param() { var o = {}; $.each($f.serializeArray(), function (i, x) { o[x.name] = x.value; }); return o; }
    function badge(k) { var x = KAT[k] || [k, 'fas fa-circle', 'light']; return '<span class="rw-kat k-' + x[2] + '"><i class="' + x[1] + '"></i>' + esc(x[0]) + '</span>'; }
    function tgl(w) { var d = String(w).split(/[- :]/); return d.length >= 5 ? d[2] + '-' + d[1] + '-' + d[0] + ' <span class="rw-sub">' + d[3] + ':' + d[4] + ':' + (d[5] || '00') + '</span>' : esc(w); }
    function angka(n) { return (n || 0).toLocaleString('id-ID'); }

    var tb = $('#tb-riwayat').DataTable({
        processing: true, serverSide: true, searching: false, ordering: false, pageLength: 25, lengthMenu: [25, 50, 100, 250],
        ajax: { url: TOP.siteUrl + 'RiwayatPengguna/ajax_list', type: 'POST', data: function (d) { return $.extend(d, param()); } },
        language: { processing: 'Memuat…', emptyTable: 'Belum ada riwayat pada filter ini.', info: '_START_–_END_ dari _TOTAL_ riwayat', infoEmpty: '0 riwayat',
                    lengthMenu: 'Tampil _MENU_', paginate: { previous: '‹', next: '›' } },
        columns: [
            { data: 'waktu', render: function (v) { return '<span style="white-space:nowrap">' + tgl(v) + '</span>'; } },
            { data: 'nama', render: function (v, t, r) { return '<div class="rw-user"><b>' + esc(v || r.username || '—') + '</b><small>' + esc([r.nama_level, r.lokasi].filter(Boolean).join(' · ')) + '</small><small>' + esc(r.perangkat) + (r.ip ? ' · ' + esc(r.ip) : '') + '</small></div>'; } },
            { data: 'kategori', render: function (v, t, r) { return badge(v) + '<div class="mt-1">' + esc(r.keterangan) + '</div>' + (r.pesan ? '<div class="rw-sub">' + esc(r.pesan) + '</div>' : ''); } },
            { data: 'nama_menu', render: function (v, t, r) { return esc(v || r.modul) + (r.ref ? '<div class="rw-sub">' + esc(r.ref) + '</div>' : ''); } },
            { data: 'status', render: function (v, t, r) { return '<span style="white-space:nowrap">' + (v === 'gagal' ? '<span class="rw-st-gagal"><i class="fas fa-times-circle mr-1"></i>Gagal</span>' : '<span class="rw-st-ok"><i class="fas fa-check-circle mr-1"></i>Berhasil</span>') + '</span>'; } },
            { data: 'id', render: function (v) { return '<button type="button" class="btn btn-xs btn-light border rw-lihat" data-id="' + v + '" title="Detail"><i class="fas fa-search-plus"></i></button>'; } }
        ]
    });
    function ringkasan() {
        $.getJSON(TOP.siteUrl + 'RiwayatPengguna/ringkasan', param()).done(function (d) {
            if (!d || !d.status) return;
            $.each(d.r, function (k, v) { $('#st-' + k).text(angka(v)); });
            $('#rw-top').html($.map(d.top, function (x) { return '<li><span>' + esc(x.nama || x.username) + '</span><b>' + angka(+x.n) + '</b></li>'; }).join('') || '<li class="text-muted">Belum ada data</li>');
            $('#rw-menu').html($.map(d.menu, function (x) { return '<li><span>' + esc(x.nama) + '</span><b>' + angka(+x.n) + '</b></li>'; }).join('') || '<li class="text-muted">Belum ada data</li>');
        });
    }
    function muat() { tb.ajax.reload(); ringkasan(); }
    ringkasan();
    $('#rw-cari').on('click', muat);
    $f.on('change', 'select, input[type=date]', muat);
    $f.on('keydown', 'input[name=q]', function (e) { if (e.key === 'Enter') { e.preventDefault(); muat(); } });
    $('#rw-pil').on('click', 'button', function () { $(this).addClass('aktif').siblings().removeClass('aktif'); $('#f-kategori').val($(this).data('k')); muat(); });
    $('#rw-ekspor').on('click', function () { window.location = TOP.siteUrl + 'RiwayatPengguna/ekspor?' + $.param(param()); });

    // detail
    function isiData(o, awal) {
        var h = '';
        $.each(o, function (k, v) {
            var nama = awal ? awal + '.' + k : k;
            if (v !== null && typeof v === 'object') h += isiData(v, nama);
            else h += '<tr><td>' + esc(nama) + '</td><td>' + (v === '' ? '<span class="text-muted">(kosong)</span>' : esc(v)) + '</td></tr>';
        });
        return h;
    }
    $('#tb-riwayat').on('click', '.rw-lihat', function () {
        $.getJSON(TOP.siteUrl + 'RiwayatPengguna/detail/' + $(this).data('id')).done(function (d) {
            if (!d || !d.status) { Swal.fire('Info', (d && d.pesan) || 'Tidak ditemukan', 'info'); return; }
            var r = d.r, b = function (l, v) { return v === '' || v == null ? '' : '<dt>' + l + '</dt><dd>' + v + '</dd>'; };
            var h = '<dl>' + b('Waktu', tgl(r.waktu)) + b('Pengguna', esc(r.nama) + ' <span class="rw-sub">(' + esc(r.username) + ', ID ' + esc(r.id_user) + ')</span>')
                + b('Level / cabang', esc([r.nama_level, r.lokasi].filter(Boolean).join(' · '))) + b('Jenis', badge(r.kategori)) + b('Aktivitas', esc(r.keterangan))
                + b('Menu', esc(r.nama_menu || r.modul) + ' <span class="rw-sub">' + esc(r.modul + '/' + r.aksi) + '</span>') + b('Referensi', esc(r.ref))
                + b('Status', (r.status === 'gagal' ? '<span class="rw-st-gagal">Gagal</span>' : '<span class="rw-st-ok">Berhasil</span>') + ' <span class="rw-sub">HTTP ' + esc(r.kode_http) + ' · ' + esc(r.durasi_ms) + ' ms</span>')
                + b('Pesan sistem', esc(r.pesan)) + b('Alamat', esc(r.metode) + ' /' + esc(r.url)) + b('Perangkat', esc(r.perangkat)) + b('IP', esc(r.ip))
                + b('Browser', '<span class="rw-sub">' + esc(r.user_agent) + '</span>') + '</dl>';
            if (r.data && !$.isEmptyObject(r.data)) h += '<div class="font-weight-bold mb-1" style="font-size:13px">Data yang dikirim</div><table class="rw-data">' + isiData(r.data, '') + '</table>'
                + '<div class="rw-sub mt-1">Kata sandi & token tidak pernah dicatat (ditampilkan ***).</div>';
            else h += '<div class="text-muted small">Tidak ada data isian (hanya membuka halaman / tautan).</div>';
            $('#rw-detail-isi').html(h); $('#modal-riwayat').modal('show');
        });
    });

    // pengaturan & pembersihan
    function kirim(url, data, ok) {
        $.post(TOP.siteUrl + url, data, null, 'json').done(function (r) {
            if (r && r.status) { Swal.fire({ icon: 'success', title: r.pesan, toast: true, position: 'top-end', timer: 2500, showConfirmButton: false }); if (ok) ok(); }
            else Swal.fire('Gagal', (r && r.pesan) || 'Gagal memproses.', 'error');
        }).fail(function (x) { Swal.fire('Gagal', (x.responseJSON && x.responseJSON.pesan) || 'Gagal memproses.', 'error'); });
    }
    $('#rw-simpan-set').on('click', function () {
        var d = $('#rw-set').serializeArray(); if (!$('#rw-hal').is(':checked')) d.push({ name: 'catat_halaman', value: 'N' });
        kirim('RiwayatPengguna/simpan_setting', $.param(d));
    });
    $('#rw-bersih-now').on('click', function () {
        Swal.fire({ icon: 'warning', title: 'Jalankan pembersihan sekarang?', text: 'Riwayat yang lebih lama dari masa simpan dan file log error lama akan dihapus permanen.', showCancelButton: true, confirmButtonText: 'Ya, bersihkan', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626', reverseButtons: true })
            .then(function (x) { if (x.isConfirmed) kirim('RiwayatPengguna/bersihkan', { mode: 'otomatis' }, function () { setTimeout(function () { location.reload(); }, 1200); }); });
    });
    $('#rw-bersih-periode').on('click', function () {
        var a = $('#rb-dari').val(), z = $('#rb-sampai').val();
        if (!a || !z) { Swal.fire('Info', 'Isi tanggal dari dan sampai.', 'info'); return; }
        Swal.fire({ icon: 'warning', title: 'Hapus riwayat ' + a.split('-').reverse().join('-') + ' s/d ' + z.split('-').reverse().join('-') + '?', text: 'Penghapusan permanen. Ekspor CSV dulu bila perlu arsip.', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626', reverseButtons: true })
            .then(function (x) { if (x.isConfirmed) kirim('RiwayatPengguna/bersihkan', { mode: 'rentang', dari: a, sampai: z }, function () { setTimeout(function () { location.reload(); }, 1200); }); });
    });
});
</script>
