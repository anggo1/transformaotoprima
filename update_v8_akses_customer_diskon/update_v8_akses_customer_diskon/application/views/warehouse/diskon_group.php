<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Panel Group Diskon Part (dimuat ke tab Pengaturan Gudang lewat DiskonGroup/panel) */
$e = function ($s) { return html_escape((string) $s); };
$tg = function ($t) { return $t ? date('d/m/Y', strtotime($t)) : '-'; };
$bolehImpor = $akses->add_level === 'Y' || $akses->upload_level === 'Y';
$selWil = function ($nama) use ($wilayah, $wil_semua, $e) {
    $h = '<select name="' . $nama . '" class="form-control">' . ($wil_semua ? '<option value="">Semua wilayah</option>' : '');
    foreach ($wilayah as $w) $h .= '<option value="' . $e($w) . '">' . $e($w) . '</option>';
    return $h . '</select>';
};
$wil0 = $wil_semua ? '' : (string) ($wilayah[0] ?? '');
?>
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap:.5rem">
        <div>
            <h3 class="card-title mb-0"><i class="fas fa-percent mr-2 text-success"></i>Group Diskon Part</h3>
            <div class="small text-muted mt-1">Diskon harga part per group (persen atau nominal Rp) dengan masa aktif &amp; wilayah. Tiap part dapat diberi diskon berbeda — tempel langsung dari Excel. Dipakai di estimasi service &amp; penjualan part bila opsi <b>Diskon group part</b> dipilih.</div>
        </div>
        <div class="d-flex" style="gap:.35rem">
        <?php if ($bolehImpor) { ?><button type="button" class="btn btn-sm btn-outline-success dg-impor-btn"><i class="fas fa-paste mr-1"></i> Tempel dari Excel</button><?php } ?>
        <?php if ($akses->add_level === 'Y') { ?><button type="button" class="btn btn-sm btn-primary dg-baru"><i class="fas fa-plus mr-1"></i> Tambah group</button><?php } ?>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover table-sm w-100" id="dg-tabel">
                <thead><tr><th>Kode</th><th>Nama group</th><th class="text-right">Diskon</th><th>Wilayah</th><th>Periode aktif</th><th>Status</th><th class="text-right">Part</th><th style="width:120px">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r) { ?><tr>
                    <td><b><?php echo $e($r->kode); ?></b></td>
                    <td><?php echo $e($r->nama); ?><div class="small text-muted"><?php echo $e($r->keterangan); ?></div></td>
                    <td class="text-right text-nowrap"><?php echo (float) $r->diskon > 0 ? Diskon::label($r->tipe ?? 'P', $r->diskon) : '<span class="text-muted">per part</span>'; ?>
                        <?php if ((int) $r->n_khusus) { ?><div class="small text-info" title="Part dengan diskon sendiri"><?php echo nf($r->n_khusus); ?> part beragam</div><?php } ?></td>
                    <td><span class="badge badge-light border"><?php echo $e(($r->wilayah ?? '') === '' ? 'Semua' : $r->wilayah); ?></span></td>
                    <td class="text-nowrap"><?php echo $tg($r->tgl_mulai) . ' – ' . $tg($r->tgl_selesai); ?></td>
                    <td><span class="badge badge-<?php echo $r->st[1]; ?>"><?php echo $r->st[0]; ?></span></td>
                    <td class="text-right"><?php echo nf($r->n); ?></td>
                    <td class="text-nowrap">
                        <button class="btn btn-xs btn-outline-primary dg-anggota" data-id="<?php echo $r->id; ?>" data-nama="<?php echo $e($r->kode . ' · ' . $r->nama); ?>" title="Daftar part"><i class="fas fa-list"></i></button>
                        <?php if ($akses->edit_level === 'Y') { ?><button class="btn btn-xs btn-outline-success dg-ubah" data-id="<?php echo $r->id; ?>" title="Ubah"><i class="fas fa-edit"></i></button><?php } ?>
                        <?php if ($akses->delete_level === 'Y') { ?><button class="btn btn-xs btn-outline-danger dg-hapus" data-id="<?php echo $r->id; ?>" title="Hapus"><i class="fas fa-trash"></i></button><?php } ?>
                    </td>
                </tr><?php } if ( ! $rows) { ?><tr><td colspan="8" class="text-center text-muted">Belum ada group diskon.</td></tr><?php } ?>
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
            <div class="form-group col-6"><label>Diskon group</label><div class="input-group"><input type="number" name="diskon" class="form-control" min="0" step="0.01" value="0">
                <div class="input-group-append"><select name="tipe" class="custom-select" style="max-width:72px"><option value="P">%</option><option value="N">Rp</option></select></div></div>
                <small class="text-muted">0 = diskon diatur per part</small></div>
            <div class="form-group col-6"><label>Wilayah</label><?php echo $selWil('wilayah'); ?></div>
        </div>
        <div class="form-row">
            <div class="form-group col-6"><label>Mulai <span class="text-danger">*</span></label><input type="date" name="tgl_mulai" class="form-control" required></div>
            <div class="form-group col-6"><label>Selesai <span class="text-danger">*</span></label><input type="date" name="tgl_selesai" class="form-control" required></div>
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
                <div class="form-group col-md-6 mb-2"><label class="small mb-1">Tempel dari Excel: <b>No. part</b> [Tab] <b>Diskon</b> <span class="text-muted">(diskon opsional: 10 · 7,5% · Rp 25.000)</span></label>
                    <textarea name="parts" rows="5" class="form-control form-control-sm" style="font-family:monospace" placeholder="A0001802609&#9;10&#10;A0004772302&#9;Rp 25.000&#10;A0009889102"></textarea>
                    <div class="custom-control custom-checkbox mt-1"><input type="checkbox" class="custom-control-input" id="dg-ganti" name="mode" value="ganti"><label class="custom-control-label small" for="dg-ganti">Ganti seluruh isi group dengan daftar ini</label></div></div>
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
        <div class="d-flex mb-1 align-items-center flex-wrap" style="gap:.35rem"><input class="form-control form-control-sm dg-cari" placeholder="Cari part…" style="max-width:220px">
            <?php if ($akses->edit_level === 'Y') { ?>
            <div class="input-group input-group-sm ml-auto" style="width:auto"><input class="form-control dg-set-nilai" placeholder="Diskon terpilih" style="max-width:120px">
                <div class="input-group-append"><button class="btn btn-outline-primary dg-set" title="Kosongkan = ikut diskon group">Terapkan</button></div></div>
            <button class="btn btn-sm btn-outline-danger dg-keluar"><i class="fas fa-minus-circle mr-1"></i> Keluarkan</button><?php } ?></div>
        <div style="max-height:45vh;overflow:auto"><table class="table table-sm table-hover mb-0"><thead><tr><th style="width:30px"><input type="checkbox" class="dg-semua"></th><th>No. part</th><th>Nama part</th><th class="text-right">Diskon</th><th>Kategori</th><th>Kelompok</th></tr></thead><tbody class="dg-list"></tbody></table></div>
    </div>
