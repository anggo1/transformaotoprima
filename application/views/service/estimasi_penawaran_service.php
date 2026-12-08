<style>
.table.DataTable {
    font-family: Verdana, Geneva, Tahoma, sans-serif;
    font-size: 9px;
}

table.dataTable td {
    padding-bottom: 9px;
}
/* Container styling */
.elegant-checkbox {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  font-family: 'Inter', system-ui, sans-serif;
  font-size: 16px;
  color: #2d3748;
  cursor: pointer;
  user-select: none;
}

/* Hide default checkbox safely */
.elegant-checkbox input {
  position: absolute;
  opacity: 0;
  width: 0;
  height: 0;
}

/* The custom checkbox frame */
.elegant-checkbox .checkmark {
  width: 22px;
  height: 22px;
  border: 2px solid #cbd5e1;
  border-radius: 6px;
  position: relative;
  background-color: #ffffff;
  transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Elegant checkmark line via pseudo-element */
.elegant-checkbox .checkmark::after {
  content: "";
  position: absolute;
  left: 7px;
  top: 3px;
  width: 5px;
  height: 10px;
  border: solid white;
  border-width: 0 2px 2px 0;
  transform: rotate(45s) scale(0);
  opacity: 0;
  transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Hover state interaction */
.elegant-checkbox:hover input ~ .checkmark {
  border-color: #6366f1;
  box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
}

/* Checked state frame transformation */
.elegant-checkbox input:checked ~ .checkmark {
  background-color: #6366f1;
  border-color: #6366f1;
  box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
}

/* Pop-in animation for the checkmark icon */
.elegant-checkbox input:checked ~ .checkmark::after {
  transform: rotate(45deg) scale(1);
  opacity: 1;
}

/* Focus indicator for keyboard accessibility */
.elegant-checkbox input:focus-visible ~ .checkmark {
  outline: 2px solid #6366f1;
  outline-offset: 2px;
}

</style>
<section class="content">
    <div class="card-body card-outline">
        <div class="card card-primary card-outline card-outline-tabs">
            <div class="card-header p-0 border-bottom-0">
                <ul class="nav nav-tabs " id="custom-content-above-tab" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="tab-work-order" data-toggle="pill" href="#tab-wo" role="tab">
                            <i class="fa fa-bus"></i>
                            Work Order List</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" hidden="hidden" id="tab-estimasi-tab" data-toggle="pill"
                            href="#tab-estimasi" role="tab">
                            <i class="fas fa-luggage-cart"></i>
                            Proses Estimasi Penawaran</a>
                    </li>
                </ul>
                <div class="tab-content" id="custom-content-below-tabContent">

                    <div class="tab-pane fade show active" id="tab-wo" role="tabpanel" aria-labelledby="tab-work-order">
                        <!-- /.card-header -->
                        <div class="card-body">
                            <?php if ( ! empty($bolehTambah)) { ?>
                            <div class="d-flex flex-wrap align-items-center mb-2" style="gap:.5rem">
                                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modal-walkin"><i class="fas fa-walking mr-1"></i>Penawaran Walk-in</button>
                                <span class="small text-muted">Konsumen datang langsung tanpa Service Appointment: isi customer &amp; kendaraan, sistem membuat nomor WO otomatis lalu langsung membuka form penawaran.</span>
                            </div>
                            <?php } ?>
                            <table id="tabel-appointment" class="table table-bordered table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>No WO</th>
                                        <th>SA</th>
                                        <th>Customer</th>
                                        <th>Complain</th>
                                        <th>Vin</th>
                                        <th>LcPlate</th>
                                        <th>VcType</th>
                                        <th>Storing</th>
                                        <th>DateStart</th>
                                        <th>C.In</th>
                                        <th>User</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                        <div id="tempat-modal"></div>
                        <div id="cetak-wo-modal"></div>
                        <div id="modal-po"></div>
                    </div>
                    <div class="tab-pane fade" id="tab-estimasi" role="tabpanel" aria-labelledby="tab-estimasi-tab">
                        <div class="container-fluid">
                            <div class="row">
                                <div class="col-md-12">
                                            <div id="data-proses-estimasi"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


</section>
<?php show_my_confirm('hapusDetail', 'hapus-detail', 'Hapus Data PO Ini?', 'Ya, Hapus Data Ini', 'Batal Hapus data'); ?>
<?php if ( ! empty($bolehTambah)) { ?>
<div class="modal fade" id="modal-walkin" tabindex="-1">
    <div class="modal-dialog modal-lg"><div class="modal-content">
        <form id="form-walkin" autocomplete="off" onsubmit="return false">
        <div class="modal-header py-2"><h5 class="modal-title"><i class="fas fa-walking mr-1 text-primary"></i>Penawaran Walk-in</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
            <div class="form-row">
                <div class="form-group col-md-8"><label>Customer <span class="text-danger">*</span></label>
                    <select name="kode_cus" id="wi-cus" class="form-control" required style="width:100%"><option value="">— cari customer —</option>
                        <?php foreach ($dataCustomer as $cs) { ?><option value="<?php echo html_escape($cs->kode_cus); ?>"><?php echo html_escape($cs->nama_cus . ($cs->kota ? ' · ' . $cs->kota : '')); ?></option><?php } ?></select>
                    <small class="text-muted">Customer baru: tambahkan dulu di menu Customer.</small></div>
                <div class="form-group col-md-4"><label>Jenis bayar</label><select name="status_service" class="form-control"><option value="C">Cash</option><option value="W">Warranty</option><option value="GW">Goodwill</option><option value="I">Internal</option></select></div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-3"><label>No. polisi</label><input name="licence_plate" class="form-control text-uppercase" placeholder="L 1234 AB"></div>
                <div class="form-group col-md-4"><label>VIN / no. rangka</label><input name="vin" class="form-control text-uppercase"></div>
                <div class="form-group col-md-3"><label>Tipe kendaraan</label><input name="vehicle_type" class="form-control" placeholder="mis. Axor 2528"></div>
                <div class="form-group col-md-2"><label>KM</label><input name="mileage" class="form-control" inputmode="numeric"></div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-9 mb-0"><label>Keluhan / permintaan</label><textarea name="customer_complain" rows="2" maxlength="35" class="form-control" placeholder="singkat (maks. 35 huruf)"></textarea></div>
                <div class="form-group col-md-3 mb-0"><label class="d-block">Free service</label><div class="custom-control custom-switch mt-2"><input type="checkbox" class="custom-control-input" id="wi-fs" name="free_service" value="Y"><label class="custom-control-label" for="wi-fs">Ya</label></div></div>
            </div>
        </div>
        <div class="modal-footer py-2"><button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" id="wi-simpan"><i class="fas fa-arrow-right mr-1"></i>Lanjut isi penawaran</button></div>
        </form>
    </div></div>
</div>
<script>
$(function () {
    if ($.fn.select2) $('#wi-cus').select2({ theme: 'bootstrap4', dropdownParent: $('#modal-walkin'), width: '100%' });
    $('#form-walkin').on('submit', function () {
        var $b = $('#wi-simpan').prop('disabled', true);
        $.post('<?php echo site_url('EstimasiPenawaranService/walkin'); ?>', $(this).serialize(), null, 'json').done(function (o) {
            if (!o.status) { Swal.fire({ icon: 'error', title: o.pesan }); return; }
            $('#modal-walkin').modal('hide'); $('#form-walkin')[0].reset(); $('#wi-cus').val('').trigger('change');
            $('#tabel-appointment').DataTable().ajax.reload(null, false);
            Swal.fire({ icon: 'success', title: o.pesan, showConfirmButton: false, timer: 1400 });
            $('<button class="process-estimasi d-none">').attr('data-id', o.id).appendTo('body').trigger('click').remove();
        }).fail(function () { Swal.fire({ icon: 'error', title: 'Gagal menyimpan walk-in.' }); }).always(function () { $b.prop('disabled', false); });
    });
});
</script>
<?php } ?>

</section><!-- /.modal-content -->
<script type="text/javascript">
$(document).on("click", ".process-estimasi", function() {
    var id = $(this).attr("data-id");

    $.ajax({
        type: 'POST',
        url: '<?php echo base_url('EstimasiPenawaranService/processEstimasi'); ?>',
        data: 'id=' + id,
        success: function(hasil) {
            $('#data-proses-estimasi').html(hasil);
            document.getElementById("tab-estimasi-tab").hidden = false;
            $("a[href='#tab-estimasi']").tab('show');
            //panggilTabel();
            tampilDetail();
            tampilKeterangan();
            //tampilLabor();
            //refresh();
        }
    });
})

$(document).ready(function() {

    //datatables
    table = $("#tabel-appointment").DataTable({

        "responsive": true,
        "paging": true,
        "lengthMenu": [
            [10, 25, 50, -1],
            [10, 25, 50, "All"]
        ],
        "searching": true,
        "ordering": true,
        "info": true,
        "autoWidth": false,

        "language": {
            "sEmptyTable": "Data Service Appointment Belum Ada"
        },
        "processing": true, //Feature control the processing indicator.
        "serverSide": true,
        "language": {
            processing: '<i class="fa fa-spinner fa-spin fa-3x"></i>'
        },
        "order": [],

        // Load data for the table's content from an Ajax source
        "ajax": {
            "url": "<?php echo site_url('EstimasiPenawaranService/ajax_estimasi') ?>",
            "type": "POST"
        },
        "columnDefs": [{
            "targets": [0, 12], //first column / numbering column
            "orderable": false,
        }, ],

    })

});

var MyTable = $('#list-po').DataTable({
    "responsive": true,
    "paging": true,
    "lengthChange": true,
    "searching": true,
    "ordering": true,
    "info": true
});

var tableKeterangan = $('#list-keterangan').dataTable({
    "responsive": false,
    "paging": true,
    "lengthChange": false,
    "searching": false,
    "ordering": false,
    "info": false,
    "autoWidth": true,
    "pageLength": 5
});


function next(dataPo, dataRef) {
    document.getElementById('id_estimasi_penawaran').value = dataPo;
    document.getElementById('kode_ref').value = dataRef;
    var d = document.getElementById("cetak");
    d.setAttribute('data-id', dataPo);

    document.getElementById("cetak").hidden = false;
    //document.getElementById("alamat").readonly = true;
}

function nextref(dataRef) {
    document.getElementById('kode_ref').value = dataRef;
}

function refresh() {
    MyTable = $('#list-po').dataTable();
}

function tampilDetail() {
    //var out = jQuery.parseJSON(data);
    //var id_estimasi_penawaran = document.getElementById('id_estimasi_penawaran').value = dataPo;
    var wo_no = document.getElementById('wo_no').value;
    $.ajax({
        type: 'POST',
        url: '<?php echo base_url('EstimasiPenawaranService/tampilDetail'); ?>',
        data: 'wo_no=' + wo_no,
        success: function(hasil) {
            //MyTable.fnDestroy();
            $('#data-po').html(hasil);
        }
    });
}

function insertNote() {
    var wo_no = document.getElementById('wo_no').value;
    $.ajax({
        type: 'POST',
        url: '<?php echo base_url('EstimasiPenawaranService/tambahNote'); ?>',
        data: 'id=' + wo_no,
        success: function(hasil) {
            tampilKeterangan()
        }
    });
}

function tampilKeterangan() {
    var wo_no = document.getElementById('wo_no').value;
    $.ajax({
        type: 'POST',
        url: '<?php echo base_url('EstimasiPenawaranService/tampilKeterangan'); ?>',
        data: 'wo_no=' + wo_no,
        success: function(hasil) {
            tableKeterangan.fnDestroy();
            $('#data-keterangan').html(hasil);
        }
    });
}

/** Form Keterangan */

$('#form-keterangan').submit(function(e) {
    var data = $(this).serialize();
    var id = document.getElementById('wo_no').value;

    $.ajax({
            method: 'POST',
            url: '<?php echo base_url('EstimasiPenawaranService/tambahKeterangan'); ?>',
            data: data + "&id=" + id
        })
        .done(function(data) {
            tampilKeterangan();
            document.getElementById("form-keterangan").reset();
            $('#tambah-keterangan').modal('hide');
            Swal.fire({
                position: 'top-end',
                icon: 'success',
                title: 'Mantap',
                showConfirmButton: false,
                timer: 1000
            })
        })

    e.preventDefault();
});

$(document).on("click", ".update-dataType", function() {
    var id = $(this).attr("data-id");

    $.ajax({
            method: "POST",
            url: "<?php echo base_url('Settingwh/updateType'); ?>",
            data: "id=" + id
        })
        .done(function(data) {
            $('#modal-type').html(data);
            $('#update-type').modal('show');
        })
})
$(document).on('submit', '#form-update-type', function(e) {
    var data = $(this).serialize();

    $.ajax({
            method: 'POST',
            url: '<?php echo base_url('Settingwh/prosesUtype'); ?>',
            data: data
        })
        .done(function(data) {
            var out = jQuery.parseJSON(data);

            showType();
            if (out.status == 'form') {
                $('.form-msg').html(out.msg);
                effect_msg_form();
            } else {
                document.getElementById("form-update-type").reset();
                $('#update-type').modal('hide');
                $('.msg').html(out.msg);
                Swal.fire({
                    position: 'top-end',
                    icon: 'success',
                    title: out.msg,
                    showConfirmButton: false,
                    timer: 1500
                })
            }
        })

    e.preventDefault();
});
/** end Keterangan */
function tampilDetailCache(dataPo) {
    //var out = jQuery.parseJSON(data);
    var id_estimasi_penawaran = document.getElementById('id_estimasi_penawaran').value = dataPo;
    $.ajax({
        type: 'GET',
        url: '<?php echo base_url('EstimasiPenawaranService/tampilDetailCache'); ?>?id_estimasi_penawaran=' +
            id_estimasi_penawaran,
        data: 'id_estimasi_penawaran=' + id_estimasi_penawaran,
        success: function(hasil) {
            MyTable.fnDestroy();
            $('#data-po-cache').html(hasil);
            refresh();
        }
    });
}

function cetakPo(datakode) {}


$(document).on("click", ".cetak-po", function() {
    var id = $(this).attr("data-id");
    //var id = document.getElementById('next_proses').value=datakode;
    $.ajax({
            method: "POST",
            url: "<?php echo base_url('EstimasiPenawaranService/cetak'); ?>",
            data: "id=" + id
        })
        .done(function(data) {
            $('#modal-po').html(data);
            $('#cetak-po').modal('show');
        })
})

var data_id;
$(document).on("click", ".delete-detail", function() {
    data_id = $(this).attr("data-id");
})
$(document).on("click", ".delete-detail", function() {
    var id = data_id;

    $.ajax({
            method: "POST",
            url: "<?php echo base_url('EstimasiPenawaranService/deleteDetail'); ?>",
            data: "id=" + id
        })
        .done(function(data) {
            var out = jQuery.parseJSON(data);
            if (out.status != 'form') {
                //$('.msg').html(out.msg);
                $('#hapusDetail').modal('hide');
                //var id_estimasi_penawaran = document.formPo.id_estimasi_penawaran.value;
                //next(next_proses);
                tampilDetail();
            }
        })
})


$(document).on("click", ".delete-keterangan", function() {
    data_id = $(this).attr("data-id");
})
$(document).on("click", ".delete-keterangan", function() {
    var id = data_id;

    $.ajax({
            method: "POST",
            url: "<?php echo base_url('EstimasiPenawaranService/deleteKeterangan'); ?>",
            data: "id=" + id
        })
        .done(function(data) {
            var out = jQuery.parseJSON(data);
            if (out.status != 'form') {
                //$('.msg').html(out.msg);
                $('#hapusKeterangan').modal('hide');
                //next(next_proses);
                tampilKeterangan();
            }
        })
})

function startHitung() {
    interval = setInterval("Hitung()", 10);
}

function Hitung() {

    var a = document.formPo.jumlah.value;
    var b = document.formPo.hrg_awal.value;
    document.formPo.total_harga.value = (a * b);
}

function stopHitung() {
    clearInterval(startHitung);
}

function startDiskon() {
    interval = setInterval("Diskon()", 10);
}

function Diskon() {

    var a = document.formPo.jumlah.value;
    var b = document.formPo.hrg_awal.value;
    var c = document.formPo.diskon.value;
    document.formPo.total_diskon.value = (a * b) * c / 100;
}

function stopDiskon() {
    clearInterval(startDiskon);
}

function startPpn() {
    interval = setInterval("Ppn()", 10);
}
</script>