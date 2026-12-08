<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * v28 - Marketing > Bukti Serah Terima Kendaraan (BAST unit)
 * Satu BAST per penjualan unit: penerima, KM, kelengkapan (checklist), foto serah terima (dikompres), cetak A4.
 * Tanggal BAST otomatis mengisi tanggal serah di Penjualan Unit (dasar tanggal invoice unit).
 */
class BastUnit extends MY_Controller
{
    public static $KELENGKAPAN = array(
        'kunci' => 'Kunci utama', 'kunci2' => 'Kunci cadangan', 'manual' => 'Buku manual & buku service', 'toolkit' => 'Toolkit & dongkrak',
        'ban_serep' => 'Ban serep', 'segitiga' => 'Segitiga pengaman & APAR', 'stnk' => 'STNK', 'bpkb' => 'BPKB', 'faktur' => 'Faktur kendaraan', 'kir' => 'Buku / kartu KIR', 'karoseri' => 'Dokumen karoseri / body',
    );
    public static $STATUS = array('ADA' => 'Diserahkan', 'MENYUSUL' => 'Menyusul', 'TIDAK' => 'Tidak ada');

    public function __construct()
    {
        parent::__construct();
        $this->load->library('akuntansi');
        $this->wajib('view');
        $this->skema();
    }

