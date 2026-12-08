<?php
defined('BASEPATH') or exit('No direct script access allowed');

class EstimasiPenawaran extends MY_Controller
{

	function __construct()
	{
		parent::__construct();
		$this->load->model(array('Mod_estimasi_penawaran'));
        $this->load->model(array('Mod_userlevel'));
		$this->load->helper('tgl_indo_helper');
	}

	public function index()
	{
		$data['page'] 		= "Estimasi Penawaran";
		$data['judul'] 		= "Estimasi";
		$this->load->helper('url');
		$data['dataCustomer'] = $this->Mod_estimasi_penawaran->select_customer();
		$this->load->library('gudang');
		$data['marginPart'] = $this->gudang->margin();
		$data['bolehMargin'] = (int) $this->session->userdata('id_level') === 1 || $this->boleh('edit');
        echo show_my_modal('warehouse/modals/modal_keterangan_estimasi', 'tambah-keterangan', $data);
		$this->template->load('layoutbackend', 'warehouse/estimasi_penawaran', $data);
	}
public function showPart()
    {
		$sup = $_GET['sup'];
        $data['dataDetail'] = $this->Mod_estimasi_penawaran->select_part($sup);
        $this->load->view('warehouse/data_part_with_supplier', $data);
    }
	public function ajax_list()
	{
		ini_set('memory_limit', '512M');
		set_time_limit(3600);
		$this->load->library('gudang');
		$list = $this->Mod_estimasi_penawaran->get_datatables();
		$data = array();
		$no = $_POST['start'];
		foreach ($list as $p) {
			$no++;
			$hj = $this->gudang->harga_jual($p);
			$row = array();
			$row[] = "$no";
			$row[] = $p->no_part;
			$row[] = $p->nama_part;
			$row[] = $p->satuan;
			$row[] = $hj['stok'] + 0;
			$row[] = $hj['harga'] > 0 ? nf($hj['harga']) : '<span class="text-danger">isi manual</span>';
			$row[] = $hj['status'];
			$data[] = $row;
		}

		$output = array(
			"draw" => $_POST['draw'],
			"recordsTotal" => $this->Mod_estimasi_penawaran->count_all(),
			"recordsFiltered" => $this->Mod_estimasi_penawaran->count_filtered(),
			"data" => $data,
		);
		echo json_encode($output);
	}
	/** simpan margin harga jual part READY (%) untuk lokasi user */
	public function simpanMargin()
	{
		if ( ! ((int) $this->session->userdata('id_level') === 1 || $this->boleh('edit')))
			$this->json(array('status' => false, 'pesan' => 'Tidak punya hak mengubah margin.'));
		$this->load->library('gudang');
		$m = $this->gudang->simpan_margin($this->input->post('margin'));
		if ($m === false) $this->json(array('status' => false, 'pesan' => $this->gudang->error));
		$this->json(array('status' => true, 'margin' => $m, 'pesan' => 'Margin part READY ' . $this->session->userdata('lokasi') . ' = ' . $m . '%'));
	}
	/** ganti jenis harga (REG / VOR / COUR) satu baris */
	public function updateJenis()
	{
		$this->load->library('gudang');
		$r = $this->Mod_estimasi_penawaran->ganti_jenis($this->input->post('id'), $this->input->post('jenis'));
		$this->json(array('status' => $r === true, 'pesan' => $r === true ? '' : $r));
	}
	/** ganti jenis harga semua part di penawaran */
	public function gantiJenisSemua()
	{
		$this->load->library('gudang');
		$p = $this->Mod_estimasi_penawaran->ganti_jenis_semua((string) $this->input->post('id_estimasi_penawaran'), $this->input->post('jenis'));
		$this->json(array('status' => true, 'pesan' => implode("\n", array_slice($p, 0, 10))));
	}
	/** ubah margin (%) per baris */
	public function updateMargin()
	{
		$this->load->library('gudang');
		$r = $this->Mod_estimasi_penawaran->update_margin($this->input->post('id'), Gudang::angka(str_replace('%', '', (string) $this->input->post('margin'))));
		$this->json(array('status' => $r === true, 'pesan' => $r === true ? '' : $r));
	}
	/** ubah Net Price per baris */
	public function updateHarga()
	{
		$this->load->library('gudang');
		$harga = round(Gudang::angka($this->input->post('harga')));
		if ($harga <= 0) $this->json(array('status' => false, 'pesan' => 'Harga harus lebih dari 0.'));
		$r = $this->Mod_estimasi_penawaran->update_harga($this->input->post('id'), $harga);
		$this->json(array('status' => $r === true, 'pesan' => $r === true ? '' : $r));
	}
	public function cariKode($id)
	{
		$data = $this->Mod_estimasi_penawaran->get_part($id);
		echo json_encode($data);
	}
	public function prosesDetailPo()
	{
		
		$data 	= $this->input->post();
		$n = $this->Mod_estimasi_penawaran->insertDetailPo($data);
		$this->json(array('status' => $n > 0, 'pesan' => $n > 0 ? '' : 'Part tidak ditemukan di master barang.'));
	}
	/* ================= diskon customer / group part (v7) ================= */
	public function infoDiskon()
	{
		$this->load->library('diskon');
		$kode = (string) $this->input->post('id_customer');
		$c = $kode !== '' ? $this->db->get_where('tbl_customer', array('kode_cus' => $kode))->row() : null;
		$i = $this->diskon->info($kode, $c ? $c->nama_cus : '');
		$i['cus_ada'] = $i['cus_part_ada']; // penjualan gudang hanya part
		$i['status'] = true;
		$this->json($i);
	}

