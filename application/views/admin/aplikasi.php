<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Pengaturan Aplikasi & Perusahaan per lokasi: identitas, logo, footer cetakan, data cabang */
$e = function ($s) { return html_escape((string) $s); };
$img = function ($f, $def) { return base_url('assets/foto/logo/' . (trim((string) $f) !== '' ? rawurlencode($f) : $def)); };
$daftar = isset($daftar) ? $daftar : array();
?>
<style>
.ap-head { background: linear-gradient(135deg, #0f172a, #1e3a5f); color: #fff; border-radius: .75rem; padding: 1.1rem 1.3rem; display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1rem; }
.ap-head h4 { margin: 0; font-weight: 700; } .ap-head p { margin: .15rem 0 0; opacity: .75; font-size: 13px; }
.ap-head .btn { border-radius: .5rem; }
.ap-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(330px, 1fr)); gap: 1rem; }
.ap-card { background: #fff; border-radius: .75rem; box-shadow: 0 1px 3px rgba(15,23,42,.08), 0 8px 24px -16px rgba(15,23,42,.25); overflow: hidden; display: flex; flex-direction: column; }
.ap-card__top { display: flex; gap: .85rem; padding: 1rem 1rem .6rem; align-items: center; }
.ap-logo { width: 62px; height: 62px; border-radius: .6rem; border: 1px solid #e2e8f0; object-fit: contain; background: #f8fafc; padding: 4px; flex: 0 0 auto; }
.ap-card__top h5 { margin: 0; font-size: 15px; font-weight: 700; }
.ap-lok { display: inline-block; font-size: 11px; font-weight: 600; background: #e0f2fe; color: #0369a1; border-radius: 99px; padding: .1rem .55rem; margin-bottom: .2rem; }
.ap-status { font-size: 12px; color: #64748b; }
.ap-info { padding: 0 1rem .75rem; font-size: 12.5px; display: grid; grid-template-columns: 18px 1fr; gap: .3rem .5rem; color: #334155; }
.ap-info i { color: #94a3b8; margin-top: 3px; }
.ap-foot { margin: 0 1rem; border: 1px dashed #cbd5e1; border-radius: .5rem; background: #f8fafc; padding: .4rem; text-align: center; }
.ap-foot img { max-width: 100%; max-height: 70px; object-fit: contain; }
.ap-foot small { display: block; color: #94a3b8; font-size: 11px; }
.ap-card__aksi { margin-top: auto; padding: .75rem 1rem; display: flex; gap: .4rem; justify-content: flex-end; border-top: 1px solid #f1f5f9; }
.ap-up { border: 2px dashed #cbd5e1; border-radius: .6rem; padding: .6rem; text-align: center; background: #f8fafc; cursor: pointer; position: relative; transition: border-color .15s; }
.ap-up:hover { border-color: #0e7c86; }
.ap-up img { max-width: 100%; max-height: 110px; object-fit: contain; display: block; margin: 0 auto .35rem; }
.ap-up input[type=file] { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
#modal_form .nav-tabs .nav-link { font-size: 13px; }
</style>
<section class="content"><div class="container-fluid">
    <div class="ap-head">
        <div class="mr-auto">
            <h4><i class="fas fa-building mr-2"></i>Perusahaan &amp; Aplikasi</h4>
            <p>Identitas tiap lokasi dipakai di kop & footer semua cetakan sesuai lokasi pengguna.</p>
        </div>
        <a href="<?php echo base_url('backup/backupdb'); ?>" class="btn btn-sm btn-warning no-modal"><i class="fas fa-hdd mr-1"></i> Backup database</a>
    </div>

    <div class="row">
        <div class="col-xl-8">
            <div class="ap-grid mb-3">
                <?php foreach ($daftar as $a) { ?>
                <div class="ap-card">
                    <div class="ap-card__top">
                        <img class="ap-logo" src="<?php echo $img($a->logo, 'Logo.png'); ?>" alt="logo" onerror="this.src='<?php echo base_url('assets/foto/logo/Logo.png'); ?>'">
                        <div class="min-w-0">
                            <span class="ap-lok"><i class="fas fa-map-marker-alt mr-1"></i><?php echo $e($a->lokasi ?: '-'); ?></span>
                            <h5 class="text-truncate"><?php echo $e($a->nama_owner); ?></h5>
                            <div class="ap-status"><?php echo $e($a->status); ?></div>
                        </div>
                    </div>
                    <div class="ap-info">
                        <i class="fas fa-map-pin"></i><span><?php echo $e(trim($a->alamat . ', ' . $a->kota . ' ' . $a->kode_pos, ', ')); ?></span>
                        <i class="fas fa-phone"></i><span><?php echo $e($a->tlp ?: '-'); ?></span>
                        <i class="fas fa-receipt"></i><span>NPWP <?php echo $e($a->npwp ?: '-'); ?></span>
                        <i class="fas fa-desktop"></i><span><?php echo $e($a->nama_aplikasi); ?> · v<?php echo $e($a->versi); ?> · <?php echo $e($a->title); ?></span>
                    </div>
                    <div class="ap-foot">
                        <?php if (trim((string) $a->footer) !== '') { ?><img src="<?php echo $img($a->footer, 'Footer.png'); ?>" alt="footer" onerror="this.replaceWith(document.createTextNode('File footer tidak ditemukan'))"><small>Footer cetakan</small>
                        <?php } else { ?><small class="py-3"><i class="fas fa-image fa-lg d-block mb-1"></i>Belum ada footer cetakan</small><?php } ?>
                    </div>
                    <div class="ap-card__aksi">
                        <button type="button" class="btn btn-sm btn-primary" onclick="edit_aplikasi(<?php echo (int) $a->id; ?>)"><i class="fas fa-edit mr-1"></i> Ubah</button>
                    </div>
                </div>
                <?php } if ( ! $daftar) { ?><div class="text-muted">Belum ada data aplikasi.</div><?php } ?>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header d-flex align-items-center">
                    <h3 class="card-title mr-auto"><i class="fas fa-code-branch text-primary mr-1"></i> Data Cabang</h3>
                    <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#tambah-pool"><i class="fas fa-plus mr-1"></i> Tambah</button>
                </div>
                <div class="card-body p-0">
                    <table class="table table-hover mb-0" id="list-pool">
                        <thead><tr><th>No</th><th>Kode</th><th>Nama</th><th>Wilayah</th><th>Aksi</th></tr></thead>
                        <tbody id="data-pool"><tr><td colspan="5" class="text-muted text-center py-3">memuat…</td></tr></tbody>
                    </table>
                </div>
                <div id="modal-pool"></div>
            </div>
        </div>
    </div>
</div></section>
<?php show_my_confirm('hapusPool', 'hapus-pool', 'Hapus Data Ini?', 'Ya, Hapus Data Ini', 'Batal Hapus data'); ?>

<div class="modal fade" id="modal_form" role="dialog"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-building text-primary mr-1"></i> Ubah data perusahaan <small class="text-muted ap-judul-lok"></small></h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <form action="#" id="form" enctype="multipart/form-data" autocomplete="off">
            <input type="hidden" name="id" value="">
            <ul class="nav nav-tabs mb-3">
                <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#ap-t1"><i class="fas fa-id-card mr-1"></i> Identitas</a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#ap-t2"><i class="fas fa-map-marker-alt mr-1"></i> Alamat &amp; kontak</a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#ap-t3"><i class="fas fa-desktop mr-1"></i> Aplikasi</a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#ap-t4"><i class="fas fa-images mr-1"></i> Logo &amp; footer</a></li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane fade show active" id="ap-t1">
                    <div class="form-group"><label>Nama perusahaan <span class="text-danger">*</span></label><input name="nama_owner" class="form-control"><span class="help-block"></span></div>
                    <div class="form-group"><label>Status / tagline <small class="text-muted">(tampil di kop cetakan, kata Truck &amp; Bus otomatis merah)</small></label><input name="status" class="form-control" placeholder="Authorized Dealer of Mercedes-Benz Truck and Bus in Indonesia"><span class="help-block"></span></div>
                    <div class="form-group mb-0"><label>NPWP</label><input name="npwp" class="form-control"><span class="help-block"></span></div>
                </div>
                <div class="tab-pane fade" id="ap-t2">
                    <div class="form-group"><label>Alamat <span class="text-danger">*</span></label><input name="alamat" class="form-control"><span class="help-block"></span></div>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label>Kota</label><input name="kota" class="form-control"><span class="help-block"></span></div>
                        <div class="form-group col-md-6"><label>Kode pos</label><input name="kode_pos" class="form-control"><span class="help-block"></span></div>
                    </div>
                    <div class="form-group mb-0"><label>No. telp <span class="text-danger">*</span></label><input name="tlp" class="form-control"><span class="help-block"></span></div>
                </div>
                <div class="tab-pane fade" id="ap-t3">
                    <div class="form-row">
                        <div class="form-group col-md-6"><label>Nama aplikasi <span class="text-danger">*</span></label><input name="nama_aplikasi" class="form-control"><span class="help-block"></span></div>
                        <div class="form-group col-md-6"><label>Title (tab browser) <span class="text-danger">*</span></label><input name="title" class="form-control"><span class="help-block"></span></div>
                        <div class="form-group col-md-4"><label>Versi</label><input name="versi" class="form-control"><span class="help-block"></span></div>
                        <div class="form-group col-md-4"><label>Tahun <span class="text-danger">*</span></label><input name="tahun" class="form-control"><span class="help-block"></span></div>
                        <div class="form-group col-md-4"><label>Copy right <span class="text-danger">*</span></label><input name="copy_right" class="form-control"><span class="help-block"></span></div>
                    </div>
                </div>
                <div class="tab-pane fade" id="ap-t4">
                    <div class="form-row">
                        <div class="form-group col-md-4"><label>Logo</label>
                            <div class="ap-up"><img id="v_image" alt=""><small class="text-muted">Klik / seret gambar ke sini<br>JPG / PNG, maks. 2 MB</small>
                                <input type="file" name="imagefile" id="imagefile" accept=".jpg,.jpeg,.png" onchange="loadFile(event)"></div></div>
                        <div class="form-group col-md-8"><label>Footer cetakan</label>
                            <div class="ap-up"><img id="v_footer" alt=""><small class="text-muted">Klik / seret gambar ke sini · JPG / PNG, maks. 3 MB<br>Disarankan lebar ±2.400 px, tinggi ±150–250 px</small>
                                <input type="file" name="imagefooter" id="imagefooter" accept=".jpg,.jpeg,.png" onchange="loadFooter(event)"></div>
                            <div class="custom-control custom-checkbox mt-2"><input type="checkbox" class="custom-control-input" id="hapus_footer" name="hapus_footer" value="Y"><label class="custom-control-label" for="hapus_footer">Tanpa footer (hapus gambar footer)</label></div>
                            <small class="text-muted d-block mt-1">Footer dipakai otomatis di semua cetakan yang memiliki footer (Pre Order, Work Order, Quotation, Job Time, Workshop Report, Part Order, dokumen gudang) sesuai lokasi.</small>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="button" id="btnSave" onclick="save()" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan</button></div>
</div></div></div>

<script>
var BASE_LOGO = '<?php echo base_url('assets/foto/logo/'); ?>';
function pesanAp(ok, t) { if (window.Swal) Swal.fire({ position: 'center', icon: ok ? 'success' : 'error', title: t, showConfirmButton: !ok, timer: ok ? 1400 : undefined }); else alert(t); }
function edit_aplikasi(id) {
    var f = $('#form')[0]; f.reset();
    $('#form .is-invalid').removeClass('is-invalid'); $('#form .help-block').text('');
    $('#modal_form .nav-tabs a:first').tab('show');
    $.getJSON('<?php echo site_url('aplikasi/edit_aplikasi'); ?>/' + id, function (d) {
        ['id', 'nama_owner', 'alamat', 'kota', 'kode_pos', 'tlp', 'title', 'nama_aplikasi', 'copy_right', 'versi', 'tahun', 'npwp', 'status'].forEach(function (k) { $('[name="' + k + '"]', f).val(d[k]); });
        $('.ap-judul-lok').text(d.lokasi ? '· ' + d.lokasi : '');
        $('#v_image').attr('src', BASE_LOGO + (d.logo || 'Logo.png'));
        $('#v_footer').attr('src', d.footer ? BASE_LOGO + d.footer : '').toggle(!!d.footer);
        $('#modal_form').modal('show');
    });
}
function save() {
    var $b = $('#btnSave').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan…');
    $.ajax({ url: '<?php echo site_url('aplikasi/update'); ?>', type: 'POST', data: new FormData($('#form')[0]), dataType: 'JSON', cache: false, contentType: false, processData: false })
        .done(function (d) {
            if (d.status) { $('#modal_form').modal('hide'); pesanAp(true, 'Data tersimpan'); setTimeout(function () { location.reload(); }, 900); return; }
            if (d.pesan) pesanAp(false, d.pesan);
            (d.inputerror || []).forEach(function (n, i) { var $i = $('[name="' + n + '"]').addClass('is-invalid'); $i.next('.help-block').text(d.error_string[i]).addClass('invalid-feedback'); $('#modal_form a[href="#' + $i.closest('.tab-pane').attr('id') + '"]').tab('show'); });
        })
        .fail(function () { pesanAp(false, 'Gagal menyimpan data'); })
        .always(function () { $b.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan'); });
}
var loadFile = function (ev) { if (ev.target.files[0]) $('#v_image').attr('src', URL.createObjectURL(ev.target.files[0])).show(); };
var loadFooter = function (ev) { if (ev.target.files[0]) { $('#v_footer').attr('src', URL.createObjectURL(ev.target.files[0])).show(); $('#hapus_footer').prop('checked', false); } };
$(document).on('input change', '#form input', function () { $(this).removeClass('is-invalid').next('.help-block').text(''); });

/* ---- Data cabang (pool) ---- */
function showPl() { $.get('<?php echo site_url('Aplikasi/showPl'); ?>', function (h) { $('#data-pool').html(h); }); }
function hasilPool(data, $modal, form) {
    var out = typeof data === 'object' ? data : JSON.parse(data); showPl();
    if (out.status == 'form') { $('.form-msg').html(out.msg); return; }
    if (form) form.reset(); $modal.modal('hide'); pesanAp(true, $('<div>').html(out.msg).text() || 'Tersimpan');
}
$(document).on('submit', '#form-tambah-pool', function (e) { e.preventDefault(); var f = this; $.post('<?php echo site_url('Aplikasi/prosesTpool'); ?>', $(f).serialize(), function (d) { hasilPool(d, $('#tambah-pool'), f); }); });
$(document).on('click', '.update-dataPool', function () { $.post('<?php echo site_url('Aplikasi/updatePool'); ?>', { id: $(this).data('id') }, function (h) { $('#modal-pool').html(h); $('#update-pool').modal('show'); }); });
$(document).on('submit', '#form-update-pool', function (e) { e.preventDefault(); var f = this; $.post('<?php echo site_url('Aplikasi/prosesUpool'); ?>', $(f).serialize(), function (d) { hasilPool(d, $('#update-pool'), f); }); });
var id_pool; $(document).on('click', '.delete-pool', function () { id_pool = $(this).data('id'); });
$(document).on('click', '.hapus-pool', function () { $.post('<?php echo site_url('Aplikasi/deletePool'); ?>', { id: id_pool }, function (d) { hasilPool(d, $('#hapusPool')); }); });
$(showPl);
</script>
