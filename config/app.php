<?php

declare(strict_types=1);

return [
    'name' => 'SampahApp',
    'tagline' => 'SIM Pengelolaan Sampah Sukaluyu',
    'version' => '1.0.0',
    'timezone' => 'Asia/Jakarta',
    'base_url' => '',
    'wilayah_default' => 'Kelurahan Sukaluyu, Kec. Cibeunying Kaler',
    'nav' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => '/'],
        ['key' => 'rekap-rt', 'label' => 'Rekap RT', 'href' => '/#rekap-rt'],
        ['key' => 'sarana', 'label' => 'Sarana', 'href' => '/#sarana'],
        ['key' => 'jadwal', 'label' => 'Jadwal', 'href' => '/#jadwal'],
    ],
];
