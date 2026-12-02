<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Diskon Customer: daftar customer berdiskon + pilih dari daftar customer, riwayat & pemakaian */
$e = function ($s) { return html_escape((string) $s); };
$tg = function ($t) { return $t ? date('d/m/Y', strtotime($t)) : '-'; };
$BL = array('J' => 'Jasa', 'P' => 'Sparepart', 'JP' => 'Jasa & part');
$sisa = function ($r) use ($hari) { return (int) floor((strtotime($r->tgl_selesai) - strtotime($hari)) / 86400); };
$bolehTambah = $akses->add_level === 'Y'; $bolehUbah = $akses->edit_level === 'Y';
?>
<style>
.dc-kpi { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .75rem; margin-bottom: 1rem; }
.dc-kpi > div { background: #fff; border-radius: .6rem; padding: .8rem 1rem; box-shadow: 0 1px 3px rgba(15,23,42,.08); display: flex; gap: .75rem; align-items: center; }
.dc-kpi i { width: 38px; height: 38px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; }
.dc-kpi b { display: block; font-size: 1.35rem; line-height: 1.1; }
.dc-kpi small { color: #64748b; }
.dc-pct { display: inline-block; min-width: 46px; text-align: center; font-weight: 600; border-radius: 6px; padding: .05rem .4rem; background: #ecfdf5; color: #047857; }
.dc-pct.off { background: #f1f5f9; color: #94a3b8; font-weight: 400; }
.dc-cus-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: .5rem; padding: .6rem .8rem; font-size: 12.5px; }
.dc-cus-card b { font-size: 14px; }
@media (max-width: 767px) { .dc-kpi { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
<section class="content"><div class="container-fluid">
    <div class="dc-kpi">
        <div><i class="fas fa-user-check bg-success text-white"></i><div><b><?php echo $kpi['aktif']; ?></b><small>Customer diskon aktif</small></div></div>
        <div><i class="fas fa-calendar-plus bg-info text-white"></i><div><b><?php echo $kpi['terjadwal']; ?></b><small>Terjadwal</small></div></div>
        <div><i class="fas fa-hourglass-half bg-warning text-white"></i><div><b><?php echo $kpi['segera']; ?></b><small>Berakhir ≤ 14 hari</small></div></div>
        <div><i class="fas fa-hand-holding-usd bg-primary text-white"></i><div><b><?php echo nf($kpi['potongan']); ?></b><small>Total potongan diberikan (Rp)</small></div></div>
    </div>

    <div class="card card-outline card-primary">
        <div class="card-header p-0 border-bottom-0 d-flex align-items-center flex-wrap">
            <ul class="nav nav-tabs border-bottom-0 mr-auto" role="tablist">
                <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#dc-tab-diskon"><i class="fas fa-percent mr-1 text-success"></i> Customer berdiskon <span class="badge badge-light border"><?php echo count($grup); ?></span></a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#dc-tab-cus"><i class="fas fa-address-book mr-1 text-primary"></i> Daftar customer <span class="badge badge-light border"><?php echo count($cus); ?></span></a></li>
            </ul>
            <div class="px-2 py-1 d-flex" style="gap:.35rem">
                <a class="btn btn-sm btn-outline-secondary" href="<?php echo site_url('DiskonCustomer/excel'); ?>"><i class="fas fa-file-excel mr-1"></i> Excel</a>
                <?php if ($bolehTambah) { ?><button class="btn btn-sm btn-primary dc-baru"><i class="fas fa-plus mr-1"></i> Diskon baru</button><?php } ?>
            </div>
        </div>
        <div class="card-body tab-content">
            <div class="tab-pane fade show active" id="dc-tab-diskon">
                <div class="mb-2 d-flex flex-wrap" style="gap:.35rem">
                    <?php foreach (array('' => 'Semua', 'Aktif' => 'Aktif', 'Terjadwal' => 'Terjadwal', 'Berakhir' => 'Berakhir', 'Nonaktif' => 'Nonaktif') as $k => $l) { ?>
                    <button type="button" class="btn btn-xs btn-<?php echo $k === '' ? 'secondary' : 'outline-secondary'; ?> dc-filter" data-f="<?php echo $k; ?>"><?php echo $l; ?></button><?php } ?>
                </div>
                <table class="table table-hover w-100" id="dc-tabel">
                    <thead><tr><th>Customer</th><th>Berlaku</th><th class="text-center">Jasa</th><th class="text-center">Part</th><th>Periode</th><th>Status</th><th class="text-right">Dipakai</th><th class="text-right">Potongan (Rp)</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($grup as $g) { $r = $g->cur; $sh = $sisa($r); ?>
                        <tr>
                            <td><b><?php echo $e($g->nama); ?></b><div class="small text-muted"><?php echo $e($g->kode); ?><?php echo $g->n > 1 ? ' · ' . $g->n . ' riwayat' : ''; ?></div></td>
                            <td><?php echo $BL[$r->berlaku] ?? $r->berlaku; ?></td>
                            <td class="text-center"><span class="dc-pct<?php echo $r->berlaku === 'P' ? ' off' : ''; ?>"><?php echo $r->berlaku !== 'P' ? Diskon::pct($r->disc_jasa) . '%' : '-'; ?></span></td>
                            <td class="text-center"><span class="dc-pct<?php echo $r->berlaku === 'J' ? ' off' : ''; ?>"><?php echo $r->berlaku !== 'J' ? Diskon::pct($r->disc_part) . '%' : '-'; ?></span></td>
                            <td data-order="<?php echo $r->tgl_selesai; ?>"><?php echo $tg($r->tgl_mulai) . ' – ' . $tg($r->tgl_selesai); ?>
                                <?php if ($r->st[0] === 'Aktif') { ?><div class="small <?php echo $sh <= 14 ? 'text-danger' : 'text-muted'; ?>">sisa <?php echo $sh; ?> hari</div><?php } ?></td>
                            <td data-search="<?php echo $r->st[0]; ?>"><span class="badge badge-<?php echo $r->st[1]; ?>"><?php echo $r->st[0]; ?></span></td>
                            <td class="text-right"><?php echo $g->pakai ? nf($g->pakai->n) . ' WO' : '-'; ?></td>
                            <td class="text-right"><?php echo $g->pakai ? nf($g->pakai->pot) : '-'; ?></td>
                            <td>
                                <button class="btn btn-xs btn-outline-primary dc-riwayat" data-kode="<?php echo $e($g->kode); ?>" data-nama="<?php echo $e($g->nama); ?>" title="Riwayat & pemakaian"><i class="fas fa-history"></i></button>
                                <?php if ($bolehUbah) { ?>
                                <button class="btn btn-xs btn-outline-success dc-ubah" data-id="<?php echo $r->id; ?>" title="Ubah"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-xs btn-outline-info dc-perpanjang" data-id="<?php echo $r->id; ?>" title="Perpanjang (buat periode baru)"><i class="fas fa-redo"></i></button>
                                <button class="btn btn-xs btn-outline-warning dc-aktif" data-id="<?php echo $r->id; ?>" title="<?php echo $r->aktif === 'Y' ? 'Nonaktifkan' : 'Aktifkan'; ?>"><i class="fas fa-power-off"></i></button>
                                <?php } if ($akses->delete_level === 'Y') { ?>
                                <button class="btn btn-xs btn-outline-danger dc-hapus" data-id="<?php echo $r->id; ?>" title="Hapus"><i class="fas fa-trash"></i></button><?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
            <div class="tab-pane fade" id="dc-tab-cus">
                <p class="small text-muted mb-2">Pilih customer lalu klik <b>Beri diskon</b>. Customer gabungan dari master After Sales &amp; Gudang.</p>
                <table class="table table-hover w-100" id="dc-tabel-cus">
                    <thead><tr><th>Customer</th><th>Kota</th><th>Telp</th><th>Diskon saat ini</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($cus as $c) { $d = $c->disc; ?>
                        <tr>
                            <td><b><?php echo $e($c->nama_cus); ?></b><div class="small text-muted"><?php echo $e($c->kode_cus); ?></div></td>
                            <td><?php echo $e($c->kota); ?></td>
                            <td><?php echo $e(trim($c->no_tlp . ' ' . $c->tlp_person)); ?></td>
                            <td><?php if ($d) { ?><span class="badge badge-<?php echo $d->st[1]; ?>"><?php echo $d->st[0]; ?></span>
                                <span class="small"><?php echo ($d->berlaku !== 'P' ? 'J ' . Diskon::pct($d->disc_jasa) . '% ' : '') . ($d->berlaku !== 'J' ? 'P ' . Diskon::pct($d->disc_part) . '%' : ''); ?></span><?php } else { ?><span class="text-muted small">—</span><?php } ?></td>
                            <td><?php if ($bolehTambah) { ?><button class="btn btn-xs btn-primary dc-beri" title="Beri diskon" data-v="<?php echo $e($c->kode_cus . '|' . $c->nama_cus); ?>"><i class="fas fa-percent"></i></button><?php } ?>
                                <?php if ($d) { ?><button class="btn btn-xs btn-outline-primary dc-riwayat" title="Riwayat" data-kode="<?php echo $e($c->kode_cus); ?>" data-nama="<?php echo $e($c->nama_cus); ?>"><i class="fas fa-history"></i></button><?php } ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div></section>

<div class="modal fade" id="dc-modal" tabindex="-1"><div class="modal-dialog modal-lg"><form class="modal-content" id="dc-form" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-percent text-success mr-1"></i> <span class="dc-judul">Diskon customer</span></h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <input type="hidden" name="id" value="">
        <div class="form-row">
            <div class="form-group col-md-6"><label>Customer <span class="text-danger">*</span></label>
                <select name="customer" class="form-control dc-cus" required>
                    <option value="">— pilih customer —</option>
                    <?php foreach ($cus as $c) { ?><option value="<?php echo $e($c->kode_cus . '|' . $c->nama_cus); ?>" data-kode="<?php echo $e($c->kode_cus); ?>" data-alamat="<?php echo $e($c->alamat); ?>" data-kota="<?php echo $e($c->kota); ?>" data-tlp="<?php echo $e(trim($c->no_tlp . ' ' . $c->tlp_person)); ?>"><?php echo $e($c->nama_cus); ?></option><?php } ?>
                </select>
            </div>
            <div class="form-group col-md-6"><label>Detail customer</label><div class="dc-cus-card text-muted">Pilih customer untuk melihat detail.</div></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-5"><label class="d-block">Diskon berlaku untuk</label>
                <div class="btn-group btn-group-toggle w-100" data-toggle="buttons">
                    <label class="btn btn-outline-primary btn-sm"><input type="radio" name="berlaku" value="J"> Jasa</label>
                    <label class="btn btn-outline-primary btn-sm"><input type="radio" name="berlaku" value="P"> Sparepart</label>
                    <label class="btn btn-outline-primary btn-sm active"><input type="radio" name="berlaku" value="JP" checked> Keduanya</label>
                </div></div>
            <div class="form-group col-6 col-md-2 dc-j"><label>Jasa (%)</label><input type="number" name="disc_jasa" class="form-control" min="0" max="100" step="0.01"></div>
            <div class="form-group col-6 col-md-2 dc-p"><label>Sparepart (%)</label><input type="number" name="disc_part" class="form-control" min="0" max="100" step="0.01"></div>
            <div class="form-group col-md-3"><label class="d-block">Status</label>
                <div class="custom-control custom-switch mt-1"><input type="checkbox" class="custom-control-input" id="dc-aktif" checked><label class="custom-control-label" for="dc-aktif">Aktif</label></div></div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-3"><label>Mulai <span class="text-danger">*</span></label><input type="date" name="tgl_mulai" class="form-control" required></div>
            <div class="form-group col-md-3"><label>Selesai <span class="text-danger">*</span></label><input type="date" name="tgl_selesai" class="form-control" required></div>
            <div class="form-group col-md-6"><label>Periode cepat</label><div class="btn-group btn-group-sm d-flex">
                <button type="button" class="btn btn-outline-secondary dc-cepat" data-b="1">1 bln</button><button type="button" class="btn btn-outline-secondary dc-cepat" data-b="3">3 bln</button>
                <button type="button" class="btn btn-outline-secondary dc-cepat" data-b="6">6 bln</button><button type="button" class="btn btn-outline-secondary dc-cepat" data-b="12">1 thn</button>
                <button type="button" class="btn btn-outline-secondary dc-cepat" data-b="tahun">s.d. akhir tahun</button></div></div>
        </div>
        <div class="form-group mb-0"><label>Keterangan / dasar pemberian</label><input name="keterangan" class="form-control" maxlength="250" placeholder="mis. kontrak servis 2027 · fleet 20 unit · disetujui Kacab"></div>
        <div class="alert alert-light border small mt-3 mb-0"><i class="fas fa-info-circle text-info"></i> Diskon dipakai saat opsi <b>Diskon customer</b> dicentang di Estimasi Penawaran Service / Estimasi Penawaran gudang. Bila digabung dengan diskon group part, potongan bertingkat: 100.000 × 0,90 × 0,95 = 85.500.</div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit"><i class="fas fa-save mr-1"></i> Simpan</button></div>
</form></div></div>

<div class="modal fade" id="dc-m-riwayat" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-history text-primary mr-1"></i> Riwayat diskon <small class="text-muted dc-r-nama"></small></h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
    <div class="modal-body">
        <h6 class="text-muted">Periode diskon</h6>
        <table class="table table-sm table-hover"><thead><tr><th>Periode</th><th>Berlaku</th><th class="text-center">Jasa</th><th class="text-center">Part</th><th>Status</th><th>Keterangan</th></tr></thead><tbody class="dc-r-diskon"></tbody></table>
        <h6 class="text-muted mt-3">WO yang memakai diskon customer (50 terakhir)</h6>
        <table class="table table-sm table-hover mb-0"><thead><tr><th>No. WO</th><th>Tanggal</th><th>No. polisi</th><th class="text-right">Potongan (Rp)</th></tr></thead><tbody class="dc-r-wo"></tbody></table>
    </div>
</div></div></div>

<script>
(function () {
    var SITE = '<?php echo rtrim(site_url(), '/'); ?>/', $m = $('#dc-modal'), $f = $('#dc-form'), tabel, BL = { J: 'Jasa', P: 'Sparepart', JP: 'Jasa & part' };
    function pesan(ok, t) { if (window.Swal) Swal.fire({ position: 'center', icon: ok ? 'success' : 'error', title: t, showConfirmButton: !ok, timer: ok ? 1500 : undefined }); else alert(t); }
    function ymd(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
    function txt(s) { return $('<div>').text(s == null ? '' : s).html(); }
    function nf(n) { return Number(n || 0).toLocaleString('id-ID'); }
    function pct(n) { return parseFloat(n || 0).toString().replace('.', ','); }
    $(function () {
        tabel = $('#dc-tabel').DataTable({ order: [[0, 'asc']], pageLength: 25, autoWidth: false, columnDefs: [{ targets: [8], orderable: false }], language: { sEmptyTable: 'Belum ada customer berdiskon. Buka tab Daftar customer lalu klik Beri diskon.' } });
        $('#dc-tabel-cus').DataTable({ order: [[0, 'asc']], pageLength: 25, autoWidth: false, columnDefs: [{ targets: [4], orderable: false }] });
    });
    $('.dc-filter').on('click', function () { $('.dc-filter').removeClass('btn-secondary').addClass('btn-outline-secondary'); $(this).addClass('btn-secondary').removeClass('btn-outline-secondary'); tabel.column(5).search($(this).data('f') ? '^' + $(this).data('f') + '$' : '', true, false).draw(); });
    if ($.fn.select2) $f.find('.dc-cus').select2({ dropdownParent: $m, width: '100%' });
    function info() {
        var o = $f.find('.dc-cus option:selected');
        if (!o.val()) { $('.dc-cus-card').addClass('text-muted').text('Pilih customer untuk melihat detail.'); return; }
        $('.dc-cus-card').removeClass('text-muted').html('<b>' + txt(o.text()) + '</b><div>Kode: ' + txt(o.data('kode') || '-') + '</div><div>' + txt((o.data('alamat') || '') + (o.data('kota') ? ', ' + o.data('kota') : '')) + '</div><div>Telp: ' + txt(o.data('tlp') || '-') + '</div>');
    }
    function berlaku() { var v = $f.find('[name=berlaku]:checked').val(); $f.find('.dc-j').toggle(v !== 'P'); $f.find('.dc-p').toggle(v !== 'J'); }
    function setBerlaku(v) { $f.find('[name=berlaku]').each(function () { var on = this.value === v; this.checked = on; $(this).parent().toggleClass('active', on); }); berlaku(); }
    function pilihCus(v, nama) { var $s = $f.find('.dc-cus'); if (v && !$s.find('option').filter(function () { return this.value === v; }).length) $s.append($('<option>').val(v).text(nama)); $s.val(v).trigger('change'); }
    function baru(v) { $f[0].reset(); $f.find('[name=id]').val(''); pilihCus(v || '', ''); setBerlaku('JP'); $f.find('[name=tgl_mulai]').val(ymd(new Date())); $('#dc-aktif').prop('checked', true); $('.dc-judul').text('Diskon customer baru'); $m.modal('show'); }
    $f.on('change', '.dc-cus', info).on('change', '[name=berlaku]', berlaku);
    $f.on('click', '.dc-cepat', function () {
        var a = $f.find('[name=tgl_mulai]').val() ? new Date($f.find('[name=tgl_mulai]').val()) : new Date(), b = $(this).data('b'), s;
        if (!$f.find('[name=tgl_mulai]').val()) $f.find('[name=tgl_mulai]').val(ymd(a));
        if (b === 'tahun') s = new Date(a.getFullYear(), 11, 31); else { s = new Date(a); s.setMonth(s.getMonth() + b); s.setDate(s.getDate() - 1); }
        $f.find('[name=tgl_selesai]').val(ymd(s));
    });
    $(document).on('click', '.dc-baru', function () { baru(''); });
    $(document).on('click', '.dc-beri', function () { baru($(this).data('v')); });
    function isi(id, perpanjang) {
        $.getJSON(SITE + 'DiskonCustomer/get/' + id, function (o) {
            if (!o.status) return pesan(false, o.pesan);
            var d = o.data; $f[0].reset();
            pilihCus(d.kode_cus + '|' + d.nama_cus, d.nama_cus); setBerlaku(d.berlaku);
            $f.find('[name=disc_jasa]').val(parseFloat(d.disc_jasa) || ''); $f.find('[name=disc_part]').val(parseFloat(d.disc_part) || ''); $f.find('[name=keterangan]').val(d.keterangan);
            if (perpanjang) {
                var a = new Date(d.tgl_selesai); a.setDate(a.getDate() + 1); if (a < new Date()) a = new Date();
                var lama = (new Date(d.tgl_selesai) - new Date(d.tgl_mulai)), s = new Date(a.getTime() + lama);
                $f.find('[name=id]').val(''); $f.find('[name=tgl_mulai]').val(ymd(a)); $f.find('[name=tgl_selesai]').val(ymd(s)); $('#dc-aktif').prop('checked', true); $('.dc-judul').text('Perpanjang diskon');
            } else {
                $f.find('[name=id]').val(d.id); $f.find('[name=tgl_mulai]').val(d.tgl_mulai); $f.find('[name=tgl_selesai]').val(d.tgl_selesai); $('#dc-aktif').prop('checked', d.aktif === 'Y'); $('.dc-judul').text('Ubah diskon customer');
            }
            $m.modal('show');
        });
    }
    $(document).on('click', '.dc-ubah', function () { isi($(this).data('id'), false); });
    $(document).on('click', '.dc-perpanjang', function () { isi($(this).data('id'), true); });
    $f.on('submit', function (e) {
        e.preventDefault();
        var data = $f.serializeArray(); data.push({ name: 'aktif', value: $('#dc-aktif').is(':checked') ? 'Y' : 'N' });
        $.post(SITE + 'DiskonCustomer/simpan', $.param(data), function (o) { if (o.status) { $m.modal('hide'); pesan(true, o.pesan); setTimeout(function () { location.reload(); }, 900); } else pesan(false, o.pesan); }, 'json')
            .fail(function (x) { pesan(false, (x.responseJSON && x.responseJSON.pesan) || 'Gagal menyimpan'); });
    });
    $(document).on('click', '.dc-riwayat', function () {
        var nama = $(this).data('nama'); $('.dc-r-nama').text(nama); $('.dc-r-diskon,.dc-r-wo').html('<tr><td colspan="6" class="text-muted">memuat…</td></tr>'); $('#dc-m-riwayat').modal('show');
        $.getJSON(SITE + 'DiskonCustomer/riwayat', { kode: $(this).data('kode'), nama: nama }, function (o) {
            $('.dc-r-diskon').html(o.diskon.length ? o.diskon.map(function (r) { return '<tr><td>' + r.periode + '</td><td>' + (BL[r.berlaku] || r.berlaku) + '</td><td class="text-center">' + (r.berlaku !== 'P' ? pct(r.disc_jasa) + '%' : '-') + '</td><td class="text-center">' + (r.berlaku !== 'J' ? pct(r.disc_part) + '%' : '-') + '</td><td><span class="badge badge-' + r.st[1] + '">' + r.st[0] + '</span></td><td class="small">' + txt(r.keterangan) + '</td></tr>'; }).join('') : '<tr><td colspan="6" class="text-muted">-</td></tr>');
            $('.dc-r-wo').html(o.wo.length ? o.wo.map(function (r) { return '<tr><td>' + txt(r.wo_no) + '</td><td>' + txt(String(r.date_open_wo).split('-').reverse().join('/')) + '</td><td>' + txt(r.no_pol) + '</td><td class="text-right">' + nf(r.pot) + '</td></tr>'; }).join('') : '<tr><td colspan="4" class="text-muted">Belum ada WO yang memakai diskon ini.</td></tr>');
        });
    });
    $(document).on('click', '.dc-aktif', function () { $.post(SITE + 'DiskonCustomer/aktif', { id: $(this).data('id') }, function (o) { pesan(o.status, o.pesan); if (o.status) setTimeout(function () { location.reload(); }, 800); }, 'json'); });
    $(document).on('click', '.dc-hapus', function () {
        if (!confirm('Hapus diskon customer ini?')) return;
        $.post(SITE + 'DiskonCustomer/hapus', { id: $(this).data('id') }, function (o) { pesan(o.status, o.pesan); if (o.status) setTimeout(function () { location.reload(); }, 800); }, 'json');
    });
    berlaku();
})();
</script>
