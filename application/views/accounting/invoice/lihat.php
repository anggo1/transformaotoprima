<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* v28: invoice & faktur pajak (baca-saja) untuk Gudang / Service / Marketing */
$e = function ($v) { return html_escape(trim((string) $v)); };
$rp = function ($n) { return function_exists('rp_akt') ? rp_akt($n) : number_format((float) $n, 0, ',', '.'); };
$stL = array('BELUM' => array('Belum dibayar', 'secondary'), 'SEBAGIAN' => array('Dibayar sebagian', 'warning'), 'LUNAS' => array('Lunas', 'success'));
$hari = date('Y-m-d');
?>
<style>
.il-t { font-size: 12.5px; } .il-t td { vertical-align: middle; } .il-t .num { text-align: right; white-space: nowrap; }
.il-chip { display: inline-block; font-size: 11px; padding: .05rem .45rem; margin: .05rem .15rem .05rem 0; border-radius: 6px; background: var(--top-line-2, #f1f5f9); white-space: nowrap; }
.il-cari { max-width: 520px; }
</style>
<div class="card"><div class="card-body">
    <form class="form-row align-items-end" method="get">
        <div class="col-md-5 mb-2"><label class="small mb-1">Cari</label>
            <div class="input-group input-group-sm il-cari"><input type="search" class="form-control" name="q" value="<?php echo $e($f['q']); ?>" placeholder="No. WO / DO / invoice / faktur pajak / customer" autofocus>
                <div class="input-group-append"><button class="btn btn-primary"><i class="fas fa-search"></i></button></div></div>
            <small class="text-muted">Mencari nomor tidak dibatasi tanggal.</small></div>
        <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Dari</label><input type="date" class="form-control form-control-sm" name="dari" value="<?php echo $e($f['dari'] === '2000-01-01' ? '' : $f['dari']); ?>"></div>
        <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Sampai</label><input type="date" class="form-control form-control-sm" name="sampai" value="<?php echo $e($f['sampai']); ?>"></div>
        <div class="col-md-2 mb-2"><label class="small mb-1">Pembayaran</label><select name="status" class="form-control form-control-sm"><option value="">Semua</option>
            <?php foreach (array('TERBUKA' => 'Belum lunas', 'LEWAT' => 'Lewat jatuh tempo', 'LUNAS' => 'Lunas') as $k => $v) { ?><option value="<?php echo $k; ?>" <?php echo $f['status'] === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php } ?></select></div>
        <div class="col-md-1 mb-2"><button class="btn btn-sm btn-light border btn-block"><i class="fas fa-filter"></i></button></div>
    </form>
    <div class="small text-muted mb-2"><i class="fas fa-info-circle mr-1"></i>Hanya invoice yang sudah diproses Accounting (ACC) yang tampil. Untuk perubahan tagihan, hubungi Finance.</div>
    <div class="table-responsive">
    <table class="table table-sm table-hover il-t" id="il-tabel">
        <thead><tr><th>Tanggal</th><th>No. invoice</th><th>Customer</th><th>Dokumen</th><th class="num">Total</th><th>Pembayaran</th><th>Faktur pajak</th><th>Scan TTD</th><th class="text-right">Cetak</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r) { $s = $stL[$r->status] ?? array($r->status, 'light'); $lewat = in_array($r->status, array('BELUM', 'SEBAGIAN'), true) && $r->jatuh_tempo < $hari; ?>
            <tr>
                <td class="text-nowrap" data-order="<?php echo $r->tanggal; ?>"><?php echo tgl_singkat($r->tanggal); ?></td>
                <td class="text-nowrap"><b><?php echo $e($r->no_faktur); ?></b></td>
                <td><?php echo $e($r->kontak); ?></td>
                <td><?php if ($r->dok) foreach (explode('|', $r->dok) as $d) { list($s1, $n1) = array_pad(explode(':', $d, 2), 2, ''); echo '<span class="il-chip">' . $e(($s1 === 'WO' ? 'WO ' : ($s1 === 'UNIT' ? 'SPK ' : 'DO ')) . $n1) . '</span>'; } else echo '<span class="small text-muted">' . $e($r->no_referensi) . '</span>'; ?></td>
                <td class="num"><?php echo $rp($r->total); ?></td>
                <td><span class="badge badge-<?php echo $s[1]; ?>"><?php echo $s[0]; ?></span><?php echo $lewat ? '<div class="small text-danger">lewat jatuh tempo</div>' : ''; ?></td>
                <td class="small"><?php if ((float) $r->ppn <= 0) echo '<span class="text-muted">non PPN</span>';
                    else { echo $r->no_faktur_pajak !== '' ? $e($r->no_faktur_pajak) : '<span class="text-muted">belum terbit</span>';
                        if ($r->fp_file) echo '<a class="d-block" target="_blank" href="' . site_url($ctrl . '/berkas/' . $r->id . '/FP') . '"><i class="fas fa-download mr-1"></i>Unduh</a>'; } ?></td>
                <td class="small"><?php echo $r->ttd_file ? '<a target="_blank" href="' . site_url($ctrl . '/berkas/' . $r->id . '/TTD') . '"><i class="fas fa-file-signature mr-1"></i>Lihat</a>' : '<span class="text-muted">belum</span>'; ?></td>
                <td class="text-right"><a class="btn btn-xs btn-outline-secondary" target="_blank" href="<?php echo site_url($ctrl . '/cetak/' . $r->id); ?>"><i class="fas fa-print"></i></a></td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    </div>
</div></div>
<script>$(function () { if ($.fn.DataTable) $('#il-tabel').DataTable({ pageLength: 25, order: [[0, 'desc']], autoWidth: false, language: { emptyTable: 'Belum ada invoice.' } }); });</script>
