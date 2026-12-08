<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Dokumen cetak After Sales (halaman mandiri, A4). jenis: wo | preorder | estimasi | partorder | jobtime | workshop | ringkasan */
$e = function ($s) { return html_escape(trim((string) $s)); };
$tg = function ($t) { return Mod_lapservice::tgl_ok($t) ? date('d/m/Y', strtotime($t)) : ''; };
$jm = function ($t) { return $t !== null && trim((string) $t) !== '' && substr((string) $t, 0, 5) !== '00:00' ? substr((string) $t, 0, 5) : ''; };
// rupiah format akuntansi: "Rp." rata kiri, angka rata kanan (v19)
$rp = function ($n) { return rp_akt((float) $n); };
$c = $r->cus;
$judul = array('wo' => 'Workshop Order Form', 'preorder' => 'Pre Order Form', 'estimasi' => 'Quotation Form', 'partorder' => 'Part Order', 'partrequest' => 'Part Order Request', 'jobtime' => 'Job Time Card Report', 'workshop' => 'Workshop Report', 'ringkasan' => 'Laporan Service', 'appointment' => 'Service Appointment', 'do' => 'Delivery Order (Service)')[$jenis];
// data kendaraan: km saat ini = mileage WO; service terakhir = isian appointment, fallback kunjungan sebelumnya
$lsTgl = Mod_lapservice::tgl_ok($r->last_service_date ?? null) ? $r->last_service_date : $r->prev_date;
$lsKm = trim((string) ($r->last_mileage ?? '')) !== '' ? trim((string) $r->last_mileage) : $r->prev_mileage;
$regDate = Mod_lapservice::tgl_ok($r->reg_date ?? null) ? $r->reg_date : null;
$ciw = Mod_lapservice::$CIW[$r->status_service] ?? $r->status_service;
$ops = $r->op_wo ?: $r->op_pre;
$kotak = function ($on) { return '<span class="cb">' . ($on ? '&#10004;' : '') . '</span>'; };
$blank = function ($n, $kol) { $h = ''; for ($i = 0; $i < $n; $i++) $h .= '<tr class="kosong">' . str_repeat('<td>&nbsp;</td>', $kol) . '</tr>'; return $h; };
$base = rtrim(base_url(), '/') . '/';
$modal = ! empty($modal); // dibuka di dalam modal (iframe): tanpa toolbar & tanpa cetak otomatis
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title><?php echo $judul . ' ' . $e($r->wo_no); ?></title>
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
    </style>
</head>

<body<?php echo $modal ? ' class="di-modal"' : ''; ?>>
    <?php if ( ! $modal) { ?>
    <div class="bar">
        <button onclick="window.print()">Cetak</button>
        <?php foreach (array('appointment' => 'Appointment', 'ringkasan' => 'Laporan lengkap', 'preorder' => 'Pre Order', 'estimasi' => 'Estimasi', 'partorder' => 'Part Order', 'partrequest' => 'Part Request', 'wo' => 'Work Order', 'jobtime' => 'Job Time', 'workshop' => 'WOR', 'do' => 'DO Service') as $k => $l) if ($k !== $jenis) { ?><a
            href="<?php echo site_url('ReportService/cetak/' . $k . '/' . rawurlencode($r->wo_no)); ?>"><?php echo $l; ?></a><?php } ?>
        <span>WO <?php echo $e($r->wo_no); ?> · A4 · skala 100%</span>
    </div>
    <?php } ?>
    <?php
$kop = function ($judul2 = null, $nomor = null) use ($apl, $base, $judul, $e, $r, $tg) {
    // identitas dealer cukup sampai "Truck and Bus in Indonesia" (tanpa alamat / telp), kata Truck & Bus merah
    $st = $e($apl ? preg_replace('/\s+/', ' ', trim((string) $apl->status)) : '');
    $st = preg_replace('/(Mercedes-Benz)\s+/i', '$1<br>', $st, 1);
    $st = preg_replace('/\b(Truck|Bus)\b/', '<span class="merah">$1</span>', $st); ?>
    <div class="kop">
        <div class="logo"><img src="<?php echo $base; ?>assets/dist/img/logo_mercedes.png" alt=""
                onerror="this.style.visibility='hidden'"></div>
        <div class="baris">
            <div class="judul"><b><?php echo $judul2 ?: $judul; ?></b><span><?php echo $nomor !== null ? $nomor : 'No. WO ' . $e($r->wo_no); ?> · <?php echo $tg($r->date_open_wo); ?></span></div>
            <div class="pt"><b><?php echo $e($apl ? $apl->nama_owner : ''); ?></b><?php echo $st; ?></div>
        </div>
    </div>
    <?php };
/* tanda tangan standar: judul tebal, nama di atas satu garis hitam panjang yang menyambung */
$ttd = function (array $kolom, $info = false) use ($e) { ?>
    <div class="ttd2" style="--n:<?php echo count($kolom); ?>">
        <div class="k h"><?php foreach ($kolom as $j => $n) echo '<div>' . $j . '</div>'; ?></div>
        <div class="k nm"><?php foreach ($kolom as $j => $n) echo '<div>' . ($n !== '' ? $e($n) : '&nbsp;') . '</div>'; ?></div>
        <div class="ln"></div>
        <?php if ($info) { ?><div class="sub"><span>e-Mail:</span><span>Fax:</span><span>Account no:</span></div><?php } ?>
    </div>
    <?php };
$footer = function () use ($apl, $base) { if ($apl && trim((string) $apl->footer) !== '') { ?><div class="foot"><img
            src="<?php echo $base; ?>assets/foto/logo/<?php echo rawurlencode($apl->footer); ?>" alt=""
            onerror="this.parentNode.style.display='none'"></div><?php } };
