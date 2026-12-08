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
					<div class="modal-content">
						<div class="modal-header text-blue">
							<h5 style="display:block; text-align:center;"><span class="ion-soup-can-outline ion-lg text-blue"></span>&nbsp; Pengeluaran Barang Purchase Order (PO)</h5>
							<button type="button" class="btn btn-success" id="tambah" hidden="hidden" onclick="window.location.reload();" title="Add Data"><i class="fas fa-plus"></i> Data Baru</button>
						</div>
						<div class="modal-body">
							<div class="alert alert-light border small py-2">
								<i class="fas fa-info-circle text-info"></i> Tanggal keluar = tanggal barang dikirim (tercetak di surat jalan). Nomor SJ terisi otomatis dari nomor terakhir dan <b>boleh diubah</b>.
								PO boleh dikirim sebagian; sisanya tetap muncul di daftar PO.
							</div>
							<form id="formpartkeluarPo" name="formpartkeluarPo" method="POST" autocomplete="off">
								<div class="form-group row">
									<label class="col-sm-2 col-form-label">Tanggal Keluar</label>
									<div class="col-sm-4">
										<div class="input-group date" id="reservationdate" data-target-input="nearest">
											<input type="text" name="tgl_keluar" id="tgl_keluar" class="form-control tgl_keluar datetimepicker" data-toggle="datetimepicker" data-target=".tgl_keluar" required>
											<div class="input-group-append" data-toggle="datetimepicker">
												<div class="input-group-text"><i class="fa fa-calendar"></i></div>
											</div>
										</div>
									</div>
									<label class="col-sm-2 col-form-label">No PO</label>
									<div class="col-sm-4">
										<input type="hidden" name="id_po_masuk" id="id_po_masuk">
										<input type="text" name="kode_po" onclick="showPo()" id="kode_po" data-toggle="modal" data-target="#modal_po" class="form-control" placeholder="Klik untuk pilih Purchase Order" readonly style="background:#fff; cursor:pointer" required>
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
										<input type="text" name="no_po_cus" id="no_po_cus" class="form-control" maxlength="100" placeholder="No PO customer (tercetak di SJ)">
									</div>
								</div>
								<div class="form-group row">
									<label class="col-sm-2 col-form-label">Customer</label>
									<div class="col-sm-4">
										<input type="text" name="nama_cus" id="nama_cus" class="form-control" placeholder="Customer" readonly>
										<input type="hidden" name="kode_cus" id="kode_cus">
									</div>
									<label class="col-sm-2 col-form-label">Alamat</label>
									<div class="col-sm-4">
										<input type="text" name="alamat" id="alamat" class="form-control" maxlength="250" placeholder="Alamat kirim">
									</div>
								</div>
								<div class="form-group row">
									<label class="col-sm-2 col-form-label">Delivery Via</label>
									<div class="col-sm-4">
										<input type="text" name="kirim_via" id="kirim_via" class="form-control" maxlength="50" placeholder="Ekspedisi / diambil sendiri">
									</div>
									<label class="col-sm-2 col-form-label">Contact Person</label>
									<div class="col-sm-2">
										<input type="text" name="kontak" id="kontak" class="form-control" maxlength="50" placeholder="Nama">
									</div>
									<div class="col-sm-2">
										<input type="text" name="telp" id="telp" class="form-control" maxlength="30" placeholder="Telp">
									</div>
								</div>
								<div class="form-group row">
									<label class="col-sm-2 col-form-label">Keterangan</label>
									<div class="col-sm-10">
										<input type="text" name="keterangan" id="keterangan" class="form-control" maxlength="250" placeholder="Keterangan">
									</div>
								</div>

								<div id="data_po_detail"></div>

								<div class="modal-footer center-content-between">
									<button class="btn btn-primary" id="simpan" name="simpan" type="submit"><span class="fa fa-save"></span> Simpan</button>
									<button type="button" class="btn bg-gradient-info cetak-keluar" id="cetak" hidden="hidden" data-id="" title="Cetak"><i class="fas fa-print"></i> Surat Jalan</button>
									<button type="button" class="btn bg-gradient-indigo cetak-bon-keluar" id="cetakBon" hidden="hidden" data-id="" title="Cetak Bon"><i class="fas fa-print"></i> Bon</button>
								</div>
							</form>
						</div>
					</div>
					<div id="modal-po-bon"></div>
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
	</div>
