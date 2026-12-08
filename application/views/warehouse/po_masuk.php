
<?php if (!empty($dataPart)) {
	foreach ($dataPart as $part) {
	}
} ?>
<section class="content">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card card-default">
                    <!-- /.card-header -->
                    <div class="modal-content">
                        <div class="modal-header text-blue">

                            <h5 style="display:block; text-align:center;"><span
                                    class="ion-soup-can-outline ion-lg text-blue"></span>&nbsp; Purchase Order Masuk</h5>
                            <button type="button" class="btn btn-success" id="tambah" hidden="hidden"
                                onclick="window.location.reload();" title="Add Data"><i class="fas fa-plus"></i> PO
                                BARU</button>
                        </div>
                        <div class="modal-body">

                            <form id="formPo" name="formPo" method="POST">
                                <div class="form-group row">
                                    <label class="col-sm-2 col-form-label">Tanggal</label>
                                    <div class="col-sm-4">
                                        <div class="input-group date" id="reservationdate" data-target-input="nearest">

                                            <input type="text" name="tgl_po_masuk" id="tgl_po_masuk" value=""
                                                class="form-control tgl_po_masuk datetimepicker" data-toggle="datetimepicker"
                                                data-target=".tgl_po_masuk" data-format="yyy-mm-dd" required>

                                            <div class="input-group-append" data-toggle="datetimepicker">
                                                <div class="input-group-text"><i class="fa fa-calendar"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <label class="col-sm-1 col-form-label">No Order</label>
                                    <div class="col-sm-4">
                                        <input type="text" name="no_order" id="no_order" value=""
                                            class="form-control" placeholder="No Pesanan">
                                    </div>
                                    </div>
                                    <div class="form-group row">
                                    <label class="col-sm-2 col-form-label">Customer</label>
                                    <div class="col-sm-4">
                                        <select name="customer" id="customer" class="form-control">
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
                                    <label class="col-sm-1 col-form-label">Keterangan</label>
                                    <div class="col-sm-4">
                                        <input type="text" name="keterangan" id="keterangan" value=""
                                            class="form-control" placeholder="Keterangan">
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label for="Nama Konsumen" class="col-sm-2 col-form-label"></label>
                                    <div class="col-sm-4">

                                    </div>
                                </div>
                                <?php
						$date = date("y-m");
						$ci_kons = get_instance();
						$query = "SELECT max(id_po_masuk) AS maxKode FROM tbl_wh_po_masuk WHERE id_po_masuk LIKE '%$date%'";
						$hasil = $ci_kons->db->query($query)->row_array();
						$noOrder = $hasil['maxKode'];
						$noUrut = (int)substr($noOrder, 5, 4);
						$noUrut++;
						$tahun = substr($date, 0, 2);
						$bulan = substr($date, 3, 2);
						$kode_po  = $tahun.'-'.$bulan.sprintf("%04s", $noUrut);
						?>
                                <input type="hidden" name="id_po_masuk" id="id_po_masuk" value="<?php echo $kode_po ?>"
                                    class="form-control">
                                <input type="hidden" name="kode_ref" id="kode_ref" class="form-control">
                                <input type="hidden" name="user" id="user"
                                    value="<?php echo $this->session->userdata['full_name']; ?>" class="form-control">
                                <div class="modal-footer right-content-between">
                                    <button class="btn btn-primary" id="simpan" type="submit"><span
                                            class="fa fa-save"></span> Simpan Data</button>
                                    <button type="button" class="btn btn-info cetak-po" id="cetak" hidden="hidden"
                                        data-id="" title="Add Data"><i class="fas fa-print"></i> Cetak PO Masuk</button>
                                </div>
                            </form>
                        </div>
                        <div class="card-body">
                            <div id="modal-po"></div>
                            <div id="data-po"></div>
                            <div id="data-po-cache"></div>
                            <button type="button" class="btn btn-xl bg-gradient-success" id="tambah-part" onclick="panggilPart()"
                                title="Add Part" data-toggle="modal" data-target="#modal_form"><i
                                    class="fas fa-plus"></i> Tambah Barang PO</button>
                            <button type="button" class="btn btn-xl btn-info" id="ambil-penawaran" data-toggle="modal" data-target="#modal_penawaran"
                                title="Isi part, qty & harga dari estimasi penawaran"><i class="fas fa-file-import"></i> Ambil dari Penawaran</button>
                            <div class="small text-muted mt-1">Harga otomatis: part READY = DNP + margin, INDENT = Price List. Klik kolom Harga untuk menyesuaikan dengan harga di PO customer.</div>
                            <div class="modal fade" id="modal_penawaran" role="dialog">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header"><h5 class="modal-title">Pilih Estimasi Penawaran</h5>
                                            <button type="button" class="close" data-dismiss="modal">&times;</button></div>
                                        <div class="modal-body"><div id="data-penawaran"></div></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal fade" id="modal_form" role="dialog">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-body form">
                                    <div class="card card-first card-outline">
                                        <div class="card-body">
                                            <div class="table-responsive">
                                                <table width="100%" class="table no-wrap table-hover nowrap"
                                                    id="table-part">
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
                    </div>
                </div>
            </div>
</section>
<?php show_my_confirm('hapusDetail', 'hapus-detail', 'Hapus Data PO Ini?', 'Ya, Hapus Data Ini', 'Batal Hapus data'); ?>

