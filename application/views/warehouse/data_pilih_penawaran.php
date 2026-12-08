<?php $h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }; ?>
<div class="small text-muted mb-2">Klik baris penawaran untuk memakainya. Penawaran yang sudah dibuat Surat Jalan ditandai nomor DO-nya.</div>
<table class="table table-sm table-striped table-bordered table-hover nowrap" id="list-pilih-penawaran" style="width:100%; font-size:12px">
    <thead>
        <tr>
            <th>No Penawaran</th>
            <th>Tanggal</th>
            <th>Customer</th>
            <th>Item</th>
            <th>Sub Total</th>
            <th>No DO</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($dataPenawaran as $p): ?>
        <tr class="pilih-penawaran" style="cursor:pointer" data-id="<?php echo $h($p->id_estimasi_penawaran); ?>" data-ref="<?php echo $h($p->kode_estimasi_penawaran); ?>">
            <td><?php echo $h($p->kode_estimasi_penawaran); ?></td>
            <td data-order="<?php echo $h($p->tgl_estimasi_penawaran); ?>"><?php echo tglIndoSedang($p->tgl_estimasi_penawaran); ?></td>
            <td><?php echo $h($p->nama_cus); ?><?php echo $p->kota ? ' <span class="text-muted">- ' . $h($p->kota) . '</span>' : ''; ?></td>
            <td class="text-center"><?php echo (int) $p->jml_item; ?></td>
            <td class="text-right"><?php echo number_format((float) $p->sub_total, 0, ',', '.'); ?></td>
            <td><?php echo $p->no_do !== '' ? '<span class="badge badge-warning">' . $h($p->no_do) . '</span>' : ''; ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<script>
    $('#list-pilih-penawaran').DataTable({ "order": [[1, "desc"]], "pageLength": 10, "lengthChange": false, "destroy": true });
</script>
