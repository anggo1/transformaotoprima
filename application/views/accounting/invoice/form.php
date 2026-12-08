<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* v27: form invoice dari dokumen Gudang / After Sales */
$e = function ($v) { return html_escape(trim((string) $v)); };
$opsiAr = $this->load->view('accounting/trx/_akun_options', array('akun' => $akun, 'hanya' => array('PIUTANG', 'ASET_LANCAR'), 'pilih' => $akunAr), TRUE);
$memo = array();
$opsi = function ($pilih) use ($akun, &$memo) { $pilih = (string) $pilih; if ( ! isset($memo[$pilih])) $memo[$pilih] = $this->load->view('accounting/trx/_akun_options', array('akun' => $akun, 'kecuali' => array('KAS_BANK', 'PIUTANG'), 'pilih' => $pilih), TRUE); return $memo[$pilih]; };
$S = Mod_invoice::$SUMBER;
$top = (int) $set['inv_top_hari'];
$ppnOn = $ppn > 0;
$hv = function ($k, $d = '') use ($h) { return isset($h[$k]) && $h[$k] !== '' ? $h[$k] : $d; };
$tglInv = tgl_sql($hv('tanggal')) ?: date('Y-m-d');
?>
<form class="acc-ajax" id="form-inv" action="<?php echo site_url('Invoice/simpan'); ?>" method="post" autocomplete="off">
    <input type="hidden" name="id_draft" value="<?php echo $draft ? (int) $draft->id : 0; ?>">
    <input type="hidden" name="aksi" id="inv-aksi" value="ajukan">
    <div class="modal-header">
        <h4 class="modal-title"><i class="fas fa-file-invoice-dollar mr-2 text-primary"></i><?php echo $draft ? 'Ubah draft ' . $e($draft->no_draft) : 'Buat Invoice'; ?></h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
    </div>
    <div class="modal-body">
        <?php if ($draft && $draft->status === 'DITOLAK') { ?><div class="alert alert-danger py-2"><i class="fas fa-times-circle mr-1"></i><b>Ditolak Finance:</b> <?php echo $e($draft->catatan); ?> — perbaiki lalu ajukan lagi.</div><?php } ?>
        <?php if ($err) { ?><div class="alert alert-warning py-2"><i class="fas fa-exclamation-triangle mr-1"></i><?php echo $e(implode('; ', $err)); ?></div><?php } ?>
        <?php if ( ! $docs) { ?><div class="alert alert-danger mb-0">Tidak ada dokumen yang bisa ditagih.</div></div></form><?php return; } ?>
        <?php if (count($kontak) > 1) { ?><div class="alert alert-warning py-2"><i class="fas fa-users mr-1"></i>Dokumen terpilih berasal dari <?php echo count($kontak); ?> nama customer berbeda (<?php echo $e(implode(', ', $kontak)); ?>). Pastikan memang satu tagihan.</div><?php } ?>

        <div class="inv-dok mb-3">
            <?php foreach ($docs as $d) { $i = $d['info']['ref']; ?>
                <input type="hidden" name="dok[]" value="<?php echo $e($d['key']); ?>">
                <span class="inv-dok-chip"><b><?php echo $e($S[$d['sumber']]); ?></b> <?php echo $e($d['no']); ?>
                    <?php foreach (array('do' => 'DO', 'po_cus' => 'PO Cust', 'nopol' => '', 'vin' => 'VIN', 'jenis' => '') as $k => $lb) if ( ! empty($i[$k]) && ! ($k === 'do' && $i[$k] === $d['no'])) echo ' · ' . ($lb ? $lb . ' ' : '') . $e($i[$k]); ?></span>
            <?php } ?>
        </div>

        <div class="form-row">
            <div class="form-group col-md-4"><label>Ditagihkan ke</label>
                <input type="text" name="kontak" class="form-control" maxlength="100" required value="<?php echo $e($hv('kontak', $kontak[0] ?? '')); ?>" list="inv-kontak">
                <datalist id="inv-kontak"><?php foreach ($kontak as $k) echo '<option value="' . $e($k) . '">'; ?><option value="<?php echo $e($set['inv_principal']); ?>"></datalist></div>
            <div class="form-group col-md-2"><label>Tanggal invoice</label><input type="date" name="tanggal" id="inv-tgl" class="form-control" value="<?php echo $tglInv; ?>" required></div>
            <div class="form-group col-md-2"><label>Termin (hari)</label><input type="number" id="inv-termin" class="form-control" value="<?php echo $top; ?>" min="0"></div>
            <div class="form-group col-md-2"><label>Jatuh tempo</label><input type="date" name="jatuh_tempo" id="inv-jt" class="form-control" value="<?php echo $e(tgl_sql($hv('jatuh_tempo')) ?: date('Y-m-d', strtotime($tglInv . ' +' . $top . ' day'))); ?>" required></div>
            <div class="form-group col-md-2"><label>No. invoice</label><input type="text" class="form-control" disabled placeholder="terbit saat ACC"></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-4"><label>Akun piutang</label><select name="kode_akun_ar_ap" class="form-control select2" required><?php echo $opsiAr; ?></select></div>
            <div class="form-group col-md-3"><label>No. referensi</label><input type="text" name="no_referensi" class="form-control" maxlength="50" value="<?php echo $e($no_ref); ?>"></div>
            <div class="form-group col-md-5"><label>Keterangan</label><input type="text" name="keterangan" class="form-control" maxlength="255" value="<?php echo $hv('keterangan') !== '' ? $e($hv('keterangan')) : $e('Tagihan ' . implode(', ', array_unique(array_map(function ($d) use ($S) { return $S[$d['sumber']]; }, $docs)))); ?>"></div>
        </div>

        <label class="mb-1">Rincian tagihan <span class="small text-muted">— harga boleh disesuaikan, baris boleh dihapus / ditambah (mis. ongkos kirim)</span></label>
        <div class="table-responsive">
        <table class="table table-sm acc-lines mb-0" id="inv-lines" data-template="#tpl-inv-line" data-form="#form-inv">
            <thead><tr><th style="width:24%">Akun pendapatan</th><th>Keterangan</th><th style="width:8%" class="num">Qty</th><th style="width:15%" class="num">Harga</th><th style="width:14%" class="num">Jumlah</th><th style="width:32px"></th></tr></thead>
            <tbody>
            <?php foreach ($lines as $i => $l) { ?>
                <tr>
                    <td><select name="baris[<?php echo $i; ?>][kode_akun]" class="form-control form-control-sm select2"><?php echo $opsi($l['kode_akun']); ?></select></td>
                    <td><input type="text" name="baris[<?php echo $i; ?>][keterangan]" class="form-control form-control-sm" maxlength="255" value="<?php echo $e($l['keterangan']); ?>"></td>
                    <td><input type="text" name="baris[<?php echo $i; ?>][qty]" class="form-control form-control-sm text-right acc-qty" value="<?php echo $e(rtrim(rtrim(number_format($l['qty'], 2, '.', ''), '0'), '.')); ?>" inputmode="decimal"></td>
                    <td><input type="text" name="baris[<?php echo $i; ?>][harga]" class="form-control form-control-sm input-angka text-right acc-harga" value="<?php echo $e(round($l['harga'], 2)); ?>" inputmode="decimal"></td>
                    <td class="num acc-jumlah">0.00</td>
                    <td class="text-center"><a href="#" class="text-danger acc-del-line" title="Hapus baris"><i class="fas fa-times"></i></a></td>
                </tr>
            <?php } ?>
            </tbody>
            <tfoot>
                <tr><td colspan="4"><a href="#" class="btn btn-xs btn-outline-primary" data-add-line="#inv-lines"><i class="fas fa-plus"></i> Tambah baris</a><span class="float-right text-muted">Subtotal</span></td><td class="num"><strong class="acc-subtotal">0.00</strong></td><td></td></tr>
                <tr><td colspan="4" class="text-right text-muted">Diskon tambahan</td><td><input type="text" name="diskon" class="form-control form-control-sm input-angka text-right" value="<?php echo $e($hv('diskon', '0')); ?>" data-acc-recalc></td><td></td></tr>
                <tr><td colspan="4" class="text-right">
                    <div class="d-inline-flex align-items-center">
                        <div class="custom-control custom-checkbox mr-2"><input type="checkbox" class="custom-control-input" id="inv-ppn-on" name="pakai_ppn" value="1" <?php echo $ppnOn ? 'checked' : ''; ?>><label class="custom-control-label" for="inv-ppn-on">PPN</label></div>
                        <input type="text" name="ppn_persen" id="inv-ppn" class="form-control form-control-sm text-right" style="width:70px" value="<?php echo $ppnOn ? $e($ppn + 0) : 0; ?>" data-default="<?php echo $e($ppn_default); ?>" data-acc-recalc <?php echo $ppnOn ? '' : 'readonly'; ?>> <span class="ml-1">%</span>
                    </div>
                    <input type="text" name="no_faktur_pajak" id="inv-nsfp" class="form-control form-control-sm d-inline-block ml-2" style="width:200px;<?php echo $ppnOn ? '' : 'display:none!important'; ?>" maxlength="30" placeholder="No. Faktur Pajak (bisa diisi nanti)" value="<?php echo $e($hv('no_faktur_pajak')); ?>">
                    </td><td class="num acc-ppn">0.00</td><td></td></tr>
                <tr class="row-grand"><td colspan="4" class="text-right"><strong>TOTAL TAGIHAN</strong></td><td class="num"><strong class="acc-total">0.00</strong></td><td></td></tr>
            </tfoot>
        </table>
        </div>
        <template id="tpl-inv-line">
            <tr>
                <td><select name="baris[__i__][kode_akun]" class="form-control form-control-sm select2"><?php echo $opsi($set['inv_akun_lain']); ?></select></td>
                <td><input type="text" name="baris[__i__][keterangan]" class="form-control form-control-sm" maxlength="255" placeholder="mis. Ongkos kirim"></td>
                <td><input type="text" name="baris[__i__][qty]" class="form-control form-control-sm text-right acc-qty" value="1" inputmode="decimal"></td>
                <td><input type="text" name="baris[__i__][harga]" class="form-control form-control-sm input-angka text-right acc-harga" inputmode="decimal"></td>
                <td class="num acc-jumlah">0.00</td>
                <td class="text-center"><a href="#" class="text-danger acc-del-line"><i class="fas fa-times"></i></a></td>
            </tr>
        </template>
        <div class="inv-alur mt-3">
            <span class="on">1. Draft</span><i class="fas fa-chevron-right"></i><span>2. Diajukan</span><i class="fas fa-chevron-right"></i><span>3. ACC Finance<br><small>nomor resmi &amp; jurnal</small></span><i class="fas fa-chevron-right"></i><span>4. Cetak &amp; TTD basah</span><i class="fas fa-chevron-right"></i><span>5. Upload scan = Final</span>
        </div>
        <div class="small text-muted mt-2"><i class="fas fa-info-circle mr-1"></i>Draft belum masuk pembukuan. Saat ACC: Piutang (D) · Pendapatan (K) · PPN Keluaran (K). Dokumen di atas dikunci selama draft berjalan; bila draft dihapus / invoice dibatalkan, dokumen kembali ke antrian.</div>
    </div>
    <div class="modal-footer justify-content-between">
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Tutup</button>
        <div>
            <button type="button" class="btn btn-light border inv-aksi" data-aksi="draft"><i class="fas fa-save mr-1"></i>Simpan draft</button>
            <button type="button" class="btn btn-primary inv-aksi" data-aksi="ajukan"><i class="fas fa-paper-plane mr-1"></i>Ajukan ACC</button>
            <?php if ($acc) { ?><button type="button" class="btn btn-success inv-aksi" data-aksi="acc"><i class="fas fa-check-double mr-1"></i>ACC &amp; terbitkan</button><?php } ?>
        </div>
    </div>
    <style>.inv-alur { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; font-size: 11.5px; color: #6b7280; } .inv-alur span { padding: .25rem .6rem; border-radius: 999px; background: #f1f5f9; text-align: center; line-height: 1.2; } .inv-alur span.on { background: #0e7c86; color: #fff; } .inv-alur i { font-size: 9px; }</style>
</form>
<script>
$(function () {
    ACC.seq = <?php echo count($lines) + 1; ?>;
    var jt = function () { var d = new Date($('#inv-tgl').val()); if (isNaN(d)) return; d.setDate(d.getDate() + (parseInt($('#inv-termin').val(), 10) || 0)); $('#inv-jt').val(d.toISOString().slice(0, 10)); };
    $('#inv-tgl, #inv-termin').on('change input', jt);
    $('#inv-ppn-on').on('change', function () { var $p = $('#inv-ppn'); if (this.checked) $p.val($p.data('default')).prop('readonly', false); else $p.val(0).prop('readonly', true); $('#inv-nsfp').attr('style', 'width:200px;' + (this.checked ? '' : 'display:none!important')); $p.trigger('input'); });
    ACC.hitung($('#inv-lines'));
    // tombol aksi: isi field aksi lalu kirim form (top-acc.js); tombol dikunci sampai respon datang
    $('#form-inv .inv-aksi').on('click', function () {
        var $b = $('#form-inv .inv-aksi').prop('disabled', true);
        $('#inv-aksi').val($(this).data('aksi'));
        $('#form-inv').trigger('submit');
        $(document).one('ajaxComplete', function () { $b.prop('disabled', false); });
    });
});
</script>