	public function terapkanDiskon()
	{
		$this->load->library('diskon');
		$id = (string) $this->input->post('id_estimasi_penawaran');
		if ($id === '') $this->json(array('status' => false, 'pesan' => 'Nomor estimasi kosong.'));
		$n = $this->diskon->terapkan_gudang($id, (string) $this->input->post('id_customer'), $this->input->post('disc_cus') === 'Y', $this->input->post('disc_grp') === 'Y');
		$this->json(array('status' => true, 'pesan' => 'Diskon diterapkan pada ' . $n . ' item.'));
	}

	public function updateDiskon()
	{
        $id = $_POST['id'];
        $diskon = $_POST['diskon'];
        $hrg_part = $_POST['hrg_part'];
		$r = $this->Mod_estimasi_penawaran->update_detailDiskon($id,$diskon,$hrg_part);
		$this->json(array('status' => $r === true, 'pesan' => $r === true ? '' : $r));
	}
	public function updateDetailPo()
	{
        $id = $_POST['id'];
        $jml_part = $_POST['jml_part'];
        $hrg_part = $_POST['hrg_part'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran->update_detailPo($id,$jml_part,$hrg_part);
		//$this->load->view('body_repair/detail_estimasi', $data);
	}
	public function updateRemark()
	{
        $id = $_POST['id'];
        $remark = $_POST['remark'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran->update_remark($id,$remark);
	}
	public function tambahKeterangan()
	{
        $id = $_POST['id'];
        $remark = $_POST['keterangan'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran->insertRemark($id,$remark);
	}
	public function tambahNote()
	{
        $id = $_POST['id'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran->insertNote($id);
	}
	public function prosesPo()
	{
		
		$sekarang= date("Y-m");
		$this->form_validation->set_rules('tgl_estimasi_penawaran', 'Tanggal Order', 'trim|required');
		$data 	= $this->input->post();
		if ($this->form_validation->run() == TRUE) {
			$result = $this->input->post();
			$kode_po = $data['id_estimasi_penawaran'];
			$date2 = $data['tgl_estimasi_penawaran'];
			
			$bea=$data['bea_kirim'];
			$bea_kirim =str_replace(",","", $bea);

			$tgl2 = explode('-', $date2);
			$tgl_po_fix = $tgl2[2] . "-" . $tgl2[1] . "-" . $tgl2[0] . "";

			// v28: nomor SP/TOP/<lokasi>/<bln>/<thn>/<urut bulanan> dibuat server saat simpan (nomor ketikan manual tetap dipakai)
			$this->load->library('gudang');
			$noRef = trim((string) $data['no_ref']);
			if ($noRef === '' || strpos($noRef, 'SP/TOP/') === 0) {
				$adaPo = $this->db->get_where('tbl_wh_estimasi_penawaran', array('id_estimasi_penawaran' => $kode_po), 1)->row();
				$noRef = $adaPo ? $adaPo->kode_estimasi_penawaran : $this->gudang->nomor_penawaran('SP', $tgl_po_fix);
			}
			$_POST['no_ref'] = $noRef;
			$data = array(
				'id_estimasi_penawaran'  	=> $kode_po,
				'kode_estimasi_penawaran'   => $noRef,
				'tgl_estimasi_penawaran'  	=> $tgl_po_fix,
				'id_customer'	=> $data['id_customer'],
				'no_reg'	=> $data['no_reg'],
				'no_vin' => $data['no_vin'],
				'sales_design' => $data['sales_design'],
				'date_received' => $data['date_received'],
				'millage' => $data['millage'],
				'engine_no' => $data['engine_no'],
				'acc_no' => $data['acc_no'],
				'received_by' => $data['received_by'],
				'routing_no' => $data['routing_no'],
				'last_km' => $data['last_km'],
				'date_of_regis' => $data['date_of_regis'],
				'ppn' => $data['ppn'],
				'bea_kirim' => $bea_kirim,
				'user'   	=> $data['user'],
				'status_po'	=> 'N'
			);
			if ($this->db->field_exists('jenis_harga', 'tbl_wh_estimasi_penawaran')) {
				$this->load->library('gudang');
				$data['jenis_harga'] = Gudang::jenis($this->input->post('jenis_harga'));
			}
			if ($this->db->field_exists('use_on', 'tbl_wh_estimasi_penawaran')) {
				$data['use_on'] = trim((string) $this->input->post('use_on'));
				$data['potongan_dp'] = round(abs((float) str_replace(array('.', ','), '', (string) $this->input->post('potongan_dp'))));
			}
			if ($this->db->field_exists('disc_cus', 'tbl_wh_estimasi_penawaran')) {
				$data['disc_cus'] = $this->input->post('disc_cus') === 'Y' ? 'Y' : 'N';
				$data['disc_grp'] = $this->input->post('disc_grp') === 'Y' ? 'Y' : 'N';
			}
				$data['dataPo'] = $this->db->insert('tbl_wh_estimasi_penawaran', $data);
				$data 	= $this->input->post();
				
			if ($result > 0) {
				$out['dataRef'] = $data['no_ref'];
				$out['dataPo'] = $kode_po;
				$out['status'] = '';
				$out['msg'] = show_ok_msg('Data  ditambahkan!', '20px');
			} else {
				$out['status'] = '';
				$out['msg'] = show_del_msg('Filed !', '20px');
			}
		} else {
			$out['status'] = 'form';
			$out['msg'] = show_err_msg(validation_errors());
		}
		echo json_encode($out);
	}
	public function tampilDetail()
	{
		$id 				= $_POST['id_estimasi_penawaran'];
		$data['dataDetail'] = $this->Mod_estimasi_penawaran->select_detail($id);
		$this->load->view('warehouse/detail_estimasi_penawaran', $data);
	}
	public function tampilKeterangan()
	{
		$id 				= $_POST['id_estimasi_penawaran'];
		$data['dataKet'] = $this->Mod_estimasi_penawaran->select_keterangan($id);
		$this->load->view('warehouse/data_keterangan_estimasi', $data);
	}
	public function view()
    {
            $id = $this->input->post('id');
            $table = $this->input->post('table');
            $data['table'] = $table;
            $data['data_field'] = $this->db->field_data($table);
            $data['dataDetail'] = $this->Mod_userlevel->view($id)->result_array();
            $this->load->view('warehouse/detail_estimasi_penawaran', $data);
        
    }
	public function tampilDetailCache()
	{
		$id 				= $_GET['id_estimasi_penawaran'];
		$data['dataDetail'] = $this->Mod_estimasi_penawaran->select_detail($id);
		$this->load->view('warehouse/detail_estimasi_penawaran_cache', $data);
	}
	public function deleteDetail()
	{
		$id = $_POST['id'];
		$result = $this->Mod_estimasi_penawaran->deleteDetail_po($id);
		if ($result > 0) {
			//$out['datakode']=$kodeBaru;
			$out['status'] = '';
			$out['msg'] = show_del_msg('Deleted', '10px');
		} else {
			$out['status'] = '';
			$out['msg'] = show_err_msg('Filed !', '10px');
		}
		echo json_encode($out);
	}
	
	public function deleteKeterangan()
	{
		$id = $_POST['id'];
		$result = $this->Mod_estimasi_penawaran->deleteKeterangan_po($id);
		if ($result > 0) {
			//$out['datakode']=$kodeBaru;
			$out['status'] = '';
			$out['msg'] = show_del_msg('Deleted', '10px');
		} else {
			$out['status'] = '';
			$out['msg'] = show_err_msg('Filed !', '10px');
		}
		echo json_encode($out);
	}
	/** cetak penawaran: modal berisi halaman cetak standar (konsep sama dengan dokumen After Sales) */
	public function cetak()
	{
		$id = trim((string) $this->input->post('id'));
		$src = site_url('EstimasiPenawaran/dokumen/' . rawurlencode($id));
		$fid = 'frame-penawaran-' . preg_replace('/[^a-z0-9]/i', '', $id);
		$html = '<div class="modal-header py-2 bg-light"><h5 class="modal-title"><i class="fas fa-print mr-2 text-info"></i>Cetak Estimasi Penawaran Sparepart</h5>'
			. '<div class="ml-auto d-flex align-items-center" style="gap:.35rem">'
			. '<button type="button" class="btn btn-sm btn-info" onclick="var f=document.getElementById(\'' . $fid . '\');f.contentWindow.focus();f.contentWindow.print();"><i class="fas fa-print mr-1"></i> Cetak</button>'
			. '<a class="btn btn-sm btn-outline-secondary no-modal" target="_blank" href="' . $src . '"><i class="fas fa-external-link-alt mr-1"></i> Tab baru</a>'
			. '<button type="button" class="btn btn-sm btn-outline-dark" data-dismiss="modal"><i class="fas fa-times"></i></button></div></div>'
			. '<div class="modal-body p-0" style="background:#e9edf2"><iframe id="' . $fid . '" src="' . $src . '?modal=1" style="width:100%;height:78vh;border:0;display:block"></iframe></div>'
			. '<div class="modal-footer py-1 small text-muted justify-content-start">Atur printer: kertas A4, skala 100%, margin bawaan.</div>';
		echo '<div class="modal fade" id="cetak-po" role="dialog"><div class="modal-dialog modal-xl" role="document"><div class="modal-content" style="border:none">' . $html . '</div></div></div>';
	}
	/** halaman cetak A4 estimasi penawaran sparepart */
	public function dokumen($id = '')
	{
		$id = rawurldecode((string) $id);
		$this->load->model('service/Mod_lapservice');
		$k = $this->db->get_where('tbl_wh_estimasi_penawaran', array('id_estimasi_penawaran' => $id), 1)->row();
		if ( ! $k) show_error('Estimasi penawaran tidak ditemukan.', 404, 'Tidak ditemukan');
		$det = $this->db->select('d.*, k.kategori AS nama_kategori', false)->from('tbl_wh_detail_estimasi_penawaran d')
			->join('tbl_wh_barang b', 'b.no_part = d.no_part', 'left')->join('tbl_wh_kategori k', 'k.id_kategori = b.kategori', 'left')
			->where('d.id_estimasi_penawaran', $id)->group_by('d.id_detail')->order_by('d.id_detail', 'ASC')->get()->result();
		$use = null;
		$pr = array();
		if ( ! empty($k->use_on)) {
			$use = $this->db->get_where('tbl_after_sales', array('wo_no' => $k->use_on), 1)->row();
			if ($use && $this->db->table_exists('tbl_after_sales_part_request'))
				$pr = $this->db->order_by('id_request', 'ASC')->get_where('tbl_after_sales_part_request', array('wo_no' => $k->use_on))->result();
		}
		$this->load->view('warehouse/cetak_penawaran', array(
			'k' => $k,
			'det' => $det,
			'note' => $this->Mod_estimasi_penawaran->select_keterangan($id),
			'cus' => $this->db->get_where('tbl_customer', array('kode_cus' => $k->id_customer), 1)->row(),
			'use' => $use,
			'pr' => $pr,
			'apl' => $this->Mod_lapservice->kop(),
			'modal' => (bool) $this->input->get('modal'),
		));
	}
	/** daftar Service Appointment / WO untuk "Use On" (HTML) */
	public function daftarAppointment()
	{
		$cus = trim((string) $this->input->get('customer'));
		$this->db->select('wo_no, date_open_wo, customer, customer_name, no_pol, vin, type, status', false)->from('tbl_after_sales');
		if ($cus !== '') $this->db->where('customer', $cus);
		$data['rows'] = $this->db->order_by('date_open_wo', 'DESC')->order_by('id', 'DESC')->limit(1000)->get()->result();
		$this->load->view('warehouse/data_pilih_appointment', $data);
	}
	/** data kendaraan dari Service Appointment (JSON) untuk mengisi header penawaran */
	public function infoAppointment()
	{
		$this->load->model('service/Mod_lapservice');
		$r = $this->db->get_where('tbl_after_sales', array('wo_no' => trim((string) $this->input->get('wo_no'))), 1)->row();
		if ( ! $r) $this->json(array('status' => false, 'pesan' => 'Service appointment tidak ditemukan.'));
		$tg = function ($t) { return Mod_lapservice::tgl_ok($t) ? date('d/m/Y', strtotime($t)) : ''; };
		$ls = trim($tg($r->last_service_date ?? null) . (trim((string) ($r->last_mileage ?? '')) !== '' ? ' / ' . trim($r->last_mileage) : ''), ' /');
		$this->json(array('status' => true, 'wo_no' => $r->wo_no, 'customer' => $r->customer,
			'no_reg' => trim((string) $r->no_pol), 'no_vin' => trim((string) $r->vin), 'sales_design' => trim((string) $r->type),
			'date_received' => trim($tg($r->date_open_wo) . ' ' . (substr((string) $r->clockin, 0, 5) !== '00:00' ? substr((string) $r->clockin, 0, 5) : '')),
			'millage' => trim((string) $r->mileage), 'engine_no' => trim((string) $r->engine_no), 'received_by' => trim((string) $r->sa_name),
			'last_km' => $ls, 'date_of_regis' => $tg($r->reg_date ?? null)));
	}
	public function cetak_int()
	{
		$id 				= $_POST['id'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran->select_by_id($id);
		$data['detailPo'] = $this->Mod_estimasi_penawaran->select_detail($id);

		echo show_my_print('warehouse/modals/modal_cetak_estimasi_penawaran_internal', 'cetak-po-int', $data, ' modal-xl');
	}
}