<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Diskon khusus customer (menu After Sales).
 * Berlaku untuk jasa, sparepart, atau keduanya dalam periode tertentu; dipakai di estimasi service (WO)
 * dan estimasi penawaran gudang bila opsi "Diskon customer" diaktifkan pada transaksi.
 */
class DiskonCustomer extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('diskon');
    }

    /** gabungan customer service (tbl_customer) & gudang (tbl_wh_customer), unik per kode */
    private function customers()
    {
        $o = array();
        foreach (array('tbl_customer', 'tbl_wh_customer') as $t) {
            if ( ! $this->db->table_exists($t)) continue;
            $sel = 'kode_cus, nama_cus, alamat, kota, no_tlp, tlp_person';
            foreach ($this->db->select($sel)->order_by('nama_cus')->get($t)->result() as $r) {
                $k = trim($r->kode_cus) !== '' ? trim($r->kode_cus) : strtoupper(trim($r->nama_cus));
                if ( ! isset($o[$k])) $o[$k] = $r;
            }
        }
        uasort($o, function ($a, $b) { return strcasecmp($a->nama_cus, $b->nama_cus); });
        return array_values($o);
    }

    private static function status($r, $hari)
    {
        if ($r->aktif !== 'Y') return array('Nonaktif', 'secondary');
        if ($r->tgl_selesai < $hari) return array('Berakhir', 'light border');
        if ($r->tgl_mulai > $hari) return array('Terjadwal', 'info');
        return array('Aktif', 'success');
    }

    private static function kunci($kode, $nama) { return trim((string) $kode) !== '' ? trim((string) $kode) : strtoupper(trim((string) $nama)); }

    /** pemakaian diskon customer: jumlah WO & total potongan per customer */
    private function pemakaian()
    {
        $o = array();
        if ($this->db->field_exists('disc_cus', 'tbl_after_sales')) {
            foreach ($this->db->select('a.customer, COUNT(DISTINCT a.wo_no) AS n, COALESCE(SUM(d.total_diskon), 0) AS pot', false)->from('tbl_after_sales a')
                ->join('tbl_af_detail_estimasi_penawaran d', "d.wo_no = a.wo_no AND d.diskon_sumber LIKE 'CUS%'", 'left')
                ->where('a.disc_cus', 'Y')->group_by('a.customer')->get()->result() as $r) $o[trim($r->customer)] = $r;
        }
        return $o;
    }

    /** satu baris per customer: diskon yang berlaku (aktif > terjadwal > terakhir) + jumlah riwayat */
    private function per_customer(array $rows, $hari)
    {
        $g = array();
        foreach ($rows as $r) {
            $k = self::kunci($r->kode_cus, $r->nama_cus);
            $r->st = self::status($r, $hari);
            if ( ! isset($g[$k])) $g[$k] = (object) array('kode' => $r->kode_cus, 'nama' => $r->nama_cus, 'cur' => null, 'n' => 0);
            $g[$k]->n++;
            $rank = array('Aktif' => 4, 'Terjadwal' => 3, 'Berakhir' => 2, 'Nonaktif' => 1);
            $c = $g[$k]->cur;
            if ( ! $c || $rank[$r->st[0]] > $rank[$c->st[0]] || ($rank[$r->st[0]] === $rank[$c->st[0]] && $r->tgl_selesai > $c->tgl_selesai)) $g[$k]->cur = $r;
        }
        uasort($g, function ($a, $b) { return strcasecmp($a->nama, $b->nama); });
        return $g;
    }

    public function index()
    {
        $hari = date('Y-m-d');
        $rows = $this->db->order_by('tgl_selesai', 'DESC')->get('tbl_disc_customer')->result();
        $grup = $this->per_customer($rows, $hari);
        $pakai = $this->pemakaian();
        $k = array('aktif' => 0, 'terjadwal' => 0, 'segera' => 0, 'potongan' => 0);
        foreach ($grup as $kk => $g) {
            $st = $g->cur->st[0];
            if ($st === 'Aktif') { $k['aktif']++; if ((strtotime($g->cur->tgl_selesai) - strtotime($hari)) / 86400 <= 14) $k['segera']++; }
            if ($st === 'Terjadwal') $k['terjadwal']++;
            $g->pakai = $pakai[trim($g->kode)] ?? null; if ($g->pakai) $k['potongan'] += (float) $g->pakai->pot;
        }
        $cus = $this->customers();
        foreach ($cus as $c) { $kk = self::kunci($c->kode_cus, $c->nama_cus); $c->disc = isset($grup[$kk]) ? $grup[$kk]->cur : null; }
        $this->template->load('layoutbackend', 'service/diskon_customer', array(
            'page' => 'Diskon Customer', 'judul' => 'After Sales', 'grup' => $grup, 'kpi' => $k, 'hari' => $hari,
            'cus' => $cus, 'akses' => $this->hak_akses(),
        ));
    }

    /** riwayat diskon & pemakaian satu customer (JSON) */
    public function riwayat()
    {
        $kode = trim((string) $this->input->get('kode')); $nama = trim((string) $this->input->get('nama'));
        $hari = date('Y-m-d');
        $this->db->from('tbl_disc_customer');
        if ($kode !== '') $this->db->where('kode_cus', $kode); else $this->db->where('UPPER(TRIM(nama_cus))', strtoupper($nama));
        $rows = $this->db->order_by('tgl_mulai', 'DESC')->get()->result();
        foreach ($rows as $r) { $r->st = self::status($r, $hari); $r->periode = date('d/m/Y', strtotime($r->tgl_mulai)) . ' – ' . date('d/m/Y', strtotime($r->tgl_selesai)); }
        $wo = array();
        if ($kode !== '' && $this->db->field_exists('disc_cus', 'tbl_after_sales'))
            $wo = $this->db->select("a.wo_no, a.date_open_wo, a.no_pol, COALESCE(SUM(d.total_diskon), 0) AS pot", false)->from('tbl_after_sales a')
                ->join('tbl_af_detail_estimasi_penawaran d', "d.wo_no = a.wo_no AND d.diskon_sumber LIKE 'CUS%'", 'left')
                ->where('a.customer', $kode)->where('a.disc_cus', 'Y')->group_by('a.wo_no')->order_by('a.date_open_wo', 'DESC')->limit(50)->get()->result();
        $this->json(array('status' => true, 'diskon' => $rows, 'wo' => $wo));
    }

    /** ekspor daftar diskon (Excel) */
    public function excel()
    {
        $hari = date('Y-m-d');
        $x = array(array('Kode customer', 'Nama customer', 'Berlaku', 'Diskon jasa %', 'Diskon part %', 'Mulai', 'Selesai', 'Status', 'Keterangan', 'Dibuat oleh'));
        $BL = array('J' => 'Jasa', 'P' => 'Sparepart', 'JP' => 'Jasa & sparepart');
        foreach ($this->db->order_by('nama_cus')->order_by('tgl_mulai', 'DESC')->get('tbl_disc_customer')->result() as $r)
            $x[] = array($r->kode_cus, $r->nama_cus, $BL[$r->berlaku] ?? $r->berlaku, (float) $r->disc_jasa, (float) $r->disc_part, $r->tgl_mulai, $r->tgl_selesai, self::status($r, $hari)[0], $r->keterangan, $r->dibuat_oleh);
        $this->load->library('xlsx');
        $bin = $this->xlsx->tulis($x, 'Diskon Customer', array(14, 34, 16, 12, 12, 12, 12, 11, 34, 18));
        if ($bin === false) show_error($this->xlsx->error);
        $this->output->set_content_type('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->set_header('Content-Disposition: attachment; filename="Diskon_Customer_' . date('Ymd') . '.xlsx"')->set_output($bin);
    }

    public function simpan()
    {
        $id = (int) $this->input->post('id');
        $this->wajib($id ? 'edit' : 'add');
        $p = function ($k) { return trim((string) $this->input->post($k)); };
        $cus = explode('|', $p('customer'), 2);
        $kode = trim($cus[0]); $nama = trim($cus[1] ?? '');
        $berlaku = in_array($p('berlaku'), array('J', 'P', 'JP'), true) ? $p('berlaku') : 'JP';
        $dj = $berlaku === 'P' ? 0 : (float) str_replace(',', '.', $p('disc_jasa'));
        $dp = $berlaku === 'J' ? 0 : (float) str_replace(',', '.', $p('disc_part'));
        $m = tgl_sql($p('tgl_mulai')); $s = tgl_sql($p('tgl_selesai'));
        $err = array();
        if ($kode === '' && $nama === '') $err[] = 'Customer wajib dipilih.';
        if ( ! $m || ! $s) $err[] = 'Periode mulai & selesai wajib diisi.';
        elseif ($s < $m) $err[] = 'Tanggal selesai harus sesudah tanggal mulai.';
        foreach (array('jasa' => $dj, 'sparepart' => $dp) as $n => $v) if ($v < 0 || $v > 100) $err[] = 'Diskon ' . $n . ' harus 0 – 100%.';
        if ($dj <= 0 && $dp <= 0) $err[] = 'Isi persentase diskon jasa dan/atau sparepart.';
        if ( ! $err && $p('aktif') !== 'N') {
            $bentrok = $this->db->where('aktif', 'Y')->where('id <>', $id)->where('kode_cus', $kode)->where('tgl_mulai <=', $s)->where('tgl_selesai >=', $m)->get('tbl_disc_customer')->row();
            if ($bentrok) $err[] = 'Periode bertabrakan dengan diskon aktif lain untuk customer ini (' . date('d/m/Y', strtotime($bentrok->tgl_mulai)) . ' – ' . date('d/m/Y', strtotime($bentrok->tgl_selesai)) . '). Ubah / nonaktifkan yang lama.';
        }
        if ($err) $this->json(array('status' => false, 'pesan' => implode(' ', $err)));
        $row = array('kode_cus' => $kode, 'nama_cus' => $nama, 'berlaku' => $berlaku, 'disc_jasa' => $dj, 'disc_part' => $dp,
            'tgl_mulai' => $m, 'tgl_selesai' => $s, 'keterangan' => mb_substr($p('keterangan'), 0, 250), 'aktif' => $p('aktif') === 'N' ? 'N' : 'Y', 'diubah_pada' => date('Y-m-d H:i:s'));
        if ($id) {
            $this->db->where('id', $id)->update('tbl_disc_customer', $row);
        } else {
            $this->db->insert('tbl_disc_customer', $row + array('dibuat_oleh' => (string) $this->session->userdata('full_name'), 'dibuat_pada' => date('Y-m-d H:i:s')));
        }
        $this->json(array('status' => true, 'pesan' => 'Diskon customer tersimpan.'));
    }

    public function get($id = 0)
    {
        $r = $this->db->get_where('tbl_disc_customer', array('id' => (int) $id))->row();
        $this->json($r ? array('status' => true, 'data' => $r) : array('status' => false, 'pesan' => 'Data tidak ditemukan'));
    }

    public function hapus()
    {
        $this->wajib('delete');
        $this->db->where('id', (int) $this->input->post('id'))->delete('tbl_disc_customer');
        $this->json(array('status' => $this->db->affected_rows() > 0, 'pesan' => 'Data dihapus.'));
    }

    public function aktif()
    {
        $this->wajib('edit');
        $id = (int) $this->input->post('id');
        $r = $this->db->get_where('tbl_disc_customer', array('id' => $id))->row();
        if ( ! $r) $this->json(array('status' => false, 'pesan' => 'Data tidak ditemukan'));
        $this->db->where('id', $id)->update('tbl_disc_customer', array('aktif' => $r->aktif === 'Y' ? 'N' : 'Y', 'diubah_pada' => date('Y-m-d H:i:s')));
        $this->json(array('status' => true, 'pesan' => $r->aktif === 'Y' ? 'Diskon dinonaktifkan.' : 'Diskon diaktifkan.'));
    }
}
