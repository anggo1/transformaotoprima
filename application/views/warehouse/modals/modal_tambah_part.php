<div class="col-12 col-md-12 col-lg-12">
    <div class="modal-header">

        <?php
    if (!empty($dataPart)) {
      foreach ($dataPart as $part) {
      }
    }
    ?>
        <p></span>
        <h4 style="display:block; text-align:center;"><?php if (!empty($part->id_part)) {
                                                    echo 'Edit Data Barang';
                                                } else {
                                                    echo 'Penambahan Data Barang';
                                                }
                                                ?></h4>
        </p>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>

    </div>
    <div class="modal-body form">
        <form
            <?php if (empty($part->id_part)) { echo 'id="form-tambah-sparepart"'; } else { echo 'id="form-update-sparepart"';} ?>
            method="POST">
            <div class="row">
                <div class="col-sm-12" data-spy="scroll" data-offset="0">
                    <div class="panel panel-default">
                        <section class="content">
                            <div class="container-fluid">
                                <div class="row">
                                    <div class="col-12 ">
                                        <div class="row">
                                            <div class="col-sm-12">
                                                <div class="form-group row">
                                                    <input type="hidden" name="id_part"
                                                        value="<?php if (!empty($part->id_part)) {echo $part->id_part;} ?>">
                                                    <label class="col-sm-2 col-form-label">No Part</label>
                                                    <div class="col-sm-4">
                                                        <input type="text" name="no_part" id="no_part" value="<?php if (!empty($part->no_part)) {
                                                          echo $part->no_part;
                                                        } ?>" class="form-control" required>
                                                    </div>
                                                    <label class="col-sm-2 col-form-label">Nama Part</label>
                                                    <div class="col-sm-4">
                                                        <input type="text" name="nama_part" id="nama_part" value="<?php if (!empty($part->nama_part)) {
                                                          echo $part->nama_part;
                                                        } ?>" class="form-control" required>
                                                    </div>
                                                </div>
                                                <div class="form-group row">

                                                    <label class="col-sm-2 col-form-label">Satuan</label>
                                                    <div class="col-sm-4">
                                                        <select name="satuan" class="form-control">
                                                            <option value="">Pilih Satuan
                                                            </option>
                                                            <?php
                                                                    if (empty($part->satuan)) {
                                                                        foreach ($dataSatuan as $sat) {
                                                                    ?>
                                                            <option
                                                                <?php echo $sat == $sat->satuan ? 'selected="selected"' : '' ?>
                                                                value="<?php echo $sat->satuan ?>">
                                                                <?php echo $sat->satuan  ?><?php } ?>
                                                            </option>
                                                            <?php
                                                                        } else {
                                                                            foreach ($dataSatuan as $st) { ?>
                                                            <option value="<?php echo $st->satuan; ?>"
                                                                <?php if ($st->satuan == $part->satuan) { echo "selected='selected'"; } ?>>
                                                                <?php echo $st->satuan; ?>
                                                            </option>
                                                            <?php } } ?>
                                                        </select>
                                                    </div>
                                                    <label class="col-sm-2 col-form-label">Kelompok</label>
                                                    <div class="col-sm-4">
                                                        <select name="kelompok" class="form-control">
                                                            <option value="">Pengelompokan.....
                                                            </option>
                                                            <?php
                                                            if (empty($part->kelompok)) {
                                                                foreach ($dataKelompok as $kp) {
                                                            ?>
                                                            <option
                                                                <?php echo $kp == $kp->kelompok ? 'selected="selected"' : '' ?>
                                                                value="<?php echo $kp->kelompok ?>">
                                                                <?php echo $kp->kelompok  ?><?php } ?>
                                                            </option>
                                                            <?php
                                                                } else {
                                                                    foreach ($dataKelompok as $kel) { ?>
                                                            <option value="<?php echo $kel->kelompok; ?>"
                                                                <?php if ($kel->kelompok == $part->kelompok) { echo "selected='selected'"; } ?>>
                                                                <?php echo $kel->kelompok; ?>
                                                            </option>
                                                            <?php } } ?>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="form-group row">
                                                    <label class="col-sm-2 col-form-label">Type</label>
                                                    <div class="col-sm-4">
                                                        <select name="type" class="form-control">
                                                            <option value="">Pilih Type
                                                            </option>
                                                            <?php
                                                                    if (empty($part->type)) {
                                                                        foreach ($dataType as $ty) {
                                                                    ?>
                                                            <option
                                                                <?php echo $ty == $ty->type ? 'selected="selected"' : '' ?>
                                                                value="<?php echo $ty->type ?>">
                                                                <?php echo $ty->type  ?><?php } ?>
                                                            </option>
                                                            <?php
                                                                        } else {
                                                                            foreach ($dataType as $tp) { ?>
                                                            <option value="<?php echo $tp->type; ?>"
                                                                <?php if ($tp->type == $part->type) {  echo "selected='selected'"; } ?>>
                                                                <?php echo $tp->type; ?>
                                                            </option>
                                                            <?php } } ?>
                                                        </select>
                                                    </div>

                                                    <label class="col-sm-2 col-form-label">Kategori</label>
                                                    <div class="col-sm-4">
                                                        <select name="kategori" class="form-control">
                                                            <option value="">Pilih Kategori
                                                            </option>
                                                            <?php
                                                                    if (empty($part->kategori)) {
                                                                        foreach ($dataKategori as $kt) {
                                                                    ?>
                                                            <option
                                                                <?php echo $kt == $kt->kategori ? 'selected="selected"' : '' ?>
                                                                value="<?php echo $kt->kategori ?>">
                                                                <?php echo $kt->kategori  ?><?php } ?>
                                                            </option>
                                                            <?php
                                                                        } else {
                                                                            foreach ($dataKategori as $tk) { ?>
                                                            <option value="<?php echo $tk->kategori; ?>"
                                                                <?php if ($tk->kategori == $part->kategori) {  echo "selected='selected'"; } ?>>
                                                                <?php echo $tk->kategori; ?>
                                                            </option>
                                                            <?php } } ?>
                                                        </select>
                                                    </div>

                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-sm-2 col-form-label">Supplier</label>
                                    <div class="col-sm-4">
                                        <select name="supplier" class="form-control">
                                            <option value="">Supplier...
                                            </option>
                                            <?php
                                                            if (empty($part->kode_sup)) {
                                                                foreach ($dataSupplier as $sp) {
                                                            ?>
                                            <option <?php echo $sp == $sp->kode_nama ? 'selected="selected"' : '' ?>
                                                value="<?php echo $sp->kode_nama ?>">
                                                <?php echo $sp->kode_nama  ?><?php } ?>
                                            </option>
                                            <?php
                                                                } else {
                                                                    foreach ($dataSupplier as $sup) {          ?>
                                            <option value="<?php echo $sup->kode_nama; ?>"
                                                <?php if ($sup->kode_nama == $part->kode_sup) {
                                                                                                                                echo "selected='selected'";
                                                                                                                            } ?>>
                                                <?php echo $sup->kode_nama; ?>
                                            </option>
                                            <?php
                                                                    }
                                                                }
                                                                ?>
                                        </select>
                                    </div>
                                    <?php
                                    // v20: harga & diskon DCVI per lokasi (lokasi user yang diedit, lokasi lain hanya ditampilkan)
                                    $LOKS = array('jkt' => 'Jakarta', 'cbt' => 'Cibitung', 'sby' => 'Surabaya');
                                    $sfU = array_search($this->session->userdata('lokasi'), $LOKS, true) ?: '';
                                    $partX = isset($part) ? $part : null;
                                    $pv = function ($k) use ($partX, $sfU) { return ($sfU !== '' && $partX && isset($partX->{$k . $sfU})) ? $partX->{$k . $sfU} : ''; };
                                    $pct = function ($v) { $v = (float) str_replace(',', '.', (string) $v); return $v > 0 ? rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.') : ''; };
                                    ?>
                                    <label class="col-sm-2 col-form-label">Lokasi Rak</label>
                                    <div class="col-sm-4">
                                        <input type="text" name="lokasi" id="lokasi" value="<?php echo html_escape($pv('lok_')); ?>" class="form-control" placeholder="Rak <?php echo html_escape($this->session->userdata('lokasi')); ?>">
                                    </div>
                                </div>
                                <div class="form-group row">
                                    <label class="col-sm-2 col-form-label">Harga Pricelist</label>
                                    <div class="col-sm-4">
                                        <input type="text" name="harga_pricelist" id="harga_pricelist"
                                            onkeyup="formatNumber(this); tpHitung();" onchange="formatNumber(this); tpHitung();"
                                            value="<?php echo $pv('price_list_') !== '' ? number_format((float) $pv('price_list_'), 0, '.', ',') : '0'; ?>" class="form-control">
                                    </div>
                                    <label class="col-sm-2 col-form-label">Harga Net (DNP Reguler)</label>
                                    <div class="col-sm-4">
                                        <input type="text" name="harga_net" id="harga_net"
                                            onkeyup="formatNumber(this)" onchange="formatNumber(this);"
                                            value="<?php echo $pv('hrg_net_') !== '' ? number_format((float) $pv('hrg_net_'), 0, '.', ',') : '0'; ?>" class="form-control">
                                    </div>
                                </div>
                                <div class="border rounded p-2 mb-3" style="background:#f8fafc">
                                    <div class="mb-2"><b><i class="fas fa-percent text-success"></i> Diskon DCVI lokasi <?php echo html_escape($this->session->userdata('lokasi')); ?></b>
                                        <span class="small text-muted">(persen dari Price List; dipakai sebagai modal/DNP di Estimasi Penawaran sesuai jenis harga yang dipilih)</span></div>
                                    <div class="form-row">
                                        <?php foreach (array('disc_reg' => array('Reguler', 'discount_'), 'disc_vor' => array('VOR', 'disc_vor_'), 'disc_cour' => array('Courier', 'disc_cour_')) as $nm => $x) { ?>
                                        <div class="col-md-4 mb-2">
                                            <label class="small mb-1"><?php echo $x[0]; ?></label>
                                            <div class="input-group input-group-sm">
                                                <input type="text" name="<?php echo $nm; ?>" class="form-control text-right tp-disc" data-j="<?php echo $nm; ?>" value="<?php echo $pct($pv($x[1])); ?>" oninput="tpHitung()" placeholder="0">
                                                <div class="input-group-append"><span class="input-group-text">%</span></div>
                                            </div>
                                            <small class="text-muted">DNP: <span class="tp-dnp" data-j="<?php echo $nm; ?>">-</span></small>
                                        </div>
                                        <?php } ?>
                                    </div>
                                    <?php if ( ! empty($part->id_part)) { ?>
                                    <table class="table table-sm table-bordered mb-0 mt-1 small">
                                        <thead><tr><th>Lokasi</th><th class="text-right">Price List</th><th class="text-right">DNP Reguler</th><th class="text-right">Reguler</th><th class="text-right">VOR</th><th class="text-right">Courier</th></tr></thead>
                                        <tbody>
                                        <?php foreach ($LOKS as $sfL => $nmL) { ?>
                                            <tr class="<?php echo $sfL === $sfU ? 'table-info' : ''; ?>">
                                                <td><?php echo $nmL; ?></td>
                                                <td class="text-right"><?php echo number_format((float) ($part->{'price_list_' . $sfL} ?? 0), 0, ',', '.'); ?></td>
                                                <td class="text-right"><?php echo number_format((float) ($part->{'hrg_net_' . $sfL} ?? 0), 0, ',', '.'); ?></td>
                                                <td class="text-right"><?php echo ($v = $pct($part->{'discount_' . $sfL} ?? '')) !== '' ? $v . '%' : '-'; ?></td>
                                                <td class="text-right"><?php echo ($v = $pct($part->{'disc_vor_' . $sfL} ?? '')) !== '' ? $v . '%' : '-'; ?></td>
                                                <td class="text-right"><?php echo ($v = $pct($part->{'disc_cour_' . $sfL} ?? '')) !== '' ? $v . '%' : '-'; ?></td>
                                            </tr>
                                        <?php } ?>
                                        </tbody>
                                    </table>
                                    <?php } ?>
                                </div>
                                <script>
                                    function tpHitung() {
                                        var pl = parseFloat(String($('#harga_pricelist').val() || '0').replace(/,/g, '')) || 0;
                                        $('.tp-disc').each(function () {
                                            var d = parseFloat(String($(this).val() || '').replace(',', '.')) || 0;
                                            $('.tp-dnp[data-j="' + $(this).data('j') + '"]').text(pl > 0 && d > 0 ? Math.round(pl * (1 - d / 100)).toLocaleString('id-ID') : '-');
                                        });
                                    }
                                    setTimeout(tpHitung, 50);
                                </script>
                                <div class="form-group row">
                                    <label class="col-sm-2 col-form-label">Std Pakai</label>
                                    <div class="col-sm-4">
                                        <input type="text" name="std_pakai" id="std_pakai" value="<?php if (!empty($part->std_pakai)) {
                                                          echo $part->std_pakai;
                                                        } ?>" class="form-control">
                                    </div>
                                </div>
                            </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-whitesmoke br">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Save changes</button>
            </div>
        </form>
    </div>
</div>