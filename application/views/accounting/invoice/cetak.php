<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* v27: cetak invoice (A4 portrait), kop sama dengan dokumen After Sales */
$e = function ($v) { return html_escape(trim((string) $v)); };
$apl = $f->apl; $set = $f->set; $c = $f->cus;
$rp = function ($n) { return function_exists('rp_akt') ? rp_akt($n) : 'Rp. ' . number_format((float) $n, 0, ',', '.'); };
$qty = function ($q) { return rtrim(rtrim(number_format((float) $q, 2, ',', '.'), '0'), ','); };
$terbilang = function ($n) use (&$terbilang) {
    $n = (int) round(abs($n)); $h = array('', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas');
    if ($n < 12) return $h[$n];
    if ($n < 20) return $terbilang($n - 10) . ' belas';
    if ($n < 100) return trim($terbilang(intdiv($n, 10)) . ' puluh ' . $terbilang($n % 10));
    if ($n < 200) return trim('seratus ' . $terbilang($n - 100));
    if ($n < 1000) return trim($terbilang(intdiv($n, 100)) . ' ratus ' . $terbilang($n % 100));
    if ($n < 2000) return trim('seribu ' . $terbilang($n - 1000));
    if ($n < 1000000) return trim($terbilang(intdiv($n, 1000)) . ' ribu ' . $terbilang($n % 1000));
    if ($n < 1000000000) return trim($terbilang(intdiv($n, 1000000)) . ' juta ' . $terbilang($n % 1000000));
    if ($n < 1000000000000) return trim($terbilang(intdiv($n, 1000000000)) . ' miliar ' . $terbilang(fmod($n, 1000000000)));
    return trim($terbilang(intdiv($n, 1000000000000)) . ' triliun ' . $terbilang(fmod($n, 1000000000000)));
};
$st = $e($apl ? preg_replace('/\s+/', ' ', trim((string) $apl->status)) : '');
$st = preg_replace('/(Mercedes-Benz)\s+/i', '$1<br>', $st, 1);
$st = preg_replace('/\b(Truck|Bus)\b/', '<span class="merah">$1</span>', $st);
$dpp = (float) $f->subtotal - (float) $f->diskon;
$alamat = $c ? trim(implode(', ', array_filter(array($c->alamat ?? '', $c->kota ?? '')))) : '';
$npwp = $c ? trim((string) ($c->npwp ?? ($c->no_npwp ?? ''))) : '';
$stamp = ! empty($f->draft) ? 'DRAFT' : ($f->status === 'LUNAS' ? 'LUNAS' : ($f->status === 'BATAL' ? 'BATAL' : ''));
$U = $f->unit ?? null;
$JB = array('TJ' => 'Tanda jadi', 'DP' => 'Uang muka (DP)', 'ANGSURAN_DP' => 'Angsuran DP', 'PELUNASAN' => 'Pelunasan', 'LEASING' => 'Pencairan leasing', 'LAINNYA' => 'Lainnya');
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>Invoice <?php echo $e($f->no_faktur); ?></title>
<style>
@page { size: A4 portrait; margin: 10mm 11mm 12mm; }
* { box-sizing: border-box; }
body { font-family: Arial, Helvetica, sans-serif; font-size: 10px; color: #000; margin: 0; }
.kop { margin-bottom: 8px; } .kop .logo { text-align: center; height: 16mm; } .kop .logo img { height: 16mm; }
.kop .baris { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 3mm; border-bottom: 2px solid #000; padding-bottom: 4px; }
.kop .pt { text-align: left; font-size: 10.5px; line-height: 1.35; } .kop .pt b { font-family: "Corporate A", "Times New Roman", Georgia, serif; font-weight: 400; font-size: 16px; display: block; margin-bottom: 2px; }
.kop .pt .merah { color: #d0021b; } .kop .judul b { font-size: 20px; letter-spacing: 2px; display: block; } .kop .judul span { font-size: 10px; color: #333; }
.dua { display: grid; grid-template-columns: 1.3fr 1fr; gap: 10px; margin: 8px 0; }
.kotak { border: 1px solid #555; border-radius: 3px; padding: 6px 8px; } .kotak h4 { margin: 0 0 3px; font-size: 9px; text-transform: uppercase; color: #444; letter-spacing: .5px; }
.kv { width: 100%; border-collapse: collapse; } .kv td { padding: 1.5px 0; vertical-align: top; } .kv td:first-child { width: 36%; color: #333; }
table.g { width: 100%; border-collapse: collapse; } table.g th, table.g td { border: 1px solid #666; padding: 3px 5px; vertical-align: top; }
table.g th { background: #e9eef3; font-size: 9px; text-transform: uppercase; } thead { display: table-header-group; } tr { page-break-inside: avoid; }
.r { text-align: right; white-space: nowrap; } .c { text-align: center; }
.ref { font-size: 9.5px; margin: 6px 0; } .ref span { display: inline-block; margin-right: 12px; } .ref b { font-weight: 600; }
.total { display: grid; grid-template-columns: 1.3fr 1fr; gap: 10px; margin-top: 6px; page-break-inside: avoid; }
.total table td { padding: 3px 6px; } .total .grand td { font-weight: 700; font-size: 11.5px; background: #f2f4f7; border-top: 2px solid #000; }
.terbilang { font-style: italic; border: 1px dashed #777; padding: 5px 7px; margin-bottom: 6px; }
.bank { border: 1px solid #555; padding: 5px 7px; white-space: pre-line; }
.ttd { display: flex; justify-content: space-between; margin-top: 14px; page-break-inside: avoid; } .ttd div { width: 60mm; text-align: center; } .ttd span { display: block; margin-top: 46px; border-top: 1px solid #000; padding-top: 2px; }
.ket { font-size: 8.5px; color: #333; margin-top: 8px; } .foot { margin-top: 8px; } .foot img { width: 100%; display: block; }
.stempel { position: fixed; top: 92mm; right: 22mm; transform: rotate(-14deg); font-size: 40px; font-weight: 800; letter-spacing: 4px; color: rgba(22, 128, 61, .35); border: 5px solid rgba(22, 128, 61, .35); padding: 2px 16px; border-radius: 8px; }
.stempel.batal { color: rgba(185, 28, 28, .35); border-color: rgba(185, 28, 28, .35); }
.stempel.draft { color: rgba(100, 116, 139, .35); border-color: rgba(100, 116, 139, .35); font-size: 56px; top: 110mm; right: 50mm; }
.unit { margin-top: 8px; display: grid; grid-template-columns: 1fr 1fr; gap: 10px; page-break-inside: avoid; } .unit h5 { margin: 0 0 3px; font-size: 10px; }
.acc { font-size: 8.5px; color: #333; margin-top: 3px; }
@media screen { body { padding: 54px 14px 14px; background: #e9edf2; } .lembar { background: #fff; padding: 10mm 11mm; max-width: 210mm; margin: 0 auto; box-shadow: 0 2px 10px rgba(0,0,0,.12); position: relative; }
  .bar { position: fixed; top: 0; left: 0; right: 0; background: #0f172a; color: #fff; padding: 9px 14px; font: 13px "Segoe UI", Arial; z-index: 9; } .bar button { background: #0e7c86; color: #fff; border: 0; padding: 6px 14px; border-radius: 6px; font-weight: 600; cursor: pointer; } .stempel { position: absolute; } }
@media print { .bar { display: none; } }
</style></head>
<body>
<div class="bar"><button onclick="window.print()">Cetak</button> &nbsp; Invoice <?php echo $e($f->no_faktur); ?> · A4</div>
<div class="lembar">
    <?php if ($stamp) { ?><div class="stempel <?php echo strtolower($stamp) === 'batal' ? 'batal' : (strtolower($stamp) === 'draft' ? 'draft' : ''); ?>"><?php echo $stamp; ?></div><?php } ?>
    <div class="kop">
        <div class="logo"><img src="<?php echo base_url('assets/dist/img/logo_mercedes.png'); ?>" alt="" onerror="this.style.visibility='hidden'"></div>
        <div class="baris">
            <div class="judul"><b><?php echo ! empty($f->draft) ? 'DRAFT INVOICE' : 'INVOICE'; ?></b><span><?php echo ! empty($f->draft) ? 'Draft ' . $e($f->no_faktur) . ' · belum disetujui Finance' : 'No. ' . $e($f->no_faktur); ?></span></div>
            <div class="pt"><b><?php echo $e($apl ? $apl->nama_owner : ''); ?></b><?php echo $st; ?></div>
        </div>
    </div>

    <div class="dua">
        <div class="kotak"><h4>Ditagihkan kepada</h4>
            <div style="font-size:12px;font-weight:700"><?php echo $e($f->kontak); ?></div>
            <?php if ($alamat !== '') { ?><div><?php echo $e($alamat); ?></div><?php } ?>
            <?php if ($c && trim((string) ($c->no_tlp ?? '')) !== '') { ?><div>Telp. <?php echo $e($c->no_tlp); ?></div><?php } ?>
            <?php if ($npwp !== '') { ?><div>NPWP <?php echo $e($npwp); ?></div><?php } ?>
        </div>
        <div class="kotak"><table class="kv">
            <tr><td>No. invoice</td><td><b><?php echo $e($f->no_faktur); ?></b></td></tr>
            <tr><td>Tanggal</td><td><?php echo date('d/m/Y', strtotime($f->tanggal)); ?></td></tr>
            <tr><td>Jatuh tempo</td><td><b><?php echo date('d/m/Y', strtotime($f->jatuh_tempo)); ?></b> (<?php echo max(0, (int) round((strtotime($f->jatuh_tempo) - strtotime($f->tanggal)) / 86400)); ?> hari)</td></tr>
            <?php if ($f->no_referensi !== '') { ?><tr><td>Referensi</td><td><?php echo $e($f->no_referensi); ?></td></tr><?php } ?>
            <?php if ((float) $f->ppn > 0 && trim((string) ($f->no_faktur_pajak ?? '')) !== '') { ?><tr><td>No. Faktur Pajak</td><td><?php echo $e($f->no_faktur_pajak); ?></td></tr><?php } ?>
        </table></div>
    </div>

    <?php foreach ($f->ref as $r) { if ( ! $r) continue; ?>
        <div class="ref"><?php foreach ($r as $k => $v) echo '<span>' . $e($k) . ': <b>' . $e($v) . '</b></span>'; ?></div>
    <?php } ?>

    <table class="g">
        <thead><tr><th class="c" style="width:5%">No</th><th>Uraian</th><th class="c" style="width:8%">Qty</th><th class="r" style="width:17%">Harga satuan</th><th class="r" style="width:19%">Jumlah</th></tr></thead>
        <tbody>
        <?php $i = 0; foreach ($f->detail as $d) { $i++; ?>
            <tr><td class="c"><?php echo $i; ?></td><td><?php echo $e($d->keterangan); ?></td><td class="c"><?php echo $qty($d->qty); ?></td><td class="r"><?php echo $rp($d->harga); ?></td><td class="r"><?php echo $rp($d->jumlah); ?></td></tr>
        <?php } ?>
        </tbody>
    </table>

    <div class="total">
        <div>
            <div class="terbilang"><b>Terbilang:</b> <?php echo ucfirst($terbilang($f->total)); ?> rupiah</div>
            <?php if (trim($set['inv_bank']) !== '') { ?><div class="bank"><b>Pembayaran ke:</b>
<?php echo $e($set['inv_bank']); ?></div><?php } ?>
        </div>
        <table class="g">
            <tr><td>Subtotal</td><td class="r"><?php echo $rp($f->subtotal); ?></td></tr>
            <?php if ((float) $f->diskon > 0) { ?><tr><td>Diskon</td><td class="r"><?php echo $rp(-$f->diskon); ?></td></tr><tr><td>Dasar pengenaan pajak</td><td class="r"><?php echo $rp($dpp); ?></td></tr><?php } ?>
            <tr><td>PPN <?php echo (float) $f->ppn_persen > 0 ? rtrim(rtrim(number_format($f->ppn_persen, 2, ',', '.'), '0'), ',') . '%' : ''; ?></td><td class="r"><?php echo $rp($f->ppn); ?></td></tr>
            <tr class="grand"><td>TOTAL</td><td class="r"><?php echo $rp($f->total); ?></td></tr>
            <?php if ((float) $f->terbayar > 0 && $f->status !== 'BATAL') { ?><tr><td>Sudah dibayar</td><td class="r"><?php echo $rp($f->terbayar); ?></td></tr><tr><td><b>Sisa tagihan</b></td><td class="r"><b><?php echo $rp((float) $f->total - (float) $f->terbayar); ?></b></td></tr><?php } ?>
        </table>
    </div>

    <?php if ($U) { ?>
    <div class="unit">
        <div><h5>Rincian harga kendaraan</h5><table class="g">
            <tr><td>Harga on the road</td><td class="r"><?php echo $rp($U->harga_otr); ?></td></tr>
            <?php if ((float) $U->diskon > 0) { ?><tr><td>Diskon</td><td class="r"><?php echo $rp(-$U->diskon); ?></td></tr><?php } ?>
            <?php if ((float) $U->bbn > 0) { ?><tr><td>Titipan BBN / biro jasa (tanpa PPN)</td><td class="r"><?php echo $rp($U->bbn); ?></td></tr><?php } ?>
            <tr><td>DPP kendaraan</td><td class="r"><?php echo $rp($U->dpp); ?></td></tr>
            <tr><td>PPN <?php echo $e($U->ppn_persen + 0); ?>%</td><td class="r"><?php echo $rp($U->ppn); ?></td></tr>
            <tr class="grand"><td><b>Total harga</b></td><td class="r"><b><?php echo $rp($U->tagihan); ?></b></td></tr>
        </table></div>
        <div><h5>Pembayaran &amp; piutang</h5><table class="g">
            <?php foreach ($U->bayar as $b) { ?><tr><td><?php echo date('d/m/Y', strtotime($b->tanggal)); ?> · <?php echo $e($JB[$b->jenis] ?? $b->jenis); ?></td><td class="r"><?php echo $rp($b->jumlah); ?></td></tr><?php } ?>
            <?php if ( ! $U->bayar) { ?><tr><td colspan="2">Belum ada pembayaran.</td></tr><?php } ?>
            <tr><td>Total diterima</td><td class="r"><?php echo $rp($U->diterima); ?></td></tr>
            <tr class="grand"><td><b>Sisa piutang</b></td><td class="r"><b><?php echo $rp(max(0, $U->sisa)); ?></b></td></tr>
            <?php if ($U->cara_bayar === 'KREDIT' && $U->leasing_cair <= 0 && $U->sisa > 0) { ?><tr><td colspan="2">Sisa dibayar melalui leasing <?php echo $e($U->leasing); ?><?php echo $U->tgl_est_lunas ? ', estimasi ' . date('d/m/Y', strtotime($U->tgl_est_lunas)) : ''; ?>.</td></tr><?php } ?>
        </table></div>
    </div>
    <?php } ?>

    <div class="ttd">
        <div>Diterima oleh,<span>( ........................ )</span></div>
        <div><?php echo $e($apl ? $apl->nama_owner : ''); ?><span><?php echo $e($set['inv_ttd_nama'] ?: '........................'); ?><br><?php echo $e($set['inv_ttd_jabatan']); ?></span></div>
    </div>
    <?php if ( ! empty($f->info) && $f->info->acc_pada) { ?><div class="acc">Disetujui (ACC) oleh <?php echo $e($f->info->acc_oleh); ?>, <?php echo date('d/m/Y H:i', strtotime($f->info->acc_pada)); ?>.</div><?php } ?>
    <?php if (trim($set['inv_catatan']) !== '') { ?><div class="ket"><?php echo $e($set['inv_catatan']); ?></div><?php } ?>
    <?php if ($apl && trim((string) $apl->footer) !== '') { ?><div class="foot"><img src="<?php echo base_url('assets/foto/logo/' . rawurlencode($apl->footer)); ?>" alt="" onerror="this.parentNode.style.display='none'"></div><?php } ?>
</div>
<?php if (empty($f->draft)) { ?><script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script><?php } ?>
</body></html>
