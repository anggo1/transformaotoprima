<?php
defined('BASEPATH') or exit('No direct script access allowed');

/** XENTRY Operation Time — tarif jasa per jam untuk Cash / Internal / Warranty / Goodwill + impor Excel. */
class OperationTime extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(array('service/Mod_operation_time', 'Mod_menu'));
    }

    public function index()
    {
        $data['page'] = "Data XENTRY Operation Time";
        $data['judul'] = "XTOT";
        $data['akses'] = $this->hak_akses();
        $data['ringkas'] = $this->db->select("COUNT(*) n, SUM(price > 0) c, MAX(updated_at) u", false)->get('tbl_after_sales_operation_time')->row();
        echo show_my_modal('service/modals/modal_tambah_operation_time', 'tambah-operation-time', $data);
        $this->template->load('layoutbackend', 'service/operation_time', $data);
    }

    public function ajax_list()
    {
        $a = $this->hak_akses();
        $list = $this->Mod_operation_time->get_datatables();
        $data = array();
        $no = (int) $_POST['start'];
        $rp = function ($n) { return (float) $n > 0 ? nf($n) : '<span class="text-muted">-</span>'; };
        foreach ($list as $p) {
            $aksi = '';
            if ($a->edit_level === 'Y') $aksi .= '<button class="btn btn-xs btn-outline-success update-operation-time" title="Ubah" data-id="' . $p->id_x . '"><i class="fa fa-edit"></i></button> ';
            if ($a->delete_level === 'Y') $aksi .= '<button class="btn btn-xs btn-outline-danger delete-operation-time" title="Hapus" data-toggle="modal" data-target="#hapusOperationTime" data-id="' . $p->id_x . '"><i class="fa fa-trash"></i></button>';
            $data[] = array(++$no, '<b>' . html_escape($p->code) . '</b>', html_escape($p->duration), html_escape($p->im), html_escape($p->description),
                $rp($p->price), $rp($p->price_internal), $rp($p->price_warranty), $rp($p->price_goodwill), '<div class="text-nowrap">' . $aksi . '</div>');
        }
        echo json_encode(array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->Mod_operation_time->count_all(),
            "recordsFiltered" => $this->Mod_operation_time->count_filtered(),
            "data" => $data,
        ));
    }

    private function simpan($ubah)
    {
        $this->wajib($ubah ? 'edit' : 'add');
        $this->form_validation->set_rules('code', 'Code', 'trim|required|max_length[15]');
        $this->form_validation->set_rules('duration', 'Duration', 'trim|required');
        $this->form_validation->set_rules('description', 'Description', 'trim|required');
        if ($this->form_validation->run() == TRUE) {
            $d = $this->input->post();
            $result = $ubah ? $this->Mod_operation_time->updateOperationTime($d) : $this->Mod_operation_time->insertOperationTime($d);
            $out = $result > 0 ? array('status' => '', 'msg' => 'Data tersimpan') : array('status' => 'form', 'msg' => $this->Mod_operation_time->error ?: 'Gagal menyimpan');
        } else {
            $out = array('status' => 'form', 'msg' => strip_tags(validation_errors()));
        }
        echo json_encode($out);
    }

    public function prosesToperation_time() { $this->simpan(false); }
    public function prosesUoperation_time() { $this->simpan(true); }

    public function updateOperationTime()
    {
        $data['dataOpTime'] = $this->Mod_operation_time->select_id_operation_time((int) $this->input->post('id'));
        echo show_my_modal('service/modals/modal_tambah_operation_time', 'update-operation-time', $data);
    }

    public function deleteOpTime()
    {
        $this->wajib('delete');
        $result = $this->Mod_operation_time->deleteOpTime($this->input->post('id'));
        echo json_encode(array('status' => $result > 0 ? '' : 'form', 'msg' => $result > 0 ? 'Data dihapus' : 'Gagal menghapus'));
    }

    /** template Excel (?semua=1 : seluruh data untuk diedit lalu diimpor ulang) */
    public function template()
    {
        $semua = (bool) $this->input->get('semua');
        $this->load->library('xlsx');
        $bin = $this->xlsx->tulis($this->Mod_operation_time->template_baris($semua), 'Operation Time', array(8, 14, 10, 10, 60, 14, 14, 14, 14));
        if ($bin === false) show_error($this->xlsx->error);
        $nama = $semua ? 'XENTRY_Operation_Time_' . date('Ymd') . '.xlsx' : 'Template_XENTRY_Operation_Time.xlsx';
        $this->output->set_content_type('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->set_header('Content-Disposition: attachment; filename="' . $nama . '"')->set_output($bin);
    }

    /** impor / update dari Excel (.xlsx / .csv) */
    public function impor()
    {
        if ( ! $this->boleh('upload') && ! $this->boleh('edit')) $this->wajib('upload');
        if (empty($_FILES['file']['tmp_name']) || ! is_uploaded_file($_FILES['file']['tmp_name'])) $this->json(array('status' => false, 'pesan' => 'Pilih file .xlsx atau .csv.'));
        if ($_FILES['file']['size'] > 8 * 1024 * 1024) $this->json(array('status' => false, 'pesan' => 'Ukuran file maksimal 8 MB.'));
        $this->load->library('xlsx');
        $raw = $this->xlsx->baca($_FILES['file']['tmp_name'], $_FILES['file']['name']);
        if ($raw === false) $this->json(array('status' => false, 'pesan' => $this->xlsx->error));
        $r = $this->Mod_operation_time->impor($raw);
        if ($r === false) $this->json(array('status' => false, 'pesan' => $this->Mod_operation_time->error));
        $this->json(array('status' => true, 'pesan' => nf($r['baru']) . ' kode baru, ' . nf($r['update']) . ' diperbarui' . ($r['lewat'] ? ', ' . nf($r['lewat']) . ' baris kosong dilewati' : '') . '.', 'error' => array_slice($r['error'], 0, 20)));
    }
}
