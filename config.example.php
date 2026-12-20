<?php
// Salin file ini menjadi config.php, lalu isi. JANGAN kumpulkan config.php (berisi API key).
return [
    'db' => [
        'host'  => '127.0.0.1',
        'nama'  => 'laundry',
        'user'  => 'root',
        'sandi' => '',
    ],
    'ai' => [
        'url'     => 'https://omni.ib-center.com/v1/chat/completions',
        'key'     => 'ISI_API_KEY_DI_RUANG_UJIAN',   // hanya dipakai di server (inc/ai.php)
        'model'   => 'ISI_NAMA_MODEL_DI_RUANG_UJIAN',
        'timeout' => 20,
    ],
];
