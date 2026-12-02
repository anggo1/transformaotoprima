<?php
defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'libraries/Lapwh_report.php';

/** Report Per Barang — kerangka report gudang v14 (lihat libraries/Lapwh_report.php & models/warehouse/Mod_lapwh.php) */
class ReportWhPerbarang extends MY_Controller
{
    use Lapwh_report;
    protected $rep = 'perbarang';
}
