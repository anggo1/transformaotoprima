<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* v26: daftar operasi WO di tab Work Order Process */
$e = function ($v) { return html_escape(trim((string) $v)); };
$mekanik = isset($mekanik) ? $mekanik : array();
$total = 0; $jam = 0;
?>
<?php if ( ! $dataDetail) { ?>
    <div class="wo-kosong-baris"><i class="fas fa-inbox mr-1"></i>Belum ada operasi. Tambahkan lewat form di atas.</div>
<?php } else { ?>
<div class="table-responsive">
    <table class="table table-sm table-hover wo-tabel mb-0">
        <thead>
            <tr><th>#</th><th>SPK</th><th>Operasi</th><th class="text-right">Jam</th><th>Mekanik</th><th class="text-right">Jumlah</th><th class="text-right">Aksi</th></tr>
        </thead>
        <tbody>
        <?php $no = 0; foreach ($dataDetail as $d) { $no++; $m = isset($mekanik[$d->spk]) ? $mekanik[$d->spk] : array();
            $total += (float) $d->total_harga; $jam += (float) str_replace(',', '.', (string) $d->jumlah); ?>
            <tr>
                <td><?php echo $no; ?></td>
                <td class="text-nowrap"><b><?php echo $e($d->spk); ?></b></td>
                <td><b><?php echo $e($d->operation); ?></b><div class="small text-muted"><?php echo $e($d->type_of_work); ?></div></td>
                <td class="text-right"><?php echo $e($d->jumlah); ?></td>
                <td><?php echo $m ? '<span class="wo-chip"><i class="fas fa-user mr-1"></i>' . implode('</span> <span class="wo-chip"><i class="fas fa-user mr-1"></i>', array_map($e, $m)) . '</span>' : '<span class="badge badge-warning">belum ada</span>'; ?></td>
                <td class="text-right"><?php echo function_exists('rp_akt') ? rp_akt($d->total_harga) : number_format((float) $d->total_harga, 0, ',', '.'); ?></td>
                <td class="text-right text-nowrap">
                    <button type="button" class="btn btn-sm btn-outline-success wo-btn add-mechanic" data-id="<?php echo $e($d->spk); ?>" title="Tambah / hapus mekanik operasi ini"><i class="fas fa-user-plus mr-1"></i>Mekanik</button>
                    <button type="button" class="btn btn-sm btn-outline-danger wo-btn delete-operation" data-id="<?php echo $e($d->id_detail . '|' . $d->spk); ?>" data-nama="<?php echo $e($d->operation . ' — ' . $d->type_of_work); ?>" title="Hapus operasi"><i class="fas fa-trash-alt"></i></button>
                </td>
            </tr>
        <?php } ?>
        </tbody>
        <tfoot>
            <tr><td colspan="3"><b>Total</b> · <?php echo $no; ?> operasi</td><td class="text-right"><b><?php echo rtrim(rtrim(number_format($jam, 2, ',', '.'), '0'), ','); ?></b></td><td></td>
                <td class="text-right"><b><?php echo function_exists('rp_akt') ? rp_akt($total) : number_format($total, 0, ',', '.'); ?></b></td><td></td></tr>
        </tfoot>
    </table>
</div>
<?php } ?>
