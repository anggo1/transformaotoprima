<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* v26: panel mekanik untuk satu operasi (SPK) */
$e = function ($v) { return html_escape(trim((string) $v)); };
$m0 = ! empty($dataMechanic) ? $dataMechanic[0] : null;
$spkX = isset($spk) ? $spk : ($m0 ? $m0->spk : '');
$woX = $op ? $op->wo_no : ($m0 ? $m0->wo_no : '');
$pegawai = $this->db->select('nip, nama_depan, nama_belakang')->order_by('nama_depan')->get('tbl_hrd_pegawai')->result();
?>
<div class="wo-box" id="wm" data-spk="<?php echo $e($spkX); ?>" data-wo="<?php echo $e($woX); ?>">
    <div class="wo-box-title d-flex align-items-center"><span class="wo-step">3</span>Mekanik
        <button type="button" class="close ml-auto wm-tutup" title="Tutup">&times;</button></div>
    <div class="wm-op">
        <b><?php echo $e($spkX); ?></b>
        <?php if ($op) { ?><div><?php echo $e($op->operation); ?> · <?php echo $e($op->type_of_work); ?></div><?php } ?>
    </div>
    <input type="hidden" id="spk" value="<?php echo $e($spkX); ?>">
    <div class="form-group mb-2">
        <label class="small mb-1">Mekanik</label>
        <div class="input-group input-group-sm">
            <input type="text" id="nama" class="form-control" placeholder="Pilih mekanik…" readonly data-toggle="modal" data-target="#modal-mekanik" style="background:#fff;cursor:pointer">
            <input type="hidden" id="nik">
            <div class="input-group-append"><button type="button" class="btn btn-outline-secondary" data-toggle="modal" data-target="#modal-mekanik"><i class="fas fa-search"></i></button></div>
        </div>
    </div>
    <button type="button" class="btn btn-sm btn-success btn-block" id="simpan-mechanic" onclick="insertMechanic()"><i class="fas fa-user-plus mr-1"></i>Tambahkan mekanik</button>
    <div class="mt-3" id="data-daftar-mechanic"><div class="text-muted small">Memuat…</div></div>
</div>

<div class="modal fade" id="modal-mekanik" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2"><h5 class="modal-title"><i class="fas fa-users mr-1"></i>Pilih mekanik</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <input type="search" class="form-control form-control-sm mb-2" id="wm-cari" placeholder="Cari NIK / nama…" autocomplete="off">
                <div class="list-group list-group-flush" id="wm-list">
                    <?php foreach ($pegawai as $p) { $nm = trim($p->nama_depan . ' ' . $p->nama_belakang); ?>
                        <button type="button" class="list-group-item list-group-item-action py-2 wm-pilih" data-nik="<?php echo $e($p->nip); ?>" data-nama="<?php echo $e($nm); ?>">
                            <b><?php echo $e($nm); ?></b> <span class="small text-muted ml-1"><?php echo $e($p->nip); ?></span></button>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
</div>
