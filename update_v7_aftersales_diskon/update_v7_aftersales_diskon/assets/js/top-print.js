/*!
 * TOP ERP - semua cetakan tampil di MODAL (tidak pindah halaman / tab).
 *  - Link cetak (target _blank / window.open / form target _blank) ke halaman cetak dibuka di modal.
 *  - Cetak otomatis saat halaman dimuat diredam; tombol "Cetak" di modal / di halaman tetap berfungsi.
 *  - API: TOP.cetak(url, judul)  |  TOP.cetakPost(url, data, judul)
 *  Link yang tetap ingin dibuka di tab baru: beri class "no-modal".
 */
(function ($, w) {
    if (!$) return;
    var T = w.TOP = w.TOP || {};
    var POLA = /(cetak|print|slip|faktur|kwitansi|surat_jalan|viewsparepart)/i;
    var METODE = /\/(cetak|print)[a-z0-9_]*(\/|\?|#|$)/i; // link biasa (tanpa _blank) ke metode cetak
    var BUKAN = /(excel|export|ekspor|download|unduh|template|\.xlsx|\.xls|\.csv|\.pdf|\.zip)/i;
    var asli = w.open;

    function sama(url) { try { var u = new URL(url, location.href); return u.origin === location.origin ? u.href : null; } catch (e) { return null; } }
    function cocok(url) { var u = sama(url); return u && POLA.test(u) && !BUKAN.test(u) ? u : null; }

    function modal() {
        var $m = $('#top-cetak-modal');
        if ($m.length) return $m;
        $m = $('<div class="modal fade" id="top-cetak-modal" tabindex="-1" role="dialog"><div class="modal-dialog modal-xl" role="document" style="max-width:min(1200px,96vw)"><div class="modal-content" style="border:0;overflow:hidden">' +
            '<div class="modal-header py-2 bg-light align-items-center"><h5 class="modal-title text-truncate"><i class="fas fa-print text-info mr-2"></i><span class="tc-judul">Cetak</span></h5>' +
            '<div class="ml-auto d-flex" style="gap:.35rem"><button type="button" class="btn btn-sm btn-info tc-cetak"><i class="fas fa-print mr-1"></i> Cetak</button>' +
            '<button type="button" class="btn btn-sm btn-outline-secondary tc-tab" title="Buka di tab baru"><i class="fas fa-external-link-alt"></i></button>' +
            '<button type="button" class="btn btn-sm btn-outline-dark" data-dismiss="modal" title="Tutup"><i class="fas fa-times"></i></button></div></div>' +
            '<div class="modal-body p-0 position-relative" style="background:#e9edf2"><div class="tc-muat text-center text-muted py-5"><i class="fas fa-spinner fa-spin fa-2x"></i><div class="mt-2">Menyiapkan dokumen…</div></div>' +
            '<iframe class="tc-frame" title="Pratinjau cetak" style="width:100%;height:80vh;border:0;display:block"></iframe></div>' +
            '<div class="modal-footer py-1 small text-muted justify-content-start">Tips: atur printer & ukuran kertas sesuai dokumen, skala 100%. Tekan Esc untuk menutup.</div></div></div></div>').appendTo('body');
        $m.on('click', '.tc-cetak', function () { var f = $m.find('.tc-frame')[0]; try { f.contentWindow.focus(); (f.contentWindow.__TOPprint || f.contentWindow.print).call(f.contentWindow); } catch (e) { } });
        $m.on('click', '.tc-tab', function () { var u = $m.data('url'); if (u) asli.call(w, u, '_blank'); });
        $m.on('hidden.bs.modal', function () { $m.find('.tc-frame').attr('srcdoc', '').removeAttr('srcdoc'); });
        return $m;
    }

    var SISIP = '<script>(function(){var p=window.print;window.__TOPprint=function(){p.call(window)};var t0=Date.now();' +
        'window.print=function(){var g=navigator.userActivation&&navigator.userActivation.isActive;if(g||Date.now()-t0>2500)p.call(window)};' +
        'window.open=function(u){if(u&&parent.TOP&&parent.TOP.cetak){parent.TOP.cetak(u);return null}};' +
        'document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest("a[href]");if(!a||a.getAttribute("href").charAt(0)==="#"||/^javascript:/i.test(a.getAttribute("href")))return;' +
        'if(parent.TOP&&parent.TOP.cetak){e.preventDefault();parent.TOP.cetak(a.href,(a.textContent||"").trim())}},true);})();<\/script>' +
        '<style>body.di-modal,body{min-height:auto}</style>';

    function tampil(html, url, judul) {
        var $m = modal();
        $m.data('url', url).find('.tc-judul').text(judul || 'Cetak');
        $m.find('.tc-tab').toggle(!!url);
        var basis = '<base href="' + (url || location.href).replace(/"/g, '&quot;') + '">';
        html = /<head[^>]*>/i.test(html) ? html.replace(/<head[^>]*>/i, function (m) { return m + basis + SISIP; }) : basis + SISIP + html;
        var f = $m.find('.tc-frame')[0];
        $m.find('.tc-muat').hide();
        f.srcdoc = html;
        if (!$m.hasClass('show')) $m.modal('show');
    }
    function gagal(x) { tampil('<div style="font:14px Arial;padding:30px;color:#b91c1c">Dokumen gagal dimuat (' + (x && x.status ? x.status : 'jaringan') + ').</div>', null, 'Cetak'); }
    function siap(judul) { var $m = modal(); $m.find('.tc-muat').show(); $m.find('.tc-frame').removeAttr('srcdoc'); $m.find('.tc-judul').text(judul || 'Cetak'); if (!$m.hasClass('show')) $m.modal('show'); }

    T.cetak = function (url, judul) {
        var u = sama(url) || url; siap(judul);
        $.ajax({ url: u, dataType: 'html', cache: false }).done(function (h) { tampil(h, u, judul || document.title); }).fail(gagal);
        return null;
    };
    T.cetakPost = function (url, data, judul) {
        siap(judul);
        $.ajax({ url: url, type: 'POST', data: data, dataType: 'html' }).done(function (h) { tampil(h, null, judul); }).fail(gagal);
    };

    // window.open ke halaman cetak -> modal
    w.open = function (url, nama, fitur) {
        var u = url && cocok(url);
        if (u) { T.cetak(u); return null; }
        return asli.apply(w, arguments);
    };
    // link target _blank ke halaman cetak -> modal
    $(document).on('click', 'a[href]', function (e) {
        if (e.ctrlKey || e.metaKey || e.shiftKey || $(this).hasClass('no-modal')) return;
        var tgt = (this.getAttribute('target') || '').toLowerCase(), u = cocok(this.href);
        if (!u || (tgt !== '_blank' && !$(this).data('modal-cetak') && !METODE.test(new URL(u).pathname))) return;
        e.preventDefault();
        T.cetak(u, $.trim($(this).attr('title') || $(this).text()) || 'Cetak');
    });
    // form target _blank ke halaman cetak -> modal
    $(document).on('submit', 'form[target]', function (e) {
        var f = this; if ((f.getAttribute('target') || '').toLowerCase() !== '_blank' || $(f).hasClass('no-modal')) return;
        var u = cocok(f.action || location.href); if (!u) return;
        e.preventDefault();
        if ((f.method || 'get').toLowerCase() === 'post') T.cetakPost(u, $(f).serialize(), 'Cetak');
        else T.cetak(u + (u.indexOf('?') < 0 ? '?' : '&') + $(f).serialize(), 'Cetak');
    });
})(window.jQuery, window);
