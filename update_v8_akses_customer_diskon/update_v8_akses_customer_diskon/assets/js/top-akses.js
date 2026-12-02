/*
 * TOP ERP - matriks hak akses (dipakai di Level & Hak Akses dan Hak khusus user).
 * TOPAkses.render(el, menus, {mode: 'level'|'user', kunci: bool})
 * TOPAkses.ambil(el) -> {hak: {id_submenu: {view:1,...}}, menu: {id_menu: 1}}
 */
(function (w, $) {
    'use strict';
    var HAK = [['view', 'Lihat', 'fa-eye'], ['add', 'Tambah', 'fa-plus'], ['edit', 'Ubah', 'fa-pen'],
               ['delete', 'Hapus', 'fa-trash'], ['print', 'Cetak', 'fa-print'], ['upload', 'Impor', 'fa-file-import']];
    var CSS = '' +
        '.ak-wrap{border:1px solid #e2e8f0;border-radius:.6rem;overflow:auto;max-height:calc(100vh - 300px);min-height:300px;background:#fff}' +
        '.ak-tbl{width:100%;border-collapse:separate;border-spacing:0;font-size:13px}' +
        '.ak-tbl th,.ak-tbl td{padding:.38rem .55rem;border-bottom:1px solid #f1f5f9;vertical-align:middle}' +
        '.ak-tbl thead th{position:sticky;top:0;z-index:3;background:#f8fafc;color:#475569;font-weight:600;font-size:11.5px;text-transform:uppercase;letter-spacing:.02em;text-align:center;white-space:nowrap;border-bottom:1px solid #e2e8f0}' +
        '.ak-tbl thead th:first-child{text-align:left;min-width:230px}' +
        '.ak-tbl td.c{text-align:center;width:66px}' +
        '.ak-menu td{background:#f1f5f9;font-weight:600;color:#0f172a;cursor:pointer;position:sticky;top:31px;z-index:2}' +
        '.ak-menu td:first-child i.ic{width:22px;color:#2563eb}' +
        '.ak-menu .ak-car{transition:transform .15s;color:#94a3b8;margin-right:.35rem}' +
        '.ak-menu.tutup .ak-car{transform:rotate(-90deg)}' +
        '.ak-sub td:first-child{padding-left:2.1rem;color:#334155}' +
        '.ak-sub td:first-child i{width:20px;color:#64748b}' +
        '.ak-sub:hover td{background:#f8fafc}' +
        '.ak-sub.mati td:first-child{color:#94a3b8}' +
        '.ak-cb{position:relative;display:inline-flex;width:20px;height:20px;margin:0;cursor:pointer}' +
        '.ak-cb input{position:absolute;opacity:0;width:100%;height:100%;margin:0;cursor:pointer}' +
        '.ak-cb span{width:20px;height:20px;border-radius:6px;border:1.5px solid #cbd5e1;background:#fff;display:inline-flex;align-items:center;justify-content:center;transition:all .12s}' +
        '.ak-cb input:checked+span{background:#2563eb;border-color:#2563eb}' +
        '.ak-cb input:checked+span:after{content:"";width:6px;height:10px;border:solid #fff;border-width:0 2px 2px 0;transform:rotate(45deg) translate(-1px,-1px)}' +
        '.ak-cb input:indeterminate+span{background:#93c5fd;border-color:#93c5fd}' +
        '.ak-cb input:indeterminate+span:after{content:"";width:9px;height:2px;background:#fff}' +
        '.ak-cb input:focus-visible+span{box-shadow:0 0 0 3px rgba(37,99,235,.25)}' +
        '.ak-cb input:disabled+span{opacity:.55;cursor:not-allowed}' +
        '.ak-cb.beda span{box-shadow:0 0 0 2px #f59e0b}' +
        '.ak-tbl .ak-baris{width:70px}' +
        '.ak-lbl{font-size:10.5px;border-radius:4px;padding:0 .3rem;margin-left:.35rem;font-weight:600}' +
        '.ak-lbl.k{background:#fef3c7;color:#92400e}.ak-lbl.n{background:#fee2e2;color:#b91c1c}' +
        '.ak-hit{font-size:11px;color:#64748b;font-weight:400;margin-left:.4rem}' +
        '.ak-tbl tr.sembunyi{display:none}';

    function gaya() { if (!document.getElementById('ak-css')) $('<style id="ak-css">').text(CSS).appendTo('head'); }
    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function cb(attr, on, beda, kunci) {
        return '<label class="ak-cb' + (beda ? ' beda' : '') + '"><input type="checkbox" ' + attr + (on ? ' checked' : '') + (kunci ? ' disabled' : '') + '><span></span></label>';
    }

    function render(el, menus, o) {
        gaya(); o = o || {};
        var $el = $(el), user = o.mode === 'user', h = [];
        h.push('<div class="ak-wrap"><table class="ak-tbl"><thead><tr><th>Menu / Submenu</th>');
        HAK.forEach(function (k) { h.push('<th><i class="fas ' + k[2] + ' mr-1"></i>' + k[1] + '</th>'); });
        h.push('<th class="ak-baris">Semua</th></tr></thead><tbody>');
        menus.forEach(function (m) {
            var ic = m.icon || 'fas fa-folder';
            h.push('<tr class="ak-menu" data-menu="' + m.id_menu + '"><td><i class="fas fa-chevron-down ak-car"></i><i class="ic ' + esc(ic) + '"></i> ' + esc(m.nama_menu) +
                (m.is_active === 'N' ? '<span class="ak-lbl n">nonaktif</span>' : '') + '<span class="ak-hit"></span></td>');
            if (!m.subs.length) {
                // menu tunggal tanpa submenu (mis. Dashboard): hanya hak lihat
                h.push('<td class="c">' + cb('data-tunggal="' + m.id_menu + '"', m.view === 'Y', false, o.kunci || user) + '</td>');
                for (var i = 1; i < HAK.length; i++) h.push('<td class="c text-muted">–</td>');
                h.push('<td class="c"></td></tr>');
                return;
            }
            HAK.forEach(function (k) { h.push('<td class="c">' + cb('data-kol="' + k[0] + '" data-m="' + m.id_menu + '"', false, false, o.kunci) + '</td>'); });
            h.push('<td class="c">' + cb('data-mall="' + m.id_menu + '"', false, false, o.kunci) + '</td></tr>');
            m.subs.forEach(function (s) {
                var src = user && s.user ? s.user : s.level;
                h.push('<tr class="ak-sub' + (s.is_active === 'N' ? ' mati' : '') + '" data-m="' + m.id_menu + '" data-sub="' + s.id_submenu + '" data-cari="' + esc((m.nama_menu + ' ' + s.nama_submenu + ' ' + s.link).toLowerCase()) + '">' +
                    '<td><i class="' + esc(s.icon || 'far fa-circle') + '"></i> ' + esc(s.nama_submenu) +
                    (s.is_active === 'N' ? '<span class="ak-lbl n">nonaktif</span>' : '') + (user && s.user ? '<span class="ak-lbl k" title="Berbeda dari hak level">khusus</span>' : '') + '</td>');
                HAK.forEach(function (k) {
                    var on = src[k[0]] === 'Y', beda = user && s.user && s.user[k[0]] !== s.level[k[0]];
                    h.push('<td class="c">' + cb('data-h="' + k[0] + '" data-lv="' + s.level[k[0]] + '"', on, beda, o.kunci) + '</td>');
                });
                h.push('<td class="c">' + cb('data-rall="1"', false, false, o.kunci) + '</td></tr>');
            });
        });
        h.push('</tbody></table></div>');
        $el.html(h.join('')).data('ak-user', user);
        $el.find('tr.ak-menu').each(function () { segarMenu($el, $(this).data('menu')); });

        $el.off('.ak')
            .on('change.ak', 'input[data-h]', function () {
                var $tr = $(this).closest('tr');
                // tanpa hak lihat, hak lain tidak berguna: matikan; hak lain aktif -> lihat ikut aktif
                if ($(this).data('h') === 'view' && !this.checked) $tr.find('input[data-h]').prop('checked', false);
                if ($(this).data('h') !== 'view' && this.checked) $tr.find('input[data-h="view"]').prop('checked', true);
                tandai($el, $tr); segarMenu($el, $tr.data('m'));
            })
            .on('change.ak', 'input[data-rall]', function () {
                var $tr = $(this).closest('tr'); $tr.find('input[data-h]').prop('checked', this.checked);
                tandai($el, $tr); segarMenu($el, $tr.data('m'));
            })
            .on('change.ak', 'input[data-kol]', function () {
                var k = $(this).data('kol'), m = $(this).data('m'), on = this.checked;
                $el.find('tr.ak-sub[data-m="' + m + '"]').not('.sembunyi').each(function () {
                    var $tr = $(this);
                    $tr.find('input[data-h="' + k + '"]').prop('checked', on);
                    if (k === 'view' && !on) $tr.find('input[data-h]').prop('checked', false);
                    if (k !== 'view' && on) $tr.find('input[data-h="view"]').prop('checked', true);
                    tandai($el, $tr);
                });
                segarMenu($el, m);
            })
            .on('change.ak', 'input[data-mall]', function () {
                var m = $(this).data('mall'), on = this.checked;
                $el.find('tr.ak-sub[data-m="' + m + '"]').not('.sembunyi').each(function () { $(this).find('input[data-h]').prop('checked', on); tandai($el, $(this)); });
                segarMenu($el, m);
            })
            .on('click.ak', 'tr.ak-menu td:first-child', function () {
                var $tr = $(this).closest('tr'); $tr.toggleClass('tutup');
                $el.find('tr.ak-sub[data-m="' + $tr.data('menu') + '"]').toggle(!$tr.hasClass('tutup'));
            })
            .on('change.ak', 'input', function () { $el.trigger('ak:ubah'); });
    }

    function tandai($el, $tr) {
        if (!$el.data('ak-user')) return;
        $tr.find('input[data-h]').each(function () {
            $(this).parent().toggleClass('beda', (this.checked ? 'Y' : 'N') !== String($(this).data('lv')));
        });
    }

    function tri(inp, n, tot) { inp.checked = tot > 0 && n === tot; inp.indeterminate = n > 0 && n < tot; }

    function segarMenu($el, m) {
        var $rows = $el.find('tr.ak-sub[data-m="' + m + '"]'), $hd = $el.find('tr.ak-menu[data-menu="' + m + '"]');
        if (!$rows.length) return;
        HAK.forEach(function (k) {
            var n = $rows.find('input[data-h="' + k[0] + '"]:checked').length;
            tri($hd.find('input[data-kol="' + k[0] + '"]')[0], n, $rows.length);
        });
        var all = $rows.find('input[data-h]'), on = all.filter(':checked').length;
        tri($hd.find('input[data-mall]')[0], on, all.length);
        $rows.each(function () {
            var a = $(this).find('input[data-h]'); tri($(this).find('input[data-rall]')[0], a.filter(':checked').length, a.length);
        });
        var v = $rows.find('input[data-h="view"]:checked').length;
        $hd.find('.ak-hit').text(v + '/' + $rows.length + ' dibuka');
    }

    function ambil(el) {
        var $el = $(el), hak = {}, menu = {};
        $el.find('tr.ak-sub').each(function () {
            var id = $(this).data('sub'), o = {};
            $(this).find('input[data-h]:checked').each(function () { o[$(this).data('h')] = 1; });
            hak[id] = o;
        });
        $el.find('input[data-tunggal]').each(function () { menu[$(this).data('tunggal')] = this.checked ? 1 : 0; });
        return { hak: hak, menu: menu };
    }

    /** preset: 'penuh' | 'lihat' | 'kosong' | 'level' (kembalikan ke hak level, mode user) */
    function preset(el, jenis) {
        var $el = $(el);
        $el.find('tr.ak-sub').not('.sembunyi').each(function () {
            var $tr = $(this);
            $tr.find('input[data-h]').each(function () {
                var k = $(this).data('h');
                this.checked = jenis === 'penuh' ? true : jenis === 'lihat' ? k === 'view' : jenis === 'level' ? String($(this).data('lv')) === 'Y' : false;
            });
            tandai($el, $tr);
        });
        if (jenis !== 'level') $el.find('input[data-tunggal]:not(:disabled)').prop('checked', jenis !== 'kosong');
        $el.find('tr.ak-menu').each(function () { segarMenu($el, $(this).data('menu')); });
        $el.trigger('ak:ubah');
    }

    function cari(el, q) {
        var $el = $(el); q = String(q || '').toLowerCase().trim();
        $el.find('tr.ak-sub').each(function () { $(this).toggleClass('sembunyi', q !== '' && String($(this).data('cari')).indexOf(q) < 0); });
        $el.find('tr.ak-menu').each(function () {
            var m = $(this).data('menu'), ada = $el.find('tr.ak-sub[data-m="' + m + '"]').not('.sembunyi').length;
            var tunggal = $(this).find('input[data-tunggal]').length;
            $(this).toggleClass('sembunyi', q !== '' && !ada && !(tunggal && $(this).text().toLowerCase().indexOf(q) >= 0));
        });
    }

    w.TOPAkses = { render: render, ambil: ambil, preset: preset, cari: cari, HAK: HAK };
})(window, jQuery);