</section>
<script type="text/javascript">
	$('#tgl_keluar').datetimepicker({
		format: 'DD-MM-YYYY',
		date: moment()
	});
	var MyTable = $('#list-masuk').dataTable();
	var sedangSimpan = false;

	function refresh() {}

	/* ---------- nomor surat jalan ---------- */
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

	function showPart(id_po_masuk, kode_po, nama_cus, kode_cus, kode_pesan, keterangan) {
		$.get('<?php echo base_url('PartKeluarPo/cari_barang'); ?>', { id_po_masuk: id_po_masuk }, function (hasil) {
			$('#data_po_detail').html(hasil);
			$('#id_po_masuk').val(id_po_masuk);
			$('#kode_po').val(kode_po);
			$('#nama_cus').val(nama_cus);
			$('#kode_cus').val(kode_cus);
			$('#no_po_cus').val(kode_pesan || kode_po);
			$('#keterangan').val(keterangan);
			$('#modal_po').modal('hide');
		});
		$.getJSON('<?php echo base_url('PartKeluarPo/infoCustomer'); ?>', { kode_cus: kode_cus }, function (o) {
			$('#alamat').val(o.alamat);
			$('#telp').val(o.telp);
		});
	}

	function showPo() {
		$.get('<?php echo base_url('PartKeluarPo/showPo'); ?>', function (data) {
			$('#data-po').html(data);
		});
	}

	$('#formpartkeluarPo').on('keypress', 'input', function (e) { if (e.keyCode === 13) e.preventDefault(); });
	$('#formpartkeluarPo').submit(function (e) {
		e.preventDefault();
		if (sedangSimpan) return;
		sedangSimpan = true;
		$('#simpan').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
		$.ajax({ method: 'POST', url: '<?php echo base_url('PartKeluarPo/prosesPartkeluar'); ?>', data: $(this).serialize(), dataType: 'json' })
			.done(function (out) {
				if (out.status == 'form') {
					Swal.fire({ icon: 'error', title: 'Belum bisa disimpan', html: out.msg });
					return;
				}
				$.get('<?php echo base_url('PartKeluarPo/tampilKeluar'); ?>', { kode_keluar: out.dataPo }, function (h) { $('#data_po_detail').html(h); });
				$('#tambah').prop('hidden', false);
				$('#simpan').prop('hidden', true);
				$('#cetak, #cetakBon').attr('data-id', out.dataPo).prop('hidden', false);
				$('#formpartkeluarPo input').attr('readonly', 'readonly');
				$('#kode_po').removeAttr('onclick data-toggle');
				$('#btn-saran-sj').prop('disabled', true);
				Swal.fire({ position: 'center', icon: 'success', title: 'Tersimpan. No SJ ' + out.no_sj, showConfirmButton: false, timer: 1500 });
			})
			.fail(function (x) {
				Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: 'Server error (' + x.status + '). Data belum tersimpan, silakan coba lagi.' });
			})
			.always(function () {
				sedangSimpan = false;
				$('#simpan').prop('disabled', false).html('<span class="fa fa-save"></span> Simpan');
			});
	});

	$(document).on("click", ".cetak-bon-keluar", function () {
		$.post("<?php echo base_url('PartKeluarPo/cetak_bon'); ?>", { id: $(this).attr('data-id') }, function (data) {
			$('#modal-po-bon').html(data);
			$('#cetak-bon-keluar').modal('show');
		});
	});

	$(document).on("click", ".cetak-keluar", function () {
		$.post("<?php echo base_url('PartKeluarPo/cetak'); ?>", { id: $(this).attr('data-id') }, function (data) {
			$('#modal-keluar').html(data);
			$('#cetak-keluar').modal('show');
		});
	});
</script>
