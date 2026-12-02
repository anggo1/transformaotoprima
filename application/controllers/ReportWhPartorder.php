<?php
defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'libraries/Lapwh_report.php';

/** List Part Order — kerangka report gudang v14 (lihat libraries/Lapwh_report.php & models/warehouse/Mod_lapwh.php) */
class ReportWhPartorder extends MY_Controller
{
    use Lapwh_report;
    protected $rep = 'part_order';

    /** cetak part order — dipakai juga dari report After Sales (Part Order Service, WO Service, Job Time) */
    public function cetak()
    {
        $this->load->model('warehouse/Mod_reportwhpartorder');
        $id = (string) $this->input->post('id');
        $data['dataPo'] = $this->Mod_reportwhpartorder->select_by_id($id);
        $data['detailPo'] = $this->Mod_reportwhpartorder->select_detail($id);
        echo show_my_print('warehouse/modals/modal_cetak_part_order', 'cetak-po', $data, ' modal-xl');
    }
}
