<?php
defined('BASEPATH') or exit('No direct script access allowed');

class EstimasiPenawaranService extends MY_Controller
{

	function __construct()
	{
		parent::__construct();
		$this->load->model(array('service/Mod_estimasi_penawaran_service', 'service/Mod_operation_time', 'service/Mod_work_order', 'Mod_menu'));
		$this->load->model(array('Mod_userlevel'));
		$this->load->helper('tgl_indo_helper');
	}

	public function index()
	{
		$data['page'] 		= "Estimasi Penawaran";
		$data['judul'] 		= "Estimasi";
		$this->load->helper('url');
		//$data['dataCustomer'] = $this->Mod_estimasi_penawaran_service->select_customer();
		//$this->template->load('layoutbackend', 'service/estimasi_work_order', $data);
		echo show_my_modal('service/modals/modal_keterangan_estimasi', 'tambah-keterangan', $data);
		// v28: penawaran walk-in (konsumen datang langsung tanpa Service Appointment)
		$data['dataCustomer'] = $this->db->select('kode_cus, nama_cus, kota')->order_by('nama_cus')->get('tbl_customer')->result();
		$data['bolehTambah'] = $this->boleh('add');
		$this->template->load('layoutbackend', 'service/estimasi_penawaran_service', $data);
	}
	public function processEstimasi()
	{
		$idS = trim($_POST['id']);
		$kat = explode('|', $idS);
		$kode_cus = $kat[1];
		$id = $kat[0];

		$data['apl'] = $this->db->get("aplikasi")->row();
		$data['dataSa'] = $this->Mod_estimasi_penawaran_service->select_sa($id);
		$data['dataCus'] = $this->Mod_estimasi_penawaran_service->select_customer($kode_cus);

		$this->load->view('service/estimasi_work_order', $data);

		//echo show_my_modal('service/modals/modal_tambah_work_order', 'process-work-order', $data, ' modal-xl');
	}

