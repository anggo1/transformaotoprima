<?php
/**
 * Cetak Delivery Order / Surat Jalan (format DO TOP) - dipakai Barang Keluar WO, PO dan Non PO.
 * Perbedaan ketiganya hanya isi "Purchase Order No." ($do->po_no).
 * Variabel: $do (object, lihat Gudang::cetak_do), $kop (baris tabel aplikasi lokasi)
 */
$h = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
$bulan = array(1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');
$tglIndo = function ($t) use ($bulan) {
    $x = strtotime((string) $t);
    if ( ! $x || substr((string) $t, 0, 4) === '0000') return '';
    return date('d', $x) . ' ' . $bulan[(int) date('n', $x)] . ' ' . date('Y', $x);
};
$qtyTxt = function ($q) { $q = (float) $q; return floor($q) == $q ? number_format($q, 0, ',', '.') : rtrim(rtrim(number_format($q, 2, ',', '.'), '0'), ','); };

$items = array_values((array) $do->items);
$perHal = 20;
$hal = max(1, (int) ceil(count($items) / $perHal));
$kotaTtd = trim((string) ($kop->kota ?? '')) !== '' ? $kop->kota : $do->lokasi;
$alamatKop = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($kop->alamat ?? ''))));
$uid = 'do' . substr(md5(uniqid('', true)), 0, 8);
$headerImg = base_url('assets/foto/do/do_header.png');
$footerImg = base_url('assets/foto/do/do_footer.png');
?>
<style id="<?php echo $uid; ?>-css">
    #<?php echo $uid; ?> .do-page { width: 190mm; min-height: 270mm; margin: 0 auto 10px; background: #fff; color: #000;
        font-family: Calibri, Carlito, Arial, Helvetica, sans-serif; font-size: 10.5pt; position: relative; box-sizing: border-box; }
    #<?php echo $uid; ?> .do-head { text-align: center; }
    #<?php echo $uid; ?> .do-head img { height: 20mm; }
    #<?php echo $uid; ?> .do-title { text-align: center; font-weight: bold; text-decoration: underline; margin: 2mm 0 5mm; font-size: 11pt; }
    #<?php echo $uid; ?> .do-addr { text-align: center; line-height: 1.35; margin-bottom: 3mm; }
    #<?php echo $uid; ?> table { border-collapse: collapse; width: 100%; }
    #<?php echo $uid; ?> .do-info td { padding: 0 2px; vertical-align: top; line-height: 1.35; }
    #<?php echo $uid; ?> .do-items { margin-top: 3mm; }
    #<?php echo $uid; ?> .do-items th { font-family: Arial, Helvetica, sans-serif; font-weight: bold; text-align: center; padding: 4px 3px;
        border-top: 1px solid #000; border-bottom: 1px solid #000; }
    #<?php echo $uid; ?> .do-items td { border: 1px solid #000; height: 5.4mm; padding: 1px 4px; font-family: Arial, Helvetica, sans-serif;
        font-style: italic; font-size: 10pt; text-align: center; }
    #<?php echo $uid; ?> .do-items td.l { text-align: left; }
    #<?php echo $uid; ?> .do-note { font-weight: bold; font-style: italic; border-bottom: 1px solid #000; margin-top: 3mm; padding-bottom: 1px; }
    #<?php echo $uid; ?> .do-ttd td { text-align: center; vertical-align: top; width: 25%; }
    #<?php echo $uid; ?> .do-foot { margin-top: 4mm; }
    #<?php echo $uid; ?> .do-foot img { width: 100%; }
    @media print {
        @page { size: A4 portrait; margin: 8mm 10mm; }
        #<?php echo $uid; ?> .do-page { margin: 0; page-break-after: always; min-height: 0; }
        #<?php echo $uid; ?> .do-page:last-child { page-break-after: auto; }
    }
