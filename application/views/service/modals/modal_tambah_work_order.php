<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* v26: tab "Work Order Process" — isi operasi (Xentry) & mekanik, lalu aktifkan WO */
$c = ! empty($dataCus) ? $dataCus[0] : null;
$s = ! empty($dataSa) ? $dataSa[0] : null;
$e = function ($v) { return html_escape(trim((string) $v)); };
if ( ! $s) { echo '<div class="alert alert-warning mb-0">Data work order tidak ditemukan.</div>'; return; }
$aktif = ! empty($s->work_order);
?>
<div id="wp" data-wo="<?php echo $e($s->wo_no); ?>">
    <div class="wo-head">
        <div>
            <div class="wo-head-no"><i class="fas fa-file-alt mr-1"></i>WO <?php echo $e($s->wo_no); ?>
                <?php echo $aktif ? '<span class="badge badge-primary ml-1">Aktif</span>' : '<span class="badge badge-secondary ml-1">Belum diproses</span>'; ?></div>
            <div class="wo-head-sub"><?php echo tglIndoSedang($s->date_open_wo); ?> · SA <?php echo $e($s->sa_name); ?> · <?php echo $e($s->no_pol); ?> <?php echo $e($s->type); ?></div>
        </div>
        <button type="button" class="btn btn-sm btn-light border wo-kembali"><i class="fas fa-arrow-left mr-1"></i>Kembali ke daftar</button>
    </div>

    <div class="row">
        <div class="col-xl-8">
            <div class="wo-info">
                <div><span>Customer</span><b><?php echo $e($c ? $c->nama_cus : $s->customer_name); ?></b></div>
                <div><span>Alamat</span><?php echo $e($c ? trim($c->alamat . ' ' . $c->kota) : '-'); ?></div>
                <div><span>Telp</span><?php echo $e($c ? $c->no_tlp : '-'); ?></div>
                <div><span>VIN</span><?php echo $e($s->vin); ?></div>
                <div class="wo-info-wide"><span>Keluhan</span><?php echo $e($s->customer_complain); ?></div>
            </div>

            <div class="wo-box">
                <div class="wo-box-title"><span class="wo-step">1</span>Tambah operasi</div>
                <input type="hidden" id="wo_no" value="<?php echo $e($s->wo_no); ?>">
                <div class="form-row align-items-end">
                    <div class="col-md-3 mb-2"><label class="small mb-1">Kode operasi</label>
                        <input type="text" id="operation" class="form-control form-control-sm" placeholder="pilih dari Xentry" autocomplete="off"></div>
                    <div class="col-md-2 mb-2"><label class="small mb-1">Jam</label>
                        <input type="text" id="hours" class="form-control form-control-sm text-right" placeholder="0,0" autocomplete="off"></div>
                    <div class="col-md-4 mb-2"><label class="small mb-1">Jenis pekerjaan</label>
                        <input type="text" id="type_of_work" class="form-control form-control-sm" placeholder="Type of work" autocomplete="off">
                        <input type="hidden" id="harga"></div>
                    <div class="col-md-3 mb-2 d-flex" style="gap:.35rem">
                        <button type="button" class="btn btn-sm btn-warning flex-fill" data-toggle="modal" data-target="#modal-operation"><i class="fas fa-search mr-1"></i>Xentry</button>
                        <button type="button" class="btn btn-sm btn-primary flex-fill" id="simpan-operation" onclick="insertOperation()"><i class="fas fa-plus mr-1"></i>Tambah</button>
                    </div>
                </div>
                <div class="small text-muted">Klik <b>Xentry</b> untuk memilih operasi — tarif mengikuti jenis bayar WO.</div>
            </div>

            <div class="wo-box">
                <div class="wo-box-title"><span class="wo-step">2</span>Daftar operasi &amp; mekanik</div>
                <div id="data-detail-wo"><div class="text-muted small p-2">Memuat…</div></div>
            </div>

            <div class="wo-foot">
                <?php if ( ! $aktif) { ?>
                    <span class="small text-muted mr-auto">Setelah operasi &amp; mekanik lengkap, aktifkan WO agar bisa dikerjakan (Start/Pause/Complete).</span>
                    <button type="button" class="btn btn-primary" id="wo-aktifkan"><i class="fas fa-check-circle mr-1"></i>Aktifkan Work Order</button>
                <?php } else { ?>
                    <span class="small text-muted mr-auto">Perubahan operasi &amp; mekanik tersimpan otomatis.</span>
                    <button type="button" class="btn btn-light border wo-kembali"><i class="fas fa-list mr-1"></i>Selesai</button>
                    <button type="button" class="btn btn-success process-start" data-id="<?php echo $e($s->wo_no . '|' . $s->customer); ?>"><i class="fas fa-stopwatch mr-1"></i>Buka Status Kerja</button>
                <?php } ?>
            </div>
        </div>

        <div class="col-xl-4">
            <div id="data-proses-mechanic">
                <div class="wo-box wo-kosong"><i class="fas fa-user-cog fa-2x mb-2"></i><div>Pilih tombol <b>Mekanik</b> pada salah satu operasi untuk menambah / menghapus mekaniknya.</div></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modal-operation" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title"><i class="fas fa-clock mr-1"></i>Xentry Operation Time</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="small text-muted mb-2">Klik baris untuk memilih.</div>
                <table class="table table-sm table-bordered table-hover w-100" id="tabel-operation">
                    <thead><tr><th>No</th><th>Code</th><th>Hours</th><th>Type of Work</th><th>Price</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>
