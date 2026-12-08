<style>
	.table.DataTable {
		font-family: Verdana, Geneva, Tahoma, sans-serif;
		font-size: 12px;
	}

	table.dataTable td {
		padding-bottom: 5px;
	}
</style>
<section class="content">
	<div class="container-fluid">
		<div class="row">
			<div class="col-md-12">
				<div class="card card-default">
					<!-- /.card-header -->
					<div class="modal-content">
						<div class="modal-header text-blue">

							<h5 style="display:block; text-align:center;"><span
									class="ion-soup-can-outline ion-lg text-blue"></span>&nbsp; Pengeluaran Barang WO
							</h5>
							<button type="button" class="btn btn-success" id="tambah" hidden="hidden"
								onclick="window.location.reload();" title="Add Data"><i class="fas fa-plus"></i> Data
								Baru</button>
						</div>
						<div class="modal-body">
							<form id="formpartkeluar" name="formpartkeluar" method="POST">
								<div class="form-group row">
									<label class="col-sm-2 col-form-label">Tanggal</label>
									<div class="col-sm-4">
										<div class="input-group date" id="reservationdate" data-target-input="nearest">

											<input type="text" name="tgl_keluar" id="tgl_keluar"
												class="form-control tgl_keluar datetimepicker" data-toggle="datetimepicker"
												data-target=".tgl_keluar" data-format="yyy-mm-dd" required>

											<div class="input-group-append" data-toggle="datetimepicker">
												<div class="input-group-text"><i class="fa fa-calendar"></i>
												</div>
											</div>
										</div>
									</div>
									<label class="col-sm-2 col-form-label">No WO</label>
									<div class="col-sm-4">
										<input type="text" id="wo_no" name="wo_no" class="form-control"
											onclick="showWo()" data-toggle="modal" data-target="#modal_po" placeholder="Daftar WO"
											required></input>
									</div>
								</div>
								<div class="form-group row">
									<label class="col-sm-2 col-form-label">No Surat Jalan</label>
									<div class="col-sm-4">
										<div class="input-group">
											<input type="text" name="no_sj" id="no_sj" class="form-control" maxlength="50" value="<?php echo html_escape($saranSj); ?>" placeholder="DO/SP/TOP/26/0001" required>
											<div class="input-group-append">
												<button type="button" class="btn btn-outline-secondary" id="btn-saran-sj" title="Isi nomor berikutnya"><i class="fas fa-sync-alt"></i></button>
											</div>
										</div>
										<small class="text-muted" id="info-sj"></small>
									</div>
									<label class="col-sm-2 col-form-label">Purchase Order No.</label>
									<div class="col-sm-4">
										<input type="text" name="no_po_cus" id="no_po_cus" class="form-control" maxlength="100" placeholder="Terisi otomatis dari WO, boleh diubah">
									</div>
								</div>
								<div class="form-group row">
									<label class="col-sm-2 col-form-label">Customer</label>
									<div class="col-sm-4">
										<input type="text" id="nama_cus_wo" class="form-control" placeholder="Customer WO" readonly>
									</div>
									<label class="col-sm-2 col-form-label">Delivery Via</label>
									<div class="col-sm-4">
										<input type="text" name="kirim_via" id="kirim_via" class="form-control" maxlength="50" placeholder="Ekspedisi / diambil sendiri">
									</div>
								</div>
								<div class="form-group row">
									<label class="col-sm-2 col-form-label">Contact Person</label>
									<div class="col-sm-2">
										<input type="text" name="kontak" id="kontak" class="form-control" maxlength="50" placeholder="Nama">
									</div>
									<div class="col-sm-2">
										<input type="text" name="telp" id="telp" class="form-control" maxlength="30" placeholder="Telp">
									</div>
								</div>
								<div class="form-group row">
									<label class="col-sm-2 col-form-label">Petugas</label>
									<div class="col-sm-1">
										<input type="text" name="nik" id="nik" class="form-control" placeholder="Surat Jalan Barang">
									</div>
									<div class="col-sm-3">
										<input type="text" name="petugas" id="petugas" class="form-control" placeholder="Surat Jalan Barang">
									</div>
									<label class="col-sm-2 col-form-label">Part Request No</label>
									<div class="col-sm-4">
										<input type="text" name="kode_pr" id="kode_pr" class="form-control" placeholder="Kode Part Request">
									</div>
								</div>

								<div id="data_po_detail"></div>

								<input type="hidden" name="status" id="status" class="form-control">
								<input type="hidden" name="kode_keluar" id="kode_keluar" class="form-control">
								<input type="hidden" name="pengguna" id="pengguna"
									value="<?php echo $this->session->userdata['full_name']; ?>" class="form-control">


								<div class="modal-footer center-content-between">
									<button class="btn btn-primary" id="simpan" name="simpan" type="submit"><span
											class="fa fa-save"></span> Simpan</button>
									<button type="button" class="btn btn-success cetak-keluar" hidden="hidden" id="cetak"
										data-id="" title="Cetak Surat Jalan"><i class="fas fa-print"></i> &nbsp;Surat Jalan </button>
								</div>
							</form>
						</div>
					</div>
					<div id="modal-keluar"></div>
				</div>
			</div>
			<div class="modal fade" id="modal_po" role="dialog">
				<div class="modal-dialog modal-lg">
					<div class="modal-content">
						<div class="modal-body form">
							<div class="card card-first card-outline">
								<div class="card-body">
									<div class="table-responsive">
										<div id="data-po"></div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

