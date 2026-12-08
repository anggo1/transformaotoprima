<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH . 'controllers/InvoiceLihat.php';

/** v28: After Sales > Invoice & Faktur Pajak (Work Order) */
class InvoiceService extends InvoiceLihat
{
    protected $sumber = array('WO');
    protected $judul = 'Invoice & Faktur Pajak (After Sales)';
}
