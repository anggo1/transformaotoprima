<?php if (!empty($dataPart)) {
	foreach ($dataPart as $part) {
	}
} ?>
<section class="content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-8">
                <div class="card card-dark card-outline">
                    <!-- /.card-header -->
                    <div class="modal-content">
                        <div class="modal-header">

                            <h5 style="display:block; text-align:center;"><span
                                    class="ion-soup-can-outline ion-lg"></span>&nbsp; Estimasi Penawaran Part
                            </h5>
                            <button type="button" class="btn btn-success" id="tambah" hidden="hidden"
                                onclick="window.location.reload();" title="Add Data"><i class="fas fa-plus"></i> DATA
                                BARU</button>
                        </div>
                        <div class="modal-body">

                        <?php
						$date = date("y-m");
                        $ci_kons =& get_instance();
                        $ci_kons->load->database();
						$query = "SELECT max(id_estimasi_penawaran) AS maxKode FROM tbl_wh_estimasi_penawaran WHERE id_estimasi_penawaran LIKE '%$date%'";
						$hasil = $ci_kons->db->query($query)->row_array();
						$noOrder = $hasil['maxKode'];
						$noUrut = (int)substr($noOrder, 5, 4);
						$noUrut++;
						$tahun = substr($date, 0, 2);
						$bulan = substr($date, 3, 2);
						$kode_po  = $tahun.'-'.$bulan.sprintf("%03s", $noUrut);
						// v28: pratinjau nomor; nomor final dibuat server saat simpan (urut bulanan per lokasi)
						$ci_kons->load->library('gudang');
						$kode_ref = $ci_kons->gudang->nomor_penawaran('SP');
						?>
                            <form id="formPo" name="formPo" method="POST">
                                <div class="row">
                                    <div class="col-3">
                                        <label class="col-form-label">No Reff</label>
                                        <input type="text" name="no_ref" id="no_ref"
                                    value="<?php echo $kode_ref ?>"  class="form-control"
                                            placeholder="Nomor Referensi">
                                    </div>
                                    <div class="col-3">
                                        <label class="col-form-label">Date</label>
                                        <div class="input-group date" id="reservationdate" data-target-input="nearest">

                                            <input type="text" name="tgl_estimasi_penawaran" id="tgl_estimasi_penawaran"
                                                value="" class="form-control tgl_estimasi_penawaran datetimepicker"
                                                data-toggle="datetimepicker" data-target=".tgl_estimasi_penawaran"
                                                data-format="yyy-mm-dd" required>

                                            <div class="input-group-append" data-toggle="datetimepicker">
                                                <div class="input-group-text"><i class="fa fa-calendar"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-3">
                                        <label class="col-form-label">Customer No</label>
                                        <select name="id_customer" id="id_customer" class="form-control">
                                            <option value="">Customer...
                                            </option>
                                            <?php
											if (!empty($dataCustomer)) {
												foreach ($dataCustomer as $sp) {   ?>
                                            <option value="<?php echo $sp->kode_cus; ?>">
                                                <?php echo $sp->nama_cus; ?>
                                            </option>
                                            <?php
												}
											}
											?>
                                        </select>
                                    </div>
                                    <div class="col-3">
                                        <label class="col-form-label">Registration No</label>
                                        <input type="text" name="no_reg" id="no_reg" value="" class="form-control"
                                            placeholder="No Registration">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-3">
                                        <label class="col-form-label">VIN No</label>
                                        <input type="text" name="no_vin" id="no_vin" value="" class="form-control"
                                            placeholder="VIN">
                                    </div>
                                    <div class="col-3">
                                        <label class="col-form-label">Sales designation</label>
                                        <input type="text" name="sales_design" id="sales_design" value=""
                                            class="form-control" placeholder="Sales designation">
                                    </div>
                                    <div class="col-3">
                                        <label class="col-form-label">Date/time received</label>
                                        <input type="text" name="date_received" id="date_received" value=""
                                            class="form-control" placeholder="Date Received">
                                    </div>
                                    <div class="col-3">
                                        <label class="col-form-label">Millage/Km</label>
                                        <input type="text" name="millage" id="millage" value="" class="form-control"
                                            placeholder="Millage / Km">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-3">
                                        <label class="col-form-label">Engine No</label>
                                        <input type="text" name="engine_no" id="engine_no" value="" class="form-control"
                                            placeholder="Engine No">
                                    </div>
                                    <div class="col-3">
                                        <label class="col-form-label">Account No</label>
                                        <input type="text" name="acc_no" id="acc_no" value="" class="form-control"
                                            placeholder="Account No">
                                    </div>
                                    <div class="col-3">
                                        <label class="col-form-label">Received by</label>
                                        <input type="text" name="received_by" id="received_by" value=""
                                            class="form-control" placeholder="Received by">
                                    </div>
                                    <div class="col-3">
                                        <label class="col-form-label">Routing No</label>
                                        <input type="text" name="routing_no" id="routing_no" value=""
                                            class="form-control" placeholder="Routing No">
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-3">
                                        <label class="col-form-label">Last Service date/millage/km</label>
                                        <input type="text" name="last_km" id="last_km" value="" class="form-control"
                                            placeholder="Last Service date/millage/km">
                                    </div>
                                    <div class="col-3">
                                        <label class="col-form-label">Date of 1st registration</label>
                                        <input type="text" name="date_of_regis" id="date_of_regis" value=""
                                            class="form-control" placeholder="Date of 1st registration">
                                    </div>
                                    <div class="col-3">
                                        <label class="col-form-label">P P N</label>
                                        <input type="text" name="ppn" id="ppn" value=""
                                            class="form-control" placeholder="PPN">
                                    </div>
                                    <div class="col-3">
                                        <label class="col-form-label">Bea Kirim</label>
                                        <input type="text" name="bea_kirim" id="bea_kirim" value="0" onkeyup="formatNumber(this)"onchange="formatNumber(this);"
                                            class="form-control" placeholder="Bea Pengiriman Barang" style="text-align:right; color:red;">
                                    </div>
                                </div>


                                <div class="row">
                                    <div class="col-6">
                                        <label class="col-form-label">Use On (Service Appointment)</label>
                                        <div class="input-group">
                                            <input type="text" name="use_on" id="use_on" class="form-control" placeholder="Pilih WO / appointment unit pemakai part" readonly>
                                            <div class="input-group-append">
                                                <button type="button" class="btn btn-info" data-toggle="modal" data-target="#modal_appointment"><i class="fas fa-search"></i> Pilih</button>
                                                <button type="button" class="btn btn-outline-secondary" id="ep-lepas-use" title="Lepas"><i class="fas fa-times"></i></button>
                                            </div>
                                        </div>
                                        <small class="text-muted">Data kendaraan (No Reg, VIN, tipe, km, dll.) terisi dari Service Appointment.</small>
                                    </div>
                                    <div class="col-3">
                                        <label class="col-form-label">Jenis harga (DNP DCVI)</label>
                                        <select name="jenis_harga" id="jenis_harga" class="form-control" title="Dasar modal/DNP: diskon DCVI Reguler, VOR atau Courier (diisi di Material & Sparepart)">
                                            <option value="REG">Reguler</option>
                                            <option value="VOR">VOR</option>
                                            <option value="COUR">Courier</option>
                                        </select>
                                    </div>
                                    <div class="col-3">
                                        <label class="col-form-label">Potongan DP</label>
                                        <input type="text" name="potongan_dp" id="potongan_dp" value="0" onkeyup="formatNumber(this)" onchange="formatNumber(this);"
                                            class="form-control" style="text-align:right">
                                    </div>
                                </div>
                                <div class="ep-diskon border rounded p-2 my-2" style="background:#f8fafc">
                                    <div class="d-flex flex-wrap align-items-center" style="gap:.75rem">
                                        <b><i class="fas fa-percent text-success"></i> Diskon</b>
                                        <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" name="disc_cus" id="ep-disc-cus" value="Y"><label class="custom-control-label" for="ep-disc-cus">Diskon customer <span class="ep-info-cus small text-muted"></span></label></div>
                                        <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" name="disc_grp" id="ep-disc-grp" value="Y"><label class="custom-control-label" for="ep-disc-grp">Diskon group part <span class="ep-info-grp small text-muted"></span></label></div>
                                        <button type="button" class="btn btn-sm btn-success" id="ep-terapkan"><i class="fas fa-sync-alt"></i> Terapkan diskon</button>
                                    </div>
                                    <div class="small text-muted mt-1">Pilih customer lalu centang diskon yang dipakai (boleh keduanya, dihitung bertingkat). Diskon yang diubah manual pada tabel tidak ditimpa.</div>
                                </div>
                                <div class="border rounded p-2 my-2 small" style="background:#fffdf5">
                                    <b><i class="fas fa-tags text-warning"></i> Aturan harga jual</b> &mdash;
                                    part <b>READY</b> (stok <?php echo html_escape($this->session->userdata('lokasi')); ?> ada) = DNP (sesuai jenis harga Reguler / VOR / Courier) + margin
                                    <?php if (!empty($bolehMargin)): ?>
                                        <span class="d-inline-flex align-items-center" style="gap:4px">
                                            <input type="text" id="ep-margin" value="<?php echo (float) $marginPart + 0; ?>" class="form-control form-control-sm text-right" style="width:70px">%
                                            <button type="button" class="btn btn-sm btn-warning" id="ep-simpan-margin">Simpan</button>
                                        </span>
                                    <?php else: ?>
                                        <b><?php echo (float) $marginPart + 0; ?>%</b>
                                    <?php endif; ?>
                                    (maks. Price List); part <b>INDENT</b> = Price List. Diskon dihitung dari harga jual dan tidak boleh membuat harga di bawah DNP.
                                    Di tabel: kolom <b>Margin</b> (%) dan <b>Net Price</b> bisa diubah per part (klik, ketik, Enter); <b>Diskon DCVI</b> = selisih Price List ke DNP.
                                </div>
                                <input type="hidden" name="id_estimasi_penawaran" id="id_estimasi_penawaran"
                                    value="<?php echo $kode_po ?>" class="form-control">
                                <input type="hidden" name="kode_ref" id="kode_ref" class="form-control">
                                <input type="hidden" name="user" id="user"
                                    value="<?php echo $this->session->userdata['full_name']; ?>" class="form-control">
                                <div class="modal-footer right-content-between">
                                    <button class="btn btn-primary" id="simpan" type="submit"  hidden="hidden"><span
                                            class="fa fa-save"></span>
                                        Simpan Data</button>
                                    <button type="button" class="btn btn-info cetak-po" id="cetak" hidden="hidden"
                                        data-id="" title="Add Data"><i class="fas fa-print"></i> Cetak Estimasi Penawaran</button>
                                </div>
                            </form>
                            <button type="button" class="btn btn-xl bg-gradient-success" id="tambah-part"
                                title="Add Part" data-toggle="modal" data-target="#modal_form"><i
                                    class="fas fa-plus"></i> Tambah Barang</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="modal-content">
                        <div class="card-header card-dark card-outline">
                            <h3 class="card-title"><i class="ion-outlet ion-lg text-blue"></i> &nbsp; Keterangan</h3>
                            <div class="text-right">
                                <button type="button" class="btn btn-sm btn-dark" onclick="insertNote()"><i class="fas fa-plus"></i>
                                    Standart Keterangan</button>
                                <button type="button" class="btn btn-sm btn-primary" data-toggle="modal"
                                    data-target="#tambah-keterangan" title="Add Data"><i class="fas fa-plus"></i>
                                    Add</button>
                            </div>
                        </div>
                        <div class="col-12">
                            <p></p>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover nowrap" id="list-keterangan">
                                    <thead>
                                        <tr>
                                            <th width="10%">No</th>
                                            <th>Keterangan</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="data-keterangan">
                                    </tbody>
                                    <tfoot></tfoot>
                                </table>
                            </div>
                        </div>
                        <div id="modal-keterangan"></div>
                    </div>
                </div>
            </div>
            </div>
            <div class="card">
                <div id="modal-po"></div>
                <div id="data-po"></div>
                <div id="data-po-cache"></div>
            </div>
        <div class="modal fade" id="modal_form" role="dialog">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-body form">
                        <div class="card card-first card-outline">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table width="100%" class="table no-wrap table-hover nowrap" id="table-part">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>No Part</th>
                                                <th>Nama Part</th>
                                                <th>Satuan</th>
                                                <th>Stok</th>
                                                <th>Harga Jual</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                        </tbody>
                                        <tfoot></tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
