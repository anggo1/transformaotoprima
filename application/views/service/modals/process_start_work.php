<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* v26: tab "Status Kerja" — Start / Pause / Complete per operasi */
$c = ! empty($dataCus) ? $dataCus[0] : null;
$s = ! empty($dataSa) ? $dataSa[0] : null;
$e = function ($v) { return html_escape(trim((string) $v)); };
if ( ! $s) { echo '<div class="alert alert-warning mb-0">Data work order tidak ditemukan.</div>'; return; }
?>
<div id="ws" data-wo="<?php echo $e($s->wo_no); ?>" data-id="<?php echo $e($s->wo_no . '|' . $s->customer); ?>">
    <div class="wo-head">
        <div>
            <div class="wo-head-no"><i class="fas fa-stopwatch mr-1"></i>Status kerja · WO <?php echo $e($s->wo_no); ?></div>
            <div class="wo-head-sub"><?php echo $e($c ? $c->nama_cus : $s->customer_name); ?> · <?php echo $e($s->no_pol); ?> <?php echo $e($s->type); ?> · masuk <?php echo tglIndoSedang($s->date_open_wo); ?> · SA <?php echo $e($s->sa_name); ?></div>
        </div>
        <div class="d-flex flex-wrap" style="gap:.35rem">
            <button type="button" class="btn btn-sm btn-light border" id="ws-muat" title="Muat ulang status"><i class="fas fa-sync-alt mr-1"></i>Muat ulang</button>
            <button type="button" class="btn btn-sm btn-outline-primary process-work-order" data-id="<?php echo $e($s->wo_no . '|' . $s->customer); ?>"><i class="fas fa-tools mr-1"></i>Operasi &amp; mekanik</button>
            <button type="button" class="btn btn-sm btn-light border wo-kembali"><i class="fas fa-arrow-left mr-1"></i>Kembali ke daftar</button>
        </div>
    </div>
    <input type="hidden" id="ws_wo_no" value="<?php echo $e($s->wo_no); ?>">
    <div id="data-proses-start"><div class="text-muted small p-2">Memuat…</div></div>
</div>
