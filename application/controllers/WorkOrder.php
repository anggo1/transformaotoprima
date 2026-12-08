<?php
defined('BASEPATH') or exit('No direct script access allowed');
class WorkOrder extends MY_Controller
{

	function __construct()
	{
		parent::__construct();
		$this->load->model(array('service/Mod_work_order', 'service/Mod_operation_time', 'Mod_menu'));
        $this->load->model(array('Mod_userlevel'));
		$this->load->helper('tgl_indo_helper');
		$this->load->model('Mod_aplikasi');
	}

	public function index()
	{
		$data['page'] 		= "Work Order";
		$data['judul'] 		= "W O";
		$this->load->helper('url');
		//$data['dataCus'] = $this->Mod_work_order->select_customer();
		//echo show_my_modal('service/modals/modal_tambah_work_order', 'tambah-work-order', $data, ' modal-lg');
		$this->template->load('layoutbackend', 'service/work_order', $data);
	}
	public function ajax_list()
    {
        $link=$this->uri->segment(1);
        $idlevel = $this->session->userdata['id_level'];
        $idlokasi = $this->session->userdata['lokasi'];
        $get_id = $this->Mod_work_order->get_by_nama($link);
        foreach ($get_id as $idnye){
            $row1 = array();
            $row1[] = $idnye->id_submenu;
            $id_sub=$idnye->id_submenu;
        }
        $viewLevel = $this->Mod_work_order->select_by_level($idlevel, $id_sub);
        $data = array();

        foreach ($viewLevel as $pel1) {
            $row1 = array();
            $row1[] = $pel1->id_submenu;
            $data1[] = $row1;

            $list = $this->Mod_work_order->get_datatables();
            $prog = $this->Mod_work_order->progres(array_map(function ($x) { return $x->wo_no; }, $list));
            $data = array();
            $no = $_POST['start'];
            foreach ($list as $p) {
                $no++;
                $row = array();
                $row[] = $no;
                $row[] = $p->wo_no;
                $row[] = $p->sa_name;
                $row[] = $p->customer_name;
                $row[] = $p->customer_complain;
                $row[] = $p->vin;
                $row[] = $p->no_pol;
                $row[] = $p->type;
                $row[] = $p->storing;
                $row[] = $p->free_service == 'Y' ? '<span class="badge badge-success">Free Service</span>' : '<span class="badge badge-warning">Non Free</span>';
                $row[] = tglIndoPendek($p->date_open_wo);
                $row[] = $p->clockin;
                // v26: status WO + progres operasi, tombol aksi berlabel jelas
                $g = isset($prog[$p->wo_no]) ? $prog[$p->wo_no] : null;
                if (empty($p->work_order)) {
                    $row[] = '<span class="badge badge-secondary">Belum diproses</span>';
                } else {
                    $st = $g && $g->r > 0 ? '<span class="badge badge-success">Dikerjakan</span>' : ($g && $g->p > 0 ? '<span class="badge badge-warning">Jeda</span>' : '<span class="badge badge-primary">Aktif</span>');
                    $row[] = $st . ($g ? '<div class="small text-muted text-nowrap">' . (int) $g->f . '/' . (int) $g->n . ' operasi selesai</div>' : '<div class="small text-muted">belum ada operasi</div>');
                }
                $row[] = $p->pembuat;
                $idb = html_escape($p->wo_no . '|' . $p->customer);
                if (empty($p->work_order)) {
                    $akses_system = '<button type="button" class="btn btn-sm btn-primary wo-btn process-work-order" data-id="' . $idb . '" title="Isi operasi & mekanik lalu aktifkan WO"><i class="fas fa-cogs mr-1"></i>Proses WO</button>';
                } else {
                    $akses_system = '<div class="wo-aksi">'
                        . '<button type="button" class="btn btn-sm btn-success wo-btn process-start" data-id="' . $idb . '" title="Start / Pause / Complete pekerjaan"><i class="fas fa-stopwatch mr-1"></i>Status Kerja</button>'
                        . '<button type="button" class="btn btn-sm btn-outline-primary wo-btn process-work-order" data-id="' . $idb . '" title="Tambah / hapus operasi & mekanik"><i class="fas fa-tools mr-1"></i>Operasi</button>'
                        . '<button type="button" class="btn btn-sm btn-outline-secondary wo-btn cetak-work-order" data-id="' . $idb . '" title="Cetak Work Order"><i class="fas fa-print mr-1"></i>Cetak</button>'
                        . '</div>';
                }
                $row[] = $akses_system;
                $data[] = $row;
            }
        }
        $output = array(
            "draw" => $_POST['draw'],
            "recordsTotal" => $this->Mod_work_order->count_all(),
            "recordsFiltered" => $this->Mod_work_order->count_filtered(),
            "data" => $data,
        );
        //output to json format
        echo json_encode($output);
    }


