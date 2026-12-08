<?php
$sf = '';
$lok = $this->session->userdata['lokasi'];
if ($lok == 'Cibitung') $sf = 'cbt';
if ($lok == 'Jakarta') $sf = 'jkt';
if ($lok == 'Surabaya') $sf = 'sby';
$h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
?>
<table class="table table-sm table-striped table-bordered table-hover nowrap" id="listpomasuk" style="width:100%">
    <thead>
        <tr>
            <th>No</th>
            <th>No Part</th>
            <th>Nama Barang</th>
            <th>Satuan</th>
            <th>Stok</th>
            <th>Harga Satuan</th>
            <th style="width:130px">Qty Keluar</th>
            <th>Total</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $no = 1;
        $grand = 0;
        foreach ($dataDetail as $s) {
            $stok = $sf !== '' ? (float) $s->{'stok_' . $sf} : 0;
            $harga = (float) $s->hrg_part;
            $qty = (float) $s->jumlah;
            $grand += $harga * $qty;
            $kurang = $qty > $stok;
        ?>
            <tr class="<?php echo $kurang ? 'table-danger' : ''; ?>">
                <td><?php echo $no; ?></td>
                <td><?php echo $h($s->no_part); ?></td>
                <td><?php echo $h($s->nama_part); ?></td>
                <td><?php echo $h($s->satuan); ?></td>
                <td class="text-center"><?php echo $stok + 0; ?></td>
                <td class="text-right"><?php echo nf($harga); ?></td>
                <td>
                    <input type="number" min="0" step="any" name="qty_keluar[]" value="<?php echo $qty + 0; ?>"
                        data-id="<?php echo (int) $s->id; ?>" class="form-control form-control-sm qty-keluar" title="<?php echo $kurang ? 'Stok tidak cukup' : ''; ?>">
                    <input type="hidden" name="id_detail[]" value="<?php echo (int) $s->id; ?>">
                </td>
                <td class="text-right"><?php echo nf($harga * $qty); ?></td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger" onclick="delData(event,'<?php echo (int) $s->id; ?>')" title="Hapus"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        <?php
            $no++;
        }
        if ( ! $dataDetail) {
            echo '<tr><td colspan="9" class="text-center text-muted">Belum ada part. Klik Pilih Penawaran atau Tambah Barang.</td></tr>';
        }
        ?>
    </tbody>
    <?php if ($dataDetail): ?>
    <tfoot>
        <tr><th colspan="7" class="text-right">Total</th><th class="text-right"><?php echo nf($grand); ?></th><th></th></tr>
    </tfoot>
    <?php endif; ?>
</table>
<script language="javascript">
    // qty tersimpan otomatis saat diubah (tidak perlu tekan Enter); saat Simpan qty di layar juga ikut dikirim
    $('#listpomasuk').off('change', '.qty-keluar').on('change', '.qty-keluar', function () {
        $.post("<?php echo base_url('Part_keluar/updateJumlah') ?>", { id: $(this).data('id'), jml_part: $(this).val() });
    });
    $('#listpomasuk').off('keypress', '.qty-keluar').on('keypress', '.qty-keluar', function (e) {
        if (e.keyCode === 13) { e.preventDefault(); $(this).trigger('change').blur(); }
    });
</script>