</section><!-- /.modal-content -->
<script type="text/javascript">
	$('#date1,#tgl_keluar,#tgl_akhir').datetimepicker({
		format: 'DD-MM-YYYY',
		date: moment()
	});
	var MyTable = $('#list-masuk,#list-po,#table-part').dataTable({
		"responsive": false,
		"paging": true,
		"lengthChange": true,
		"searching": true,
		"ordering": true,
		"info": true
	});

	function refresh() {
		MyTable = $('#list-masuk,#list-po,#table-part').dataTable();
	}

	function PO() {
		document.getElementById("fndisc").hidden = false;
		document.getElementById("fndisc2").hidden = true;
		$('#no_po').attr('required', 'required');
	}

	function nonPO() {
		document.getElementById("fndisc").hidden = true;
		document.getElementById("fndisc2").hidden = false;
	}

	function showPart(wo_no, nik, petugas, kode_pr) {
		//var no_po = document.getElementById("no_po").value;
		//var no_po=document.getElementById("showPart");
		$.ajax({
			type: 'GET',
			url: '<?php echo base_url('PartKeluarWo/cari_barang'); ?>',
			data: 'wo_no=' + wo_no,
			success: function(hasil) {
				//MyTable.fnDestroy();//refresh();
				//$('#data_po').html(hasil);
				$('#data_po_detail').html(hasil);
				$('[name = "wo_no"]').val(wo_no);
				$('[name = "nik"]').val(nik);
				$('[name = "petugas"]').val(petugas);
				$('[name = "kode_pr"]').val(kode_pr);
				$('#modal_po').modal('hide');
			}
		});
		$.getJSON('<?php echo base_url('PartKeluarWo/infoWo'); ?>', { wo_no: wo_no }, function (o) {
			$('#nama_cus_wo').val(o.nama_cus);
			$('#no_po_cus').val(o.po_no);
			if (o.telp) $('#telp').val(o.telp);
		});
	}

	$('#btn-saran-sj').on('click', function () {
		$.getJSON('<?php echo site_url('GudangBantu/saranSj'); ?>', { tgl: $('#tgl_keluar').val() }, function (o) { $('#no_sj').val(o.no_sj).trigger('change'); });
	});
	$('#no_sj').on('change', function () {
		var v = $.trim(this.value);
		if (!v) { $('#info-sj').text(''); return; }
		$.post('<?php echo site_url('GudangBantu/cekSj'); ?>', { no_sj: v }, function (o) {
			$('#info-sj').toggleClass('text-danger', !o.status).toggleClass('text-success', o.status).text(o.status ? 'Nomor tersedia' : o.pesan);
		}, 'json');
	}).trigger('change');

	function showPo1() {
		$.ajax({
			type: 'GET',
			url: '<?php echo base_url('Part_masuk/showPo'); ?>',
			//data: 'id_po=' + id_po,
			success: function(hasil) {
				MyTable.fnDestroy(); //refresh();
				//$('#data_po').html(hasil);
				$('#data_po').html(hasil);
				//$('#modal_po').modal('hide');
			}
		});
	}

	function showWo() {
		//var tgl_po = document.getElementById("tgl_po").value;
		$.get('<?php echo base_url('PartKeluarWo/showWo'); ?>',
			function(data) {
				// success: function (data) {
				MyTable.fnDestroy(); //refresh();
				$('#data-po').html(data);
			})
	}

	function selectPart(no_part, nama_part, hrg_awal, stok_awal, stok_jkt, stok_cbt, stok_sby, jumlah, supplier) {

		$('[name = "no_part"]').val(no_part);
		$('[name = "nama_part"]').val(nama_part);
		$('[name = "hrg_awal"]').val(hrg_awal);
		$('[name = "jumlah"]').val(jumlah);
		$('[name = "supplier"]').val(supplier);
		$('[name = "stok_awal"]').val(stok_awal);
		$('[name = "stok_jkt"]').val(stok_jkt);
		$('[name = "stok_cbt"]').val(stok_cbt);
		$('[name = "stok_sby"]').val(stok_sby);


		$('#modal_form').modal('hide');
	}

	function tampilDetail(dataPo) {
		//var out = jQuery.parseJSON(data);
		var id_po = document.getElementById('id_masuk').value = dataPo;
		$.ajax({
			type: 'GET',
			url: '<?php echo base_url('Part_masuk/tampilDetail'); ?>?id_po=' + id_po,
			data: 'id_po=' + id_po,
			success: function(hasil) {
				MyTable.fnDestroy();
				$('#data-masuk').html(hasil);
				refresh();
			}
		});
	}
	var sedangSimpan = false;
	$('#formpartkeluar').on('keypress', 'input', function (e) { if (e.keyCode === 13) e.preventDefault(); });
	$('#formpartkeluar').submit(function (e) {
		e.preventDefault();
		if (sedangSimpan) return;
		sedangSimpan = true;
		$('#simpan').prop('disabled', true);
		$.ajax({ method: 'POST', url: '<?php echo base_url('PartKeluarWo/prosesPartkeluar'); ?>', data: $(this).serialize(), dataType: 'json' })
			.done(function (out) {
				if (out.status == 'form') {
					Swal.fire({ icon: 'error', title: 'Belum bisa disimpan', html: out.msg });
					return;
				}
				$('#cetak').attr('data-id', out.dataPo).prop('hidden', false);
				$('#tambah').prop('hidden', false);
				$('#simpan').prop('hidden', true);
				$('#formpartkeluar input').attr('readonly', 'readonly');
				$('#wo_no').removeAttr('onclick data-toggle');
				$('#btn-saran-sj').prop('disabled', true);
				Swal.fire({ position: 'center', icon: 'success', title: 'Tersimpan. No SJ ' + out.no_sj, showConfirmButton: false, timer: 1500 });
			})
			.fail(function (x) {
				Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: 'Server error (' + x.status + '). Data belum tersimpan, silakan coba lagi.' });
			})
			.always(function () { sedangSimpan = false; $('#simpan').prop('disabled', false); });
	});


	function cetakPart(datakode) {}


	$(document).on("click", ".cetak-keluar", function() {
		var id = $(this).attr("data-id");
		//var id = document.getElementById('next_proses').value=datakode;
		$.ajax({
				method: "POST",
				url: "<?php echo base_url('PartKeluarWo/cetak'); ?>",
				data: "id=" + id
			})
			.done(function(data) {
				$('#modal-keluar').html(data);
				$('#cetak-keluar').modal('show');
			})
	})
</script>