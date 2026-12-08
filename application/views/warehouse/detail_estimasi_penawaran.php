<style>
.table.dataTable {
    font-size: 12px;
    font-family: Verdana, Geneva, Tahoma, sans-serif;
}

table.dataTable td {
    padding: 5px 5px 5px 5px;
}

.inEdit {
    background-color: #FFFFFF;
    border: 0px solid #000;
    border-radius: 5px;
    box-shadow: 2px 2px 5px rgba(0, 0, 0, 0.94);
}
</style>
<div class="card card-default">
    <div class="modal-content text-dark">
        <div class="modal-header text-dark">
            <h5 style="display:block; text-align:center;"><span class="ion-android-alert ion-lg text-blue"></span>&nbsp;
                Detail Part Penawaran</h5>
            <div class="text-right">
            </div>
        </div>
        <div class="modal-body">
            <div class="table-responsive">
                <table class="table table-striped  table-bordered table-hover nowrap dataTable" id="list-po">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Part Number</th>
                            <th>Part Name</th>
                            <th>Stock</th>
                            <th>Price List</th>
                            <th title="Dasar DNP: Reguler / VOR / Courier">Jenis</th>
                            <th>DNP</th>
                            <th title="Diskon dari DCVI: (Price List - DNP) / Price List">Diskon DCVI</th>
                            <th title="Margin di atas DNP. Klik, ketik persen, Enter untuk simpan">Margin</th>
                            <th title="Harga jual per unit. Klik, ketik harga, Enter untuk simpan">Net Price</th>
                            <th>Qty</th>
                            <th>Ammount</th>
                            <th>Ket. Stock</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                  $no = 1;
                  foreach ($dataDetail as $s) {
                      $pl = isset($s->price_list) ? (float) $s->price_list : 0;
                      $dnp = isset($s->dnp) ? (float) $s->dnp : 0;
                      $rugi = $dnp > 0 && (float) $s->harga_net < $dnp;
                      $dcvi = $pl > 0 && $dnp > 0 ? round(($pl - $dnp) / $pl * 100, 2) : null;
                      $mgn = $dnp > 0 && (float) $s->harga_net > 0 ? round(((float) $s->harga_net - $dnp) / $dnp * 100, 2) : null;
                      $pct = function ($v) { return rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') . '%'; };
                  ?>
                        <tr>

                            <td><?php echo $no; ?></td>
                            <td><?php echo $s->no_part; ?></td>
                            <td><?php echo $s->nama_part; ?></td>
                            <td><?php echo $s->stok_akhir; ?></td>
                            <td class="text-right text-muted"><?php echo $pl > 0 ? nf($pl) : '-'; ?></td>
                            <td>
                                <?php $jn = isset($s->jenis_harga) && $s->jenis_harga !== '' ? $s->jenis_harga : 'REG'; ?>
                                <select class="form-control form-control-sm ep-jenis" style="min-width:92px" data-id="<?php echo $s->id_detail; ?>">
                                    <?php foreach (array('REG' => 'Reguler', 'VOR' => 'VOR', 'COUR' => 'Courier') as $jk => $jl) { ?><option value="<?php echo $jk; ?>"<?php echo $jk === $jn ? ' selected' : ''; ?>><?php echo $jl; ?></option><?php } ?>
                                </select>
                            </td>
                            <td class="text-right text-muted"><?php echo $dnp > 0 ? nf($dnp) : '-'; ?></td>
                            <td class="text-right text-muted"><?php echo $dcvi !== null ? $pct($dcvi) : '-'; ?></td>
                            <td class="text-right <?php echo $mgn !== null && $mgn < 0 ? 'text-danger font-weight-bold' : ''; ?>"
                                title="<?php echo $dnp > 0 ? 'Klik, ketik margin (%), Enter untuk simpan' : 'DNP belum ada: isi Net Price langsung'; ?>"
                                <?php if ($dnp > 0) { ?>onclick="this.contentEditable=true; this.className='inEdit text-right';"
                                onblur="this.contentEditable=false;"
                                onkeypress="saveMargin(event,'<?php echo $s->id_detail; ?>',$(this).text())"<?php } ?>><?php echo $mgn !== null ? $pct($mgn) : '-'; ?></td>
                            <td class="text-right <?php echo $rugi ? 'text-danger font-weight-bold' : ((float) $s->harga_net <= 0 ? 'bg-warning' : ''); ?>"
                                title="<?php echo $rugi ? 'Di bawah DNP! ' : ''; ?>Klik untuk ubah harga, Enter untuk simpan"
                                onclick="this.contentEditable=true; this.className='inEdit text-right';"
                                onblur="this.contentEditable=false;"
                                onkeypress="saveHarga(event,'<?php echo $s->id_detail; ?>',$(this).text())"><?php echo (float) $s->harga_net > 0 ? nf($s->harga_net) : 'isi harga'; ?><?php echo $rugi ? ' <i class="fas fa-exclamation-triangle"></i>' : ''; ?></td>
                            <td title="Double click Untuk Edit Dan Tekan Enter untuk Simpan"
                                onclick="this.contentEditable=true; this.className='inEdit';"
                                onblur="this.contentEditable=false; this.className='inEdit';"
                                onkeypress="saveData(event,'<?php echo $s->id_estimasi_penawaran; ?>','<?php echo $s->id_detail; ?>','<?php echo $s->harga_net; ?>',$(this).html() )">
                                <?php echo $s->jumlah; ?></td>
                            <td><?php echo nf($s->harga_net*$s->jumlah); ?></td>
                            <td title="Double click Untuk Edit Dan Tekan Enter untuk Simpan"
                                onclick="this.contentEditable=true; this.className='inEdit';"
                                onblur="this.contentEditable=false; this.className='inEdit';"
                                onkeypress="saveRemark(event,'<?php echo $s->id_estimasi_penawaran; ?>','<?php echo $s->id_detail; ?>',$(this).html() )">
                                <?php echo $s->remark; ?></td>

                            <td class="text-center">
                                <button class="btn btn-sm btn-outline-danger delete-detail ion-android-delete"
                                    data-id="<?php echo $s->id_detail; ?>"></button>
                            </td>
                        </tr>
                        <?php
                    $no++;
                  }
                  ?>
                    </tbody>
                    <tfoot></tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<script language="javascript">
var MyTable = $('#list-po').dataTable({
    "responsive": false,
    "paging": true,
    "lengthChange": false,
    "searching": false,
    "ordering": false,
    "info": true
});
function saveDiskon(e, idpo, id, hrg_part, diskon) {
    if (e.keyCode === 13) {
        e.preventDefault();
        $.ajax({
            type: "POST",
            url: "<?php echo base_url('EstimasiPenawaran/updateDiskon')?>",
            data: {
                '<?php echo $this->security->get_csrf_token_name(); ?>': '<?php echo $this->security->get_csrf_hash(); ?>',
                'id': id,
                'hrg_part': hrg_part,
                'diskon': diskon,
            },
            dataType: 'json',
            success: function(o) {
                if (o && o.status === false) Swal.fire({ icon: 'error', title: o.pesan });
                tampilDetail(idpo);
            },
            error: function () { tampilDetail(idpo); }
        });
    }
}
$('#list-po').off('change', '.ep-jenis').on('change', '.ep-jenis', function () {
    $.post("<?php echo base_url('EstimasiPenawaran/updateJenis')?>", { id: $(this).data('id'), jenis: $(this).val() }, function (o) {
        if (o && o.status === false) Swal.fire({ icon: 'warning', title: o.pesan });
        tampilDetail();
    }, 'json');
});
function saveMargin(e, id, margin) {
    if (e.keyCode === 13) {
        e.preventDefault();
        $.post("<?php echo base_url('EstimasiPenawaran/updateMargin')?>", { id: id, margin: margin }, function (o) {
            if (o && o.status === false) Swal.fire({ icon: 'error', title: o.pesan });
            tampilDetail();
        }, 'json');
    }
}
function saveHarga(e, id, harga) {
    if (e.keyCode === 13) {
        e.preventDefault();
        $.post("<?php echo base_url('EstimasiPenawaran/updateHarga')?>", { id: id, harga: harga }, function (o) {
            if (o && o.status === false) Swal.fire({ icon: 'error', title: o.pesan });
            tampilDetail();
        }, 'json');
    }
}
function saveData(e, idpo, id, hrg_part, jml_part) {
    if (e.keyCode === 13) {
        e.preventDefault();
        $.ajax({
            type: "POST",
            url: "<?php echo base_url('EstimasiPenawaran/updateDetailPo')?>",
            data: {
                '<?php echo $this->security->get_csrf_token_name(); ?>': '<?php echo $this->security->get_csrf_hash(); ?>',
                'id': id,
                'hrg_part': hrg_part,
                'jml_part': jml_part,
            },
            success: function(response) {

                tampilDetail(idpo);
            }
        });
    }
}

function saveRemark(e, idpo, id, remark) {
    if (e.keyCode === 13) {
        e.preventDefault();
        $.ajax({
            type: "POST",
            url: "<?php echo base_url('EstimasiPenawaran/updateRemark')?>",
            data: {
                '<?php echo $this->security->get_csrf_token_name(); ?>': '<?php echo $this->security->get_csrf_hash(); ?>',
                'id': id,
                'remark': remark,
            },
            success: function(response) {

                tampilDetail(idpo);
            }
        });
    }
}
</script>