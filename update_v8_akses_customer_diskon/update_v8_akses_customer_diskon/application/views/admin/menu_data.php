<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Struktur Menu: pohon menu induk + submenu, urutan, ikon, status, pemeriksaan data */
$bolehTambah = $akses->add_level === 'Y'; $bolehUbah = $akses->edit_level === 'Y'; $bolehHapus = $akses->delete_level === 'Y';
$IKON = array('fas fa-tachometer-alt','fas fa-chart-pie','fas fa-chart-bar','fas fa-chart-line','fas fa-users','fas fa-user','fas fa-user-shield','fas fa-cogs','fas fa-wrench','fas fa-warehouse',
    'fas fa-box','fas fa-boxes','fas fa-barcode','fas fa-qrcode','fas fa-truck','fas fa-truck-loading','fas fa-bus','fas fa-car','fas fa-shopping-cart','fas fa-file-invoice',
    'fas fa-file-invoice-dollar','fas fa-file-alt','fas fa-clipboard-list','fas fa-clipboard-check','fas fa-calendar-alt','fas fa-calendar-check','fas fa-clock','fas fa-percent','fas fa-tags','fas fa-tag',
    'fas fa-money-bill-wave','fas fa-wallet','fas fa-university','fas fa-calculator','fas fa-book','fas fa-book-open','fas fa-balance-scale','fas fa-hand-holding-usd','fas fa-coins','fas fa-receipt',
    'fas fa-print','fas fa-file-import','fas fa-file-export','fas fa-search','fas fa-sliders-h','fas fa-cog','fas fa-database','fas fa-sitemap','fas fa-project-diagram',
    'fas fa-comments-dollar','fas fa-handshake','fas fa-address-book','fas fa-id-card','fas fa-fingerprint','fas fa-plane-departure','fas fa-box-open','fas fa-layer-group','fas fa-th-large','fas fa-list');
