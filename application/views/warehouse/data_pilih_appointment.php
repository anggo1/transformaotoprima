<?php
$h = function ($v) { return htmlspecialchars(trim((string) $v), ENT_QUOTES, 'UTF-8'); };
$st = array('N' => 'Appointment', 'P' => 'Proses', 'Y' => 'Selesai', 'F' => 'Selesai');
?>
<div class="small text-muted mb-2">Klik baris untuk mengikat penawaran ke Service Appointment / WO tersebut. Data kendaraan terisi otomatis.</div>
<table class="table table-sm table-striped table-bordered table-hover nowrap" id="list-pilih-appointment" style="width:100%; font-size:12px">
    <thead>
        <tr><th>No WO</th><th>Tanggal</th><th>Customer</th><th>No Polisi</th><th>VIN</th><th>Tipe</th><th>Status</th></tr>
    </thead>
    <tbody>
        <?php foreach ($rows as $r): ?>
        <tr class="pilih-appointment" style="cursor:pointer" data-wo="<?php echo $h($r->wo_no); ?>">
            <td><?php echo $h($r->wo_no); ?></td>
            <td data-order="<?php echo $h($r->date_open_wo); ?>"><?php echo substr((string) $r->date_open_wo, 0, 4) !== '0000' ? date('d/m/Y', strtotime($r->date_open_wo)) : ''; ?></td>
            <td><?php echo $h($r->customer_name); ?></td>
            <td><?php echo $h($r->no_pol); ?></td>
            <td><?php echo $h($r->vin); ?></td>
            <td><?php echo $h($r->type); ?></td>
            <td><?php echo $h($st[$r->status] ?? $r->status); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<script>
    $('#list-pilih-appointment').DataTable({ "order": [[1, "desc"]], "pageLength": 10, "lengthChange": false, "destroy": true });
</script>
