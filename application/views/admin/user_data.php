<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Daftar Pengguna: KPI, filter, tabel ringkas, form user, wilayah akses & hak khusus per user */
$bolehTambah = $akses->add_level === 'Y'; $bolehUbah = $akses->edit_level === 'Y'; $bolehHapus = $akses->delete_level === 'Y';
?>
<style>
.us-kpi { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .75rem; margin-bottom: 1rem; }
.us-kpi > div { background: #fff; border-radius: .7rem; padding: .8rem 1rem; box-shadow: 0 1px 3px rgba(15,23,42,.08); display: flex; gap: .75rem; align-items: center; cursor: pointer; border: 2px solid transparent; }
.us-kpi > div.on { border-color: #2563eb; }
.us-kpi i { width: 38px; height: 38px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; }
.us-kpi b { display: block; font-size: 1.35rem; line-height: 1.1; }
.us-kpi small { color: #64748b; }
.us-card { background: #fff; border-radius: .7rem; box-shadow: 0 1px 3px rgba(15,23,42,.08); }
.us-filter { padding: .75rem 1rem; display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; border-bottom: 1px solid #f1f5f9; }
.us-filter .form-control { width: auto; min-width: 150px; }
.us-filter input[type=search] { min-width: 240px; }
.us-tbl { width: 100%; font-size: 13px; }
.us-tbl th { background: #f8fafc; color: #475569; font-size: 11.5px; text-transform: uppercase; letter-spacing: .02em; padding: .55rem .75rem; border-bottom: 1px solid #e2e8f0; white-space: nowrap; }
.us-tbl td { padding: .55rem .75rem; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
.us-tbl tr:hover td { background: #f8fafc; }
.us-tbl tr.off td { color: #94a3b8; }
.us-ava { width: 38px; height: 38px; border-radius: 50%; object-fit: cover; flex: none; display: inline-flex; align-items: center; justify-content: center; color: #fff; font-weight: 700; font-size: 13px; }
.us-nama b { display: block; color: #0f172a; line-height: 1.2; }
.us-tbl tr.off .us-nama b { color: #94a3b8; }
.us-nama small { color: #64748b; }
.us-chip { display: inline-block; font-size: 11px; padding: .08rem .5rem; border-radius: 99px; background: #f1f5f9; color: #475569; margin: 0 .2rem .15rem 0; white-space: nowrap; }
.us-chip.lv { background: #eef2ff; color: #4338ca; font-weight: 600; }
.us-chip.w { background: #ecfeff; color: #0e7490; }
.us-chip.k { background: #fef3c7; color: #92400e; }
.us-st { display: inline-flex; align-items: center; gap: .35rem; font-size: 12px; }
.us-st:before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: #22c55e; }
.us-st.off:before { background: #cbd5e1; }
.us-aksi { white-space: nowrap; text-align: right; }
.us-aksi .btn { padding: .2rem .45rem; }
.us-kosong { padding: 3rem; text-align: center; color: #94a3b8; }
.us-foto-prev { width: 64px; height: 64px; border-radius: 50%; object-fit: cover; background: #e2e8f0; }
@media (max-width: 767px) { .us-kpi { grid-template-columns: repeat(2, minmax(0, 1fr)); } .us-hide-sm { display: none; } }
</style>

<section class="content"><div class="container-fluid">
    <div class="us-kpi">
        <div data-f=""><i class="fas fa-users bg-primary text-white"></i><div><b id="k-total">0</b><small>Total pengguna</small></div></div>
        <div data-f="Y"><i class="fas fa-user-check bg-success text-white"></i><div><b id="k-aktif">0</b><small>Aktif</small></div></div>
        <div data-f="N"><i class="fas fa-user-slash bg-secondary text-white"></i><div><b id="k-off">0</b><small>Nonaktif</small></div></div>
        <div data-f="K"><i class="fas fa-user-shield bg-warning text-white"></i><div><b id="k-khusus">0</b><small>Punya hak khusus</small></div></div>
    </div>

    <div class="us-card">
        <div class="us-filter">
            <input type="search" class="form-control form-control-sm" id="f-cari" placeholder="Cari nama / username..." value="<?php echo html_escape($cari); ?>">
            <select class="form-control form-control-sm" id="f-level"><option value="">Semua level</option><?php foreach ($level as $l) echo '<option value="' . $l->id_level . '">' . html_escape($l->nama_level) . '</option>'; ?></select>
            <select class="form-control form-control-sm" id="f-kota"><option value="">Semua lokasi</option><?php foreach ($kota as $k) echo '<option>' . html_escape($k->nama_kota) . '</option>'; ?></select>
            <span class="text-muted small ml-1" id="f-info"></span>
            <div class="ml-auto d-flex" style="gap:.35rem">
                <a href="<?php echo site_url('userlevel'); ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-user-shield mr-1"></i>Level & hak akses</a>
                <?php if ($bolehTambah) { ?><button class="btn btn-sm btn-primary" id="us-baru"><i class="fas fa-user-plus mr-1"></i>Pengguna baru</button><?php } ?>
            </div>
        </div>
        <div class="table-responsive">
            <table class="us-tbl tb-asli">
                <thead><tr><th>Pengguna</th><th>Level</th><th class="us-hide-sm">Lokasi</th><th class="us-hide-sm">Wilayah akses</th><th>Status</th><th class="us-hide-sm">Login terakhir</th><th class="text-right">Aksi</th></tr></thead>
                <tbody id="us-body"><tr><td colspan="7" class="us-kosong"><i class="fas fa-spinner fa-spin"></i></td></tr></tbody>
            </table>
        </div>
    </div>
</div></section>

<!-- form user -->
<div class="modal fade" id="us-modal" tabindex="-1">
    <div class="modal-dialog modal-lg"><form class="modal-content" id="us-form" autocomplete="off" enctype="multipart/form-data">
        <div class="modal-header"><h5 class="modal-title">Pengguna</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
            <input type="hidden" name="id_user">
            <div class="d-flex align-items-center mb-3" style="gap:1rem">
                <img class="us-foto-prev" id="us-foto-prev" src="<?php echo base_url('assets/dist/img/avatar.png'); ?>" alt="">
                <div class="flex-fill"><label class="mb-1">Foto <small class="text-muted">(jpg/png, maks 1 MB, opsional)</small></label><input type="file" name="foto" accept="image/*" class="form-control-file"></div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6"><label>Nama lengkap <span class="text-danger">*</span></label><input name="full_name" class="form-control" maxlength="50" required></div>
                <div class="form-group col-md-6"><label>Username <span class="text-danger">*</span></label><input name="username" class="form-control" maxlength="20" pattern="[A-Za-z0-9._\-]{3,20}" required></div>
                <div class="form-group col-md-6"><label>Password <span class="us-pass-wajib text-danger">*</span></label>
                    <div class="input-group"><input name="password" type="password" class="form-control" minlength="6" autocomplete="new-password"><div class="input-group-append"><button type="button" class="btn btn-outline-secondary us-lihat-pass" tabindex="-1"><i class="fas fa-eye"></i></button></div></div>
                    <small class="text-muted us-pass-info">Kosongkan bila tidak diganti.</small></div>
                <div class="form-group col-md-3"><label>Level <span class="text-danger">*</span></label><select name="id_level" class="form-control" required><?php foreach ($level as $l) echo '<option value="' . $l->id_level . '">' . html_escape($l->nama_level) . '</option>'; ?></select></div>
                <div class="form-group col-md-3"><label>Lokasi kerja</label><select name="id_kota" class="form-control"><?php foreach ($kota as $k) echo '<option value="' . $k->id_kota . '">' . html_escape($k->nama_kota) . '</option>'; ?></select></div>
                <div class="form-group col-md-8 mb-0"><label class="d-block">Wilayah akses data <small class="text-muted">(tambah / ubah / hapus / impor)</small></label>
                    <div class="btn-group btn-group-toggle btn-group-sm mb-2" data-toggle="buttons">
                        <label class="btn btn-outline-primary"><input type="radio" name="wilayah_mode" value="level"> Ikut level</label>
                        <label class="btn btn-outline-primary"><input type="radio" name="wilayah_mode" value="semua"> Semua wilayah</label>
                        <label class="btn btn-outline-primary"><input type="radio" name="wilayah_mode" value="pilih"> Pilih wilayah</label>
                    </div>
                    <div class="us-wil-pilih"><?php foreach ($kota as $k) { ?>
                        <div class="custom-control custom-checkbox custom-control-inline"><input type="checkbox" class="custom-control-input" id="us-w-<?php echo $k->id_kota; ?>" name="wilayah[]" value="<?php echo html_escape($k->nama_kota); ?>"><label class="custom-control-label" for="us-w-<?php echo $k->id_kota; ?>"><?php echo html_escape($k->nama_kota); ?></label></div>
                    <?php } ?></div>
                </div>
                <div class="form-group col-md-4 mb-0"><label>Status</label><select name="is_active" class="form-control"><option value="Y">Aktif</option><option value="N">Nonaktif</option></select></div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-primary"><i class="fas fa-save mr-1"></i>Simpan</button></div>
    </form></div>
</div>

<!-- hak khusus user -->
<div class="modal fade" id="us-akses" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><div><h5 class="modal-title mb-0">Hak akses khusus <span id="us-akses-nama"></span></h5>
            <small class="text-muted">Centang berbeda dari level ditandai <span class="badge" style="box-shadow:0 0 0 2px #f59e0b">&nbsp;</span>. Hanya submenu yang berbeda yang disimpan, sisanya tetap mengikuti hak level.</small></div>
            <button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body p-2">
            <div class="d-flex flex-wrap mb-2" style="gap:.4rem">
                <input type="search" class="form-control form-control-sm" style="max-width:240px" id="us-akses-cari" placeholder="Cari menu / submenu...">
                <div class="btn-group btn-group-sm"><button class="btn btn-light border us-preset" data-p="level"><i class="fas fa-undo mr-1 text-secondary"></i>Sama dengan level</button>
                    <button class="btn btn-light border us-preset" data-p="penuh"><i class="fas fa-check-double mr-1 text-success"></i>Semua hak</button>
                    <button class="btn btn-light border us-preset" data-p="lihat"><i class="fas fa-eye mr-1 text-primary"></i>Hanya lihat</button>
                    <button class="btn btn-light border us-preset" data-p="kosong"><i class="fas fa-ban mr-1 text-danger"></i>Kosongkan</button></div>
            </div>
            <div id="us-matriks"></div>
        </div>
        <div class="modal-footer"><button class="btn btn-outline-secondary mr-auto" id="us-akses-reset"><i class="fas fa-undo mr-1"></i>Hapus hak khusus</button>
            <button class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-primary" id="us-akses-simpan"><i class="fas fa-save mr-1"></i>Simpan</button></div>
    </div></div>
</div>

<script src="<?php echo base_url('assets/js/top-akses.js'); ?>"></script>
<script>
$(function () {
    var URL = '<?php echo site_url('user'); ?>/', DATA = [], SAYA = 0, fStatus = '', idAkses = 0;
    var BOLEH = { ubah: <?php echo $bolehUbah ? 'true' : 'false'; ?>, hapus: <?php echo $bolehHapus ? 'true' : 'false'; ?> };
    var AVA = '<?php echo base_url('assets/dist/img/avatar.png'); ?>', WARNA = ['#2563eb', '#0891b2', '#7c3aed', '#db2777', '#ea580c', '#16a34a', '#475569'];
    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function pesan(ok, t) { if (window.Swal) Swal.fire({ icon: ok ? 'success' : 'error', title: t, showConfirmButton: !ok, timer: ok ? 1800 : undefined }); else alert(t); }
    function post(u, d, file) {
        var o = { url: URL + u, type: 'POST', data: d, dataType: 'json' };
        if (file) { o.processData = false; o.contentType = false; }
        return $.ajax(o).fail(function (x) { pesan(false, (x.responseJSON && x.responseJSON.pesan) || 'Gagal memproses permintaan.'); });
    }
    function tgl(t) { if (!t) return '<span class="text-muted">–</span>'; var d = new Date(t.replace(' ', 'T')); return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) + ' <small class="text-muted">' + d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + '</small>'; }

    function muat() { $.getJSON(URL + 'data', function (r) { DATA = r.data; SAYA = r.saya; gambar(); }); }

    function gambar() {
        var q = $('#f-cari').val().toLowerCase(), lv = $('#f-level').val(), kt = $('#f-kota').val();
        $('#k-total').text(DATA.length);
        $('#k-aktif').text(DATA.filter(function (u) { return u.is_active !== 'N'; }).length);
        $('#k-off').text(DATA.filter(function (u) { return u.is_active === 'N'; }).length);
        $('#k-khusus').text(DATA.filter(function (u) { return u.khusus > 0; }).length);
        var rows = DATA.filter(function (u) {
            return (!q || (u.full_name + ' ' + u.username).toLowerCase().indexOf(q) >= 0) && (!lv || String(u.id_level) === lv) && (!kt || u.lokasi === kt) &&
                (!fStatus || (fStatus === 'K' ? u.khusus > 0 : (fStatus === 'N' ? u.is_active === 'N' : u.is_active !== 'N')));
        });
        $('#f-info').text(rows.length + ' dari ' + DATA.length + ' pengguna');
        $('#us-body').html(rows.length ? rows.map(function (u) {
            var off = u.is_active === 'N', ini = +u.id_user === SAYA, nama = u.full_name || u.username;
            var ava = u.foto ? '<img class="us-ava" src="' + esc(u.foto) + '" alt="">' : '<span class="us-ava" style="background:' + WARNA[u.id_user % WARNA.length] + '">' + esc(nama.substr(0, 2).toUpperCase()) + '</span>';
            var wil = u.wilayah_semua ? '<span class="us-chip w">Semua</span>' : u.wilayah_efektif.map(function (w) { return '<span class="us-chip w">' + esc(w) + '</span>'; }).join('');
            if (u.wilayah_akses) wil += '<i class="fas fa-user-tag text-warning ml-1" title="Diatur khusus untuk user ini"></i>';
            return '<tr class="' + (off ? 'off' : '') + '"><td><div class="d-flex align-items-center" style="gap:.6rem">' + ava + '<div class="us-nama"><b>' + esc(nama) + (ini ? ' <span class="us-chip">Anda</span>' : '') + '</b><small>@' + esc(u.username) + '</small></div></div></td>' +
                '<td><span class="us-chip lv">' + esc(u.nama_level || '—') + '</span>' + (u.khusus ? '<span class="us-chip k" title="Submenu dengan hak khusus"><i class="fas fa-user-shield mr-1"></i>' + u.khusus + ' khusus</span>' : '') + '</td>' +
                '<td class="us-hide-sm">' + esc(u.lokasi || '–') + '</td><td class="us-hide-sm">' + wil + '</td>' +
                '<td><span class="us-st' + (off ? ' off' : '') + '">' + (off ? 'Nonaktif' : 'Aktif') + '</span></td>' +
                '<td class="us-hide-sm">' + tgl(u.terakhir_login) + '</td>' +
                '<td class="us-aksi">' + (BOLEH.ubah ? '<button class="btn btn-light border us-ubah" data-id="' + u.id_user + '" title="Ubah"><i class="fas fa-pen text-primary"></i></button> ' +
                    (+u.id_level !== 1 ? '<button class="btn btn-light border us-hak" data-id="' + u.id_user + '" title="Hak akses khusus"><i class="fas fa-user-shield text-warning"></i></button> ' : '') : '') +
                '<div class="btn-group"><button class="btn btn-light border dropdown-toggle" data-toggle="dropdown" title="Lainnya"><i class="fas fa-ellipsis-h"></i></button><div class="dropdown-menu dropdown-menu-right">' +
                (BOLEH.ubah ? '<a class="dropdown-item us-reset" href="#" data-id="' + u.id_user + '"><i class="fas fa-key mr-2 text-secondary"></i>Reset password</a>' +
                    (!ini ? '<a class="dropdown-item us-status" href="#" data-id="' + u.id_user + '"><i class="fas ' + (off ? 'fa-toggle-on text-success' : 'fa-toggle-off text-secondary') + ' mr-2"></i>' + (off ? 'Aktifkan' : 'Nonaktifkan') + '</a>' : '') : '') +
                (BOLEH.hapus && !ini ? '<div class="dropdown-divider"></div><a class="dropdown-item text-danger us-hapus" href="#" data-id="' + u.id_user + '"><i class="fas fa-trash mr-2"></i>Hapus</a>' : '') +
                '<a class="dropdown-item" href="<?php echo site_url('userlevel'); ?>"><i class="fas fa-layer-group mr-2 text-secondary"></i>Hak level ' + esc(u.nama_level || '') + '</a>' +
                '</div></div></td></tr>';
        }).join('') : '<tr><td colspan="7" class="us-kosong">Tidak ada pengguna yang cocok.</td></tr>');
    }
    function cari(id) { return DATA.filter(function (u) { return +u.id_user === +id; })[0]; }

    $('#f-cari').on('input', gambar); $('#f-level, #f-kota').on('change', gambar);
    $('.us-kpi > div').on('click', function () { fStatus = $(this).data('f') || ''; $('.us-kpi > div').removeClass('on'); if (fStatus) $(this).addClass('on'); gambar(); });

    function form(u) {
        var f = $('#us-form')[0]; f.reset();
        f.id_user.value = u ? u.id_user : ''; f.full_name.value = u ? u.full_name : ''; f.username.value = u ? u.username : '';
        if (u) { f.id_level.value = u.id_level; $(f.id_kota).find('option').filter(function () { return $(this).text() === u.lokasi; }).prop('selected', true); f.is_active.value = u.is_active === 'N' ? 'N' : 'Y'; }
        $(f.password).prop('required', !u); $('.us-pass-wajib').toggle(!u); $('.us-pass-info').toggle(!!u);
        var wa = u ? (u.wilayah_akses || '') : '', mode = wa === '*' ? 'semua' : (wa ? 'pilih' : 'level');
        $(f).find('[name=wilayah_mode]').each(function () { var on = this.value === mode; this.checked = on; $(this).parent().toggleClass('active', on); });
        $(f).find('[name="wilayah[]"]').each(function () { this.checked = mode === 'pilih' && wa.split(',').indexOf(this.value) >= 0; });
        $('.us-wil-pilih').toggle(mode === 'pilih');
        $('#us-foto-prev').attr('src', u && u.foto ? u.foto : AVA);
        $('#us-modal .modal-title').text(u ? 'Ubah pengguna' : 'Pengguna baru');
        $('#us-modal').modal('show');
    }
    $('#us-baru').on('click', function () { form(null); });
    $('#us-form').on('change', '[name=wilayah_mode]', function () { $('.us-wil-pilih').toggle(this.value === 'pilih'); })
        .on('change', '[name=foto]', function () { if (this.files[0]) $('#us-foto-prev').attr('src', window.URL.createObjectURL(this.files[0])); })
        .on('click', '.us-lihat-pass', function () { var i = $('#us-form [name=password]'); i.attr('type', i.attr('type') === 'password' ? 'text' : 'password'); })
        .on('submit', function (e) {
            e.preventDefault();
            post('simpan', new FormData(this), true).done(function (r) { pesan(r.status, r.pesan); if (r.status) { $('#us-modal').modal('hide'); muat(); } });
        });

    $('#us-body')
        .on('click', '.us-ubah', function () { form(cari($(this).data('id'))); })
        .on('click', '.us-status', function (e) { e.preventDefault(); post('status', { id: $(this).data('id') }).done(function (r) { pesan(r.status, r.pesan); muat(); }); })
        .on('click', '.us-reset', function (e) {
            e.preventDefault(); var u = cari($(this).data('id'));
            if (confirm('Reset password ' + u.username + ' ke password default?')) post('reset', { id: u.id_user }).done(function (r) { pesan(r.status, r.pesan); });
        })
        .on('click', '.us-hapus', function (e) {
            e.preventDefault(); var u = cari($(this).data('id'));
            if (confirm('Hapus pengguna ' + u.username + '? Sebaiknya nonaktifkan saja bila pengguna pernah membuat transaksi.')) post('hapus', { id: u.id_user }).done(function (r) { pesan(r.status, r.pesan); if (r.status) muat(); });
        })
        .on('click', '.us-hak', function () {
            idAkses = $(this).data('id'); var u = cari(idAkses);
            $('#us-akses-nama').text(u.full_name + ' (' + (u.nama_level || '') + ')'); $('#us-akses-cari').val('');
            $('#us-matriks').html('<div class="text-center p-5"><i class="fas fa-spinner fa-spin"></i></div>'); $('#us-akses').modal('show');
            $.getJSON(URL + 'akses/' + idAkses, function (r) { TOPAkses.render('#us-matriks', r.menu, { mode: 'user' }); });
        });
    $('#us-akses-cari').on('input', function () { TOPAkses.cari('#us-matriks', this.value); });
    $('.us-preset').on('click', function () { TOPAkses.preset('#us-matriks', $(this).data('p')); });
    $('#us-akses-simpan').on('click', function () {
        post('simpan_akses', { id_user: idAkses, hak: JSON.stringify(TOPAkses.ambil('#us-matriks').hak) }).done(function (r) { pesan(r.status, r.pesan); if (r.status) { $('#us-akses').modal('hide'); muat(); } });
    });
    $('#us-akses-reset').on('click', function () {
        if (confirm('Hapus semua hak khusus? Hak akses user kembali sama dengan levelnya.')) post('simpan_akses', { id_user: idAkses, reset: 'Y' }).done(function (r) { pesan(r.status, r.pesan); if (r.status) { $('#us-akses').modal('hide'); muat(); } });
    });
    muat();
});
</script>
