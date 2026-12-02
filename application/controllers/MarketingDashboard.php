<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dashboard Marketing Sales (gaya Sinar Express):
 * sapaan + aksi cepat, KPI bulan berjalan vs bulan lalu, grafik penjualan, status pembayaran,
 * penjualan terbaru, peringkat sales & target, piutang yang perlu ditagih, stok chasis, hal yang perlu perhatian.
 */
class MarketingDashboard extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('marketing_model/Mod_mk_dashboard', 'mkd');   // membuat tabel target & menu bila belum ada
        $this->wajib('view');
    }

    /** filter wilayah: '' = semua wilayah yang boleh dilihat user */
    private function filter_wilayah()
    {
        $w = (string) $this->input->get('wilayah');
        $boleh = $this->wilayah_akses();
        return $w !== '' && in_array($w, $boleh, true) ? array($w) : ($this->wilayah_semua() ? null : $boleh);
    }

    public function index()
    {
        // aksi cepat: hanya menu yang boleh dilihat user
        $akses = function ($link) { $a = $this->hak_akses($link); return $a->view_level === 'Y' ? $a : null; };
        $pu = $akses('PenjualanUnit');
        $cepat = array();
        if ($pu && $pu->add_level === 'Y') $cepat[] = array('PenjualanUnit?baru=1', 'fas fa-plus', 'Penjualan baru', 'biru');
        if ($pu) $cepat[] = array('PenjualanUnit?piutang=Y', 'fas fa-hand-holding-usd', 'Catat pembayaran', 'hijau');
        if ($akses('Chasis')) $cepat[] = array('Chasis', 'fas fa-truck', 'Stock chasis', 'oranye');
        if ($akses('ChasisRetail')) $cepat[] = array('ChasisRetail', 'fas fa-store', 'Retail TOP', 'ungu');
        if ($akses('ListSpk')) $cepat[] = array('ListSpk', 'fas fa-file-signature', 'List SPK', 'biru');
        if ($pu) $cepat[] = array('PenjualanUnit', 'fas fa-clipboard-list', 'Penjualan unit', 'tosca');
        if ($pu) $cepat[] = array('PenjualanUnit?piutang=Y&status=TUNGGU%20LEASING', 'fas fa-university', 'Tunggu leasing', 'merah');
        if ($akses('LaporanSales')) $cepat[] = array('LaporanSales', 'fas fa-file-invoice-dollar', 'Laporan bulanan', 'abu');

        $this->load->model('marketing_model/Mod_penjualan_unit', 'pj');
        $data = array('page' => 'Dashboard Marketing', 'judul' => 'Marketing Sales', 'akses' => $this->hak_akses(),
            'cepat' => $cepat, 'bolehPU' => (bool) $pu, 'bolehBaru' => $pu && $pu->add_level === 'Y', 'bolehLap' => (bool) $akses('LaporanSales'),
            'wilayah' => $this->wilayah_akses(), 'wil_semua' => $this->wilayah_semua(), 'sales' => $this->pj->sales_list(),
            'nama' => (string) $this->session->userdata('full_name'));
        $this->template->load('layoutbackend', 'marketing/dashboard', $data);
    }

    /** semua angka dashboard (JSON) */
    public function data()
    {
        $p = (string) $this->input->get('periode');
        if ( ! preg_match('/^\d{4}-\d{2}$/', $p) || $p > date('Y-m')) $p = date('Y-m');
        $sales = trim((string) $this->input->get('sales'));
        $d = $this->mkd->ringkasan($p, $this->filter_wilayah(), $sales);
        $d['stok'] = $this->mkd->stok();
        if ($this->wilayah_semua() && $sales === '') $d['perhatian']['spk_belum'] = $this->mkd->spk_belum_dicatat();
        if ($d['stok']) $d['perhatian']['stok_lama'] = $d['stok']['umur']['> 90'];
        $this->json(array('status' => true, 'data' => $d));
    }

    /** target bulanan per sales (JSON) */
    public function target()
    {
        $p = (string) $this->input->get('periode');
        if ( ! preg_match('/^\d{4}-\d{2}$/', $p)) $p = date('Y-m');
        $this->load->model('marketing_model/Mod_penjualan_unit', 'pj');
        $t = $this->mkd->target($p);
        $lalu = $this->input->get('salin') === 'Y' ? $this->mkd->target(date('Y-m', strtotime($p . '-01 -1 month'))) : array();
        $nama = array_unique(array_merge($this->pj->sales_list(), array_keys($t), array_keys($lalu)));
        sort($nama);
        $o = array();
        foreach ($nama as $n) {
            $s = $t[$n] ?? ($lalu[$n] ?? null);
            $o[] = array('nama' => $n, 'unit' => $s ? (int) $s->target_unit : 0, 'nilai' => $s ? (float) $s->target_nilai : 0);
        }
        $this->json(array('status' => true, 'periode' => $p, 'data' => $o));
    }

    public function target_simpan()
    {
        $this->wajib('edit');
        $ok = $this->mkd->target_simpan((string) $this->input->post('periode'), (array) $this->input->post('nama'), (array) $this->input->post('unit'),
            (array) $this->input->post('nilai'), (string) $this->session->userdata('full_name'));
        $this->json($ok ? array('status' => true, 'pesan' => 'Target disimpan.') : array('status' => false, 'pesan' => $this->mkd->error));
    }
}
