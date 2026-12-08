/*!
 * TOP ERP - top-dropdown.js (v24, v29)
 * Menu dropdown (mis. tombol Cetak di Service Report, aksi di tabel, menu di dalam modal) tidak lagi
 * terpotong oleh tabel / kartu yang bisa di-scroll. Saat dibuka, menu dipindah ke <body> dengan posisi
 * tetap (fixed) tepat di bawah / di atas tombolnya, lalu dikembalikan saat ditutup.
 * Berlaku otomatis untuk semua dropdown Bootstrap 4 di area konten (bukan menu navbar / sidebar).
 */
(function ($) {
    'use strict';
    if (!$ || !$.fn || !$.fn.dropdown) return;

    var SEL = '.dropdown, .dropup, .dropleft, .dropright, .btn-group';
    var JARAK = 2, TEPI = 6;

    function bolehLepas($dd) {
        // menu navbar, sidebar & select2 dibiarkan seperti semula
        if ($dd.closest('.main-header, .navbar, .main-sidebar, .select2-container').length) return false;
        if ($dd.attr('data-lepas') === 'tidak') return false;
        return true;
    }

    function posisikan($menu, btn) {
        var r = btn.getBoundingClientRect();
        var vw = window.innerWidth || document.documentElement.clientWidth;
        var vh = window.innerHeight || document.documentElement.clientHeight;
        $menu.css({ maxHeight: '', overflowY: '' });
        var w = $menu.outerWidth(), h = $menu.outerHeight();
        var kanan = $menu.hasClass('dropdown-menu-right') || $menu.hasClass('dropdown-menu-end');
        var left = kanan ? r.right - w : r.left;
        left = Math.max(TEPI, Math.min(left, vw - w - TEPI));
        var bawah = vh - r.bottom - TEPI, atas = r.top - TEPI;
        var top;
        if (h + JARAK <= bawah || bawah >= atas) {
            top = r.bottom + JARAK;
            if (h > bawah) $menu.css({ maxHeight: Math.max(120, bawah) + 'px', overflowY: 'auto' });
        } else {
            if (h > atas) { $menu.css({ maxHeight: Math.max(120, atas) + 'px', overflowY: 'auto' }); h = $menu.outerHeight(); }
            top = r.top - h - JARAK;
        }
        $menu.css({ top: Math.max(TEPI, top) + 'px', left: left + 'px' });
    }

    $(document).on('shown.bs.dropdown', SEL, function (e) {
        var $dd = $(this);
        if (e.target !== this || !bolehLepas($dd)) return;
        var $btn = $dd.children('[data-toggle="dropdown"]').first();
        if (!$btn.length) $btn = $dd.find('[data-toggle="dropdown"]').first();
        var $menu = $dd.children('.dropdown-menu').first();
        if (!$btn.length || !$menu.length || $menu.hasClass('dd-lepas')) return;
        // hentikan Popper supaya posisi tidak ditimpa
        var inst = $btn.data('bs.dropdown');
        if (inst && inst._popper) { try { inst._popper.destroy(); } catch (x) {} inst._popper = null; }
        $menu.data('dd-asal', $dd).data('dd-btn', $btn[0]);
        $menu.addClass('dd-lepas show').appendTo(document.body).css({
            position: 'fixed', transform: 'none', margin: 0, right: 'auto', bottom: 'auto', zIndex: 2060, willChange: 'auto'
        });
        posisikan($menu, $btn[0]);
    });

    function kembalikan($menu) {
        var $dd = $menu.data('dd-asal');
        $menu.removeClass('dd-lepas').css({ position: '', transform: '', margin: '', right: '', bottom: '', zIndex: '', top: '', left: '', maxHeight: '', overflowY: '', willChange: '' });
        if ($dd && $dd.length && document.body.contains($dd[0])) $menu.appendTo($dd); else $menu.remove();
    }

    $(document).on('hidden.bs.dropdown', SEL, function (e) {
        if (e.target !== this) return;
        var dd = this;
        $('body > .dropdown-menu.dd-lepas').each(function () {
            var $m = $(this), $a = $m.data('dd-asal');
            if ($a && $a[0] === dd) kembalikan($m);
        });
    });

    // klik item di menu yang sudah dipindah: tutup menu lewat Bootstrap (agar status tombol ikut rapi)
    $(document).on('click', 'body > .dropdown-menu.dd-lepas .dropdown-item', function () {
        var $m = $(this).closest('.dd-lepas'), btn = $m.data('dd-btn');
        setTimeout(function () { if ($m.hasClass('show') && btn) { try { $(btn).dropdown('hide'); } catch (x) { $m.removeClass('show'); kembalikan($m); } } }, 0);
    });

    // scroll / ubah ukuran layar: ikuti posisi tombol; bila tombol keluar layar, tutup menu
    function ikut() {
        $('body > .dropdown-menu.dd-lepas.show').each(function () {
            var $m = $(this), btn = $m.data('dd-btn');
            if (!btn || !document.body.contains(btn)) { $m.removeClass('show'); kembalikan($m); return; }
            var r = btn.getBoundingClientRect();
            if (r.bottom < 0 || r.top > (window.innerHeight || 0)) { try { $(btn).dropdown('hide'); } catch (x) { $m.removeClass('show'); kembalikan($m); } return; }
            posisikan($m, btn);
        });
    }
    window.addEventListener('scroll', ikut, true);
    window.addEventListener('resize', ikut);

    // v29: modal di dalam modal (mis. daftar part di form Part Request). Saat modal dalam ditutup, Bootstrap 4
    // menghapus class modal-open dari body sehingga modal luar tidak bisa di-scroll dan layar belakang ikut
    // bergerak / berkedip. Pasang lagi selama masih ada modal yang terbuka.
    $(document).on('hidden.bs.modal', '.modal', function () {
        if ($('.modal.show').length) $(document.body).addClass('modal-open');
    });

    // halaman/tabel dimuat ulang lewat ajax: bersihkan menu yatim
    $(document).on('hidden.bs.modal', function () {
        $('body > .dropdown-menu.dd-lepas').each(function () {
            var btn = $(this).data('dd-btn');
            if (!btn || !document.body.contains(btn)) $(this).remove();
        });
    });
})(window.jQuery);