    private function skema()
    {
        if ($this->db->table_exists('tbl_mk_bast')) return;
        $this->db->query("CREATE TABLE IF NOT EXISTS tbl_mk_bast (
            id int NOT NULL AUTO_INCREMENT, id_penjualan int NOT NULL, no_bast varchar(40) NOT NULL, tanggal datetime NOT NULL,
            penerima varchar(100) NOT NULL DEFAULT '', hubungan varchar(60) NOT NULL DEFAULT '', no_identitas varchar(40) NOT NULL DEFAULT '', telp varchar(30) NOT NULL DEFAULT '',
            km varchar(15) NOT NULL DEFAULT '', bbm varchar(15) NOT NULL DEFAULT '', lokasi_serah varchar(150) NOT NULL DEFAULT '', kelengkapan text NULL, catatan varchar(255) NOT NULL DEFAULT '',
            foto varchar(120) NOT NULL DEFAULT '', diserahkan_oleh varchar(60) NOT NULL DEFAULT '', dibuat_oleh varchar(50) NOT NULL DEFAULT '', dibuat_pada datetime NULL DEFAULT NULL,
            PRIMARY KEY (id), UNIQUE KEY uk_bast_pj (id_penjualan), UNIQUE KEY uk_bast_no (no_bast)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }

    private function nomor($tgl)
    {
        $this->load->library('gudang');
        $t = strtotime($tgl) ?: time();
        $aw = 'BAST/TOP/' . $this->gudang->kode_lokasi() . '/' . date('m', $t) . '/' . date('y', $t) . '/';
        $max = 0;
        foreach ($this->db->select('no_bast')->like('no_bast', $aw, 'after')->get('tbl_mk_bast')->result() as $r)
            if (preg_match('/^(\d+)/', substr($r->no_bast, strlen($aw)), $m) && (int) $m[1] > $max) $max = (int) $m[1];
        return $aw . sprintf('%04d', $max + 1);
    }

    public function index()
    {
        $q = trim((string) $this->input->get('q')); $st = (string) $this->input->get('status');
        $this->db->select('p.id, p.no_spk, p.tgl_spk, p.nama_konsumen, p.tipe_kendaraan, p.no_rangka, p.no_mesin, p.warna, p.tgl_serah, p.nama_sales, p.cara_bayar, p.leasing, b.id id_bast, b.no_bast, b.tanggal tgl_bast, b.penerima, b.foto', false)
            ->from('tbl_mk_penjualan p')->join('tbl_mk_bast b', 'b.id_penjualan = p.id', 'left')->where('p.status', 'AKTIF');
        if ($q !== '') $this->db->group_start()->like('p.no_spk', $q)->or_like('p.nama_konsumen', $q)->or_like('p.no_rangka', $q)->or_like('b.no_bast', $q)->group_end();
        if ($st === 'belum') $this->db->where('b.id IS NULL', null, false); elseif ($st === 'sudah') $this->db->where('b.id IS NOT NULL', null, false);
        $rows = $this->db->order_by('b.id IS NULL', 'DESC', false)->order_by('p.tgl_spk', 'DESC')->limit(500)->get()->result();
        $this->template->load('layoutbackend', 'marketing/bast_unit', array('page' => 'Serah Terima Kendaraan', 'judul' => 'BAST Unit', 'rows' => $rows,
            'f' => array('q' => $q, 'status' => $st), 'boleh' => array('add' => $this->boleh('add'), 'delete' => $this->boleh('delete'))));
    }

    public function form($idPj = 0)
    {
        $this->wajib('add');
        $p = $this->db->get_where('tbl_mk_penjualan', array('id' => (int) $idPj))->row();
        if ( ! $p) show_404();
        $b = $this->db->get_where('tbl_mk_bast', array('id_penjualan' => $p->id))->row();
        $this->load->view('marketing/bast_unit_form', array('p' => $p, 'b' => $b, 'K' => self::$KELENGKAPAN, 'S' => self::$STATUS, 'isi' => $b ? (json_decode((string) $b->kelengkapan, true) ?: array()) : array()));
    }

    public function simpan()
    {
        $this->wajib('add');
        $in = $this->input->post();
        $p = $this->db->get_where('tbl_mk_penjualan', array('id' => (int) ($in['id_penjualan'] ?? 0)))->row();
        if ( ! $p) $this->json(array('status' => false, 'pesan' => 'Penjualan tidak ditemukan.'));
        $tgl = tgl_sql($in['tanggal'] ?? '') ?: date('Y-m-d');
        $jam = preg_match('/^\d{2}:\d{2}$/', (string) ($in['jam'] ?? '')) ? $in['jam'] : date('H:i');
        if (trim((string) ($in['penerima'] ?? '')) === '') $this->json(array('status' => false, 'pesan' => 'Nama penerima wajib diisi.'));
        $kel = array();
        foreach (self::$KELENGKAPAN as $k => $v) $kel[$k] = isset(self::$STATUS[$in['kel'][$k] ?? '']) ? $in['kel'][$k] : 'ADA';
        $g = function ($k, $n) use ($in) { return mb_substr(trim((string) ($in[$k] ?? '')), 0, $n); };
        $row = array('tanggal' => $tgl . ' ' . $jam . ':00', 'penerima' => $g('penerima', 100), 'hubungan' => $g('hubungan', 60), 'no_identitas' => $g('no_identitas', 40), 'telp' => $g('telp', 30),
            'km' => $g('km', 15), 'bbm' => $g('bbm', 15), 'lokasi_serah' => $g('lokasi_serah', 150), 'kelengkapan' => json_encode($kel), 'catatan' => $g('catatan', 255), 'diserahkan_oleh' => $g('diserahkan_oleh', 60));
        // foto serah terima (opsional), dikompres seperti berkas invoice
        if ( ! empty($_FILES['foto']['tmp_name']) && is_uploaded_file($_FILES['foto']['tmp_name'])) {
            $this->load->model('accounting/Mod_invoice', 'inv');
            $mime = mime_content_type($_FILES['foto']['tmp_name']);
            if ( ! in_array($mime, array('image/jpeg', 'image/png', 'image/webp'), true)) $this->json(array('status' => false, 'pesan' => 'Foto harus JPG / PNG.'));
            $dir = Mod_invoice::folder(); $nama = 'bast_' . $p->id . '_' . date('YmdHis') . '.jpg';
            if ( ! Mod_invoice::kompres($_FILES['foto']['tmp_name'], $dir . $nama, $mime)) move_uploaded_file($_FILES['foto']['tmp_name'], $dir . $nama);
            $row['foto'] = $nama;
        }
        $b = $this->db->get_where('tbl_mk_bast', array('id_penjualan' => $p->id))->row();
        if ($b) $this->db->where('id', $b->id)->update('tbl_mk_bast', $row);
        else { $this->db->insert('tbl_mk_bast', $row + array('id_penjualan' => $p->id, 'no_bast' => $this->nomor($tgl), 'dibuat_oleh' => (string) $this->session->userdata('full_name'), 'dibuat_pada' => date('Y-m-d H:i:s'))); $b = (object) array('id' => $this->db->insert_id()); }
        // tanggal serah di Penjualan Unit = tanggal BAST (dasar tanggal invoice unit)
        if ( ! $p->tgl_serah || $p->tgl_serah !== $tgl) $this->db->where('id', $p->id)->where('id_faktur IS NULL', null, false)->update('tbl_mk_penjualan', array('tgl_serah' => $tgl));
        $this->json(array('status' => true, 'pesan' => 'BAST tersimpan.', 'cetak' => site_url('BastUnit/cetak/' . $p->id)));
    }

    public function cetak($idPj = 0)
    {
        $p = $this->db->get_where('tbl_mk_penjualan', array('id' => (int) $idPj))->row();
        $b = $p ? $this->db->get_where('tbl_mk_bast', array('id_penjualan' => $p->id))->row() : null;
        if ( ! $b) show_error('BAST belum dibuat.', 404);
        $this->load->model('service/Mod_lapservice');
        $cus = $p->kode_cus !== '' ? $this->db->get_where('tbl_customer', array('kode_cus' => $p->kode_cus))->row() : null;
        $this->load->view('marketing/bast_unit_cetak', array('p' => $p, 'b' => $b, 'cus' => $cus, 'K' => self::$KELENGKAPAN, 'S' => self::$STATUS,
            'isi' => json_decode((string) $b->kelengkapan, true) ?: array(), 'apl' => $this->Mod_lapservice->kop()));
    }

    public function foto($idPj = 0)
    {
        $b = $this->db->get_where('tbl_mk_bast', array('id_penjualan' => (int) $idPj))->row();
        $this->load->model('accounting/Mod_invoice', 'inv');
        $f = $b && $b->foto !== '' ? Mod_invoice::folder() . basename($b->foto) : '';
        if ($f === '' || ! is_file($f)) show_404();
        header('Content-Type: image/jpeg'); header('Content-Length: ' . filesize($f)); readfile($f); exit;
    }
}
