<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* v28: cetak Berita Acara Serah Terima kendaraan (A4) dengan kop After Sales */
$e = function ($v) { return html_escape(trim((string) $v)); };
$st = $e($apl ? preg_replace('/\s+/', ' ', trim((string) $apl->status)) : '');
$st = preg_replace('/(Mercedes-Benz)\s+/i', '$1<br>', $st, 1);
$st = preg_replace('/\b(Truck|Bus)\b/', '<span class="merah">$1</span>', $st);
$hari = array('Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')[(int) date('w', strtotime($b->tanggal))];
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title><?php echo $e($b->no_bast); ?></title>
<style>
@page { size: A4 portrait; margin: 11mm 12mm 12mm; } * { box-sizing: border-box; }
body { font-family: Arial, Helvetica, sans-serif; font-size: 10.5px; color: #000; margin: 0; }
.kop .logo { text-align: center; height: 16mm; } .kop .logo img { height: 16mm; }
.kop .baris { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 3mm; border-bottom: 2px solid #000; padding-bottom: 4px; }
.kop .pt b { font-family: "Corporate A", "Times New Roman", Georgia, serif; font-weight: 400; font-size: 16px; display: block; } .kop .pt { font-size: 10.5px; line-height: 1.35; } .merah { color: #d0021b; }
.kop .judul b { font-size: 15px; display: block; } .kop .judul span { font-size: 10px; color: #333; }
table { width: 100%; border-collapse: collapse; } .g th, .g td { border: 1px solid #666; padding: 4px 6px; } .g th { background: #e9eef3; text-align: left; font-size: 9.5px; text-transform: uppercase; }
.kv td { padding: 2px 0; vertical-align: top; } .kv td:first-child { width: 32%; }
h4 { margin: 10px 0 4px; font-size: 11px; text-transform: uppercase; }
.ok { font-weight: 700; } .ttd { display: flex; justify-content: space-between; margin-top: 18px; } .ttd div { width: 62mm; text-align: center; } .ttd span { display: block; margin-top: 52px; border-top: 1px solid #000; padding-top: 2px; }
.foto { margin-top: 8px; text-align: center; } .foto img { max-width: 100%; max-height: 80mm; border: 1px solid #999; } .foot { margin-top: 8px; } .foot img { width: 100%; }
@media screen { body { padding: 50px 14px 14px; background: #e9edf2; } .lembar { background: #fff; padding: 11mm 12mm; max-width: 210mm; margin: 0 auto; box-shadow: 0 2px 10px rgba(0,0,0,.12); }
  .bar { position: fixed; top: 0; left: 0; right: 0; background: #0f172a; color: #fff; padding: 9px 14px; font: 13px "Segoe UI", Arial; } .bar button { background: #0e7c86; color: #fff; border: 0; padding: 6px 14px; border-radius: 6px; font-weight: 600; cursor: pointer; } }
@media print { .bar { display: none; } }
</style></head><body>
<div class="bar"><button onclick="window.print()">Cetak</button> &nbsp; <?php echo $e($b->no_bast); ?></div>
<div class="lembar">
    <div class="kop"><div class="logo"><img src="<?php echo base_url('assets/dist/img/logo_mercedes.png'); ?>" alt="" onerror="this.style.visibility='hidden'"></div>
        <div class="baris"><div class="judul"><b>BERITA ACARA SERAH TERIMA KENDARAAN</b><span>No. <?php echo $e($b->no_bast); ?> · SPK <?php echo $e($p->no_spk); ?></span></div>
            <div class="pt"><b><?php echo $e($apl ? $apl->nama_owner : ''); ?></b><?php echo $st; ?></div></div></div>
    <p>Pada hari <b><?php echo $hari; ?></b>, tanggal <b><?php echo date('d/m/Y', strtotime($b->tanggal)); ?></b> pukul <b><?php echo date('H:i', strtotime($b->tanggal)); ?></b><?php echo $b->lokasi_serah ? ', bertempat di <b>' . $e($b->lokasi_serah) . '</b>' : ''; ?>, telah dilakukan serah terima kendaraan dengan data sebagai berikut:</p>
    <table class="g"><tr><th colspan="2">Data kendaraan</th><th colspan="2">Data pemesan</th></tr>
        <tr><td style="width:18%">Tipe</td><td><?php echo $e($p->tipe_kendaraan); ?></td><td style="width:18%">Nama</td><td><?php echo $e($p->nama_konsumen); ?></td></tr>
        <tr><td>No. rangka</td><td><?php echo $e($p->no_rangka); ?></td><td>Alamat</td><td><?php echo $e($cus ? trim($cus->alamat . ', ' . $cus->kota, ', ') : ''); ?></td></tr>
        <tr><td>No. mesin</td><td><?php echo $e($p->no_mesin); ?></td><td>Pembayaran</td><td><?php echo $p->cara_bayar === 'KREDIT' ? 'Kredit · ' . $e($p->leasing) : 'Tunai'; ?></td></tr>
        <tr><td>Tahun / warna</td><td><?php echo $e(trim($p->thn_produksi . ' / ' . $p->warna, ' /')); ?></td><td>KM / BBM</td><td><?php echo $e(trim($b->km . ' km / ' . $b->bbm, ' /')); ?></td></tr>
    </table>
    <h4>Kelengkapan</h4>
    <table class="g"><tr><th>Item</th><th style="width:22%">Status</th><th>Item</th><th style="width:22%">Status</th></tr>
        <?php $ks = array_keys($K); for ($i = 0; $i < count($ks); $i += 2) { echo '<tr>'; foreach (array($ks[$i], $ks[$i + 1] ?? null) as $k) { if ($k === null) { echo '<td></td><td></td>'; continue; } $sv = $isi[$k] ?? 'ADA';
            echo '<td>' . $e($K[$k]) . '</td><td class="' . ($sv === 'ADA' ? 'ok' : '') . '">' . ($sv === 'ADA' ? '&#10004; ' : ($sv === 'MENYUSUL' ? '&#9203; ' : '&ndash; ')) . $e($S[$sv]) . '</td>'; } echo '</tr>'; } ?>
    </table>
    <?php if ($b->catatan) { ?><h4>Catatan kondisi</h4><p style="margin:0"><?php echo nl2br($e($b->catatan)); ?></p><?php } ?>
    <p>Kendaraan telah diterima dalam keadaan baik dan lengkap sesuai daftar di atas. Kelengkapan berstatus <i>Menyusul</i> akan diserahkan kemudian dengan tanda terima tersendiri.</p>
    <div class="ttd">
        <div>Yang menyerahkan,<br><?php echo $e($apl ? $apl->nama_owner : ''); ?><span><?php echo $e($b->diserahkan_oleh ?: '........................'); ?></span></div>
        <div>Yang menerima,<br><?php echo $e($b->hubungan ?: 'Pemesan'); ?><span><?php echo $e($b->penerima); ?><?php echo $b->no_identitas ? '<br><small>KTP/SIM ' . $e($b->no_identitas) . '</small>' : ''; ?></span></div>
    </div>
    <?php if ($b->foto) { ?><div class="foto"><img src="<?php echo site_url('BastUnit/foto/' . $p->id); ?>" alt="Foto serah terima"></div><?php } ?>
    <?php if ($apl && trim((string) $apl->footer) !== '') { ?><div class="foot"><img src="<?php echo base_url('assets/foto/logo/' . rawurlencode($apl->footer)); ?>" alt="" onerror="this.parentNode.style.display='none'"></div><?php } ?>
</div></body></html>
