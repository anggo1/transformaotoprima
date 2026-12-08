<?php $h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }; ?>
<table class="table table-striped table-bordered table-hover nowrap responsive" id="list-po" style="width:100%">
	<thead>
		<tr>
			<th>No</th>
			<th>Kode PO</th>
			<th>No Order Customer</th>
			<th>Tgl PO</th>
			<th>Customer</th>
			<th>Status</th>
		</tr>
	</thead>
	<tbody>
		<?php $no = 1; foreach ($dataPo as $s) {
			$arg = $h(json_encode(array($s->id_po_masuk, $s->kode_po, (string) $s->nama_cus, (string) $s->kode_cus, (string) $s->kode_pesan, (string) $s->keterangan))); ?>
		<tr style="cursor:pointer" onclick="showPart.apply(null, <?php echo $arg; ?>)">
			<td><?php echo $no++; ?></td>
			<td><?php echo $h($s->kode_po); ?></td>
			<td><?php echo $h($s->kode_pesan); ?></td>
			<td data-order="<?php echo $h($s->tgl_po); ?>"><?php echo tglIndoSedang($s->tgl_po); ?></td>
			<td><?php echo $h($s->nama_cus); ?></td>
			<td><?php echo $s->status_po === 'P' ? '<span class="badge badge-warning">Sebagian terkirim</span>' : '<span class="badge badge-secondary">Belum dikirim</span>'; ?></td>
		</tr>
		<?php } ?>
	</tbody>
</table>
<script language="javascript">
	$('#list-po').DataTable({ "responsive": false, "paging": true, "lengthChange": false, "searching": true, "ordering": true, "info": true, "pageLength": 10, "order": [[3, "desc"]], "destroy": true });
</script>