</div></div></div>

<div class="modal fade" id="dg-m-impor" tabindex="-1"><div class="modal-dialog modal-lg"><form class="modal-content" id="dg-f-impor" onsubmit="return false">
    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-paste text-success mr-1"></i> Tempel diskon group dari Excel</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <div class="form-row">
            <div class="form-group col-md-4"><label>Wilayah (group baru)</label><?php echo $selWil('wilayah'); ?></div>
            <div class="form-group col-md-4"><label>Mulai (group baru)</label><input type="date" name="tgl_mulai" class="form-control"></div>
            <div class="form-group col-md-4"><label>Selesai (group baru)</label><input type="date" name="tgl_selesai" class="form-control"></div>
        </div>
        <label class="mb-1">Kolom: <b>Kode group</b> · <b>No. part</b> · <b>Diskon</b> <small class="text-muted">(10 / 7,5% = persen, Rp 25.000 = nominal per unit)</small></label>
        <textarea name="data" rows="9" class="form-control" style="font-family:monospace;font-size:12px" placeholder="FILTER&#9;A0001802609&#9;10&#10;FILTER&#9;A0004772302&#9;12,5&#10;OLI&#9;A0009892201&#9;Rp 15.000"></textarea>
        <small class="text-muted">Group yang belum ada dibuat otomatis memakai wilayah &amp; periode di atas. Part yang sudah ada di group diperbarui diskonnya.</small>
        <div class="dg-i-hasil mt-2"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-primary dg-i-cek"><i class="fas fa-search mr-1"></i>Periksa</button><button type="button" class="btn btn-success dg-i-simpan" disabled><i class="fas fa-save mr-1"></i>Impor</button></div>
</form></div></div>

