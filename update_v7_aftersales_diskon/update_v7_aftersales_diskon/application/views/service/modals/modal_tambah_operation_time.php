<?php defined('BASEPATH') OR exit('No direct script access allowed');
$o = ! empty($dataOpTime) ? (is_array($dataOpTime) ? reset($dataOpTime) : $dataOpTime) : null;
$v = function ($k) use ($o) { return $o && isset($o->$k) ? html_escape((string) $o->$k) : ''; };
$h = function ($k) use ($o) { return $o && isset($o->$k) && (float) $o->$k > 0 ? (float) $o->$k : ''; };
?>
<div class="modal-header">
    <h5 class="modal-title"><i class="fas fa-clock text-primary mr-1"></i> <?php echo $o ? 'Ubah XENTRY Operation Time' : 'Tambah XENTRY Operation Time'; ?></h5>
    <button type="button" class="close" data-dismiss="modal">&times;</button>
</div>
<form id="<?php echo $o ? 'form-update-operation-time' : 'form-tambah-operation-time'; ?>" method="POST" autocomplete="off">
    <div class="modal-body">
        <input type="hidden" name="id_x" value="<?php echo $v('id_x'); ?>">
        <div class="form-row">
            <div class="form-group col-md-6"><label>Code <span class="text-danger">*</span></label><input type="text" class="form-control text-uppercase" name="code" maxlength="15" value="<?php echo $v('code'); ?>" required></div>
            <div class="form-group col-md-3"><label>Duration (jam) <span class="text-danger">*</span></label><input type="text" class="form-control" name="duration" value="<?php echo $v('duration'); ?>" required></div>
            <div class="form-group col-md-3"><label>IM</label><input type="text" class="form-control" name="im" value="<?php echo $v('im'); ?>"></div>
        </div>
        <div class="form-group"><label>Description <span class="text-danger">*</span></label><input type="text" class="form-control" name="description" value="<?php echo $v('description'); ?>" required></div>
        <label class="mb-1">Tarif per jam (Rp)</label>
        <div class="form-row">
            <div class="form-group col-6 col-md-3"><small class="text-muted">Cash <span class="text-danger">*</span></small><input type="number" min="0" step="1" class="form-control" name="price" value="<?php echo $h('price'); ?>" required></div>
            <div class="form-group col-6 col-md-3"><small class="text-muted">Internal</small><input type="number" min="0" step="1" class="form-control" name="price_internal" value="<?php echo $h('price_internal'); ?>" placeholder="= Cash"></div>
            <div class="form-group col-6 col-md-3"><small class="text-muted">Warranty</small><input type="number" min="0" step="1" class="form-control" name="price_warranty" value="<?php echo $h('price_warranty'); ?>" placeholder="= Cash"></div>
            <div class="form-group col-6 col-md-3"><small class="text-muted">Goodwill</small><input type="number" min="0" step="1" class="form-control" name="price_goodwill" value="<?php echo $h('price_goodwill'); ?>" placeholder="= Cash"></div>
        </div>
        <small class="text-muted">Tarif yang dikosongkan memakai tarif Cash.</small>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
        <button type="submit" class="btn btn-primary"><i class="fa fa-save mr-1"></i> Simpan</button>
    </div>
</form>
