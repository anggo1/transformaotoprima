<?php
defined('BASEPATH') or exit('No direct script access allowed');

/** XENTRY Operation Time: kode operasi, durasi & tarif per jam per jenis bayar (Cash / Internal / Warranty / Goodwill). */
class Mod_operation_time extends CI_Model
{
    var $table = 'tbl_after_sales_operation_time';
    var $column_search = array('code', 'duration', 'im', 'description');
    var $column_order = array(null, 'code', 'duration', 'im', 'description', 'price', 'price_internal', 'price_warranty', 'price_goodwill');
    var $order = array('code' => 'asc');

    /** kolom Excel impor / template: [judul, field] */
    public static $KOLOM = array(
        array('id', 'id_x'), array('code', 'code'), array('duration', 'duration'), array('im', 'im'), array('description', 'description'),
        array('cash', 'price'), array('internal', 'price_internal'), array('warranty', 'price_warranty'), array('goodwill', 'price_goodwill'),
    );

    public $error = '';

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->library('diskon'); // memastikan kolom tarif baru tersedia
    }

    private function _get_datatables_query()
    {
        $this->db->select('id_x,code,duration,im,description,price,price_internal,price_warranty,price_goodwill');
        $this->db->from($this->table);
        $cari = isset($_POST['search']['value']) ? trim((string) $_POST['search']['value']) : '';
        if ($cari !== '') {
            $this->db->group_start();
            foreach ($this->column_search as $i => $item) $i === 0 ? $this->db->like($item, $cari) : $this->db->or_like($item, $cari);
            $this->db->group_end();
        }
        $col = isset($_POST['order'][0]['column']) ? (int) $_POST['order'][0]['column'] : -1;
        if (isset($this->column_order[$col]) && $this->column_order[$col]) {
            $this->db->order_by($this->column_order[$col], $_POST['order'][0]['dir'] === 'desc' ? 'DESC' : 'ASC');
        } else {
            $this->db->order_by(key($this->order), $this->order[key($this->order)]);
        }
    }

    function get_datatables()
    {
        $this->_get_datatables_query();
        if (isset($_POST['length']) && $_POST['length'] != -1) $this->db->limit((int) $_POST['length'], (int) $_POST['start']);
        return $this->db->get()->result();
    }

    function count_filtered()
    {
        $this->_get_datatables_query();
        return $this->db->count_all_results();
    }

    public function count_all()
    {
        return $this->db->count_all($this->table);
    }

    public function get_by_nama($link)
    {
        return $this->db->select('id_submenu')->from('tbl_submenu')->where('link', $link)->get()->result();
    }

    function select_by_level($idlevel, $id_sub)
    {
        return $this->db->from('tbl_akses_submenu')->where('id_level', $idlevel)->where('id_submenu', $id_sub)->get()->result();
    }

    public function select_operation_time()
    {
        return $this->db->get($this->table)->result();
    }

    public function select_id_operation_time($id)
    {
        return $this->db->get_where($this->table, array('id_x' => (int) $id))->result();
    }

    /** angka dari Excel / input: 650000, "650.000", "650,000", "Rp 650.000" */
    private static function angka($v)
    {
        if (is_int($v) || is_float($v)) return round($v);
        $v = trim(str_ireplace('rp', '', (string) $v));
        if ($v === '') return 0;
        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $v)) $v = str_replace(array('.', ','), array('', '.'), $v);
        elseif (preg_match('/^\d{1,3}(,\d{3})+(\.\d+)?$/', $v)) $v = str_replace(',', '', $v);
        else $v = str_replace(',', '.', $v);
        return is_numeric($v) ? round((float) $v) : round((float) preg_replace('/[^0-9.]/', '', $v));
    }

    private function baris(array $d)
    {
        return array(
            'code' => strtoupper(trim((string) ($d['code'] ?? ''))),
            'duration' => str_replace(',', '.', trim((string) ($d['duration'] ?? ''))),
            'im' => trim((string) ($d['im'] ?? '')),
            'description' => trim((string) ($d['description'] ?? '')),
            'price' => self::angka($d['price'] ?? 0),
            'price_internal' => self::angka($d['price_internal'] ?? 0),
            'price_warranty' => self::angka($d['price_warranty'] ?? 0),
            'price_goodwill' => self::angka($d['price_goodwill'] ?? 0),
            'updated_at' => date('Y-m-d H:i:s'),
        );
    }

    public function insertOperationTime($data)
    {
        $row = $this->baris($data);
        if ($this->db->where('code', $row['code'])->where('description', $row['description'])->count_all_results($this->table)) { $this->error = 'Kode ' . $row['code'] . ' dengan deskripsi yang sama sudah ada.'; return 0; }
        $row['customer_price'] = 0;
        $this->db->insert($this->table, $row);
        return $this->db->affected_rows();
    }

    public function updateOperationTime($data)
    {
        $id = (int) ($data['id_x'] ?? 0);
        $row = $this->baris($data);
        if ($this->db->where('code', $row['code'])->where('description', $row['description'])->where('id_x <>', $id)->count_all_results($this->table)) { $this->error = 'Kode ' . $row['code'] . ' dengan deskripsi yang sama sudah dipakai data lain.'; return 0; }
        $this->db->where('id_x', $id)->update($this->table, $row);
        return $this->db->affected_rows() >= 0 ? 1 : 0;
    }

    function deleteOpTime($id)
    {
        $this->db->where('id_x', (int) $id)->delete($this->table);
        return $this->db->affected_rows();
    }

    /* ======================= impor / template Excel ======================= */
    /** baris template: judul + (opsional) seluruh data untuk diedit lalu diimpor ulang */
    public function template_baris($semua = false)
    {
        $o = array(array_map(function ($k) { return $k[0]; }, self::$KOLOM));
        if ($semua) {
            foreach ($this->db->order_by('code')->get($this->table)->result() as $r) {
                $b = array(); foreach (self::$KOLOM as $k) { $f = $k[1]; $b[] = in_array($f, array('code', 'duration', 'im', 'description'), true) ? (string) $r->$f : ($f === 'id_x' ? (int) $r->$f : (float) $r->$f); }
                $o[] = $b;
            }
        } else {
            $o[] = array('', '00-6200', '1.2', '', 'Oil change in engine with oil filter service / change perform', 650000, 650000, 650000, 650000);
        }
        return $o;
    }

    /**
     * Impor: baris pertama = judul kolom (urutan bebas).
     * Pencocokan: kolom id (dari "Unduh data") -> kode + deskripsi -> kode bila hanya satu baris; selain itu ditambahkan.
     * (Satu kode XENTRY bisa punya beberapa varian deskripsi.) Sel tarif kosong tidak menimpa nilai lama.
     */
    public function impor(array $raw)
    {
        if (count($raw) < 2) { $this->error = 'File kosong / hanya berisi judul.'; return false; }
        $alias = array('id' => 'id_x', 'idx' => 'id_x', 'code' => 'code', 'kode' => 'code', 'operation' => 'code', 'duration' => 'duration', 'durasi' => 'duration', 'hours' => 'duration', 'im' => 'im',
            'description' => 'description', 'deskripsi' => 'description', 'keterangan' => 'description', 'cash' => 'price', 'price' => 'price', 'harga' => 'price',
            'internal' => 'price_internal', 'warranty' => 'price_warranty', 'garansi' => 'price_warranty', 'goodwill' => 'price_goodwill');
        $map = array();
        foreach (array_values($raw[0]) as $i => $h) { $h = strtolower(trim(preg_replace('/[^a-z]/i', '', (string) $h))); if (isset($alias[$h])) $map[$i] = $alias[$h]; }
        if ( ! in_array('code', $map, true)) { $this->error = 'Kolom "code" tidak ditemukan pada baris judul. Gunakan template.'; return false; }
        $norm = function ($t) { return strtolower(preg_replace('/\s+/', ' ', trim((string) $t))); };
        $byId = array(); $byCode = array(); $byCodeDesc = array();
        foreach ($this->db->select('id_x, code, description')->get($this->table)->result() as $r) {
            $c = strtoupper(trim($r->code)); $byId[(int) $r->id_x] = true; $byCode[$c][] = (int) $r->id_x; $byCodeDesc[$c . '|' . $norm($r->description)] = (int) $r->id_x;
        }
        $hasil = array('baru' => 0, 'update' => 0, 'lewat' => 0, 'error' => array());
        $this->db->trans_start();
        foreach (array_slice($raw, 1) as $no => $r) {
            $d = array(); foreach (array_values((array) $r) as $i => $v) if (isset($map[$i])) $d[$map[$i]] = $v;
            $code = strtoupper(trim((string) ($d['code'] ?? '')));
            if ($code === '') { $hasil['lewat']++; continue; }
            if (strlen($code) > 15) { $hasil['error'][] = 'Baris ' . ($no + 2) . ': kode terlalu panjang (' . $code . ')'; continue; }
            $row = array('code' => $code, 'updated_at' => date('Y-m-d H:i:s'));
            foreach (array('duration', 'im', 'description') as $f) if (array_key_exists($f, $d) && trim((string) $d[$f]) !== '') $row[$f] = $f === 'duration' ? str_replace(',', '.', trim((string) $d[$f])) : trim((string) $d[$f]);
            foreach (array('price', 'price_internal', 'price_warranty', 'price_goodwill') as $f) if (array_key_exists($f, $d) && trim((string) $d[$f]) !== '') $row[$f] = self::angka($d[$f]);
            $id = (int) ($d['id_x'] ?? 0);
            if ( ! $id || ! isset($byId[$id])) {
                $id = 0;
                if (isset($row['description']) && isset($byCodeDesc[$code . '|' . $norm($row['description'])])) $id = $byCodeDesc[$code . '|' . $norm($row['description'])];
                elseif (isset($byCode[$code]) && count($byCode[$code]) === 1) $id = $byCode[$code][0];
                elseif (isset($byCode[$code]) && ! isset($row['description'])) { $hasil['error'][] = 'Baris ' . ($no + 2) . ': kode ' . $code . ' punya ' . count($byCode[$code]) . ' varian, isi kolom id / description'; continue; }
            }
            if ($id) {
                $this->db->where('id_x', $id)->update($this->table, $row);
                $hasil['update']++;
            } else {
                $row += array('duration' => '', 'im' => '', 'description' => '', 'price' => 0, 'customer_price' => 0);
                foreach (array('price_internal', 'price_warranty', 'price_goodwill') as $f) if ( ! isset($row[$f])) $row[$f] = $row['price'];
                $this->db->insert($this->table, $row);
                $nid = (int) $this->db->insert_id(); $byId[$nid] = true; $byCode[$code][] = $nid; $byCodeDesc[$code . '|' . $norm($row['description'])] = $nid;
                $hasil['baru']++;
            }
        }
        $this->db->trans_complete();
        if ( ! $this->db->trans_status()) { $this->error = 'Gagal menyimpan ke database.'; return false; }
        return $hasil;
    }

    /* ======================= pencarian operasi untuk WO / estimasi ======================= */
    /** jenis bayar WO (C/I/W/GW) */
    public function ciw_wo($wo_no)
    {
        $r = $this->db->select('status_service')->get_where('tbl_after_sales', array('wo_no' => (string) $wo_no))->row();
        return $r && isset(Diskon::$KOLOM_TARIF[$r->status_service]) ? $r->status_service : 'C';
    }

    /** respon DataTables daftar operasi; kolom harga = tarif sesuai jenis bayar WO */
    public function list_untuk_wo($wo_no)
    {
        $ciw = $this->ciw_wo($wo_no);
        $k = Diskon::$KOLOM_TARIF[$ciw];
        $this->column_order = array(null, 'code', 'duration', 'description', $k);
        $list = $this->get_datatables();
        $data = array(); $no = (int) ($_POST['start'] ?? 0);
        foreach ($list as $p) {
            $harga = (float) $p->$k > 0 ? (float) $p->$k : (float) $p->price;
            $data[] = array(++$no, $p->code, $p->duration, $p->description, $harga, (int) $p->id_x);
        }
        return array('draw' => $_POST['draw'] ?? 0, 'recordsTotal' => $this->count_all(), 'recordsFiltered' => $this->count_filtered(), 'data' => $data, 'ciw' => $ciw);
    }
}
