<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* v28: upload scan invoice ber-TTD basah / faktur pajak. Gambar dikecilkan di browser dulu (cepat di jaringan lambat), lalu dikompres lagi di server. */
$e = function ($v) { return html_escape((string) $v); };
$fp = $jenis === 'FP';
$ada = $info ? ($fp ? $info->fp_file : $info->ttd_file) : '';
?>
<div data-modal-size="lg">
    <div class="modal-header">
        <h4 class="modal-title"><i class="fas fa-<?php echo $fp ? 'receipt' : 'file-signature'; ?> mr-2 text-primary"></i><?php echo $fp ? 'Faktur pajak' : 'Scan invoice ber-TTD'; ?> · <?php echo $e($f->no_faktur); ?></h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
    </div>
    <form id="up-form" class="modal-body" enctype="multipart/form-data" onsubmit="return false">
        <input type="hidden" name="id" value="<?php echo (int) $f->id; ?>">
        <input type="hidden" name="jenis" value="<?php echo $jenis; ?>">
        <div class="small text-muted mb-2"><?php echo $e($f->kontak); ?> · total <?php echo nf($f->total); ?></div>
        <?php if ($ada) { ?>
            <div class="alert alert-success py-2 d-flex align-items-center"><i class="fas fa-check-circle mr-2"></i>Sudah ada file (<?php echo $e(($fp ? $info->fp_oleh : $info->ttd_oleh) . ', ' . date('d/m/Y H:i', strtotime($fp ? $info->fp_pada : $info->ttd_pada))); ?>).
                <a class="ml-auto btn btn-sm btn-light border" target="_blank" href="<?php echo site_url($ctrl . '/berkas/' . (int) $f->id . '/' . $jenis); ?>"><i class="fas fa-eye mr-1"></i>Lihat</a></div>
        <?php } ?>
        <?php if ($fp) { ?>
            <div class="form-group"><label>Nomor Seri Faktur Pajak (NSFP)</label><input type="text" name="nsfp" class="form-control" maxlength="30" value="<?php echo $e($f->no_faktur_pajak); ?>" placeholder="mis. 010.000-26.12345678"></div>
        <?php } ?>
        <label class="up-drop" id="up-drop">
            <input type="file" name="berkas" id="up-file" accept="image/*,application/pdf" <?php echo $fp ? '' : 'capture="environment"'; ?> hidden>
            <i class="fas fa-cloud-upload-alt fa-2x mb-2"></i>
            <div><b>Klik / foto / tarik file ke sini</b></div>
            <div class="small text-muted">JPG, PNG atau PDF · foto otomatis dikecilkan tanpa mengurangi ketajaman cetak (± 300 dpi A4)</div>
        </label>
        <div id="up-info" class="small mt-2"></div>
        <img id="up-pratinjau" class="img-fluid border rounded mt-2 d-none" alt="">
    </form>
    <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="up-simpan" disabled><i class="fas fa-upload mr-1"></i>Upload</button>
    </div>
</div>
<style>
.up-drop { display: block; text-align: center; border: 2px dashed #cbd5e1; border-radius: .75rem; padding: 1.4rem; cursor: pointer; margin: 0; color: #475569; }
.up-drop:hover, .up-drop.over { border-color: #0e7c86; background: rgba(14, 124, 134, .05); }
#up-pratinjau { max-height: 360px; }
</style>
<script>
(function () {
    var berkas = null, MAX = 2480, Q = 0.85;
    var info = function (t, c) { $('#up-info').attr('class', 'small mt-2 ' + (c || 'text-muted')).html(t); };
    var kb = function (b) { return (b / 1024 >= 1024 ? (b / 1048576).toFixed(1) + ' MB' : Math.round(b / 1024) + ' KB'); };
    function kecilkan(f, cb) {
        if (!/^image\/(jpeg|png|webp)$/.test(f.type) || !window.createImageBitmap) return cb(f);
        createImageBitmap(f, { imageOrientation: 'from-image' }).then(function (bmp) {
            var k = Math.min(1, MAX / Math.max(bmp.width, bmp.height)), c = document.createElement('canvas');
            c.width = Math.round(bmp.width * k); c.height = Math.round(bmp.height * k);
            var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.imageSmoothingQuality = 'high'; x.drawImage(bmp, 0, 0, c.width, c.height);
            c.toBlob(function (b) { cb(b && b.size < f.size ? new File([b], f.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : f); }, 'image/jpeg', Q);
        }).catch(function () { cb(f); });
    }
    function pilih(f) {
        if (!f) return;
        if (!/^image\//.test(f.type) && f.type !== 'application/pdf') { info('Format harus JPG, PNG atau PDF.', 'text-danger'); return; }
        info('<i class="fas fa-spinner fa-spin"></i> Menyiapkan file…');
        kecilkan(f, function (h) {
            berkas = h; $('#up-simpan').prop('disabled', false);
            info('<i class="fas fa-file mr-1"></i>' + $('<span>').text(f.name).html() + ' · ' + kb(f.size) + (h !== f ? ' → <b>' + kb(h.size) + '</b> (dikompres)' : ''));
            if (/^image\//.test(h.type)) { var u = URL.createObjectURL(h); $('#up-pratinjau').attr('src', u).removeClass('d-none'); } else $('#up-pratinjau').addClass('d-none');
        });
    }
    $('#up-file').on('change', function () { pilih(this.files[0]); });
    $('#up-drop').on('dragover', function (ev) { ev.preventDefault(); $(this).addClass('over'); }).on('dragleave drop', function () { $(this).removeClass('over'); })
        .on('drop', function (ev) { ev.preventDefault(); pilih(ev.originalEvent.dataTransfer.files[0]); });
    $('#up-simpan').on('click', function () {
        if (!berkas) return;
        var fd = new FormData(document.getElementById('up-form')); fd.set('berkas', berkas, berkas.name || 'scan.jpg');
        var $b = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Mengupload…');
        $.ajax({ url: '<?php echo site_url($ctrl . '/upload'); ?>', method: 'POST', data: fd, processData: false, contentType: false, dataType: 'json' })
            .done(function (r) { if (r.status) { toastr.success(r.pesan); $('#up-form').closest('.modal').modal('hide'); setTimeout(function () { location.reload(); }, 450); } else toastr.error(r.pesan); })
            .fail(function (x) { toastr.error(x.status === 413 ? 'File terlalu besar untuk server.' : 'Upload gagal.'); })
            .always(function () { $b.prop('disabled', false).html('<i class="fas fa-upload mr-1"></i>Upload'); });
    });
})();
</script>
