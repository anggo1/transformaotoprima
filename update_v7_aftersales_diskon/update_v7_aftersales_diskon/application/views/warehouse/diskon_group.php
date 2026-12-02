<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Panel Group Diskon Part (dimuat ke tab Pengaturan Gudang lewat DiskonGroup/panel) */
$e = function ($s) { return html_escape((string) $s); };
$tg = function ($t) { return $t ? date('d/m/Y', strtotime($t)) : '-'; };
?>
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem">
        <div>
            <h3 class="card-title mb-0"><i class="fas fa-percent mr-2 text-success"></i>Group Diskon Part</h3>
            <div class="small text-muted mt-1">Diskon harga part per group dengan masa aktif. Dipakai di estimasi service &amp; penjualan part bila opsi <b>Diskon group part</b> dipilih.</div>
        </div>
        <?php if ($akses->add_level === 'Y') { ?><button type="button" class="btn btn-sm btn-primary dg-baru"><i class="fas fa-plus mr-1"></i> Tambah group</button><?php } ?>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-sm w-100" id="dg-tabel">
                <thead><tr><th>Kode</th><th>Nama group</th><th class="text-right">Diskon</th><th>Periode aktif</th><th>Status</th><th class="text-right">Part</th><th style="width:120px">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r) { ?><tr>
                    <td><b><?php echo $e($r->kode); ?></b></td>
                    <td><?php echo $e($r->nama); ?><div class="small text-muted"><?php echo $e($r->keterangan); ?></div></td>
                    <td class="text-right"><?php echo Diskon::pct($r->diskon); ?>%</td>
                    <td class="text-nowrap"><?php echo $tg($r->tgl_mulai) . ' – ' . $tg($r->tgl_selesai); ?></td>
                    <td><span class="badge badge-<?php echo $r->st[1]; ?>"><?php echo $r->st[0]; ?></span></td>
                    <td class="text-right"><?php echo nf($r->n); ?></td>
                    <td class="text-nowrap">
                        <button class="btn btn-xs btn-outline-primary dg-anggota" data-id="<?php echo $r->id; ?>" data-nama="<?php echo $e($r->kode . ' · ' . $r->nama); ?>" title="Daftar part"><i class="fas fa-list"></i></button>
                        <?php if ($akses->edit_level === 'Y') { ?><button class="btn btn-xs btn-outline-success dg-ubah" data-id="<?php echo $r->id; ?>" title="Ubah"><i class="fas fa-edit"></i></button><?php } ?>
                        <?php if ($akses->delete_level === 'Y') { ?><button class="btn btn-xs btn-outline-danger dg-hapus" data-id="<?php echo $r->id; ?>" title="Hapus"><i class="fas fa-trash"></i></button><?php } ?>
                    </td>
                </tr><?php } if ( ! $rows) { ?><tr><td colspan="7" class="text-center text-muted">Belum ada group diskon.</td></tr><?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="dg-modal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" id="dg-form" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-percent text-success mr-1"></i> Group diskon part</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <input type="hidden" name="id">
        <div class="form-row">
            <div class="form-group col-4"><label>Kode <span class="text-danger">*</span></label><input name="kode" class="form-control text-uppercase" maxlength="20" required></div>
            <div class="form-group col-8"><label>Nama group <span class="text-danger">*</span></label><input name="nama" class="form-control" maxlength="100" required></div>
        </div>
        <div class="form-row">
            <div class="form-group col-4"><label>Diskon (%) <span class="text-danger">*</span></label><input type="number" name="diskon" class="form-control" min="0.01" max="100" step="0.01" required></div>
            <div class="form-group col-4"><label>Mulai <span class="text-danger">*</span></label><input type="date" name="tgl_mulai" class="form-control" required></div>
            <div class="form-group col-4"><label>Selesai <span class="text-danger">*</span></label><input type="date" name="tgl_selesai" class="form-control" required></div>
        </div>
        <div class="form-group"><label>Keterangan</label><input name="keterangan" class="form-control" maxlength="250"></div>
        <div class="custom-control custom-switch"><input type="checkbox" class="custom-control-input" id="dg-aktif" checked><label class="custom-control-label" for="dg-aktif">Aktif</label></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan</button></div>
</form></div></div>

<div class="modal fade" id="dg-m-anggota" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-list text-primary mr-1"></i> Part dalam group <small class="text-muted dg-nama"></small></h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <?php if ($akses->edit_level === 'Y') { ?>
        <form id="dg-f-anggota" class="border rounded p-2 mb-3" style="background:#f8fafc">
            <div class="form-row">
                <div class="form-group col-md-6 mb-2"><label class="small mb-1">No. part (satu per baris / pisahkan koma)</label><textarea name="parts" rows="3" class="form-control form-control-sm" placeholder="A0001802609&#10;A0004772302"></textarea></div>
                <div class="form-group col-md-6 mb-2"><label class="small mb-1">atau tambahkan semua part pada</label>
                    <select name="kategori" class="form-control form-control-sm mb-1"><option value="">— kategori —</option><?php foreach ($kategori as $k) { ?><option value="<?php echo $e($k->kategori); ?>"><?php echo $e($k->kategori); ?></option><?php } ?></select>
                    <select name="kelompok" class="form-control form-control-sm mb-1"><option value="">— kelompok —</option><?php foreach ($kelompok as $k) { ?><option value="<?php echo $e($k->kelompok); ?>"><?php echo $e($k->kelompok); ?></option><?php } ?></select>
                    <?php if ($type) { $f = array_keys(get_object_vars($type[0])); $kol = in_array('type', $f, true) ? 'type' : (in_array('type_mesin', $f, true) ? 'type_mesin' : $f[count($f) > 1 ? 1 : 0]); ?>
                    <select name="type" class="form-control form-control-sm"><option value="">— type mesin —</option><?php foreach ($type as $k) { ?><option value="<?php echo $e($k->$kol); ?>"><?php echo $e($k->$kol); ?></option><?php } ?></select><?php } ?>
                </div>
            </div>
            <button class="btn btn-sm btn-success"><i class="fas fa-plus mr-1"></i> Tambahkan ke group</button>
        </form>
        <?php } ?>
        <div class="d-flex mb-1 align-items-center"><input class="form-control form-control-sm dg-cari" placeholder="Cari part…" style="max-width:240px">
            <?php if ($akses->edit_level === 'Y') { ?><button class="btn btn-sm btn-outline-danger ml-auto dg-keluar"><i class="fas fa-minus-circle mr-1"></i> Keluarkan yang dicentang</button><?php } ?></div>
        <div style="max-height:45vh;overflow:auto"><table class="table table-sm table-hover mb-0"><thead><tr><th style="width:30px"><input type="checkbox" class="dg-semua"></th><th>No. part</th><th>Nama part</th><th>Kategori</th><th>Kelompok</th></tr></thead><tbody class="dg-list"></tbody></table></div>
    </div>
