<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Paket Service / Free Service Program: jasa + part tetap per paket, dipakai sebagai shortcut di Estimasi Penawaran Service */
$e = function ($s) { return html_escape((string) $s); };
?>
<section class="content"><div class="container-fluid">
    <div class="card">
        <div class="card-header bg-light d-flex align-items-center flex-wrap" style="gap:.5rem">
            <h3 class="card-title mb-0 mr-auto"><i class="fas fa-box-open text-primary mr-1"></i> Paket Service / Free Service Program
                <small class="d-block text-muted mt-1">Contoh: FSP Axor ke-1/2/3, FSP Bus 1626, FSP OF 917. Pakai lewat tombol <b>Paket FSP</b> di Estimasi Penawaran Service — harga ikut tarif XENTRY &amp; price list terbaru.</small></h3>
            <?php if ($akses->add_level === 'Y') { ?><button class="btn btn-sm btn-primary pk-baru"><i class="fas fa-plus mr-1"></i> Paket baru</button><?php } ?>
        </div>
        <div class="card-body">
            <table class="table table-sm table-hover table-bordered w-100" id="pk-tabel">
                <thead><tr><th>Kode</th><th>Nama paket</th><th class="text-right">Jasa</th><th class="text-right">Part</th><th>Status</th><th>Keterangan</th><th style="width:90px">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r) { ?><tr>
                    <td><b><?php echo $e($r->kode); ?></b></td><td><?php echo $e($r->nama); ?></td>
                    <td class="text-right"><?php echo (int) $r->n_jasa; ?></td><td class="text-right"><?php echo (int) $r->n_part; ?></td>
                    <td><span class="badge badge-<?php echo $r->aktif === 'Y' ? 'success' : 'secondary'; ?>"><?php echo $r->aktif === 'Y' ? 'Aktif' : 'Nonaktif'; ?></span></td>
                    <td class="small"><?php echo $e($r->keterangan); ?></td>
                    <td class="text-nowrap">
                        <button class="btn btn-xs btn-outline-success pk-ubah" data-id="<?php echo $r->id; ?>" title="<?php echo $akses->edit_level === 'Y' ? 'Ubah' : 'Lihat'; ?>"><i class="fas fa-<?php echo $akses->edit_level === 'Y' ? 'edit' : 'eye'; ?>"></i></button>
                        <?php if ($akses->delete_level === 'Y') { ?><button class="btn btn-xs btn-outline-danger pk-hapus" data-id="<?php echo $r->id; ?>" title="Hapus"><i class="fas fa-trash"></i></button><?php } ?>
                    </td>
                </tr><?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div></section>

<div class="modal fade" id="pk-modal" tabindex="-1"><div class="modal-dialog modal-xl"><form class="modal-content" id="pk-form" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-box-open text-primary mr-1"></i> Paket service</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <input type="hidden" name="id">
        <div class="form-row">
            <div class="form-group col-md-2"><label>Kode <span class="text-danger">*</span></label><input name="kode" class="form-control text-uppercase" maxlength="20" required placeholder="FSP-AXOR-1"></div>
            <div class="form-group col-md-4"><label>Nama paket <span class="text-danger">*</span></label><input name="nama" class="form-control" maxlength="100" required placeholder="FSP Axor ke-1"></div>
            <div class="form-group col-md-5"><label>Keterangan</label><input name="keterangan" class="form-control" maxlength="250"></div>
            <div class="form-group col-md-1"><label class="d-block">Aktif</label><div class="custom-control custom-switch mt-1"><input type="checkbox" class="custom-control-input" id="pk-aktif" checked><label class="custom-control-label" for="pk-aktif"></label></div></div>
        </div>
        <div class="form-row align-items-end">
            <div class="form-group col-md-2"><label>Jenis</label><select class="form-control pk-jenis"><option value="S">Jasa (XENTRY)</option><option value="P">Part</option></select></div>
            <div class="form-group col-md-6 position-relative"><label>Cari kode / nama</label><input class="form-control pk-q" placeholder="ketik min. 2 huruf…">
                <div class="list-group position-absolute w-100 shadow pk-saran" style="z-index:5;max-height:240px;overflow:auto"></div></div>
            <div class="form-group col-md-4 small text-muted">Klik hasil pencarian untuk menambah. Qty jasa = jam (default durasi XENTRY).</div>
        </div>
        <table class="table table-sm table-bordered mb-0"><thead class="thead-light"><tr><th style="width:80px">Jenis</th><th style="width:180px">Kode</th><th>Nama</th><th style="width:100px">Qty / jam</th><th style="width:40px"></th></tr></thead><tbody class="pk-items"></tbody></table>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button><?php if ($akses->edit_level === 'Y' || $akses->add_level === 'Y') { ?><button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan</button><?php } ?></div>
</form></div></div>

<script>
(function () {
    var SITE = '<?php echo rtrim(site_url(), '/'); ?>/', $f = $('#pk-form'), tm;
    function pesan(ok, t) { if (window.Swal) Swal.fire({ position: 'center', icon: ok ? 'success' : 'error', title: t, showConfirmButton: !ok, timer: ok ? 1500 : undefined }); else alert(t); }
    $(function () { $('#pk-tabel').DataTable({ pageLength: 25, autoWidth: false, language: { sEmptyTable: 'Belum ada paket' } }); });
    function baris(it) {
        var $t = $('<tr><td class="j"></td><td><input class="form-control form-control-sm k" readonly></td><td><input class="form-control form-control-sm n"></td><td><input type="number" step="0.01" min="0" class="form-control form-control-sm q"></td><td><button type="button" class="btn btn-xs btn-outline-danger pk-del"><i class="fas fa-times"></i></button></td></tr>');
        $t.data('jenis', it.jenis).find('.j').html(it.jenis === 'P' ? '<span class="badge badge-info">Part</span>' : '<span class="badge badge-primary">Jasa</span>');
        $t.find('.k').val(it.kode); $t.find('.n').val(it.nama); $t.find('.q').val(it.qty);
        $('.pk-items').append($t);
    }
    $('.pk-baru').on('click', function () { $f[0].reset(); $f.find('[name=id]').val(''); $('.pk-items').html(''); $('#pk-aktif').prop('checked', true); $('#pk-modal').modal('show'); });
    $(document).on('click', '.pk-ubah', function () {
        $.getJSON(SITE + 'PaketService/get/' + $(this).data('id'), function (o) {
            if (!o.status) return pesan(false, o.pesan);
            var d = o.data; $f[0].reset(); $('.pk-items').html('');
            ['id', 'kode', 'nama', 'keterangan'].forEach(function (k) { $f.find('[name=' + k + ']').val(d[k]); });
            $('#pk-aktif').prop('checked', d.aktif === 'Y'); d.items.forEach(function (i) { baris({ jenis: i.jenis, kode: i.kode, nama: i.nama, qty: parseFloat(i.qty) }); });
            $('#pk-modal').modal('show');
        });
    });
    $f.on('input', '.pk-q', function () {
        var q = this.value; clearTimeout(tm); if (q.length < 2) { $('.pk-saran').html(''); return; }
        tm = setTimeout(function () {
            $.getJSON(SITE + 'PaketService/cari', { q: q, jenis: $('.pk-jenis').val() }, function (o) {
                var $s = $('.pk-saran').html('');
                o.data.forEach(function (r) { $s.append($('<button type="button" class="list-group-item list-group-item-action py-1 small">').data('r', r).html('<b></b> — <span></span>').find('b').text(r.kode).end().find('span').text(r.nama).end()); });
                if (!o.data.length) $s.html('<div class="list-group-item small text-muted">tidak ditemukan</div>');
            });
        }, 250);
    });
    $f.on('click', '.pk-saran button', function () { var r = $(this).data('r'); baris({ jenis: $('.pk-jenis').val(), kode: r.kode, nama: r.nama, qty: r.qty }); $('.pk-saran').html(''); $('.pk-q').val('').focus(); });
    $f.on('click', '.pk-del', function () { $(this).closest('tr').remove(); });
    $f.on('submit', function (e) {
        e.preventDefault();
        var items = $('.pk-items tr').map(function () { var $t = $(this); return { jenis: $t.data('jenis'), kode: $t.find('.k').val(), nama: $t.find('.n').val(), qty: $t.find('.q').val() }; }).get();
        $.post(SITE + 'PaketService/simpan', $f.serialize() + '&aktif=' + ($('#pk-aktif').is(':checked') ? 'Y' : 'N') + '&items=' + encodeURIComponent(JSON.stringify(items)), function (o) {
            if (!o.status) return pesan(false, o.pesan); $('#pk-modal').modal('hide'); pesan(true, o.pesan); setTimeout(function () { location.reload(); }, 800);
        }, 'json').fail(function (x) { pesan(false, (x.responseJSON && x.responseJSON.pesan) || 'Gagal menyimpan'); });
    });
    $(document).on('click', '.pk-hapus', function () {
        if (!confirm('Hapus paket ini?')) return;
        $.post(SITE + 'PaketService/hapus', { id: $(this).data('id') }, function (o) { pesan(o.status, o.pesan); if (o.status) setTimeout(function () { location.reload(); }, 700); }, 'json');
    });
})();
</script>
