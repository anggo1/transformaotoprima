<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Report Stock Opname (sistem baru OpnameStok).
 * Tab: Ringkasan dokumen · Barang selisih · Analisis · Arsip lama.
 * Laporan hanya membaca — penyesuaian stok dilakukan di menu Stock Opname (approval),
 * sehingga tidak ada lagi tombol "generate" yang menimpa stok tanpa jejak.
 */
class ReportOpname extends MY_Controller
{
    /** nama controller untuk URL di view (dipakai juga oleh ReportAccOpname) */
    protected $base = 'ReportOpname';

    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('warehouse/Mod_lapopname', 'warehouse/Mod_lapgudang', 'warehouse/Mod_opname'));
        if ( ! in_array((int) $this->session->userdata('id_level'), array(1, 12), true)) $this->wajib('view');
    }

    private function f($src = 'get')
    {
        $g = function ($k) use ($src) { return trim((string) $this->input->$src($k)); };
        $dari = preg_match('/^\d{4}-\d{2}-\d{2}$/', $g('dari')) ? $g('dari') : date('Y-m-01', strtotime('-11 months'));
        $sampai = preg_match('/^\d{4}-\d{2}-\d{2}$/', $g('sampai')) ? $g('sampai') : date('Y-m-d');
        if ($dari > $sampai) list($dari, $sampai) = array($sampai, $dari);
        $lok = isset(Mod_lapgudang::$LOKASI[$g('lokasi')]) ? $g('lokasi') : '';
        $st = $g('status'); if ($st !== 'AKTIF' && ! isset(Mod_opname::$STATUS[$st])) $st = '';
        return array('dari' => $dari, 'sampai' => $sampai, 'lokasi' => $lok, 'status' => $st, 'id' => (int) $g('id'),
            'tampil' => in_array($g('tampil'), array('selisih', 'lebih', 'kurang', 'semua', 'belum', 'ulang'), true) ? $g('tampil') : 'selisih',
            'kategori' => mb_substr($g('kategori'), 0, 50), 'q' => mb_substr($g('q'), 0, 60), 'urut' => $g('urut'));
    }

    public function index()
    {
        if ( ! $this->Mod_lapopname->siap()) show_error('Tabel stock opname baru belum ada. Buka menu Stock Opname sekali atau jalankan migrasi gudang.', 500, 'Belum siap');
        $f = $this->f();
        $data = array('page' => 'Report Stock Opname', 'judul' => 'Laporan Gudang', 'f' => $f, 'base' => $this->base,
            'lokasi' => Mod_lapgudang::$LOKASI, 'status' => Mod_opname::$STATUS, 'kategori' => $this->Mod_lapopname->kategori_ada(),
            'ada_arsip' => $this->db->table_exists('tbl_wh_opname') && $this->db->count_all('tbl_wh_opname') > 0);
        $this->template->load('layoutbackend', 'warehouse/report_wh/opname_v2', $data);
    }

    public function ringkasan()
    {
        $f = $this->f();
        $this->json(array('status' => true, 'total' => $this->Mod_lapopname->total($f), 'dokumen' => $this->Mod_lapopname->dokumen($f)));
    }

    public function barang()
    {
        $f = $this->f(); $f['batas'] = 1000;
        list($n, $rows) = $this->Mod_lapopname->barang($f);
        $this->json(array('status' => true, 'jumlah' => $n, 'rows' => $rows));
    }

    public function analisis()
    {
        $f = $this->f();
        $this->json(array('status' => true, 'kategori' => $this->Mod_lapopname->per_kategori($f), 'rak' => $this->Mod_lapopname->per_rak($f),
            'berulang' => $this->Mod_lapopname->berulang($f)));
    }

    public function arsip()
    {
        $f = $this->f(); $id = trim((string) $this->input->get('id_opname'));
        if ($id !== '') $this->json(array('status' => true, 'rows' => $this->Mod_lapopname->arsip_detail($id)));
        $this->json(array('status' => true, 'rows' => $this->Mod_lapopname->arsip_lama($f)));
    }

    /** Excel: ?jenis=ringkasan|barang|analisis */
    public function ekspor()
    {
        $f = $this->f(); $L = Mod_lapgudang::$LOKASI; $S = Mod_opname::$STATUS;
        $jenis = $this->input->get('jenis');
        $per = 'Periode ' . date('d-m-Y', strtotime($f['dari'])) . ' s/d ' . date('d-m-Y', strtotime($f['sampai'])) . ($f['lokasi'] ? ' · ' . $L[$f['lokasi']] : '');
        if ($jenis === 'barang') {
            $f['batas'] = 50000; list(, $rows) = $this->Mod_lapopname->barang($f);
            $out = array(array('Report Stock Opname — barang (' . $f['tampil'] . ')'), array($per), array(),
                array('No. SO', 'Tanggal', 'Gudang', 'Status', 'Rak', 'No. part', 'Nama part', 'Kategori', 'Satuan', 'Stok sistem', 'Hitung 1', 'Hitung 2', 'Fisik', 'Selisih', 'Harga', 'Nilai selisih', 'Penghitung', 'Catatan'));
            foreach ($rows as $r) $out[] = array($r->no_so, $r->tgl, isset($L[$r->lokasi]) ? $L[$r->lokasi] : $r->lokasi, $S[$r->status] ?? $r->status, $r->rak, $r->no_part, $r->nama_part, $r->kategori, $r->satuan,
                (float) $r->stok_snapshot, $r->hitung1 === null ? '' : (float) $r->hitung1, $r->hitung2 === null ? '' : (float) $r->hitung2, $r->fisik === null ? '' : (float) $r->fisik,
                $r->sel === null ? '' : (float) $r->sel, (float) $r->harga, $r->nilai === null ? '' : round((float) $r->nilai, 2), $r->penghitung, $r->catatan);
            $lebar = array(14, 11, 11, 12, 10, 20, 36, 16, 8, 11, 10, 10, 10, 10, 14, 16, 16, 28); $nama = 'Barang_selisih';
        } elseif ($jenis === 'analisis') {
            $out = array(array('Report Stock Opname — analisis per kategori'), array($per), array(), array('Kategori', 'Item dihitung', 'Cocok', 'Selisih', 'Akurasi item %', 'Nilai sistem', 'Selisih lebih', 'Selisih kurang', 'Neto', 'Akurasi nilai %'));
            foreach ($this->Mod_lapopname->per_kategori($f) as $r) $out[] = array($r->kategori, $r->dihitung, $r->cocok, $r->selisih, $r->akurasi_item, round($r->nilai_buku), round($r->nilai_lebih), round($r->nilai_kurang), round($r->nilai_neto), $r->akurasi_nilai);
            $out[] = array(); $out[] = array('Barang berulang selisih'); $out[] = array('No. part', 'Nama part', 'Kategori', 'Dokumen dihitung', 'Dokumen selisih', 'Qty neto', 'Nilai neto', 'Dokumen');
            foreach ($this->Mod_lapopname->berulang($f) as $r) $out[] = array($r->no_part, $r->nama_part, $r->kategori, (int) $r->dok_dihitung, (int) $r->dok_selisih, (float) $r->qty_neto, round((float) $r->nilai_neto), $r->dokumen);
            $lebar = array(24, 36, 16, 12, 12, 14, 14, 14, 14, 30); $nama = 'Analisis';
        } else {
            $out = array(array('Report Stock Opname — ringkasan dokumen'), array($per), array(),
                array('No. SO', 'Tanggal', 'Gudang', 'Cakupan', 'Status', 'Item', 'Dihitung', 'Progres %', 'Cocok', 'Selisih', 'Hitung ulang', 'Akurasi item %', 'Nilai sistem', 'Selisih lebih', 'Selisih kurang', 'Neto', 'Akurasi nilai %', 'Disetujui oleh', 'Tgl posting', 'Ref jurnal'));
            foreach ($this->Mod_lapopname->dokumen($f) as $r) $out[] = array($r->no_so, $r->tgl, $L[$r->lokasi] ?? $r->lokasi, Mod_opname::$CAKUPAN[$r->cakupan] ?? $r->cakupan, $S[$r->status] ?? $r->status,
                $r->item, $r->dihitung, $r->progres, $r->cocok, $r->selisih, $r->hitung_ulang, $r->akurasi_item, round($r->nilai_buku), round($r->nilai_lebih), round($r->nilai_kurang), round($r->nilai_neto), $r->akurasi_nilai,
                $r->disetujui_oleh, $r->tgl_posting, $r->no_ref_jurnal);
            $lebar = array(14, 11, 11, 22, 18, 8, 9, 9, 8, 8, 10, 11, 15, 15, 15, 15, 11, 16, 17, 14); $nama = 'Ringkasan';
        }
        $this->load->library('xlsx');
        $bin = $this->xlsx->tulis($out, $nama, $lebar);
        if ($bin === false) show_error($this->xlsx->error);
        $this->output->set_content_type('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->set_header('Content-Disposition: attachment; filename="Stock_Opname_' . $nama . '_' . $f['dari'] . '_' . $f['sampai'] . '.xlsx"')->set_output($bin);
    }
}
