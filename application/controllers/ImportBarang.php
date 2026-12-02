<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Impor / ekspor master barang (Excel .xlsx / CSV) dengan pratinjau sebelum disimpan. */
class ImportBarang extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('warehouse/Mod_impor', 'warehouse/Mod_lapgudang'));
        $this->wajib('view');
    }

    /** gudang (kode lok) yang boleh dikelola user, sesuai wilayah level / user */
    private function lok_boleh()
    {
        $o = array();
        foreach ($this->wilayah_akses() as $w) { $k = Mod_lapgudang::lok($w); if ($k !== '' && isset(Mod_lapgudang::$LOKASI[$k])) $o[$k] = Mod_lapgudang::$LOKASI[$k]; }
        return $o;
    }

    /** gudang terpilih; 'semua' hanya bila user berhak seluruh wilayah */
    private function lok($bolehSemua = false)
    {
        $boleh = $this->lok_boleh();
        $l = (string) ($this->input->post('lok') ?: $this->input->get('lok'));
        if ($l === 'semua' && $bolehSemua && $this->wilayah_semua()) return 'semua';
        if (isset($boleh[$l])) return $l;
        $s = Mod_lapgudang::lok((string) $this->session->userdata('lokasi'));
        if (isset($boleh[$s])) return $s;
        return $boleh ? key($boleh) : ($s ?: 'cbt');
    }

    public function index($tok = '')
    {
        $A = $tok ? $this->Mod_impor->ambil_cache($tok) : null;
        $data = array('page' => 'Impor Barang dari Excel', 'judul' => 'Gudang', 'lok' => $A ? $A['lok'] : $this->lok(), 'A' => $A, 'lok_boleh' => $this->lok_boleh(), 'lok_semua' => $this->wilayah_semua(), 'tok' => $A ? $tok : '',
            'riwayat' => $this->Mod_impor->riwayat(), 'bisa' => $this->boleh('add') || $this->boleh('upload') || $this->boleh('edit'),
            'f' => (string) $this->input->get('f'));
        $this->template->load('layoutbackend', 'warehouse/impor/index', $data);
    }

    /** template kosong (?semua=1 → seluruh barang untuk diedit lalu diimpor ulang) */
    public function template()
    {
        $semua = (bool) $this->input->get('semua');
        if ($semua) $this->wajib('print');
        $lok = $this->lok();
        $this->load->library('xlsx');
        $lebar = array(); foreach (Mod_impor::$KOLOM as $k) $lebar[] = $k[3];
        $bin = $this->xlsx->tulis($this->Mod_impor->template_baris($lok, $semua), 'Barang ' . strtoupper($lok), $lebar);
        if ($bin === false) show_error($this->xlsx->error);
        $nama = $semua ? 'Master_barang_' . strtoupper($lok) . '_' . date('Ymd') . '.xlsx' : 'Template_impor_barang.xlsx';
        $this->output->set_content_type('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->set_header('Content-Disposition: attachment; filename="' . $nama . '"')->set_output($bin);
    }

    public function unggah()
    {
        if ( ! $this->boleh('add') && ! $this->boleh('upload') && ! $this->boleh('edit')) $this->wajib('add');
        $mode = (string) $this->input->post('mode'); if ( ! isset(Mod_impor::$MODE[$mode])) $mode = 'SEMUA';
        if (empty($_FILES['file']['tmp_name']) || ! is_uploaded_file($_FILES['file']['tmp_name'])) { $this->session->set_flashdata('wh_msg', array('danger', 'Pilih file .xlsx atau .csv.')); redirect('ImportBarang'); }
        if ($_FILES['file']['size'] > 8 * 1024 * 1024) { $this->session->set_flashdata('wh_msg', array('danger', 'Ukuran file maksimal 8 MB.')); redirect('ImportBarang'); }
        $this->load->library('xlsx');
        $raw = $this->xlsx->baca($_FILES['file']['tmp_name'], $_FILES['file']['name']);
        if ($raw === false) { $this->session->set_flashdata('wh_msg', array('danger', $this->xlsx->error)); redirect('ImportBarang'); }
        $lok = $this->lok(true);
        $semua = $lok === 'semua';
        // "Semua gudang": pratinjau memakai gudang pertama, saat proses dianalisa ulang per gudang
        $A = $this->Mod_impor->analisa($raw, $mode, $semua ? key($this->lok_boleh()) : $lok);
        if ($A === false) { $this->session->set_flashdata('wh_msg', array('danger', $this->Mod_impor->error)); redirect('ImportBarang'); }
        $A['file'] = $_FILES['file']['name'];
        if ($semua) { $A['lok_semua'] = array_keys($this->lok_boleh()); $A['raw'] = $raw; }
        redirect('ImportBarang/index/' . $this->Mod_impor->simpan_cache($A));
    }

    public function proses($tok = '')
    {
        if ( ! $this->boleh('add') && ! $this->boleh('upload') && ! $this->boleh('edit')) $this->wajib('add');
        $A = $this->Mod_impor->ambil_cache($tok);
        if ( ! $A) { $this->session->set_flashdata('wh_msg', array('warning', 'Pratinjau sudah kedaluwarsa, unggah ulang file.')); redirect('ImportBarang'); }
        $boleh = $this->lok_boleh();
        $daftar = ! empty($A['lok_semua']) ? array_values(array_intersect($A['lok_semua'], array_keys($boleh))) : array($A['lok']);
        foreach ($daftar as $l) if ( ! isset($boleh[$l])) { $this->session->set_flashdata('wh_msg', array('danger', 'Anda tidak berhak mengimpor data gudang ' . (Mod_lapgudang::$LOKASI[$l] ?? $l) . '.')); redirect('ImportBarang'); }
        $r = false; $tot = array('baru' => 0, 'update' => 0, 'harga' => 0, 'stok' => 0); $dok = array();
        foreach ($daftar as $i => $l) {
            $B = $A;
            if ( ! empty($A['lok_semua']) && ($i > 0 || $A['lok'] !== $l)) {
                $B = $this->Mod_impor->analisa($A['raw'], $A['mode'], $l);
                if ($B === false) break;
                $B['file'] = $A['file'] ?? '';
                // stok awal hanya dicatat sekali (gudang pertama)
                if ($i > 0) foreach ($B['rows'] as &$row) { if (isset($row['v']['stok_awal'])) $row['v']['stok_awal'] = null; } unset($row);
            }
            unset($B['raw'], $B['lok_semua']);
            $r = $this->Mod_impor->proses($B, isset($B['file']) ? $B['file'] : '');
            if ($r === false) break;
            foreach ($tot as $k => $v) $tot[$k] += (int) $r[$k];
            $dok[] = $r['no_dok'];
        }
        if ($r === false) { $this->session->set_flashdata('wh_msg', array('danger', $this->Mod_impor->error)); redirect('ImportBarang/index/' . $tok); }
        $r = $tot + array('no_dok' => implode(', ', $dok));
        $this->Mod_impor->hapus_cache($tok);
        $this->session->set_flashdata('wh_msg', array('success', 'Impor selesai (' . $r['no_dok'] . '): ' . nf($r['baru']) . ' barang baru, ' . nf($r['update']) . ' diperbarui, ' . nf($r['harga']) . ' perubahan harga dicatat di log harga, ' . nf($r['stok']) . ' stok awal dicatat.'));
        redirect('ImportBarang');
    }

    /** unduh daftar baris bermasalah dari pratinjau */
    public function error($tok = '')
    {
        $A = $this->Mod_impor->ambil_cache($tok);
        if ( ! $A) show_404();
        $rows = array(array('baris', 'no_part', 'nama_part', 'masalah'));
        foreach ($A['rows'] as $r) if ($r['status'] === 'ERROR') $rows[] = array($r['baris'], (string) $r['v']['no_part'], isset($r['v']['nama_part']) ? (string) $r['v']['nama_part'] : '', implode('; ', $r['err']));
        $this->load->library('xlsx');
        $this->output->set_content_type('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->set_header('Content-Disposition: attachment; filename="Baris_error_impor.xlsx"')->set_output($this->xlsx->tulis($rows, 'Error', array(8, 22, 34, 60)));
    }
}
