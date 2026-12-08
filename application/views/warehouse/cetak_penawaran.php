<?php defined('BASEPATH') OR exit('No direct script access allowed');
/*
 * Cetak Estimasi Penawaran Sparepart (gudang) - halaman mandiri A4.
 * Kop, data customer, kotak referensi, data kendaraan, tanda tangan & footer memakai konsep yang sama
 * dengan dokumen After Sales (service/report_service/cetak_dokumen.php).
 * Bagian bawah mengikuti Form_Penawaran_Sparepart_Surabaya.xlsx.
 * Variabel: $k (header penawaran), $det, $note, $cus, $use (Service Appointment terikat / null), $pr (part request WO tsb), $apl, $modal
 */
$e = function ($s) { return html_escape(trim((string) $s)); };
$okTgl = function ($t) { return $t && substr((string) $t, 0, 4) !== '0000' && strtotime((string) $t) !== false; };
$tg = function ($t) use ($okTgl) { return $okTgl($t) ? date('d/m/Y', strtotime($t)) : ''; };
$jm = function ($t) { return $t !== null && trim((string) $t) !== '' && substr((string) $t, 0, 5) !== '00:00' ? substr((string) $t, 0, 5) : ''; };
// rupiah format akuntansi: "Rp." rata kiri, angka rata kanan (v19)
$rp = function ($n) { return rp_akt((float) $n); };
$blank = function ($n, $kol) { $h = ''; for ($i = 0; $i < $n; $i++) $h .= '<tr class="kosong">' . str_repeat('<td>&nbsp;</td>', $kol) . '</tr>'; return $h; };
$base = rtrim(base_url(), '/') . '/';
$modal = ! empty($modal);
// v28: dipakai juga untuk penawaran After Sales (mode SV): baris jasa (labour) + part dalam satu format
$mode = isset($mode) && $mode === 'SV' ? 'SV' : 'SP';
$judul = $mode === 'SV' ? 'Estimasi Penawaran Service' : 'Estimasi Penawaran Sparepart';
$c = $cus;
// data kendaraan: bila penawaran terikat Service Appointment (Use On) ambil dari appointment, isian penawaran dipakai bila kosong
$v = array(
    'reg' => $use && trim((string) $use->no_pol) !== '' ? $use->no_pol : $k->no_reg,
    'vin' => $use && trim((string) $use->vin) !== '' ? $use->vin : $k->no_vin,
    'type' => $use && trim((string) $use->type) !== '' ? $use->type : $k->sales_design,
    'terima' => $use ? trim($tg($use->date_open_wo) . ' ' . $jm($use->clockin)) : $k->date_received,
    'km' => $use && trim((string) $use->mileage) !== '' ? $use->mileage : $k->millage,
    'mesin' => $use && trim((string) $use->engine_no) !== '' ? $use->engine_no : $k->engine_no,
    'akun' => $k->acc_no,
    'oleh' => $use && trim((string) $use->sa_name) !== '' ? $use->sa_name : $k->received_by,
    'routing' => $k->routing_no,
    'last' => $k->last_km,
    'regdate' => $k->date_of_regis,
);
if ($use) {
    $ls = trim($tg($use->last_service_date ?? null) . (trim((string) ($use->last_mileage ?? '')) !== '' ? ' / ' . trim($use->last_mileage) : ''), ' /');
    if ($ls !== '') $v['last'] = $ls;
    if ($okTgl($use->reg_date ?? null)) $v['regdate'] = $tg($use->reg_date);
}
// total (rumus sama dengan form Excel): Total = part + oil + labour + travel; Grand = Total + PPN - DP + ongkos kirim
$subPart = 0; $subOil = 0; $subLabour = 0;
$netto = function ($d) { $h = (float) $d->harga_net > 0 ? (float) $d->harga_net : (float) $d->harga; return $h; };
$jumlahBaris = function ($d) use ($mode, $netto) { return $mode === 'SV' ? $netto($d) * (float) str_replace(',', '.', (string) $d->jumlah) : (float) $d->total_harga; };
foreach ($det as $d) {
    $t = $jumlahBaris($d);
    if (($d->validasi_jenis ?? '') === 'S') { $subLabour += $t; continue; }
    $oli = preg_match('/\b(OIL|OLI|ENGINE OIL|GREASE)\b/i', (string) $d->nama_part . ' ' . (string) ($d->nama_kategori ?? ''));
    if ($oli) $subOil += $t; else $subPart += $t;
}
$travel = 0;
$total = $subPart + $subOil + $subLabour + $travel;
$ppnP = (float) str_replace(',', '.', (string) $k->ppn);
$nPpn = round($total * $ppnP / 100);
$dp = isset($k->potongan_dp) ? (float) $k->potongan_dp : 0;
$ongkir = (float) str_replace(array('.', ','), '', (string) $k->bea_kirim);
$grand = $total + $nPpn - $dp + $ongkir;
$st = $e($apl ? preg_replace('/\s+/', ' ', trim((string) $apl->status)) : '');
$st = preg_replace('/(Mercedes-Benz)\s+/i', '$1<br>', $st, 1);
$st = preg_replace('/\b(Truck|Bus)\b/', '<span class="merah">$1</span>', $st);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title><?php echo $judul . ' ' . $e($k->kode_estimasi_penawaran); ?></title>
<style>
    @page {
        size: A4 portrait;
        margin: 10mm 11mm 12mm;
    }

    * {
        box-sizing: border-box;
    }

    html,
    body {
        margin: 0;
        padding: 0;
    }

    body {
        font-family: Arial, Helvetica, sans-serif;
        font-size: 10.5px;
        color: #000;
        line-height: 1.3;
    }

    .hal {
        width: 188mm;
        margin: 0 auto;
    }

    /* kop standar Mercedes-Benz: logo bintang paling atas, judul kiri, identitas dealer kanan */
    .kop {
        margin-bottom: 8px;
    }

    .kop .logo {
        text-align: center;
        height: 17mm;
    }

    .kop .logo img {
        height: 17mm;
    }

    .kop .baris {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-top: 4mm;
    }

    .kop .pt {
        text-align: left;
        font-size: 10.5px;
        line-height: 1.35;
    }

    .kop .pt b {
        font-family: "Corporate A", "Times New Roman", Georgia, serif;
        font-weight: 400;
        font-size: 16px;
        display: block;
        margin-bottom: 2px;
    }

    .kop .pt .merah {
        color: #d0021b;
    }

    .kop .judul b {
        font-size: 13px;
        display: block;
    }

    .kop .judul span {
        font-size: 9.5px;
        color: #333;
    }

    .wr .kv td {
        border: 0;
        padding: 2px 3px;
    }

    .wr .kv td:nth-child(even) {
        border-bottom: 1px solid #000;
    }

    .ttd2 {
        margin-top: 12px;
        page-break-inside: avoid;
    }

    .ttd2 .k {
        display: grid;
        grid-template-columns: repeat(var(--n, 2), 1fr);
        text-align: center;
    }

    .ttd2 .h {
        font-weight: 700;
        font-size: 11px;
    }

    .ttd2 .nm {
        margin-top: 46px;
        font-size: 10.5px;
    }

    .ttd2 .ln {
        border-top: 1.5px solid #000;
        margin-top: 2px;
    }

    .ttd2 .sub {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        font-size: 9px;
        padding-top: 2px;
    }

    h4 {
        margin: 8px 0 3px;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    .g td,
    .g th {
        border: 1px solid #000;
        padding: 3px 5px;
        vertical-align: top;
    }

    .g th {
        background: #e9eef3;
        font-weight: 700;
        text-align: left;
        font-size: 9.5px;
    }

    .lbl {
        display: block;
        font-size: 8.5px;
        color: #333;
        text-transform: uppercase;
        letter-spacing: .02em;
    }

    .val {
        display: block;
        font-weight: 700;
        font-size: 11px;
        min-height: 13px;
    }

    .dua {
        display: grid;
        grid-template-columns: 1.25fr 1fr;
        gap: 6px;
        align-items: start;
    }

    .kv td {
        padding: 1.5px 3px;
        vertical-align: top;
    }

    .kv td:first-child {
        width: 33%;
        color: #333;
    }

    .ref td {
        border: 1px solid #000;
        padding: 3px 5px;
        text-align: center;
    }

    .c {
        text-align: center;
    }

    .r {
        text-align: right;
        white-space: nowrap;
    }

    .b {
        font-weight: 700;
    }

    tr.kosong td {
        height: 17px;
    }

    .cb {
        display: inline-block;
        width: 11px;
        height: 11px;
        border: 1px solid #000;
        text-align: center;
        line-height: 10px;
        font-size: 10px;
        vertical-align: -2px;
        margin-right: 3px;
    }

    .ket {
        font-size: 9px;
        text-align: justify;
    }

    .ttd {
        display: grid;
        grid-template-columns: repeat(var(--n, 2), 1fr);
        gap: 18px;
        margin-top: 10px;
        text-align: center;
        page-break-inside: avoid;
    }

    .ttd span {
        display: block;
        margin-top: 42px;
        border-top: 1px solid #000;
        padding-top: 2px;
    }

    .foot {
        margin-top: 8px;
    }

    .foot img {
        width: 100%;
        display: block;
    }

    .fuel {
        display: flex;
        justify-content: space-between;
        border: 1px solid #000;
        padding: 3px 6px;
        font-weight: 700;
    }

    .garis {
        border-bottom: 1px solid #000;
        height: 17px;
    }

    .pecah {
        page-break-before: always;
    }

    .total td {
        font-weight: 700;
        background: #f2f4f7;
    }

    @media screen {
        body {
            background: #e9edf2;
            padding: 62px 0 20px;
        }

        .hal {
            background: #fff;
            padding: 10mm 11mm;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .15);
            width: 210mm;
            margin-bottom: 14px;
        }

        .bar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: #0f172a;
            color: #fff;
            padding: 10px 16px;
            display: flex;
            gap: 10px;
            align-items: center;
            font: 13px "Segoe UI", Arial, sans-serif;
            z-index: 9;
        }

        .bar button,
        .bar a {
            background: #0e7c86;
            color: #fff;
            border: 0;
            padding: 7px 14px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
        }

        .bar a {
            background: #334155;
        }

        .bar span {
            opacity: .8;
            margin-left: auto;
        }
    }

    @media print {
        .bar {
            display: none;
        }
    }

    @media screen {
        body.di-modal {
            padding: 12px 0;
            background: #e9edf2;
        }
    }
    </style>    <style>
    .kuning { background: #fff59d; }
    .catatan td { border: 0; padding: 0 4px; font-size: 9.5px; line-height: 1.35; }
    .tot td { border: 1px solid #000; padding: 3px 6px; }
    .tot .gt td { background: #111; color: #fff; font-weight: 700; }
    .salam { display: grid; grid-template-columns: 1fr 1fr; margin-top: 14px; page-break-inside: avoid; }
    .salam .kol { text-align: center; }
    .salam .ruang { height: 52px; }
    .salam .garis2 { border-top: 1px solid #000; width: 70%; margin: 0 auto; padding-top: 2px; }
    </style>
</head>

<body<?php echo $modal ? ' class="di-modal"' : ''; ?>>
    <?php if ( ! $modal) { ?>
    <div class="bar">
        <button onclick="window.print()">Cetak</button>
        <span>Penawaran <?php echo $e($k->kode_estimasi_penawaran); ?> · A4 · skala 100%</span>
    </div>
    <?php } ?>
    <div class="hal">
        <div class="kop">
            <div class="logo"><img src="<?php echo $base; ?>assets/dist/img/logo_mercedes.png" alt="" onerror="this.style.visibility='hidden'"></div>
            <div class="baris">
                <div class="judul"><b><?php echo $judul; ?></b><span>No. <?php echo $e($k->kode_estimasi_penawaran); ?><?php echo ! empty($k->use_on) ? ' · WO ' . $e($k->use_on) : ''; ?> · <?php echo $tg($k->tgl_estimasi_penawaran); ?></span></div>
                <div class="pt"><b><?php echo $e($apl ? $apl->nama_owner : ''); ?></b><?php echo $st; ?></div>
            </div>
        </div>

        <div class="dua">
            <table class="kv">
                <tr><td>Customer name</td><td class="b">: <?php echo $e($c ? $c->nama_cus : ''); ?></td></tr>
                <tr><td>Address</td><td>: <?php echo $e($c ? $c->alamat : ''); ?></td></tr>
                <tr><td>City</td><td>: <?php echo $e($c ? $c->kota : ''); ?></td></tr>
                <tr><td>Up</td><td>: <?php echo $e($c ? $c->tlp_person : ''); ?></td></tr>
                <tr><td>Telp / mobile</td><td>: <?php echo $e($c ? $c->no_tlp : ''); ?></td></tr>
            </table>
            <table class="ref">
                <tr><td colspan="3" class="b">For reference please quote the following no.</td></tr>
                <tr><td style="width:34%">Quotation no.</td><td colspan="2" class="b" style="font-size:13px"><?php echo $e($k->kode_estimasi_penawaran); ?></td></tr>
                <tr>
                    <td><span class="lbl">Date</span><?php echo $tg($k->tgl_estimasi_penawaran); ?></td>
                    <td><span class="lbl">Customer no.</span><?php echo $e($k->id_customer); ?></td>
                    <td style="width:20%"><span class="lbl">Page</span>1 / 1</td>
                </tr>
            </table>
        </div>

        <table class="g" style="margin-top:6px">
            <tr>
                <td style="width:25%"><span class="lbl">Registration no.</span><span class="val"><?php echo $e($v['reg']) ?: '&nbsp;'; ?></span></td>
                <td style="width:25%"><span class="lbl">Chassis no. / VIN</span><span class="val"><?php echo $e($v['vin']) ?: '&nbsp;'; ?></span></td>
                <td style="width:25%"><span class="lbl">Sales designation</span><span class="val"><?php echo $e($v['type']) ?: '&nbsp;'; ?></span></td>
                <td><span class="lbl">Reception date / time</span><span class="val"><?php echo $e($v['terima']) ?: '&nbsp;'; ?></span></td>
            </tr>
            <tr>
                <td><span class="lbl">Mileage / km</span><span class="val"><?php echo $e($v['km']) ?: '&nbsp;'; ?></span></td>
                <td><span class="lbl">Engine no.</span><span class="val"><?php echo $e($v['mesin']) ?: '&nbsp;'; ?></span></td>
                <td><span class="lbl">Account no.</span><span class="val"><?php echo $e($v['akun']) ?: '&nbsp;'; ?></span></td>
                <td><span class="lbl">Received by</span><span class="val"><?php echo $e($v['oleh']) ?: '&nbsp;'; ?></span></td>
            </tr>
            <tr>
                <td><span class="lbl">Routing no.</span><span class="val"><?php echo $e($v['routing']) ?: '&nbsp;'; ?></span></td>
                <td><span class="lbl">Last service date / mileage</span><span class="val"><?php echo $e($v['last']) ?: '&nbsp;'; ?></span></td>
                <td><span class="lbl">Date of 1st registration</span><span class="val"><?php echo $e($v['regdate']) ?: '&nbsp;'; ?></span></td>
                <td><span class="lbl">Deadline / time</span><span class="val"><?php echo $use ? trim($tg($use->dead_line) . ' ' . $jm($use->dead_time)) ?: '&nbsp;' : ($e($k->deadline ?? '') ?: '&nbsp;'); ?></span></td>
            </tr>
        </table>
        <?php
        $prNo = $pr ? implode(', ', array_unique(array_filter(array_map(function ($x) { return trim((string) $x->kode_pr); }, $pr)))) : '';
        $prMek = $pr ? implode(', ', array_unique(array_filter(array_map(function ($x) { return trim((string) $x->nama); }, $pr)))) : '';
        $prOleh = $pr ? trim((string) end($pr)->pembuat) : '';
        ?>
        <table class="g" style="margin-top:6px">
            <tr>
                <td style="width:34%"><span class="lbl">Use on (Service Appointment / WO)</span><span class="val"><?php
                    echo $use ? $e('WO ' . $use->wo_no . (trim((string) $use->no_pol) !== '' ? ' · ' . $use->no_pol : '') . (trim((string) $use->type) !== '' ? ' · ' . $use->type : ''))
                        : (! empty($k->use_on) ? 'WO ' . $e($k->use_on) : '&nbsp;'); ?></span></td>
                <td style="width:33%"><span class="lbl">Part request / mechanic</span><span class="val"><?php echo $e(trim($prNo . ($prMek !== '' ? ' · ' . $prMek : ''), ' ·')) ?: '&nbsp;'; ?></span></td>
                <td><span class="lbl">Customer complaint</span><span class="val"><?php echo $use ? ($e($use->customer_complain) ?: '&nbsp;') : '&nbsp;'; ?></span></td>
            </tr>
        </table>

        <table class="g" style="margin-top:6px">
            <tr>
                <th class="c" style="width:5%">No</th>
                <th style="width:17%"><?php echo $mode === 'SV' ? 'Part / operation no.' : 'Part number'; ?></th>
                <th>Description</th>
                <th class="r" style="width:12%">Price</th>
                <th class="c" style="width:6%"><?php echo $mode === 'SV' ? 'Qty / jam' : 'Pcs'; ?></th>
                <th class="r" style="width:13%">Amount</th>
                <th style="width:15%"><?php echo $mode === 'SV' ? 'Keterangan' : 'Ket. stock'; ?></th>
            </tr>
            <?php $i = 0; foreach ($det as $d) { $i++;
                $harga = $netto($d);
                $q = (float) str_replace(',', '.', (string) $d->jumlah); $jasa = ($d->validasi_jenis ?? '') === 'S'; ?>
            <tr>
                <td class="c"><?php echo $i; ?></td>
                <td><?php echo $e($d->no_part); ?></td>
                <td><?php echo $mode === 'SV' && $jasa ? '<b>Jasa</b> · ' : ''; ?><?php echo $e($d->nama_part); ?></td>
                <td class="r"><?php echo $rp($harga); ?></td>
                <td class="c"><?php echo $e(rtrim(rtrim(number_format($q, 2, ',', '.'), '0'), ',')); ?></td>
                <td class="r"><?php echo $rp($jumlahBaris($d)); ?></td>
                <td><?php echo $e($d->remark ?? ''); ?></td>
            </tr>
            <?php } echo $blank(max(2, 12 - $i), 7); ?>
        </table>

        <table class="catatan" style="margin-top:4px">
            <?php if ($mode === 'SP') { ?>
            <tr><td class="kuning" style="width:62%">*FS DCVI (PART TERSEDIA DI DCVI &amp; PERLU DIORDER TERLEBIH DAHULU)</td><td></td></tr>
            <tr><td class="kuning">*INDENT DCVI (SPAREPART INDENT SUPPLYER DCVI)</td><td></td></tr>
            <?php } ?>
            <tr><td class="b">Note :</td><td></td></tr>
            <?php foreach ($note as $n) { ?><tr><td colspan="2">** <?php echo $e($n->remark); ?></td></tr><?php } ?>
            <tr><td colspan="2">*Pembayaran harap di transfer atau Bilyet Giro atas nama <?php echo $e($apl ? $apl->nama_owner : 'PT. Transforma Oto Prima'); ?></td></tr>
            <tr><td colspan="2">&nbsp;&nbsp;BCA Cabang Kelapa Gading 065-8775777</td></tr>
            <tr><td colspan="2">*Pembayaran dianggap sah jika uang sudah kami terima di rekening <?php echo $e($apl ? $apl->nama_owner : 'PT. Transforma Oto Prima'); ?></td></tr>
            <?php if ($mode === 'SP') { ?>
            <tr><td colspan="2" class="kuning b"><i>Ket: RS = Ready Stock / FS = Free Stock JKT / SGP = Singapore / CBT = Cabang Cibitung / DICV = Indent India</i></td></tr>
            <tr><td class="kuning b"><i>&nbsp;&nbsp;&nbsp;&nbsp;MBBRAS : Brazil</i></td><td></td></tr>
            <?php } else { ?>
            <tr><td colspan="2">*Harga berlaku 14 hari sejak tanggal penawaran. Pekerjaan dikerjakan setelah penawaran disetujui pelanggan.</td></tr>
            <?php } ?>
        </table>

        <div class="dua" style="margin-top:6px;grid-template-columns:1fr 1fr">
            <table class="tot">
                <tr><td rowspan="4" style="width:28%;vertical-align:top" class="b">Description</td><td>Sub Total Spare Part</td><td class="r"><?php echo $rp($subPart); ?></td></tr>
                <tr><td>Sub Total Oil</td><td class="r"><?php echo $subOil ? $rp($subOil) : '-'; ?></td></tr>
                <tr><td>Sub Total Labour</td><td class="r"><?php echo $subLabour ? $rp($subLabour) : '-'; ?></td></tr>
                <tr><td>Cost Travel</td><td class="r"><?php echo $travel ? $rp($travel) : '-'; ?></td></tr>
            </table>
            <table class="tot">
                <tr><td>Total</td><td class="r b"><?php echo $rp($total); ?></td></tr>
                <tr><td>PPN <?php echo $ppnP ? rtrim(rtrim(number_format($ppnP, 2, ',', '.'), '0'), ',') . '%' : ''; ?></td><td class="r"><?php echo $rp($nPpn); ?></td></tr>
                <tr><td class="kuning">POTONGAN DP</td><td class="r kuning"><?php echo $dp ? $rp($dp) : ''; ?></td></tr>
                <tr><td class="kuning">Ongkos Kirim</td><td class="r kuning"><?php echo $ongkir ? $rp($ongkir) : ''; ?></td></tr>
                <tr class="gt"><td>Grand Total</td><td class="r"><?php echo $rp($grand); ?></td></tr>
            </table>
        </div>

        <div class="salam">
            <div class="kol">
                <div class="b">Menyetujui :</div>
                <div class="ruang"></div>
                <div class="garis2">(Nama dan tanda tangan)</div>
                <div style="margin-top:6px">Tanggal : ............................</div>
            </div>
            <div class="kol">
                <div>Best Regard,</div>
                <div class="ruang"></div>
                <div class="garis2 b"><?php echo $e($k->user); ?></div>
            </div>
        </div>
        <?php if ($apl && trim((string) $apl->footer) !== '') { ?><div class="foot"><img src="<?php echo $base; ?>assets/foto/logo/<?php echo rawurlencode($apl->footer); ?>" alt="" onerror="this.parentNode.style.display='none'"></div><?php } ?>
    </div>
</body>

</html>
