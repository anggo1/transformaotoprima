<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Laporan Penjualan Sales bulanan: satu klik untuk tutup bulan (tampil, Excel, cetak, posting akuntansi) */
$e = function ($s) { return html_escape((string) $s); };
$rp = function ($v) { return number_format((float) $v, 0, ',', '.'); };
$tg = function ($d) { return $d ? date('d/m/Y', strtotime($d)) : '–'; };
$K = $L['kpi'];
$q = http_build_query(array('periode' => $periode, 'wilayah' => $wil, 'sales' => $sales));
$maxUmur = max(1, max($L['umur']));
$stc = function ($s) { $k = explode(' ', $s)[0]; return '<span class="ls-st st-' . $k . '">' . html_escape($s) . '</span>'; };
?>
<style>
.ls-bar { background: #fff; border-radius: .7rem; box-shadow: 0 1px 3px rgba(15,23,42,.08); padding: .75rem 1rem; display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; margin-bottom: .75rem; }
.ls-bar .form-control { width: auto; }
.ls-kpi { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: .6rem; margin-bottom: .75rem; }
.ls-kpi > div { background: #fff; border-radius: .7rem; padding: .75rem .9rem; box-shadow: 0 1px 3px rgba(15,23,42,.08); border-top: 3px solid #0f766e; }
.ls-kpi small { color: #64748b; display: block; font-size: 11.5px; } .ls-kpi b { font-size: 1.15rem; color: #0f172a; display: block; } .ls-kpi i { color: #94a3b8; font-size: 11px; font-style: normal; }
.ls-kpi .warn { border-top-color: #dc2626; } .ls-kpi .info { border-top-color: #2563eb; } .ls-kpi .amb { border-top-color: #d97706; }
.ls-card { background: #fff; border-radius: .7rem; box-shadow: 0 1px 3px rgba(15,23,42,.08); }
.ls-tbl { width: 100%; font-size: 12.5px; } .ls-tbl th { background: #f8fafc; color: #475569; font-size: 11px; text-transform: uppercase; padding: .45rem .55rem; border-bottom: 1px solid #e2e8f0; white-space: nowrap; }
.ls-tbl td { padding: .45rem .55rem; border-bottom: 1px solid #f1f5f9; white-space: nowrap; } .ls-tbl .r { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
.ls-tbl tfoot td { font-weight: 700; background: #f1f5f9; border-top: 2px solid #0f766e; }
.ls-pl div { display: flex; justify-content: space-between; padding: .3rem 0; border-bottom: 1px dashed #e2e8f0; font-size: 13px; } .ls-pl div.in { padding-left: 1rem; color: #475569; }
.ls-pl div.t { font-weight: 700; border-bottom: 2px solid #0f766e; } .ls-pl b { font-variant-numeric: tabular-nums; }
.ls-bar-h { height: 10px; background: #e2e8f0; border-radius: 99px; overflow: hidden; } .ls-bar-h > div { height: 100%; background: #0f766e; }
.ls-st { font-size: 11px; font-weight: 600; padding: .1rem .45rem; border-radius: 99px; white-space: nowrap; }
.st-LUNAS { background: #dcfce7; color: #166534; } .st-SEBAGIAN { background: #fef3c7; color: #92400e; } .st-TUNGGU { background: #e0e7ff; color: #3730a3; } .st-BELUM { background: #fee2e2; color: #b91c1c; } .st-LEBIH { background: #fce7f3; color: #9d174d; }
.ls-cek { font-size: 12.5px; } .ls-cek li { margin-bottom: .25rem; }
@media (max-width: 1199px) { .ls-kpi { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 767px) { .ls-kpi { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>

<section class="content"><div class="container-fluid">
<form class="ls-bar" method="get">
    <label class="mb-0 small text-muted">Periode</label><input type="month" name="periode" class="form-control form-control-sm" value="<?php echo $e($periode); ?>">
    <select name="wilayah" class="form-control form-control-sm"><?php if ($wil_semua) echo '<option value="">Semua cabang</option>'; foreach ($wilayah as $w) echo '<option' . ($w === $wil ? ' selected' : '') . '>' . $e($w) . '</option>'; ?></select>
    <select name="sales" class="form-control form-control-sm"><option value="">Semua sales</option><?php foreach ($daftar_sales as $s) echo '<option' . ($s === $sales ? ' selected' : '') . '>' . $e($s) . '</option>'; ?></select>
    <button class="btn btn-sm btn-primary"><i class="fas fa-sync-alt mr-1"></i>Tampilkan</button>
    <div class="ml-auto d-flex flex-wrap" style="gap:.35rem">
        <?php if ($akses->print_level === 'Y') { ?>
        <a class="btn btn-sm btn-success no-modal" href="<?php echo site_url('LaporanSales/excel?' . $q); ?>"><i class="fas fa-file-excel mr-1"></i>Unduh Excel untuk akuntansi</a>
        <a class="btn btn-sm btn-outline-secondary" href="<?php echo site_url('LaporanSales/cetak?' . $q); ?>" target="_blank"><i class="fas fa-print mr-1"></i>Cetak</a><?php } ?>
        <?php if ($akses->edit_level === 'Y') { ?><button type="button" class="btn btn-sm btn-outline-primary" id="ls-post"<?php echo $K['belum_posting'] ? '' : ' disabled'; ?>><i class="fas fa-file-export mr-1"></i>Posting ke akuntansi<?php echo $K['belum_posting'] ? ' (' . $K['belum_posting'] . ')' : ''; ?></button><?php } ?>
        <a class="btn btn-sm btn-light border" href="<?php echo site_url('PenjualanUnit'); ?>"><i class="fas fa-list mr-1"></i>Input penjualan</a>
    </div>
</form>

<div class="ls-kpi">
    <div><small>Unit terjual · <?php echo $e($nama_periode); ?></small><b><?php echo $K['unit']; ?></b><i><?php echo $K['tunai']; ?> tunai · <?php echo $K['kredit']; ?> kredit</i></div>
    <div><small>Penjualan netto</small><b><?php echo $rp($K['netto']); ?></b><i>diskon <?php echo $rp($K['diskon']); ?> (<?php echo number_format($K['diskon_pct'] * 100, 1, ',', '.'); ?>%)</i></div>
    <div class="info"><small>DPP / pendapatan</small><b><?php echo $rp($K['dpp']); ?></b><i>PPN <?php echo $rp($K['ppn']); ?> · BBN <?php echo $rp($K['bbn']); ?></i></div>
    <div><small>Uang diterima bulan ini</small><b class="text-success"><?php echo $rp($K['terima']); ?></b><i>semua SPK, per tanggal bayar</i></div>
    <div class="warn"><small>Sisa piutang per <?php echo $tg($L['akhir']); ?></small><b class="text-danger"><?php echo $rp($K['piutang']); ?></b><i><?php echo $K['n_piutang']; ?> SPK · <?php echo $K['telat']; ?> lewat jatuh tempo</i></div>
    <div class="amb"><small>Fee mediator + komisi</small><b><?php echo $rp($K['fee'] + $K['komisi']); ?></b><i><?php echo $K['netto'] > 0 ? number_format(100 * ($K['fee'] + $K['komisi']) / $K['netto'], 2, ',', '.') : 0; ?>% dari netto</i></div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="ls-card mb-3">
            <ul class="nav nav-tabs px-2 pt-2" role="tablist">
                <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#t-rinci">Rincian penjualan <span class="badge badge-light border"><?php echo count($L['jual']); ?></span></a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#t-terima">Penerimaan kas <span class="badge badge-light border"><?php echo count($L['terima']); ?></span></a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#t-piutang">Piutang <span class="badge badge-<?php echo $K['telat'] ? 'danger' : 'light border'; ?>"><?php echo count($L['piutang']); ?></span></a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#t-rekap">Rekap sales &amp; tipe</a></li>
            </ul>
            <div class="tab-content p-2">
                <div class="tab-pane fade show active table-responsive" id="t-rinci"><table class="ls-tbl tb-asli">
                    <thead><tr><th>Tgl</th><th>SPK</th><th>Konsumen</th><th>Tipe</th><th>Sales</th><th>Bayar</th><th class="r">Netto</th><th class="r">DPP</th><th class="r">PPN</th><th class="r">BBN</th><th class="r">Diterima</th><th class="r">Sisa</th><th>Status</th></tr></thead>
                    <tbody><?php foreach ($L['jual'] as $r) { ?><tr><td><?php echo $tg($r->tgl_spk); ?></td><td><b><?php echo $e($r->no_spk); ?></b><?php echo $r->id_faktur ? '' : ' <i class="far fa-circle text-muted" title="Belum dijurnal"></i>'; ?></td><td><?php echo $e($r->nama_konsumen); ?></td><td><?php echo $e($r->tipe_kendaraan); ?></td>
                        <td><?php echo $e($r->nama_sales); ?></td><td><?php echo $r->cara_bayar === 'KREDIT' ? 'Kredit · ' . $e($r->leasing) : 'Tunai'; ?></td><td class="r"><?php echo $rp($r->netto); ?></td><td class="r"><?php echo $rp($r->dpp); ?></td><td class="r"><?php echo $rp($r->ppn); ?></td>
                        <td class="r"><?php echo $rp($r->bbn); ?></td><td class="r"><?php echo $rp($r->diterima); ?></td><td class="r <?php echo $r->sisa > 0.5 ? 'text-danger' : ''; ?>"><?php echo $rp($r->sisa); ?></td><td><?php echo $stc($r->status_bayar); ?></td></tr><?php }
                        if ( ! $L['jual']) echo '<tr><td colspan="13" class="text-center text-muted p-4">Belum ada penjualan pada periode ini. Input di menu Penjualan Unit.</td></tr>'; ?></tbody>
                    <?php if ($L['jual']) { ?><tfoot><tr><td colspan="6"><?php echo $K['unit']; ?> unit</td><td class="r"><?php echo $rp($K['netto']); ?></td><td class="r"><?php echo $rp($K['dpp']); ?></td><td class="r"><?php echo $rp($K['ppn']); ?></td><td class="r"><?php echo $rp($K['bbn']); ?></td><td class="r"><?php echo $rp($K['terima_jual']); ?></td><td class="r"><?php echo $rp($K['tagihan'] - $K['terima_jual']); ?></td><td></td></tr></tfoot><?php } ?>
                </table></div>
                <div class="tab-pane fade table-responsive" id="t-terima"><table class="ls-tbl tb-asli">
                    <thead><tr><th>Tanggal</th><th>SPK</th><th>Konsumen</th><th>Jenis</th><th>Metode</th><th>Akun</th><th>No. bukti</th><th class="r">Jumlah</th><th>Jurnal</th></tr></thead>
                    <tbody><?php foreach ($L['terima'] as $b) { ?><tr><td><?php echo $tg($b->tanggal); ?></td><td><?php echo $e($b->pj->no_spk); ?></td><td><?php echo $e($b->pj->nama_konsumen); ?></td><td><?php echo $e(Mod_penjualan_unit::$BAYAR[$b->jenis] . ($b->angsuran_ke ? ' ke-' . $b->angsuran_ke : '')); ?></td>
                        <td><?php echo $e($b->metode); ?></td><td><?php echo $e($b->kode_akun_kas); ?></td><td><?php echo $e($b->no_bukti); ?></td><td class="r"><?php echo $rp($b->jumlah); ?></td><td><?php echo $b->id_pelunasan ? '<i class="fas fa-check-circle text-success"></i>' : '<i class="far fa-circle text-muted"></i>'; ?></td></tr><?php }
                        if ( ! $L['terima']) echo '<tr><td colspan="9" class="text-center text-muted p-4">Tidak ada penerimaan pada periode ini.</td></tr>'; ?></tbody>
                    <?php if ($L['terima']) { ?><tfoot><tr><td colspan="7">Total penerimaan</td><td class="r"><?php echo $rp($K['terima']); ?></td><td></td></tr></tfoot><?php } ?>
                </table></div>
                <div class="tab-pane fade table-responsive" id="t-piutang"><table class="ls-tbl tb-asli">
                    <thead><tr><th>Tgl SPK</th><th>SPK</th><th>Konsumen</th><th>Sales</th><th>Bayar</th><th class="r">Tagihan</th><th class="r">Diterima</th><th class="r">Sisa</th><th class="r">Umur</th><th>Est. lunas</th><th>Status</th></tr></thead>
                    <tbody><?php foreach ($L['piutang'] as $r) { ?><tr<?php echo $r->telat ? ' style="background:#fef2f2"' : ''; ?>><td><?php echo $tg($r->tgl_spk); ?></td><td><?php echo $e($r->no_spk); ?></td><td><?php echo $e($r->nama_konsumen); ?></td><td><?php echo $e($r->nama_sales); ?></td>
                        <td><?php echo $r->cara_bayar === 'KREDIT' ? 'Kredit · ' . $e($r->leasing) : 'Tunai'; ?></td><td class="r"><?php echo $rp($r->tagihan); ?></td><td class="r"><?php echo $rp($r->diterima); ?></td><td class="r text-danger font-weight-bold"><?php echo $rp($r->sisa); ?></td>
                        <td class="r"><?php echo $r->umur; ?> hr</td><td><?php echo $tg($r->tgl_est_lunas); ?><?php echo $r->telat ? '<div class="small text-danger">telat ' . $r->telat . ' hr</div>' : ''; ?></td><td><?php echo $stc($r->status_bayar); ?></td></tr><?php }
                        if ( ! $L['piutang']) echo '<tr><td colspan="11" class="text-center text-muted p-4">Tidak ada piutang terbuka. 👍</td></tr>'; ?></tbody>
                    <?php if ($L['piutang']) { ?><tfoot><tr><td colspan="7">Total sisa piutang</td><td class="r"><?php echo $rp($K['piutang']); ?></td><td colspan="3"></td></tr></tfoot><?php } ?>
                </table></div>
                <div class="tab-pane fade" id="t-rekap"><div class="row">
                    <?php foreach (array('Per sales' => $L['per_sales'], 'Per tipe kendaraan' => $L['per_tipe'], 'Per cara bayar / leasing' => $L['per_bayar'], 'Per cabang' => $L['per_wilayah']) as $jd => $g) { ?>
                    <div class="col-xl-6 mb-3"><h6 class="font-weight-bold small text-uppercase text-muted"><?php echo $jd; ?></h6><table class="ls-tbl tb-asli">
                        <thead><tr><th>Nama</th><th class="r">Unit</th><th class="r">Netto</th><th class="r">Sisa</th><th style="width:28%">Kontribusi</th></tr></thead><tbody>
                        <?php foreach ($g as $x) { $pc = $K['netto'] > 0 ? 100 * $x->netto / $K['netto'] : 0; ?><tr><td><?php echo $e($x->nama); ?></td><td class="r"><?php echo $x->unit; ?></td><td class="r"><?php echo $rp($x->netto); ?></td><td class="r"><?php echo $rp($x->sisa); ?></td>
                            <td><div class="ls-bar-h"><div style="width:<?php echo round($pc); ?>%"></div></div><small><?php echo number_format($pc, 1, ',', '.'); ?>%</small></td></tr><?php } if ( ! $g) echo '<tr><td colspan="5" class="text-muted">–</td></tr>'; ?>
                    </tbody></table></div><?php } ?>
                </div></div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="ls-card p-3 mb-3">
            <h6 class="font-weight-bold mb-2"><i class="fas fa-calculator text-primary mr-1"></i>Untuk akuntansi · <?php echo $e($nama_periode); ?></h6>
            <div class="ls-pl">
                <div><span>Harga jual (OTR)</span><b><?php echo $rp($K['otr']); ?></b></div><div class="in"><span>Diskon</span><b>(<?php echo $rp($K['diskon']); ?>)</b></div>
                <div class="t"><span>Penjualan netto</span><b><?php echo $rp($K['netto']); ?></b></div>
                <div class="in"><span>Titipan BBN (bukan pendapatan)</span><b>(<?php echo $rp($K['bbn']); ?>)</b></div><div class="in"><span>PPN keluaran</span><b>(<?php echo $rp($K['ppn']); ?>)</b></div>
                <div class="t"><span>Pendapatan (DPP)</span><b><?php echo $rp($K['dpp']); ?></b></div>
                <div class="in"><span>Fee mediator</span><b>(<?php echo $rp($K['fee']); ?>)</b></div><div class="in"><span>Komisi sales</span><b>(<?php echo $rp($K['komisi']); ?>)</b></div>
                <div class="t"><span>Pendapatan setelah biaya penjualan</span><b><?php echo $rp($K['dpp'] - $K['fee'] - $K['komisi']); ?></b></div>
            </div>
            <small class="text-muted d-block mt-2">HPP unit tidak termasuk di laporan ini (diambil dari data pembelian / persediaan unit).</small>
        </div>
        <div class="ls-card p-3 mb-3">
            <h6 class="font-weight-bold mb-2"><i class="fas fa-hourglass-half text-danger mr-1"></i>Umur piutang</h6>
            <?php foreach ($L['umur'] as $k => $v) { ?><div class="d-flex justify-content-between small"><span><?php echo $k; ?> hari</span><b><?php echo $rp($v); ?></b></div>
                <div class="ls-bar-h mb-2"><div style="width:<?php echo round(100 * $v / $maxUmur); ?>%;background:<?php echo $k === '0-30' ? '#0f766e' : ($k === '31-60' ? '#d97706' : '#dc2626'); ?>"></div></div><?php } ?>
            <div class="small text-muted">Menunggu pencairan leasing: <b><?php echo $rp($K['piutang_leasing']); ?></b></div>
        </div>
        <div class="ls-card p-3">
            <h6 class="font-weight-bold mb-2"><i class="fas fa-clipboard-check text-success mr-1"></i>Cek tutup bulan</h6>
            <ul class="ls-cek pl-3 mb-0">
                <li class="<?php echo $K['belum_posting'] ? 'text-danger' : 'text-success'; ?>"><?php echo $K['belum_posting'] ? $K['belum_posting'] . ' SPK belum diposting ke akuntansi' : 'Semua SPK sudah diposting ke akuntansi'; ?></li>
                <li class="<?php echo $K['telat'] ? 'text-danger' : 'text-success'; ?>"><?php echo $K['telat'] ? $K['telat'] . ' piutang lewat estimasi pelunasan — tagih' : 'Tidak ada piutang lewat jatuh tempo'; ?></li>
                <?php $tanpaNpwp = count(array_filter($L['jual'], function ($r) { return trim($r->npwp) === '' && $r->ppn > 0; })); ?>
                <li class="<?php echo $tanpaNpwp ? 'text-warning' : 'text-success'; ?>"><?php echo $tanpaNpwp ? $tanpaNpwp . ' SPK ber-PPN belum ada NPWP/NIK (faktur pajak)' : 'NPWP/NIK lengkap untuk faktur pajak'; ?></li>
                <?php $tanpaRangka = count(array_filter($L['jual'], function ($r) { return trim($r->no_rangka) === ''; })); ?>
                <li class="<?php echo $tanpaRangka ? 'text-warning' : 'text-success'; ?>"><?php echo $tanpaRangka ? $tanpaRangka . ' SPK belum ada no. rangka' : 'No. rangka lengkap'; ?></li>
            </ul>
        </div>
    </div>
</div>
</div></section>

<script>
$('#ls-post').on('click', function () {
    if (!confirm('Posting semua penjualan & penerimaan <?php echo $e($nama_periode); ?> yang belum dijurnal ke akuntansi?\n\nDibuat otomatis: faktur piutang (DPP, PPN keluaran, titipan BBN), jurnal fee/komisi, dan jurnal penerimaan kas.')) return;
    var $b = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Memposting…');
    $.post('<?php echo site_url('LaporanSales/posting'); ?>', <?php echo json_encode(array('periode' => $periode, 'wilayah' => $wil, 'sales' => $sales)); ?>, function (r) {
        if (window.Swal) Swal.fire({ icon: r.status ? 'success' : 'warning', title: r.pesan }).then(function () { location.reload(); }); else { alert(r.pesan); location.reload(); }
    }, 'json').fail(function (x) { alert((x.responseJSON && x.responseJSON.pesan) || 'Gagal memposting'); $b.prop('disabled', false).text('Posting ke akuntansi'); });
});
</script>