</section>
<div class="modal fade" id="modal_appointment" role="dialog">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Pilih Service Appointment / WO (Use On)</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body"><div id="data-appointment"></div></div>
        </div>
    </div>
</div>
<?php show_my_confirm('hapusDetail', 'hapus-detail', 'Hapus Data PO Ini?', 'Ya, Hapus Data Ini', 'Batal Hapus data'); ?>

</section><!-- /.modal-content -->
<script type="text/javascript">
function fn(o) {
    o.value = o.value.toUpperCase().replace(/([^0-9(),-/])/g, '');
}
$('#tgl_estimasi_penawaran,#tgl_received,#tgl_regis').datetimepicker({
    format: 'DD-MM-YYYY',
    date: moment()
});
//var Date = 
$('#tgl_deadline').datetimepicker({
    format: 'DD-MM-YYYY',
    date: moment()
})
$('#clear').click(function() {
    $('#tgl_deadline').data("DateTimePicker").clear()
})

$('#tgl_deadline1').datetimepicker({
    format: 'DD-MM-YYYY',
    date: moment()
});

$(document).ready(function() {
    table = $('#table-part').dataTable({
        "responsive": false,
        "paging": true,
        "lengthChange": true,
        "searching": true,
        "ordering": true,
        "info": true,
        "processing": true,
        "serverSide": true,
        "pageLength": 10, // Defaults number of rows to display in table
        "order": [],
        "ajax": {
            "url": "<?php echo site_url('EstimasiPenawaran/ajax_list') ?>",
            "type": "POST"
        },
        "columnDefs": [{
            "targets": [0],
            "orderable": false,
        }, ]
    });
});

