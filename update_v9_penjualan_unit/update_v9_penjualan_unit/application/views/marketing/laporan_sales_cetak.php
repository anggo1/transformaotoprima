<?php defined('BASEPATH') OR exit('No direct script access allowed');
$e = function ($s) { return html_escape((string) $s); };
$rp = function ($v) { return number_format((float) $v, 0, ',', '.'); };
$tg = function ($d) { return $d ? date('d/m/Y', strtotime($d)) : '–'; };
$K = $L['kpi'];
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Laporan Penjualan Sales <?php echo $e($nama_periode); ?></title>
<style>
@page { size: A4 landscape; margin: 10mm; }
body { font: 10px/1.35 Arial, Helvetica, sans-serif; color: #0f172a; margin: 0; }
h1 { font-size: 15px; margin: 0; } h2 { font-size: 11px; margin: 10px 0 4px; color: #0f766e; text-transform: uppercase; letter-spacing: .04em; }
.kop { display: flex; justify-content: space-between; border-bottom: 2px solid #0f766e; padding-bottom: 6px; margin-bottom: 8px; }
.kop small { color: #475569; }
.kpi { display: grid; grid-template-columns: repeat(6, 1fr); gap: 6px; }
.kpi div { border: 1px solid #cbd5e1; border-radius: 4px; padding: 5px 7px; } .kpi span { display: block; color: #64748b; font-size: 9px; } .kpi b { font-size: 12px; }
table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid #cbd5e1; padding: 3px 4px; } th { background: #0f766e; color: #fff; font-size: 9px; }
td.r { text-align: right; white-space: nowrap; } tfoot td { font-weight: bold; background: #f1f5f9; }
.dua { display: grid; grid-template-columns: 1.1fr 1fr; gap: 12px; }
.ttd { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 18px; text-align: center; } .ttd div { height: 70px; display: flex; flex-direction: column; justify-content: space-between; }
.merah { color: #b91c1c; } .kecil { color: #64748b; font-size: 9px; }
</style></head>
<body>
<div class="kop"><div><h1>LAPORAN PENJUALAN SALES KE BAGIAN AKUNTANSI</h1><small><?php echo $e($apl->nama_owner ?? 'PT. Transforma Oto Prima'); ?> · Periode <?php echo $e($nama_periode); ?> (<?php echo $tg($L['awal']) . ' – ' . $tg($L['akhir']); ?>) · <?php echo $wil ? 'Cabang ' . $e($wil) : 'Semua cabang'; ?><?php echo $sales ? ' · Sales ' . $e($sales) : ''; ?></small></div>
    <div class="kecil" style="text-align:right">Dicetak <?php echo date('d/m/Y H:i'); ?><br>oleh <?php echo $e($user); ?></div></div>

<div class="kpi">
    <div><span>Unit terjual</span><b><?php echo $K['unit']; ?></b> <span><?php echo $K['tunai']; ?> tunai · <?php echo $K['kredit']; ?> kredit</span></div>
    <div><span>Penjualan netto</span><b><?php echo $rp($K['netto']); ?></b></div>
    <div><span>DPP · PPN · BBN</span><b><?php echo $rp($K['dpp']); ?></b><span>PPN <?php echo $rp($K['ppn']); ?> · BBN <?php echo $rp($K['bbn']); ?></span></div>
    <div><span>Uang diterima bulan ini</span><b><?php echo $rp($K['terima']); ?></b></div>
    <div><span>Sisa piutang akhir bulan</span><b class="merah"><?php echo $rp($K['piutang']); ?></b><span><?php echo $K['n_piutang']; ?> SPK · <?php echo $K['telat']; ?> telat</span></div>
    <div><span>Fee mediator + komisi</span><b><?php echo $rp($K['fee'] + $K['komisi']); ?></b></div>
</div>

<h2>Rincian penjualan</h2>
<table><thead><tr><th>No</th><th>Tgl SPK</th><th>No. SPK</th><th>Konsumen</th><th>Tipe / No. rangka</th><th>Sales</th><th>Bayar</th><th>OTR</th><th>Diskon</th><th>Netto</th><th>BBN</th><th>DPP</th><th>PPN</th><th>Diterima</th><th>Sisa</th><th>Fee + komisi</th><th>Status</th></tr></thead><tbody>
<?php foreach ($L['jual'] as $i => $r) { ?><tr><td><?php echo $i + 1; ?></td><td><?php echo $tg($r->tgl_spk); ?></td><td><?php echo $e($r->no_spk); ?></td><td><?php echo $e($r->nama_konsumen); ?></td><td><?php echo $e($r->tipe_kendaraan); ?><br><span class="kecil"><?php echo $e($r->no_rangka); ?></span></td>
<td><?php echo $e($r->nama_sales); ?></td><td><?php echo $r->cara_bayar === 'KREDIT' ? 'Kredit ' . $e($r->leasing) : 'Tunai'; ?></td><td class="r"><?php echo $rp($r->harga_otr); ?></td><td class="r"><?php echo $rp($r->diskon); ?></td><td class="r"><?php echo $rp($r->netto); ?></td>
<td class="r"><?php echo $rp($r->bbn); ?></td><td class="r"><?php echo $rp($r->dpp); ?></td><td class="r"><?php echo $rp($r->ppn); ?></td><td class="r"><?php echo $rp($r->diterima); ?></td><td class="r <?php echo $r->sisa > 0.5 ? 'merah' : ''; ?>"><?php echo $rp($r->sisa); ?></td>
<td class="r"><?php echo $rp($r->biaya_jual); ?></td><td><?php echo $e($r->status_bayar); ?></td></tr><?php } if ( ! $L['jual']) echo '<tr><td colspan="17" style="text-align:center">Tidak ada penjualan.</td></tr>'; ?>
</tbody><tfoot><tr><td colspan="7">TOTAL</td><td class="r"><?php echo $rp($K['otr']); ?></td><td class="r"><?php echo $rp($K['diskon']); ?></td><td class="r"><?php echo $rp($K['netto']); ?></td><td class="r"><?php echo $rp($K['bbn']); ?></td><td class="r"><?php echo $rp($K['dpp']); ?></td><td class="r"><?php echo $rp($K['ppn']); ?></td><td class="r"><?php echo $rp($K['terima_jual']); ?></td><td class="r"><?php echo $rp($K['tagihan'] - $K['terima_jual']); ?></td><td class="r"><?php echo $rp($K['fee'] + $K['komisi']); ?></td><td></td></tr></tfoot></table>

<div class="dua">
<div><h2>Penerimaan kas bulan ini</h2>
<table><thead><tr><th>Tanggal</th><th>SPK</th><th>Konsumen</th><th>Jenis</th><th>Akun</th><th>Jumlah</th></tr></thead><tbody>
<?php foreach ($L['terima'] as $b) { ?><tr><td><?php echo $tg($b->tanggal); ?></td><td><?php echo $e($b->pj->no_spk); ?></td><td><?php echo $e($b->pj->nama_konsumen); ?></td><td><?php echo $e(Mod_penjualan_unit::$BAYAR[$b->jenis]); ?></td><td><?php echo $e($b->kode_akun_kas); ?></td><td class="r"><?php echo $rp($b->jumlah); ?></td></tr><?php } if ( ! $L['terima']) echo '<tr><td colspan="6" style="text-align:center">–</td></tr>'; ?>
</tbody><tfoot><tr><td colspan="5">TOTAL</td><td class="r"><?php echo $rp($K['terima']); ?></td></tr></tfoot></table></div>
<div><h2>Piutang terbuka per <?php echo $tg($L['akhir']); ?></h2>
<table><thead><tr><th>SPK</th><th>Konsumen</th><th>Bayar</th><th>Sisa</th><th>Umur</th><th>Est. lunas</th></tr></thead><tbody>
<?php foreach ($L['piutang'] as $r) { ?><tr><td><?php echo $e($r->no_spk); ?></td><td><?php echo $e($r->nama_konsumen); ?></td><td><?php echo $r->cara_bayar === 'KREDIT' ? $e($r->leasing) : 'Tunai'; ?></td><td class="r merah"><?php echo $rp($r->sisa); ?></td><td class="r"><?php echo $r->umur; ?> hr</td><td><?php echo $tg($r->tgl_est_lunas); ?><?php echo $r->telat ? ' <b class="merah">(telat ' . $r->telat . ')</b>' : ''; ?></td></tr><?php } if ( ! $L['piutang']) echo '<tr><td colspan="6" style="text-align:center">Tidak ada piutang terbuka</td></tr>'; ?>
</tbody><tfoot><tr><td colspan="3">TOTAL</td><td class="r"><?php echo $rp($K['piutang']); ?></td><td colspan="2"></td></tr></tfoot></table></div>
</div>

<div class="ttd"><div><span>Dibuat oleh,<br>Admin Sales</span><span>(......................................)</span></div><div><span>Diperiksa,<br>Kepala Cabang / Sales Manager</span><span>(......................................)</span></div><div><span>Diterima,<br>Bagian Akuntansi</span><span>(......................................)</span></div></div>
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
</body></html>
