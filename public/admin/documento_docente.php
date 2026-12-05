<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'docentes.php';

$admin = requerirRol('administrador');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    http_response_code(400);
    exit('Solicitud no válida.');
}

$consulta = db()->prepare(
    'SELECT s.usuario_id, s.documento_ruta, s.documento_mime, s.estado
     FROM solicitudes_docentes s WHERE s.id = ?'
);
$consulta->execute([$id]);
$documento = $consulta->fetch();
if ($documento === false
    || in_array($documento['estado'], ['aprobada', 'rechazada'], true)
    || !is_string($documento['documento_ruta'])) {
    http_response_code(404);
    exit('El documento no está disponible.');
}
if ((int)$documento['usuario_id'] === (int)$admin['id']) {
    http_response_code(403);
    exit('No puedes consultar documentos de tu propia solicitud.');
}

$directory = directorioPrivadoDocumentosDocentes();
$filename = $documento['documento_ruta'];
$allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
if ($directory === null
    || !preg_match('/\A[a-f0-9]{48}\.(?:pdf|jpg|png)\z/', $filename)
    || !in_array($documento['documento_mime'], $allowedMimes, true)) {
    http_response_code(404);
    exit('El documento no está disponible.');
}
$path = $directory . DIRECTORY_SEPARATOR . $filename;
$realDirectory = realpath($directory);
$realPath = realpath($path);
if ($realDirectory === false
    || $realPath === false
    || !is_file($realPath)
    || is_link($path)
    || !str_starts_with($realPath, rtrim($realDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
    http_response_code(404);
    exit('El documento no está disponible.');
}

$conexion = db();
$conexion->beginTransaction();
try {
    registrarHistorialSolicitudDocente($conexion, (int)$id, (int)$admin['id'], 'documento_consultado');
    $auditoria = $conexion->prepare(
        'INSERT INTO auditoria (usuario_id, evaluacion_id, accion, detalle)
         VALUES (?, NULL, ?, ?)'
    );
    $auditoria->execute([
        (int)$admin['id'],
        'solicitud_docente_documento_consultado',
        json_encode(['solicitud_id' => (int)$id], JSON_UNESCAPED_UNICODE),
    ]);
    $conexion->commit();
} catch (Throwable $exception) {
    if ($conexion->inTransaction()) {
        $conexion->rollBack();
    }
    error_log('No se pudo registrar la consulta de evidencia docente.');
    http_response_code(500);
    exit('No se pudo registrar la consulta del documento.');
}

$size = filesize($realPath);
if ($size === false) {
    http_response_code(500);
    exit('No se pudo leer el documento.');
}
header('Content-Type: ' . $documento['documento_mime']);
header('Content-Disposition: attachment; filename="evidencia-docente.' . pathinfo($filename, PATHINFO_EXTENSION) . '"');
header('Content-Length: ' . $size);
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
readfile($realPath);
exit;
