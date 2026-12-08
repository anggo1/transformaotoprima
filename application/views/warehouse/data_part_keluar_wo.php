<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* v28: daftar WO untuk barang keluar: status WO (Open / Closed) + tombol Skip agar WO percobaan / stok kosong tidak tampil lagi */
$e = function ($v) { return html_escape(trim((string) $v)); };
$js = function ($v) { return html_escape(json_encode((string) $v)); };
$skip = ! empty($skip);
?>
<div class="d-flex flex-wrap align-items-center mb-2" style="gap:.5rem">
    <div class="btn-group btn-group-sm">
        <button type="button" class="btn <?php echo $skip ? 'btn-light border' : 'btn-primary'; ?>" onclick="pkwMuat(0)">WO aktif</button>
        <button type="button" class="btn <?php echo $skip ? 'btn-primary' : 'btn-light border'; ?>" onclick="pkwMuat(1)"><i class="fas fa-eye-slash mr-1"></i>WO di-skip</button>
    </div>
    <span class="small text-muted"><?php echo $skip ? 'WO yang di-skip tidak muncul di daftar. Klik Kembalikan bila ternyata masih perlu diproses.' : 'Klik baris untuk memilih WO. WO percobaan / stok kosong bisa di-<b>Skip</b> agar tidak tampil lagi.'; ?></span>
</div>
<table class="table table-sm table-striped table-bordered table-hover nowrap" id="list-po" style="width:100%">
    <thead>
        <tr><th>No</th><th>No WO</th><th>Status WO</th><th>Tgl penawaran</th><th>Customer</th><th>Petugas</th><th class="text-right">Aksi</th></tr>
    </thead>
    <tbody>
    <?php $no = 1; foreach ($dataPo as $s) {
        $klik = $skip ? '' : ' onclick="showPart(' . $js($s->wo_no) . ',' . $js($s->nik) . ',' . $js($s->nama) . ',' . $js($s->kode_pr) . ')" style="cursor:pointer"';
        $closed = $s->status === 'F'; ?>
        <tr>
            <td<?php echo $klik; ?>><?php echo $no++; ?></td>
            <td<?php echo $klik; ?>><b><?php echo $e($s->wo_no); ?></b></td>
            <td<?php echo $klik; ?>><?php echo $closed ? '<span class="badge badge-dark"><i class="fas fa-lock mr-1"></i>WO Closed</span>' : '<span class="badge badge-success">Open</span>'; ?>
                <?php echo (int) $s->n_keluar ? '<div class="small text-muted">' . (int) $s->n_keluar . ' item sudah keluar</div>' : ''; ?>
                <?php echo $skip ? '<div class="small text-danger">' . $e($s->skip_alasan) . '<br>' . $e($s->skip_oleh) . ', ' . ($s->skip_pada ? date('d/m/Y H:i', strtotime($s->skip_pada)) : '') . '</div>' : ''; ?></td>
            <td<?php echo $klik; ?>><?php echo $e($s->tgl_estimasi_penawaran); ?></td>
            <td<?php echo $klik; ?>><?php echo $e($s->nama_cus ?: $s->customer_name); ?></td>
            <td<?php echo $klik; ?>><?php echo $e($s->received_by ?: $s->nama); ?></td>
            <td class="text-right">
                <?php if ( ! empty($bolehSkip)) { if ($skip) { ?>
                    <button type="button" class="btn btn-xs btn-outline-primary" onclick="pkwSkip(<?php echo $js($s->wo_no); ?>, 1)"><i class="fas fa-undo mr-1"></i>Kembalikan</button>
                <?php } else { ?>
                    <button type="button" class="btn btn-xs btn-outline-secondary" onclick="event.stopPropagation(); pkwSkip(<?php echo $js($s->wo_no); ?>, 0)" title="Sembunyikan WO ini dari daftar"><i class="fas fa-forward mr-1"></i>Skip</button>
                <?php } } ?>
            </td>
        </tr>
    <?php } ?>
    </tbody>
</table>
<script>
var MyTable = $('#list-po').dataTable({ responsive: false, paging: true, lengthChange: true, searching: true, ordering: true, info: true, autoWidth: false, pageLength: 10, order: [] });
function pkwMuat(skip) {
    $.get('<?php echo site_url('PartKeluarWo/showWo'); ?>', { skip: skip }, function (h) { try { MyTable.fnDestroy(); } catch (x) {} $('#data-po').html(h); });
}
function pkwSkip(wo, batal) {
    var kirim = function (alasan) {
        $.post('<?php echo site_url('PartKeluarWo/skipWo'); ?>', { wo_no: wo, alasan: alasan || '', batal: batal ? '1' : '0' }, null, 'json').done(function (o) {
            Swal.fire({ icon: o.status ? 'success' : 'error', title: o.pesan, showConfirmButton: false, timer: 1400 });
            if (o.status) pkwMuat(batal ? 1 : 0);
        });
    };
    if (batal) { kirim(''); return; }
    Swal.fire({ title: 'Skip WO ' + wo + '?', html: 'WO tidak tampil lagi di daftar barang keluar.<br><small>Stok tidak berubah. Bisa dikembalikan dari tab "WO di-skip".</small>', input: 'select',
        inputOptions: { 'Data percobaan / uji coba': 'Data percobaan / uji coba', 'Stok kosong, part tidak dikeluarkan': 'Stok kosong, part tidak dikeluarkan', 'WO dibatalkan customer': 'WO dibatalkan customer', 'Part dari customer sendiri': 'Part dari customer sendiri' },
        showCancelButton: true, confirmButtonText: 'Skip', cancelButtonText: 'Batal' }).then(function (r) { if (r.value) kirim(r.value); });
}
</script>
