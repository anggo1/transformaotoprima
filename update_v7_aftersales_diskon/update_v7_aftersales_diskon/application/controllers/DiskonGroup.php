<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Group diskon harga part (Pengaturan Gudang > Group Diskon Part).
 * Satu group = % diskon + periode aktif + daftar part. Dipakai pada estimasi service & penjualan part
 * bila opsi "Diskon group part" diaktifkan pada transaksi. Hak akses mengikuti menu Pengaturan Gudang.
 */
class DiskonGroup extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('diskon');
        $this->akses = $this->hak_akses('Settingwh');
    }

    /** panel (dimuat di tab Pengaturan Gudang) */
    public function panel()
    {
        $hari = date('Y-m-d');
        $rows = $this->db->select('g.*, COUNT(i.id) AS n', false)->from('tbl_wh_disc_group g')->join('tbl_wh_disc_group_item i', 'i.id_group = g.id', 'left')
            ->group_by('g.id')->order_by('g.aktif', 'DESC')->order_by('g.kode')->get()->result();
        foreach ($rows as $r) {
            $r->st = $r->aktif !== 'Y' ? array('Nonaktif', 'secondary') : ($r->tgl_selesai < $hari ? array('Berakhir', 'light border') : ($r->tgl_mulai > $hari ? array('Terjadwal', 'info') : array('Aktif', 'success')));
        }
        $this->load->view('warehouse/diskon_group', array('rows' => $rows, 'akses' => $this->akses,
            'kategori' => $this->db->order_by('kategori')->get('tbl_wh_kategori')->result(),
            'kelompok' => $this->db->order_by('kelompok')->get('tbl_wh_kelompok')->result(),
            'type' => $this->db->table_exists('tbl_wh_type_mesin') ? $this->db->get('tbl_wh_type_mesin')->result() : array()));
    }

    public function simpan()
    {
        $id = (int) $this->input->post('id');
        $this->wajib($id ? 'edit' : 'add');
        $p = function ($k) { return trim((string) $this->input->post($k)); };
        $kode = strtoupper(preg_replace('/\s+/', '-', $p('kode')));
        $d = (float) str_replace(',', '.', $p('diskon'));
        $m = tgl_sql($p('tgl_mulai')); $s = tgl_sql($p('tgl_selesai'));
        $err = array();
        if ($kode === '' || strlen($kode) > 20) $err[] = 'Kode group wajib (maks. 20 karakter).';
        if ($p('nama') === '') $err[] = 'Nama group wajib.';
        if ($d <= 0 || $d > 100) $err[] = 'Diskon harus lebih dari 0 dan maksimal 100%.';
        if ( ! $m || ! $s) $err[] = 'Periode wajib diisi.'; elseif ($s < $m) $err[] = 'Tanggal selesai harus sesudah tanggal mulai.';
        if ($kode !== '' && $this->db->where('kode', $kode)->where('id <>', $id)->count_all_results('tbl_wh_disc_group')) $err[] = 'Kode group sudah dipakai.';
        if ($err) $this->json(array('status' => false, 'pesan' => implode(' ', $err)));
        $row = array('kode' => $kode, 'nama' => mb_substr($p('nama'), 0, 100), 'diskon' => $d, 'tgl_mulai' => $m, 'tgl_selesai' => $s,
            'keterangan' => mb_substr($p('keterangan'), 0, 250), 'aktif' => $p('aktif') === 'N' ? 'N' : 'Y');
        if ($id) $this->db->where('id', $id)->update('tbl_wh_disc_group', $row);
        else { $this->db->insert('tbl_wh_disc_group', $row + array('dibuat_oleh' => (string) $this->session->userdata('full_name'), 'dibuat_pada' => date('Y-m-d H:i:s'))); $id = $this->db->insert_id(); }
        $this->json(array('status' => true, 'pesan' => 'Group diskon tersimpan.', 'id' => $id));
    }

    public function get($id = 0)
    {
        $r = $this->db->get_where('tbl_wh_disc_group', array('id' => (int) $id))->row();
        $this->json($r ? array('status' => true, 'data' => $r) : array('status' => false, 'pesan' => 'Data tidak ditemukan'));
    }

    public function hapus()
    {
        $this->wajib('delete');
        $id = (int) $this->input->post('id');
        $this->db->where('id_group', $id)->delete('tbl_wh_disc_group_item');
        $this->db->where('id', $id)->delete('tbl_wh_disc_group');
        $this->json(array('status' => true, 'pesan' => 'Group diskon dihapus.'));
    }

    /** anggota group (JSON) */
    public function anggota($id = 0)
    {
        $rows = $this->db->select('i.id, i.no_part, b.nama_part, b.kategori, b.kelompok')->from('tbl_wh_disc_group_item i')
            ->join('tbl_wh_barang b', 'b.no_part = i.no_part', 'left')->where('i.id_group', (int) $id)->order_by('i.no_part')->get()->result();
        $this->json(array('status' => true, 'data' => $rows));
    }

    /** tambah anggota: daftar no. part (baris / koma) dan/atau seluruh part pada kategori / kelompok / type */
    public function tambah_anggota()
    {
        $this->wajib('edit');
        $id = (int) $this->input->post('id');
        if ( ! $this->db->where('id', $id)->count_all_results('tbl_wh_disc_group')) $this->json(array('status' => false, 'pesan' => 'Group tidak ditemukan'));
        $parts = preg_split('/[\r\n,;\t]+/', (string) $this->input->post('parts'));
        $parts = array_values(array_unique(array_filter(array_map('trim', $parts), 'strlen')));
        $tidakAda = array();
        if ($parts) {
            $ada = array();
            foreach (array_chunk($parts, 500) as $c) foreach ($this->db->select('no_part')->where_in('no_part', $c)->get('tbl_wh_barang')->result() as $r) $ada[trim($r->no_part)] = true;
            foreach ($parts as $pn) if ( ! isset($ada[$pn])) $tidakAda[] = $pn;
            $parts = array_keys($ada);
        }
        foreach (array('kategori', 'kelompok', 'type') as $f) {
            $v = trim((string) $this->input->post($f));
            if ($v !== '') foreach ($this->db->select('no_part')->where($f, $v)->get('tbl_wh_barang')->result() as $r) $parts[] = trim($r->no_part);
        }
        $parts = array_values(array_unique(array_filter($parts, 'strlen')));
        if ( ! $parts) $this->json(array('status' => false, 'pesan' => 'Tidak ada part yang cocok.' . ($tidakAda ? ' Tidak ada di master: ' . implode(', ', array_slice($tidakAda, 0, 15)) : '')));
        $n = 0;
        foreach (array_chunk($parts, 300) as $c) {
            $sudah = array();
            foreach ($this->db->select('no_part')->where('id_group', $id)->where_in('no_part', $c)->get('tbl_wh_disc_group_item')->result() as $r) $sudah[$r->no_part] = true;
            $baru = array(); foreach ($c as $pn) if ( ! isset($sudah[$pn])) $baru[] = array('id_group' => $id, 'no_part' => $pn);
            if ($baru) { $this->db->insert_batch('tbl_wh_disc_group_item', $baru); $n += count($baru); }
        }
        $this->json(array('status' => true, 'pesan' => $n . ' part ditambahkan ke group.' . ($tidakAda ? ' Tidak ada di master: ' . implode(', ', array_slice($tidakAda, 0, 15)) . (count($tidakAda) > 15 ? ' …' : '') : '')));
    }

    public function hapus_anggota()
    {
        $this->wajib('edit');
        $ids = array_map('intval', (array) $this->input->post('ids'));
        if ($ids) $this->db->where_in('id', $ids)->delete('tbl_wh_disc_group_item');
        $this->json(array('status' => true, 'pesan' => count($ids) . ' part dikeluarkan dari group.'));
    }
}
