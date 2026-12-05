<?php
declare(strict_types=1);

// Completa la copia en htdocs/evaluaciones-config/, protegida por .htaccess.
return [
    'environment' => 'production',
    'allow_public_teacher_registration' => false,
    'allow_teacher_applications' => true,
    'teacher_document_storage_enabled' => false,
    'teacher_documents_dir' => '',
    'app_url' => 'https://evaluaedu.infy.click',
    'db' => [
        'host' => 'REEMPLAZAR_HOST_MYSQL_DE_INFINITYFREE',
        'port' => 3306,
        'name' => 'REEMPLAZAR_NOMBRE_DE_BASE',
        'user' => 'REEMPLAZAR_USUARIO_DE_BASE',
        'password' => '',
    ],
    'privacy_notice' => '',
    'gemini' => [
        'api_key' => '',
        'modelo' => 'gemini-3.1-flash-lite',
    ],
];