	public function ajax_estimasi()
	{
		$link = $this->uri->segment(1);
		$idlevel = $this->session->userdata['id_level'];
		$idlokasi = $this->session->userdata['lokasi'];
		$get_id = $this->Mod_estimasi_penawaran_service->get_by_nama($link);
		foreach ($get_id as $idnye) {
			$row1 = array();
			$row1[] = $idnye->id_submenu;
			$id_sub = $idnye->id_submenu;
		}
		$viewLevel = $this->Mod_estimasi_penawaran_service->select_by_level($idlevel, $id_sub);

		foreach ($viewLevel as $pel1) {
			$row1 = array();
			$row1[] = $pel1->id_submenu;
			$data1[] = $row1;

			$list = $this->Mod_estimasi_penawaran_service->get_datatables_estimasi();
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
				$row[] = tglIndoPendek($p->date_open_wo);
				$row[] = $p->clockin;
				$row[] = $p->pembuat;
				$edit = '                    
                    <button class="btn btn-xs btn-dark process-estimasi" title="Edit" data-id="' . $p->wo_no . '|' . $p->customer . '"><i class="fa fa-chalkboard"></i> Process
                  </button>';

				$print = '                    
                    <button class="btn btn-xs btn-info cetak-po" title="Edit" data-id="' . $p->wo_no . '|' . $p->customer . '"><i class="fa fa-print"></i> Print
                  </button>                  
                    <button class="btn btn-xs btn-primary process-estimasi" title="Edit" data-id="' . $p->wo_no . '|' . $p->customer . '"><i class="fa fa-check"></i> Edit
                  </button>';
				$akses_system = ($p->estimasi == 'N') ? $edit : $print;
				$row[] = $akses_system;
				$data[] = $row;
			}
		}
		$output = array(
			"draw" => $_POST['draw'],
			"recordsTotal" => $this->Mod_estimasi_penawaran_service->count_all_estimasi(),
			"recordsFiltered" => $this->Mod_estimasi_penawaran_service->count_filtered_estimasi(),
			"data" => $data,
		);
		//output to json format
		echo json_encode($output);
	}
	public function showPart()
	{
		$sup = $_GET['sup'];
		$data['dataDetail'] = $this->Mod_estimasi_penawaran_service->select_part($sup);
		$this->load->view('service/data_part_with_supplier', $data);
	}
	public function ajax_list()
	{
		ini_set('memory_limit', '512M');
		set_time_limit(3600);
		$idlokasi = $this->session->userdata['lokasi'];
		$idlevel = $this->session->userdata['id_level'];
		$list = $this->Mod_estimasi_penawaran_service->get_datatables();
		$data = array();
		$no = $_POST['start'];
		foreach ($list as $p) {
			$no++;
			$row = array();
			$row[] = $no;
			$row[] = $p->no_part;
			$row[] = $p->nama_part;
			$row[] = $p->satuan;
			if ($idlokasi == 'Cibitung') {
				$row[] = $p->stok_cbt;
				//$row[] = $p->lok_cbt;
				$row[] = nf($p->price_list_cbt);
			} elseif ($idlokasi == 'Jakarta') {
				$row[] = $p->stok_jkt;
				//$row[] = $p->lok_jkt;
				$row[] = nf($p->price_list_jkt);
			} elseif ($idlokasi == 'Surabaya') {
				$row[] = $p->stok_sby;
				//$row[] = $p->lok_sby;
				$row[] = nf($p->price_list_sby);
			}
			$row[] = $p->id_part;
			$data[] = $row;
		}

		$output = array(
			"draw" => $_POST['draw'],
			"recordsTotal" => $this->Mod_estimasi_penawaran_service->count_all(),
			"recordsFiltered" => $this->Mod_estimasi_penawaran_service->count_filtered(),
			"data" => $data,
		);
		//output to json format
		echo json_encode($output);
	}
    public function list_operation()
    {
        // tarif mengikuti jenis bayar WO (Cash / Internal / Warranty / Goodwill)
        echo json_encode($this->Mod_operation_time->list_untuk_wo((string) $this->input->post('wo_no')));
    }
	//end cari operation
	public function cariKode($id)
	{
		$data = $this->Mod_estimasi_penawaran_service->get_part($id);
		echo json_encode($data);
	}
	public function prosesDetailPo()
	{
		$date = date("y-m");
		$ci_kons = get_instance();
		$query = "SELECT max(id_estimasi_penawaran) AS maxKode FROM tbl_wh_estimasi_penawaran WHERE id_estimasi_penawaran LIKE '%$date%'";
		$hasil = $ci_kons->db->query($query)->row_array();
		$noOrder = $hasil['maxKode'];
		$noUrut = (int)substr($noOrder, 5, 4);
		$noUrut++;
		$tahun = substr($date, 0, 2);
		$bulan = substr($date, 3, 2);
		$kode_po  = $tahun . '-' . $bulan . sprintf("%03s", $noUrut);
		$kode_ref = 'SV/TOP/' . $bulan . '/' . $tahun . '/' . sprintf("%03s", $noUrut);

		$data 	= $this->input->post();
		$data['harga_baru'] = $this->harga_server($data);
		$result = $this->Mod_estimasi_penawaran_service->insertDetailPo($kode_po, $kode_ref, $data);
		if ($result > 0) $this->diskon_otomatis($data['wo_no']);

		if ($result > 0) {
			$out['msg'] = show_ok_msg('Data  ditambahkan!', '20px');
		} else {
			$out['status'] = '';
			$out['msg'] = show_del_msg('Filed !', '20px');
		}
		echo json_encode($out);
	}
	/* ================= harga & diskon (v7) ================= */
	/** harga dari server: jasa = tarif XENTRY sesuai jenis bayar WO, part = price list lokasi user */
	private function harga_server(array $d)
	{
		$this->load->library('diskon');
		$posted = (float) str_replace(',', '', (string) ($d['harga_baru'] ?? 0));
		if (($d['jenis'] ?? '') === 'S') {
			$t = $this->diskon->tarif_jasa($d['no_part'] ?? '', $this->Mod_operation_time->ciw_wo($d['wo_no'] ?? ''), $d['nama_part'] ?? null, (int) ($d['id_ot'] ?? 0), $d['jumlah'] ?? null);
			return $t !== null ? $t : $posted;
		}
		$k = array('Cibitung' => 'price_list_cbt', 'Jakarta' => 'price_list_jkt', 'Surabaya' => 'price_list_sby');
		$kol = $k[(string) $this->session->userdata('lokasi')] ?? null;
		if ($kol) {
			$b = $this->db->select($kol . ' AS h', false)->get_where('tbl_wh_barang', array('no_part' => trim((string) ($d['no_part'] ?? ''))))->row();
			if ($b && (float) $b->h > 0) return (float) $b->h;
		}
		return $posted;
	}

	/** bila WO memakai diskon customer / group, hitung ulang setelah item ditambah */
	private function diskon_otomatis($wo_no)
	{
		$this->load->library('diskon');
		$w = $this->db->select('disc_cus, disc_grp, free_service, status_service')->get_where('tbl_after_sales', array('wo_no' => $wo_no))->row();
		// v19: WO free service / warranty -> harga part otomatis mengikuti DNP gudang
		if ($w && ($w->disc_cus === 'Y' || $w->disc_grp === 'Y' || Diskon::wo_fsp($w))) $this->diskon->terapkan_service($wo_no, null, null, false);
	}

	/** info diskon untuk panel di form estimasi (JSON) */
	public function infoDiskon()
	{
		$this->load->library('diskon');
		$wo = $this->db->get_where('tbl_after_sales', array('wo_no' => (string) $this->input->post('wo_no')))->row();
		if ( ! $wo) $this->json(array('status' => false, 'pesan' => 'WO tidak ditemukan'));
		$tgl = tgl_atau_hari_ini($wo->date_open_wo);
		$i = $this->diskon->info($wo->customer, $wo->customer_name, $tgl);
		$i['disc_cus'] = $wo->disc_cus; $i['disc_grp'] = $wo->disc_grp; $i['ciw'] = Diskon::$NAMA_TARIF[$wo->status_service] ?? $wo->status_service;
		$i['status'] = true;
		$this->json($i);
	}

	/** terapkan pilihan diskon (customer / group part / keduanya) + perbarui tarif jasa XENTRY */
	public function terapkanDiskon()
	{
		$this->load->library('diskon');
		$wo = (string) $this->input->post('wo_no');
		$n = $this->diskon->terapkan_service($wo, $this->input->post('disc_cus') === 'Y', $this->input->post('disc_grp') === 'Y', true);
		if ($n === false) $this->json(array('status' => false, 'pesan' => $this->diskon->error));
		$this->json(array('status' => true, 'pesan' => 'Harga & diskon diperbarui (' . $n . ' item).'));
	}

	/** daftar paket service aktif (JSON) */
	public function paketList()
	{
		$this->load->library('diskon');
		$rows = $this->db->select('p.id, p.kode, p.nama, p.keterangan, COUNT(i.id) AS n', false)->from('tbl_af_paket p')->join('tbl_af_paket_item i', 'i.id_paket = p.id', 'left')
			->where('p.aktif', 'Y')->group_by('p.id')->order_by('p.kode')->get()->result();
		$this->json(array('status' => true, 'data' => $rows));
	}

	/** tambahkan seluruh item paket (jasa + part) ke estimasi WO */
	public function tambahPaket()
	{
		$this->load->library('diskon');
		$wo = (string) $this->input->post('wo_no');
		$id = (int) $this->input->post('id_paket');
		if ( ! $this->db->where('wo_no', $wo)->count_all_results('tbl_after_sales')) $this->json(array('status' => false, 'pesan' => 'WO tidak ditemukan'));
		$items = $this->db->order_by('urut')->order_by('id')->get_where('tbl_af_paket_item', array('id_paket' => $id))->result();
		if ( ! $items) $this->json(array('status' => false, 'pesan' => 'Paket kosong / tidak ditemukan'));
		$k = array('Cibitung' => 'cbt', 'Jakarta' => 'jkt', 'Surabaya' => 'sby');
		$lok = $k[(string) $this->session->userdata('lokasi')] ?? 'cbt';
		$n = 0; $lewat = array();
		foreach ($items as $it) {
			$d = array('wo_no' => $wo, 'no_part' => $it->kode, 'nama_part' => $it->nama, 'jenis' => $it->jenis, 'jumlah' => (float) $it->qty, 'stok' => 0, 'satuan' => 'Hours', 'harga_baru' => 0);
			if ($it->jenis === 'S') {
				$o = $this->db->order_by('id_x', 'DESC')->get_where('tbl_after_sales_operation_time', array('code' => $it->kode))->row();
				if ($o) { if ($d['nama_part'] === '') $d['nama_part'] = $o->description; if ((float) $it->qty <= 0) $d['jumlah'] = (float) str_replace(',', '.', $o->duration); }
			} else {
				$b = $this->db->get_where('tbl_wh_barang', array('no_part' => $it->kode))->row();
				if ( ! $b) { $lewat[] = $it->kode; continue; }
				$d['nama_part'] = $d['nama_part'] ?: $b->nama_part; $d['satuan'] = $b->satuan; $d['stok'] = $b->{'stok_' . $lok}; $d['harga_baru'] = $b->{'price_list_' . $lok};
			}
			$d['harga_baru'] = $this->harga_server($d);
			list($kode_po, $kode_ref) = $this->kode_detail();
			$n += $this->Mod_estimasi_penawaran_service->insertDetailPo($kode_po, $kode_ref, $d) > 0 ? 1 : 0;
		}
		$this->diskon_otomatis($wo);
		$this->json(array('status' => true, 'pesan' => $n . ' item paket ditambahkan' . ($lewat ? '. Part tidak ada di master: ' . implode(', ', $lewat) : '.')));
	}

	/** nomor estimasi detail (format lama) */
	private function kode_detail()
	{
		$date = date("y-m");
		$hasil = $this->db->query("SELECT max(id_estimasi_penawaran) AS maxKode FROM tbl_wh_estimasi_penawaran WHERE id_estimasi_penawaran LIKE '%" . $this->db->escape_like_str($date) . "%'")->row_array();
		$noUrut = (int) substr((string) $hasil['maxKode'], 5, 4) + 1;
		$tahun = substr($date, 0, 2); $bulan = substr($date, 3, 2);
		return array($tahun . '-' . $bulan . sprintf("%03s", $noUrut), 'SV/TOP/' . $bulan . '/' . $tahun . '/' . sprintf("%03s", $noUrut));
	}

	public function updateDiskon()
	{
		$id = $_POST['id'];
		$diskon = $_POST['diskon'];
		$hrg_part = $_POST['hrg_part'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran_service->update_detailDiskon($id, $diskon, $hrg_part);
		//$this->load->view('body_repair/detail_estimasi', $data);
	}
	public function updateHarga()
	{
		$id = $_POST['id'];
		$hrg_part = $_POST['hrg_part'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran_service->update_detailHarga($id, $hrg_part);
		//$this->load->view('body_repair/detail_estimasi', $data);
	}
	public function updateDetailPo()
	{
		$id = $_POST['id'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran_service->update_detailPo($id, $this->input->post('jml_part'), 0, 0);
		//$this->load->view('body_repair/detail_estimasi', $data);
	}
	public function updateRemark()
	{
		$id = $_POST['id'];
		$remark = $_POST['remark'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran_service->update_remark($id, $remark);
	}
	public function update_serviceYes()
	{
		$id = $_POST['id'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran_service->update_yes($id);

		return $this->db->affected_rows();
		//return $data->row();
	}
	public function update_serviceNo()
	{
		$id = $_POST['id'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran_service->update_no($id);

		return $this->db->affected_rows();
		//return $data->row();
	}
	public function tambahKeterangan()
	{
		$id = $_POST['id'];
		$remark = $_POST['keterangan'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran_service->insertRemark($id, $remark);
	}
	public function tambahNote()
	{
		$id = $_POST['id'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran_service->insertNote($id);
	}
	public function prosesPo()
	{

		$sekarang = date("Y-m");
		$date = date("y-m");
		$ci_kons = get_instance();
		$query = "SELECT max(id_estimasi_penawaran) AS maxKode FROM tbl_af_estimasi_penawaran WHERE id_estimasi_penawaran LIKE '%$date%'";
		$hasil = $ci_kons->db->query($query)->row_array();
		$noOrder = $hasil['maxKode'];
		$noUrut = (int)substr($noOrder, 5, 4);
		$noUrut++;
		$tahun = substr($date, 0, 2);
		$bulan = substr($date, 3, 2);
		$kode_po  = $tahun . '-' . $bulan . sprintf("%03s", $noUrut);
		$kode_ref = 'SP/TOP/' . $bulan . '/' . $tahun . '/' . sprintf("%03s", $noUrut);

		$this->form_validation->set_rules('tgl_estimasi_penawaran', 'Tanggal Order', 'trim|required');
		$data 	= $this->input->post();
		if ($this->form_validation->run() == TRUE) {
			$result = $this->input->post();
			$date2 = $data['tgl_estimasi_penawaran'];

			$bea = $data['bea_kirim'];
			$bea_kirim = str_replace(",", "", $bea);

			$tgl2 = explode('-', $date2);
			$tgl_po_fix = $tgl2[2] . "-" . $tgl2[1] . "-" . $tgl2[0] . "";
			// v28: nomor SV/TOP/<lokasi>/<bln>/<thn>/<urut bulanan>; penawaran yang sudah ada diperbarui (tidak dobel)
			$this->load->library('gudang');
			$ada = $this->db->get_where('tbl_af_estimasi_penawaran', array('wo_no' => $data['wo_no']), 1)->row();
			if ($ada) { $kode_po = $ada->id_estimasi_penawaran; $kode_ref = $ada->kode_estimasi_penawaran; }
			else $kode_ref = $this->gudang->nomor_penawaran('SV', $tgl_po_fix);

			$data = array(
				'id_estimasi_penawaran'  	=> $kode_po,
				'wo_no'  	=> $data['wo_no'],
				'kode_estimasi_penawaran'   => $kode_ref,
				'tgl_estimasi_penawaran'  	=> $tgl_po_fix,
				'id_customer'	=> $data['kode_cus'],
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

			$updateWo = $this->Mod_estimasi_penawaran_service->updateWo($data['wo_no']);
			if ($ada) { unset($data['id_estimasi_penawaran'], $data['kode_estimasi_penawaran']); $this->db->where('wo_no', $ada->wo_no)->update('tbl_af_estimasi_penawaran', $data); }
			else $this->db->insert('tbl_af_estimasi_penawaran', $data);
			$this->db->where('wo_no', $this->input->post('wo_no'))->update('tbl_af_detail_estimasi_penawaran', array('kode_estimasi_penawaran' => $kode_ref));
			$data 	= $this->input->post();

			if ($result > 0) {
				$out['dataRef'] = $kode_ref;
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
		$id 				= $_POST['wo_no'];
		$data['dataDetail'] = $this->Mod_estimasi_penawaran_service->select_detail($id);
		$this->load->view('service/detail_estimasi_penawaran', $data);
	}
	public function tampilKeterangan()
	{
		$id 				= $_POST['wo_no'];
		$data['dataKet'] = $this->Mod_estimasi_penawaran_service->select_keterangan($id);
		$this->load->view('service/data_keterangan_estimasi', $data);
	}
	public function view()
	{
		$id = $this->input->post('id');
		$table = $this->input->post('table');
		$data['table'] = $table;
		$data['data_field'] = $this->db->field_data($table);
		$data['dataDetail'] = $this->Mod_estimasi_penawaran_service->view($id)->result_array();
		$this->load->view('service/detail_estimasi_penawaran', $data);
	}
	public function tampilDetailCache()
	{
		$id 				= $_GET['wo_no'];
		$data['dataDetail'] = $this->Mod_estimasi_penawaran_service->select_detail($id);
		$this->load->view('service/detail_estimasi_penawaran_cache', $data);
	}
	public function deleteDetail()
	{
		$idS = trim($_POST['id']);
		$kat = explode('|', $idS);
		$id = $kat[0];
		$spk = $kat[1];
		$validasi_jenis = $kat[2];
		$result = $this->Mod_estimasi_penawaran_service->deleteDetail_po($id, $spk, $validasi_jenis);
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
		$result = $this->Mod_estimasi_penawaran_service->deleteKeterangan_po($id);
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
	/** v28: cetak penawaran service memakai format yang sama dengan penawaran gudang */
	public function cetak()
	{
		$kat = explode('|', trim((string) $this->input->post('id')));
		$wo = $kat[0];
		$src = site_url('EstimasiPenawaranService/dokumen/' . rawurlencode($wo));
		$fid = 'frame-penawaran-sv-' . preg_replace('/[^a-z0-9]/i', '', $wo);
		echo '<div class="modal fade" id="cetak-po" role="dialog"><div class="modal-dialog modal-xl" role="document"><div class="modal-content" style="border:none">'
			. '<div class="modal-header py-2 bg-light"><h5 class="modal-title"><i class="fas fa-print mr-2 text-info"></i>Cetak Estimasi Penawaran Service <small class="text-muted">· WO ' . html_escape($wo) . '</small></h5>'
			. '<div class="ml-auto d-flex align-items-center" style="gap:.35rem">'
			. '<button type="button" class="btn btn-sm btn-info" onclick="var f=document.getElementById(\'' . $fid . '\');f.contentWindow.focus();f.contentWindow.print();"><i class="fas fa-print mr-1"></i> Cetak</button>'
			. '<a class="btn btn-sm btn-outline-secondary no-modal" target="_blank" href="' . $src . '"><i class="fas fa-external-link-alt mr-1"></i> Tab baru</a>'
			. '<button type="button" class="btn btn-sm btn-outline-dark" data-dismiss="modal"><i class="fas fa-times"></i></button></div></div>'
			. '<div class="modal-body p-0" style="background:#e9edf2"><iframe id="' . $fid . '" src="' . $src . '?modal=1" style="width:100%;height:78vh;border:0;display:block"></iframe></div>'
			. '<div class="modal-footer py-1 small text-muted justify-content-start">Atur printer: kertas A4, skala 100%, margin bawaan.</div></div></div></div>';
	}

	/** halaman cetak A4 penawaran service (template = penawaran gudang, ditambah baris jasa) */
	public function dokumen($wo = '')
	{
		$wo = rawurldecode((string) $wo);
		$this->load->model('service/Mod_lapservice');
		$use = $this->db->get_where('tbl_after_sales', array('wo_no' => $wo), 1)->row();
		if ( ! $use) show_error('Work order tidak ditemukan.', 404, 'Tidak ditemukan');
		$k = $this->db->get_where('tbl_af_estimasi_penawaran', array('wo_no' => $wo), 1)->row();
		if ( ! $k) $k = (object) array('id_estimasi_penawaran' => '', 'kode_estimasi_penawaran' => '(belum disimpan)', 'tgl_estimasi_penawaran' => date('Y-m-d'), 'id_customer' => $use->customer,
			'no_reg' => '', 'no_vin' => '', 'sales_design' => '', 'date_received' => '', 'millage' => '', 'engine_no' => '', 'acc_no' => '', 'received_by' => '', 'routing_no' => '', 'last_km' => '',
			'date_of_regis' => '', 'ppn' => '11', 'bea_kirim' => '0', 'user' => (string) $this->session->userdata('full_name'), 'deadline' => '');
		$k->use_on = $wo;
		$det = $this->db->select('d.*, k.kategori AS nama_kategori', false)->from('tbl_af_detail_estimasi_penawaran d')
			->join('tbl_wh_barang b', 'b.no_part = d.no_part', 'left')->join('tbl_wh_kategori k', 'k.id_kategori = b.kategori', 'left')
			->where('d.wo_no', $wo)->group_by('d.id_detail')->order_by("d.validasi_jenis = 'S'", 'DESC', false)->order_by('d.id_detail', 'ASC')->get()->result();
		$pr = $this->db->table_exists('tbl_after_sales_part_request') ? $this->db->order_by('id_request', 'ASC')->get_where('tbl_after_sales_part_request', array('wo_no' => $wo))->result() : array();
		$this->load->view('warehouse/cetak_penawaran', array('mode' => 'SV', 'k' => $k, 'det' => $det, 'note' => $this->Mod_estimasi_penawaran_service->select_keterangan($wo),
			'cus' => $this->db->get_where('tbl_customer', array('kode_cus' => $use->customer), 1)->row(), 'use' => $use, 'pr' => $pr, 'apl' => $this->Mod_lapservice->kop(),
			'modal' => (bool) $this->input->get('modal')));
	}

	/** v28: konsumen datang langsung -> buat appointment otomatis (WALK-IN) lalu langsung ke penawaran */
	public function walkin()
	{
		if ( ! $this->boleh('add')) $this->json(array('status' => false, 'pesan' => 'Tidak punya hak tambah.'), 403);
		$p = $this->input->post();
		$kode = trim((string) ($p['kode_cus'] ?? ''));
		$cus = $kode !== '' ? $this->db->get_where('tbl_customer', array('kode_cus' => $kode), 1)->row() : null;
		if ( ! $cus) $this->json(array('status' => false, 'pesan' => 'Pilih customer terlebih dahulu (customer baru: tambahkan di menu Customer).'));
		if (trim((string) ($p['licence_plate'] ?? '')) === '' && trim((string) ($p['vin'] ?? '')) === '') $this->json(array('status' => false, 'pesan' => 'Isi nomor polisi atau VIN kendaraan.'));
		$this->load->model('service/Mod_service_appointment');
		$user = (string) $this->session->userdata('full_name');
		$ok = $this->Mod_service_appointment->insertAppointment(array(
			'customer' => $cus->kode_cus . '|' . $cus->nama_cus, 'sa_name' => $user, 'pembuat' => $user, 'date_open_wo' => date('d-m-Y'), 'clockin' => date('H:i'),
			'licence_plate' => $p['licence_plate'] ?? '', 'vin' => $p['vin'] ?? '', 'vehicle_type' => $p['vehicle_type'] ?? '', 'mileage' => $p['mileage'] ?? '',
			'customer_complain' => $p['customer_complain'] ?? '', 'status_service' => $p['status_service'] ?? 'C', 'free_service' => ($p['free_service'] ?? 'N') === 'Y' ? 'Y' : 'N',
			'remark' => 'WALK-IN'));
		if ( ! $ok) $this->json(array('status' => false, 'pesan' => 'Gagal membuat data kendaraan masuk.'));
		$r = $this->db->select('wo_no, customer')->order_by('id', 'DESC')->get_where('tbl_after_sales', array('pembuat' => $user, 'remarks' => 'WALK-IN'), 1)->row();
		$this->json(array('status' => true, 'pesan' => 'Walk-in tercatat dengan WO ' . $r->wo_no . '. Silakan isi penawaran.', 'wo_no' => $r->wo_no, 'id' => $r->wo_no . '|' . $r->customer));
	}

	public function cetak_int()
	{
		$id 				= $_POST['id'];
		$data['dataPo'] = $this->Mod_estimasi_penawaran_service->select_by_id($id);
		$data['detailPo'] = $this->Mod_estimasi_penawaran_service->select_detail($id);

		echo show_my_print('service/modals/modal_cetak_estimasi_penawaran_internal', 'cetak-po-int', $data, ' modal-xl');
	}
}

if ( ! function_exists('tgl_atau_hari_ini')) {
	function tgl_atau_hari_ini($t) { return $t && substr((string) $t, 0, 4) !== '0000' && strtotime($t) !== false ? $t : date('Y-m-d'); }
}
