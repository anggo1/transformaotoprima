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

    /** master customer tunggal (tbl_customer = customer After Sales) */
    private function customers()
    {
        $o = array();
        foreach (array('tbl_customer') as $t) { // satu sumber: customer After Sales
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
            'cus' => $cus, 'akses' => $this->hak_akses(), 'wilayah' => $this->wilayah_akses(), 'wil_semua' => $this->wilayah_semua(),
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
        $x = array(array('Kode customer', 'Nama customer', 'Berlaku', 'Diskon jasa', 'Tipe jasa', 'Diskon part', 'Tipe part', 'Wilayah', 'Mulai', 'Selesai', 'Status', 'Keterangan', 'Dibuat oleh'));
        $BL = array('J' => 'Jasa', 'P' => 'Sparepart', 'JP' => 'Jasa & sparepart');
        foreach ($this->db->order_by('nama_cus')->order_by('tgl_mulai', 'DESC')->get('tbl_disc_customer')->result() as $r)
            $x[] = array($r->kode_cus, $r->nama_cus, $BL[$r->berlaku] ?? $r->berlaku, (float) $r->disc_jasa, ($r->tipe_jasa ?? 'P') === 'N' ? 'Rp' : '%', (float) $r->disc_part, ($r->tipe_part ?? 'P') === 'N' ? 'Rp' : '%',
                ($r->wilayah ?? '') === '' ? 'Semua' : $r->wilayah, $r->tgl_mulai, $r->tgl_selesai, self::status($r, $hari)[0], $r->keterangan, $r->dibuat_oleh);
        $this->load->library('xlsx');
        $bin = $this->xlsx->tulis($x, 'Diskon Customer', array(14, 34, 16, 12, 8, 12, 8, 12, 12, 12, 11, 34, 18));
        if ($bin === false) show_error($this->xlsx->error);
        $this->output->set_content_type('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->set_header('Content-Disposition: attachment; filename="Diskon_Customer_' . date('Ymd') . '.xlsx"')->set_output($bin);
    }

    /** validasi & simpan satu diskon; mengembalikan pesan error (string) atau '' bila berhasil */
    private function simpan_baris($id, $kode, $nama, $berlaku, $dj, $tj, $dp, $tp, $m, $s, $wil, $ket, $aktif)
    {
        $err = array();
        if ($kode === '' && $nama === '') $err[] = 'Customer wajib dipilih.';
        if ( ! $m || ! $s) $err[] = 'Periode mulai & selesai wajib diisi.';
        elseif ($s < $m) $err[] = 'Tanggal selesai harus sesudah tanggal mulai.';
        foreach (array('jasa' => array($dj, $tj), 'sparepart' => array($dp, $tp)) as $n => $v) {
            if ($v[0] < 0) $err[] = 'Diskon ' . $n . ' tidak boleh negatif.';
            if ($v[1] === 'P' && $v[0] > 100) $err[] = 'Diskon ' . $n . ' persen maksimal 100%.';
        }
        if ($dj <= 0 && $dp <= 0) $err[] = 'Isi diskon jasa dan/atau sparepart (persen atau nominal).';
        if ( ! $err && $aktif) {
            $this->db->where('aktif', 'Y')->where('id <>', $id)->where('kode_cus', $kode)->where('tgl_mulai <=', $s)->where('tgl_selesai >=', $m);
            // diskon "semua wilayah" bertabrakan dengan wilayah mana pun
            if ($wil !== '') $this->db->group_start()->where('wilayah', '')->or_where('wilayah', $wil)->group_end();
            $bentrok = $this->db->get('tbl_disc_customer')->row();
            if ($bentrok) $err[] = 'Periode bertabrakan dengan diskon aktif lain (' . ($bentrok->wilayah === '' ? 'semua wilayah' : $bentrok->wilayah) . ', ' . date('d/m/Y', strtotime($bentrok->tgl_mulai)) . ' – ' . date('d/m/Y', strtotime($bentrok->tgl_selesai)) . '). Ubah / nonaktifkan yang lama.';
        }
        if ($err) return implode(' ', $err);
        $row = array('kode_cus' => $kode, 'nama_cus' => $nama, 'berlaku' => $berlaku, 'disc_jasa' => $dj, 'disc_part' => $dp, 'tipe_jasa' => $tj, 'tipe_part' => $tp, 'wilayah' => $wil,
            'tgl_mulai' => $m, 'tgl_selesai' => $s, 'keterangan' => mb_substr($ket, 0, 250), 'aktif' => $aktif ? 'Y' : 'N', 'diubah_pada' => date('Y-m-d H:i:s'));
        if ($id) $this->db->where('id', $id)->update('tbl_disc_customer', $row);
        else $this->db->insert('tbl_disc_customer', $row + array('dibuat_oleh' => (string) $this->session->userdata('full_name'), 'dibuat_pada' => date('Y-m-d H:i:s')));
        return '';
    }

    /** nilai diskon dari input: "10" / "10%" = persen, "Rp 50.000" atau > 100 = nominal */
    private static function nilai($v, $tipe = null)
    {
        $d = Diskon::parse($v, $tipe);
        return $d ? array((float) $d['v'], $d['t']) : array(0.0, $tipe === 'N' ? 'N' : 'P');
    }

    public function simpan()
    {
        $id = (int) $this->input->post('id');
        $this->wajib($id ? 'edit' : 'add');
        $p = function ($k) { return trim((string) $this->input->post($k)); };
        if ($id) { $lama = $this->db->get_where('tbl_disc_customer', array('id' => $id))->row(); if ($lama) $this->wajib_wilayah($lama->wilayah); }
        $wil = $this->wajib_wilayah($p('wilayah'));
        $cus = explode('|', $p('customer'), 2);
        $berlaku = in_array($p('berlaku'), array('J', 'P', 'JP'), true) ? $p('berlaku') : 'JP';
        list($dj, $tj) = $berlaku === 'P' ? array(0.0, 'P') : self::nilai($p('disc_jasa'), $p('tipe_jasa') === 'N' ? 'N' : 'P');
        list($dp, $tp) = $berlaku === 'J' ? array(0.0, 'P') : self::nilai($p('disc_part'), $p('tipe_part') === 'N' ? 'N' : 'P');
        $err = $this->simpan_baris($id, trim($cus[0]), trim($cus[1] ?? ''), $berlaku, $dj, $tj, $dp, $tp, tgl_sql($p('tgl_mulai')), tgl_sql($p('tgl_selesai')), $wil, $p('keterangan'), $p('aktif') !== 'N');
        $this->json($err === '' ? array('status' => true, 'pesan' => 'Diskon customer tersimpan.') : array('status' => false, 'pesan' => $err));
    }

    /**
     * Impor dari Excel (salin-tempel): Kode/nama customer | Diskon jasa | Diskon part | Mulai | Selesai | Keterangan
     * Diskon "10" / "10%" = persen, "Rp 50.000" / > 100 = nominal per unit. Mulai/selesai kosong = periode default dari form.
     */
    public function impor()
    {
        if ( ! $this->boleh('upload') && ! $this->boleh('add')) $this->wajib('upload');
        $wil = $this->wajib_wilayah($this->input->post('wilayah'));
        $m0 = tgl_sql((string) $this->input->post('tgl_mulai')); $s0 = tgl_sql((string) $this->input->post('tgl_selesai'));
        $cek = $this->input->post('cek') === 'Y';
        $idx = array();
        foreach ($this->customers() as $c) { $idx[strtoupper(trim($c->kode_cus))] = $c; $idx[strtoupper(trim($c->nama_cus))] = $c; }
        $tgl = function ($t, $d) { $t = trim((string) $t); if ($t === '') return $d; if (is_numeric($t)) return date('Y-m-d', ((int) $t - 25569) * 86400); return tgl_sql(str_replace('.', '/', $t)) ?: $d; };
        $hasil = array(); $ok = 0;
        foreach (preg_split('/\r\n|\r|\n/', (string) $this->input->post('data')) as $n => $line) {
            if (trim($line) === '') continue;
            $c = array_map('trim', strpos($line, "\t") !== false ? explode("\t", $line) : str_getcsv($line, ';'));
            if ($n === 0 && ! preg_match('/\d/', ($c[1] ?? '') . ($c[2] ?? ''))) continue; // baris judul
            $cus = $idx[strtoupper($c[0] ?? '')] ?? null;
            list($dj, $tj) = self::nilai($c[1] ?? ''); list($dp, $tp) = self::nilai($c[2] ?? '');
            $berlaku = $dj > 0 && $dp > 0 ? 'JP' : ($dj > 0 ? 'J' : 'P');
            $m = $tgl($c[3] ?? '', $m0); $s = $tgl($c[4] ?? '', $s0);
            $r = array('baris' => $n + 1, 'customer' => $cus ? $cus->nama_cus : ($c[0] ?? ''), 'jasa' => Diskon::label($tj, $dj), 'part' => Diskon::label($tp, $dp),
                'periode' => ($m ? date('d/m/Y', strtotime($m)) : '?') . ' – ' . ($s ? date('d/m/Y', strtotime($s)) : '?'), 'pesan' => '');
            if ( ! $cus) $r['pesan'] = 'Customer tidak ditemukan di master customer.';
            elseif ($cek) {
                $this->db->trans_begin();
                $r['pesan'] = $this->simpan_baris(0, $cus->kode_cus, $cus->nama_cus, $berlaku, $dj, $tj, $dp, $tp, $m, $s, $wil, (string) ($c[5] ?? 'Impor Excel'), true);
                $this->db->trans_rollback();
            } else $r['pesan'] = $this->simpan_baris(0, $cus->kode_cus, $cus->nama_cus, $berlaku, $dj, $tj, $dp, $tp, $m, $s, $wil, (string) ($c[5] ?? 'Impor Excel'), true);
            if ($r['pesan'] === '') $ok++;
            $hasil[] = $r;
        }
        $this->json(array('status' => true, 'ok' => $ok, 'baris' => $hasil, 'pesan' => $cek ? $ok . ' dari ' . count($hasil) . ' baris siap disimpan.' : $ok . ' diskon customer disimpan.'));
    }

    public function get($id = 0)
    {
        $r = $this->db->get_where('tbl_disc_customer', array('id' => (int) $id))->row();
        $this->json($r ? array('status' => true, 'data' => $r) : array('status' => false, 'pesan' => 'Data tidak ditemukan'));
    }

    public function hapus()
    {
        $this->wajib('delete');
        $r = $this->db->get_where('tbl_disc_customer', array('id' => (int) $this->input->post('id')))->row();
        if ($r) $this->wajib_wilayah($r->wilayah ?? '');
        $this->db->where('id', (int) $this->input->post('id'))->delete('tbl_disc_customer');
        $this->json(array('status' => $this->db->affected_rows() > 0, 'pesan' => 'Data dihapus.'));
    }

    public function aktif()
    {
        $this->wajib('edit');
        $id = (int) $this->input->post('id');
        $r = $this->db->get_where('tbl_disc_customer', array('id' => $id))->row();
        if ( ! $r) $this->json(array('status' => false, 'pesan' => 'Data tidak ditemukan'));
        $this->wajib_wilayah($r->wilayah ?? '');
        $this->db->where('id', $id)->update('tbl_disc_customer', array('aktif' => $r->aktif === 'Y' ? 'N' : 'Y', 'diubah_pada' => date('Y-m-d H:i:s')));
        $this->json(array('status' => true, 'pesan' => $r->aktif === 'Y' ? 'Diskon dinonaktifkan.' : 'Diskon diaktifkan.'));
    }
}