</style>
<div class="modal-body">
    <div class="d-flex justify-content-between mb-2 d-print-none">
        <button class="btn btn-danger" data-dismiss="modal"><span class="fa fa-times"></span>&nbsp; T U T U P</button>
        <button type="button" class="btn btn-success btn-cetak-do" data-target="<?php echo $uid; ?>"><span class="fa fa-print"></span>&nbsp; C E T A K</button>
    </div>
    <div id="<?php echo $uid; ?>" style="overflow:auto">
        <?php for ($p = 0; $p < $hal; $p++): $baris = array_slice($items, $p * $perHal, $perHal); ?>
        <div class="do-page">
            <div class="do-head"><img src="<?php echo $headerImg; ?>" alt="PT. Transforma Oto Prima"></div>
            <div class="do-title">DELIVERY ORDER</div>
            <div class="do-addr">
                <?php echo $h($alamatKop); ?><br>
                <?php if (trim((string) ($kop->tlp ?? '')) !== ''): ?>Telp. <?php echo $h($kop->tlp); ?><?php endif; ?>
            </div>
            <table class="do-info">
                <tr>
                    <td style="width:15%">Delivery To</td><td style="width:37%">: <?php echo $h($do->kepada); ?></td>
                    <td style="width:19%; white-space:nowrap">Doc. No.</td><td>: <?php echo $h($do->no_sj); ?></td>
                </tr>
                <tr>
                    <td>Address</td><td>: <?php echo $h(trim($do->alamat . ($do->kota !== '' && stripos($do->alamat, $do->kota) === false ? ' ' . $do->kota : ''))); ?></td>
                    <td>Doc. Date</td><td>: <?php echo $tglIndo($do->tgl); ?></td>
                </tr>
                <tr>
                    <td>Delivery Via</td><td>: <?php echo $h($do->via); ?></td>
                    <td>Sales Order</td><td>: <?php echo $h($do->sales_order); ?></td>
                </tr>
                <tr>
                    <td>Delivery Date</td><td>: <?php echo $tglIndo($do->tgl); ?></td>
                    <td>Purchase Order No.</td><td>: <?php echo $h($do->po_no); ?></td>
                </tr>
                <tr>
                    <td>Contact Person</td><td>: <?php echo $h($do->kontak); ?></td>
                    <td>Page</td><td>: <?php echo ($p + 1) . ' / ' . $hal; ?></td>
                </tr>
                <tr>
                    <td>Phone</td><td>: <?php echo $h($do->telp); ?></td>
                    <td></td><td></td>
                </tr>
            </table>
            <table class="do-items">
                <thead>
                    <tr>
                        <th style="width:6%">No.</th>
                        <th style="width:21%">Part Number</th>
                        <th>Desciption</th>
                        <th style="width:9%">Qty</th>
                        <th style="width:8%">UoM</th>
                        <th style="width:21%">Remarks PO</th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($i = 0; $i < $perHal; $i++): $it = isset($baris[$i]) ? (object) $baris[$i] : null; ?>
                    <tr>
                        <td><?php echo $it ? ($p * $perHal + $i + 1) : ''; ?></td>
                        <td><?php echo $it ? $h($it->no_part) : ''; ?></td>
                        <td><?php echo $it ? $h($it->nama) : ''; ?></td>
                        <td><?php echo $it ? $qtyTxt($it->qty) : ''; ?></td>
                        <td><?php echo $it ? $h(strtoupper((string) ($it->uom ?? ''))) : ''; ?></td>
                        <td class="l"><?php echo $it ? $h($it->remark ?? '') : ''; ?></td>
                    </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
            <div class="do-note">**Barang yang sudah dibeli tidak dapat dikembalikan</div>
            <div style="margin-top:5mm"><?php echo $h($kotaTtd); ?>, <?php echo $tglIndo($do->tgl); ?></div>
            <table class="do-ttd" style="margin-top:3mm">
                <tr><td>Warehouse</td><td>Shipper</td><td>Autorized by</td><td>Received by</td></tr>
                <tr><td style="height:18mm"></td><td></td><td></td><td></td></tr>
                <tr>
                    <td><?php echo $h($do->gudang); ?></td><td></td><td></td>
                    <td><div style="border-top:1px solid #000; width:80%; margin:0 auto">(Sign &amp; Full Name)</div></td>
                </tr>
            </table>
            <div class="do-foot"><img src="<?php echo $footerImg; ?>" alt=""></div>
        </div>
        <?php endfor; ?>
    </div>
</div>
<script>
    (function () {
        $(document).off('click.cetakdo').on('click.cetakdo', '.btn-cetak-do', function () {
            var id = $(this).data('target'), el = document.getElementById(id);
            if (!el) return;
            var css = document.getElementById(id + '-css').innerHTML;
            var w = window.open('', '_blank', 'width=900,height=1000');
            if (!w) { alert('Izinkan pop-up untuk mencetak Surat Jalan.'); return; }
            w.document.write('<!DOCTYPE html><html><head><meta charset="utf-8"><title>' + document.title + '</title><style>body{margin:0;background:#fff}' + css + '</style></head><body>' + el.outerHTML + '</body></html>');
            w.document.close();
            var go = function () { w.focus(); w.print(); };
            var imgs = w.document.images, n = imgs.length, done = 0;
            if (!n) { setTimeout(go, 200); return; }
            for (var i = 0; i < n; i++) { if (imgs[i].complete) { if (++done === n) setTimeout(go, 200); } else imgs[i].onload = imgs[i].onerror = function () { if (++done === n) setTimeout(go, 200); }; }
        });
    })();
</script>