$(document).ready(function() {
    var table = $('#table-part').DataTable();
    var tgl_estimasi_penawaran = document.formPo.tgl_estimasi_penawaran.value;
    var id_estimasi_penawaran = document.formPo.id_estimasi_penawaran.value;

    $('#table-part tbody').on('click', 'tr', function() {
        var data = table.row(this).data();
        var id_part = data[0];
        var no_part = data[1];
        var nama_part = data[2];
        var satuan = data[3];
        var stok = data[4];
        var harga_baru = data[5];
        var tgl_estimasi_penawaran = document.formPo.tgl_estimasi_penawaran.value;
        var id_estimasi_penawaran = document.formPo.id_estimasi_penawaran.value;
        epTambahPart(no_part);
        document.getElementById("simpan").hidden = false;
        $('#modal_form').modal('hide');
        tampilDetail();
        tampilKeterangan();
    });
});
var MyTable = $('#list-po').dataTable({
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

function selectPart(id_part, no_part, nama_part, satuan, stok, harga_baru) {
    var tgl_estimasi_penawaran = document.formPo.tgl_estimasi_penawaran.value;
    var id_estimasi_penawaran = document.formPo.id_estimasi_penawaran.value;

    epTambahPart(no_part);

    $('#modal_form').modal('hide');

}

/* tambah part: harga ditentukan server (READY = DNP + margin, INDENT = Price List) */
function epTambahPart(no_part) {
    $.post('<?php echo base_url('EstimasiPenawaran/prosesDetailPo'); ?>', {
        id_estimasi_penawaran: document.formPo.id_estimasi_penawaran.value,
        no_part: no_part,
        jenis_harga: $('#jenis_harga').val()
    }, function (o) {
        if (o && o.status === false) Swal.fire({ icon: 'error', title: o.pesan });
        if ($('#ep-disc-cus').is(':checked') || $('#ep-disc-grp').is(':checked')) window.epTerapkanDiskon(true);
        else tampilDetail();
    }, 'json');
}
/* jenis harga Reguler / VOR / Courier: bawaan part baru; bila sudah ada part, tawarkan ganti semua */
$('#jenis_harga').on('change', function () {
    var j = $(this).val(), nama = $(this).find('option:selected').text();
    if (!$('#data-po .ep-jenis').length) return;
    Swal.fire({ icon: 'question', title: 'Ganti semua part ke harga ' + nama + '?', text: 'DNP & harga jual part yang sudah ada dihitung ulang (harga yang diubah manual tetap).', showCancelButton: true, confirmButtonText: 'Ya, ganti semua', cancelButtonText: 'Hanya part baru' })
        .then(function (r) {
            if (!(r.isConfirmed || r.value)) return;
            $.post('<?php echo base_url('EstimasiPenawaran/gantiJenisSemua'); ?>', { id_estimasi_penawaran: document.formPo.id_estimasi_penawaran.value, jenis: j }, function (o) {
                if (o.pesan) Swal.fire({ icon: 'warning', title: 'Sebagian part memakai Reguler', text: o.pesan });
                tampilDetail();
            }, 'json');
        });
});
$(document).on('click', '#ep-simpan-margin', function () {
    $.post('<?php echo base_url('EstimasiPenawaran/simpanMargin'); ?>', { margin: $('#ep-margin').val() }, function (o) {
        Swal.fire({ icon: o.status ? 'success' : 'error', title: o.pesan, timer: o.status ? 1800 : undefined, showConfirmButton: !o.status });
        if (o.status) $('#ep-margin').val(o.margin);
    }, 'json');
});

/* Use On: ikat penawaran ke Service Appointment, data kendaraan terisi otomatis */
$('#modal_appointment').on('show.bs.modal', function () {
    $('#data-appointment').html('<i class="fa fa-spinner fa-spin"></i> Memuat...')
        .load('<?php echo base_url('EstimasiPenawaran/daftarAppointment'); ?>?customer=' + encodeURIComponent($('#id_customer').val() || ''));
});
$(document).on('click', '.pilih-appointment', function () {
    $.getJSON('<?php echo base_url('EstimasiPenawaran/infoAppointment'); ?>', { wo_no: $(this).data('wo') }, function (o) {
        if (!o.status) { Swal.fire({ icon: 'error', title: o.pesan }); return; }
        $('#use_on').val(o.wo_no);
        $.each(['no_reg', 'no_vin', 'sales_design', 'date_received', 'millage', 'engine_no', 'received_by', 'last_km', 'date_of_regis'], function (i, f) { if (o[f]) $('#' + f).val(o[f]); });
        if (o.customer && !$('#id_customer').val()) $('#id_customer').val(o.customer).trigger('change');
        $('#modal_appointment').modal('hide');
    });
});
$('#ep-lepas-use').on('click', function () { $('#use_on').val(''); });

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
    var id_estimasi_penawaran = document.getElementById('id_estimasi_penawaran').value;
    $.ajax({
        type: 'POST',
        url: '<?php echo base_url('EstimasiPenawaran/tampilDetail'); ?>',
        data: 'id_estimasi_penawaran=' + id_estimasi_penawaran,
        success: function(hasil) {
            //MyTable.fnDestroy();
            $('#data-po').html(hasil);
        }
    });
}

function insertNote() {
    var id_estimasi_penawaran = document.getElementById('id_estimasi_penawaran').value;
    $.ajax({
        type: 'POST',
        url: '<?php echo base_url('EstimasiPenawaran/tambahNote'); ?>',
        data: 'id=' + id_estimasi_penawaran,
        success: function(hasil) {
            tampilKeterangan()
        }
    });
}

function tampilKeterangan() {
    var id_estimasi_penawaran = document.getElementById('id_estimasi_penawaran').value;
    $.ajax({
        type: 'POST',
        url: '<?php echo base_url('EstimasiPenawaran/tampilKeterangan'); ?>',
        data: 'id_estimasi_penawaran=' + id_estimasi_penawaran,
        success: function(hasil) {
            tableKeterangan.fnDestroy();
            $('#data-keterangan').html(hasil);
        }
    });
}

/** Form Keterangan */

$('#form-keterangan').submit(function(e) {
    var data = $(this).serialize();
    var id = document.getElementById('id_estimasi_penawaran').value;

    $.ajax({
            method: 'POST',
            url: '<?php echo base_url('EstimasiPenawaran/tambahKeterangan'); ?>',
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
        url: '<?php echo base_url('EstimasiPenawaran/tampilDetailCache'); ?>?id_estimasi_penawaran=' +
            id_estimasi_penawaran,
        data: 'id_estimasi_penawaran=' + id_estimasi_penawaran,
        success: function(hasil) {
            MyTable.fnDestroy();
            $('#data-po-cache').html(hasil);
            refresh();
        }
    });
}
$('#formPo').submit(function(e) {
    var data = $(this).serialize();

    $.ajax({
            method: 'POST',
            url: '<?php echo base_url('EstimasiPenawaran/prosesPo'); ?>',
            data: data
        })
        .done(function(data) {
            var out = jQuery.parseJSON(data);

            if (out.status == 'form') {
                //toastr.error(out.msg);
                $('.msg').html(out.msg);
                Swal.fire({
                    position: 'center',
                    icon: 'error',
                    title: out.msg,
                    showConfirmButton: false,
                    timer: 1500
                })
            } else {
                $('.msg').html(out.msg);
                $('.dataPo').html(out.dataPo);
                //tampilDetail(out.dataPo)
                document.getElementById("formPo"); //reset()	
                $('#tgl_estimasi_penawaran').attr('readonly', 'readonly');
                $('#top').attr('readonly', 'readonly');
                $('#status').attr('readonly', 'readonly');
                $('#supplier').attr('readonly', 'readonly');
                $('#keterangan').attr('readonly', 'readonly');
                $('#ppn').attr('readonly', 'readonly');

                var d = document.getElementById("cetak");
                d.setAttribute('data-id', out.dataPo);
                document.getElementById("cetak").hidden = false;
                document.getElementById("tambah").hidden = false;
                document.getElementById("tambah-part").hidden = true;
                document.getElementById("data-po").hidden = true;
                document.getElementById("simpan").hidden = true;
                tampilDetailCache(out.dataPo);

                Swal.fire({
                    position: 'center',
                    icon: 'success',
                    title: out.msg,
                    showConfirmButton: false,
                    timer: 1500
                })
            }
        })

    e.preventDefault();
});

function cetakPo(datakode) {}


$(document).on("click", ".cetak-po", function() {
    var id = $(this).attr("data-id");
    //var id = document.getElementById('next_proses').value=datakode;
    $.ajax({
            method: "POST",
            url: "<?php echo base_url('EstimasiPenawaran/cetak'); ?>",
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
            url: "<?php echo base_url('EstimasiPenawaran/deleteDetail'); ?>",
            data: "id=" + id
        })
        .done(function(data) {
            var out = jQuery.parseJSON(data);
            if (out.status != 'form') {
                //$('.msg').html(out.msg);
                $('#hapusDetail').modal('hide');
                var id_estimasi_penawaran = document.formPo.id_estimasi_penawaran.value;
                //next(next_proses);
                tampilDetail(id_estimasi_penawaran);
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
            url: "<?php echo base_url('EstimasiPenawaran/deleteKeterangan'); ?>",
            data: "id=" + id
        })
        .done(function(data) {
            var out = jQuery.parseJSON(data);
            if (out.status != 'form') {
                //$('.msg').html(out.msg);
                $('#hapusKeterangan').modal('hide');
                var id_estimasi_penawaran = document.formPo.id_estimasi_penawaran.value;
                //next(next_proses);
                tampilKeterangan(id_estimasi_penawaran);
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

<script>
(function () {
    var SITE = '<?php echo rtrim(site_url(), '/'); ?>/';
    function pesan(ok, t) { if (window.Swal) Swal.fire({ position: 'center', icon: ok ? 'success' : 'error', title: t, showConfirmButton: false, timer: 1600 }); else alert(t); }
    function info() {
        var c = $('#id_customer').val();
        $.post(SITE + 'EstimasiPenawaran/infoDiskon', { id_customer: c }, function (o) {
            if (!o || !o.status) return;
            $('.ep-info-cus').text(o.cus_ada ? '(part ' + o.cus_part + ' · ' + o.cus_periode + ')' : (c ? '(tidak ada diskon aktif)' : ''));
            $('#ep-disc-cus').prop('disabled', !o.cus_ada); if (!o.cus_ada) $('#ep-disc-cus').prop('checked', false);
            $('.ep-info-grp').text('(' + o.grp_aktif + ' group aktif)');
        }, 'json');
    }
    window.epTerapkanDiskon = function (diam) {
        var c = $('#id_customer').val(), id = $('#id_estimasi_penawaran').val();
        if (!diam && !$('#ep-disc-cus').is(':checked') && !$('#ep-disc-grp').is(':checked') && !confirm('Tidak ada diskon dipilih. Hapus diskon otomatis pada semua item?')) return;
        $.post(SITE + 'EstimasiPenawaran/terapkanDiskon', { id_estimasi_penawaran: id, id_customer: c, disc_cus: $('#ep-disc-cus').is(':checked') ? 'Y' : 'N', disc_grp: $('#ep-disc-grp').is(':checked') ? 'Y' : 'N' }, function (o) {
            if (!diam) pesan(o.status, o.pesan); if (typeof tampilDetail === 'function') tampilDetail();
        }, 'json');
    };
    $(document).on('change', '#id_customer', info);
    $(document).on('click', '#ep-terapkan', function () { window.epTerapkanDiskon(false); });
    info();
})();
</script>