</div></div></div>

<script>
(function () {
    var SITE = '<?php echo rtrim(site_url(), '/'); ?>/', idAktif = 0;
    function pesan(ok, t) { if (window.Swal) Swal.fire({ position: 'center', icon: ok ? 'success' : 'error', title: t, showConfirmButton: !ok, timer: ok ? 1500 : undefined }); else alert(t); }
    function muatPanel() { $('#wh-tab-diskon-group .dg-isi').load(SITE + 'DiskonGroup/panel'); }
    function ymd(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
    var $f = $('#dg-form');
    $('.dg-baru').on('click', function () { $f[0].reset(); $f.find('[name=id]').val(''); $f.find('[name=tgl_mulai]').val(ymd(new Date())); $('#dg-aktif').prop('checked', true); $('#dg-modal').modal('show'); });
    $('.dg-ubah').on('click', function () {
        $.getJSON(SITE + 'DiskonGroup/get/' + $(this).data('id'), function (o) {
            if (!o.status) return pesan(false, o.pesan);
            var d = o.data; ['id', 'kode', 'nama', 'tgl_mulai', 'tgl_selesai', 'keterangan'].forEach(function (k) { $f.find('[name=' + k + ']').val(d[k]); });
            $f.find('[name=diskon]').val(parseFloat(d.diskon)); $('#dg-aktif').prop('checked', d.aktif === 'Y'); $('#dg-modal').modal('show');
        });
    });
    $f.on('submit', function (e) {
        e.preventDefault();
        $.post(SITE + 'DiskonGroup/simpan', $f.serialize() + '&aktif=' + ($('#dg-aktif').is(':checked') ? 'Y' : 'N'), function (o) {
            if (!o.status) return pesan(false, o.pesan);
            $('#dg-modal').modal('hide'); pesan(true, o.pesan); setTimeout(muatPanel, 400);
        }, 'json').fail(function (x) { pesan(false, (x.responseJSON && x.responseJSON.pesan) || 'Gagal menyimpan'); });
    });
    $('.dg-hapus').on('click', function () {
        if (!confirm('Hapus group diskon ini beserta daftar partnya?')) return;
        $.post(SITE + 'DiskonGroup/hapus', { id: $(this).data('id') }, function (o) { pesan(o.status, o.pesan); muatPanel(); }, 'json');
    });
    function muatAnggota() {
        var $l = $('.dg-list').html('<tr><td colspan="5" class="text-muted">memuat…</td></tr>');
        $.getJSON(SITE + 'DiskonGroup/anggota/' + idAktif, function (o) {
            $l.html(''); if (!o.data.length) { $l.html('<tr><td colspan="5" class="text-muted">Belum ada part.</td></tr>'); return; }
            o.data.forEach(function (r) { var $t = $('<tr><td><input type="checkbox" class="dg-cb"></td><td class="a"></td><td class="b"></td><td class="c"></td><td class="d"></td></tr>'); $t.find('.dg-cb').val(r.id); $t.find('.a').text(r.no_part); $t.find('.b').text(r.nama_part || '(tidak ada di master)'); $t.find('.c').text(r.kategori || ''); $t.find('.d').text(r.kelompok || ''); $l.append($t); });
        });
    }
    $('.dg-anggota').on('click', function () { idAktif = $(this).data('id'); $('.dg-nama').text($(this).data('nama')); $('#dg-m-anggota').modal('show'); muatAnggota(); });
    $('#dg-m-anggota').on('hidden.bs.modal', muatPanel);
    $('#dg-f-anggota').on('submit', function (e) {
        e.preventDefault(); var $x = $(this);
        $.post(SITE + 'DiskonGroup/tambah_anggota', $x.serialize() + '&id=' + idAktif, function (o) { pesan(o.status, o.pesan); if (o.status) { $x[0].reset(); muatAnggota(); } }, 'json');
    });
    $('.dg-semua').on('change', function () { $('.dg-list .dg-cb:visible').prop('checked', this.checked); });
    $('.dg-cari').on('input', function () { var q = this.value.toLowerCase(); $('.dg-list tr').each(function () { $(this).toggle($(this).text().toLowerCase().indexOf(q) >= 0); }); });
    $('.dg-keluar').on('click', function () {
        var ids = $('.dg-list .dg-cb:checked').map(function () { return this.value; }).get();
        if (!ids.length) return pesan(false, 'Centang part yang akan dikeluarkan.');
        $.post(SITE + 'DiskonGroup/hapus_anggota', { ids: ids }, function (o) { pesan(o.status, o.pesan); muatAnggota(); }, 'json');
    });
})();
</script>
