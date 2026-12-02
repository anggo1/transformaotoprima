<?php defined('BASEPATH') OR exit('No direct script access allowed');
/* Personalisasi Tampilan — gaya Sinar Express: panel default Administrator + tab Umum / Komputer / HP & Aplikasi */
$en = $pref['bahasa'] === 'en';
$L = function ($id, $en_) use ($en) { return $en ? $en_ : $id; };
$e = function ($s) { return html_escape((string) $s); };
/* satu pilihan bergaya kartu: radio tersembunyi + label */
$opsi = function ($nama, $nilai, $judul, $ket = '', $ikon = '') use ($pref, $e) {
    $id = 'tp-' . $nama . '-' . $nilai;
    return '<input type="radio" class="tp2-r" name="' . $nama . '" id="' . $id . '" value="' . $e($nilai) . '"' . ((string) $pref[$nama] === (string) $nilai ? ' checked' : '') . '>'
        . '<label class="tp2-opt" for="' . $id . '">' . ($ikon !== '' ? '<span class="tp2-opt__ikon">' . $ikon . '</span>' : '')
        . '<span class="tp2-opt__t"><span>' . $judul . '</span>' . ($ket !== '' ? '<small>' . $ket . '</small>' : '') . '</span><i class="fas fa-check tp2-opt__ok"></i></label>';
};
$kartu = function ($ikon, $judul, $isi, $kelas = '') { return '<div class="tp2-kartu ' . $kelas . '"><div class="tp2-kartu__h">' . $ikon . '<span>' . $judul . '</span></div><div class="tp2-kartu__b">' . $isi . '</div></div>'; };
$NAMA = array(
    'gaya' => array('sinar' => 'Sinar Express', 'klasik' => 'Klasik TOP'), 'tema' => array('terang' => 'Terang', 'gelap' => 'Gelap', 'otomatis' => 'Ikuti perangkat'),
    'sidebar' => array('glassy' => 'Glassy', 'gelap' => 'Gelap', 'terang' => 'Terang', 'aksen' => 'Warna aksen'),
    'sidebar_mini' => array('N' => 'Terbuka', 'Y' => 'Diciutkan'), 'font' => array('inter' => 'Modern', 'jakarta' => 'Jakarta Sans', 'sistem' => 'Sistem', 'bulat' => 'Bulat', 'serif' => 'Serif'),
    'huruf' => array('kecil' => 'Kecil', 'sedang' => 'Normal', 'besar' => 'Besar'), 'kepadatan' => array('nyaman' => 'Nyaman', 'ringkas' => 'Ringkas'),
    'tebal' => array('N' => 'Normal', 'Y' => 'Tebal'), 'nav_hp' => array('Y' => 'Tampil', 'N' => 'Sembunyi'), 'bahasa' => array('id' => 'Indonesia', 'en' => 'English'),
);
$D = $info_default['p']; $pref += Preferensi::$DEFAULT;
?>
<style>
.tp2 { --tp-r: 1rem; }
.tp2-kartu { background: var(--top-surface); border: 1px solid var(--top-line); border-radius: var(--tp-r); box-shadow: var(--top-shadow); margin-bottom: 1rem; height: calc(100% - 1rem); display: flex; flex-direction: column; }
.tp2-kartu__h { display: flex; align-items: center; gap: .5rem; padding: .85rem 1.1rem; border-bottom: 1px solid var(--top-line); font-weight: 600; font-size: 14px; color: var(--top-text); }
.tp2-kartu__h > i, .tp2-kartu__h > b { color: var(--top-accent); width: 18px; text-align: center; }
.tp2-kartu__b { padding: .8rem; flex: 1 1 auto; }
.tp2-r { position: absolute; opacity: 0; pointer-events: none; }
.tp2-opt { display: flex; align-items: center; gap: .75rem; border: 1px solid var(--top-line); border-radius: .8rem; padding: .7rem .9rem; margin: 0 0 .5rem; cursor: pointer; font-weight: 500; color: var(--top-text); background: var(--top-surface); transition: border-color .15s, box-shadow .15s; min-height: 48px; }
.tp2-opt:hover { border-color: rgba(var(--top-accent-rgb), .5); }
.tp2-opt__ikon { width: 22px; text-align: center; color: var(--top-muted); flex: 0 0 auto; }
.tp2-opt__t { flex: 1 1 auto; display: flex; flex-direction: column; line-height: 1.3; }
.tp2-opt__t small { color: var(--top-muted); font-size: 11.5px; }
.tp2-opt__ok { color: var(--top-accent); opacity: 0; }
.tp2-r:checked + .tp2-opt { border-color: var(--top-accent); box-shadow: 0 0 0 1px var(--top-accent); }
.tp2-r:checked + .tp2-opt .tp2-opt__ok { opacity: 1; }
.tp2-r:checked + .tp2-opt .tp2-opt__ikon { color: var(--top-accent); }
.tp2-r:focus-visible + .tp2-opt { box-shadow: 0 0 0 3px rgba(var(--top-accent-rgb), .3); }
/* warna bulat */
.tp2-sw { display: flex; flex-wrap: wrap; gap: .55rem; margin-bottom: .8rem; }
.tp2-sw label { width: 34px; height: 34px; border-radius: 50%; margin: 0; cursor: pointer; position: relative; box-shadow: inset 0 0 0 2px rgba(255,255,255,.35); }
.tp2-r:checked + label.tp2-bulat { box-shadow: 0 0 0 3px var(--top-surface), 0 0 0 5px currentColor; }
.tp2-r:checked + label.tp2-bulat::after { content: '\f00c'; font-family: 'Font Awesome 5 Free'; font-weight: 900; color: #fff; font-size: 13px; position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; }
.tp2-contoh { background: var(--top-line-2); border-radius: .8rem; padding: .65rem .8rem; display: flex; flex-wrap: wrap; align-items: center; gap: .45rem; font-size: 12px; }
.tp2-pil { display: inline-block; font-size: 11px; padding: .15rem .6rem; border-radius: 999px; }
/* warna menu */
.tp2-menu { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .55rem; }
.tp2-menu label { margin: 0; cursor: pointer; border-radius: .9rem; border: 1px solid var(--top-line); padding: .4rem; text-align: center; font-size: 12px; font-weight: 500; color: var(--top-text); }
.tp2-menu label span { display: block; height: 46px; border-radius: .65rem; margin-bottom: .3rem; position: relative; }
.tp2-menu label span::before, .tp2-menu label span::after { content: ''; position: absolute; left: 8px; right: 30%; height: 7px; border-radius: 4px; background: rgba(255,255,255,.55); top: 10px; }
.tp2-menu label span::after { top: 23px; right: 45%; }
.tp2-r:checked + label.tp2-mn { border-color: var(--top-accent); box-shadow: 0 0 0 1px var(--top-accent); }
/* tab */
.tp2-tab { display: flex; background: var(--top-surface); border: 1px solid var(--top-line); border-radius: var(--tp-r); padding: .3rem; gap: .3rem; margin: .25rem 0 .35rem; }
.tp2-tab button { flex: 1 1 0; border: 0; background: transparent; border-radius: .75rem; padding: .6rem .5rem; color: var(--top-muted); font-weight: 500; font-size: 13.5px; }
.tp2-tab button.aktif { background: var(--top-accent-50); color: var(--top-accent-600); }
.top-dark .tp2-tab button.aktif { background: rgba(var(--top-accent-rgb), .18); color: #fff; }
.tp2-tabdesc { font-size: 12px; color: var(--top-muted); margin: 0 0 .7rem .2rem; }
.tp2-pane { display: none; } .tp2-pane.aktif { display: block; }
/* panel default admin */
.tp2-admin { background: var(--top-surface); border: 1px solid var(--top-line); border-radius: var(--tp-r); box-shadow: var(--top-shadow); padding: 1rem 1.2rem; margin-bottom: 1rem; }
.tp2-admin ol { padding-left: 1.1rem; margin: .25rem 0 .7rem; color: var(--top-muted); font-size: 12.5px; }
.tp2-admin dl { display: grid; grid-template-columns: auto 1fr; gap: .2rem .9rem; font-size: 12.5px; margin: 0; }
.tp2-admin dt { color: var(--top-muted); font-weight: 500; } .tp2-admin dd { margin: 0; color: var(--top-text); }
.tp2-admin .tp2-judul { font-weight: 600; font-size: 15px; color: var(--top-text); }
.tp2-btn-ungu { background: var(--top-accent); border-color: var(--top-accent); color: #fff !important; }
.tp2-btn-merah { border: 1px solid #dc2626; color: #dc2626 !important; background: transparent; }
.tp2-btn-merah:hover { background: #fdecec; }
/* bilah simpan */
.tp2-bilah { position: sticky; bottom: .75rem; z-index: 5; display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; background: var(--top-surface); border: 1px solid var(--top-line); border-radius: var(--tp-r); box-shadow: var(--top-shadow-lg); padding: .65rem .9rem; margin-top: .5rem; }
.tp2-bilah .ket { font-size: 12.5px; color: var(--top-muted); margin-right: auto; }
.tp2-fav { list-style: none; margin: 0; padding: 0; }
.tp2-fav li { display: flex; align-items: center; gap: .5rem; padding: .45rem .3rem; border-bottom: 1px dashed var(--top-line); font-size: 13px; }
.tp2-fav li span { flex: 1 1 auto; }
@media (max-width: 991.98px) {
  .tp2-tab button { font-size: 12.5px; padding: .55rem .2rem; }
  .tp2-bilah { bottom: calc(90px + env(safe-area-inset-bottom)); }
  .tp2-bilah .ket { width: 100%; }
  .tp2-bilah .btn { flex: 1 1 auto; min-height: 42px; }
}
</style>

<form id="form-tampilan" class="tp2" autocomplete="off">
<?php if ( ! $tabel_ada) { ?>
<div class="alert alert-warning"><i class="fas fa-info-circle mr-1"></i> Tabel preferensi belum ada; akan dibuat otomatis saat Anda menyimpan.</div>
<?php } ?>

<?php if ($admin) { ?>
<div class="tp2-admin"><div class="row">
    <div class="col-lg-8">
        <div class="tp2-judul mb-1"><i class="fas fa-users-cog mr-1" style="color:var(--top-accent)"></i>Default tampilan untuk semua pengguna</div>
        <ol>
            <li>Atur tampilan dengan pilihan di bawah sampai sesuai (berlaku dulu untuk Anda, langsung terlihat).</li>
            <li>Tekan <b>Jadikan default semua pengguna</b>. Pengguna yang belum mengubah tampilannya langsung mengikuti.</li>
            <li>Pengguna tetap bisa mengubah tampilannya sendiri; pilihannya hanya berlaku untuk dirinya.</li>
        </ol>
        <div class="custom-control custom-checkbox mb-1">
            <input type="checkbox" class="custom-control-input" id="tp-paksa">
            <label class="custom-control-label" for="tp-paksa">Terapkan juga ke pengguna yang sudah mengubah tampilannya</label>
        </div>
        <div class="small text-muted mb-2" style="margin-left:1.5rem">Pilihan pribadi mereka dihapus sekali (menu favorit tetap); setelah itu mereka tetap bebas mengubahnya lagi.</div>
        <div class="d-flex flex-wrap" style="gap:.5rem">
            <button type="button" class="btn tp2-btn-ungu" id="tp-jadikan"><i class="fas fa-save mr-1"></i>Jadikan default semua pengguna</button>
            <button type="button" class="btn tp2-btn-merah" id="tp-reset-def"><i class="fas fa-undo mr-1"></i>Kembalikan default ke bawaan sistem</button>
        </div>
    </div>
    <div class="col-lg-4 mt-3 mt-lg-0">
        <div class="small text-muted mb-1">Default saat ini</div>
        <dl>
            <dt>Status</dt><dd><?php echo $info_default['diatur'] ? 'Diatur Administrator' : 'Bawaan sistem'; ?></dd>
            <?php if ($info_default['diatur']) { ?><dt>Diubah</dt><dd><?php echo $e(date('d-m-Y H:i', strtotime($info_default['waktu']))); ?><?php echo $info_default['oleh'] !== '' ? ' · ' . $e($info_default['oleh']) : ''; ?></dd><?php } ?>
            <dt>Gaya tampilan</dt><dd><?php echo $e($NAMA['gaya'][$D['gaya']]); ?></dd>
            <dt>Mode warna</dt><dd><?php echo $e($NAMA['tema'][$D['tema']]); ?></dd>
            <dt>Warna aksen</dt><dd><?php echo $e($aksen[$D['aksen']][0] ?? $D['aksen']); ?></dd>
            <dt>Gaya menu</dt><dd><?php echo $e($NAMA['sidebar'][$D['sidebar']]); ?><?php echo $D['sidebar'] === 'glassy' ? ' · ' . $e($warna_menu[$D['warna_menu']][0]) : ''; ?></dd>
            <dt>Menu saat dibuka</dt><dd><?php echo $e($NAMA['sidebar_mini'][$D['sidebar_mini']]); ?></dd>
            <dt>Jenis huruf</dt><dd><?php echo $e($NAMA['font'][$D['font']]); ?> · <?php echo $e($NAMA['huruf'][$D['huruf']]); ?> · <?php echo $e($NAMA['tebal'][$D['tebal']]); ?></dd>
            <dt>Kerapatan</dt><dd><?php echo $e($NAMA['kepadatan'][$D['kepadatan']]); ?></dd>
        </dl>
    </div>
</div></div>
<?php } ?>

<div class="tp2-tab" role="tablist">
    <button type="button" class="aktif" data-tab="umum"><i class="fas fa-sliders-h mr-1"></i>Umum</button>
    <button type="button" data-tab="komputer"><i class="fas fa-desktop mr-1"></i>Komputer</button>
    <button type="button" data-tab="hp"><i class="fas fa-mobile-alt mr-1"></i>HP &amp; Aplikasi</button>
</div>

<!-- ============ UMUM ============ -->
<div class="tp2-pane aktif" data-pane="umum">
    <p class="tp2-tabdesc">Berlaku di semua perangkat: komputer, HP dan aplikasi Android.</p>
    <div class="tp2-kartu" style="height:auto"><div class="tp2-kartu__h"><i class="fas fa-magic"></i><span>Template cepat</span></div><div class="tp2-kartu__b d-flex flex-wrap" style="gap:.5rem">
        <?php foreach (array(
            'Logistik' => array('Menu glassy salju, biru tegas', array('gaya' => 'sinar', 'tema' => 'terang', 'aksen' => 'sx', 'sidebar' => 'glassy', 'warna_menu' => 'salju', 'kartu' => 'bersih')),
            'Klasik' => array('Menu gelap seperti tampilan lama', array('gaya' => 'klasik', 'tema' => 'terang', 'aksen' => 'petrol', 'sidebar' => 'gelap', 'kartu' => 'bersih')),
            'Midnight' => array('Mode gelap, menu malam', array('gaya' => 'sinar', 'tema' => 'gelap', 'aksen' => 'sx', 'sidebar' => 'glassy', 'warna_menu' => 'malam', 'kartu' => 'floating')),
            'Lembut' => array('Gradasi violet, aksen ungu', array('gaya' => 'sinar', 'tema' => 'terang', 'aksen' => 'ungu', 'sidebar' => 'glassy', 'warna_menu' => 'violet', 'kartu' => 'floating')),
            'Segar' => array('Kartu aqua glass, menu hutan', array('gaya' => 'sinar', 'tema' => 'terang', 'aksen' => 'cyan', 'sidebar' => 'glassy', 'warna_menu' => 'hutan', 'kartu' => 'aqua')),
        ) as $n => $t) { ?>
        <button type="button" class="tp2-opt tp2-tpl mb-0" style="flex:1 1 170px" data-set='<?php echo $e(json_encode($t[1])); ?>'><span class="tp2-opt__t"><span><?php echo $n; ?></span><small><?php echo $t[0]; ?></small></span></button>
        <?php } ?>
    </div></div>
    <div class="row">
        <div class="col-lg-5"><?php echo $kartu('<i class="fas fa-adjust"></i>', 'Mode warna',
            $opsi('tema', 'terang', 'Terang', '', '<i class="fas fa-sun" style="color:#f59e0b"></i>')
          . $opsi('tema', 'gelap', 'Gelap', '', '<i class="fas fa-moon"></i>')
          . $opsi('tema', 'otomatis', 'Ikuti perangkat', 'Mengikuti mode terang/gelap HP atau komputer', '<i class="fas fa-desktop"></i>')); ?></div>
        <div class="col-lg-7"><?php
            $sw = '';
            foreach ($aksen as $k => $a) {
                $id = 'tp-aksen-' . $k;
                $sw .= '<input type="radio" class="tp2-r" name="aksen" id="' . $id . '" value="' . $k . '"' . ($pref['aksen'] === $k ? ' checked' : '') . '>'
                     . '<label class="tp2-bulat" for="' . $id . '" title="' . $e($a[0]) . '" style="background:' . $a[1] . ';color:' . $a[1] . '" data-c="' . $a[1] . '|' . $a[2] . '|' . $a[3] . '|' . $a[4] . '"></label>';
            }
            echo $kartu('<i class="fas fa-palette"></i>', 'Warna aksen', '<div class="tp2-sw">' . $sw . '</div>'
                . '<div class="tp2-contoh"><button type="button" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1"></i>Penjualan baru</button>'
                . '<button type="button" class="btn btn-outline-primary btn-sm">Export</button>'
                . '<span class="tp2-pil" style="background:#dcfce7;color:#166534">Lunas</span><span class="tp2-pil" style="background:#fef3c7;color:#92400e">Sebagian</span>'
                . '<span class="tp2-pil" style="background:#e0e7ff;color:#3730a3">Tunggu leasing</span>'
                . '<span class="ml-auto text-muted">Contoh teks biasa · <b style="color:var(--top-text)">teks tebal</b></span></div>');
        ?></div>
    </div>
    <div class="row">
        <div class="col-lg-4"><?php echo $kartu('<b>B</b>', 'Ketebalan huruf',
            $opsi('tebal', 'N', 'Normal', 'Judul &amp; angka tidak tebal (bawaan)', '<b>A</b>')
          . $opsi('tebal', 'Y', 'Tebal', 'Judul, angka &amp; tombol ditebalkan', '<b style="font-weight:800">B</b>')); ?></div>
        <div class="col-lg-4"><?php echo $kartu('<b>A</b>', 'Jenis huruf',
            $opsi('font', 'inter', 'Modern', 'Inter (bawaan)', '<span style="font-family:Inter,sans-serif;font-weight:600">Aa</span>')
          . $opsi('font', 'sistem', 'Sistem', 'Huruf bawaan perangkat', '<i class="fas fa-desktop"></i>')
          . $opsi('font', 'jakarta', 'Jakarta Sans', 'Plus Jakarta Sans', '<span style="font-family:\'Plus Jakarta Sans\',sans-serif;font-weight:600">Aa</span>')
          . $opsi('font', 'bulat', 'Bulat', 'Nunito', '<i class="fas fa-circle" style="font-size:12px"></i>')
          . $opsi('font', 'serif', 'Serif', 'Georgia', '<span style="font-family:Georgia,serif;font-weight:600">Aa</span>')); ?></div>
        <div class="col-lg-4"><?php echo $kartu('<i class="fas fa-text-height"></i>', 'Ukuran huruf',
            $opsi('huruf', 'kecil', 'Kecil', 'Lebih banyak data terlihat', '<span style="font-size:11px">A</span>')
          . $opsi('huruf', 'sedang', 'Normal', 'Bawaan', '<span style="font-size:14px">A</span>')
          . $opsi('huruf', 'besar', 'Besar', 'Lebih mudah dibaca', '<span style="font-size:17px">A</span>')
          . '<div class="tp2-kartu__h px-1 pt-3 pb-2 border-0"><i class="fas fa-globe-asia"></i><span>Bahasa</span></div>'
          . $opsi('bahasa', 'id', 'Bahasa Indonesia', '', '<b>ID</b>')
          . $opsi('bahasa', 'en', 'English', '', '<b>EN</b>')); ?></div>
    </div>
    <div class="row">
        <div class="col-lg-8"><?php echo $kartu('<i class="fas fa-layer-group"></i>', 'Gaya kartu', '<div class="row no-gutters" style="gap:0 .5rem;flex-wrap:nowrap"><div class="flex-fill">'
            . $opsi('kartu', 'bersih', 'Bersih', 'Rapi dan netral (bawaan)', '<i class="fas fa-layer-group"></i>')
            . $opsi('kartu', 'aqua', 'Aqua Glass', 'Segar dan lembut', '<i class="fas fa-water" style="color:#06b6d4"></i>') . '</div><div class="flex-fill">'
            . $opsi('kartu', 'floating', 'Floating', 'Kartu terangkat saat diarahkan', '<i class="far fa-clone"></i>')
            . $opsi('kartu', 'neon', 'Neon', 'Aksen bercahaya', '<i class="fas fa-bolt" style="color:#84cc16"></i>') . '</div></div>'); ?></div>
        <div class="col-lg-4"><?php echo $kartu('<i class="fas fa-film"></i>', 'Animasi',
            $opsi('animasi', 'Y', 'Halus', 'Transisi lembut saat membuka halaman & menu', '<i class="fas fa-wind"></i>')
          . $opsi('animasi', 'N', 'Mati', 'Paling ringan untuk HP lama', '<i class="fas fa-ban"></i>')); ?></div>
    </div>
</div>

<!-- ============ KOMPUTER ============ -->
<div class="tp2-pane" data-pane="komputer">
    <p class="tp2-tabdesc">Khusus layar lebar (komputer &amp; laptop).</p>
    <div class="row">
        <div class="col-lg-4"><?php echo $kartu('<i class="fas fa-swatchbook"></i>', 'Gaya tampilan',
            $opsi('gaya', 'sinar', 'Sinar Express', 'Kartu bulat, menu glassy, navigasi bawah di HP', '<i class="fas fa-magic"></i>')
          . $opsi('gaya', 'klasik', 'Klasik TOP', 'Tampilan TOP sebelumnya', '<i class="fas fa-columns"></i>')); ?></div>
        <div class="col-lg-4"><?php echo $kartu('<i class="fas fa-bars"></i>', 'Gaya menu',
            $opsi('sidebar', 'glassy', 'Glassy', 'Gradasi + item kaca (hanya gaya Sinar Express)', '<i class="fas fa-gem"></i>')
          . $opsi('sidebar', 'gelap', 'Gelap', 'Menu gelap elegan', '<i class="fas fa-square" style="color:#0f1b2d"></i>')
          . $opsi('sidebar', 'terang', 'Terang', 'Menu putih bersih', '<i class="far fa-square"></i>')
          . $opsi('sidebar', 'aksen', 'Warna aksen', 'Menu mengikuti warna aksen', '<i class="fas fa-square" style="color:var(--top-accent)"></i>')); ?></div>
        <div class="col-lg-4"><?php
            $mn = '';
            foreach ($warna_menu as $k => $w) {
                $id = 'tp-wm-' . $k;
                $mn .= '<input type="radio" class="tp2-r" name="warna_menu" id="' . $id . '" value="' . $k . '"' . ($pref['warna_menu'] === $k ? ' checked' : '') . '>'
                     . '<label class="tp2-mn" for="' . $id . '"><span style="background:linear-gradient(180deg,' . $w[1] . ',' . $w[2] . ')' . ($k === 'salju' ? ';box-shadow:inset 0 0 0 1px #dfe5f0' : '') . '"></span>' . $e($w[0]) . '</label>';
            }
            echo $kartu('<i class="fas fa-fill-drip"></i>', 'Warna menu', '<div class="tp2-menu">' . $mn . '</div><div class="small text-muted mt-2">Dipakai saat gaya menu Glassy.</div>');
        ?></div>
    </div>
    <div class="row">
        <div class="col-lg-4"><?php echo $kartu('<i class="fas fa-indent"></i>', 'Menu saat dibuka',
            $opsi('sidebar_mini', 'N', 'Terbuka', 'Nama menu terlihat', '<i class="fas fa-align-left"></i>')
          . $opsi('sidebar_mini', 'Y', 'Diciutkan', 'Hanya ikon, layar kerja lebih lebar', '<i class="fas fa-ellipsis-v"></i>')); ?></div>
        <div class="col-lg-4"><?php echo $kartu('<i class="fas fa-th-list"></i>', 'Kerapatan',
            $opsi('kepadatan', 'nyaman', 'Nyaman', 'Jarak lega', '<i class="fas fa-grip-lines"></i>')
          . $opsi('kepadatan', 'ringkas', 'Ringkas', 'Lebih banyak baris tabel terlihat', '<i class="fas fa-bars"></i>')); ?></div>
        <div class="col-lg-4"><?php echo $kartu('<i class="fas fa-layer-group"></i>', 'Judul kelompok menu',
            $opsi('kelompok_menu', 'Y', 'Tampil', 'Utama, Operasional, Gudang, Keuangan, Sistem', '<i class="fas fa-heading"></i>')
          . $opsi('kelompok_menu', 'N', 'Sembunyi', 'Daftar menu lebih pendek', '<i class="fas fa-eye-slash"></i>')); ?></div>
    </div>
    <div class="tp2-kartu" style="height:auto"><div class="tp2-kartu__h"><i class="fas fa-star" style="color:#f5b301"></i><span>Menu favorit</span></div><div class="tp2-kartu__b">
        <p class="small text-muted mb-2">Arahkan kursor ke submenu di menu samping lalu klik ☆ untuk menyematkannya. Urutkan dengan tombol panah.</p>
        <ul class="tp2-fav" id="tp-fav">
            <?php foreach ($pref['favorit'] as $l) { if ( ! isset($fav[$l])) continue; ?>
            <li data-link="<?php echo $e($l); ?>"><i class="<?php echo $e($fav[$l][1] ?: 'far fa-circle'); ?> text-muted"></i><span><?php echo $e($fav[$l][0]); ?></span>
                <button type="button" class="btn btn-xs btn-light tp-up" title="Naik"><i class="fas fa-arrow-up"></i></button>
                <button type="button" class="btn btn-xs btn-light tp-down" title="Turun"><i class="fas fa-arrow-down"></i></button>
                <button type="button" class="btn btn-xs btn-light text-danger tp-del" title="Lepas"><i class="fas fa-times"></i></button></li>
            <?php } if ( ! $fav) { ?><li class="text-muted"><span><?php echo $e(t('favorit_kosong')); ?></span></li><?php } ?>
        </ul>
    </div></div>
</div>

<!-- ============ HP & APLIKASI ============ -->
<div class="tp2-pane" data-pane="hp">
    <p class="tp2-tabdesc">Khusus layar kecil: HP, tablet dan aplikasi Android.</p>
    <div class="row">
        <div class="col-lg-4"><?php echo $kartu('<i class="fas fa-shoe-prints"></i>', 'Navigasi bawah',
            $opsi('nav_hp', 'Y', 'Tampil', 'Beranda, Favorit, Cari menu, Tampilan, Menu', '<i class="fas fa-grip-horizontal"></i>')
          . $opsi('nav_hp', 'N', 'Sembunyi', 'Pakai tombol menu di kiri atas saja', '<i class="fas fa-eye-slash"></i>')
          . '<div class="small text-muted px-1">Hanya pada gaya Sinar Express.</div>'); ?></div>
        <div class="col-lg-4"><?php echo $kartu('<i class="fas fa-text-height"></i>', 'Ukuran huruf di HP',
            $opsi('huruf_hp', 'ikut', 'Ikuti pengaturan Umum', '', '<i class="fas fa-link"></i>')
          . $opsi('huruf_hp', 'sedang', 'Normal', '', '<span style="font-size:14px">A</span>')
          . $opsi('huruf_hp', 'besar', 'Besar', 'Disarankan untuk HP', '<span style="font-size:17px">A</span>')); ?></div>
        <div class="col-lg-4"><?php echo $kartu('<i class="fas fa-compress-alt"></i>', 'Kerapatan di HP',
            $opsi('kepadatan_hp', 'ikut', 'Ikuti pengaturan Komputer', '', '<i class="fas fa-link"></i>')
          . $opsi('kepadatan_hp', 'ringkas', 'Ringkas', 'Lebih banyak data di layar kecil', '<i class="fas fa-bars"></i>')); ?></div>
    </div>
</div>

<div class="tp2-bilah">
    <span class="ket"><i class="fas fa-eye mr-1"></i>Perubahan langsung terlihat. Simpan agar berlaku di semua halaman &amp; perangkat Anda.</span>
    <button type="button" class="btn btn-light border" id="tp-reset"><i class="fas fa-undo mr-1"></i>Pakai default</button>
    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>Simpan untuk saya</button>
</div>
</form>

<script>
$(function () {
    var html = document.documentElement, $f = $('#form-tampilan');
    var gelapOS = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)').matches : false;
    var FONT = { inter: 'Inter', jakarta: 'Plus+Jakarta+Sans', bulat: 'Nunito' };
    function v(n) { return $f.find('[name=' + n + ']:checked').val(); }
    function muatFont(k) {
        if (!FONT[k] || document.getElementById('tp-font-' + k)) return;
        var l = document.createElement('link'); l.id = 'tp-font-' + k; l.rel = 'stylesheet';
        l.href = 'https://fonts.googleapis.com/css2?family=' + FONT[k] + ':wght@400;500;600;700&display=swap'; document.head.appendChild(l);
    }
    /* pratinjau langsung di halaman ini */
    function terapkan() {
        var gaya = v('gaya'), sb = v('sidebar');
        var A = { 'gaya': gaya, 'tema': v('tema'), 'aksen': v('aksen'), 'sidebar': sb === 'glassy' && gaya !== 'sinar' ? 'gelap' : sb, 'warna-menu': v('warna_menu'),
                  'kepadatan': v('kepadatan'), 'huruf': v('huruf'), 'kartu': v('kartu'), 'animasi': v('animasi'), 'font': v('font'), 'tebal': v('tebal'), 'nav-hp': v('nav_hp'), 'huruf-hp': v('huruf_hp'), 'kepadatan-hp': v('kepadatan_hp') };
        $.each(A, function (k, x) { if (x) html.setAttribute('data-' + k, x); });
        muatFont(A.font);
        var t = A.tema; $(html).toggleClass('top-dark', t === 'gelap' || (t === 'otomatis' && gelapOS));
        var c = $f.find('[name=aksen]:checked + label').data('c');
        if (c) { c = String(c).split('|'); var st = html.style; st.setProperty('--top-accent', c[0]); st.setProperty('--top-accent-600', c[1]); st.setProperty('--top-accent-50', c[2]); st.setProperty('--top-accent-rgb', c[3]); }
        var terangSb = A.sidebar === 'terang' || (A.sidebar === 'glassy' && A['warna-menu'] === 'salju');
        $('.main-sidebar').toggleClass('sidebar-light-primary', terangSb).toggleClass('sidebar-dark-primary', !terangSb);
        $('.top-sb-section').not('.top-sb-fav-head').toggle(v('kelompok_menu') === 'Y');
    }
    $f.on('change', 'input.tp2-r', terapkan);
    $('.tp2-tpl').on('click', function () {
        $.each($(this).data('set'), function (k, x) { $f.find('[name=' + k + '][value="' + x + '"]').prop('checked', true); });
        terapkan(); pesan(true, 'Template diterapkan. Tekan Simpan agar tetap dipakai.');
    });
    $('.tp2-tab').on('click', 'button', function () {
        var t = $(this).data('tab'); $(this).addClass('aktif').siblings().removeClass('aktif');
        $('.tp2-pane').removeClass('aktif').filter('[data-pane=' + t + ']').addClass('aktif');
        try { sessionStorage.setItem('tp.tab', t); } catch (e) {}
    });
    try { var t0 = sessionStorage.getItem('tp.tab'); if (t0) $('.tp2-tab button[data-tab=' + t0 + ']').trigger('click'); } catch (e) {}

    function pesan(ok, t) { if (window.Swal) Swal.fire(ok ? { icon: 'success', title: t, toast: true, position: 'top-end', timer: 1600, showConfirmButton: false } : { icon: 'error', title: 'Gagal', text: t, confirmButtonText: 'Tutup' }); else if (window.toastr) toastr[ok ? 'success' : 'error'](t); }
    function data(tambah) {
        var d = $f.serializeArray();
        $('#tp-fav li[data-link]').each(function () { d.push({ name: 'favorit_urut[]', value: $(this).data('link') }); });
        if (!$('#tp-fav li[data-link]').length) d.push({ name: 'favorit_urut[]', value: '' });
        return $.param(d.concat(tambah || []));
    }
    function kirim(url, d) {
        return $.post(TOP.siteUrl + url, d, null, 'json').done(function (r) {
            if (r && r.status) { pesan(true, r.pesan); setTimeout(function () { location.reload(); }, 700); }
            else pesan(false, (r && r.pesan) || 'Gagal menyimpan.');
        }).fail(function (x) { pesan(false, (x.responseJSON && x.responseJSON.pesan) || 'Gagal menyimpan. Periksa koneksi lalu coba lagi.'); });
    }
    function tanya(judul, teks, lanjut, bahaya) {
        if (!window.Swal) { lanjut(); return; }
        Swal.fire({ icon: 'warning', title: judul, text: teks, showCancelButton: true, confirmButtonText: 'Ya', cancelButtonText: 'Batal', reverseButtons: true, confirmButtonColor: bahaya ? '#dc2626' : undefined })
            .then(function (r) { if (r.isConfirmed) lanjut(); });
    }
    var miniAwal = <?php echo json_encode($pref['sidebar_mini']); ?>;
    function lupakanSidebar() { if (v('sidebar_mini') !== miniAwal) { try { localStorage.removeItem('top.sidebar'); } catch (er) {} } }
    $f.on('submit', function (e) { e.preventDefault(); lupakanSidebar(); kirim('Tampilan/simpan', data()); });
    $('#tp-reset').on('click', function () {
        tanya('Pakai tampilan default?', 'Pilihan tampilan pribadi Anda dihapus dan mengikuti default Administrator. Menu favorit tetap.', function () {
            try { localStorage.removeItem('top.sidebar'); } catch (er) {} kirim('Tampilan/reset', {});
        });
    });
    $('#tp-jadikan').on('click', function () {
        var paksa = $('#tp-paksa').is(':checked');
        tanya('Jadikan default semua pengguna?', paksa ? 'Tampilan ini diterapkan ke SEMUA pengguna, termasuk yang sudah mengubah tampilannya sendiri.' : 'Pengguna yang belum mengubah tampilannya akan langsung mengikuti.', function () {
            lupakanSidebar(); kirim('Tampilan/simpan_default', data(paksa ? [{ name: 'paksa', value: '1' }] : []));
        }, paksa);
    });
    $('#tp-reset-def').on('click', function () {
        tanya('Kembalikan default ke bawaan sistem?', 'Default buatan Administrator dihapus. Pengguna yang belum mengubah tampilannya kembali ke gaya bawaan (Sinar Express).', function () { kirim('Tampilan/reset_default', {}); }, true);
    });
    $('#tp-fav').on('click', '.tp-up', function () { var li = $(this).closest('li'); li.prev().before(li); })
        .on('click', '.tp-down', function () { var li = $(this).closest('li'); li.next().after(li); })
        .on('click', '.tp-del', function () { $(this).closest('li').remove(); });
});
</script>
