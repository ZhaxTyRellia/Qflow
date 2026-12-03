<?php
declare(strict_types=1);

$rootDir = dirname(__DIR__);

return [
    'app_name'        => 'Qflow',
    'app_version'     => '1.0.0',
    'developer_name'  => 'Zhax Ty Rellia',
    'developer_company' => 'Mesin Antrian Surabaya',
    'developer_website' => 'https://www.mesinantrian.co.id',
    'timezone'        => 'Asia/Jakarta',
    'root_dir'        => $rootDir,
    'storage_dir'     => $rootDir . DIRECTORY_SEPARATOR . 'storage',
    'db_path'         => $rootDir . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'qflow.sqlite',
    'public_key_path' => $rootDir . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'master_public.pem',
    'audio_dir'       => $rootDir . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'audio',
    'uploads_dir'     => $rootDir . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads',
    'ads_dir'         => $rootDir . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'ads',
    'corporate_dir'   => $rootDir . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'corporate',
    'templates_dir'   => $rootDir . DIRECTORY_SEPARATOR . 'templates',
];
