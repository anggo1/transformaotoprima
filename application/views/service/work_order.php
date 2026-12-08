<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
    /* v26: tampilan Work Order (daftar, proses, status kerja) */
    #tabel-appointment { font-size: 12px; }
    #tabel-appointment td { vertical-align: middle; }
    .wo-aksi { display: flex; flex-wrap: wrap; gap: .3rem; min-width: 250px; }
    .wo-btn { white-space: nowrap; font-weight: 500; }
    .btn-sm.wo-btn { font-size: 12px; padding: .25rem .55rem; }
    .wo-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .5rem; padding-bottom: .75rem; margin-bottom: .9rem; border-bottom: 1px solid var(--top-line, #e5e7eb); }
    .wo-head-no { font-size: 17px; font-weight: 600; }
    .wo-head-sub { font-size: 12.5px; color: var(--top-muted, #6b7280); }
    .wo-info { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .5rem 1rem; padding: .75rem 1rem; margin-bottom: .9rem; border-radius: .75rem; background: var(--top-line-2, #f6f7f9); font-size: 12.5px; }
    .wo-info span { display: block; font-size: 11px; color: var(--top-muted, #6b7280); }
    .wo-info .wo-info-wide { grid-column: 1 / -1; }
    .wo-box { border: 1px solid var(--top-line, #e5e7eb); border-radius: .75rem; padding: .85rem 1rem; margin-bottom: .9rem; background: var(--top-surface, #fff); }
    .wo-box-title { font-weight: 600; margin-bottom: .6rem; }
    .wo-step { display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 50%; background: var(--top-accent, #0e7c86); color: #fff; font-size: 12px; margin-right: .45rem; }
    .wo-tabel { font-size: 12.5px; } .wo-tabel td { vertical-align: middle; } .wo-tabel tr.pilih td { background: rgba(14, 124, 134, .09); }
    .wo-chip { display: inline-block; font-size: 11.5px; padding: .1rem .5rem; margin: .1rem 0; border-radius: 999px; background: #e7f6ee; color: #0f7a46; white-space: nowrap; }
    .wo-kosong { text-align: center; color: var(--top-muted, #6b7280); padding: 2rem 1rem; }
    .wo-kosong-baris { color: var(--top-muted, #6b7280); padding: .9rem; text-align: center; border: 1px dashed var(--top-line, #d1d5db); border-radius: .6rem; }
    .wo-foot { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; padding-top: .75rem; border-top: 1px solid var(--top-line, #e5e7eb); }
    .wm-op { font-size: 12.5px; padding: .5rem .7rem; border-radius: .5rem; background: var(--top-line-2, #f6f7f9); margin-bottom: .6rem; }
    #wm-list .list-group-item { font-size: 13px; }
    .ws-ring { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)) 2fr; gap: .6rem; margin-bottom: .9rem; }
    .ws-ring > div { border: 1px solid var(--top-line, #e5e7eb); border-radius: .75rem; padding: .55rem .8rem; }
    .ws-ring span { display: block; font-size: 11px; color: var(--top-muted, #6b7280); } .ws-ring b { font-size: 18px; }
    .ws-ring .t-hijau b { color: #0f7a46; } .ws-ring .t-kuning b { color: #b54708; } .ws-ring .t-biru b { color: #1d4ed8; }
    .ws-prog .progress { height: 10px; margin-top: .55rem; border-radius: 999px; }
    .ws-op { display: grid; grid-template-columns: minmax(0, 1fr) 170px 230px; gap: .75rem; align-items: center; border: 1px solid var(--top-line, #e5e7eb); border-left-width: 5px; border-radius: .75rem; padding: .7rem .9rem; margin-bottom: .55rem; background: var(--top-surface, #fff); }
    .ws-op.st-N { border-left-color: #9ca3af; } .ws-op.st-R { border-left-color: #16a34a; background: rgba(22, 163, 74, .04); } .ws-op.st-P { border-left-color: #f59e0b; } .ws-op.st-F { border-left-color: #2563eb; opacity: .8; }
    .ws-op-main { display: flex; gap: .7rem; align-items: flex-start; }
    .ws-op-no { flex: 0 0 28px; height: 28px; border-radius: 50%; background: var(--top-line-2, #f1f3f5); display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 12px; }
    .ws-op-waktu { text-align: center; }
    .ws-jam { font-size: 18px; font-weight: 600; font-variant-numeric: tabular-nums; }
    .st-R .ws-jam { color: #15803d; }
    .ws-op-aksi { display: flex; gap: .4rem; justify-content: flex-end; flex-wrap: wrap; }
    .ws-op-aksi .btn { min-width: 104px; font-weight: 600; }
    .ws-badge { font-size: 11.5px; padding: .3rem .6rem; }
    .top-dark .wo-chip { background: rgba(22, 163, 74, .2); color: #bbf7d0; }
    @media (max-width: 991.98px) { .wo-info { grid-template-columns: repeat(2, minmax(0, 1fr)); } .ws-ring { grid-template-columns: repeat(2, minmax(0, 1fr)); } .ws-op { grid-template-columns: 1fr; } .ws-op-waktu { text-align: left; } .ws-op-aksi { justify-content: flex-start; } }
</style>

<section class="content">
    <div class="card card-primary card-outline card-outline-tabs">
        <div class="card-header p-0 border-bottom-0">
            <ul class="nav nav-tabs" role="tablist">
                <li class="nav-item"><a class="nav-link active" id="tab-work-order" data-toggle="pill" href="#tab-wo" role="tab"><i class="fa fa-bus mr-1"></i>Work Order List</a></li>
                <li class="nav-item"><a class="nav-link" hidden id="tab-pk-tab" data-toggle="pill" href="#tab-pk" role="tab"><i class="fas fa-tools mr-1"></i>Work Order Process</a></li>
                <li class="nav-item"><a class="nav-link" hidden id="tab-start-tab" data-toggle="pill" href="#tab-start" role="tab"><i class="fas fa-stopwatch mr-1"></i>Status Kerja</a></li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content">
                <div class="tab-pane fade show active" id="tab-wo" role="tabpanel">
                    <table id="tabel-appointment" class="table table-bordered table-striped table-hover w-100">
                        <thead>
                            <tr><th>No</th><th>No WO</th><th>SA</th><th>Customer</th><th>Complain</th><th>Vin</th><th>LcPlate</th><th>VcType</th><th>Storing</th><th>Status</th><th>DateStart</th><th>C.In</th><th>Work Order</th><th>User</th><th>Action</th></tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                    <div id="cetak-wo-modal"></div>
                </div>
                <div class="tab-pane fade" id="tab-pk" role="tabpanel"><div id="data-proses-pk"></div></div>
                <div class="tab-pane fade" id="tab-start" role="tabpanel"><div id="data-start-work"></div></div>
            </div>
        </div>
    </div>
</section>

<script type="text/javascript">
    var WO_URL = '<?php echo rtrim(base_url(), '/'); ?>/WorkOrder/';
    var WO_USER = <?php echo json_encode((string) $this->session->userdata('full_name')); ?>;
    var tblWo = null, tblOp = null, wsTimer = null;
    var MEMUAT = '<div class="text-center text-muted p-4"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';

    function woOk(msg) { Swal.fire({ position: 'center', icon: 'success', title: msg, showConfirmButton: false, timer: 1100 }); }
    function woErr(msg) { Swal.fire({ icon: 'error', title: 'Gagal', text: msg || 'Terjadi kesalahan, coba lagi.' }); }
    function woTanya(judul, teks, tombol, warna) {
        return Swal.fire({ icon: 'question', title: judul, html: teks || '', showCancelButton: true, confirmButtonText: tombol || 'Ya', cancelButtonText: 'Batal', confirmButtonColor: warna || '#0e7c86', reverseButtons: true })
            .then(function (r) { return !!(r && (r.value || r.isConfirmed)); });
    }
    function woJson(t) { if (t && typeof t === 'object') return t; try { return JSON.parse(t); } catch (e) { return {}; } }
    function esc(s) { return $('<div>').text(s == null ? '' : s).html(); }
    function sibuk(btn, on) { var b = $(btn); if (!b.length) return; if (on) { b.data('h', b.html()).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>'); } else if (b.data('h')) { b.prop('disabled', false).html(b.data('h')); } }

    /* ---------- tab ---------- */
    function bukaTab(nama) { $('#' + nama + '-tab').prop('hidden', false).tab('show'); }
    function tutupTab(nama, wadah) { $('#' + nama + '-tab').prop('hidden', true); $(wadah).empty(); }
    function woKembali() {
        clearInterval(wsTimer);
        tutupTab('tab-pk', '#data-proses-pk'); tutupTab('tab-start', '#data-start-work');
        $('#tab-work-order').tab('show');
        if (tblWo) tblWo.ajax.reload(null, false);
    }
    $(document).on('click', '.wo-kembali', woKembali);

    $(function () {
        tblWo = $('#tabel-appointment').DataTable({
            responsive: true, paging: true, lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']], searching: true, ordering: true, info: true, autoWidth: false,
            processing: true, serverSide: true, order: [],
            language: { processing: '<i class="fa fa-spinner fa-spin fa-3x"></i>', emptyTable: 'Belum ada work order' },
            ajax: { url: WO_URL + 'ajax_list', type: 'POST' },
            columnDefs: [{ targets: [0, 12, 14], orderable: false }, { targets: 14, responsivePriority: 1 }, { targets: 1, responsivePriority: 2 }]
        });
    });

    /* ---------- Work Order Process: operasi & mekanik ---------- */
    $(document).on('click', '.process-work-order', function () {
        var id = $(this).attr('data-id');
        clearInterval(wsTimer); tutupTab('tab-start', '#data-start-work');
        $('#data-proses-pk').html(MEMUAT); bukaTab('tab-pk');
        $.post(WO_URL + 'processWorkOrder', { id: id }).done(function (h) {
            $('#data-proses-pk').html(h);
            panggilTabel(); tampilKeterangan();
        }).fail(function () { $('#data-proses-pk').empty(); woErr('Data work order tidak dapat dibuka.'); });
    });
    function woProses() { return $('#wp').data('wo') || ''; }

    function tampilKeterangan() {
        var wo = woProses(); if (!wo) return;
        $.post(WO_URL + 'tampilOperationDetail', { wo_no: wo }).done(function (h) {
            $('#data-detail-wo').html(h);
            var spk = $('#wm').data('spk'); if (spk) $('#data-detail-wo .add-mechanic').filter(function () { return $(this).attr('data-id') == spk; }).closest('tr').addClass('pilih');
        });
    }

    function panggilTabel() {
        if (!$('#tabel-operation').length) return;
        if ($.fn.DataTable.isDataTable('#tabel-operation')) $('#tabel-operation').DataTable().destroy();
        tblOp = $('#tabel-operation').DataTable({
            responsive: false, paging: true, lengthChange: false, searching: true, ordering: false, info: false, processing: true, serverSide: true, pageLength: 8, autoWidth: false, order: [],
            language: { processing: '<i class="fa fa-spinner fa-spin fa-2x"></i>', emptyTable: 'Data operasi tidak ditemukan', search: 'Cari:' },
            ajax: { url: WO_URL + 'list_operation', type: 'POST', data: function (d) { d.wo_no = woProses(); } }
        });
        $('#tabel-operation tbody').off('click').on('click', 'tr', function () {
            var d = tblOp.row(this).data(); if (!d) return;
            $('#operation').val(d[1]); $('#hours').val(d[2]); $('#type_of_work').val(d[3]); $('#harga').val(d[4]);
            window.woIdOt = d[5] || 0;
            $('#modal-operation').modal('hide');
            $('#hours').trigger('focus');
        }).css('cursor', 'pointer');
    }

    function insertOperation() {
        var op = $.trim($('#operation').val()), jam = $.trim($('#hours').val());
        if (!op) { woErr('Pilih / isi kode operasi dulu (tombol Xentry).'); return; }
        if (!jam || isNaN(parseFloat(jam.replace(',', '.')))) { woErr('Isi jam operasi.'); $('#hours').focus(); return; }
        sibuk('#simpan-operation', true);
        $.post(WO_URL + 'tambahXot', { wo_no: woProses(), operation: op, hours: jam, type_of_work: $('#type_of_work').val(), harga: $('#harga').val(), id_ot: window.woIdOt || 0 })
            .done(function (t) {
                var o = woJson(t);
                if (o.status === 'form') { woErr($('<div>').html(o.msg).text()); return; }
                $('#operation,#hours,#type_of_work,#harga').val(''); window.woIdOt = 0;
                tampilKeterangan(); woOk('Operasi ditambahkan');
            }).fail(function () { woErr(); }).always(function () { sibuk('#simpan-operation', false); });
    }
    $(document).on('keydown', '#operation,#hours,#type_of_work', function (e) { if (e.key === 'Enter') { e.preventDefault(); insertOperation(); } });

    $(document).on('click', '.delete-operation', function () {
        var id = $(this).attr('data-id'), nm = $(this).attr('data-nama') || '', spk = String(id).split('|')[1] || '';
        woTanya('Hapus operasi ini?', '<b>' + esc(nm) + '</b><br><span class="small">Mekanik pada operasi ini ikut terhapus.</span>', 'Ya, hapus', '#d33').then(function (ya) {
            if (!ya) return;
            $.post(WO_URL + 'deleteOperation', { id: id, wo_no: woProses() }).done(function () {
                if (spk && $('#wm').data('spk') == spk) resetMekanik();
                tampilKeterangan(); woOk('Operasi dihapus');
            }).fail(function () { woErr(); });
        });
    });

    /* mekanik */
    function resetMekanik() { $('#data-proses-mechanic').html('<div class="wo-box wo-kosong"><i class="fas fa-user-cog fa-2x mb-2"></i><div>Pilih tombol <b>Mekanik</b> pada salah satu operasi untuk menambah / menghapus mekaniknya.</div></div>'); $('#data-detail-wo tr').removeClass('pilih'); }
    $(document).on('click', '.wm-tutup', resetMekanik);
    $(document).on('click', '.add-mechanic', function () {
        var spk = $(this).attr('data-id'), tr = $(this).closest('tr');
        $('#data-detail-wo tr').removeClass('pilih'); tr.addClass('pilih');
        $('#data-proses-mechanic').html(MEMUAT);
        $.post(WO_URL + 'tampilLabor', { id: spk }).done(function (h) {
            $('#data-proses-mechanic').html(h); tampilMechanic();
            if (window.innerWidth < 1200) $('html,body').animate({ scrollTop: $('#data-proses-mechanic').offset().top - 70 }, 250);
        });
    });
    function tampilMechanic() {
        var spk = $('#wm').data('spk'); if (!spk) return;
        $.post(WO_URL + 'tampilMechanic', { spk: spk }).done(function (h) { $('#data-daftar-mechanic').html(h); });
    }
    $(document).on('click', '.wm-pilih', function () { $('#nik').val($(this).data('nik')); $('#nama').val($(this).data('nama')); $('#modal-mekanik').modal('hide'); });
    $(document).on('input', '#wm-cari', function () { var q = $(this).val().toLowerCase(); $('#wm-list .wm-pilih').each(function () { $(this).toggle($(this).text().toLowerCase().indexOf(q) > -1); }); });
    $(document).on('shown.bs.modal', '#modal-mekanik', function () { $('#wm-cari').val('').trigger('input').focus(); });
    function insertMechanic() {
        var nik = $('#nik').val(), nama = $('#nama').val();
        if (!nik) { woErr('Pilih mekanik dulu.'); return; }
        sibuk('#simpan-mechanic', true);
        $.post(WO_URL + 'tambahLabor', { wo_no: $('#wm').data('wo') || woProses(), spk: $('#wm').data('spk'), nik: nik, nama: nama })
            .done(function (t) {
                var o = woJson(t); if (o.status === 'form') { woErr($('<div>').html(o.msg).text()); return; }
                $('#nik,#nama').val(''); tampilMechanic(); tampilKeterangan(); woOk('Mekanik ditambahkan');
            }).fail(function () { woErr(); }).always(function () { sibuk('#simpan-mechanic', false); });
    }
    $(document).on('click', '.delete-mechanic', function () {
        var id = $(this).attr('data-id'), nm = $(this).attr('data-nama') || '';
        woTanya('Hapus mekanik?', '<b>' + esc(nm) + '</b> dihapus dari operasi ini.', 'Ya, hapus', '#d33').then(function (ya) {
            if (!ya) return;
            $.post(WO_URL + 'deleteMechanic', { id: id }).done(function () { tampilMechanic(); tampilKeterangan(); }).fail(function () { woErr(); });
        });
    });

    /* aktifkan WO */
    $(document).on('click', '#wo-aktifkan', function () {
        var btn = this, n = $('#data-detail-wo tbody tr').length;
        var teks = n ? n + ' operasi akan dikerjakan. Setelah aktif, WO bisa di-Start di tab Status Kerja.' : '<span class="text-danger">WO ini belum punya operasi.</span> Tetap aktifkan?';
        woTanya('Aktifkan Work Order?', teks, 'Ya, aktifkan').then(function (ya) {
            if (!ya) return;
            sibuk(btn, true);
            $.post(WO_URL + 'inputWorkOrder', { wo_no: woProses(), pembuat: WO_USER }).done(function (t) {
                var o = woJson(t); if (o.status === 'form') { woErr($('<div>').html(o.msg).text()); return; }
                woOk('Work order aktif'); woKembali();
            }).fail(function () { woErr(); }).always(function () { sibuk(btn, false); });
        });
    });

    /* ---------- Status Kerja: Start / Pause / Complete ---------- */
    $(document).on('click', '.process-start', function () {
        var id = $(this).attr('data-id');
        tutupTab('tab-pk', '#data-proses-pk');
        $('#data-start-work').html(MEMUAT); bukaTab('tab-start');
        $.post(WO_URL + 'processStartWorkOrder', { id: id }).done(function (h) { $('#data-start-work').html(h); tampilPekerjaan(); })
            .fail(function () { $('#data-start-work').empty(); woErr('Data work order tidak dapat dibuka.'); });
    });
    function tampilPekerjaan() {
        var wo = $('#ws').data('wo'); if (!wo) return;
        $.post(WO_URL + 'tampilStartDetail', { wo_no: wo }).done(function (h) { $('#data-proses-start').html(h); jalankanJam(); });
    }
    $(document).on('click', '#ws-muat', tampilPekerjaan);
    function fmtJam(h) { var m = Math.max(0, Math.round(h * 60)); return Math.floor(m / 60) + 'j ' + ('0' + (m % 60)).slice(-2) + 'm'; }
    function jalankanJam() {
        clearInterval(wsTimer);
        var selisih = (parseInt($('.ws-list').data('now'), 10) || Math.floor(Date.now() / 1000)) - Math.floor(Date.now() / 1000);
        var tick = function () {
            var now = Math.floor(Date.now() / 1000) + selisih;
            $('.ws-jam[data-mulai]').each(function () { var el = $(this); el.text(fmtJam(parseFloat(el.data('jeda') || 0) + (now - parseInt(el.data('mulai'), 10)) / 3600)); });
        };
        if ($('.ws-jam[data-mulai]').length) { tick(); wsTimer = setInterval(tick, 20000); }
    }
    $(document).on('click', '.ws-aksi', function () {
        var btn = this, aksi = $(this).data('aksi'), id = $(this).data('id');
        var jalan = function () {
            $('.ws-aksi').prop('disabled', true); sibuk(btn, true);
            $.post(WO_URL + aksi, { id_detail: id }).done(function (t) {
                var o = woJson(t);
                if (o.status && o.status !== 'ok') Swal.fire({ icon: 'warning', title: o.msg });
                tampilPekerjaan(); if (tblWo) tblWo.ajax.reload(null, false);
            }).fail(function () { woErr(); $('.ws-aksi').prop('disabled', false); sibuk(btn, false); });
        };
        if (aksi === 'EndWork') woTanya('Complete operasi ini?', '<b>' + esc($(this).data('nama')) + '</b><br>Waktu kerja dicatat dan operasi tidak bisa di-Start lagi.', 'Ya, complete').then(function (ya) { if (ya) jalan(); });
        else jalan();
    });
    $(document).on('click', '.ws-selesai', function () {
        var btn = this, wo = $(this).data('wo'), sisa = parseInt($(this).data('sisa'), 10) || 0;
        var teks = 'WO <b>' + esc(wo) + '</b> ditutup dan keluar dari daftar Work Order.' + (sisa ? '<br><span class="text-danger">' + sisa + ' operasi belum Complete dan akan ikut ditutup.</span>' : '');
        woTanya('Selesaikan Work Order?', teks, 'Ya, selesaikan', '#d33').then(function (ya) {
            if (!ya) return;
            sibuk(btn, true);
            $.post(WO_URL + 'finishWorkOrder', { wo_no: wo }).done(function (t) {
                var o = woJson(t);
                if (o.status === 'form' || /Failed/.test(o.msg || '')) { woErr('Work order gagal diselesaikan.'); sibuk(btn, false); return; }
                woOk('Work order selesai'); woKembali();
            }).fail(function () { woErr(); sibuk(btn, false); });
        });
    });

    /* ---------- cetak ---------- */
    $(document).on('click', '.cetak-work-order', function () {
        var btn = this; sibuk(btn, true);
        $.post(WO_URL + 'cetak_work_order', { id: $(this).attr('data-id') }).done(function (h) {
            $('#cetak-wo-modal').html(h); $('#cetak-work-order').modal('show');
        }).fail(function () { woErr('Cetakan tidak dapat dibuka.'); }).always(function () { sibuk(btn, false); });
    });
</script>
