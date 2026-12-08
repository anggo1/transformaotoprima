<?php defined('BASEPATH') OR exit('No direct script access allowed');
$e = function ($v) { return html_escape((string) $v); };
$v = function ($k, $d = '') use ($b) { return $b && isset($b->$k) && $b->$k !== '' ? $b->$k : $d; };
$tgl = $b ? substr($b->tanggal, 0, 10) : date('Y-m-d'); $jam = $b ? substr($b->tanggal, 11, 5) : date('H:i');
?>
<div data-modal-size="lg">
<form id="bu-form" enctype="multipart/form-data" onsubmit="return false" autocomplete="off">
    <input type="hidden" name="id_penjualan" value="<?php echo (int) $p->id; ?>">
    <div class="modal-header">
        <h4 class="modal-title"><i class="fas fa-key mr-2 text-primary"></i>Serah terima kendaraan · SPK <?php echo $e($p->no_spk); ?></h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
    </div>
    <div class="modal-body">
        <div class="alert alert-light border py-2 small mb-3"><b><?php echo $e($p->nama_konsumen); ?></b> · <?php echo $e($p->tipe_kendaraan); ?> · rangka <?php echo $e($p->no_rangka ?: '-'); ?> · mesin <?php echo $e($p->no_mesin ?: '-'); ?><?php echo $b ? ' · <b>' . $e($b->no_bast) . '</b>' : ''; ?></div>
        <div class="form-row">
            <div class="form-group col-md-3"><label>Tanggal</label><input type="date" name="tanggal" class="form-control" value="<?php echo $e($tgl); ?>" required></div>
            <div class="form-group col-md-2"><label>Jam</label><input type="time" name="jam" class="form-control" value="<?php echo $e($jam); ?>"></div>
            <div class="form-group col-md-2"><label>KM</label><input name="km" class="form-control" inputmode="numeric" value="<?php echo $e($v('km')); ?>"></div>
            <div class="form-group col-md-2"><label>BBM</label><input name="bbm" class="form-control" placeholder="mis. 1/4" value="<?php echo $e($v('bbm')); ?>"></div>
            <div class="form-group col-md-3"><label>Diserahkan oleh</label><input name="diserahkan_oleh" class="form-control" value="<?php echo $e($v('diserahkan_oleh', $p->nama_sales)); ?>"></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-4"><label>Nama penerima <span class="text-danger">*</span></label><input name="penerima" class="form-control" required value="<?php echo $e($v('penerima')); ?>"></div>
            <div class="form-group col-md-3"><label>Sebagai</label><input name="hubungan" class="form-control" list="bu-hub" placeholder="pemilik / driver / kuasa" value="<?php echo $e($v('hubungan')); ?>">
                <datalist id="bu-hub"><option value="Pemilik"><option value="Driver"><option value="Kuasa pemilik"><option value="Leasing"></datalist></div>
            <div class="form-group col-md-3"><label>No. KTP / SIM</label><input name="no_identitas" class="form-control" value="<?php echo $e($v('no_identitas')); ?>"></div>
            <div class="form-group col-md-2"><label>Telp</label><input name="telp" class="form-control" value="<?php echo $e($v('telp')); ?>"></div>
        </div>
        <div class="form-group"><label>Lokasi serah terima</label><input name="lokasi_serah" class="form-control" placeholder="mis. Showroom Surabaya / dikirim ke pool customer" value="<?php echo $e($v('lokasi_serah')); ?>"></div>
        <label class="mb-1">Kelengkapan</label>
        <div class="table-responsive"><table class="table table-sm mb-2">
            <?php foreach ($K as $k => $lbl) { $now = $isi[$k] ?? 'ADA'; ?>
            <tr><td class="align-middle"><?php echo $e($lbl); ?></td><td class="text-right">
                <div class="btn-group btn-group-toggle btn-group-sm" data-toggle="buttons">
                    <?php foreach ($S as $sk => $sl) { ?><label class="btn btn-outline-<?php echo $sk === 'ADA' ? 'success' : ($sk === 'MENYUSUL' ? 'warning' : 'secondary'); ?> <?php echo $now === $sk ? 'active' : ''; ?>"><input type="radio" name="kel[<?php echo $k; ?>]" value="<?php echo $sk; ?>" <?php echo $now === $sk ? 'checked' : ''; ?>><?php echo $sl; ?></label><?php } ?>
                </div></td></tr>
            <?php } ?>
        </table></div>
        <div class="form-group"><label>Catatan kondisi</label><textarea name="catatan" class="form-control" rows="2" maxlength="255"><?php echo $e($v('catatan')); ?></textarea></div>
        <div class="form-group mb-0"><label>Foto serah terima (opsional)</label><input type="file" name="foto" id="bu-foto" accept="image/*" capture="environment" class="form-control-file">
            <small class="text-muted">Foto otomatis dikecilkan tanpa mengurangi ketajaman cetak.<?php echo $v('foto') ? ' Sudah ada foto — pilih baru untuk mengganti.' : ''; ?></small></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button><button type="button" class="btn btn-primary" id="bu-simpan"><i class="fas fa-save mr-1"></i>Simpan &amp; cetak</button></div>
</form>
</div>
<script>
(function () {
    function kecil(f, cb) {
        if (!f || !/^image\//.test(f.type) || !window.createImageBitmap) return cb(f);
        createImageBitmap(f, { imageOrientation: 'from-image' }).then(function (bmp) {
            var k = Math.min(1, 2480 / Math.max(bmp.width, bmp.height)), c = document.createElement('canvas'); c.width = Math.round(bmp.width * k); c.height = Math.round(bmp.height * k);
            var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(bmp, 0, 0, c.width, c.height);
            c.toBlob(function (bl) { cb(bl && bl.size < f.size ? new File([bl], 'bast.jpg', { type: 'image/jpeg' }) : f); }, 'image/jpeg', 0.85);
        }).catch(function () { cb(f); });
    }
    $('#bu-simpan').on('click', function () {
        var $b = $(this).prop('disabled', true), fd = new FormData(document.getElementById('bu-form')), f = $('#bu-foto')[0].files[0];
        kecil(f, function (h) {
            if (h) fd.set('foto', h, h.name || 'bast.jpg'); else fd.delete('foto');
            $.ajax({ url: '<?php echo site_url('BastUnit/simpan'); ?>', method: 'POST', data: fd, processData: false, contentType: false, dataType: 'json' })
                .done(function (r) { if (r.status) { toastr.success(r.pesan); if (r.cetak) window.open(r.cetak, '_blank'); setTimeout(function () { location.reload(); }, 450); } else toastr.error(r.pesan); })
                .fail(function () { toastr.error('Gagal menyimpan.'); }).always(function () { $b.prop('disabled', false); });
        });
    });
})();
</script>
