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
            <th>Qty PO</th>
            <th>Sisa Kirim</th>
            <th style="width:120px">Qty Keluar</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $no = 1;
        foreach ($dataPo as $s) {
            $stok = $sf !== '' ? (float) $s->{'stok_' . $sf} : 0;
            $sisa = (float) $s->sisa_kirim;
            $usul = min($sisa, max(0, $stok));
        ?>
            <tr class="<?php echo $stok < $sisa ? 'table-warning' : ''; ?>">
                <td><?php echo $no; ?></td>
                <td><?php echo $h($s->no_part); ?></td>
                <td><?php echo $h($s->nama_part ?: $s->nama_barang); ?></td>
                <td><?php echo $h($s->satuan ?: $s->satuan_barang); ?></td>
                <td class="text-center"><?php echo $stok + 0; ?></td>
                <td class="text-right"><?php echo nf($s->harga); ?></td>
                <td class="text-center"><?php echo (float) $s->jumlah + 0; ?></td>
                <td class="text-center"><?php echo $sisa + 0; ?></td>
                <td>
                    <input type="number" min="0" max="<?php echo $sisa + 0; ?>" step="any" name="qty_keluar[]" value="<?php echo $usul + 0; ?>" class="form-control form-control-sm">
                    <input type="hidden" name="id_detail[]" value="<?php echo (int) $s->id_detail; ?>">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger" title="Tidak dikirim sekarang" onclick="$(this).closest('tr').find('[name=&quot;qty_keluar[]&quot;]').val(0)"><i class="fas fa-ban"></i></button>
                </td>
            </tr>
        <?php
            $no++;
        }
        if ( ! $dataPo) echo '<tr><td colspan="10" class="text-center text-muted">Tidak ada part yang menunggu dikirim untuk PO ini.</td></tr>';
        ?>
    </tbody>
</table>
<div class="small text-muted">Qty keluar terisi otomatis sebesar sisa PO (dibatasi stok). Isi 0 untuk part yang belum dikirim; sisanya bisa dikirim dengan surat jalan berikutnya.</div>
