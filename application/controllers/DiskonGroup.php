<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Group diskon harga part (Pengaturan Gudang > Group Diskon Part).
 * Satu group = diskon (persen / nominal Rp) + periode + wilayah + daftar part; tiap part boleh punya diskon sendiri. Dipakai pada estimasi service & penjualan part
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
        $rows = $this->db->select('g.*, COUNT(i.id) AS n, SUM(i.diskon IS NOT NULL) AS n_khusus', false)->from('tbl_wh_disc_group g')->join('tbl_wh_disc_group_item i', 'i.id_group = g.id', 'left')
            ->group_by('g.id')->order_by('g.aktif', 'DESC')->order_by('g.kode')->get()->result();
        foreach ($rows as $r) {
            $r->st = $r->aktif !== 'Y' ? array('Nonaktif', 'secondary') : ($r->tgl_selesai < $hari ? array('Berakhir', 'light border') : ($r->tgl_mulai > $hari ? array('Terjadwal', 'info') : array('Aktif', 'success')));
        }
        $this->load->view('warehouse/diskon_group', array('rows' => $rows, 'akses' => $this->akses, 'wilayah' => $this->wilayah_akses(), 'wil_semua' => $this->wilayah_semua(),
            'kategori' => $this->db->order_by('kategori')->get('tbl_wh_kategori')->result(),
            'kelompok' => $this->db->order_by('kelompok')->get('tbl_wh_kelompok')->result(),
            'type' => $this->db->table_exists('tbl_wh_type_mesin') ? $this->db->get('tbl_wh_type_mesin')->result() : array()));
    }

    public function simpan()
    {
        $id = (int) $this->input->post('id');
        $this->wajib($id ? 'edit' : 'add');
        $p = function ($k) { return trim((string) $this->input->post($k)); };
        if ($id) { $lama = $this->db->get_where('tbl_wh_disc_group', array('id' => $id))->row(); if ($lama) $this->wajib_wilayah($lama->wilayah ?? ''); }
        $wil = $this->wajib_wilayah($p('wilayah'));
        $kode = strtoupper(preg_replace('/\s+/', '-', $p('kode')));
        $tipe = $p('tipe') === 'N' ? 'N' : 'P';
        $d = (float) str_replace(',', '.', $p('diskon'));
        $m = tgl_sql($p('tgl_mulai')); $s = tgl_sql($p('tgl_selesai'));
        $err = array();
        if ($kode === '' || strlen($kode) > 20) $err[] = 'Kode group wajib (maks. 20 karakter).';
        if ($p('nama') === '') $err[] = 'Nama group wajib.';
        if ($d < 0 || ($tipe === 'P' && $d > 100)) $err[] = 'Diskon persen 0 – 100%, nominal tidak boleh negatif. Isi 0 bila diskon diatur per part.';
        if ( ! $m || ! $s) $err[] = 'Periode wajib diisi.'; elseif ($s < $m) $err[] = 'Tanggal selesai harus sesudah tanggal mulai.';
        if ($kode !== '' && $this->db->where('kode', $kode)->where('id <>', $id)->count_all_results('tbl_wh_disc_group')) $err[] = 'Kode group sudah dipakai.';
        if ($err) $this->json(array('status' => false, 'pesan' => implode(' ', $err)));
        $row = array('kode' => $kode, 'nama' => mb_substr($p('nama'), 0, 100), 'diskon' => $d, 'tipe' => $tipe, 'wilayah' => $wil, 'tgl_mulai' => $m, 'tgl_selesai' => $s,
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
        $this->cek_group($id);
        $this->db->where('id_group', $id)->delete('tbl_wh_disc_group_item');
        $this->db->where('id', $id)->delete('tbl_wh_disc_group');
        $this->json(array('status' => true, 'pesan' => 'Group diskon dihapus.'));
    }

    /** anggota group (JSON) */
    public function anggota($id = 0)
    {
        $rows = $this->db->select('i.id, i.no_part, i.diskon, i.tipe, b.nama_part, b.kategori, b.kelompok')->from('tbl_wh_disc_group_item i')
            ->join('tbl_wh_barang b', 'b.no_part = i.no_part', 'left')->where('i.id_group', (int) $id)->order_by('i.no_part')->get()->result();
        $this->json(array('status' => true, 'data' => $rows));
    }

    /** group ada & wilayahnya boleh dikelola user */
    private function cek_group($id)
    {
        $g = $this->db->get_where('tbl_wh_disc_group', array('id' => (int) $id))->row();
        if ( ! $g) $this->json(array('status' => false, 'pesan' => 'Group tidak ditemukan'));
        $this->wajib_wilayah($g->wilayah ?? '');
        return $g;
    }

    /** baris tempel Excel -> array(kode_group, no_part, diskon|null); kolom: [Kode group] No. part [Diskon] */
    private static function baris_part($teks, $kolomGroup = false)
    {
        $o = array();
        $isDisk = function ($v) { return preg_match('/^\s*(rp\.?\s*)?[\d.,]+\s*%?\s*$/i', (string) $v) === 1; };
        foreach (preg_split('/\r\n|\r|\n/', (string) $teks) as $line) {
            if (trim($line) === '') continue;
            if (strpos($line, "\t") !== false || strpos($line, ';') !== false) {
                $c = array_map('trim', preg_split('/[\t;]/', $line));
            } elseif (strpos($line, ',') !== false) {
                // "A0001, A0002, A0003" : daftar no. part dipisah koma (tanpa kolom diskon)
                $c = array_values(array_filter(array_map('trim', explode(',', $line)), 'strlen'));
                $g = $kolomGroup ? strtoupper(array_shift($c)) : '';
                foreach ($c as $pn) $o[] = array($g, $pn, null);
                continue;
            } else {
                // satu kolom: no. part utuh (no. part Mercedes boleh berspasi, mis. "MA460 016 07 20")
                $t = trim($line);
                if ($kolomGroup) { $x = preg_split('/\s+/', $t, 2); $c = array($x[0], $x[1] ?? ''); } else $c = array($t);
            }
            $g = $kolomGroup ? strtoupper(array_shift($c)) : '';
            $pn = $c[0] ?? ''; if ($pn === '') continue;
            if ( ! $o && isset($c[1]) && trim($c[1]) !== '' && ! $isDisk($c[1])) continue; // baris judul
            $d = isset($c[1]) && $isDisk($c[1]) ? Diskon::parse($c[1]) : null;
            $o[] = array($g, $pn, $d);
        }
        return $o;
    }

    /** simpan daftar part ke group: diskon per part (null = ikut diskon group). Mengembalikan [baru, diubah] */
    private function simpan_anggota($id, array $items, $timpaDiskon)
    {
        $baru = 0; $ubah = 0;
        foreach (array_chunk($items, 300, true) as $c) {
            $sudah = array();
            foreach ($this->db->select('id, no_part')->where('id_group', $id)->where_in('no_part', array_keys($c))->get('tbl_wh_disc_group_item')->result() as $r) $sudah[trim($r->no_part)] = $r->id;
            $ins = array();
            foreach ($c as $pn => $d) {
                $set = array('diskon' => $d ? $d['v'] : null, 'tipe' => $d ? $d['t'] : null);
                if (isset($sudah[$pn])) { if ($d || $timpaDiskon) { $this->db->where('id', $sudah[$pn])->update('tbl_wh_disc_group_item', $set); $ubah++; } }
                else $ins[] = array('id_group' => $id, 'no_part' => $pn) + $set;
            }
            if ($ins) { $this->db->insert_batch('tbl_wh_disc_group_item', $ins); $baru += count($ins); }
        }
        return array($baru, $ubah);
    }

    /** part yang ada di master (no_part => true) */
    private function part_master(array $parts)
    {
        $ada = array();
        foreach (array_chunk(array_values(array_unique($parts)), 500) as $c)
            foreach ($this->db->select('no_part')->where_in('no_part', $c)->get('tbl_wh_barang')->result() as $r) $ada[trim($r->no_part)] = true;
        return $ada;
    }

    /**
     * Tambah anggota: tempel dari Excel "No. part [TAB] Diskon" (diskon opsional: 10 / 10% / Rp 5.000),
     * dan/atau seluruh part pada kategori / kelompok / type. mode=ganti mengosongkan group terlebih dahulu.
     */
    public function tambah_anggota()
    {
        $this->wajib('edit');
        $id = (int) $this->input->post('id');
        $this->cek_group($id);
        $items = array(); $tidakAda = array();
        $rows = self::baris_part($this->input->post('parts'));
        if ($rows) {
            $ada = $this->part_master(array_map(function ($r) { return $r[1]; }, $rows));
            foreach ($rows as $r) { if (isset($ada[$r[1]])) $items[$r[1]] = $r[2]; else $tidakAda[] = $r[1]; }
        }
        foreach (array('kategori', 'kelompok', 'type') as $f) {
            $v = trim((string) $this->input->post($f));
            if ($v !== '') foreach ($this->db->select('no_part')->where($f, $v)->get('tbl_wh_barang')->result() as $r) if ( ! isset($items[trim($r->no_part)])) $items[trim($r->no_part)] = null;
        }
        unset($items['']);
        if ( ! $items) $this->json(array('status' => false, 'pesan' => 'Tidak ada part yang cocok.' . ($tidakAda ? ' Tidak ada di master: ' . implode(', ', array_slice($tidakAda, 0, 15)) : '')));
        $this->db->trans_start();
        if ($this->input->post('mode') === 'ganti') $this->db->where('id_group', $id)->delete('tbl_wh_disc_group_item');
        list($baru, $ubah) = $this->simpan_anggota($id, $items, false);
        $this->db->trans_complete();
        $this->json(array('status' => true, 'pesan' => $baru . ' part ditambahkan' . ($ubah ? ', ' . $ubah . ' diskon part diperbarui' : '') . '.' . ($tidakAda ? ' Tidak ada di master (' . count($tidakAda) . '): ' . implode(', ', array_slice($tidakAda, 0, 15)) . (count($tidakAda) > 15 ? ' …' : '') : '')));
    }

    /** ubah diskon per part (ids) : diskon kosong = ikut diskon group */
    public function diskon_anggota()
    {
        $this->wajib('edit');
        $ids = array_map('intval', (array) $this->input->post('ids'));
        if ( ! $ids) $this->json(array('status' => false, 'pesan' => 'Pilih part terlebih dahulu.'));
        $g = $this->db->select('id_group')->where_in('id', $ids)->get('tbl_wh_disc_group_item')->row();
        if ($g) $this->cek_group($g->id_group);
        $d = Diskon::parse($this->input->post('diskon'), $this->input->post('tipe') ?: null);
        $this->db->where_in('id', $ids)->update('tbl_wh_disc_group_item', array('diskon' => $d ? $d['v'] : null, 'tipe' => $d ? $d['t'] : null));
        $this->json(array('status' => true, 'pesan' => count($ids) . ' part: ' . ($d ? 'diskon ' . Diskon::label($d['t'], $d['v']) : 'mengikuti diskon group') . '.'));
    }

    public function hapus_anggota()
    {
        $this->wajib('edit');
        $ids = array_map('intval', (array) $this->input->post('ids'));
        if ($ids) {
            $g = $this->db->select('id_group')->where_in('id', $ids)->get('tbl_wh_disc_group_item')->row();
            if ($g) $this->cek_group($g->id_group);
            $this->db->where_in('id', $ids)->delete('tbl_wh_disc_group_item');
        }
        $this->json(array('status' => true, 'pesan' => count($ids) . ' part dikeluarkan dari group.'));
    }

    /**
     * Impor banyak group sekaligus dari Excel: "Kode group [TAB] No. part [TAB] Diskon".
     * Group yang belum ada dibuat otomatis (periode & wilayah dari form). cek=Y hanya pratinjau.
     */
    public function impor()
    {
        if ( ! $this->boleh('upload') && ! $this->boleh('add')) $this->wajib('upload');
        $wil = $this->wajib_wilayah($this->input->post('wilayah'));
        $m = tgl_sql((string) $this->input->post('tgl_mulai')); $s = tgl_sql((string) $this->input->post('tgl_selesai'));
        if ( ! $m || ! $s || $s < $m) $this->json(array('status' => false, 'pesan' => 'Isi periode default yang valid.'));
        $cek = $this->input->post('cek') === 'Y';
        $rows = self::baris_part($this->input->post('data'), true);
        $ada = $this->part_master(array_map(function ($r) { return $r[1]; }, $rows));
        $grup = array(); $salah = array();
        foreach ($rows as $i => $r) {
            if ($r[0] === '' || strlen($r[0]) > 20) { $salah[] = 'Baris ' . ($i + 1) . ': kode group kosong / > 20 karakter'; continue; }
            if ( ! isset($ada[$r[1]])) { $salah[] = 'Baris ' . ($i + 1) . ': ' . $r[1] . ' tidak ada di master'; continue; }
            $grup[$r[0]][$r[1]] = $r[2];
        }
        $ring = array();
        foreach ($grup as $kode => $items) {
            $g = $this->db->get_where('tbl_wh_disc_group', array('kode' => $kode))->row();
            if ($g && ! in_array($g->wilayah ?? '', array_merge($this->wilayah_semua() ? array('') : array(), $this->wilayah_akses()), true)) { $salah[] = 'Group ' . $kode . ': wilayah ' . ($g->wilayah ?: 'Semua') . ' tidak boleh Anda kelola'; continue; }
            $ring[] = array('kode' => $kode, 'baru' => ! $g, 'part' => count($items), 'beragam' => count(array_unique(array_map(function ($d) { return $d ? $d['t'] . $d['v'] : '-'; }, $items))) > 1);
            if ($cek) continue;
            if ( ! $g) {
                $this->db->insert('tbl_wh_disc_group', array('kode' => $kode, 'nama' => $kode, 'diskon' => 0, 'tipe' => 'P', 'wilayah' => $wil, 'tgl_mulai' => $m, 'tgl_selesai' => $s,
                    'keterangan' => 'Impor Excel', 'aktif' => 'Y', 'dibuat_oleh' => (string) $this->session->userdata('full_name'), 'dibuat_pada' => date('Y-m-d H:i:s')));
                $gid = (int) $this->db->insert_id();
            } else $gid = (int) $g->id;
            $this->simpan_anggota($gid, $items, true);
        }
        $this->json(array('status' => true, 'group' => $ring, 'salah' => array_slice($salah, 0, 50), 'jml_salah' => count($salah),
            'pesan' => ($cek ? 'Siap diimpor: ' : 'Diimpor: ') . count($ring) . ' group, ' . array_sum(array_map(function ($g) { return $g['part']; }, $ring)) . ' part.'));
    }
}
