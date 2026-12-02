<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* XENTRY Operation Time: tarif per jam Cash / Internal / Warranty / Goodwill + impor / template Excel */
$A = isset($akses) ? $akses : (object) array('add_level' => 'Y', 'edit_level' => 'Y', 'upload_level' => 'Y');
$R = isset($ringkas) ? $ringkas : null;
?>
<style>
#tabel-operation-time { font-size: 12px; }
#tabel-operation-time td { vertical-align: middle; }
#tabel-operation-time th.r, #tabel-operation-time td:nth-child(n+6):nth-child(-n+9) { text-align: right; white-space: nowrap; }
.ot-tarif th { background: #f4f6f9; }
</style>
<section class="content">
    <div class="container-fluid">
        <div class="card">
            <div class="card-header bg-light d-flex flex-wrap align-items-center" style="gap:.5rem">
                <h3 class="card-title mb-0 mr-auto"><i class="fa fa-clock text-blue"></i>&nbsp; XENTRY Operation Time
                    <small class="text-muted d-block mt-1">Tarif jasa per jam. Harga jasa pada transaksi After Sales diambil otomatis sesuai jenis bayar WO (Cash / Internal / Warranty / Goodwill).</small></h3>
                <?php if ($R) { ?><span class="badge badge-light border p-2"><?php echo nf($R->n); ?> kode<?php echo $R->u ? ' · update ' . date('d/m/Y H:i', strtotime($R->u)) : ''; ?></span><?php } ?>
                <div class="btn-group btn-group-sm">
                    <a class="btn btn-outline-secondary" href="<?php echo site_url('OperationTime/template'); ?>" title="Template kosong"><i class="fas fa-file-download"></i> Template</a>
                    <a class="btn btn-outline-secondary" href="<?php echo site_url('OperationTime/template?semua=1'); ?>" title="Seluruh data (edit lalu impor ulang)"><i class="fas fa-file-excel"></i> Unduh data</a>
                    <?php if ($A->upload_level === 'Y' || $A->edit_level === 'Y') { ?><button type="button" class="btn btn-outline-success" data-toggle="modal" data-target="#ot-impor"><i class="fas fa-file-upload"></i> Update dari Excel</button><?php } ?>
                    <?php if ($A->add_level === 'Y') { ?><button type="button" class="btn btn-primary" data-toggle="modal" data-target="#tambah-operation-time"><i class="fas fa-plus"></i> Tambah</button><?php } ?>
                </div>
            </div>
            <div class="card-body">
                <table id="tabel-operation-time" class="table table-bordered table-striped table-hover w-100">
                    <thead>
                        <tr>
                            <th rowspan="2" style="width:40px">No</th>
                            <th rowspan="2">Code</th>
                            <th rowspan="2">Duration/H</th>
                            <th rowspan="2">IM</th>
                            <th rowspan="2">Description</th>
                            <th colspan="4" class="text-center">Tarif per jam (Rp)</th>
                            <th rowspan="2" style="width:70px">Aksi</th>
                        </tr>
                        <tr class="ot-tarif"><th class="r">Cash</th><th class="r">Internal</th><th class="r">Warranty</th><th class="r">Goodwill</th></tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <div id="tempat-modal"></div>
        </div>
    </div>
</section>

<div class="modal fade" id="ot-impor" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="form-ot-impor" enctype="multipart/form-data">
            <div class="modal-header"><h5 class="modal-title"><i class="fas fa-file-upload text-success mr-1"></i> Update XENTRY dari Excel</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <ol class="small pl-3 mb-3">
                    <li>Unduh <a href="<?php echo site_url('OperationTime/template'); ?>">template</a> atau <a href="<?php echo site_url('OperationTime/template?semua=1'); ?>">seluruh data</a>.</li>
                    <li>Kolom: <code>id, code, duration, im, description, cash, internal, warranty, goodwill</code> (urutan bebas, baris pertama = judul).</li>
                    <li>Baris dicocokkan lewat <b>id</b> (dari Unduh data), lalu <b>code + description</b> (satu kode bisa punya beberapa varian). Yang cocok <b>diperbarui</b>, yang baru <b>ditambahkan</b>. Sel tarif kosong tidak mengubah nilai lama.</li>
                </ol>
                <input type="file" name="file" class="form-control" accept=".xlsx,.csv" required>
                <div class="ot-hasil small mt-2"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button><button class="btn btn-success" type="submit"><i class="fas fa-upload mr-1"></i> Proses</button></div>
        </form>
    </div>
</div>
<?php show_my_confirm('hapusOperationTime', 'hapus-operation-time', 'Hapus Data Ini?', 'Ya, Hapus Data Ini', 'Batal Hapus data'); ?>

<script type="text/javascript">
(function () {
    var table, hapusId = null;
    function pesan(ok, t) { if (window.Swal) Swal.fire({ position: 'center', icon: ok ? 'success' : 'error', title: t, showConfirmButton: false, timer: 1600 }); else alert(t); }
    function json(d) { try { return typeof d === 'object' ? d : JSON.parse(d); } catch (e) { return { status: 'form', msg: 'Respon tidak valid' }; } }
    $(function () {
        table = $('#tabel-operation-time').DataTable({
            responsive: false, paging: true, lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]], searching: true, ordering: true, info: true, autoWidth: false,
            processing: true, serverSide: true, order: [], language: { processing: '<i class="fa fa-spinner fa-spin fa-2x"></i>', sEmptyTable: 'Belum ada data' },
            ajax: { url: '<?php echo site_url('OperationTime/ajax_list'); ?>', type: 'POST' },
            columnDefs: [{ targets: [0, 9], orderable: false }]
        });
    });
    function kirim(url, $form, $modal) {
        $.post(url, $form.serialize()).done(function (d) {
            var o = json(d);
            if (o.status === 'form') { pesan(false, o.msg); return; }
            $form[0].reset(); $modal.modal('hide'); table.ajax.reload(null, false); pesan(true, o.msg);
        });
    }
    $(document).on('submit', '#form-tambah-operation-time', function (e) { e.preventDefault(); kirim('<?php echo site_url('OperationTime/prosesToperation_time'); ?>', $(this), $('#tambah-operation-time')); });
    $(document).on('submit', '#form-update-operation-time', function (e) { e.preventDefault(); kirim('<?php echo site_url('OperationTime/prosesUoperation_time'); ?>', $(this), $('#update-operation-time')); });
    $(document).on('click', '.update-operation-time', function () {
        $.post('<?php echo site_url('OperationTime/updateOperationTime'); ?>', { id: $(this).data('id') }).done(function (d) { $('#tempat-modal').html(d); $('#update-operation-time').modal('show'); });
    });
    $(document).on('click', '.delete-operation-time', function () { hapusId = $(this).data('id'); });
    $(document).on('click', '.hapus-operation-time', function () {
        $.post('<?php echo site_url('OperationTime/deleteOpTime'); ?>', { id: hapusId }).done(function (d) { var o = json(d); $('#hapusOperationTime').modal('hide'); table.ajax.reload(null, false); pesan(o.status !== 'form', o.msg); });
    });
    $(document).on('submit', '#form-ot-impor', function (e) {
        e.preventDefault();
        var $f = $(this), $h = $f.find('.ot-hasil').html('<i class="fa fa-spinner fa-spin"></i> memproses…');
        $.ajax({ url: '<?php echo site_url('OperationTime/impor'); ?>', type: 'POST', data: new FormData(this), processData: false, contentType: false, dataType: 'json' })
            .done(function (o) {
                $h.html('<div class="alert alert-' + (o.status ? 'success' : 'danger') + ' mb-0 py-2">' + $('<div>').text(o.pesan).html() + (o.error && o.error.length ? '<ul class="mb-0 mt-1">' + o.error.map(function (x) { return '<li>' + $('<div>').text(x).html() + '</li>'; }).join('') + '</ul>' : '') + '</div>');
                if (o.status) { table.ajax.reload(null, false); $f[0].reset(); }
            })
            .fail(function (x) { $h.html('<div class="alert alert-danger mb-0 py-2">' + ((x.responseJSON && x.responseJSON.pesan) || 'Gagal mengunggah') + '</div>'); });
    });
})();
</script>