</section><!-- /.modal-content -->
<script type="text/javascript">
function fn(o) {
    o.value = o.value.toUpperCase().replace(/([^0-9(),-/])/g, '');
}
$('#tgl_po_masuk,#tgl_awal,#tgl_akhir').datetimepicker({
    format: 'DD-MM-YYYY',
    date: moment()
});

	$('#modal_form').on('hidden.bs.modal', function() {
		if ($.fn.DataTable.isDataTable('#table-part')) {
			$('#table-part').DataTable().destroy();
			$('#table-part tbody').empty();
		}
	});
    function panggilPart() {
		//datatables
		table = $("#table-part").DataTable({

			"responsive": true,
			"paging": true,
			"lengthChange": true,
			"searching": true,
			"ordering": true,
			"info": true,
			"processing": true,
			"serverSide": true,
			"pageLength": 5,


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
				"url": "<?php echo site_url('PoMasuk/ajax_list') ?>",
				"type": "POST"
			},
			"columnDefs": [{
				"targets": [0], //first column / numbering column
				"orderable": false,
			}, ],

		})
	}

    $('#table-part tbody').on('click', 'tr', function () {
    var table = $('#table-part').DataTable();
		var tgl_po_masuk = document.formPo.tgl_po_masuk.value;
		var id_po_masuk = document.formPo.id_po_masuk.value;
        var data = table.row( this ).data();
		var id_part = data[0];
		var no_part		= data[1];
		var nama_part	= data[2];
		var satuan		= data[3];
		var stok		= data[4];
		var harga_baru	= data[5];
		var tgl_po_masuk = document.formPo.tgl_po_masuk.value;
		var id_po_masuk = document.formPo.id_po_masuk.value;
				pmTambahPart(no_part);
			//tampilDetail();
		$('#modal_form').modal('hide');
			tampilDetail();
    });
var MyTable = $('#list-po').dataTable({
    "responsive": true,
    "paging": true,
    "lengthChange": true,
    "searching": true,
    "ordering": true,
    "info": true
});

function selectPart(id_part, no_part, nama_part, satuan, stok, harga_baru) {
    var tgl_po_masuk = document.formPo.tgl_po_masuk.value;
    var id_po_masuk = document.formPo.id_po_masuk.value;

    pmTambahPart(no_part);

	tampilDetail(id_po_masuk);

    $('#modal_form').modal('hide');

}

function pmTambahPart(no_part) {
    $.post('<?php echo base_url('PoMasuk/prosesDetailPo'); ?>', { id_po_masuk: document.formPo.id_po_masuk.value, no_part: no_part }, function (o) {
        if (o && o.status === false) Swal.fire({ icon: 'error', title: o.pesan });
        tampilDetail();
    }, 'json');
}
$('#modal_penawaran').on('show.bs.modal', function () {
    $('#data-penawaran').html('<i class="fa fa-spinner fa-spin"></i> Memuat...').load('<?php echo site_url('GudangBantu/daftarPenawaran'); ?>');
});
$(document).on('click', '.pilih-penawaran', function () {
    $.post('<?php echo base_url('PoMasuk/ambilPenawaran'); ?>', { id_po_masuk: document.formPo.id_po_masuk.value, id_penawaran: $(this).data('id') }, function (o) {
        if (o.customer && !$('#customer').val()) $('#customer').val(o.customer).trigger('change');
        if (o.no_penawaran && !$('#keterangan').val()) $('#keterangan').val('Penawaran ' + o.no_penawaran);
        $('#modal_penawaran').modal('hide');
        if (o.pesan) Swal.fire({ icon: o.status ? 'warning' : 'error', title: o.pesan });
        tampilDetail();
    }, 'json');
});

function next(dataPo, dataRef) {
    document.getElementById('id_po_masuk').value = dataPo;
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
    //var id_po_masuk = document.getElementById('id_po_masuk').value = dataPo;
    var id_po_masuk = document.getElementById('id_po_masuk').value;
    $.ajax({
        type: 'POST',
        url: '<?php echo base_url('PoMasuk/tampilDetail'); ?>',
        data: 'id_po_masuk=' + id_po_masuk,
        success: function(hasil) {
            //MyTable.fnDestroy();
            $('#data-po').html(hasil);
        }
    });
}

function tampilDetailCache(dataPo) {
    //var out = jQuery.parseJSON(data);
    var id_po_masuk = document.getElementById('id_po_masuk').value = dataPo;
    $.ajax({
        type: 'GET',
        url: '<?php echo base_url('PoMasuk/tampilDetailCache'); ?>?id_po_masuk=' + id_po_masuk,
        data: 'id_po_masuk=' + id_po_masuk,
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
            url: '<?php echo base_url('PoMasuk/prosesPo'); ?>',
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
                $('#tgl_po_masuk').attr('readonly', 'readonly');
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
            url: "<?php echo base_url('PoMasuk/cetak'); ?>",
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
            url: "<?php echo base_url('PoMasuk/deleteDetail'); ?>",
            data: "id=" + id
        })
        .done(function(data) {
            var out = jQuery.parseJSON(data);
            if (out.status != 'form') {
                //$('.msg').html(out.msg);
                $('#hapusDetail').modal('hide');
                var id_po_masuk = document.formPo.id_po_masuk.value;
                //next(next_proses);
                tampilDetail(id_po_masuk);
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