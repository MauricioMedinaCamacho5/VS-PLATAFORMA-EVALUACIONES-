<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit;
}

$configuracion = [
    'activo' => false,
    'nieve' => false,
    'cantidad' => 65,
    'velocidad' => 'normal',
    'logo' => false,
    'favicon' => false
];

try {
    require_once dirname(__DIR__) . '/app/bootstrap.php';

    global $config;

    $conexion = modoPruebasActivo()
        ? conexionPruebasDirecta($config['db'])
        : db();

    $datos = $conexion->query(
        'SELECT navidad_activa, nieve_activa,
                cantidad_nieve, velocidad_nieve,
                copo_logo, copo_favicon, fecha_fin
         FROM personalizacion_plataforma
         WHERE id = 1'
    )->fetch(PDO::FETCH_ASSOC);

    if ($datos) {

        $hoy = new DateTimeImmutable(
            'now',
            new DateTimeZone('America/Bogota')
        );

        $vigente = empty($datos['fecha_fin']) ||
            $hoy->format('Y-m-d') <= $datos['fecha_fin'];

        $activo = (int)$datos['navidad_activa'] === 1
            && $vigente;

        $configuracion = [
            'activo' => $activo,
            'nieve' => $activo &&
                (int)$datos['nieve_activa'] === 1,
            'cantidad' => max(10, min(
                100, (int)$datos['cantidad_nieve']
            )),
            'velocidad' => in_array(
                $datos['velocidad_nieve'],
                ['suave', 'normal', 'rapida'],
                true
            ) ? $datos['velocidad_nieve'] : 'normal',
            'logo' => $activo &&
                (int)$datos['copo_logo'] === 1,
            'favicon' => $activo &&
                (int)$datos['copo_favicon'] === 1
        ];
    }

} catch (Throwable $e) {
    error_log('Personalizacion publica: ' . $e->getMessage());
    http_response_code(503);
}

echo json_encode(
    $configuracion,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);