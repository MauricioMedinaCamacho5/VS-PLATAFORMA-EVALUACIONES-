<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'clases.php';
$usuario = requerirRol('docente');
$docenteId = (int)$usuario['id'];
$db = db();

$claseRecibida = $_GET['clase'] ?? '';
$estudianteRecibido = $_GET['estudiante'] ?? '';
$intentoRecibido = $_GET['intento'] ?? '';
$claseId = is_string($claseRecibida) ? leerId($claseRecibida) : null;
$estudianteId = is_string($estudianteRecibido) ? leerId($estudianteRecibido) : null;
$intentoId = $intentoRecibido === ''
    ? null
    : (is_string($intentoRecibido) ? leerId($intentoRecibido) : null);

if ($claseId === null || $estudianteId === null || ($intentoRecibido !== '' && $intentoId === null)) {
    redirigirConMensaje('clases.php', 'La clase, el estudiante o el intento solicitado no es válido.', 'danger');
}

$volverResultados = 'resultados_estudiante.php?clase=' . $claseId . '&estudiante=' . $estudianteId;
try {
    $clase = buscarClasePropia($db, $claseId, $docenteId);
    if ($clase === null) {
        redirigirConMensaje('clases.php', 'La clase no existe o no te pertenece.', 'danger');
    }

    $consulta = $db->prepare(
        'SELECT u.id, u.nombre, u.correo, u.activo, ce.unido_en
         FROM clase_estudiantes ce
         JOIN usuarios u ON u.id = ce.estudiante_id
         WHERE ce.clase_id = ? AND ce.estudiante_id = ?'
    );
    $consulta->execute([$claseId, $estudianteId]);
    $estudiante = $consulta->fetch();
    if ($estudiante === false) {
        redirigirConMensaje('clase.php?id=' . $claseId, 'Ese estudiante no pertenece a esta clase.', 'danger');
    }

    $consulta = $db->prepare(
        "SELECT i.id, i.numero, i.enviado_en, i.nota, e.id AS evaluacion_id, e.titulo, e.nota_minima
         FROM intentos i
         JOIN evaluaciones e ON e.id = i.evaluacion_id
         JOIN evaluacion_clases ec ON ec.evaluacion_id = e.id AND ec.clase_id = ?
         JOIN clase_estudiantes ce ON ce.clase_id = ec.clase_id AND ce.estudiante_id = i.estudiante_id
         WHERE e.docente_id = ? AND i.estudiante_id = ?
             AND i.estado = 'calificado' AND i.nota IS NOT NULL
         ORDER BY i.enviado_en DESC, i.id DESC"
    );
    $consulta->execute([$claseId, $docenteId, $estudianteId]);
    $resultadosEstudiante = $consulta->fetchAll();

    $detalleIntento = null;
    $detallePreguntas = [];
    if ($intentoId !== null) {
        $consulta = $db->prepare(
            "SELECT i.id, i.numero, i.enviado_en, i.nota, e.id AS evaluacion_id, e.titulo, e.nota_minima
             FROM intentos i
             JOIN evaluaciones e ON e.id = i.evaluacion_id
             JOIN evaluacion_clases ec ON ec.evaluacion_id = e.id AND ec.clase_id = ?
             JOIN clase_estudiantes ce ON ce.clase_id = ec.clase_id AND ce.estudiante_id = i.estudiante_id
             WHERE i.id = ? AND e.docente_id = ? AND i.estudiante_id = ?
                 AND i.estado = 'calificado' AND i.nota IS NOT NULL"
        );
        $consulta->execute([$claseId, $intentoId, $docenteId, $estudianteId]);
        $detalleIntento = $consulta->fetch();
        if ($detalleIntento === false) {
            redirigirConMensaje($volverResultados, 'Ese intento no existe o no corresponde a esta clase.', 'danger');
        }

        $consulta = $db->prepare(
            'SELECT p.enunciado, p.tipo, p.puntaje, p.respuesta_corta,
                    r.texto AS respuesta_texto, respuesta.texto AS respuesta_opcion,
                    correcta.texto AS opcion_correcta, r.puntaje_obtenido
             FROM preguntas p
             LEFT JOIN respuestas r ON r.pregunta_id = p.id AND r.intento_id = ?
             LEFT JOIN opciones respuesta ON respuesta.id = r.opcion_id AND respuesta.pregunta_id = p.id
             LEFT JOIN opciones correcta ON correcta.pregunta_id = p.id AND correcta.correcta = 1
             WHERE p.evaluacion_id = ? ORDER BY p.posicion, p.id'
        );
        $consulta->execute([$intentoId, $detalleIntento['evaluacion_id']]);
        $detallePreguntas = $consulta->fetchAll();
    }
} catch (Throwable $exception) {
    error_log('Error al consultar resultados del estudiante en clase: ' . $exception);
    http_response_code(500);
    exit('No se pudieron consultar los resultados. Inténtalo más tarde.');
}

$formatearNota = static fn(float $nota): string => rtrim(rtrim(number_format($nota, 2, ',', '.'), '0'), ',');
$mensaje = tomarMensaje();
$titulo = 'Resultados del estudiante';
$subtitulo = $clase['nombre'];
$seccion = 'clases';
$vista = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'vistas'
    . DIRECTORY_SEPARATOR . 'docente_resultados_estudiante.php';
require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'dashboard.php';
