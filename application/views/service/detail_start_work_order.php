<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* v26: kartu status per operasi. Status: N/kosong = belum mulai, R = berjalan, P = jeda, F = selesai */
$e = function ($v) { return html_escape(trim((string) $v)); };
$mekanik = isset($mekanik) ? $mekanik : array();
$jd = function ($v) { return (float) str_replace(',', '.', trim((string) $v)); };
$fj = function ($h) { $m = (int) round($h * 60); return intdiv($m, 60) . 'j ' . str_pad($m % 60, 2, '0', STR_PAD_LEFT) . 'm'; };
$n = count($dataDetail); $f = 0; $r = 0; $p = 0;
foreach ($dataDetail as $d) { if ($d->status === 'F') $f++; elseif ($d->status === 'R') $r++; elseif ($d->status === 'P') $p++; }
$tutup = isset($wo) && $wo && $wo->status === 'F';
$ST = array('N' => array('Belum mulai', 'secondary', 'far fa-circle'), 'R' => array('Sedang dikerjakan', 'success', 'fas fa-play-circle'), 'P' => array('Dijeda', 'warning', 'fas fa-pause-circle'), 'F' => array('Selesai', 'primary', 'fas fa-check-circle'));
?>
<div class="ws-ring">
    <div><span>Operasi</span><b><?php echo $n; ?></b></div>
    <div class="t-hijau"><span>Dikerjakan</span><b><?php echo $r; ?></b></div>
    <div class="t-kuning"><span>Dijeda</span><b><?php echo $p; ?></b></div>
    <div class="t-biru"><span>Selesai</span><b><?php echo $f; ?> / <?php echo $n; ?></b></div>
    <div class="ws-prog"><span>Progres</span><div class="progress"><div class="progress-bar bg-primary" style="width:<?php echo $n ? round($f / $n * 100) : 0; ?>%"></div></div></div>
</div>

<?php if ( ! $n) { ?>
    <div class="wo-kosong-baris"><i class="fas fa-inbox mr-1"></i>WO ini belum punya operasi. Tambahkan lewat tombol <b>Operasi &amp; mekanik</b>.</div>
<?php } ?>

<div class="ws-list" data-now="<?php echo time(); ?>">
<?php foreach ($dataDetail as $i => $d) {
    $k = isset($ST[$d->status]) ? $d->status : 'N'; $st = $ST[$k];
    $jeda = $jd($d->total_pause); $m = isset($mekanik[$d->spk]) ? $mekanik[$d->spk] : array();
    $mulai = ($k === 'R' && ! empty($d->start_date)) ? strtotime($d->start_date) : 0;
    $aktual = $k === 'F' ? $jd($d->total_time) : ($mulai ? $jeda + max(0, time() - $mulai) / 3600 : $jeda); ?>
    <div class="ws-op st-<?php echo $k; ?>">
        <div class="ws-op-main">
            <div class="ws-op-no"><?php echo $i + 1; ?></div>
            <div class="ws-op-isi">
                <div><b><?php echo $e($d->operation); ?></b> <span class="text-muted small"><?php echo $e($d->spk); ?></span></div>
                <div class="small"><?php echo $e($d->type_of_work); ?></div>
                <div class="small text-muted mt-1"><i class="fas fa-user-cog mr-1"></i><?php echo $m ? implode(', ', array_map($e, $m)) : '<span class="text-warning">mekanik belum diisi</span>'; ?></div>
            </div>
        </div>
        <div class="ws-op-waktu">
            <span class="badge badge-<?php echo $st[1]; ?> ws-badge"><i class="<?php echo $st[2]; ?> mr-1"></i><?php echo $st[0]; ?></span>
            <div class="small text-muted mt-1">Target <?php echo $fj($jd($d->jumlah)); ?></div>
            <div class="ws-jam" <?php echo $mulai ? 'data-mulai="' . $mulai . '" data-jeda="' . $jeda . '"' : ''; ?>><?php echo $fj($aktual); ?></div>
            <?php if ($k === 'F' && ! empty($d->end_date)) { ?><div class="small text-muted">selesai <?php echo date('d/m H:i', strtotime($d->end_date)); ?></div><?php } ?>
        </div>
        <div class="ws-op-aksi">
            <?php if ($tutup || $k === 'F') { ?>
                <span class="text-primary small"><i class="fas fa-check mr-1"></i>Selesai</span>
            <?php } elseif ($k === 'R') { ?>
                <button type="button" class="btn btn-warning ws-aksi" data-aksi="PauseWork" data-id="<?php echo (int) $d->id_detail; ?>"><i class="fas fa-pause mr-1"></i>Pause</button>
                <button type="button" class="btn btn-primary ws-aksi" data-aksi="EndWork" data-id="<?php echo (int) $d->id_detail; ?>" data-nama="<?php echo $e($d->operation); ?>"><i class="fas fa-flag-checkered mr-1"></i>Complete</button>
            <?php } else { ?>
                <button type="button" class="btn btn-success ws-aksi" data-aksi="StartWork" data-id="<?php echo (int) $d->id_detail; ?>"><i class="fas fa-play mr-1"></i><?php echo $k === 'P' ? 'Lanjutkan' : 'Start'; ?></button>
            <?php } ?>
        </div>
    </div>
<?php } ?>
</div>

<div class="wo-foot">
    <a class="btn btn-light border" target="_blank" href="<?php echo site_url('ReportService/cetak/do/' . rawurlencode($wo_no)); ?>" title="Delivery Order: jasa yang dikerjakan & part yang keluar dari gudang"><i class="fas fa-truck-loading mr-1"></i>Cetak DO service</a>
    <?php if ($tutup) { ?>
        <span class="text-primary mr-auto"><i class="fas fa-lock mr-1"></i>Work order ini sudah diselesaikan.</span>
    <?php } else { ?>
        <span class="small text-muted mr-auto"><?php echo $n && $f === $n ? '<span class="text-success"><i class="fas fa-check-circle mr-1"></i>Semua operasi selesai — WO siap ditutup.</span>' : 'Selesaikan WO setelah semua operasi Complete. Operasi yang belum selesai akan ikut ditutup.'; ?></span>
        <button type="button" class="btn btn-<?php echo $n && $f === $n ? 'danger' : 'outline-danger'; ?> ws-selesai" data-wo="<?php echo $e($wo_no); ?>" data-sisa="<?php echo $n - $f; ?>"><i class="fas fa-flag-checkered mr-1"></i>Selesaikan Work Order</button>
    <?php } ?>
</div>
