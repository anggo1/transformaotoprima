<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Mod_estimasi_penawaran extends CI_Model
{
    var $table = 'tbl_wh_barang';
    var $column_search = array('a.no_part','a.nama_part','a.satuan');
    var $column_order = array('null','a.no_part','a.nama_part','a.satuan');
    var $order = array('id_part' => 'desc'); // default order 

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }
    private function _get_datatables_query($term = '')
    {

        $this->db->select('a.*');
        $this->db->from('tbl_wh_barang as a');
        $i = 0;

        foreach ($this->column_search as $item) // loop column 
        {
            if ($_POST['search']['value']) // if datatable send POST for search
            {

                if ($i === 0) // first loop
                {
                    $this->db->group_start(); // open bracket. query Where with OR clause better with bracket. because maybe can combine with other WHERE with AND.
                    $this->db->like($item, $_POST['search']['value']);
                } else {
                    $this->db->or_like($item, $_POST['search']['value']);
                }

                if (count($this->column_search) - 1 == $i) //last loop
                    $this->db->group_end(); //close bracket
            }
            $i++;
        }

        if (isset($_POST['order']) && isset($this->column_order[$_POST['order']['0']['column']])) // here order processing
        {
            $this->db->order_by($this->column_order[$_POST['order']['0']['column']], $_POST['order']['0']['dir']);
        } else if (isset($this->order)) {
            $order = $this->order;
            $this->db->order_by(key($order), $order[key($order)]);
        }
    }

    function get_datatables()
    {
        $term = $_REQUEST['search']['value'];
        $this->_get_datatables_query($term);
        if ($_POST['length'] != -1)
            $this->db->limit($_POST['length'], $_POST['start']);
        $query = $this->db->get();
        return $query->result();
    }

    function count_filtered()
    {
        $term = $_REQUEST['search']['value'];
        $this->_get_datatables_query($term);
        $query = $this->db->get();
        return $query->num_rows();
    }

    public function count_all()
    {

        $this->db->from('tbl_wh_barang as a');
        //$this->db->join('tbl_menu as b','a.id_menu=b.id_menu');
        return $this->db->count_all_results();
    }
    function select_part($sup)
    {
        $this->db->select('a.*,b.kategori,c.satuan,d.type AS type_mesin,e.kelompok');
        $this->db->from('tbl_wh_barang as a');
        $this->db->join('tbl_wh_kategori as b', 'b.id_kategori=a.kategori', 'left');
        $this->db->join('tbl_wh_satuan as c', 'c.id_satuan=a.satuan', 'left');
        $this->db->join('tbl_wh_type_mesin as d', 'd.id_type=a.type', 'left');
        $this->db->join('tbl_wh_kelompok as e', 'e.id_kelompok=a.kelompok', 'left');
        $this->db->where('a.supplier', $sup);
        $data = $this->db->get();
        return $data->result();
    }
    function get_part($id)
    {
        $this->db->select('a.*,b.kategori,c.satuan,d.type AS type_mesin,e.kelompok,NULL AS nama_sup,NULL AS kode_cus', FALSE);
        $this->db->from('tbl_wh_barang as a');
        $this->db->join('tbl_wh_kategori as b', 'b.id_kategori=a.kategori', 'left');
        $this->db->join('tbl_wh_satuan as c', 'c.id_satuan=a.satuan', 'left');
        $this->db->join('tbl_wh_type_mesin as d', 'd.id_type=a.type', 'left');
        $this->db->join('tbl_wh_kelompok as e', 'e.id_kelompok=a.kelompok', 'left');
        $this->db->where('a.id_part', $id);
        return $this->db->get()->row();
    }
    public function select_supplier()
    {
        $sql = " SELECT * FROM tbl_wh_supplier";

        $data = $this->db->query($sql);

        return $data->result();
    }
    public function select_customer()
    {
        $sql = "SELECT * FROM (SELECT id_cus AS id_customer, kode_cus, nama_cus, alamat, kota, no_tlp, tlp_person FROM tbl_customer) AS tbl_wh_customer ORDER BY nama_cus";

        $data = $this->db->query($sql);

        return $data->result();
    }
    public function deleteDetail_po($id)
    {
        $sql = "DELETE FROM tbl_wh_detail_estimasi_penawaran WHERE id_detail='" . $this->db->escape_str((string) $id) . "'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }
    public function deleteKeterangan_po($id)
    {
        $sql = "DELETE FROM tbl_wh_detail_estimasi_penawaran_note WHERE id_detail_note='" . $this->db->escape_str((string) $id) . "'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }
    public function insertNote($id)
    {        
        $sql_detil = "INSERT INTO tbl_wh_detail_estimasi_penawaran_note (id_estimasi_penawaran,remark) 
        VALUES ('".$this->db->escape_str((string) $id)."','Masa berlaku 7 hari'), 
        ('".$this->db->escape_str((string) $id)."','Stock sewaktu-waktu dapat berubah sesuai kebijakan'),
        ('".$this->db->escape_str((string) $id)."','Harga dapat berubah sewaktu-waktu'),
        ('".$this->db->escape_str((string) $id)."','Standar LOCO : Panjaitan, Cibitung, Osowilangun'),
        ('".$this->db->escape_str((string) $id)."','Term of Payment Cash Before Delivery'),
        ('".$this->db->escape_str((string) $id)."','Harga Sudah Termasuk Diskon'),
        ('".$this->db->escape_str((string) $id)."','Barga Belum termasuk ongkos kirim'),
        ('".$this->db->escape_str((string) $id)."','Harga Belum termasuk jasa'),
        ('".$this->db->escape_str((string) $id)."','Semua sparepart yang kami tawarkan original Merced...'),
        ('".$this->db->escape_str((string) $id)."','Jika ada sparepart yang Tidak Ready maka Indent'),
        ('".$this->db->escape_str((string) $id)."','Pembayaran harap ditransfer atau Bilyet Giro atas ...')";
        $this->db->query($sql_detil);
        return $this->db->affected_rows();
    }
    /**
     * Tambah part ke penawaran. Harga ditentukan server (bukan dari browser):
     *  READY  : DNP + margin % (Setting margin di halaman Estimasi Penawaran)
     *  INDENT : Price List
     * Price list & DNP disimpan sebagai acuan; diskon dihitung dari harga jual.
     */
    public function insertDetailPo($data)
    {
        $this->load->library('gudang');
        $b = $this->gudang->barang($data['no_part'] ?? '');
        if ( ! $b) return 0;
        // jenis harga (Reguler / VOR / Courier) dari pilihan di header penawaran
        $jenis = Gudang::jenis($data['jenis_harga'] ?? '');
        $hj = $this->gudang->harga_jual($b, null, $jenis);
        $row = array(
            'id_estimasi_penawaran' => (string) $data['id_estimasi_penawaran'],
            'no_part'    => $b->no_part,
            'nama_part'  => $b->nama_part,
            'satuan'     => $b->satuan,
            'harga'      => $hj['harga'],
            'harga_net'  => $hj['harga'],
            'jumlah'     => 1,
            'total_harga'=> $hj['harga'],
            'stok_akhir' => (string) ($hj['stok'] + 0),
            'remark'     => $hj['ket'],
        );
        foreach (array('price_list', 'dnp') as $k)
            if ($this->db->field_exists($k, 'tbl_wh_detail_estimasi_penawaran')) $row[$k] = $hj[$k];
        if ($this->db->field_exists('jenis_harga', 'tbl_wh_detail_estimasi_penawaran')) $row['jenis_harga'] = $hj['jenis'];
        $this->db->insert('tbl_wh_detail_estimasi_penawaran', $row);
        return $this->db->affected_rows();
    }
    /** batas bawah harga net = DNP (bila tersimpan) */
    public function dnp_baris($r)
    {
        if (isset($r->dnp) && (float) $r->dnp > 0) return (float) $r->dnp;
        $this->load->library('gudang');
        $b = $this->gudang->barang($r->no_part);
        $sf = $this->gudang->suffix();
        return ($b && $sf !== '') ? (float) $b->{'hrg_net_' . $sf} : 0;
    }
    /**
     * Ganti jenis harga (Reguler / VOR / Courier) satu baris: DNP & price list dihitung ulang.
     * Harga jual dihitung ulang (READY = DNP + margin, INDENT = Price List) kecuali harganya diubah manual.
     */
    public function ganti_jenis($id, $jenis)
    {
        $this->load->library(array('gudang', 'diskon'));
        $r = $this->db->get_where('tbl_wh_detail_estimasi_penawaran', array('id_detail' => (int) $id))->row();
        if ( ! $r) return 'Baris tidak ditemukan.';
        $b = $this->gudang->barang($r->no_part);
        if ( ! $b) return 'Part ' . $r->no_part . ' tidak ada di master barang.';
        $hj = $this->gudang->harga_jual($b, null, $jenis);
        $set = array();
        if ($this->db->field_exists('jenis_harga', 'tbl_wh_detail_estimasi_penawaran')) $set['jenis_harga'] = $hj['jenis'];
        if ($this->db->field_exists('dnp', 'tbl_wh_detail_estimasi_penawaran')) { $set['dnp'] = $hj['dnp']; $set['price_list'] = $hj['price_list']; }
        if ($set) $this->db->where('id_detail', (int) $id)->update('tbl_wh_detail_estimasi_penawaran', $set);
        if (($r->diskon_sumber ?? '') !== 'MANUAL' && $hj['harga'] > 0) {
            $r = $this->db->get_where('tbl_wh_detail_estimasi_penawaran', array('id_detail' => (int) $id))->row();
            $p = (float) str_replace(',', '.', (string) $r->diskon);
            $list = $p > 0 ? array(array('t' => 'P', 'v' => $p, 'src' => $r->diskon_sumber ?: 'MANUAL')) : array();
            $this->diskon->simpan_baris('tbl_wh_detail_estimasi_penawaran', $r, $hj['harga'], $list, ($r->diskon_sumber ?? '') !== '' ? $r->diskon_sumber : null);
        }
        return $hj['jenis'] === Gudang::jenis($jenis) ? true : 'Diskon ' . Gudang::$JENIS[Gudang::jenis($jenis)] . ' part ' . $r->no_part . ' belum diisi di Material & Sparepart; memakai Reguler.';
    }
    /** ganti jenis harga semua baris penawaran + header */
    public function ganti_jenis_semua($id_est, $jenis)
    {
        $pesan = array();
        foreach ($this->db->select('id_detail')->get_where('tbl_wh_detail_estimasi_penawaran', array('id_estimasi_penawaran' => $id_est))->result() as $r) {
            $x = $this->ganti_jenis($r->id_detail, $jenis);
            if ($x !== true) $pesan[] = $x;
        }
        if ($this->db->field_exists('jenis_harga', 'tbl_wh_estimasi_penawaran'))
            $this->db->where('id_estimasi_penawaran', $id_est)->update('tbl_wh_estimasi_penawaran', array('jenis_harga' => Gudang::jenis($jenis)));
        return $pesan;
    }
    /** ubah Net Price (harga jual per unit) langsung; diskon pada baris ini dihapus, ditandai MANUAL */
    public function update_harga($id, $harga)
    {
        $this->load->library('diskon');
        $r = $this->db->get_where('tbl_wh_detail_estimasi_penawaran', array('id_detail' => (int) $id))->row();
        if ( ! $r) return 'Baris tidak ditemukan.';
        $harga = round((float) $harga);
        $dnp = $this->dnp_baris($r);
        if ($dnp > 0 && $harga < $dnp) return 'Net Price ' . number_format($harga, 0, ',', '.') . ' di bawah DNP ' . number_format($dnp, 0, ',', '.') . '. Harga jual tidak boleh lebih murah dari DNP.';
        $this->diskon->simpan_baris('tbl_wh_detail_estimasi_penawaran', $r, $harga, array(), 'MANUAL');
        return true;
    }
    /** ubah margin (%) di atas DNP: Net Price = DNP x (1 + margin%) */
    public function update_margin($id, $margin)
    {
        $r = $this->db->get_where('tbl_wh_detail_estimasi_penawaran', array('id_detail' => (int) $id))->row();
        if ( ! $r) return 'Baris tidak ditemukan.';
        $dnp = $this->dnp_baris($r);
        if ($dnp <= 0) return 'DNP part ini belum ada. Isi Net Price langsung.';
        if ($margin < 0) return 'Margin tidak boleh minus (harga di bawah DNP).';
        if ($margin > 500) return 'Margin terlalu besar (maks. 500%).';
        return $this->update_harga($id, round($dnp * (1 + $margin / 100)));
    }
    function update_detailDiskon($id, $diskon, $hrg_part)
    {
        // "10" / "10%" = persen, "Rp 50.000" / > 100 = nominal per unit (lihat Diskon::parse)
        $this->load->library('diskon');
        $r = $this->db->get_where('tbl_wh_detail_estimasi_penawaran', array('id_detail' => (int) $id))->row();
        if ( ! $r) return 'Baris tidak ditemukan.';
        $d = Diskon::parse(strip_tags((string) $diskon));
        $net = Diskon::potong((float) $r->harga, $d ? array($d) : array());
        $dnp = $this->dnp_baris($r);
        if ($dnp > 0 && $net < $dnp) return 'Diskon terlalu besar: harga net ' . number_format($net, 0, ',', '.') . ' di bawah DNP ' . number_format($dnp, 0, ',', '.') . '.';
        return $this->diskon->simpan_manual('tbl_wh_detail_estimasi_penawaran', $id, strip_tags((string) $diskon)) === false ? 'Gagal menyimpan diskon.' : true;
    }
    function update_detailPo($id, $jml_part, $hrg_part)
    {
        $jml = (float) str_replace(array(' ', ','), array('', '.'), strip_tags((string) $jml_part));
        $r = $this->db->get_where('tbl_wh_detail_estimasi_penawaran', array('id_detail' => (int) $id))->row();
        if ( ! $r) return 0;
        $net = (float) $r->harga_net > 0 ? (float) $r->harga_net : (float) $r->harga;
        $this->db->where('id_detail', (int) $id)->update('tbl_wh_detail_estimasi_penawaran', array('jumlah' => $jml, 'sisa' => $jml,
            'total_harga' => round($net * $jml), 'total_diskon' => round(((float) $r->harga - $net) * $jml)));
        return $this->db->affected_rows();
    }
    function update_remark($id,$remark)
		{
			$sql_update = "UPDATE tbl_wh_detail_estimasi_penawaran SET remark ='".$this->db->escape_str((string) $remark)."' WHERE id_detail ='".$this->db->escape_str((string) $id)."'"; $this->db->query($sql_update);
		return $this->db->affected_rows();
			//return $data->row();
		}
    function insertRemark($id,$remark)
		{
			$sql_update = "INSERT tbl_wh_detail_estimasi_penawaran_note SET id_estimasi_penawaran = '".$this->db->escape_str((string) $id)."', remark ='".$this->db->escape_str((string) $remark)."'";
            $this->db->query($sql_update);
		return $this->db->affected_rows();
			//return $data->row();
		}
    public function insertDetail($kodePo, $koderef, $data)
    {
        $kodenya = "";
        $koderefnya = "";
        if (empty($data['id_estimasi_penawaran'])) {
            $kodenya = $kodePo;
            $koderefnya = $koderef;
        } else {
            $kodenya = $data['id_estimasi_penawaran'];
            $koderefnya = $data['kode_ref'];
        }
        $total_harga = $data['total_harga'];
        if (!empty($data['diskon'])) {
            $total_harga = $data['total_harga'] - $data['total_diskon'];
        }
        $datenow = date("Y-m-d");
        $sql = "INSERT INTO tbl_wh_detail_estimasi_penawaran SET
            id_detail       ='',
            id_estimasi_penawaran   ='" . $this->db->escape_str((string) $kodenya) . "',
            kode_po         ='" . $this->db->escape_str((string) $koderefnya) . "',
            no_part         ='" . $this->db->escape_str((string) $data['no_part']) . "',
            nama_part       ='" . $this->db->escape_str((string) $data['nama_part']) . "',
            harga_baru           ='" . $this->db->escape_str((string) $data['harga_baru']) . "',
            jumlah          ='" . $this->db->escape_str((string) $data['jumlah']) . "',
            diskon          ='" . $this->db->escape_str((string) $data['diskon']) . "',
            total_diskon    ='" . $this->db->escape_str((string) $data['total_diskon']) . "',
            total_harga     ='".$this->db->escape_str((string) $total_harga)."',
            stok_akhir     ='" . $this->db->escape_str((string) $data['stok_awal']) . "'";
        $this->db->query($sql);

        return $this->db->affected_rows();
    }
    public function select_by_id($id)
    {
        $sql = "SELECT * FROM tbl_wh_estimasi_penawaran 
        LEFT JOIN (SELECT id_cus AS id_customer, kode_cus, nama_cus, alamat, kota, no_tlp, tlp_person FROM tbl_customer) AS tbl_wh_customer ON tbl_wh_customer.kode_cus=tbl_wh_estimasi_penawaran.id_customer
        WHERE id_estimasi_penawaran ='".$this->db->escape_str((string) $id)."'";

        $data = $this->db->query($sql);
        return $data->result();
        //return $data->row();
    }
    public function select_detail($id)
    {
        $ci = get_instance();
                $query = "SELECT sum(total_harga) as total,b.ppn,b.bea_kirim FROM tbl_wh_detail_estimasi_penawaran as a 
                    LEFT JOIN tbl_wh_estimasi_penawaran as b ON b.id_estimasi_penawaran=a.id_estimasi_penawaran
                    WHERE a.id_estimasi_penawaran='".$this->db->escape_str((string) $id)."'";
        $d_data = $ci->db->query($query)->row_array();
        $total       = $d_data['total'];
        $ppn       = $d_data['ppn'];
        if(empty($ppn)){
            $ppn = 0;
        }
        $total_ppn = round((float) $total * (float) str_replace(',', '.', (string) $ppn) / 100);
        $dp = $this->db->field_exists('potongan_dp', 'tbl_wh_estimasi_penawaran')
            ? (float) $this->db->select('potongan_dp')->get_where('tbl_wh_estimasi_penawaran', array('id_estimasi_penawaran' => $id), 1)->row('potongan_dp') : 0;
        $grand_total = (float) $total + $total_ppn - $dp + (float) str_replace(array('.', ','), '', (string) $d_data['bea_kirim']);
        $sql_update = "UPDATE tbl_wh_estimasi_penawaran SET
        t_ppn       ='".$this->db->escape_str((string) $total_ppn)."',
        sub_total   ='".$this->db->escape_str((string) $total)."',
        grand_total ='".$this->db->escape_str((string) $grand_total)."'
        WHERE id_estimasi_penawaran ='".$this->db->escape_str((string) $id)."'";

        $this->db->query($sql_update);

        $sql = "SELECT a.* 
        FROM tbl_wh_detail_estimasi_penawaran AS a
        WHERE a.id_estimasi_penawaran ='".$this->db->escape_str((string) $id)."' ORDER BY a.id_detail ASC";

        $data = $this->db->query($sql);
        return $data->result();
        //return $data->row();
    }
    public function select_keterangan($id)
    {
        $sql = "SELECT * FROM tbl_wh_detail_estimasi_penawaran_note WHERE id_estimasi_penawaran ='".$this->db->escape_str((string) $id)."' ORDER BY id_detail_note ASC";

        $data = $this->db->query($sql);
        return $data->result();
    }
    function updatePo($a, $b, $c, $d)
    {
        $sql = "UPDATE tbl_wh_estimasi_penawaran SET
        t_ppn       ='".$this->db->escape_str((string) $a)."',
        sub_total   ='".$this->db->escape_str((string) $b)."',
        grand_total ='".$this->db->escape_str((string) $c)."'
        WHERE id_estimasi_penawaran ='" . $this->db->escape_str((string) $data['id_estimasi_penawaran']) . "'";

        $this->db->query($sql);

        return $this->db->affected_rows();
    }
}