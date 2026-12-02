<?php
defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'libraries/Lapwh_report.php';

/** List PO Masuk (pesanan customer) — kerangka report gudang v14 (lihat libraries/Lapwh_report.php & models/warehouse/Mod_lapwh.php) */
class ReportWhPoMasuk extends MY_Controller
{
    use Lapwh_report;
    protected $rep = 'po_masuk';
}
