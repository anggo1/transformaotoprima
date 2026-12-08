<?php defined('BASEPATH') OR exit('No direct script access allowed');
$e = function ($v) { return html_escape((string) $v); };
$opsi = function ($pilih) use ($akun) { return $this->load->view('accounting/trx/_akun_options', array('akun' => $akun, 'hanya' => array('PENDAPATAN', 'PENDAPATAN_LAIN'), 'pilih' => $pilih), TRUE); };
?>
<form class="acc-ajax" action="<?php echo site_url('Invoice/simpan_setting'); ?>" method="post" autocomplete="off" data-modal-size="lg">
    <div class="modal-header">
        <h4 class="modal-title"><i class="fas fa-cog mr-2 text-primary"></i>Pengaturan invoice</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
    </div>
    <div class="modal-body">
        <h6 class="text-muted">Akun pendapatan default</h6>
        <div class="form-row">
            <div class="form-group col-md-4"><label>Penjualan sparepart</label><select name="inv_akun_part" class="form-control select2"><?php echo $opsi($s['inv_akun_part']); ?></select></div>
            <div class="form-group col-md-4"><label>Jasa service (labour)</label><select name="inv_akun_jasa" class="form-control select2"><?php echo $opsi($s['inv_akun_jasa']); ?></select></div>
            <div class="form-group col-md-4"><label>Ongkos kirim / lain-lain</label><select name="inv_akun_lain" class="form-control select2"><?php echo $opsi($s['inv_akun_lain']); ?></select></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-3"><label>Termin default (hari)</label><input type="number" min="0" name="inv_top_hari" class="form-control" value="<?php echo $e($s['inv_top_hari']); ?>"></div>
            <div class="form-group col-md-3"><label>Antrian mulai tanggal</label><input type="date" name="inv_mulai" class="form-control" value="<?php echo $e($s['inv_mulai']); ?>">
                <small class="text-muted">dokumen sebelum tanggal ini tidak ditampilkan</small></div>
            <div class="form-group col-md-6"><label>Tagihan Warranty / Goodwill / Free service ke</label><input type="text" name="inv_principal" class="form-control" maxlength="100" value="<?php echo $e($s['inv_principal']); ?>"></div>
        </div>
        <h6 class="text-muted mt-2">Persetujuan (ACC)</h6>
        <div class="form-group"><label>Level user yang boleh ACC / tolak / batalkan invoice</label>
            <div class="d-flex flex-wrap" style="gap:.25rem 1rem">
            <?php $pilih = array_map('intval', explode(',', $s['inv_level_acc'])); foreach ($level as $l) { ?>
                <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="lv<?php echo (int) $l->id_level; ?>" name="inv_level_acc[]" value="<?php echo (int) $l->id_level; ?>" <?php echo in_array((int) $l->id_level, $pilih, true) ? 'checked' : ''; ?>>
                    <label class="custom-control-label" for="lv<?php echo (int) $l->id_level; ?>"><?php echo $e($l->nama_level); ?></label></div>
            <?php } ?></div>
            <small class="text-muted">Saat ini disarankan hanya Finance / Accounting (dan Super Admin).</small></div>
        <h6 class="text-muted mt-2">Cetakan invoice</h6>
        <div class="form-group"><label>Rekening pembayaran</label><textarea name="inv_bank" class="form-control" rows="2" maxlength="255" placeholder="mis. Bank Mandiri 123-00-0000000-0 a.n. PT Transforma Oto Prima"><?php echo $e($s['inv_bank']); ?></textarea></div>
        <div class="form-row">
            <div class="form-group col-md-6"><label>Nama penanda tangan</label><input type="text" name="inv_ttd_nama" class="form-control" maxlength="60" value="<?php echo $e($s['inv_ttd_nama']); ?>"></div>
            <div class="form-group col-md-6"><label>Jabatan</label><input type="text" name="inv_ttd_jabatan" class="form-control" maxlength="60" value="<?php echo $e($s['inv_ttd_jabatan']); ?>"></div>
        </div>
        <div class="form-group mb-0"><label>Catatan di bawah invoice</label><textarea name="inv_catatan" class="form-control" rows="2" maxlength="255"><?php echo $e($s['inv_catatan']); ?></textarea></div>
        <div class="small text-muted mt-2">Akun piutang, PPN Keluaran & tarif PPN (<?php echo $e($s['ppn_persen']); ?>%) mengikuti menu Tutup Buku &amp; Preferensi.</div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>Simpan</button>
    </div>
</form>
