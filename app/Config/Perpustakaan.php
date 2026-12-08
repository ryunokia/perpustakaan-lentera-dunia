<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Perpustakaan extends BaseConfig
{
    public int $tarifDendaPerHari;

    public function __construct()
    {
        parent::__construct();
        $this->tarifDendaPerHari = max(1, (int) env('PERPUSTAKAAN_TARIF_DENDA_PER_HARI', 1000));
    }

    public array $aturanKeanggotaan = [
        's1' => [
            'label'            => 'S.1',
            'max_buku'         => 4,
            'masa_pinjam_hari' => 7,
            'bisa_perpanjang'  => true,
            'hari_perpanjang'  => 7,
        ],
        's1_skripsi' => [
            'label'            => 'S.1 (Skripsi)',
            'max_buku'         => 8,
            'masa_pinjam_hari' => 21,
            'bisa_perpanjang'  => false,
            'hari_perpanjang'  => 0,
        ],
        's2' => [
            'label'            => 'S.2',
            'max_buku'         => 6,
            'masa_pinjam_hari' => 7,
            'bisa_perpanjang'  => true,
            'hari_perpanjang'  => 7,
        ],
        's2_tesis' => [
            'label'            => 'S.2 (Tesis)',
            'max_buku'         => 10,
            'masa_pinjam_hari' => 21,
            'bisa_perpanjang'  => false,
            'hari_perpanjang'  => 0,
        ],
    ];
}