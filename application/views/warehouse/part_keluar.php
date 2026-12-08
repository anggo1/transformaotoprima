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
							<h5 style="display:block; text-align:center;"><span class="ion-soup-can-outline ion-lg text-blue"></span>&nbsp; Barang Keluar Non PO</h5>
							<button type="button" class="btn btn-success" id="tambah" hidden="hidden" onclick="window.location.reload();" title="Add Data"><i class="fas fa-plus"></i> Data Baru</button>
						</div>
						<div class="modal-body">
							<div class="alert alert-light border small py-2">
								<i class="fas fa-info-circle text-info"></i> Untuk part yang tidak ada PO dan tidak ikut WO. Klik <b>Pilih Penawaran</b> untuk mengambil part dari estimasi penawaran
								(lampiran surat jalan), atau tambah part satu per satu. Nomor SJ terisi otomatis dari nomor terakhir dan <b>boleh diubah</b>.
							</div>
							<form id="formKeluar" name="formKeluar" method="POST" autocomplete="off">
								<input type="hidden" name="id_keluar" id="id_keluar" value="<?php echo html_escape($idKeluar); ?>">
								<input type="hidden" name="id_penawaran" id="id_penawaran" value="">
								<div class="form-group row">
									<label class="col-sm-2 col-form-label">Tanggal Keluar</label>
									<div class="col-sm-4">
										<div class="input-group date" id="reservationdate" data-target-input="nearest">
											<input type="text" name="tgl_keluar" id="tgl_keluar" value="" class="form-control tgl_keluar datetimepicker" data-toggle="datetimepicker" data-target=".tgl_keluar" required>
											<div class="input-group-append" data-toggle="datetimepicker">
												<div class="input-group-text"><i class="fa fa-calendar"></i></div>
											</div>
										</div>
									</div>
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
								</div>
								<div class="form-group row">
									<label class="col-sm-2 col-form-label">No Penawaran</label>
									<div class="col-sm-4">
										<div class="input-group">
											<input type="text" id="no_penawaran" class="form-control" placeholder="Pilih estimasi penawaran" readonly>
											<div class="input-group-append">
												<button type="button" class="btn btn-info" id="btn-pilih-penawaran" data-toggle="modal" data-target="#modal_penawaran"><i class="fas fa-search"></i> Pilih Penawaran</button>
											</div>
										</div>
									</div>
									<label class="col-sm-2 col-form-label">Tujuan / Customer</label>
									<div class="col-sm-4">
										<input type="text" name="tujuan" id="tujuan" class="form-control" maxlength="150" placeholder="Delivery To" required>
									</div>
								</div>
								<div class="form-group row">
									<label class="col-sm-2 col-form-label">Purchase Order No.</label>
									<div class="col-sm-4">
										<input type="text" name="no_po_cus" id="no_po_cus" class="form-control" maxlength="100" placeholder="Terisi nomor penawaran, boleh diubah">
									</div>
									<label class="col-sm-2 col-form-label">Alamat</label>
									<div class="col-sm-4">
										<input type="text" name="alamat" id="alamat" class="form-control" maxlength="250" placeholder="Alamat Tujuan">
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
									<label class="col-sm-2 col-form-label">Faktur</label>
									<div class="col-sm-4">
										<input type="text" name="faktur" id="faktur" class="form-control" maxlength="50" placeholder="No Faktur">
									</div>
									<label class="col-sm-2 col-form-label">Ket Keluar</label>
									<div class="col-sm-4">
										<input type="text" name="ket_surat" id="ket_surat" class="form-control" maxlength="250" placeholder="Keterangan Keluar">
									</div>
								</div>
								<div class="form-group row">
									<label class="col-sm-2 col-form-label">Kategori</label>
									<div class="col-sm-4">
										<select name="divisi" id="divisi" class="form-control">
											<option value="">Pilih Kategori...</option>
											<?php foreach ($dataKategori as $kt) { ?>
												<option value="<?php echo html_escape($kt->id_kategori . '|' . $kt->kategori); ?>"><?php echo html_escape($kt->kategori); ?></option>
											<?php } ?>
										</select>
									</div>
								</div>
								<div id="data-keluar"></div>
								<div id="data-keluar-cache"></div>
								<div class="modal-footer justify-content-between">
									<button type="button" class="btn btn-xl btn-success" id="tambahBarang" title="Add Part" data-toggle="modal" onclick="panggilPart()" data-target="#modal_form"><i class="fas fa-plus"></i> Tambah Barang</button>
									<div>
										<button class="btn btn-primary" id="simpan" type="submit"><span class="fa fa-save"></span> Simpan</button>
										<button type="button" class="btn bg-gradient-info cetak-keluar" id="cetak" hidden="hidden" data-id="" title="Cetak"><i class="fas fa-print"></i> Surat Jalan</button>
										<button type="button" class="btn bg-gradient-indigo cetak-bon-keluar" id="cetakBon" hidden="hidden" title="Cetak Bon"><i class="fas fa-print"></i> Bon</button>
									</div>
								</div>
							</form>
						</div>
					</div>
					<div id="modal-keluar"></div>
					<div id="modal-pk-bon"></div>
				</div>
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
												</tr>
											</thead>
											<tbody></tbody>
										</table>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="modal fade" id="modal_penawaran" role="dialog">
				<div class="modal-dialog modal-xl">
					<div class="modal-content">
						<div class="modal-header"><h5 class="modal-title">Pilih Estimasi Penawaran</h5>
							<button type="button" class="close" data-dismiss="modal">&times;</button></div>
						<div class="modal-body"><div id="data-penawaran"><i class="fa fa-spinner fa-spin"></i> Memuat...</div></div>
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
	var MyTable = $('#list-keluar').dataTable();
	var table;
	var sedangSimpan = false;

	function refresh() {}

	function pesan(ok, t) {
		Swal.fire({ position: 'center', icon: ok ? 'success' : 'error', title: t, showConfirmButton: !ok, timer: ok ? 1500 : undefined });
	}

	function idKeluar() { return document.getElementById('id_keluar').value; }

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
	});

	/* ---------- pilih penawaran ---------- */
	$('#modal_penawaran').on('show.bs.modal', function () {
		$('#data-penawaran').html('<i class="fa fa-spinner fa-spin"></i> Memuat...').load('<?php echo site_url('GudangBantu/daftarPenawaran'); ?>');
	});
	$(document).on('click', '.pilih-penawaran', function () {
		var id = $(this).data('id');
		var lanjut = function () {
			$.post('<?php echo site_url('Part_keluar/ambilPenawaran'); ?>', { id_keluar: idKeluar(), id_penawaran: id, tgl_keluar: $('#tgl_keluar').val() }, function (o) {
				if (!o.status) { pesan(false, o.pesan); return; }
				$('#id_penawaran').val(o.id_penawaran);
				$('#no_penawaran').val(o.no_penawaran);
				$('#no_po_cus').val(o.no_penawaran);
				$('#tujuan').val(o.nama_cus);
				$('#alamat').val($.trim(o.alamat + (o.kota && o.alamat.toUpperCase().indexOf(o.kota.toUpperCase()) < 0 ? ' ' + o.kota : '')));
				if (o.telp) $('#telp').val(o.telp);
				$('#modal_penawaran').modal('hide');
				tampilDetail();
				if (o.pesan) Swal.fire({ icon: 'warning', title: 'Sebagian part tidak bisa diambil', text: o.pesan });
			}, 'json');
		};
		if ($('#listpomasuk .qty-keluar').length) {
			Swal.fire({ icon: 'question', title: 'Ganti daftar part?', text: 'Part yang sudah ada di daftar akan diganti dengan part dari penawaran.', showCancelButton: true, confirmButtonText: 'Ya, ganti', cancelButtonText: 'Batal' })
				.then(function (r) { if (r.isConfirmed || r.value) lanjut(); });
		} else lanjut();
	});

	/* ---------- tambah part manual ---------- */
	function panggilPart() {
		if ($.fn.DataTable.isDataTable('#table-part')) return;
		table = $("#table-part").DataTable({
			"responsive": true,
			"processing": true,
			"serverSide": true,
			"pageLength": 5,
			"language": { processing: '<i class="fa fa-spinner fa-spin fa-3x"></i>' },
			"order": [],
			"ajax": { "url": "<?php echo site_url('Part_keluar/ajax_list') ?>", "type": "POST" },
			"columnDefs": [{ "targets": [0], "orderable": false }],
		});
	}
	$('#table-part tbody').on('click', 'tr', function () {
		var data = table.row(this).data();
		if (!data) return;
		$.post('<?php echo base_url('Part_keluar/prosesDetailInput'); ?>', { id_keluar: idKeluar(), no_part: data[1], tgl_keluar: $('#tgl_keluar').val() }, function (o) {
			if (!o.status) pesan(false, o.pesan);
			tampilDetail();
		}, 'json');
		$('#modal_form').modal('hide');
	});

	function tampilDetail() {
		$.get('<?php echo base_url('Part_keluar/tampilDetail'); ?>', { id_keluar: idKeluar() }, function (hasil) {
			$('#data-keluar').html(hasil);
		});
	}

	function tampilDetailCache(id_keluar) {
		$.get('<?php echo base_url('Part_keluar/tampilDetailCache'); ?>', { id_keluar: id_keluar }, function (hasil) {
			$('#data-keluar-cache').html(hasil);
		});
	}

	/* ---------- simpan ---------- */
	$('#formKeluar').on('keypress', 'input', function (e) { if (e.keyCode === 13 && !$(this).is('[name="qty_keluar[]"]')) e.preventDefault(); });
	$('#formKeluar').submit(function (e) {
		e.preventDefault();
		if (sedangSimpan) return;
		sedangSimpan = true;
		$('#simpan').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
		$.ajax({ method: 'POST', url: '<?php echo base_url('Part_keluar/prosesKeluar'); ?>', data: $(this).serialize(), dataType: 'json' })
			.done(function (out) {
				if (out.status == 'form') {
					Swal.fire({ icon: 'error', title: 'Belum bisa disimpan', html: out.msg });
					return;
				}
				$('#formKeluar input, #formKeluar select').not('[type=hidden]').attr('readonly', 'readonly');
				$('#divisi, #btn-pilih-penawaran, #btn-saran-sj').prop('disabled', true);
				$('#cetak, #cetakBon').attr('data-id', out.dataKeluar).prop('hidden', false);
				$('#tambah').prop('hidden', false);
				$('#tambahBarang, #simpan').prop('hidden', true);
				$('#data-keluar').prop('hidden', true);
				tampilDetailCache(out.dataKeluar);
				pesan(true, 'Tersimpan. No SJ ' + out.no_sj);
			})
			.fail(function (x) {
				Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: 'Server error (' + x.status + '). Data belum tersimpan, silakan coba lagi.' });
			})
			.always(function () {
				sedangSimpan = false;
				$('#simpan').prop('disabled', false).html('<span class="fa fa-save"></span> Simpan');
			});
	});

	/* ---------- cetak ---------- */
	$(document).on("click", ".cetak-bon-keluar", function () {
		$.post("<?php echo base_url('Part_keluar/cetak_bon'); ?>", { id: $(this).attr("data-id") }, function (data) {
			$('#modal-pk-bon').html(data);
			$('#cetak-bon-keluar').modal('show');
		});
	});
	$(document).on("click", ".cetak-keluar", function () {
		$.post("<?php echo base_url('Part_keluar/cetak'); ?>", { id: $(this).attr("data-id") }, function (data) {
			$('#modal-keluar').html(data);
			$('#cetak-keluar').modal('show');
		});
	});

	/* ---------- hapus baris ---------- */
	function delData(e, id_detail) {
		$.post("<?php echo base_url('Part_keluar/deletepartDetail') ?>", { id: id_detail }, function () { tampilDetail(); });
	}
	tampilDetail();
	$('#no_sj').trigger('change');
</script>