?>
<style>
.mn-card { background: #fff; border-radius: .7rem; box-shadow: 0 1px 3px rgba(15,23,42,.08); }
.mn-head { padding: .75rem 1rem; display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; border-bottom: 1px solid #f1f5f9; }
.mn-head .form-control { max-width: 260px; }
.mn-cek { display: flex; gap: .5rem; flex-wrap: wrap; padding: .6rem 1rem; border-bottom: 1px solid #f1f5f9; font-size: 12.5px; }
.mn-cek span { padding: .2rem .6rem; border-radius: 99px; background: #f1f5f9; color: #475569; }
.mn-cek span.warn { background: #fef3c7; color: #92400e; }
.mn-cek span.err { background: #fee2e2; color: #b91c1c; }
.mn-cek span.ok { background: #dcfce7; color: #166534; }
.mn-tree { padding: .5rem 1rem 1rem; }
.mn-menu { border: 1px solid #e2e8f0; border-radius: .6rem; margin-top: .6rem; overflow: hidden; }
.mn-row { display: flex; align-items: center; gap: .6rem; padding: .5rem .7rem; }
.mn-menu > .mn-row { background: #f8fafc; }
.mn-sub .mn-row { border-top: 1px solid #f1f5f9; padding-left: 2.6rem; }
.mn-row:hover { background: #f1f5f9; }
.mn-ic { width: 32px; height: 32px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; background: #eff6ff; color: #2563eb; flex: none; }
.mn-sub .mn-ic { width: 26px; height: 26px; background: #f1f5f9; color: #475569; font-size: 12px; }
.mn-nm { flex: 1; min-width: 0; }
.mn-nm b { color: #0f172a; font-size: 13.5px; }
.mn-sub .mn-nm b { font-weight: 500; }
.mn-nm small { color: #64748b; font-family: SFMono-Regular, Consolas, monospace; font-size: 11.5px; }
.mn-row.off .mn-nm b, .mn-row.off .mn-ic { opacity: .45; }
.mn-b { font-size: 10.5px; padding: .05rem .4rem; border-radius: 4px; font-weight: 600; margin-left: .3rem; white-space: nowrap; }
.mn-b.err { background: #fee2e2; color: #b91c1c; } .mn-b.warn { background: #fef3c7; color: #92400e; } .mn-b.off { background: #e2e8f0; color: #475569; } .mn-b.lv { background: #eef2ff; color: #4338ca; font-weight: 500; }
.mn-akt { display: flex; gap: .2rem; flex: none; }
.mn-akt .btn { padding: .15rem .42rem; font-size: 12px; }
.mn-car { color: #94a3b8; cursor: pointer; width: 14px; transition: transform .15s; }
.mn-menu.tutup .mn-car { transform: rotate(-90deg); }
.mn-menu.tutup .mn-sub { display: none; }
.mn-yatim { border-color: #fecaca; }
.mn-yatim > .mn-row { background: #fef2f2; }
.mn-ikon-grid { display: grid; grid-template-columns: repeat(10, 1fr); gap: .3rem; max-height: 170px; overflow: auto; padding: .4rem; border: 1px solid #e2e8f0; border-radius: .4rem; }
.mn-ikon-grid button { border: 1px solid transparent; background: #f8fafc; border-radius: .35rem; height: 32px; color: #334155; }
.mn-ikon-grid button.on, .mn-ikon-grid button:hover { border-color: #2563eb; color: #2563eb; background: #eff6ff; }
.mn-hilang { display: none !important; }
</style>

<section class="content"><div class="container-fluid">
<div class="mn-card">
    <div class="mn-head">
        <input type="search" class="form-control form-control-sm" id="mn-cari" placeholder="Cari nama / link...">
        <div class="custom-control custom-switch ml-2"><input type="checkbox" class="custom-control-input" id="mn-masalah"><label class="custom-control-label small" for="mn-masalah">Hanya yang bermasalah</label></div>
        <div class="ml-auto d-flex" style="gap:.35rem">
            <button class="btn btn-sm btn-light border" id="mn-lipat"><i class="fas fa-compress-alt mr-1"></i>Lipat</button>
            <?php if ($bolehUbah) { ?><button class="btn btn-sm btn-outline-secondary" id="mn-rapikan" title="Hapus baris hak akses yang menunjuk menu / submenu yang sudah tidak ada"><i class="fas fa-broom mr-1"></i>Rapikan hak akses</button><?php } ?>
            <a href="<?php echo site_url('userlevel'); ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-user-shield mr-1"></i>Hak akses</a>
            <?php if ($bolehTambah) { ?><button class="btn btn-sm btn-outline-primary" id="mn-baru-menu"><i class="fas fa-folder-plus mr-1"></i>Menu induk</button>
            <button class="btn btn-sm btn-primary" id="mn-baru-sub"><i class="fas fa-plus mr-1"></i>Submenu</button><?php } ?>
        </div>
    </div>
    <div class="mn-cek" id="mn-cek"></div>
    <div class="mn-tree" id="mn-tree"><div class="text-center text-muted p-5"><i class="fas fa-spinner fa-spin"></i></div></div>
</div>
</div></section>

<div class="modal fade" id="mn-modal" tabindex="-1">
    <div class="modal-dialog modal-lg"><form class="modal-content" id="mn-form" autocomplete="off">
        <div class="modal-header"><h5 class="modal-title">Menu</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
            <input type="hidden" name="jenis"><input type="hidden" name="rid">
            <div class="form-row">
                <div class="form-group col-md-6"><label>Nama <span class="text-danger">*</span></label><input name="nama" class="form-control" maxlength="50" required></div>
                <div class="form-group col-md-6"><label>Link <span class="mn-link-wajib text-danger">*</span></label><input name="link" class="form-control" maxlength="100" placeholder="NamaController atau Controller/fungsi">
                    <small class="text-muted mn-link-info">Isi <code>#</code> untuk menu induk yang berisi submenu.</small></div>
                <div class="form-group col-md-6 mn-induk"><label>Menu induk <span class="text-danger">*</span></label><select name="id_menu" class="form-control"></select></div>
                <div class="form-group col-md-6"><label>Status</label><select name="is_active" class="form-control"><option value="Y">Aktif (tampil di sidebar)</option><option value="N">Nonaktif</option></select></div>
                <div class="form-group col-12"><label>Ikon</label>
                    <div class="input-group mb-2"><div class="input-group-prepend"><span class="input-group-text" style="width:42px;justify-content:center"><i id="mn-ikon-prev" class="far fa-circle"></i></span></div><input name="icon" class="form-control" placeholder="fas fa-..."></div>
                    <div class="mn-ikon-grid"><?php foreach ($IKON as $i) echo '<button type="button" data-i="' . $i . '" title="' . $i . '"><i class="' . $i . '"></i></button>'; ?></div></div>
                <div class="form-group col-12 mb-0 mn-lv"><label class="d-block">Beri hak ke level</label>
                    <?php foreach ($level as $l) if ((int) $l->id_level !== 1) { ?>
                    <div class="custom-control custom-checkbox custom-control-inline"><input type="checkbox" class="custom-control-input" id="mn-lv-<?php echo $l->id_level; ?>" name="level[]" value="<?php echo $l->id_level; ?>"><label class="custom-control-label" for="mn-lv-<?php echo $l->id_level; ?>"><?php echo html_escape($l->nama_level); ?></label></div>
                    <?php } ?>
                    <div class="mt-1"><select name="hak" class="form-control form-control-sm d-inline-block" style="width:auto"><option value="lihat">Hanya lihat</option><option value="penuh">Hak penuh (tambah, ubah, hapus, cetak, impor)</option></select>
                    <small class="text-muted ml-2">Super Admin selalu mendapat hak penuh. Hak detail diatur di Level &amp; Hak Akses.</small></div>
                </div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-dismiss="modal">Batal</button><button class="btn btn-primary"><i class="fas fa-save mr-1"></i>Simpan</button></div>
    </form></div>
</div>

<script>
$(function () {
    var URL = '<?php echo site_url('menu'); ?>/', D = { menu: [], yatim: [] };
    var BOLEH = { ubah: <?php echo $bolehUbah ? 'true' : 'false'; ?>, hapus: <?php echo $bolehHapus ? 'true' : 'false'; ?> };
    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function pesan(ok, t) { if (window.Swal) Swal.fire({ icon: ok ? 'success' : 'error', title: t, showConfirmButton: !ok, timer: ok ? 1500 : undefined }); else alert(t); }
    function post(u, d) { return $.post(URL + u, d, null, 'json').fail(function (x) { pesan(false, (x.responseJSON && x.responseJSON.pesan) || 'Gagal memproses permintaan.'); }); }

    function baris(x, jenis, i, n) {
        var id = jenis === 'menu' ? x.id_menu : x.id_submenu, nama = jenis === 'menu' ? x.nama_menu : x.nama_submenu, off = x.is_active === 'N';
        var tanda = (off ? '<span class="mn-b off">nonaktif</span>' : '') + (!x.ada ? '<span class="mn-b err" title="File controller untuk link ini tidak ditemukan">controller tidak ada</span>' : '') +
            (x.ganda ? '<span class="mn-b warn" title="Link yang sama dipakai di lebih dari satu menu">link ganda</span>' : '') +
            (jenis === 'menu' && x.link === '#' && !x.subs.length ? '<span class="mn-b warn">tanpa submenu</span>' : '') +
            (jenis === 'sub' && !x.level ? '<span class="mn-b warn">belum ada level</span>' : '');
        var masalah = off || !x.ada || x.ganda || (jenis === 'menu' && x.link === '#' && !x.subs.length) || (jenis === 'sub' && !x.level) || x.yatim;
        return '<div class="mn-row' + (off ? ' off' : '') + '" data-j="' + jenis + '" data-id="' + id + '" data-cari="' + esc((nama + ' ' + x.link).toLowerCase()) + '" data-masalah="' + (masalah ? 1 : 0) + '">' +
            (jenis === 'menu' ? '<i class="fas fa-chevron-down mn-car"></i>' : '') +
            '<span class="mn-ic"><i class="' + esc(x.icon || 'far fa-circle') + '"></i></span>' +
            '<div class="mn-nm"><b>' + esc(nama) + '</b>' + tanda + '<br><small>' + esc(x.link || '#') + '</small></div>' +
            '<span class="mn-b lv" title="Jumlah level yang boleh melihat">' + (x.level || 0) + ' level</span>' +
            '<div class="mn-akt">' + (BOLEH.ubah && !x.yatim ? '<button class="btn btn-light border mn-naik" title="Naik"' + (i === 0 ? ' disabled' : '') + '><i class="fas fa-arrow-up"></i></button><button class="btn btn-light border mn-turun" title="Turun"' + (i === n - 1 ? ' disabled' : '') + '><i class="fas fa-arrow-down"></i></button>' : '') +
            (BOLEH.ubah ? '<button class="btn btn-light border mn-status" title="' + (off ? 'Aktifkan' : 'Nonaktifkan') + '"><i class="fas ' + (off ? 'fa-eye-slash text-muted' : 'fa-eye text-success') + '"></i></button>' +
                '<button class="btn btn-light border mn-ubah" title="Ubah' + (x.yatim ? ' / pindahkan ke menu induk' : '') + '"><i class="fas fa-pen text-primary"></i></button>' : '') +
            (BOLEH.hapus ? '<button class="btn btn-light border mn-hapus" title="Hapus"><i class="fas fa-trash text-danger"></i></button>' : '') + '</div></div>';
    }

    function muat() {
        $.getJSON(URL + 'data', function (r) {
            D = r; var h = [], tot = 0, err = 0, gnd = 0, off = 0;
            r.menu.forEach(function (m, i) {
                h.push('<div class="mn-menu" data-menu="' + m.id_menu + '">' + baris(m, 'menu', i, r.menu.length) + '<div class="mn-sub">');
                m.subs.forEach(function (s, j) { h.push(baris(s, 'sub', j, m.subs.length)); tot++; if (!s.ada) err++; if (s.ganda) gnd++; if (s.is_active === 'N') off++; });
                h.push('</div></div>'); if (!m.ada) err++;
            });
            if (r.yatim.length) {
                h.push('<div class="mn-menu mn-yatim"><div class="mn-row"><i class="fas fa-chevron-down mn-car"></i><span class="mn-ic" style="background:#fee2e2;color:#b91c1c"><i class="fas fa-unlink"></i></span>' +
                    '<div class="mn-nm"><b>Submenu tanpa menu induk</b><br><small>Data lama yang menunjuk menu induk yang sudah dihapus — tidak tampil di sidebar. Pindahkan (ikon pensil) atau hapus.</small></div></div><div class="mn-sub">');
                r.yatim.forEach(function (s, j) { s.yatim = true; h.push(baris(s, 'sub', j, r.yatim.length)); });
                h.push('</div></div>');
            }
            $('#mn-tree').html(h.join(''));
            $('#mn-cek').html('<span><i class="fas fa-folder mr-1"></i>' + r.menu.length + ' menu induk</span><span><i class="fas fa-stream mr-1"></i>' + tot + ' submenu</span>' +
                (off ? '<span class="warn">' + off + ' nonaktif</span>' : '') + (r.yatim.length ? '<span class="err"><i class="fas fa-unlink mr-1"></i>' + r.yatim.length + ' tanpa menu induk</span>' : '') +
                (err ? '<span class="err"><i class="fas fa-exclamation-triangle mr-1"></i>' + err + ' controller tidak ditemukan</span>' : '') +
                (gnd ? '<span class="warn"><i class="fas fa-clone mr-1"></i>' + gnd + ' link ganda</span>' : '') +
                (!r.yatim.length && !err ? '<span class="ok"><i class="fas fa-check mr-1"></i>Struktur menu konsisten</span>' : ''));
            saring();
        });
    }

    function saring() {
        var q = $('#mn-cari').val().toLowerCase(), hanya = $('#mn-masalah').is(':checked');
        $('#mn-tree .mn-sub .mn-row').each(function () {
            $(this).toggleClass('mn-hilang', (q && String($(this).data('cari')).indexOf(q) < 0) || (hanya && !+$(this).data('masalah')));
        });
        $('#mn-tree .mn-menu').each(function () {
            var $h = $(this).children('.mn-row'), sub = $(this).find('.mn-sub .mn-row').not('.mn-hilang').length;
            var hq = !q || String($h.data('cari') || '').indexOf(q) >= 0, hm = !hanya || +$h.data('masalah') === 1;
            $(this).toggleClass('mn-hilang', !(sub || (hq && hm && (q || hanya)) || (!q && !hanya)));
        });
    }
    $('#mn-cari').on('input', saring); $('#mn-masalah').on('change', saring);
    $('#mn-lipat').on('click', function () { var t = !$('.mn-menu.tutup').length; $('.mn-menu').toggleClass('tutup', t); });

    function cariData(j, id) {
        if (j === 'menu') return D.menu.filter(function (m) { return +m.id_menu === +id; })[0];
        var all = D.yatim.slice(); D.menu.forEach(function (m) { all = all.concat(m.subs); });
        return all.filter(function (s) { return +s.id_submenu === +id; })[0];
    }
    function form(j, x, induk) {
        var f = $('#mn-form')[0]; f.reset();
        f.jenis.value = j; f.rid.value = x ? (j === 'menu' ? x.id_menu : x.id_submenu) : '';
        f.nama.value = x ? (j === 'menu' ? x.nama_menu : x.nama_submenu) : ''; f.link.value = x ? x.link : (j === 'menu' ? '#' : '');
        f.icon.value = x ? x.icon : ''; f.is_active.value = x && x.is_active === 'N' ? 'N' : 'Y';
        $(f.id_menu).html('<option value="">— pilih —</option>' + D.menu.map(function (m) { return '<option value="' + m.id_menu + '">' + esc(m.nama_menu) + '</option>'; }).join(''));
        f.id_menu.value = x && !x.yatim ? x.id_menu : (induk || '');
        $('.mn-induk, .mn-lv').toggle(j === 'sub'); $('.mn-link-info').toggle(j === 'menu'); $('.mn-link-wajib').toggle(j === 'sub');
        $(f.link).prop('required', j === 'sub'); $(f.id_menu).prop('required', j === 'sub');
        $('#mn-modal .modal-title').text((x ? 'Ubah ' : 'Tambah ') + (j === 'menu' ? 'menu induk' : 'submenu'));
        ikon(f.icon.value);
        $(f).find('[name="level[]"]').prop('checked', false);
        if (j === 'sub' && x) $.getJSON(URL + 'level_submenu/' + x.id_submenu, function (r) { $(f).find('[name="level[]"]').each(function () { this.checked = r.level.indexOf(this.value) >= 0; }); });
        $('#mn-modal').modal('show');
    }
    function ikon(i) { $('#mn-ikon-prev').attr('class', i || 'far fa-circle'); $('.mn-ikon-grid button').removeClass('on').filter('[data-i="' + i + '"]').addClass('on'); }
    $('#mn-form [name=icon]').on('input', function () { ikon(this.value); });
    $('.mn-ikon-grid').on('click', 'button', function () { $('#mn-form [name=icon]').val($(this).data('i')); ikon($(this).data('i')); });
    $('#mn-baru-menu').on('click', function () { form('menu', null); });
    $('#mn-baru-sub').on('click', function () { form('sub', null); });
    $('#mn-form').on('submit', function (e) {
        e.preventDefault(); var j = this.jenis.value, d = $(this).serializeArray();
        if (j === 'menu') d = d.filter(function (x) { return x.name !== 'id_menu'; });
        d.push({ name: j === 'menu' ? 'id_menu' : 'id_submenu', value: this.rid.value });
        post(j === 'menu' ? 'simpan_menu' : 'simpan_submenu', $.param(d)).done(function (r) { pesan(r.status, r.pesan); if (r.status) { $('#mn-modal').modal('hide'); muat(); } });
    });

    $('#mn-tree')
        .on('click', '.mn-car', function () { $(this).closest('.mn-menu').toggleClass('tutup'); })
        .on('click', '.mn-ubah', function () { var $r = $(this).closest('.mn-row'); form($r.data('j'), cariData($r.data('j'), $r.data('id'))); })
        .on('click', '.mn-status', function () { var $r = $(this).closest('.mn-row'); post('status', { jenis: $r.data('j') === 'menu' ? 'menu' : 'submenu', id: $r.data('id') }).done(muat); })
        .on('click', '.mn-hapus', function () {
            var $r = $(this).closest('.mn-row'), j = $r.data('j');
            if (!confirm('Hapus ' + (j === 'menu' ? 'menu induk' : 'submenu') + ' "' + $r.find('.mn-nm b').text() + '" beserta hak aksesnya?')) return;
            post('hapus', { jenis: j === 'menu' ? 'menu' : 'submenu', id: $r.data('id') }).done(function (r) { pesan(r.status, r.pesan); if (r.status) muat(); });
        })
        .on('click', '.mn-naik, .mn-turun', function () {
            var $r = $(this).closest('.mn-row'), j = $r.data('j'), naik = $(this).hasClass('mn-naik');
            var $sib = j === 'menu' ? $('#mn-tree > .mn-menu').not('.mn-yatim') : $r.closest('.mn-sub').children('.mn-row');
            var $el = j === 'menu' ? $r.closest('.mn-menu') : $r;
            if (naik) $el.prev().before($el); else $el.next().after($el);
            $sib = j === 'menu' ? $('#mn-tree > .mn-menu').not('.mn-yatim') : $r.closest('.mn-sub').children('.mn-row');
            var ids = $sib.map(function () { return j === 'menu' ? $(this).data('menu') : $(this).data('id'); }).get();
            post('urut', { jenis: j === 'menu' ? 'menu' : 'submenu', urut: ids }).done(muat);
        });
    $('#mn-rapikan').on('click', function () { post('rapikan', {}).done(function (r) { pesan(r.status, r.pesan); muat(); }); });
    muat();
});
</script>
