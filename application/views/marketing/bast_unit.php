<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* v28: daftar serah terima kendaraan (BAST unit) */
$e = function ($v) { return html_escape(trim((string) $v)); };
$belum = 0; foreach ($rows as $r) if ( ! $r->id_bast) $belum++;
?>
<style>.bu-t { font-size: 12.5px; } .bu-t td { vertical-align: middle; }</style>
<div class="card"><div class="card-body">
    <form class="form-row align-items-end mb-2" method="get">
        <div class="col-md-5 mb-2"><label class="small mb-1">Cari</label><input type="search" class="form-control form-control-sm" name="q" value="<?php echo $e($f['q']); ?>" placeholder="No. SPK, konsumen, no. rangka, no. BAST"></div>
        <div class="col-md-3 mb-2"><label class="small mb-1">Status</label><select name="status" class="form-control form-control-sm">
            <?php foreach (array('' => 'Semua', 'belum' => 'Belum diserahkan', 'sudah' => 'Sudah diserahkan') as $k => $v) { ?><option value="<?php echo $k; ?>" <?php echo $f['status'] === $k ? 'selected' : ''; ?>><?php echo $v; ?></option><?php } ?></select></div>
        <div class="col-md-2 mb-2"><button class="btn btn-sm btn-primary btn-block"><i class="fas fa-search mr-1"></i>Tampilkan</button></div>
        <div class="col-md-2 mb-2 text-right"><span class="badge badge-warning p-2"><?php echo $belum; ?> unit belum BAST</span></div>
    </form>
    <div class="table-responsive">
    <table class="table table-sm table-hover bu-t acc-dt">
        <thead><tr><th>Tgl SPK</th><th>No. SPK</th><th>Konsumen</th><th>Unit</th><th>No. rangka / mesin</th><th>Serah terima</th><th class="text-right">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r) { ?>
            <tr>
                <td class="text-nowrap" data-order="<?php echo $e($r->tgl_spk); ?>"><?php echo tgl_singkat($r->tgl_spk); ?></td>
                <td class="text-nowrap"><b><?php echo $e($r->no_spk); ?></b><div class="small text-muted"><?php echo $e($r->nama_sales); ?></div></td>
                <td><?php echo $e($r->nama_konsumen); ?><div class="small text-muted"><?php echo $r->cara_bayar === 'KREDIT' ? 'Kredit ' . $e($r->leasing) : 'Tunai'; ?></div></td>
                <td><?php echo $e($r->tipe_kendaraan); ?><?php echo $r->warna ? '<div class="small text-muted">' . $e($r->warna) . '</div>' : ''; ?></td>
                <td class="small"><?php echo $e($r->no_rangka) ?: '<span class="text-warning">rangka belum diisi</span>'; ?><div class="text-muted"><?php echo $e($r->no_mesin); ?></div></td>
                <td><?php echo $r->id_bast ? '<span class="badge badge-success"><i class="fas fa-check mr-1"></i>' . date('d/m/Y H:i', strtotime($r->tgl_bast)) . '</span><div class="small">' . $e($r->no_bast) . ' · ' . $e($r->penerima) . '</div>' : '<span class="badge badge-secondary">Belum</span>'; ?></td>
                <td class="text-right text-nowrap">
                    <?php if ($boleh['add']) { ?><a href="#" class="btn btn-xs <?php echo $r->id_bast ? 'btn-outline-primary' : 'btn-primary'; ?>" data-acc-modal="<?php echo site_url('BastUnit/form/' . $r->id); ?>"><i class="fas fa-<?php echo $r->id_bast ? 'pen' : 'key'; ?> mr-1"></i><?php echo $r->id_bast ? 'Ubah' : 'Serah terima'; ?></a><?php } ?>
                    <?php if ($r->id_bast) { ?><a class="btn btn-xs btn-outline-secondary" target="_blank" href="<?php echo site_url('BastUnit/cetak/' . $r->id); ?>"><i class="fas fa-print"></i></a><?php } ?>
                    <?php if ($r->foto) { ?><a class="btn btn-xs btn-outline-secondary" target="_blank" href="<?php echo site_url('BastUnit/foto/' . $r->id); ?>" title="Foto serah terima"><i class="fas fa-camera"></i></a><?php } ?>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    </div>
</div></div>
<script src="<?php echo base_url('assets/js/top-acc.js?v=2.0.0'); ?>"></script>
