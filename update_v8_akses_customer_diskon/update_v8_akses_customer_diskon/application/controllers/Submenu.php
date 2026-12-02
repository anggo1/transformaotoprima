<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Submenu kini dikelola di halaman Struktur Menu (menu induk + submenu dalam satu pohon). */
class Submenu extends MY_Controller
{
    public function index() { redirect('menu'); }
    public function _remap($m) { redirect('menu'); }
}