$pelanggan = function () use ($c, $r, $e, $tg) { ?>
    <div class="dua">
        <table class="kv">
            <tr>
                <td>Customer name</td>
                <td class="b">: <?php echo $e($c ? $c->nama_cus : $r->customer_name); ?></td>
            </tr>
            <tr>
                <td>Address</td>
                <td>: <?php echo $e($c ? $c->alamat : ''); ?></td>
            </tr>
            <tr>
                <td>City</td>
                <td>: <?php echo $e($c ? $c->kota : ''); ?></td>
            </tr>
            <tr>
                <td>Up</td>
                <td>: <?php echo $e($c ? $c->tlp_person : ''); ?></td>
            </tr>
            <tr>
                <td>Telp / mobile</td>
                <td>: <?php echo $e($c ? $c->no_tlp : ''); ?></td>
            </tr>
        </table>
        <table class="ref">
            <tr>
                <td colspan="3" class="b">For reference please quote the following no.</td>
            </tr>
            <tr>
                <td style="width:34%">Order no.</td>
                <td colspan="2" class="b" style="font-size:13px"><?php echo $e($r->wo_no); ?></td>
            </tr>
            <tr>
                <td><span class="lbl">Date</span><?php echo $tg($r->date_open_wo); ?></td>
                <td><span class="lbl">Customer no.</span><?php echo $e($r->customer); ?></td>
                <td style="width:20%"><span class="lbl">Page</span>&nbsp;</td>
            </tr>
        </table>
    </div>
    <?php };
$kendaraan = function ($mode = 'po') use ($r, $e, $tg, $jm, $kotak, $lsTgl, $lsKm, $regDate) { ?>
    <table class="g" style="margin-top:6px">
        <tr>
            <td style="width:25%"><span class="lbl">Registration no.</span><span class="val"><?php echo $e($r->no_pol); ?></span></td>
            <td style="width:25%"><span class="lbl">Chassis no. / VIN</span><span class="val"><?php echo $e($r->vin); ?></span></td>
            <td style="width:25%"><span class="lbl">Sales designation</span><span class="val"><?php echo $e($r->type); ?></span></td>
            <td><span class="lbl">Reception date / time</span><span
                    class="val"><?php echo $tg($r->date_open_wo) . ' ' . $jm($r->clockin); ?></span></td>
        </tr>
        <tr>
            <td><span class="lbl">Mileage / km</span><span class="val"><?php echo trim((string) $r->mileage) !== '' ? $e($r->mileage) : '&nbsp;'; ?></span></td>
            <td><span class="lbl">Engine no.</span><span class="val"><?php echo $e($r->engine_no); ?></span></td>
            <?php if ($mode === 'po') { ?><td><span class="lbl">Active reception</span><span
                    class="val"><?php echo $kotak(false) . 'Yes &nbsp; ' . $kotak(false) . 'No'; ?></span></td>
            <?php } else { ?><td><span class="lbl">Account no.</span><span class="val">&nbsp;</span></td><?php } ?>
            <td><span class="lbl">Received by</span><span class="val"><?php echo $e($r->sa_name); ?></span></td>
        </tr>
        <tr>
            <td><span class="lbl">Routing no.</span><span class="val">&nbsp;</span></td>
            <td><span class="lbl">Last service date / mileage</span><span
                    class="val"><?php echo trim($tg($lsTgl) . ($lsKm !== '' ? ' / ' . $e($lsKm) : ''), ' /') ?: '&nbsp;'; ?></span></td>
            <td><span class="lbl">Date of 1st registration</span><span class="val"><?php echo $regDate ? $tg($regDate) : '&nbsp;'; ?></span></td>
            <td><span class="lbl">Deadline / time</span><span
                    class="val"><?php echo $tg($r->dead_line) . ' ' . $jm($r->dead_time); ?></span></td>
        </tr>
    </table>
    <?php };
$operasi = function ($rows, $kolomJam = 'hours') use ($e, $blank) { ?>
    <table class="g" style="margin-top:4px">
        <tr>
            <th class="c" style="width:7%">Item</th>
            <th class="c" style="width:18%">Operation no.</th>
            <th class="c" style="width:9%">Hours</th>
            <th>Type of work</th>
        </tr>
        <?php $i = 0; foreach ($rows as $d) { ?><tr>
            <td class="c"><?php echo ++$i; ?></td>
            <?php if (trim((string) $d->type_of_work) === '' && mb_strlen(trim((string) $d->operation)) > 14) { ?><td
                colspan="3"><?php echo $e($d->operation); ?></td>
        </tr><?php } else { ?><td class="c"><?php echo $e($d->operation); ?></td>
        <td class="c"><?php echo $e(isset($d->jumlah) && $kolomJam === 'jumlah' ? $d->jumlah : $d->hours); ?></td>
        <td><?php echo $e($d->type_of_work); ?></td>
        </tr><?php } ?><?php } ?>
        <?php echo $blank(max(3, 8 - $i), 4); ?>
    </table>
    <?php };