<script>
(function () {
    var SITE = '<?php echo rtrim(site_url(), '/'); ?>/', idAktif = 0, WIL0 = <?php echo json_encode($wil0); ?>;
    function pesan(ok, t) { if (window.Swal) Swal.fire({ position: 'center', icon: ok ? 'success' : 'error', title: t, showConfirmButton: !ok, timer: ok ? 1500 : undefined }); else alert(t); }
    function muatPanel() { $('#wh-tab-diskon-group .dg-isi').load(SITE + 'DiskonGroup/panel'); }
    function ymd(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
    var $f = $('#dg-form');
    $('.dg-baru').on('click', function () { $f[0].reset(); $f.find('[name=id]').val(''); $f.find('[name=wilayah]').val(WIL0); $f.find('[name=tgl_mulai]').val(ymd(new Date())); $('#dg-aktif').prop('checked', true); $('#dg-modal').modal('show'); });
    $('.dg-ubah').on('click', function () {
        $.getJSON(SITE + 'DiskonGroup/get/' + $(this).data('id'), function (o) {
            if (!o.status) return pesan(false, o.pesan);
            var d = o.data; ['id', 'kode', 'nama', 'tgl_mulai', 'tgl_selesai', 'keterangan', 'tipe', 'wilayah'].forEach(function (k) { $f.find('[name=' + k + ']').val(d[k]); });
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
            $l.html(''); if (!o.data.length) { $l.html('<tr><td colspan="6" class="text-muted">Belum ada part.</td></tr>'); return; }
            o.data.forEach(function (r) { var $t = $('<tr><td><input type="checkbox" class="dg-cb"></td><td class="a"></td><td class="b"></td><td class="e text-right text-nowrap"></td><td class="c"></td><td class="d"></td></tr>'); $t.find('.dg-cb').val(r.id); $t.find('.a').text(r.no_part); $t.find('.b').text(r.nama_part || '(tidak ada di master)');
                if (r.diskon !== null && r.diskon !== '') $t.find('.e').html('<b class="text-success"></b>').find('b').text(r.tipe === 'N' ? 'Rp ' + Number(r.diskon).toLocaleString('id-ID') : String(parseFloat(r.diskon)).replace('.', ',') + '%'); else $t.find('.e').html('<span class="text-muted small">ikut group</span>');
                $t.find('.c').text(r.kategori || ''); $t.find('.d').text(r.kelompok || ''); $l.append($t); });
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
    $('.dg-set').on('click', function () {
        var ids = $('.dg-list .dg-cb:checked').map(function () { return this.value; }).get();
        if (!ids.length) return pesan(false, 'Centang part yang akan diubah diskonnya.');
        $.post(SITE + 'DiskonGroup/diskon_anggota', { ids: ids, diskon: $('.dg-set-nilai').val() }, function (o) { pesan(o.status, o.pesan); $('.dg-set-nilai').val(''); $('.dg-semua').prop('checked', false); muatAnggota(); }, 'json')
            .fail(function (x) { pesan(false, (x.responseJSON && x.responseJSON.pesan) || 'Gagal'); });
    });
    $('.dg-impor-btn').on('click', function () {
        var a = new Date(); $('#dg-m-impor [name=tgl_mulai]').val(ymd(a)); $('#dg-m-impor [name=tgl_selesai]').val(ymd(new Date(a.getFullYear(), 11, 31)));
        $('#dg-m-impor [name=wilayah]').val(WIL0); $('.dg-i-hasil').empty(); $('.dg-i-simpan').prop('disabled', true); $('#dg-m-impor').modal('show');
    });
    $('#dg-m-impor [name=data]').on('input', function () { $('.dg-i-simpan').prop('disabled', true); });
    function imporGrp(cek) {
        var d = $('#dg-f-impor').serialize() + '&cek=' + (cek ? 'Y' : 'N');
        $.post(SITE + 'DiskonGroup/impor', d, function (o) {
            if (!o.status) return pesan(false, o.pesan);
            var t = function (x) { return $('<div>').text(x).html(); };
            $('.dg-i-hasil').html('<div class="small mb-1"><b>' + t(o.pesan) + '</b>' + (o.jml_salah ? ' <span class="text-danger">' + o.jml_salah + ' baris dilewati</span>' : '') + '</div>' +
                '<table class="table table-sm mb-1"><thead><tr><th>Group</th><th class="text-right">Part</th><th>Keterangan</th></tr></thead><tbody>' +
                o.group.map(function (g) { return '<tr><td><b>' + t(g.kode) + '</b></td><td class="text-right">' + g.part + '</td><td class="small">' + (g.baru ? '<span class="badge badge-info">group baru</span> ' : '') + (g.beragam ? 'diskon bervariasi per part' : '') + '</td></tr>'; }).join('') + '</tbody></table>' +
                (o.salah.length ? '<div class="small text-danger" style="max-height:120px;overflow:auto">' + o.salah.map(t).join('<br>') + '</div>' : ''));
            if (cek) $('.dg-i-simpan').prop('disabled', !o.group.length);
            else { pesan(true, o.pesan); $('#dg-m-impor').modal('hide'); setTimeout(muatPanel, 400); }
        }, 'json').fail(function (x) { pesan(false, (x.responseJSON && x.responseJSON.pesan) || 'Gagal memproses'); });
    }
    $('.dg-i-cek').on('click', function () { imporGrp(true); });
    $('.dg-i-simpan').on('click', function () { imporGrp(false); });
    $('.dg-keluar').on('click', function () {
        var ids = $('.dg-list .dg-cb:checked').map(function () { return this.value; }).get();
        if (!ids.length) return pesan(false, 'Centang part yang akan dikeluarkan.');
        $.post(SITE + 'DiskonGroup/hapus_anggota', { ids: ids }, function (o) { pesan(o.status, o.pesan); muatAnggota(); }, 'json');
    });
})();
</script>
