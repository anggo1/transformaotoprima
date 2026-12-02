<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Level & Hak Akses: daftar level (kiri) + matriks hak per submenu (kanan) */
$bolehTambah = $akses->add_level === 'Y'; $bolehUbah = $akses->edit_level === 'Y'; $bolehHapus = $akses->delete_level === 'Y';
?>
<style>
.ul-grid { display: grid; grid-template-columns: 300px minmax(0, 1fr); gap: 1rem; align-items: start; }
.ul-list { background: #fff; border-radius: .7rem; box-shadow: 0 1px 3px rgba(15,23,42,.08); overflow: hidden; position: sticky; top: .75rem; }
.ul-list__head { padding: .75rem .85rem; border-bottom: 1px solid #f1f5f9; display: flex; gap: .4rem; align-items: center; }
.ul-list__body { max-height: calc(100vh - 190px); overflow: auto; }
.ul-item { display: flex; gap: .6rem; padding: .6rem .85rem; border-bottom: 1px solid #f8fafc; cursor: pointer; align-items: center; transition: background .12s; }
.ul-item:hover { background: #f8fafc; }
.ul-item.aktif { background: #eff6ff; box-shadow: inset 3px 0 0 #2563eb; }
.ul-ava { width: 36px; height: 36px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; color: #fff; flex: none; font-size: 14px; }
.ul-item b { display: block; font-size: 13.5px; color: #0f172a; line-height: 1.2; }
.ul-item small { color: #64748b; font-size: 11.5px; }
.ul-chip { display: inline-block; font-size: 11px; padding: .05rem .45rem; border-radius: 99px; background: #f1f5f9; color: #475569; margin-right: .25rem; white-space: nowrap; }
.ul-chip.w { background: #ecfeff; color: #0e7490; }
.ul-chip.s { background: #fef3c7; color: #92400e; }
.ul-panel { background: #fff; border-radius: .7rem; box-shadow: 0 1px 3px rgba(15,23,42,.08); }
.ul-panel__head { padding: .9rem 1rem; border-bottom: 1px solid #f1f5f9; display: flex; gap: .75rem; align-items: center; flex-wrap: wrap; }
.ul-panel__head h4 { margin: 0; font-size: 1.15rem; font-weight: 700; }
.ul-tool { padding: .6rem 1rem; display: flex; gap: .4rem; flex-wrap: wrap; align-items: center; border-bottom: 1px solid #f1f5f9; }
.ul-tool .form-control { max-width: 240px; }
.ul-foot { padding: .7rem 1rem; display: flex; gap: .5rem; align-items: center; justify-content: flex-end; border-top: 1px solid #f1f5f9; position: sticky; bottom: 0; background: #fff; border-radius: 0 0 .7rem .7rem; z-index: 4; }
.ul-dirty { color: #b45309; font-size: 12.5px; display: none; margin-right: auto; }
.ul-users { font-size: 12px; color: #475569; }
.ul-users a { color: #2563eb; }
.ul-kosong { padding: 3rem 1rem; text-align: center; color: #94a3b8; }
@media (max-width: 991px) { .ul-grid { grid-template-columns: 1fr; } .ul-list { position: static; } .ul-list__body { max-height: 260px; } }
</style>

<section class="content"><div class="container-fluid">
<div class="ul-grid">
    <div class="ul-list">
        <div class="ul-list__head">
            <input type="search" class="form-control form-control-sm" id="ul-cari-level" placeholder="Cari level...">
            <?php if ($bolehTambah) { ?><button class="btn btn-sm btn-primary text-nowrap" id="ul-baru" title="Level baru"><i class="fas fa-plus"></i> Level</button><?php } ?>
        </div>
        <div class="ul-list__body" id="ul-daftar"><div class="ul-kosong"><i class="fas fa-spinner fa-spin"></i></div></div>
    </div>

    <div class="ul-panel" id="ul-panel">
        <div class="ul-kosong"><i class="fas fa-user-shield fa-2x mb-2 d-block"></i>Pilih level di sebelah kiri untuk mengatur hak aksesnya.</div>
    </div>
</div>
</div></section>

<!-- form level -->
<div class="modal fade" id="ul-modal" tabindex="-1">
    <div class="modal-dialog"><form class="modal-content" id="ul-form" autocomplete="off">
        <div class="modal-header"><h5 class="modal-title">Level</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
            <input type="hidden" name="id_level">
            <div class="form-group"><label>Nama level <span class="text-danger">*</span></label><input name="nama_level" class="form-control" maxlength="50" required></div>
            <div class="form-group"><label>Keterangan</label><input name="keterangan" class="form-control" maxlength="150" placeholder="mis. Admin gudang cabang"></div>
            <div class="form-group mb-2"><label class="d-block">Wilayah yang boleh dikelola</label>
                <div class="custom-control custom-switch mb-1"><input type="checkbox" class="custom-control-input" id="ul-w-semua" name="wilayah_semua" value="Y"><label class="custom-control-label" for="ul-w-semua"><b>Semua wilayah</b> (boleh memilih "Semua" saat tambah / ubah / hapus / impor data)</label></div>
                <div id="ul-w-list" class="pl-1">
                    <?php foreach ($wilayah as $w) { ?>
                    <div class="custom-control custom-checkbox custom-control-inline"><input type="checkbox" class="custom-control-input" id="ul-w-<?php echo md5($w); ?>" name="wilayah[]" value="<?php echo html_escape($w); ?>"><label class="custom-control-label" for="ul-w-<?php echo md5($w); ?>"><?php echo html_escape($w); ?></label></div>
                    <?php } ?>
                </div>
            </div>
            <div class="form-group mb-0 ul-salin"><label>Salin hak akses dari</label><select name="salin_dari" class="form-control"><option value="">— mulai kosong —</option></select></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan</button></div>
    </form></div>
</div>

<script src="<?php echo base_url('assets/js/top-akses.js'); ?>"></script>
<script>
$(function () {
    var URL = '<?php echo site_url('Userlevel'); ?>/', LEVEL = [], aktif = null, kotor = false;
    var BOLEH = { tambah: <?php echo $bolehTambah ? 'true' : 'false'; ?>, ubah: <?php echo $bolehUbah ? 'true' : 'false'; ?>, hapus: <?php echo $bolehHapus ? 'true' : 'false'; ?> };
    var WARNA = ['#2563eb', '#0891b2', '#7c3aed', '#db2777', '#ea580c', '#16a34a', '#475569', '#ca8a04'];
    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function pesan(ok, t) { if (window.Swal) Swal.fire({ icon: ok ? 'success' : 'error', title: t, showConfirmButton: !ok, timer: ok ? 1600 : undefined }); else alert(t); }
    function post(u, d) { return $.post(URL + u, d, null, 'json').fail(function (x) { pesan(false, (x.responseJSON && x.responseJSON.pesan) || 'Gagal memproses permintaan.'); }); }
    function wil(w) { return w ? w.split(',').map(function (x) { return '<span class="ul-chip w">' + esc(x) + '</span>'; }).join('') : '<span class="ul-chip w">Semua wilayah</span>'; }

    function muat(pilih) {
        $.getJSON(URL + 'daftar', function (r) {
            LEVEL = r.data;
            var h = LEVEL.map(function (l, i) {
                return '<div class="ul-item" data-id="' + l.id + '" data-cari="' + esc((l.nama + ' ' + l.ket).toLowerCase()) + '">' +
                    '<span class="ul-ava" style="background:' + WARNA[l.id % WARNA.length] + '">' + esc((l.nama || '?').substr(0, 2).toUpperCase()) + '</span>' +
                    '<div class="flex-fill" style="min-width:0"><b class="text-truncate">' + esc(l.nama) + '</b>' +
                    '<small>' + (l.id === 1 ? '<span class="ul-chip s">akses penuh</span>' : l.menu + '/' + r.total_submenu + ' submenu') + ' · ' + l.user + ' user</small>' +
                    '<div>' + wil(l.wilayah) + '</div></div></div>';
            }).join('');
            $('#ul-daftar').html(h || '<div class="ul-kosong">Belum ada level.</div>');
            $('#ul-cari-level').trigger('input');
            var id = pilih || aktif || (LEVEL[0] && LEVEL[0].id);
            if (id) buka(id);
        });
    }

    function buka(id) {
        if (kotor && aktif !== id && !confirm('Perubahan hak akses belum disimpan. Tinggalkan?')) return;
        aktif = id; kotor = false;
        $('.ul-item').removeClass('aktif').filter('[data-id="' + id + '"]').addClass('aktif');
        $('#ul-panel').html('<div class="ul-kosong"><i class="fas fa-spinner fa-spin"></i></div>');
        $.getJSON(URL + 'matriks/' + id, function (r) {
            var l = r.level, sa = +l.id_level === 1, kunci = sa || !BOLEH.ubah;
            var users = r.users.map(function (u) { return '<a href="<?php echo site_url('user'); ?>?cari=' + encodeURIComponent(u.username) + '"' + (u.is_active === 'N' ? ' class="text-muted"' : '') + '>' + esc(u.full_name || u.username) + '</a>'; });
            var salin = LEVEL.filter(function (x) { return x.id !== +l.id_level; }).map(function (x) { return '<a class="dropdown-item ul-salin-dari" href="#" data-id="' + x.id + '">' + esc(x.nama) + '</a>'; }).join('');
            $('#ul-panel').html(
                '<div class="ul-panel__head"><div class="flex-fill"><h4>' + esc(l.nama_level) + (sa ? ' <span class="ul-chip s">Super Admin · akses penuh</span>' : '') + '</h4>' +
                '<div class="text-muted small">' + esc(l.keterangan || '') + '</div><div class="mt-1">' + wil(l.wilayah) + '</div></div>' +
                '<div class="d-flex" style="gap:.35rem">' +
                (BOLEH.ubah ? '<button class="btn btn-sm btn-outline-primary ul-ubah"><i class="fas fa-pen mr-1"></i>Ubah level</button>' : '') +
                (BOLEH.ubah && !sa ? '<div class="dropdown"><button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-toggle="dropdown"><i class="fas fa-copy mr-1"></i>Salin dari</button><div class="dropdown-menu dropdown-menu-right">' + salin + '</div></div>' : '') +
                (BOLEH.hapus && !sa ? '<button class="btn btn-sm btn-outline-danger ul-hapus" title="Hapus level"><i class="fas fa-trash"></i></button>' : '') +
                '</div></div>' +
                '<div class="ul-tool"><input type="search" class="form-control form-control-sm" id="ul-cari" placeholder="Cari menu / submenu...">' +
                (kunci ? '' : '<div class="btn-group btn-group-sm ml-1"><button class="btn btn-light border ul-preset" data-p="penuh"><i class="fas fa-check-double mr-1 text-success"></i>Semua hak</button>' +
                '<button class="btn btn-light border ul-preset" data-p="lihat"><i class="fas fa-eye mr-1 text-primary"></i>Hanya lihat</button>' +
                '<button class="btn btn-light border ul-preset" data-p="kosong"><i class="fas fa-ban mr-1 text-danger"></i>Kosongkan</button></div>') +
                '<button class="btn btn-sm btn-light border ml-auto ul-lipat" title="Lipat / buka semua menu"><i class="fas fa-compress-alt"></i></button></div>' +
                '<div class="p-2"><div id="ul-matriks"></div></div>' +
                '<div class="ul-foot"><span class="ul-dirty"><i class="fas fa-circle mr-1" style="font-size:8px"></i>Ada perubahan yang belum disimpan</span>' +
                '<span class="ul-users mr-auto">' + (users.length ? '<i class="fas fa-users mr-1"></i>' + users.join(', ') : 'Belum ada user di level ini') + '</span>' +
                (kunci ? '' : '<button class="btn btn-light ul-batal">Batalkan</button><button class="btn btn-primary ul-simpan"><i class="fas fa-save mr-1"></i>Simpan hak akses</button>') + '</div>');
            if (sa) r.menu.forEach(function (m) { m.view = 'Y'; m.subs.forEach(function (s) { for (var k in s.level) s.level[k] = 'Y'; }); });
            TOPAkses.render('#ul-matriks', r.menu, { mode: 'level', kunci: kunci });
            $('#ul-matriks').on('ak:ubah', function () { kotor = true; $('.ul-dirty').show(); $('.ul-users').hide(); });
        });
    }

    $('#ul-daftar').on('click', '.ul-item', function () { buka(+$(this).data('id')); });
    $('#ul-cari-level').on('input', function () { var q = this.value.toLowerCase(); $('.ul-item').each(function () { $(this).toggle(String($(this).data('cari')).indexOf(q) >= 0); }); });
    $('#ul-panel')
        .on('input', '#ul-cari', function () { TOPAkses.cari('#ul-matriks', this.value); })
        .on('click', '.ul-preset', function () { TOPAkses.preset('#ul-matriks', $(this).data('p')); })
        .on('click', '.ul-lipat', function () { var t = !$('#ul-matriks tr.ak-menu.tutup').length; $('#ul-matriks tr.ak-menu').toggleClass('tutup', t); $('#ul-matriks tr.ak-sub').toggle(!t); })
        .on('click', '.ul-batal', function () { kotor = false; buka(aktif); })
        .on('click', '.ul-simpan', function () {
            var d = TOPAkses.ambil('#ul-matriks'), $b = $(this).prop('disabled', true);
            post('simpan_hak', { id_level: aktif, hak: JSON.stringify(d.hak), menu: JSON.stringify(d.menu) }).done(function (r) {
                pesan(r.status, r.pesan); if (r.status) { kotor = false; muat(aktif); }
            }).always(function () { $b.prop('disabled', false); });
        })
        .on('click', '.ul-salin-dari', function (e) {
            e.preventDefault(); var id = $(this).data('id'), n = $(this).text();
            if (!confirm('Timpa seluruh hak akses level ini dengan hak akses level "' + n + '"?')) return;
            post('salin', { id_level: aktif, dari: id }).done(function (r) { pesan(r.status, r.pesan); kotor = false; muat(aktif); });
        })
        .on('click', '.ul-ubah', function () { form(LEVEL.filter(function (x) { return x.id === aktif; })[0]); })
        .on('click', '.ul-hapus', function () {
            var l = LEVEL.filter(function (x) { return x.id === aktif; })[0];
            if (!confirm('Hapus level "' + l.nama + '"?')) return;
            post('hapus', { id_level: aktif }).done(function (r) { pesan(r.status, r.pesan); if (r.status) { aktif = null; muat(); } });
        });

    function form(l) {
        var f = $('#ul-form')[0]; f.reset();
        f.id_level.value = l ? l.id : ''; f.nama_level.value = l ? l.nama : ''; f.keterangan.value = l ? l.ket : '';
        var w = l && l.wilayah ? l.wilayah.split(',') : [];
        $('#ul-w-semua').prop('checked', !w.length);
        $('#ul-w-list input').each(function () { this.checked = w.indexOf(this.value) >= 0; });
        $('#ul-w-list').toggle(!!w.length);
        $('.ul-salin').toggle(!l);
        $(f.salin_dari).html('<option value="">— mulai kosong —</option>' + LEVEL.map(function (x) { return '<option value="' + x.id + '">' + esc(x.nama) + '</option>'; }).join(''));
        $('#ul-modal .modal-title').text(l ? 'Ubah level' : 'Level baru');
        $('#ul-modal').modal('show');
    }
    $('#ul-baru').on('click', function () { form(null); });
    $('#ul-w-semua').on('change', function () { $('#ul-w-list').toggle(!this.checked); });
    $('#ul-form').on('submit', function (e) {
        e.preventDefault();
        post('simpan', $(this).serialize()).done(function (r) { pesan(r.status, r.pesan); if (r.status) { $('#ul-modal').modal('hide'); kotor = false; muat(r.id); } });
    });
    $(window).on('beforeunload', function () { if (kotor) return 'Perubahan belum disimpan'; });
    muat();
});
</script>
