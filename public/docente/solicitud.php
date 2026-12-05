<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
require_once dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'docentes.php';

$usuario = requerirSolicitudDocente();
$conexion = db();
$solicitud = cargarSolicitudDocente($conexion, (int)$usuario['id']);
if ($solicitud === false) {
    http_response_code(404);
    exit('No se encontró la solicitud docente.');
}
$consultaHistorial = $conexion->prepare(
    'SELECT h.accion, h.observacion, h.creado_en, a.nombre AS actor
     FROM solicitudes_docentes_historial h
     LEFT JOIN usuarios a ON a.id = h.actor_usuario_id
     WHERE h.solicitud_id = ?
       AND h.accion IN (\'correo_confirmado\', \'correcciones_solicitadas\', \'correcciones_enviadas\', \'aprobada\', \'rechazada\')
     ORDER BY h.creado_en DESC'
);
$consultaHistorial->execute([(int)$solicitud['id']]);
$historialSolicitud = $consultaHistorial->fetchAll();
$cargaDocumentoDisponible = cargasDocumentosDocentesHabilitadas();
$titulo = 'Solicitud docente';
$subtitulo = 'Estado y verificación de tu vinculación educativa';
$seccion = 'solicitud_docente';
$vista = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR
    . 'vistas' . DIRECTORY_SEPARATOR . 'docente_solicitud.php';
$scripts = ['../assets/js/solicitudes-docentes.js?v=docente-aprobacion-20261204-v2', '../assets/js/solicitud-docente.js?v=docente-aprobacion-20261204-v2'];
require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'dashboard.php';
