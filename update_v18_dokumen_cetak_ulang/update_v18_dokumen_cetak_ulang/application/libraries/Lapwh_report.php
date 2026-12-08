<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kerangka report gudang v14 — dipakai controller ReportWhPo, ReportWhPoMasuk, ReportWhPartorder,
 * ReportWhPenawaran, ReportWhPerbarang, ReportWhMasuk, ReportWhKeluar, ReportWhReturn, ReportWhDokumen (v18).
 * Controller cukup: `use Lapwh_report;` + `protected $rep = '...';`
 * Report hanya membaca data (tidak ada tombol hapus); perubahan dilakukan di menu transaksinya.
 */
trait Lapwh_report
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('warehouse/Mod_lapwh', 'warehouse/Mod_lapgudang'));
        if ( ! in_array((int) $this->session->userdata('id_level'), array(1, 12), true)) $this->wajib('view');
    }

    /* ---------------- definisi tampilan tiap report ---------------- */
    protected function def()
    {
        $kolOrder = function ($kontak, $terima, $akhir, $lok) {
            $k = array(array('no', 'No. dokumen', 'b'), array('tgl', 'Tanggal', 'tgl'), array('kontak', $kontak, 'txt'));
            if ($lok) $k[] = array('lokasi', 'Gudang', 'lok');
            return array_merge($k, array(array('pesan', 'Jenis pesanan', 'sub'), array('item', 'Item', 'num'), array('qty', 'Qty', 'num'), array('diterima', $terima, 'num'),
                array('sisa', 'Sisa', 'num'), array('persen', '% ' . strtolower($terima), 'bar'), array('nilai', 'Nilai', 'rp'), array('nilai_sisa', 'Nilai sisa', 'rp'),
                array('status', 'Status', 'st'), array('umur', 'Umur (hari)', 'umur'), array('terima_akhir', $akhir, 'tgl'), array('pembuat', 'Pembuat', 'sub'), array('cek', 'Perlu dicek', 'cek')));
        };
        $cardOrder = function ($terima) {
            return array(array('Dokumen', 'count', ''), array('Nilai dokumen', 'sum', 'nilai', 'rp'), array('Masih terbuka', 'countif', 'status', array('Belum', 'Sebagian')),
                array('Nilai belum ' . $terima, 'sum', 'nilai_sisa', 'rp'), array('Qty ' . $terima, 'rasio', 'diterima', 'qty'), array('Perlu dicek', 'countif', 'cek', '*'));
        };
        $detOrder = function ($terima) { return array(array('no_part', 'No. part', 'b'), array('nama_part', 'Nama part', 'txt'), array('satuan', 'Sat', 'sub'), array('qty', 'Qty', 'num'),
            array('harga', 'Harga', 'rp'), array('diskon', 'Disk %', 'num'), array('total', 'Total', 'rp'), array('diterima', $terima, 'num'), array('sisa', 'Sisa', 'num'), array('status', 'Status', 'st'), array('ket', 'Keterangan', 'sub')); };
        $detSimple = array(array('no_part', 'No. part', 'b'), array('nama_part', 'Nama part', 'txt'), array('satuan', 'Sat', 'sub'), array('qty', 'Qty', 'num'), array('harga', 'Harga', 'rp'),
            array('total', 'Nilai', 'rp'), array('ket', 'Keterangan', 'sub'));
        $kolMasuk = array(array('no', 'No. terima', 'b'), array('tgl', 'Tanggal', 'tgl'), array('kontak', 'Supplier', 'txt'), array('jenis', 'Jenis', 'st'), array('lokasi', 'Gudang', 'lok'),
            array('ref', 'PO / SJ / invoice', 'sub'), array('item', 'Item', 'num'), array('qty', 'Qty', 'num'), array('nilai', 'Nilai', 'rp'), array('pembuat', 'Pembuat', 'sub'), array('keterangan', 'Keterangan', 'sub'), array('cek', 'Perlu dicek', 'cek'));
        $cardMasuk = array(array('Dokumen', 'count', ''), array('Item', 'sum', 'item'), array('Qty', 'sum', 'qty'), array('Nilai', 'sum', 'nilai', 'rp'),
            array('Dengan PO', 'pctif', 'jenis', 'Dengan PO'), array('Perlu dicek', 'countif', 'cek', '*'));
        $D = array(
            'po' => array('judul' => 'List PO (pembelian ke supplier)', 'kontak' => 'Supplier', 'status' => array('Terbuka' => 'Belum & sebagian diterima', 'Belum' => 'Belum diterima', 'Sebagian' => 'Sebagian diterima', 'Lengkap' => 'Lengkap', 'Kosong' => 'Tanpa item'),
                'kolom' => $kolOrder('Supplier', 'Diterima', 'Terima terakhir', false), 'kartu' => $cardOrder('diterima'), 'detail' => $detOrder('Diterima'),
                'rekap' => array('kontak' => 'Per supplier', 'bulan' => 'Per bulan', 'status' => 'Per status'), 'jumlah' => array('item', 'qty', 'diterima', 'nilai', 'nilai_sisa'), 'menu' => 'PurchaseOrder',
                'catatan' => 'Diterima dihitung dari Part Masuk PO yang memakai nomor PO ini. Umur = hari sejak tanggal PO untuk PO yang belum lengkap.'),
            'part_order' => array('judul' => 'List Part Order (pesanan part ke supplier)', 'kontak' => 'Supplier', 'status' => array('Terbuka' => 'Belum & sebagian diterima', 'Belum' => 'Belum diterima', 'Sebagian' => 'Sebagian diterima', 'Lengkap' => 'Lengkap', 'Kosong' => 'Tanpa item'),
                'kolom' => $kolOrder('Supplier', 'Diterima', 'Terima terakhir', true), 'kartu' => $cardOrder('diterima'), 'detail' => $detOrder('Diterima'),
                'rekap' => array('kontak' => 'Per supplier', 'lokasi' => 'Per gudang', 'bulan' => 'Per bulan', 'status' => 'Per status'), 'jumlah' => array('item', 'qty', 'diterima', 'bo', 'nilai', 'nilai_sisa'), 'menu' => 'PartOrder',
                'catatan' => 'Diterima dihitung dari Part Masuk PO yang memakai nomor part order ini. Item BO (back order) ditandai di detail.'),
            'po_masuk' => array('judul' => 'List PO Masuk (pesanan dari customer)', 'kontak' => 'Customer', 'status' => array('Terbuka' => 'Belum & sebagian dikirim', 'Belum' => 'Belum dikirim', 'Sebagian' => 'Sebagian dikirim', 'Lengkap' => 'Lengkap', 'Kosong' => 'Tanpa item'),
                'kolom' => $kolOrder('Customer', 'Terkirim', 'Kirim terakhir', false), 'kartu' => $cardOrder('terkirim'), 'detail' => $detOrder('Terkirim'),
                'rekap' => array('kontak' => 'Per customer', 'kelompok' => 'Per kelompok customer', 'bulan' => 'Per bulan', 'status' => 'Per status'), 'jumlah' => array('item', 'qty', 'diterima', 'nilai', 'nilai_sisa'), 'menu' => 'PoMasuk',
                'catatan' => 'Terkirim dihitung dari Part Keluar PO untuk PO masuk ini.'),
            'penawaran' => array('judul' => 'List Penawaran (estimasi penawaran part)', 'kontak' => 'Customer', 'status' => array('Penawaran' => 'Masih penawaran', 'DO / dikirim' => 'Sudah DO', 'Invoice' => 'Sudah invoice'),
                'kolom' => array(array('no', 'No. penawaran', 'b'), array('tgl', 'Tanggal', 'tgl'), array('kontak', 'Customer', 'txt'), array('kelompok', 'Kelompok', 'sub'), array('ref', 'No. reg / VIN', 'sub'),
                    array('item', 'Item', 'num'), array('qty', 'Qty', 'num'), array('bruto', 'Harga list', 'rp'), array('diskon', 'Diskon', 'rp'), array('nilai', 'Nilai net', 'rp'), array('grand', 'Total + PPN', 'rp'),
                    array('status', 'Status', 'st'), array('dokumen', 'DO / invoice', 'sub'), array('pembuat', 'Pembuat', 'sub'), array('cek', 'Perlu dicek', 'cek')),
                'kartu' => array(array('Penawaran', 'count', ''), array('Nilai net', 'sum', 'nilai', 'rp'), array('Total diskon', 'sum', 'diskon', 'rp'), array('Jadi invoice', 'pctif', 'status', 'Invoice'),
                    array('Rata-rata nilai', 'avg', 'nilai', 'rp'), array('Perlu dicek', 'countif', 'cek', '*')),
                'detail' => array(array('no_part', 'No. part', 'b'), array('nama_part', 'Nama part', 'txt'), array('satuan', 'Sat', 'sub'), array('qty', 'Qty', 'num'), array('harga', 'Harga', 'rp'), array('diskon', 'Disk', 'num'), array('total', 'Total', 'rp'), array('ket', 'Keterangan', 'sub')),
                'rekap' => array('kontak' => 'Per customer', 'kelompok' => 'Per kelompok customer', 'bulan' => 'Per bulan', 'status' => 'Per status', 'pembuat' => 'Per pembuat'), 'jumlah' => array('item', 'qty', 'bruto', 'diskon', 'nilai'), 'menu' => 'EstimasiPenawaran',
                'catatan' => 'Status: Invoice bila nomor invoice terisi, DO bila nomor DO terisi. Diskon = harga list − nilai net.'),
            'perbarang' => array('judul' => 'Report Per Barang (semua gerakan stok)', 'kontak' => 'Kategori', 'status' => array('' => 'Barang yang bergerak', 'masuk' => 'Ada penerimaan', 'keluar' => 'Ada pengeluaran', 'semua' => 'Semua barang (termasuk tidak bergerak)'), 'status_wajib' => true,
                'kolom' => array(array('no', 'No. part', 'b'), array('nama', 'Nama part', 'txt'), array('kategori', 'Kategori', 'sub'), array('satuan', 'Sat', 'sub'), array('masuk_po', 'Masuk PO', 'num'), array('masuk_npo', 'Masuk non-PO', 'num'),
                    array('retur', 'Retur', 'num'), array('keluar_umum', 'Keluar umum/PK', 'num'), array('keluar_po', 'Keluar PO cust.', 'num'), array('keluar_wo', 'Keluar WO', 'num'), array('adj', 'Penyesuaian', 'num'),
                    array('nilai_masuk', 'Nilai masuk', 'rp'), array('nilai_keluar', 'Nilai keluar', 'rp'), array('stok', 'Stok sekarang', 'num'), array('nilai_stok', 'Nilai stok', 'rp'), array('trx', 'Transaksi', 'num'), array('tgl', 'Terakhir', 'tgl'), array('cek', 'Perlu dicek', 'cek')),
                'kartu' => array(array('Barang', 'count', ''), array('Qty masuk', 'sum', 'masuk'), array('Qty keluar', 'sum', 'keluar'), array('Nilai masuk', 'sum', 'nilai_masuk', 'rp'), array('Nilai keluar', 'sum', 'nilai_keluar', 'rp'), array('Perlu dicek', 'countif', 'cek', '*')),
                'detail' => array(array('tgl', 'Tanggal', 'tgl'), array('jenis', 'Jenis', 'st'), array('ref', 'No. dokumen', 'b'), array('lokasi', 'Gudang', 'txt'), array('masuk', 'Masuk', 'num'), array('keluar', 'Keluar', 'num'), array('harga', 'Harga', 'rp'), array('ket', 'Keterangan', 'sub')),
                'rekap' => array('kategori' => 'Per kategori'), 'jumlah' => array('masuk', 'keluar', 'nilai_masuk', 'nilai_keluar', 'nilai_stok'), 'menu' => 'LaporanGudang/kartu_stok',
                'catatan' => 'Mencakup Part Masuk PO & non-PO, retur, Part Keluar umum/PK, Part Keluar PO customer, Part Keluar WO dan penyesuaian stock opname. Klik baris untuk melihat semua transaksi barang itu.'),
            'penerimaan' => array('judul' => 'Penerimaan Barang', 'kontak' => 'Supplier', 'status' => array('Dengan PO' => 'Dengan PO', 'Non-PO' => 'Non-PO'),
                'kolom' => $kolMasuk, 'kartu' => $cardMasuk, 'detail' => $detSimple,
                'rekap' => array('kontak' => 'Per supplier', 'jenis' => 'Per jenis', 'lokasi' => 'Per gudang', 'bulan' => 'Per bulan'), 'jumlah' => array('item', 'qty', 'nilai'), 'menu' => 'Part_masuk_po',
                'catatan' => 'Nilai = qty × harga di dokumen penerimaan. Retur ditampilkan di menu Report Barang Return.'),
            'retur' => array('judul' => 'Report Barang Return', 'kontak' => 'Supplier / asal', 'status' => array('Dengan PO' => 'Dengan PO', 'Non-PO' => 'Non-PO'),
                'kolom' => $kolMasuk, 'kartu' => $cardMasuk, 'detail' => $detSimple,
                'rekap' => array('kontak' => 'Per supplier / asal', 'lokasi' => 'Per gudang', 'bulan' => 'Per bulan'), 'jumlah' => array('item', 'qty', 'nilai'), 'menu' => 'Part_masuk_npo',
                'catatan' => 'Barang return = penerimaan yang ditandai "part return" (barang kembali ke gudang).'),
            'pengeluaran' => array('judul' => 'Pengeluaran Barang', 'kontak' => '', 'status' => array('Umum / divisi' => 'Umum / divisi', 'PK / Body repair' => 'PK / Body repair', 'Antar gudang' => 'Antar gudang (oper stock)', 'PO customer' => 'PO customer', 'WO service' => 'WO service'),
                'kolom' => array(array('no', 'No. keluar', 'b'), array('tgl', 'Tanggal', 'tgl'), array('jenis', 'Jenis', 'st'), array('kontak', 'Tujuan / customer', 'txt'), array('divisi', 'Divisi', 'sub'), array('lokasi', 'Gudang', 'lok'),
                    array('ref', 'Referensi', 'sub'), array('item', 'Item', 'num'), array('qty', 'Qty', 'num'), array('nilai', 'Nilai', 'rp'), array('pembuat', 'Pembuat', 'sub'), array('keterangan', 'Keterangan', 'sub'), array('cek', 'Perlu dicek', 'cek')),
                'kartu' => array(array('Dokumen', 'count', ''), array('Qty', 'sum', 'qty'), array('Nilai', 'sum', 'nilai', 'rp'), array('Ke WO service', 'sumif', 'jenis', 'WO service', 'nilai'), array('Antar gudang', 'sumif', 'jenis', 'Antar gudang', 'nilai'), array('Perlu dicek', 'countif', 'cek', '*')),
                'detail' => $detSimple,
                'rekap' => array('jenis' => 'Per jenis', 'kontak' => 'Per tujuan / customer', 'divisi' => 'Per divisi', 'lokasi' => 'Per gudang', 'bulan' => 'Per bulan'), 'jumlah' => array('item', 'qty', 'nilai'), 'menu' => 'Part_keluar',
                'catatan' => 'Menggabungkan Part Keluar umum/PK, Part Keluar PO customer dan Part Keluar WO. "Antar gudang" dikenali dari tujuan berisi "oper stock".'),
            'dokumen' => array('judul' => 'Dokumen & Cetak Ulang Gudang', 'kontak' => '',
                'status' => array('Surat Jalan Non PO' => 'Surat Jalan Non PO / barang keluar umum', 'Surat Jalan PO' => 'Surat Jalan PO customer', 'Surat Jalan WO' => 'Surat Jalan WO service',
                    'Estimasi Penawaran' => 'Estimasi Penawaran', 'PO Masuk' => 'PO Masuk (customer)', 'Purchase Order' => 'Purchase Order (supplier)', 'Part Order' => 'Part Order',
                    'Penerimaan Barang' => 'Penerimaan Barang', 'Barang Return' => 'Barang Return'),
                'kolom' => array(array('no', 'No. dokumen', 'b'), array('jenis', 'Jenis dokumen', 'st'), array('tgl', 'Tanggal', 'tgl'), array('kontak', 'Customer / supplier / tujuan', 'txt'),
                    array('lokasi', 'Gudang', 'lok'), array('sj', 'No. Surat Jalan', 'b'), array('ref', 'Referensi', 'sub'), array('item', 'Item', 'num'), array('qty', 'Qty', 'num'), array('nilai', 'Nilai', 'rp'),
                    array('pembuat', 'Pembuat', 'sub'), array('cek', 'Perlu dicek', 'cek')),
                'kartu' => array(array('Dokumen', 'count', ''), array('Surat jalan', 'countif', 'grup', array('SJ')), array('Penawaran', 'countif', 'jenis', array('Estimasi Penawaran')),
                    array('PO masuk', 'countif', 'jenis', array('PO Masuk')), array('Penerimaan', 'countif', 'grup', array('MASUK')), array('Perlu dicek', 'countif', 'cek', '*')),
                'detail' => $detSimple,
                'rekap' => array('jenis' => 'Per jenis dokumen', 'kontak' => 'Per customer / supplier', 'bulan' => 'Per bulan', 'pembuat' => 'Per pembuat', 'lokasi' => 'Per gudang'),
                'jumlah' => array('item', 'qty', 'nilai'), 'menu' => 'Part_keluar',
                'catatan' => 'Semua dokumen gudang (surat jalan WO / PO / Non PO, penawaran, PO masuk, PO & part order ke supplier, penerimaan, return). Tombol di kolom Cetak membuka cetakan dokumen aslinya untuk dicetak ulang. "Perlu dicek": surat jalan tanpa nomor atau nomor SJ dipakai lebih dari satu dokumen.'),
        );
        return $D[$this->rep];
    }

    protected function filter($src = 'get')
    {
        $g = function ($k) use ($src) { return trim((string) $this->input->$src($k)); };
        // dokumen pesanan (PO, part order, PO masuk) bawaan 12 bulan agar pesanan lama yang belum lengkap tetap terlihat
        $bulan = in_array($this->rep, array('po', 'part_order', 'po_masuk'), true) ? 11 : ($this->rep === 'dokumen' ? 0 : 2);
        $dari = preg_match('/^\d{4}-\d{2}-\d{2}$/', $g('dari')) ? $g('dari') : date('Y-m-01', strtotime('-' . $bulan . ' months'));
        $sampai = preg_match('/^\d{4}-\d{2}-\d{2}$/', $g('sampai')) ? $g('sampai') : date('Y-m-d');
        if ($dari > $sampai) list($dari, $sampai) = array($sampai, $dari);
        $d = $this->def();
        return array('dari' => $dari, 'sampai' => $sampai, 'lokasi' => isset(Mod_lapgudang::$LOKASI[$g('lokasi')]) ? $g('lokasi') : '',
            'status' => array_key_exists($g('status'), $d['status']) ? $g('status') : '', 'kontak' => mb_substr($g('kontak'), 0, 40), 'q' => mb_substr($g('q'), 0, 60));
    }

    public function index()
    {
        $d = $this->def();
        $kontak = $this->rep === 'perbarang' ? array_map(function ($k) { return array($k->kode_kategori, $k->kategori); }, $this->Mod_lapgudang->kategori_list()) : $this->Mod_lapwh->kontak_list($this->rep);
        $this->template->load('layoutbackend', 'warehouse/report_wh/lapwh', array('page' => $d['judul'], 'judul' => 'Laporan Gudang', 'd' => $d, 'f' => $this->filter(),
            'kontak' => $kontak, 'lokasi' => Mod_lapgudang::$LOKASI, 'base' => $this->router->fetch_class()));
    }

    public function data()
    {
        $f = $this->filter(); $d = $this->def();
        $rows = $this->Mod_lapwh->data($this->rep, $f);
        $rekap = array(); foreach ($d['rekap'] as $k => $lbl) $rekap[$k] = Mod_lapwh::rekap($rows, $k, $d['jumlah']);
        // tombol cetak ulang per dokumen
        foreach ($rows as $i => $r) $rows[$i]['cetak'] = $this->Mod_lapwh->cetak($this->rep, $r);
        $this->json(array('status' => true, 'rows' => $rows, 'rekap' => $rekap));
    }

    public function detail()
    {
        $this->json(array('status' => true, 'rows' => $this->Mod_lapwh->detail($this->rep, (string) $this->input->get('id'), $this->filter())));
    }

    /** Excel: ?jenis=daftar|rekap&rekap=kontak|item (semua item dokumen) */
    public function ekspor()
    {
        $f = $this->filter(); $d = $this->def(); $L = Mod_lapgudang::$LOKASI;
        $rows = $this->Mod_lapwh->data($this->rep, $f); $jenis = (string) $this->input->get('jenis');
        $per = 'Periode ' . date('d-m-Y', strtotime($f['dari'])) . ' s/d ' . date('d-m-Y', strtotime($f['sampai'])) . ($f['lokasi'] ? ' · ' . $L[$f['lokasi']] : '') . ($f['status'] !== '' ? ' · ' . $d['status'][$f['status']] : '');
        $out = array(array($d['judul']), array($per), array());
        $sel = function ($r, $c) use ($L) { $v = isset($r[$c[0]]) ? $r[$c[0]] : ''; if ($c[2] === 'lok') return isset($L[$v]) ? $L[$v] : $v; if (in_array($c[2], array('num', 'rp', 'bar', 'umur'), true)) return $v === null || $v === '' ? '' : (float) $v; return (string) $v; };
        if ($jenis === 'rekap') {
            $k = (string) $this->input->get('rekap'); if ( ! isset($d['rekap'][$k])) $k = key($d['rekap']);
            $out[] = array_merge(array($d['rekap'][$k], 'Dokumen'), $d['jumlah']);
            foreach (Mod_lapwh::rekap($rows, $k, $d['jumlah']) as $r) { $b = array($k === 'lokasi' && isset($L[$r['nama']]) ? $L[$r['nama']] : $r['nama'], $r['dok']); foreach ($d['jumlah'] as $j) $b[] = round($r[$j], 2); $out[] = $b; }
            $nama = 'Rekap'; $lebar = array(34, 10, 14, 14, 14, 16, 16, 16);
        } elseif ($jenis === 'item') {
            $out[] = array_merge(array('No. dokumen', 'Tanggal'), array_map(function ($c) { return $c[1]; }, $d['detail']));
            foreach (array_slice($rows, 0, 3000) as $r) foreach ($this->Mod_lapwh->detail($this->rep, $r['id'], $f) as $x) {
                $b = array($r['no'], $r['tgl']); foreach ($d['detail'] as $c) $b[] = $sel($x, $c); $out[] = $b;
            }
            $nama = 'Item'; $lebar = array(22, 11, 20, 36, 8, 10, 14, 8, 14, 10, 10, 12, 30);
        } else {
            $out[] = array_map(function ($c) { return $c[1]; }, $d['kolom']);
            foreach ($rows as $r) { $b = array(); foreach ($d['kolom'] as $c) $b[] = $sel($r, $c); $out[] = $b; }
            $nama = 'Daftar'; $lebar = array_map(function ($c) { return in_array($c[2], array('txt'), true) ? 32 : (in_array($c[2], array('sub', 'cek'), true) ? 22 : ($c[2] === 'rp' ? 15 : 12)); }, $d['kolom']);
        }
        $this->load->library('xlsx');
        $bin = $this->xlsx->tulis($out, $nama, $lebar);
        if ($bin === false) show_error($this->xlsx->error);
        $this->output->set_content_type('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->set_header('Content-Disposition: attachment; filename="' . $this->router->fetch_class() . '_' . $nama . '_' . $f['dari'] . '_' . $f['sampai'] . '.xlsx"')->set_output($bin);
    }
}