?>

    <?php if ($jenis === 'wo') { ?>
    <div class="hal">
        <?php $kop(null, 'No. ' . $e($r->wo_doc ? $r->wo_doc->no_work_order : $r->wo_no) . ' · WO ' . $e($r->wo_no)); $pelanggan(); $kendaraan('wo'); ?>
        <?php $operasi($r->op_wo ?: $r->op_pre, $r->op_wo ? 'jumlah' : 'hours'); ?>
        <table style="margin-top:6px">
            <tr>
                <td class="ket" style="width:50%;padding-right:8px;vertical-align:top"><b>Ketentuan:</b><br>
                    1. Lembar Work Order yang sudah ditandatangani merupakan surat kuasa dari pelanggan kepada dealer
                    untuk melakukan pekerjaan sesuai yang tertera di Work Order, serta memberi wewenang untuk melakukan
                    uji coba kendaraan di luar bengkel.<br>
                    2. Kendaraan yang sudah selesai diperbaiki wajib diambil oleh pelanggan dalam waktu ...... × 24 jam
                    dari waktu pemberitahuan. Apabila melebihi waktu tersebut, dealer tidak bertanggung jawab atas
                    kondisi kendaraan dan dikenakan biaya Rp .................... / hari.</td>
                <td class="ket" style="vertical-align:top">3. Dealer tidak bertanggung jawab atas segala kerugian akibat
                    musibah, bencana alam, ataupun kejadian lain yang tidak dapat diprediksi atau di luar tanggung jawab
                    dealer.<br>
                    4. Tidak diperkenankan menyimpan barang berharga di dalam kendaraan. Dealer tidak bertanggung jawab
                    apabila terjadi kehilangan atas barang tersebut.<br>
                    5. Hal lain di luar ketentuan ini diatur tersendiri oleh masing-masing dealer.</td>
            </tr>
        </table>
        <?php $ttd(array("Customer's signature &amp; name" => '', "Service Adviser's signature &amp; name" => $r->sa_name ?: $oleh), true); ?>
        <?php $footer(); ?>
    </div>

    <?php } elseif ($jenis === 'appointment') { $ciwN = Mod_lapservice::$CIW[$r->status_service] ?? $r->status_service; ?>
    <div class="hal">
        <?php $kop(); $pelanggan(); $kendaraan('po'); ?>
        <table class="g" style="margin-top:6px">
            <tr><th style="width:50%">Customer complaint / permintaan</th><th>Catatan (remarks)</th></tr>
            <tr><td style="height:70px"><?php echo nl2br($e($r->customer_complain)) ?: '&nbsp;'; ?></td><td><?php echo nl2br($e($r->remarks)) ?: '&nbsp;'; ?></td></tr>
        </table>
        <table class="g" style="margin-top:6px">
            <tr><th>Jenis layanan</th><th>Pembayaran</th><th>Storing</th><th>Jadwal masuk</th><th>Target selesai</th></tr>
            <tr>
                <td><?php echo $kotak($r->free_service !== 'Y'); ?>Non free &nbsp; <?php echo $kotak($r->free_service === 'Y'); ?>Free service</td>
                <td class="b"><?php echo $e($ciwN); ?></td>
                <td><?php echo $kotak($r->storing === 'Y'); ?>Ya</td>
                <td><?php echo $tg($r->date_open_wo) . ' ' . $jm($r->clockin); ?></td>
                <td><?php echo $tg($r->dead_line) . ' ' . $jm($r->dead_time); ?></td>
            </tr>
        </table>
        <p class="ket" style="margin-top:6px">Mohon membawa STNK & buku service saat kendaraan diserahkan. Nomor WO di atas dipakai untuk Pre Order, Work Order dan seluruh dokumen service berikutnya.</p>
        <?php $ttd(array("Customer's signature &amp; name" => $c ? $c->nama_cus : $r->customer_name, "Service Adviser's signature &amp; name" => $r->sa_name ?: $oleh), true); ?>
        <?php $footer(); ?>
    </div>
    <?php } elseif ($jenis === 'preorder') { $p = $r->pre; $v = function ($k) use ($p) { return $p && isset($p->$k) && $p->$k === 'Y'; }; ?>
    <div class="hal">
        <?php $kop(null, $p ? 'No. ' . $e($p->no_pre_order) . ' · WO ' . $e($r->wo_no) : null); $pelanggan(); $kendaraan('po'); ?>
        <div style="margin:5px 0 2px">Is this vehicle related to campaign? <?php echo $kotak(false); ?>No <?php echo $kotak(false); ?>Yes
            &nbsp;&nbsp;&nbsp; Mobility Service <?php echo $kotak(false); ?>No <?php echo $kotak(false); ?>Yes</div>
        <?php $operasi($r->op_pre); ?>
        <div class="dua" style="margin-top:6px;grid-template-columns:1fr 1fr">
            <table class="g">
                <tr>
                    <th colspan="2">Standard checking</th>
                </tr>
                <?php foreach (array('leakage' => 'Leakage', 'abnormal_noise' => 'Abnormal noise', 'error_code' => 'Error code / indicator', 'brake' => 'Brake, clutch & tire 10 minutes cycle check', 'vtk' => 'Vehicle tool kit') as $k => $l) { ?>
                <tr>
                    <td><?php echo $l; ?></td>
                    <td class="c" style="width:16%"><?php echo $kotak($v($k)); ?></td>
                </tr><?php } ?>
            </table>
            <table class="g">
                <tr>
                    <th colspan="2">Valuable item missing / kelengkapan</th>
                </tr>
                <?php foreach (array('fak' => 'First aid kit', 'spare_kit' => 'Spare kit', 'stnk' => 'STNK', 'manual' => 'Operational manual') as $k => $l) { ?>
                <tr>
                    <td><?php echo $l; ?></td>
                    <td class="c" style="width:16%"><?php echo $kotak($v($k)); ?></td>
                </tr><?php } ?>
                <tr>
                    <td colspan="2"><span class="lbl">Fuel level</span>
                        <div class="fuel"><span>E</span><span>¼</span><span>½</span><span>¾</span><span>F</span></div>
                    </td>
                </tr>
            </table>
        </div>
        <table style="margin-top:6px">
            <tr>
                <td style="width:28%;vertical-align:top;padding-right:8px"><img
                        src="<?php echo $base; ?>assets/foto/logo/<?php echo $p && $p->vehicle_type === 'BUS' ? 'bustop.png' : 'trucktop.png'; ?>"
                        alt="" style="width:100%" onerror="this.style.display='none'">
                    <div class="ket">X : stone chipping &nbsp; O : dent &nbsp; ∧ : scratches</div>
                </td>
                <td style="vertical-align:top"><b>Others, please specify:</b>
                    <div class="garis"></div>
                    <div class="garis"></div>
                    <div class="garis"></div>
                    <div class="garis"></div>
                </td>
            </tr>
        </table>
        <div style="margin-top:8px">This order is placed in accordance with our general terms of business.</div>
        <?php $ttd(array("Customer's signature &amp; name" => '', "Service Adviser's signature &amp; name" => $r->sa_name ?: $oleh), true); ?>
        <?php $footer(); ?>
    </div>

    <?php } elseif ($jenis === 'estimasi') { $k = $r->est;
    // Quotation Form standar: jasa (labor) lalu part, kolom harga, diskon & total
    $jasaR = array(); $partR = array();
    foreach ($r->est_det as $d) { if (($d->validasi_jenis ?? '') === 'S') $jasaR[] = $d; else $partR[] = $d; }
    $tglQ = $k && Mod_lapservice::tgl_ok($k->tgl_estimasi_penawaran) ? $k->tgl_estimasi_penawaran : $r->date_open_wo;
    $sumJ = 0; $sumP = 0; $dsk = 0; ?>
    <div class="hal">
        <?php $kop(null, $k ? 'No. ' . $e($k->kode_estimasi_penawaran) . ' · WO ' . $e($r->wo_no) : null); $pelanggan(); ?>
        <div style="margin:5px 0;font-weight:700">All prices quoted are valid until: <?php echo Mod_lapservice::tgl_ok($tglQ) ? date('d/m/Y', strtotime($tglQ . ' +14 days')) : ''; ?></div>
        <?php $kendaraan('wo'); ?>
        <table class="g" style="margin-top:6px">
            <tr>
                <th style="width:16%">Item</th>
                <th>Service &amp; supplies</th>
                <th class="c" style="width:7%">Qty</th>
                <th class="r" style="width:15%">Price</th>
                <th class="r" style="width:16%">Total</th>
            </tr>
            <?php $i = 0; foreach (array_merge($jasaR, $partR) as $d) {
                $q = (float) $d->jumlah; $h = (float) $d->harga; $n = (float) $d->harga_net ?: $h; $t = $n * $q; $pot = max(0, ($h - $n) * $q); $dsk += $pot;
                if (($d->validasi_jenis ?? '') === 'S') $sumJ += $t; else $sumP += $t; $i++; ?>
            <tr>
                <td><?php echo $e($d->no_part); ?></td>
                <td><?php echo $e($d->nama_part); ?><?php echo trim((string) $d->remark) !== '' ? '<div style="font-size:9px">' . $e($d->remark) . '</div>' : ''; ?></td>
                <td class="c"><?php echo $e(rtrim(rtrim(number_format($q, 2, ',', '.'), '0'), ',')); ?></td>
                <?php /* v23: kolom Discount disembunyikan; Price = harga setelah diskon */ ?>
                <td class="r"><?php echo $rp($n); ?></td>
                <td class="r"><?php echo $rp($t); ?></td>
            </tr>
            <?php } echo $blank(max(2, 10 - $i), 5); foreach ($r->est_note as $nt) { ?><tr>
                <td></td><td colspan="4" style="font-size:9px">** <?php echo $e($nt->remark); ?></td>
            </tr><?php } ?>
        </table>
        <?php $ppn = $k ? (float) $k->ppn : 0; $bea = $k ? (float) str_replace(',', '', (string) $k->bea_kirim) : 0; $tot = $sumJ + $sumP + $bea; $nPpn = round($tot * $ppn / 100); ?>
        <div class="dua" style="margin-top:6px;grid-template-columns:1fr 1fr">
            <table class="g">
                <tr><td>Sub total part</td><td class="r"><?php echo $rp($sumP); ?></td></tr>
                <tr><td>Sub total surcharge</td><td class="r"><?php echo $bea ? $rp($bea) : ''; ?></td></tr>
                <tr><td>Sub total labor</td><td class="r"><?php echo $rp($sumJ); ?></td></tr>
                <tr><td>Sub total sublet</td><td class="r"></td></tr>
            </table>
            <table class="g">
                <tr><td>Total</td><td class="r"><?php echo $rp($tot); ?></td></tr>
                <tr><td>PPN <?php echo $ppn ? rtrim(rtrim(number_format($ppn, 2, ',', '.'), '0'), ',') . '%' : ''; ?></td><td class="r"><?php echo $rp($nPpn); ?></td></tr>
                <tr><td>Total + PPN</td><td class="r"><?php echo $rp($tot + $nPpn); ?></td></tr>
                <tr><td>Stamp</td><td class="r"></td></tr>
                <tr class="total"><td>Grand total</td><td class="r"><?php echo $rp($tot + $nPpn); ?></td></tr>
            </table>
        </div>
        <?php if ( ! $r->est_det) { ?><p class="ket">Belum ada data estimasi penawaran untuk WO ini (menu Estimasi Penawaran Service).</p><?php } ?>
        <?php $ttd(array('' => '', "Service Adviser's signature &amp; name" => ($k ? $k->user : '') ?: ($r->sa_name ?: $oleh)), true); ?>
        <?php $footer(); ?>
    </div>
    <?php } elseif ($jenis === 'partorder') { $k = $r->est; ?>
    <div class="hal">
        <?php $kop(null, $k ? 'No. ' . $e($k->kode_estimasi_penawaran) . ' · WO ' . $e($r->wo_no) : null); $pelanggan(); $kendaraan('lain'); ?>
        <table class="g" style="margin-top:6px">
            <tr>
                <th class="c" style="width:5%">No</th>
                <th style="width:17%">Part number</th>
                <th>Description</th>
                <th class="c" style="width:7%">Unit</th>
                <th class="c" style="width:6%">Qty</th>
                <th class="r" style="width:13%">Price</th>
                <th class="r" style="width:14%">Amount</th>
                <th style="width:13%">Remarks</th>
            </tr>
            <?php $i = 0; $sub = 0; foreach ($r->part_order as $d) { $h = (float) (($d->harga_net ?? 0) ?: ($d->harga ?? 0)); $amt = $h * (float) $d->jumlah; $sub += $amt; ?>
            <tr>
                <td class="c"><?php echo ++$i; ?></td>
                <td><?php echo $e($d->no_part); ?></td>
                <td><?php echo $e($d->nama_part); ?></td>
                <td class="c"><?php echo $e($d->satuan ?? ''); ?></td>
                <td class="c"><?php echo $e($d->jumlah); ?></td>
                <td class="r"><?php echo $rp($h); ?></td>
                <td class="r"><?php echo $rp($amt); ?></td>
                <td><?php echo $e($d->remark ?? ''); ?></td>
            </tr>
            <?php } echo $blank(max(2, 8 - $i), 8); ?>
            <tr class="total">
                <td colspan="6" class="r">Total part order (<?php echo $i; ?> item)</td>
                <td class="r"><?php echo $rp($sub); ?></td>
                <td></td>
            </tr>
        </table>
        <?php if ( ! $r->part_order) { ?><p class="ket">Belum ada part order untuk WO ini — part order diambil dari item
            Estimasi Penawaran Service yang divalidasi sebagai <b>Part order</b> dan sudah disetujui.</p><?php } ?>
        <div class="ttd" style="--n:3">
            <div>Service Advisor<span><?php echo $e($r->sa_name ?: $oleh); ?></span></div>
            <div>Partman / Gudang<span>( ........................ )</span></div>
            <div>Pelanggan<span><?php echo $e($c ? $c->nama_cus : $r->customer_name); ?></span></div>
        </div>
        <?php $footer(); ?>
    </div>

    <?php } elseif ($jenis === 'partrequest') { $k = $r->est; $ppn = $k && isset($k->ppn) && (float) $k->ppn > 0 ? (float) $k->ppn : 11; $pq = $r->part_req ? end($r->part_req) : null; ?>
    <div class="hal">
        <?php $kop(null, $pq ? 'No. ' . $e($pq->kode_pr) . ' · WO ' . $e($r->wo_no) : null); $pelanggan(); $kendaraan('lain'); ?>
        <table class="g" style="margin-top:6px">
            <tr>
                <td style="width:34%"><span class="lbl">Use on (Service Appointment)</span><span class="val"><?php echo $e(implode(' · ', array_filter(array('WO ' . $r->wo_no, trim((string) $r->no_pol), trim((string) $r->type), trim((string) $r->vin))))); ?></span></td>
                <td colspan="2"><span class="lbl">Issued (jenis dari Service Advisor)</span><span class="val"><?php
                    echo $e(implode(' · ', array_filter(array(Mod_lapservice::$CIW[$r->status_service] ?? $r->status_service, $r->free_service === 'Y' ? 'Free service' : '', $r->sa_name ? 'SA ' . $r->sa_name : '')))) ?: '&nbsp;'; ?></span></td>
            </tr>
            <tr>
                <td style="width:34%"><span class="lbl">Mechanic</span><span class="val"><?php echo $e(implode(', ', array_unique(array_map(function ($x) { return trim($x->nama); }, $r->part_req)))) ?: '&nbsp;'; ?></span></td>
                <td colspan="2"><span class="lbl">Requested by</span><span class="val"><?php echo $e($pq ? $pq->pembuat : '') ?: '&nbsp;'; ?></span></td>
            </tr>
        </table>
        <table class="g" style="margin-top:6px">
            <tr>
                <th class="c" style="width:5%">No</th>
                <th style="width:16%">Part number</th>
                <th>Description</th>
                <th class="c" style="width:8%">Qty req.</th>
                <th class="r" style="width:13%">Unit price</th>
                <th class="r" style="width:14%">Total price</th>
                <th class="r" style="width:15%">+PPN <?php echo rtrim(rtrim(number_format($ppn, 2, ',', '.'), '0'), ','); ?>%</th>
            </tr>
            <?php $i = 0; $sub = 0; foreach ($r->part_order as $d) { /* harga mengikuti inputan estimasi (net setelah diskon), bukan price list */ $h = (float) (($d->harga_net ?? 0) ?: ($d->harga ?? 0)); $amt = $h * (float) $d->jumlah; $sub += $amt; ?>
            <tr>
                <td class="c"><?php echo ++$i; ?></td>
                <td><?php echo $e($d->no_part); ?></td>
                <td><?php echo $e($d->nama_part); ?></td>
                <td class="c"><?php echo $e($d->jumlah); ?></td>
                <td class="r"><?php echo $rp($h); ?></td>
                <td class="r"><?php echo $rp($amt); ?></td>
                <td class="r"><?php echo $rp($amt * (1 + $ppn / 100)); ?></td>
            </tr>
            <?php } echo $blank(max(2, 8 - $i), 7); ?>
            <tr class="total">
                <td colspan="5" class="r">TOTAL (<?php echo $i; ?> item)</td>
                <td class="r"><?php echo $rp($sub); ?></td>
                <td class="r"><?php echo $rp($sub * (1 + $ppn / 100)); ?></td>
            </tr>
        </table>
        <?php if ( ! $r->part_order) { ?><p class="ket">Belum ada part yang diminta — daftar part diambil dari item Estimasi Penawaran Service yang divalidasi sebagai <b>Part order</b> dan sudah disetujui.</p><?php } ?>
        <div class="ttd" style="--n:4">
            <div>Mekanik<span><?php echo $e($pq ? $pq->nama : '') ?: '( ........................ )'; ?></span></div>
            <?php /* v29: nama Foreman diisi manual saat proses part request */
            $fmOk = array_filter($r->part_req, function ($x) { return trim((string) ($x->foreman_oleh ?? '')) !== ''; });
            $fm = $fmOk ? end($fmOk) : null; ?>
            <div>Foreman<span><?php echo $fm ? $e($fm->foreman_oleh) : '( ........................ )'; ?></span></div>
            <div>Service Advisor<span><?php echo $e($r->sa_name); ?></span></div>
            <div>Partman / Gudang<span>( ........................ )</span></div>
        </div>
        <?php $footer(); ?>
    </div>

    <?php } elseif ($jenis === 'do') {
    /* v28: Delivery Order service - jasa yang dikerjakan + part yang benar-benar keluar dari gudang */
    $mekSpk = array(); foreach ($r->labor as $lb) $mekSpk[$lb->spk][] = trim(str_replace('&nbsp;', ' ', (string) $lb->nama));
    $estQty = array(); foreach ($r->est_det as $d) if (($d->validasi_jenis ?? '') !== 'S') $estQty[trim($d->no_part)] = ($estQty[trim($d->no_part)] ?? 0) + (float) $d->jumlah;
    $keluar = array(); foreach ($r->part_keluar as $d) { $k = trim($d->no_part); $q = (float) ($d->jml_keluar ?? 0) ?: (float) $d->jumlah;
        if ( ! isset($keluar[$k])) $keluar[$k] = (object) array('no_part' => $k, 'nama_part' => $d->nama_part, 'qty' => 0, 'dok' => array()); $keluar[$k]->qty += $q; $keluar[$k]->dok[$d->kode_keluar] = 1; } ?>
    <div class="hal">
        <?php $kop('Delivery Order (Service)', 'No. ' . $e($r->do_no ?? '') . ' · WO ' . $e($r->wo_no)); $pelanggan(); $kendaraan('lain'); ?>
        <div style="margin:6px 0 3px;font-weight:700">A. Pekerjaan (jasa) yang telah dikerjakan</div>
        <table class="g">
            <tr><th class="c" style="width:5%">No</th><th style="width:15%">Operasi</th><th>Uraian pekerjaan</th><th class="c" style="width:9%">Jam</th><th style="width:22%">Mekanik</th><th class="c" style="width:10%">Status</th></tr>
            <?php $i = 0; foreach ($r->op_wo as $o) { $i++; ?>
            <tr><td class="c"><?php echo $i; ?></td><td><?php echo $e($o->operation); ?></td><td><?php echo $e($o->type_of_work); ?></td>
                <td class="c"><?php echo $e($o->jumlah); ?></td><td><?php echo $e(implode(', ', $mekSpk[$o->spk] ?? array())); ?></td>
                <td class="c"><?php echo ($o->status ?? '') === 'F' ? 'Selesai' : (($o->status ?? '') === 'R' ? 'Proses' : '-'); ?></td></tr>
            <?php } echo $blank(max(1, 4 - $i), 6); ?>
        </table>
        <div style="margin:8px 0 3px;font-weight:700">B. Sparepart yang dipasang (keluar dari gudang)</div>
        <table class="g">
            <tr><th class="c" style="width:5%">No</th><th style="width:18%">Part number</th><th>Deskripsi</th><th class="c" style="width:9%">Qty</th><th style="width:24%">No. pengeluaran gudang</th><th style="width:14%">Ket.</th></tr>
            <?php $i = 0; foreach ($keluar as $k => $d) { $i++; $est = $estQty[$k] ?? null; ?>
            <tr><td class="c"><?php echo $i; ?></td><td><?php echo $e($k); ?></td><td><?php echo $e($d->nama_part); ?></td>
                <td class="c"><?php echo $e(rtrim(rtrim(number_format($d->qty, 2, ',', '.'), '0'), ',')); ?></td><td><?php echo $e(implode(', ', array_keys($d->dok))); ?></td>
                <td><?php echo $est === null ? 'di luar estimasi' : (abs($est - $d->qty) > 0.001 ? 'estimasi ' . rtrim(rtrim(number_format($est, 2, ',', '.'), '0'), ',') : ''); ?></td></tr>
            <?php } echo $blank(max(1, 6 - $i), 6); ?>
        </table>
        <?php $belum = array_diff_key($estQty, $keluar); if ($belum) { ?><p class="ket"><b>Part di estimasi yang belum keluar dari gudang:</b> <?php echo $e(implode(', ', array_keys($belum))); ?></p><?php } ?>
        <p class="ket">Kendaraan beserta pekerjaan dan sparepart di atas telah diserahkan dalam keadaan baik. Rincian harga tercantum pada invoice.</p>
        <div class="ttd" style="--n:3">
            <div>Diserahkan oleh (SA)<span><?php echo $e($r->sa_name); ?></span></div>
            <div>Diperiksa (Foreman)<span>( ........................ )</span></div>
            <div>Diterima oleh (Customer / Driver)<span>( ........................ )<br><small>Tgl / jam: ..................</small></span></div>
        </div>
        <?php $footer(); ?>
    </div>

    <?php } elseif ($jenis === 'jobtime') {
    // satu kartu berisi SELURUH pekerjaan WO; mekanik per pekerjaan dari pemetaan SPK
    $semua = $r->op_wo ?: $r->op_pre;
    $mekSpk = array(); $mekAll = array(); $mekNama = array();
    foreach ($r->labor as $l) { $nm = trim($l->nik . '  ' . $l->nama); if ($nm === '') continue; $mekAll[$nm] = true; $mekNama[trim((string) $l->nama) ?: $nm] = true; if ($l->spk) $mekSpk[$l->spk][trim((string) $l->nama) ?: $nm] = true; }
    $tot = array('C' => 0, 'I' => 0, 'W' => 0, 'GW' => 0); $all = 0;
    $kode = isset($tot[$r->status_service]) ? $r->status_service : 'C'; ?>
    <div class="hal">
        <?php $kop(); ?>
        <table class="g">
            <tr>
                <td style="width:50%"><span class="lbl">Mechanic name</span><span
                        class="val"><?php echo $e(implode(', ', array_keys($mekAll))) ?: '&nbsp;'; ?></span></td>
                <td><span class="lbl">WIP number</span><span class="val"><?php echo $e($r->wo_no); ?></span></td>
                <td><span class="lbl">Reg. no / type</span><span
                        class="val"><?php echo $e($r->no_pol . ' · ' . $r->type); ?></span></td>
            </tr>
            <tr>
                <td><span class="lbl">Customer</span><span
                        class="val"><?php echo $e($c ? $c->nama_cus : $r->customer_name); ?></span></td>
                <td><span class="lbl">Jumlah pekerjaan</span><span class="val"><?php echo count($semua); ?></span></td>
                <td><span class="lbl">Service advisor</span><span class="val"><?php echo $e($r->sa_name); ?></span></td>
            </tr>
        </table>
        <p style="margin:4px 0"><i>This card must be punched together with the workshop order.</i></p>
        <table class="g">
            <tr>
                <th class="c" style="width:5%">No</th>
                <th class="c" style="width:8%">CIW/GW</th>
                <th>Operational code / description</th>
                <th style="width:17%">Mekanik</th>
                <th class="c" style="width:3%"></th>
                <th class="c" style="width:10%">Time recording</th>
                <th class="c" style="width:12%">Date</th>
                <th class="r" style="width:9%">Total time</th>
            </tr>
            <?php $i = 0; foreach ($semua as $o) { $t = (float) str_replace(',', '.', $o->total_time ?? ($o->hours ?? 0)); $tot[$kode] += $t; $all += $t;
            $sd = $o->start_date ?? null; $ed = $o->end_date ?? null; $spk = $o->spk ?? ''; ?>
            <tr>
                <td class="c"><?php echo ++$i; ?></td>
                <td class="c b"><?php echo $e($r->status_service); ?></td>
                <td><b><?php echo $e($o->operation); ?></b><br><?php echo $e($o->type_of_work); ?></td>
                <td style="font-size:9.5px">
                    <?php echo $e($spk !== '' && isset($mekSpk[$spk]) ? implode(', ', array_keys($mekSpk[$spk])) : ''); ?>
                </td>
                <td class="c">S<br>E</td>
                <td class="c">
                    <?php echo Mod_lapservice::tgl_ok($sd) ? date('H:i', strtotime($sd)) : ''; ?><br><?php echo Mod_lapservice::tgl_ok($ed) ? date('H:i', strtotime($ed)) : ''; ?>
                </td>
                <td class="c"><?php echo $tg($sd); ?><br><?php echo $tg($ed); ?></td>
                <td class="r"><?php echo number_format($t, 2, ',', '.'); ?></td>
            </tr>
            <?php } if ( ! $semua) { ?><tr>
                <td colspan="8" class="c">Belum ada pekerjaan pada work order / pre order ini.</td>
            </tr><?php } echo $blank(max(2, 6 - $i), 8); ?>
        </table>
        <table class="g" style="margin-top:6px">
            <tr>
                <th>Hours</th>
                <th class="c">C</th>
                <th class="c">I</th>
                <th class="c">W/G</th>
                <th class="c">W1</th>
                <th class="c">W2</th>
                <th class="c">W3</th>
                <th class="c">W4</th>
                <th class="c">W5</th>
                <th class="c">W6</th>
                <th class="r">Total</th>
            </tr>
            <tr>
                <th>Total</th>
                <td class="c"><?php echo $tot['C'] ? number_format($tot['C'], 2, ',', '.') : ''; ?></td>
                <td class="c"><?php echo $tot['I'] ? number_format($tot['I'], 2, ',', '.') : ''; ?></td>
                <td class="c">
                    <?php echo $tot['W'] + $tot['GW'] ? number_format($tot['W'] + $tot['GW'], 2, ',', '.') : ''; ?></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td class="r b"><?php echo number_format($all, 2, ',', '.'); ?></td>
            </tr>
        </table>

        <?php $footer(); ?>
    </div>

    <?php } elseif ($jenis === 'workshop') { $mek = array(); foreach ($r->labor as $l) $mek[trim((string) $l->nama)] = true; ?>
    <div class="hal">
        <?php $kop(); ?>
        <table class="g wr">
            <tr>
                <td style="width:50%;padding:4px 6px">
                    <table class="kv"><tr><td>Date</td><td>: <?php echo $tg($r->date_open_wo); ?></td></tr>
                        <tr><td>WIP number</td><td>: <?php echo $e($r->wo_no); ?></td></tr>
                        <tr><td>Chassis number</td><td>: <?php echo $e($r->vin); ?></td></tr>
                        <tr><td>Engine number</td><td>: <?php echo $e($r->engine_no); ?></td></tr></table>
                </td>
                <td style="padding:4px 6px">
                    <table class="kv"><tr><td>Customer name</td><td colspan="3">: <?php echo $e($c ? $c->nama_cus : $r->customer_name); ?></td></tr>
                        <tr><td>Reg. number</td><td>: <?php echo $e($r->no_pol); ?></td><td style="width:22%">Reg date</td><td>: <?php echo $regDate ? $tg($regDate) : ''; ?></td></tr>
                        <tr><td>Type</td><td>: <?php echo $e($r->type); ?></td><td>Mileage</td><td>: <?php echo $e($r->mileage); ?></td></tr></table>
                </td>
            </tr>
        </table>
        <table class="g" style="margin-top:6px">
            <tr>
                <th>Customer complaint</th>
            </tr>
            <tr>
                <td style="height:52px">
                    <?php echo nl2br($e($r->customer_complain)); ?>
                    <?php if ($r->op_pre || $r->op_wo) { ?><ul style="margin:3px 0 0 16px;padding:0">
                        <?php foreach (($r->op_pre ?: $r->op_wo) as $o) { ?><li>
                            <?php echo $e($o->operation . ' — ' . $o->type_of_work); ?></li><?php } ?></ul><?php } ?>
                </td>
            </tr>
        </table>
        <table class="g" style="margin-top:6px">
            <tr>
                <th colspan="2">Supporting document</th>
            </tr>
            <tr>
                <td style="width:28%">TIPS document number</td>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td>WIS document number</td>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td>SD media</td>
                <td>&nbsp;</td>
            </tr>
            <tr>
                <td>Spare parts number</td>
                <td><?php echo $e(implode(', ', array_map(function ($d) { return trim($d->no_part); }, array_slice(array_values(array_filter($r->est_det, function ($d) { return ($d->validasi_jenis ?? 'P') !== 'S'; })), 0, 12)))); ?>
                </td>
            </tr>
        </table>
        <table class="g" style="margin-top:6px">
            <tr>
                <th colspan="4">Measurement type / guidance test</th>
            </tr>
            <tr>
                <td style="width:28%"></td>
                <td class="c" style="width:18%">Spesifikasi</td>
                <td class="c" style="width:18%">Aktual</td>
                <td rowspan="4"></td>
            </tr>
            <tr>
                <td style="height:24px">Pengukuran mekanis</td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td style="height:24px">Pengukuran elektrik</td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td style="height:24px">Print out DAS / Xentry</td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td colspan="4" style="height:60px"></td>
            </tr>
        </table>
        <table class="g" style="margin-top:6px">
            <tr>
                <th colspan="4">Workshop findings</th>
            </tr>
            <tr>
                <td style="width:28%"></td>
                <td class="c" style="width:18%">Ada</td>
                <td class="c" style="width:18%">Tidak ada</td>
                <td rowspan="3"></td>
            </tr>
            <tr>
                <td style="height:22px">Photo (# lembar)</td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td style="height:22px">Video (nama file)</td>
                <td></td>
                <td></td>
            </tr>
            <tr>
                <td colspan="4" style="height:60px;vertical-align:top">Note:</td>
            </tr>
        </table>
        <table class="g" style="margin-top:6px">
            <tr>
                <th>Rectification</th>
            </tr>
            <tr>
                <td style="height:70px;vertical-align:top">
                    <?php foreach ($r->op_wo as $o) echo $e($o->operation . ' — ' . $o->type_of_work) . '<br>'; ?></td>
            </tr>
        </table>
        <?php $ttd(array("Mechanic's signature &amp; name" => implode(', ', array_filter(array_keys($mek))), 'Supervisor / Manager signature &amp; name' => '')); ?>
        <?php $footer(); ?>
    </div>

    <?php } else { // ringkasan
    $jasa = 0; $jam = 0; foreach ($r->op_wo as $o) { $jasa += (float) $o->total_harga; $jam += (float) $o->jumlah; }
    $estP = array_values(array_filter($r->est_det, function ($d) { return ($d->validasi_jenis ?? 'P') !== 'S'; }));
    $part = 0; foreach ($estP as $d) $part += (float) $d->harga_net * (float) $d->jumlah;
    $st = Mod_lapservice::$STATUS[$r->status] ?? $r->status; ?>
    <div class="hal">
        <?php $kop(); $pelanggan(); $kendaraan('lain'); ?>
        <h4>Riwayat proses</h4>
        <table class="g">
            <tr>
                <th>Appointment</th>
                <th>Pre Order</th>
                <th>Estimasi</th>
                <th>Work Order</th>
                <th>Selesai</th>
                <th>Status</th>
            </tr>
            <tr>
                <td><?php echo $tg($r->date_open_wo) . ' ' . $jm($r->clockin); ?><br><small>SA
                        <?php echo $e($r->sa_name); ?></small></td>
                <td><?php echo $r->pre ? $e($r->pre->no_pre_order) : '-'; ?></td>
                <td><?php echo $r->est ? $e($r->est->kode_estimasi_penawaran) . '<br><small>' . $tg($r->est->tgl_estimasi_penawaran) . '</small>' : '-'; ?>
                </td>
                <td><?php echo $r->wo_doc ? $e($r->wo_doc->no_work_order) . '<br><small>' . $tg($r->wo_doc->wo_date) . '</small>' : '-'; ?>
                </td>
                <td><?php echo $tg($r->date_close_wo) . ' ' . $jm($r->clockout); ?></td>
                <td class="b"><?php echo $e($st); ?> ·
                    <?php echo $e($ciw); ?><?php echo $r->free_service === 'Y' ? ' · FREE' : ''; ?></td>
            </tr>
        </table>
        <h4>Keluhan pelanggan</h4>
        <table class="g">
            <tr>
                <td><?php echo nl2br($e($r->customer_complain)) ?: '-'; ?><?php echo trim((string) $r->remarks) !== '' ? '<br><small>Catatan: ' . $e($r->remarks) . '</small>' : ''; ?>
                </td>
            </tr>
        </table>
        <h4>Pekerjaan (operasi)</h4>
        <table class="g">
            <tr>
                <th style="width:5%">No</th>
                <th style="width:15%">Operation</th>
                <th>Type of work</th>
                <th class="c" style="width:8%">Jam</th>
                <th class="c" style="width:14%">Mulai – selesai</th>
                <th class="r" style="width:13%">Nilai jasa</th>
            </tr>
            <?php $i = 0; foreach ($r->op_wo as $o) { ?><tr>
                <td class="c"><?php echo ++$i; ?></td>
                <td><?php echo $e($o->operation); ?></td>
                <td><?php echo $e($o->type_of_work); ?></td>
                <td class="c"><?php echo $e($o->jumlah); ?></td>
                <td class="c" style="font-size:9px"><?php echo $tg($o->start_date) . ' – ' . $tg($o->end_date); ?></td>
                <td class="r"><?php echo $rp($o->total_harga); ?></td>
            </tr><?php } ?>
            <?php if ( ! $r->op_wo) { ?><tr>
                <td colspan="6" class="c">Belum ada operasi pada work order.</td>
            </tr><?php } ?>
            <tr class="total">
                <td colspan="3" class="r">Total</td>
                <td class="c"><?php echo number_format($jam, 2, ',', '.'); ?></td>
                <td></td>
                <td class="r"><?php echo $rp($jasa); ?></td>
            </tr>
        </table>
        <h4>Mekanik</h4>
        <table class="g">
            <tr>
                <th>NIK</th>
                <th>Nama</th>
                <th>SPK</th>
                <th>Keterangan</th>
            </tr>
            <?php $grp = array(); foreach ($r->labor as $l) { $k = trim($l->nik . '|' . $l->nama); if ( ! isset($grp[$k])) $grp[$k] = array($l, array(), array()); if ($l->spk) $grp[$k][1][$l->spk] = 1; if (trim((string) $l->keterangan) !== '') $grp[$k][2][trim($l->keterangan)] = 1; }
        foreach ($grp as $g) { ?><tr>
                <td><?php echo $e($g[0]->nik); ?></td>
                <td><?php echo $e($g[0]->nama); ?></td>
                <td style="font-size:9px"><?php echo $e(implode(', ', array_keys($g[1]))); ?></td>
                <td><?php echo $e(implode('; ', array_keys($g[2]))); ?></td>
            </tr><?php } if ( ! $r->labor) { ?><tr>
                <td colspan="4" class="c">-</td>
            </tr><?php } ?>
        </table>
        <h4>Spare part</h4>
        <table class="g">
            <tr>
                <th style="width:5%">No</th>
                <th style="width:17%">Part number</th>
                <th>Description</th>
                <th class="c" style="width:8%">Qty</th>
                <th class="c" style="width:9%">Keluar</th>
                <th class="r" style="width:13%">Harga</th>
                <th class="r" style="width:13%">Jumlah</th>
            </tr>
            <?php $kel = array(); foreach ($r->part_keluar as $pk) $kel[trim($pk->no_part)] = ($kel[trim($pk->no_part)] ?? 0) + (float) ($pk->jml_keluar ?: $pk->jumlah);
        $i = 0; foreach ($estP as $d) { ?><tr>
                <td class="c"><?php echo ++$i; ?></td>
                <td><?php echo $e($d->no_part); ?></td>
                <td><?php echo $e($d->nama_part); ?></td>
                <td class="c"><?php echo $e($d->jumlah); ?></td>
                <td class="c"><?php echo isset($kel[trim($d->no_part)]) ? $kel[trim($d->no_part)] : '-'; ?></td>
                <td class="r"><?php echo $rp($d->harga_net); ?></td>
                <td class="r"><?php echo $rp((float) $d->harga_net * (float) $d->jumlah); ?></td>
            </tr><?php } ?>
            <?php if ( ! $estP) { ?><tr>
                <td colspan="7" class="c">Tidak ada estimasi part.</td>
            </tr><?php } ?>
            <tr class="total">
                <td colspan="6" class="r">Total part (estimasi)</td>
                <td class="r"><?php echo $rp($part); ?></td>
            </tr>
        </table>
        <table class="g" style="margin-top:6px;width:55%;margin-left:auto">
            <tr>
                <td>Nilai jasa</td>
                <td class="r"><?php echo $rp($jasa); ?></td>
            </tr>
            <tr>
                <td>Nilai part</td>
                <td class="r"><?php echo $rp($part); ?></td>
            </tr>
            <tr class="total">
                <td>Total (sebelum pajak)</td>
                <td class="r"><?php echo $rp($jasa + $part); ?></td>
            </tr>
        </table>
        <div class="ttd" style="--n:3">
            <div>Service Advisor<span><?php echo $e($r->sa_name); ?></span></div>
            <div>Foreman<span>( ........................ )</span></div>
            <div>Pelanggan<span>( ........................ )</span></div>
        </div>
        <p class="ket">Dicetak <?php echo date('d/m/Y H:i'); ?> oleh <?php echo $e($oleh); ?>.</p>
        <?php $footer(); ?>
    </div>
    <?php } ?>
    <?php if ( ! $modal) { ?>
    <script>
    (function() {
        var imgs = Array.prototype.slice.call(document.images);
        Promise.all(imgs.map(function(i) {
            return i.complete ? 0 : new Promise(function(ok) {
                i.addEventListener('load', ok);
                i.addEventListener('error', ok);
            });
        })).then(function() {
            setTimeout(function() {
                window.print();
            }, 250);
        });
    })();
    </script>
    <?php } ?>
</body>

</html>