    //Cari Operation
    public function list_operation()
    {
        // tarif mengikuti jenis bayar WO (Cash / Internal / Warranty / Goodwill)
        echo json_encode($this->Mod_operation_time->list_untuk_wo((string) $this->input->post('wo_no')));
    }
    //end cari operation

    
	public function tambahXot()
    {
        $this->form_validation->set_rules('operation', 'Operation', 'trim|required');

        //$data     = $this->input->post();
        $wo_no = $this->input->post('wo_no');
        $operation = $this->input->post('operation');
        $hours = $this->input->post('hours');
        $type_of_work = $this->input->post('type_of_work');
        $price = $this->input->post('harga');
        // tarif jasa dari XENTRY terbaru sesuai jenis bayar WO (bukan dari isian form)
        $this->load->library('diskon');
        $tarif = $this->diskon->tarif_jasa($operation, $this->Mod_operation_time->ciw_wo($wo_no), $type_of_work, (int) $this->input->post('id_ot'), $hours);
        if ($tarif !== null) $price = $tarif;
        $price = (float) str_replace(',', '', (string) $price);


        if ($this->form_validation->run() == TRUE) {
            $result = $this->Mod_work_order->insertOperation($wo_no, $operation, $hours, $type_of_work, $price);
            $w = $this->db->select('disc_cus, disc_grp')->get_where('tbl_after_sales', array('wo_no' => $wo_no))->row();
            if ($result > 0 && $w && ($w->disc_cus === 'Y' || $w->disc_grp === 'Y')) $this->diskon->terapkan_service($wo_no, null, null, false);

            if ($result > 0) {
                $out['status'] = '';
                $out['msg'] = show_ok_msg('Success', '20px');
            } else {
                $out['status'] = '';
                $out['msg'] = show_err_msg('Failed !', '20px');
            }
        } else {
            $out['status'] = 'form';
            $out['msg'] = show_err_msg(validation_errors());
        }

        echo json_encode($out);
    }
    public function tampilOperationDetail()
	{
		$wo_no = $_POST['wo_no'];
		$data['dataDetail'] = $this->Mod_work_order->select_operation_detail($wo_no);
		$data['mekanik'] = $this->Mod_work_order->mekanik_per_spk($wo_no);
		$this->load->view('service/detail_work_order', $data);
	}

    public function tambahLabor()
    {
        $this->form_validation->set_rules('nik', 'NIK', 'trim|required');
        $this->form_validation->set_rules('nama', 'Nama', 'trim|required');

        //$data     = $this->input->post();
        $wo_no = $this->input->post('wo_no');
        $spk = $this->input->post('spk');
        $nik   = $this->input->post('nik');
        $nama = $this->input->post('nama');


        if ($this->form_validation->run() == TRUE) {
            $result = $this->Mod_work_order->insertLabor($wo_no, $spk, $nik, $nama);

            if ($result > 0) {
                $out['status'] = '';
                $out['msg'] = show_ok_msg('Success', '20px');
            } else {
                $out['status'] = '';
                $out['msg'] = show_err_msg('Failed !', '20px');
            }
        } else {
            $out['status'] = 'form';
            $out['msg'] = show_err_msg(validation_errors());
        }

        echo json_encode($out);
    }
    //start insert data mechanic
    public function tampilLabor() {
		$idL = $_POST['id'];

        $data['apl'] = $this->db->get("aplikasi")->row();
		$data['dataMechanic'] = $this->Mod_work_order->select_labor_detail($idL);
		$data['spk'] = $idL;
		$data['op'] = $this->db->get_where('tbl_after_sales_detail_wo', array('spk' => $idL))->row();
        
		$this->load->view('service/add_mechanic', $data);

		//echo show_my_modal('service/modals/modal_tambah_work_order', 'process-work-order', $data, ' modal-xl');
	}
    
    public function tampilMechanic() {
		$idX = $_POST['spk'];

        $data['apl'] = $this->db->get("aplikasi")->row();
		$data['dataM'] = $this->Mod_work_order->select_labor_mechanic($idX);
        
		$this->load->view('service/detail_mechanic', $data);

		//echo show_my_modal('service/modals/modal_tambah_work_order', 'process-work-order', $data, ' modal-xl');
	}

    //end insert data mechanic
    public function processWorkOrder() {
        $idS = trim($_POST['id']);
        $kat = explode('|', $idS);
        $kode_cus = $kat[1];
        $id = $kat[0];

        $data['apl'] = $this->db->get("aplikasi")->row();
		$data['dataSa'] = $this->Mod_work_order->select_sa($id);
		$data['dataCus'] = $this->Mod_work_order->select_customer($kode_cus);
        
		$this->load->view('service/modals/modal_tambah_work_order', $data);

		//echo show_my_modal('service/modals/modal_tambah_work_order', 'process-work-order', $data, ' modal-xl');
	}

