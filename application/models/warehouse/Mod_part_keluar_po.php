<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Mod_part_keluar_po extends CI_Model
{

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    function get_po()
    {
        $this->db->select('a.*,b.*');
        $this->db->from('tbl_wh_po as a');
        $this->db->join('tbl_wh_supplier as b', 'b.id_supplier=a.supplier', 'left');
        //$this->db->where('status', 'N');
        $data = $this->db->get();

        return $data->result();
    }
    function get_sup()
    {
        $this->db->select('*');
        $this->db->from('tbl_wh_supplier');
        //$this->db->where('status', 'N');
        $data = $this->db->get();

        return $data->result();
    }
    function get_kota()
    {
        $this->db->select('*');
        $this->db->from('tbl_kota');
        //$this->db->where('status', 'N');
        $data = $this->db->get();

        return $data->result();
    }
    function select_part()
    {
        $sql    = "SELECT a.*,b.stok_jkt,b.stok_cbt,b.stok_sby,c.*,d.satuan 
        FROM tbl_af_estimasi_penawaran AS a 
        LEFT JOIN tbl_wh_barang AS b ON a.no_part=b.no_part
        LEFT JOIN tbl_wh_po AS c ON a.id_po=c.id_po
        LEFT JOIN tbl_wh_satuan AS d ON d.id_satuan=b.satuan
        WHERE a.wo_no = '" . $this->db->escape_str((string) $wo_na) . "'";
        $data = $this->db->query($sql);


        return $data->result();
    }
    function select_po()
    {
        //$tgl   = explode('-', $tgl_po);
        //$tglnya = $tgl[2] . "-" . $tgl[1] . "-" . $tgl[0] . "";
        $sql = "SELECT a.*,c.kode_cus,c.nama_cus
        FROM tbl_wh_po_masuk AS a
        LEFT JOIN tbl_wh_detail_po_masuk AS b ON b.id_po_masuk=a.id_po_masuk
        LEFT JOIN (SELECT id_cus AS id_customer, kode_cus, nama_cus, alamat, kota, no_tlp, tlp_person FROM tbl_customer) AS c ON c.kode_cus=a.customer
        WHERE a.status_po ='N' OR a.status_po ='P' GROUP BY a.id_po_masuk";
        $data = $this->db->query($sql);
        return $data->result();
    }
    function cari_barang($no_po)
    {
        $sql    = "SELECT a.*, b.nama_part AS nama_barang, b.satuan AS satuan_barang, b.stok_jkt, b.stok_cbt, b.stok_sby,
                    IF(a.status = 'P', a.sisa, a.jumlah) AS sisa_kirim
        FROM tbl_wh_detail_po_masuk AS a 
        LEFT JOIN tbl_wh_barang AS b ON b.no_part=a.no_part
        WHERE a.id_po_masuk ='" . $this->db->escape_str((string) $no_po) . "' AND a.status !='Y'
        ORDER BY a.id_detail ASC";
        $data = $this->db->query($sql);
        return $data->result();
    }
    /** detail yang sudah dikeluarkan pada satu surat jalan */
    function detail_keluar($kode_keluar)
    {
        $sql = "SELECT a.*, b.stok_jkt, b.stok_cbt, b.stok_sby, b.satuan
            FROM tbl_wh_detail_part_keluar_po a LEFT JOIN tbl_wh_barang b ON b.no_part = a.no_part
            WHERE a.kode_keluar = " . $this->db->escape((string) $kode_keluar) . " ORDER BY a.id ASC";
        return $this->db->query($sql)->result();
    }
    /** kode transaksi keluar PO: mm/yy/0001 */
    function kode_baru($tgl)
    {
        $t = strtotime($tgl) ?: time();
        $aw = date('m', $t) . '/' . date('y', $t) . '/';
        $max = 0;
        foreach ($this->db->select('kode_keluar')->like('kode_keluar', $aw, 'after')->get('tbl_wh_part_keluar_po')->result() as $r)
            if (preg_match('/(\d+)$/', $r->kode_keluar, $m) && (int) $m[1] > $max) $max = (int) $m[1];
        return $aw . sprintf('%04d', $max + 1);
    }
    function select_part_nopo()
    {
        $sql    = "SELECT * FROM tbl_wh_barang";
        $data = $this->db->query($sql);


        return $data->result();
    }
    function select_nopo($tgl_po)
    {
        $tgl   = explode('-', $tgl_po);
        $tglnya = $tgl[2] . "-" . $tgl[1] . "-" . $tgl[0] . "";
        //$this->db->where('tgl_po',$tglnya);
        //return $this->db->get('tbl_wh_po')->row();

        $sql    = "SELECT kode_po FROM tbl_wh_po WHERE tgl_po='" . $this->db->escape_str((string) $tglnya) . "'";
        $data   = $this->db->query($sql);


        return $data->result();
    }
    function get_part($id)
    {
        $sql    = "SELECT * FROM tbl_wh_barang 
        WHERE no_part='" . $this->db->escape_str((string) $id) . "'";
        $data = $this->db->query($sql);
        return $data->result();
    }
    public function select_detail($id)
    {

        $this->db->select('a.*,b.*', FALSE);
        $this->db->from('tbl_wh_detail_part_masuk as a');
        $this->db->join('tbl_wh_barang as b', 'b.no_part=a.no_part', 'left');
        $this->db->where('a.id_masuk', $id);
        $query_result = $this->db->get();
        return $data = $query_result->result();
    }

    /**
     * Simpan pengeluaran barang PO. $item = [[id_detail, qty], ...]
     * Mengembalikan true atau array pesan error.
     */
    public function simpan_keluar(array $hd, array $item)
    {
        $this->load->library('gudang');
        $err = array();
        $po = $this->db->get_where('tbl_wh_po_masuk', array('id_po_masuk' => $hd['id_po_masuk']), 1)->row();
        if ( ! $po) return array('PO masuk tidak ditemukan. Pilih No PO dari daftar.');
        $rows = array();
        foreach ($this->db->get_where('tbl_wh_detail_po_masuk', array('id_po_masuk' => $hd['id_po_masuk']))->result() as $r) $rows[(int) $r->id_detail] = $r;
        $pakai = array(); $perPart = array();
        foreach ($item as $it) {
            $r = $rows[(int) $it[0]] ?? null;
            $q = (float) $it[1];
            if ( ! $r || $q <= 0) continue;
            $sisa = $r->status === 'P' ? (float) $r->sisa : (float) $r->jumlah;
            if ($r->status === 'Y') { $err[] = $r->no_part . ' sudah dikirim penuh'; continue; }
            if ($q > $sisa) { $err[] = $r->no_part . ' qty keluar ' . ($q + 0) . ' melebihi sisa PO ' . ($sisa + 0); continue; }
            $pakai[] = array($r, $q, $sisa);
            $np = trim($r->no_part);
            $perPart[$np] = ($perPart[$np] ?? 0) + $q;
        }
        if ( ! $pakai && ! $err) $err[] = 'Isi qty keluar minimal satu part.';
        if ( ! $err) { $s = $this->gudang->cek_stok($perPart); if ($s) $err[] = 'Stok tidak cukup: ' . implode('; ', $s); }
        if ($err) return $err;

        $lok = $this->session->userdata('lokasi');
        $this->db->trans_start();
        $head = array(
            'kode_keluar' => $hd['kode_keluar'], 'id_po_masuk' => $po->id_po_masuk, 'kode_po' => $po->kode_po,
            'tgl_po' => $po->tgl_po, 'kode_cus' => $hd['kode_cus'] !== '' ? $hd['kode_cus'] : $po->customer, 'nama_cus' => $hd['nama_cus'],
            'no_sj' => $hd['no_sj'], 'lokasi' => $lok, 'keterangan' => $hd['keterangan'], 'pengguna' => $this->session->userdata('full_name'));
        foreach (array('tgl_keluar', 'no_po_cus', 'alamat', 'kirim_via', 'kontak', 'telp') as $k)
            if ($this->db->field_exists($k, 'tbl_wh_part_keluar_po')) $head[$k] = $hd[$k];
        $this->db->insert('tbl_wh_part_keluar_po', $head);
        foreach ($pakai as $x) {
            list($r, $q, $sisa) = $x;
            $this->db->insert('tbl_wh_detail_part_keluar_po', array(
                'id_po_masuk' => $po->id_po_masuk, 'kode_keluar' => $hd['kode_keluar'], 'no_part' => $r->no_part, 'nama_part' => $r->nama_part,
                'jumlah' => $q, 'harga' => $r->harga, 'total_harga' => round((float) $r->harga * $q), 'lokasi' => $lok, 'tgl_keluar' => $hd['tgl_keluar']));
            $baru = $sisa - $q;
            $this->db->where('id_detail', $r->id_detail)->update('tbl_wh_detail_po_masuk', array(
                'sisa' => $baru, 'jml_masuk' => (float) $r->jml_masuk + $q, 'status' => $baru <= 0 ? 'Y' : 'P'));
        }
        $this->gudang->kurangi_stok($perPart);
        $belum = $this->db->where('id_po_masuk', $po->id_po_masuk)->where('status !=', 'Y')->count_all_results('tbl_wh_detail_po_masuk');
        $this->db->where('id_po_masuk', $po->id_po_masuk)->update('tbl_wh_po_masuk', array('status_po' => $belum ? 'P' : 'Y'));
        $this->db->trans_complete();
        return $this->db->trans_status() === false ? array('Gagal menyimpan ke database, coba lagi.') : true;
    }
    /** header + detail untuk cetak; $id = kode_keluar (baru) atau id_po_masuk (data lama) */
    private function kunci($id)
    {
        return $this->db->where('kode_keluar', $id)->count_all_results('tbl_wh_part_keluar_po') > 0 ? 'kode_keluar' : 'id_po_masuk';
    }
    function select_by_id($id)
    {
        $kunci = $this->kunci($id);
        $this->db->select('a.*,b.*,c.*,d.kode_pesan,d.tgl_po', FALSE);
        $this->db->from('tbl_wh_part_keluar_po as a');
        $this->db->join('tbl_wh_detail_part_keluar_po as b', 'b.kode_keluar=a.kode_keluar', 'left');
        $this->db->join('(SELECT id_cus AS id_customer, kode_cus, nama_cus, alamat, kota, no_tlp, tlp_person FROM tbl_customer) AS c', 'c.kode_cus=a.kode_cus', 'left', FALSE);
        $this->db->join('tbl_wh_po_masuk as d', 'd.id_po_masuk=a.id_po_masuk', 'left');
        $this->db->where('a.' . $kunci, $id);
        $query_result = $this->db->get();
        return $data = $query_result->result();
    }
    function select_detail_cetak($id)
    {
        $kunci = $this->kunci($id);
        $this->db->select('a.*,b.*,c.satuan AS nama_satuan', FALSE);
        $this->db->from('tbl_wh_detail_part_keluar_po as a');
        $this->db->join('tbl_wh_barang as b', 'b.no_part=a.no_part', 'left');
        $this->db->join('tbl_wh_satuan as c', 'c.id_satuan=b.satuan', 'left');
        $this->db->where('a.' . $kunci, $id);
        $this->db->order_by('a.id', 'ASC');

        $query_result = $this->db->get();
        return $data = $query_result->result();
    }
    public function deleteDetail($id)
    {
        $sql = "DELETE FROM tbl_wh_detail_part_masuk WHERE id='" . $this->db->escape_str((string) $id) . "'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }
    public function deletepartDetail($id, $sisa)
    {
        $sql = "UPDATE tbl_wh_detail_po SET sisa='" . $this->db->escape_str((string) $sisa) . "', status='P' WHERE id_detail='" . $this->db->escape_str((string) $id) . "'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }

    function update_part($id, $jumlah, $jml_keluar, $hrg_part)
    {
        $jml = str_replace(" ", "", $jml_keluar);
        $sisa = $jumlah - $jml_keluar;
        $total_harga = $hrg_part * $jml;
        if ($sisa == 0) {
            $sql_update = "UPDATE tbl_wh_detail_po_masuk SET jumlah = '".$this->db->escape_str((string) $jml)."', sisa = '".$this->db->escape_str((string) $sisa)."', jml_masuk ='".$this->db->escape_str((string) $jml)."', total_harga = '".$this->db->escape_str((string) $total_harga)."' WHERE id_detail ='".$this->db->escape_str((string) $id)."'";
            $this->db->query($sql_update);
        } else {
            $sql_update = "UPDATE tbl_wh_detail_po_masuk SET jumlah = '".$this->db->escape_str((string) $jml)."', sisa = '".$this->db->escape_str((string) $sisa)."', jml_masuk ='".$this->db->escape_str((string) $jml)."', total_harga = '".$this->db->escape_str((string) $total_harga)."' WHERE id_detail ='".$this->db->escape_str((string) $id)."'";
            $this->db->query($sql_update);
        }
        return $this->db->affected_rows();
        //return $data->row();
    }
}
