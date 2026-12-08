<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* v27: Accounting > Invoice & Penagihan */
$e = function ($v) { return html_escape(trim((string) $v)); };
$S = Mod_invoice::$SUMBER;
$warna = array('KPO' => 'primary', 'KU' => 'info', 'WO' => 'success', 'UNIT' => 'warning');
$ikon = array('KPO' => 'fa-truck', 'KU' => 'fa-dolly', 'WO' => 'fa-tools', 'UNIT' => 'fa-bus');
$st = array('' => 'Semua', 'TERBUKA' => 'Belum lunas', 'LEWAT' => 'Lewat jatuh tempo', 'TANPA_TTD' => 'Belum upload TTD', 'TANPA_FP' => 'Belum upload faktur pajak', 'BELUM' => 'Belum dibayar', 'SEBAGIAN' => 'Dibayar sebagian', 'LUNAS' => 'Lunas', 'BATAL' => 'Batal');
$stL = array('BELUM' => 'Belum dibayar', 'SEBAGIAN' => 'Sebagian', 'LUNAS' => 'Lunas', 'BATAL' => 'Batal');
$hari = date('Y-m-d');
$T = $R['terbuka'];
$rp = function ($n) { return function_exists('rp_akt') ? rp_akt($n) : number_format((float) $n, 0, ',', '.'); };
$umur = function ($t) use ($hari) { return $t ? max(0, (int) floor((strtotime($hari) - strtotime($t)) / 86400)) : 0; };
$telat = 0; foreach ($antrian as $r) if ( ! $r['faktur'] && $umur($r['tgl']) > 7) $telat++;
?>
<style>
.inv-kpi { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .75rem; margin-bottom: 1rem; }
.inv-kpi > div { background: var(--top-surface, #fff); border: 1px solid var(--top-line, #e5e7eb); border-radius: 1rem; padding: .7rem .95rem; box-shadow: var(--top-shadow, none); }
.inv-kpi small { display: block; color: var(--top-muted, #6b7280); font-size: 11.5px; } .inv-kpi b { display: block; font-size: 17px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.inv-kpi em { font-style: normal; font-size: 11px; color: var(--top-muted, #6b7280); } .inv-kpi .merah b { color: #b42318; } .inv-kpi .ungu b { color: #6d28d9; }
.inv-kpi .klik, .inv-kpi .klik-tab { cursor: pointer; } .inv-kpi .klik-tab:hover, .inv-kpi .klik:hover { border-color: var(--top-accent, #0e7c86); }
.inv-saran { border-left: 4px solid var(--top-accent, #0e7c86); background: var(--top-line-2, #f6f7f9); border-radius: .6rem; padding: .65rem .9rem; margin-bottom: 1rem; font-size: 12.5px; }
.inv-saran li { margin-bottom: .15rem; }
.inv-tab { display: flex; gap: .3rem; border-bottom: 1px solid var(--top-line, #e5e7eb); margin-bottom: .8rem; }
.inv-tab a { padding: .5rem .9rem; color: var(--top-muted, #6b7280); font-weight: 500; border-bottom: 2px solid transparent; margin-bottom: -1px; }
.inv-tab a.aktif { color: var(--top-accent, #0e7c86); border-bottom-color: var(--top-accent, #0e7c86); }
.inv-t { font-size: 12.5px; } .inv-t td { vertical-align: middle; } .inv-t .num { text-align: right; white-space: nowrap; }
.inv-t tr.pilih td { background: rgba(14, 124, 134, .08); }
.inv-src { display: inline-block; font-size: 11px; font-weight: 600; padding: .15rem .5rem; border-radius: 999px; white-space: nowrap; }
.inv-bar { position: sticky; bottom: 0; z-index: 5; display: none; align-items: center; gap: .6rem; padding: .6rem .9rem; margin-top: .5rem; border-radius: .75rem; background: #0f172a; color: #fff; }
.inv-bar.on { display: flex; }
.inv-dok-chip { display: inline-block; font-size: 12px; padding: .2rem .6rem; margin: 0 .3rem .3rem 0; border-radius: 999px; background: var(--top-line-2, #f1f5f9); border: 1px solid var(--top-line, #e5e7eb); }
.inv-chip { display: inline-block; font-size: 11px; padding: .05rem .45rem; margin: .05rem .15rem .05rem 0; border-radius: 6px; background: var(--top-line-2, #f1f5f9); white-space: nowrap; }
@media (max-width: 1199.98px) { .inv-kpi { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 575.98px) { .inv-kpi { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>

<div class="inv-kpi">
    <div class="klik" data-src=""><small>Siap ditagih</small><b><?php echo nf_acc($R['nilai_siap']); ?></b><em><?php echo $R['n_siap']; ?> dokumen belum di-invoice</em></div>
    <?php foreach (array('KPO', 'KU', 'WO', 'UNIT') as $k) { ?>
        <div class="klik" data-src="<?php echo $k; ?>"><small><i class="fas <?php echo $ikon[$k]; ?> mr-1"></i><?php echo $e(Mod_invoice::$GRUP[$k] . ' · ' . $S[$k]); ?></small><b><?php echo nf_acc($R['siap'][$k][1]); ?></b><em><?php echo $R['siap'][$k][0]; ?> siap ditagih</em></div>
    <?php } ?>
    <div class="klik-tab ungu" data-tab="acc"><small><i class="fas fa-user-check mr-1"></i>Menunggu ACC Finance</small><b><?php echo (int) $R['draft']->ajuan; ?> invoice</b><em><?php echo nf_acc($R['draft']->nilai_ajuan); ?> · draft <?php echo (int) $R['draft']->draft; ?> · ditolak <?php echo (int) $R['draft']->tolak; ?></em></div>
    <div class="klik-tab" data-tab="invoice" data-st="TANPA_TTD"><small><i class="fas fa-file-signature mr-1"></i>Belum upload scan TTD</small><b><?php echo (int) $R['tanpa_ttd']; ?> invoice</b><em>sudah ACC, menunggu tanda tangan basah</em></div>
    <div class="merah klik-tab" data-tab="invoice" data-st="TERBUKA"><small>Piutang terbuka</small><b><?php echo nf_acc($T->sisa); ?></b><em><?php echo (int) $T->n; ?> invoice · lewat JT <?php echo nf_acc($T->lewat); ?></em></div>
</div>

<?php
$saran = array();
if ($acc && (int) $R['draft']->ajuan) $saran[] = '<b>' . (int) $R['draft']->ajuan . ' invoice menunggu ACC Anda</b> (' . nf_acc($R['draft']->nilai_ajuan) . ') — buka tab <a href="' . site_url('Invoice?tab=acc') . '">Menunggu ACC</a>.';
if ((int) $R['draft']->tolak) $saran[] = '<b>' . (int) $R['draft']->tolak . ' draft ditolak Finance</b> — perbaiki sesuai catatan lalu ajukan ulang.';
if ($R['tanpa_ttd']) $saran[] = '<b>' . $R['tanpa_ttd'] . ' invoice sudah ACC tetapi scan TTD basah belum diupload.</b> Upload agar invoice berstatus Final dan bisa dilihat Gudang / Service / Marketing lengkap dengan buktinya.';
if ($telat) $saran[] = '<b>' . $telat . ' dokumen sudah lebih dari 7 hari belum di-invoice.</b> Tagih paling lambat 1–3 hari setelah barang dikirim / WO selesai agar arus kas tidak tertahan.';
if ((int) $T->n_lewat) $saran[] = '<b>' . (int) $T->n_lewat . ' invoice lewat jatuh tempo</b> (' . nf_acc($T->lewat) . '). Hubungi customer & cek di <a href="' . site_url('LaporanKeuangan/umur_piutang?rinci=1') . '">Umur Piutang</a>.';
if ((int) $T->tanpa_fp) $saran[] = '<b>' . (int) $T->tanpa_fp . ' invoice ber-PPN belum ada No. Faktur Pajak.</b> Terbitkan e-Faktur paling lambat akhir bulan berikutnya, lalu isi nomornya di detail invoice.';
if ($set['inv_bank'] === '') $saran[] = 'Rekening pembayaran belum diisi di <a href="#" data-acc-modal="' . site_url('Invoice/form_setting') . '">Pengaturan invoice</a> — akan tampil di cetakan invoice.';
?>
<?php if ($saran) { ?><div class="inv-saran"><b><i class="fas fa-lightbulb mr-1"></i>Perlu perhatian</b><ul class="mb-0 pl-3 mt-1"><li><?php echo implode('</li><li>', $saran); ?></li></ul></div><?php } ?>

<div class="card"><div class="card-body">
    <div class="inv-tab">
        <a href="<?php echo site_url('Invoice?tab=antrian'); ?>" class="<?php echo $tab !== 'invoice' ? 'aktif' : ''; ?>"><i class="fas fa-inbox mr-1"></i>Siap ditagih <span class="badge badge-pill badge-danger"><?php echo $R['n_siap']; ?></span></a>
        <a href="<?php echo site_url('Invoice?tab=acc'); ?>" class="<?php echo $tab === 'acc' ? 'aktif' : ''; ?>"><i class="fas fa-user-check mr-1"></i>Draft &amp; menunggu ACC <span class="badge badge-pill badge-<?php echo (int) $R['draft']->ajuan ? 'warning' : 'light'; ?>"><?php echo count($draft); ?></span></a>
        <a href="<?php echo site_url('Invoice?tab=invoice'); ?>" class="<?php echo $tab === 'invoice' ? 'aktif' : ''; ?>"><i class="fas fa-file-invoice-dollar mr-1"></i>Invoice terbit</a>
        <span class="ml-auto align-self-center">
            <?php if ($boleh['edit']) { ?><button type="button" class="btn btn-sm btn-light border" data-acc-modal="<?php echo site_url('Invoice/form_setting'); ?>"><i class="fas fa-cog mr-1"></i>Pengaturan</button><?php } ?>
            <a class="btn btn-sm btn-light border" href="<?php echo site_url('Piutang'); ?>"><i class="fas fa-hand-holding-usd mr-1"></i>Piutang Usaha</a>
        </span>
    </div>

<?php if ($tab === 'acc') { $stD = array('DRAFT' => 'secondary', 'DIAJUKAN' => 'warning', 'DITOLAK' => 'danger'); ?>
    <div class="small text-muted mb-2"><?php echo $acc ? 'Periksa rincian (Cetak draft), lalu <b>ACC</b> untuk menerbitkan nomor invoice resmi & memposting jurnal, atau <b>Tolak</b> dengan alasan.' : 'Draft belum masuk pembukuan. Klik <b>Ajukan</b> agar Finance memeriksa & meng-ACC.'; ?></div>
    <div class="table-responsive">
    <table class="table table-sm table-hover inv-t">
        <thead><tr><th>No. draft</th><th>Tanggal</th><th>Ditagihkan ke</th><th>Dokumen</th><th class="num">Total</th><th>Status</th><th>Oleh</th><th class="text-right">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($draft as $d) { ?>
            <tr>
                <td class="text-nowrap"><b><?php echo $e($d->no_draft); ?></b></td>
                <td class="text-nowrap"><?php echo tgl_singkat($d->tanggal); ?></td>
                <td><?php echo $e($d->kontak); ?></td>
                <td class="small"><?php echo $e($d->ringkas); ?></td>
                <td class="num"><?php echo $rp($d->total); ?></td>
                <td><span class="badge badge-<?php echo $stD[$d->status] ?? 'light'; ?>"><?php echo $e(Mod_invoice::label_draft($d->status)); ?></span>
                    <?php if ($d->status === 'DITOLAK' && $d->catatan !== '') echo '<div class="small text-danger">' . $e($d->catatan) . '</div>'; ?></td>
                <td class="small"><?php echo $e($d->dibuat_oleh); ?><?php echo $d->diajukan_pada ? '<div class="text-muted">diajukan ' . date('d/m H:i', strtotime($d->diajukan_pada)) . '</div>' : ''; ?></td>
                <td class="text-right text-nowrap">
                    <?php if ($d->sumber !== 'UNIT') { ?><a class="btn btn-xs btn-outline-secondary" target="_blank" href="<?php echo site_url('Invoice/cetak_draft/' . $d->id); ?>" title="Cetak / lihat draft"><i class="fas fa-eye"></i></a>
                    <?php if ($boleh['add']) { ?><a href="#" class="btn btn-xs btn-outline-primary" data-acc-modal="<?php echo site_url('Invoice/form?draft=' . $d->id); ?>" title="Ubah"><i class="fas fa-pen"></i></a><?php } } ?>
                    <?php if ($boleh['add'] && $d->status !== 'DIAJUKAN') { ?><a href="#" class="btn btn-xs btn-primary" data-acc-post="<?php echo site_url('Invoice/draft_aksi'); ?>" data-param='{"id":<?php echo (int) $d->id; ?>,"aksi":"ajukan"}'><i class="fas fa-paper-plane mr-1"></i>Ajukan</a><?php } ?>
                    <?php if ($acc) { ?>
                        <a href="#" class="btn btn-xs btn-success" data-acc-post="<?php echo site_url('Invoice/draft_aksi'); ?>" data-param='{"id":<?php echo (int) $d->id; ?>,"aksi":"acc"}' data-konfirmasi="ACC invoice <?php echo $e($d->kontak); ?> <?php echo $e(nf($d->total)); ?>?" data-teks="Nomor invoice resmi terbit dan jurnal piutang diposting." data-tombol="Ya, ACC"><i class="fas fa-check-double mr-1"></i>ACC</a>
                        <a href="#" class="btn btn-xs btn-outline-danger inv-tolak" data-id="<?php echo (int) $d->id; ?>" data-no="<?php echo $e($d->no_draft); ?>"><i class="fas fa-times mr-1"></i>Tolak</a>
                    <?php } ?>
                    <?php if ($boleh['delete']) { ?><a href="#" class="btn btn-xs btn-outline-danger" data-acc-post="<?php echo site_url('Invoice/draft_aksi'); ?>" data-param='{"id":<?php echo (int) $d->id; ?>,"aksi":"hapus"}' data-konfirmasi="Hapus draft <?php echo $e($d->no_draft); ?>?" data-teks="Dokumen kembali ke antrian siap ditagih." data-tombol="Ya, hapus" title="Hapus"><i class="fas fa-trash"></i></a><?php } ?>
                </td>
            </tr>
        <?php } if ( ! $draft) { ?><tr><td colspan="8" class="text-center text-muted p-4"><i class="fas fa-check-circle mr-1"></i>Tidak ada draft / invoice yang menunggu ACC.</td></tr><?php } ?>
        </tbody>
    </table>
    </div>

<?php } elseif ($tab !== 'invoice') { ?>
    <form class="form-row align-items-end" method="get" id="inv-f">
        <input type="hidden" name="tab" value="antrian">
        <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Dari</label><input type="date" class="form-control form-control-sm" name="dari" value="<?php echo $e($f['dari']); ?>"></div>
        <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Sampai</label><input type="date" class="form-control form-control-sm" name="sampai" value="<?php echo $e($f['sampai']); ?>"></div>
        <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Sumber</label><select name="sumber" class="form-control form-control-sm" id="inv-sumber"><option value="">Semua sumber</option>
            <?php foreach ($S as $k => $v) { ?><option value="<?php echo $k; ?>" <?php echo $f['sumber'] === $k ? 'selected' : ''; ?>><?php echo $e(Mod_invoice::$GRUP[$k] . ' · ' . $v); ?></option><?php } ?></select></div>
        <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Status</label><select name="status" class="form-control form-control-sm">
            <?php foreach (array('siap' => 'Belum ditagih', 'tertagih' => 'Sudah ditagih', 'semua' => 'Semua') as $k => $v) { ?><option value="<?php echo $k; ?>" <?php echo $f['status'] === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php } ?></select></div>
        <div class="col-md-2 mb-2"><label class="small mb-1">Cari</label><input type="search" class="form-control form-control-sm" name="q" value="<?php echo $e($f['q']); ?>" placeholder="No. DO / WO, customer…"></div>
        <div class="col-md-2 mb-2"><button class="btn btn-sm btn-primary btn-block"><i class="fas fa-search mr-1"></i>Tampilkan</button></div>
    </form>
    <div class="small text-muted mb-2">Antrian dimulai <?php echo tgl_singkat($set['inv_mulai']); ?> (atur di Pengaturan). Centang beberapa DO / WO milik customer yang sama untuk dijadikan <b>satu invoice</b>. Part pada DO Work Order tidak muncul di sini karena sudah ikut di invoice WO-nya.</div>
    <div class="table-responsive">
    <table class="table table-sm table-hover inv-t" id="inv-antrian">
        <thead><tr><th style="width:28px"><input type="checkbox" id="inv-all" title="Pilih semua yang tampil"></th><th>Sumber</th><th>Tanggal</th><th>No. dokumen</th><th>Ditagihkan ke</th><th>Referensi</th><th class="num">Item</th><th class="num" style="min-width:130px">Nilai (sebelum PPN)</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($antrian as $r) { $u = $umur($r['tgl']); $bisa = ! $r['faktur'] && $r['sumber'] !== 'UNIT'; ?>
            <tr data-key="<?php echo $e($r['key']); ?>" data-kontak="<?php echo $e($r['kontak']); ?>">
                <td><?php if ($bisa && $boleh['add']) { ?><input type="checkbox" class="inv-cek"><?php } ?></td>
                <td><span class="inv-src badge-<?php echo $warna[$r['sumber']]; ?>"><i class="fas <?php echo $ikon[$r['sumber']]; ?> mr-1"></i><?php echo $e($S[$r['sumber']]); ?></span></td>
                <td class="text-nowrap" data-order="<?php echo $e($r['tgl']); ?>"><?php echo tgl_singkat($r['tgl']); ?><?php if ( ! $r['faktur']) { ?><div class="small <?php echo $u > 7 ? 'text-danger font-weight-bold' : 'text-muted'; ?>"><?php echo $u; ?> hari</div><?php } ?></td>
                <td class="text-nowrap"><b><?php echo $e($r['no']); ?></b></td>
                <td><?php echo $e($r['kontak']); ?></td>
                <td class="small"><?php echo $e($r['ref']); ?><?php echo $r['cek'] !== '' ? '<div class="text-danger"><i class="fas fa-exclamation-triangle mr-1"></i>' . $e($r['cek']) . '</div>' : ''; ?></td>
                <td class="num"><?php echo (int) $r['item']; ?></td>
                <td class="num" data-order="<?php echo (float) $r['nilai']; ?>"><?php echo $rp($r['nilai']); ?></td>
                <td><?php if ( ! $r['faktur']) echo '<span class="badge badge-secondary">Belum ditagih</span>';
                    elseif (($r['faktur'][2] ?? 'F') === 'D') echo '<a href="' . site_url('Invoice?tab=acc') . '" class="badge badge-warning">' . $e(Mod_invoice::label_draft($r['faktur'][3] ?? 'DRAFT')) . ' · ' . $e($r['faktur'][1]) . '</a>';
                    else echo '<a href="#" data-acc-modal="' . site_url('Invoice/detail/' . $r['faktur'][0]) . '" class="badge badge-success">' . $e($r['faktur'][1]) . '</a>'; ?></td>
                <td class="text-right text-nowrap">
                    <?php if ($boleh['add'] && ! $r['faktur']) {
                        if ($r['sumber'] === 'UNIT') { ?>
                            <a href="#" class="btn btn-xs btn-warning" data-acc-post="<?php echo site_url('Invoice/ajukan_unit'); ?>" data-param='{"id":<?php echo (int) $r['id_unit']; ?><?php echo $acc ? ',"langsung":1' : ''; ?>}' data-konfirmasi="<?php echo $acc ? 'ACC & terbitkan' : 'Ajukan'; ?> invoice unit SPK <?php echo $e($r['no']); ?>?" data-teks="<?php echo $acc ? 'Piutang, pendapatan, PPN, titipan BBN & fee mediator langsung dijurnal.' : 'Finance akan memeriksa lalu meng-ACC.'; ?>" data-tombol="Ya"><i class="fas fa-file-invoice-dollar mr-1"></i>Invoice</a>
                        <?php } else { ?>
                            <a href="#" class="btn btn-xs btn-primary" data-acc-modal="<?php echo site_url('Invoice/form?k[]=' . rawurlencode($r['key'])); ?>"><i class="fas fa-file-invoice-dollar mr-1"></i>Invoice</a>
                    <?php } } elseif ($r['faktur'] && ($r['faktur'][2] ?? 'F') === 'F' && $boleh['print']) { ?>
                        <a class="btn btn-xs btn-outline-secondary" target="_blank" href="<?php echo site_url('Invoice/cetak/' . $r['faktur'][0]); ?>"><i class="fas fa-print"></i></a>
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    </div>
    <div class="inv-bar" id="inv-bar">
        <span id="inv-bar-info"></span>
        <button type="button" class="btn btn-sm btn-light ml-auto" id="inv-bar-batal">Batal pilih</button>
        <button type="button" class="btn btn-sm btn-primary" id="inv-bar-buat"><i class="fas fa-file-invoice-dollar mr-1"></i>Buat satu invoice</button>
    </div>

<?php } else { ?>
    <form class="form-row align-items-end" method="get">
        <input type="hidden" name="tab" value="invoice">
        <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Dari</label><input type="date" class="form-control form-control-sm" name="idari" value="<?php echo $e($fi['dari']); ?>"></div>
        <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Sampai</label><input type="date" class="form-control form-control-sm" name="isampai" value="<?php echo $e($fi['sampai']); ?>"></div>
        <div class="col-6 col-md-2 mb-2"><label class="small mb-1">Status</label><select name="istatus" class="form-control form-control-sm">
            <?php foreach ($st as $k => $v) { ?><option value="<?php echo $k; ?>" <?php echo $fi['status'] === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php } ?></select></div>
        <div class="col-md-3 mb-2"><label class="small mb-1">Cari</label><input type="search" class="form-control form-control-sm" name="iq" value="<?php echo $e($fi['q']); ?>" placeholder="No. invoice, customer, DO, WO…"></div>
        <div class="col-md-2 mb-2"><button class="btn btn-sm btn-primary btn-block"><i class="fas fa-search mr-1"></i>Tampilkan</button></div>
    </form>
    <div class="table-responsive">
    <table class="table table-sm table-hover inv-t acc-dt">
        <thead><tr><th>Tanggal</th><th>No. invoice</th><th>Customer</th><th>Dokumen</th><th>Jatuh tempo</th><th class="num">Total</th><th class="num">Sisa</th><th>Bayar</th><th>Persetujuan &amp; berkas</th><th class="text-right">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($inv as $r) { $sisa = (float) $r->total - (float) $r->terbayar; $lewat = in_array($r->status, array('BELUM', 'SEBAGIAN'), true) && $r->jatuh_tempo < $hari; ?>
            <tr>
                <td data-order="<?php echo $r->tanggal; ?>" class="text-nowrap"><?php echo tgl_singkat($r->tanggal); ?></td>
                <td class="text-nowrap"><a href="#" data-acc-modal="<?php echo site_url('Invoice/detail/' . $r->id); ?>"><b><?php echo $e($r->no_faktur); ?></b></a>
                    <?php echo (float) $r->ppn > 0 ? ($r->no_faktur_pajak !== '' ? '<div class="small text-muted">FP ' . $e($r->no_faktur_pajak) . '</div>' : '<div class="small text-warning">belum ada No. FP</div>') : ''; ?></td>
                <td><?php echo $e($r->kontak); ?></td>
                <td><?php if ($r->dok) { foreach (explode('|', $r->dok) as $d) { list($s1, $n1) = array_pad(explode(':', $d, 2), 2, ''); echo '<span class="inv-chip">' . $e(($s1 === 'WO' ? 'WO ' : ($s1 === 'UNIT' ? 'SPK ' : 'DO ')) . $n1) . '</span>'; } } else echo '<span class="small text-muted">' . $e($r->no_referensi ?: 'manual') . '</span>'; ?></td>
                <td data-order="<?php echo $r->jatuh_tempo; ?>" class="text-nowrap <?php echo $lewat ? 'text-danger font-weight-bold' : ''; ?>"><?php echo tgl_singkat($r->jatuh_tempo); ?><?php if ($lewat) echo '<div class="small">telat ' . $umur($r->jatuh_tempo) . ' hari</div>'; ?></td>
                <td class="num" data-order="<?php echo (float) $r->total; ?>"><?php echo $rp($r->total); ?></td>
                <td class="num" data-order="<?php echo $sisa; ?>"><?php echo $r->status === 'BATAL' ? '-' : $rp($sisa); ?></td>
                <td><span class="acc-status acc-status--<?php echo $r->status; ?>"><?php echo $stL[$r->status] ?? $r->status; ?></span></td>
                <td class="small text-nowrap"><?php if ($r->status !== 'BATAL') {
                    echo $r->acc_pada ? '<div class="text-success"><i class="fas fa-check-double mr-1"></i>ACC ' . $e($r->acc_oleh) . '</div>' : '<div class="text-muted"><i class="fas fa-check mr-1"></i>terbit sebelum v28</div>';
                    echo $r->ttd_file ? '<a target="_blank" href="' . site_url('Invoice/berkas/' . $r->id . '/TTD') . '" class="d-block text-primary"><i class="fas fa-file-signature mr-1"></i>Scan TTD · Final</a>'
                        : ($boleh['upload'] ? '<a href="#" data-acc-modal="' . site_url('Invoice/form_upload/' . $r->id . '/TTD') . '" class="d-block text-warning"><i class="fas fa-upload mr-1"></i>Upload scan TTD</a>' : '<span class="d-block text-warning">menunggu TTD</span>');
                    if ((float) $r->ppn > 0) echo $r->fp_file ? '<a target="_blank" href="' . site_url('Invoice/berkas/' . $r->id . '/FP') . '" class="d-block text-primary"><i class="fas fa-receipt mr-1"></i>Faktur pajak</a>'
                        : ($boleh['upload'] ? '<a href="#" data-acc-modal="' . site_url('Invoice/form_upload/' . $r->id . '/FP') . '" class="d-block text-muted"><i class="fas fa-upload mr-1"></i>Upload faktur pajak</a>' : '');
                } ?></td>
                <td class="text-right text-nowrap">
                    <?php if ($boleh['add'] && in_array($r->status, array('BELUM', 'SEBAGIAN'), true)) { ?><a href="#" class="btn btn-xs btn-success" data-acc-modal="<?php echo site_url('Invoice/form_bayar/' . $r->id); ?>" title="Catat pembayaran"><i class="fas fa-hand-holding-usd mr-1"></i>Bayar</a><?php } ?>
                    <?php if ($boleh['print']) { ?><a class="btn btn-xs btn-outline-secondary" target="_blank" href="<?php echo site_url('Invoice/cetak/' . $r->id); ?>" title="Cetak invoice"><i class="fas fa-print"></i></a><?php } ?>
                    <?php if ($boleh['upload'] && $r->status !== 'BATAL') { ?><a href="#" class="btn btn-xs btn-outline-primary" data-acc-modal="<?php echo site_url('Invoice/form_upload/' . $r->id . '/TTD'); ?>" title="Upload scan TTD"><i class="fas fa-file-signature"></i></a><?php } ?>
                    <?php if ($acc && $boleh['delete'] && $r->status === 'BELUM') { ?><a href="#" class="btn btn-xs btn-outline-danger" data-acc-post="<?php echo site_url('Invoice/batal'); ?>" data-param='{"id":<?php echo (int) $r->id; ?>}' data-konfirmasi="Batalkan invoice <?php echo $e($r->no_faktur); ?>?" data-teks="Jurnal dihapus dan dokumen DO / WO kembali ke antrian siap ditagih." data-tombol="Ya, batalkan" title="Batalkan"><i class="fas fa-ban"></i></a><?php } ?>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    </div>
<?php } ?>
</div></div>

<script src="<?php echo base_url('assets/js/top-acc.js?v=2.0.0'); ?>"></script>
<script>
$(function () {
    // kartu KPI = filter sumber
    $('.inv-kpi .klik-tab').on('click', function () { location.href = '<?php echo site_url('Invoice'); ?>?tab=' + $(this).data('tab') + ($(this).data('st') ? '&istatus=' + $(this).data('st') + '&idari=2000-01-01' : ''); });
    $(document).on('click', '.inv-tolak', function (ev) {
        ev.preventDefault(); var id = $(this).data('id'), no = $(this).data('no');
        Swal.fire({ title: 'Tolak ' + no + '?', input: 'textarea', inputPlaceholder: 'Alasan penolakan (dibaca pembuat draft)', showCancelButton: true, confirmButtonText: 'Tolak', cancelButtonText: 'Batal', confirmButtonColor: '#d33',
            inputValidator: function (v) { return !$.trim(v) && 'Alasan wajib diisi'; } }).then(function (r) {
            if (!r.value) return;
            $.post('<?php echo site_url('Invoice/draft_aksi'); ?>', { id: id, aksi: 'tolak', alasan: r.value }, null, 'json').done(function (x) { if (x.status) { toastr.success(x.pesan); setTimeout(function () { location.reload(); }, 450); } else toastr.error(x.pesan); });
        });
    });
    $('.inv-kpi .klik').on('click', function () { var f = $('#inv-f'); if (!f.length) { location.href = '<?php echo site_url('Invoice?tab=antrian&sumber='); ?>' + $(this).data('src'); return; } f.find('[name=sumber]').val($(this).data('src')); f.find('[name=status]').val('siap'); f.submit(); });

    var $t = $('#inv-antrian');
    if (!$t.length) return;
    if ($.fn.DataTable) $t.DataTable({ pageLength: 50, order: [[2, 'asc']], autoWidth: false, columnDefs: [{ targets: [0, 9], orderable: false }],
        dom: "<'row align-items-center'<'col-sm-6'l><'col-sm-6 text-right'f>>t<'row align-items-center'<'col-sm-6'i><'col-sm-6'p>>", language: { emptyTable: 'Tidak ada dokumen untuk filter ini.' } });
    var pilih = function () { return $('#inv-antrian .inv-cek:checked').closest('tr'); };
    var segar = function () {
        var p = pilih(), n = p.length, nama = {};
        p.each(function () { nama[$(this).data('kontak')] = 1; });
        $('#inv-antrian tr').removeClass('pilih'); p.addClass('pilih');
        var beda = Object.keys(nama).length;
        $('#inv-bar').toggleClass('on', n > 0);
        $('#inv-bar-info').html('<b>' + n + '</b> dokumen dipilih' + (beda > 1 ? ' · <span class="text-warning"><i class="fas fa-exclamation-triangle"></i> ' + beda + ' customer berbeda</span>' : ''));
    };
    $(document).on('change', '#inv-antrian .inv-cek', segar);
    $('#inv-all').on('change', function () { $('#inv-antrian tbody .inv-cek').prop('checked', this.checked); segar(); });
    $('#inv-bar-batal').on('click', function () { $('#inv-antrian .inv-cek, #inv-all').prop('checked', false); segar(); });
    $('#inv-bar-buat').on('click', function () {
        var k = pilih().map(function () { return 'k[]=' + encodeURIComponent($(this).data('key')); }).get();
        if (k.length) ACC.modal('<?php echo site_url('Invoice/form'); ?>?' + k.join('&'));
    });
});
</script>
