/* TOP ERP — perilaku kecil gaya Sinar Express: Ctrl+K cari menu, navigasi bawah HP */
(function ($, w, d) {
    'use strict';
    function bukaMenu() {
        if (w.innerWidth < 992) { if (!$('body').hasClass('sidebar-open')) $('[data-widget="pushmenu"]').first().trigger('click'); }
        else if ($('body').hasClass('sidebar-collapse')) $('[data-widget="pushmenu"]').first().trigger('click');
    }
    function cariMenu() { bukaMenu(); setTimeout(function () { $('#top-menu-search').trigger('focus').select(); }, 250); }
    $(function () {
        // Ctrl+K / Cmd+K: fokus ke kotak cari menu
        $(d).on('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && !e.altKey && (e.key === 'k' || e.key === 'K')) { e.preventDefault(); cariMenu(); }
        });
        // navigasi bawah
        $('.sx-nav-bawah').on('click', '[data-sx-nav]', function (e) {
            e.preventDefault();
            var a = $(this).data('sx-nav');
            if (a === 'cari') cariMenu();
            else if (a === 'menu') bukaMenu();
            else if (a === 'favorit') {
                bukaMenu();
                setTimeout(function () {
                    var $f = $('.top-sidebar .top-sb-fav-head'), $s = $('.top-sidebar .sidebar');
                    if ($f.length) $s.scrollTop(0);
                }, 250);
            }
        });
    });
})(jQuery, window, document);
