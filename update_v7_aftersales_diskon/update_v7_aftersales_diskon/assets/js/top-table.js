/*!
 * TOP ERP - tampilan tabel seragam (v7)
 *  - DataTables tidak lagi "responsive" (kolom dilipat ke bawah); baris tampil memanjang ke samping
 *    dengan scroll horizontal yang rapi.
 *  - Tombol aksi di dalam tabel dibuat minimalis (ikon, tooltip = teks tombol) dan berjajar ke samping.
 *  Tabel / tombol yang tidak ingin diubah: beri class "tb-asli".
 */
(function ($, w) {
    if (!$) return;
    var DT = $.fn.dataTable;

    /* 1. matikan Responsive (harus dimuat sebelum dataTables.responsive.js) + bungkus scroll horizontal */
    if (DT) {
        DT.defaults.responsive = false;
        $(document).on('preInit.dt', function (e, settings) {
            if (e.namespace !== 'dt') return;
            var $t = $(settings.nTable);
            if ($t.hasClass('tb-asli')) return;
            settings.oInit.responsive = false;
            $t.removeClass('responsive dt-responsive dtr-inline dtr-column').addClass('tb-modern');
            if (!settings.oScroll || !settings.oScroll.sX) {
                if (!$t.parent().hasClass('tb-scroll')) $t.wrap('<div class="tb-scroll"></div>');
            }
        });
    }

    /* 2. tombol aksi minimalis */
    function rapikanSel(td) {
        var $td = $(td);
        if ($td.data('tbOk') || $td.closest('.tb-asli').length) return;
        var $btn = $td.children('.btn, a.btn, .btn-group').add($td.children('div').not('.tb-aksi').children('.btn, a.btn'));
        if (!$btn.length) return;
        // hanya sel yang isinya tombol (bukan input / teks panjang)
        if ($td.find('input:not([type=hidden]), select, textarea').length) return;
        var teksLain = $td.clone().find('.btn, .btn-group, script').remove().end().text().replace(/\s+/g, '');
        if (teksLain.length > 0) return;
        $td.data('tbOk', 1).addClass('tb-aksi-cell');
        var $wrap = $('<div class="tb-aksi"></div>');
        $td.find('.btn').filter(function () { return !$(this).closest('.btn-group, .dropdown-menu').length; }).each(function () {
            var $b = $(this);
            if ($b.hasClass('tb-asli')) return;
            var ikon = $b.find('i, .fa, .fas, .far, .fab, [class*="ion-"]').length || /(^|\s)(fa|fas|ion-)/.test(this.className);
            var label = $.trim($b.text().replace(/\s+/g, ' '));
            if (ikon && label) {
                if (!$b.attr('title') || /^(edit|add data|title)$/i.test($b.attr('title'))) $b.attr('title', label);
                $b.attr('aria-label', $b.attr('title'));
                $b.contents().filter(function () { return this.nodeType === 3 && $.trim(this.nodeValue) !== ''; }).wrap('<span class="tb-lbl"></span>');
                $b.children('span:not(.tb-lbl)').filter(function () { return !$(this).find('i').length && $.trim($(this).text()) !== ''; }).addClass('tb-lbl');
                $b.addClass('tb-ikon');
            } else if (ikon) {
                $b.addClass('tb-ikon');
            } else {
                $b.addClass('tb-teks');
            }
            $b.removeClass('btn-xl btn-lg btn-md btn-block').addClass('btn-xs');
            // tombol yang dibungkus <a onclick/href> dipindah bersama pembungkusnya agar fungsinya tetap jalan
            var $a = $b.parent('a:not(.btn)');
            $wrap.append($a.length ? $a.addClass('tb-a') : $b);
        });
        $td.find('.btn-group').each(function () { $wrap.append(this); });
        $td.contents().filter(function () { return this.nodeType === 3; }).remove();
        $td.children(':not(.tb-aksi)').filter(function () { return !$(this).children().length && !$.trim($(this).text()); }).remove();
        $td.prepend($wrap);
    }
    function rapikan(root) {
        $(root || document).find('table.table td').each(function () { if ($(this).find('.btn').length) rapikanSel(this); });
        // tandai judul kolom aksi (untuk kolom menempel di kanan)
        $(root || document).find('table.table').has('td.tb-aksi-cell').each(function () {
            var idx = $(this).find('td.tb-aksi-cell').first().index();
            if (idx > -1 && $(this).find('tbody td.tb-aksi-cell').first().is(':last-child')) $(this).find('thead tr').each(function () { $(this).children().eq(idx).addClass('tb-aksi-th'); });
            else $(this).find('td.tb-aksi-cell').css('position', 'static');
        });
    }
    w.TOP_rapikanTabel = rapikan;

    var t = null;
    function jadwal() { clearTimeout(t); t = setTimeout(function () { rapikan(document); }, 40); }
    $(document).on('draw.dt init.dt', function (e) { if (e.namespace === 'dt') jadwal(); });
    $(function () {
        rapikan(document);
        if (w.MutationObserver) {
            new MutationObserver(function (ms) {
                for (var i = 0; i < ms.length; i++) if (ms[i].addedNodes.length) { jadwal(); return; }
            }).observe(document.body, { childList: true, subtree: true });
        }
    });
})(window.jQuery, window);