	public function inputWorkOrder() {
		
		$this->form_validation->set_rules('wo_no', 'No Work Order', 'trim|required');

		$data 	= $this->input->post();
		if ($this->form_validation->run() == TRUE) {
			$result = $this->Mod_work_order->inputWorkOrder($data);

			if ($result > 0) {
				$out['status'] = '';
				$out['msg'] = show_ok_msg('Data Berhasil ditambahkan', '20px');
			} else {
				$out['status'] = '';
				$out['msg'] = show_err_msg('Data Gagal ditambahkan', '20px');
			}
		} else {
			$out['status'] = 'form';
			$out['msg'] = show_err_msg(validation_errors());
		}

		echo json_encode($out);
	}

    public function deleteOperation()
    {
        $idS = trim($_POST['id']);
        $kat = explode('|', $idS);
        $spk = $kat[1];
        $id = $kat[0];

        $spk = isset($kat[1]) ? $kat[1] : '';
        $result = $this->Mod_work_order->deleteOperation($id, $spk, (string) $this->input->post('wo_no'));

        if ($result > 0) {
            $out['status'] = '';
            $out['msg'] = show_del_msg('Deleted', '20px');
        } else {
            $out['status'] = '';
            $out['msg'] = show_err_msg('Failed !', '20px');
        }
        echo json_encode($out);
    }
    public function deleteMechanic()
    {
        $id = $_POST['id'];
        $result = $this->Mod_work_order->deleteMechanic($id);

        if ($result > 0) {
            $out['status'] = '';
            $out['msg'] = show_del_msg('Deleted', '20px');
        } else {
            $out['status'] = '';
            $out['msg'] = show_err_msg('Failed !', '20px');
        }
        echo json_encode($out);
    }
    public function cetak_work_order()
    {
        // template cetak sama dengan After Sales Report > Services Report, ditampilkan di dalam modal
        $kat = explode('|', trim((string) $this->input->post('id')));
        echo show_my_print('service/modals/modal_cetak_dokumen', 'cetak-work-order', array('jenis' => 'wo', 'wo' => $kat[0], 'judul' => 'Work Order'), ' modal-xl');
    }

    //start process start work order
    public function processStartWorkOrder() {
        $idS = trim($_POST['id']);
        $kat = explode('|', $idS);
        $kode_cus = $kat[1];
        $id = $kat[0];

        $data['apl'] = $this->db->get("aplikasi")->row();
        $data['dataSa'] = $this->Mod_work_order->select_sa($id);
        $data['dataCus'] = $this->Mod_work_order->select_customer($kode_cus);
        
        $this->load->view('service/modals/process_start_work', $data);

        //echo show_my_modal('service/modals/modal_tambah_work_order', 'process-work-order', $data, ' modal-xl');
    }
    public function tampilStartDetail()
	{
		$wo_no = $_POST['wo_no'];
		$data['dataDetail'] = $this->Mod_work_order->select_operation_detail($wo_no);
		$data['mekanik'] = $this->Mod_work_order->mekanik_per_spk($wo_no);
		$data['wo_no'] = $wo_no;
		$data['wo'] = $this->db->select('status, work_order')->get_where('tbl_after_sales', array('wo_no' => $wo_no))->row();
		$this->load->view('service/detail_start_work_order', $data);
	}
    /* v26: waktu kerja dihitung di server dari start_date di database (bukan dari jam di browser) */
    private function hasil_status($n, $ok, $gagal)
    {
        echo json_encode(array('status' => $n > 0 ? 'ok' : 'gagal', 'msg' => $n > 0 ? $ok : $gagal));
    }
    public function StartWork()
	{
        date_default_timezone_set('Asia/Jakarta');
        $this->hasil_status($this->Mod_work_order->start_work($this->input->post('id_detail')), 'Pekerjaan dimulai', 'Operasi sudah berjalan / selesai — muat ulang halaman.');
	}
    public function PauseWork()
	{
        date_default_timezone_set('Asia/Jakarta');
        $this->hasil_status($this->Mod_work_order->pause_work($this->input->post('id_detail')), 'Pekerjaan dijeda', 'Operasi tidak sedang berjalan — muat ulang halaman.');
	}
    public function EndWork()
	{
        date_default_timezone_set('Asia/Jakarta');
        $this->hasil_status($this->Mod_work_order->end_work($this->input->post('id_detail')), 'Operasi selesai', 'Operasi sudah selesai — muat ulang halaman.');
	}
    public function finishWorkOrder()
	{
        date_default_timezone_set('Asia/Jakarta');
        $wo_no = trim((string) $this->input->post('wo_no'));
        $result = $this->Mod_work_order->finish_work($wo_no);
         if ($result > 0) {
            $out['status'] = '';
            $out['msg'] = show_del_msg('Finished', '20px');
        } else {
            $out['status'] = '';
            $out['msg'] = show_err_msg('Failed !', '20px');
        }
        echo json_encode($out);
	}
    //end process start work order
}   