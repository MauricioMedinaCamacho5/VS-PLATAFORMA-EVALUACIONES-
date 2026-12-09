<?php
declare(strict_types=1);

// Administrador: gestión de clases e instituciones.

require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'clases.php';
$usuario = requerirRol('administrador');
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? '';

    if (!is_string($csrf) || !hash_equals(csrfToken(), $csrf)) {
        http_response_code(403);
        exit('La sesión ha vencido. Recarga la página.');
    }

    $accion = $_POST['accion'] ?? '';
    $id = leerId($_POST['id'] ?? null);

    try {
        if (!$id) {
            throw new DomainException('Identificador no válido.');
        }

        $db->beginTransaction();

        $actor = $db->prepare(
            "SELECT u.id FROM usuarios u
             JOIN roles r ON r.id = u.rol_id
             WHERE u.id = ? AND u.activo = 1
             AND r.nombre = 'administrador' FOR UPDATE"
        );

        $actor->execute([$usuario['id']]);
        $autorizado = $actor->fetchColumn() !== false;
        $actor->closeCursor();

        if (!$autorizado) {
            throw new DomainException('No tienes permiso para realizar esta acción.');
        }

        switch ($accion) {
            case 'editar_clase':

                $nombre = trim((string)($_POST['nombre'] ?? ''));
                $descripcion = trim((string)($_POST['descripcion'] ?? ''));
                $color = (string)($_POST['color'] ?? '');
                $docenteId = leerId($_POST['docente_id'] ?? null);
                $institucionId = leerId($_POST['institucion_id'] ?? null);

                if ($nombre === '' || mb_strlen($nombre) > 150) {
                    throw new DomainException('Escribe un nombre válido para la clase.');
                }

                if (mb_strlen($descripcion) > 2000) {
                    throw new DomainException('La descripción admite hasta 2000 caracteres.');
                }

                if (!isset(COLORES_CLASE[$color])) {
                    throw new DomainException('Selecciona un color válido.');
                }

                $consulta = $db->prepare(
                    'SELECT id, docente_id FROM clases WHERE id = ? FOR UPDATE'
                );
                $consulta->execute([$id]);
                $claseActual = $consulta->fetch();
                $consulta->closeCursor();

                if (!$claseActual) {
                    throw new DomainException('La clase no existe.');
                }

                if (!$docenteId) {
                    throw new DomainException('Selecciona un responsable válido.');
                }

                if ((int)$claseActual['docente_id'] !== (int)$docenteId) {
                    $consulta = $db->prepare(
                        "SELECT u.id FROM usuarios u
                         JOIN roles r ON r.id = u.rol_id
                         WHERE u.id = ? AND u.activo = 1
                         AND r.nombre = 'docente' FOR UPDATE"
                    );

                    $consulta->execute([$docenteId]);
                    $docenteValido = $consulta->fetchColumn() !== false;
                    $consulta->closeCursor();

                    if (!$docenteValido) {
                        throw new DomainException('Selecciona un docente activo.');
                    }

                    $consulta = $db->prepare(
                        'SELECT evaluacion_id FROM evaluacion_clases
                         WHERE clase_id = ? LIMIT 1 FOR UPDATE'
                    );

                    $consulta->execute([$id]);
                    $tieneEvaluaciones = $consulta->fetchColumn() !== false;
                    $consulta->closeCursor();

                    if ($tieneEvaluaciones) {
                        throw new DomainException(
                            'No se puede cambiar el docente mientras existan evaluaciones vinculadas.'
                        );
                    }
                }

                if ($institucionId !== null) {
                    $consulta = $db->prepare(
                        'SELECT id FROM instituciones WHERE id = ? FOR UPDATE'
                    );

                    $consulta->execute([$institucionId]);
                    $institucionValida = $consulta->fetchColumn() !== false;
                    $consulta->closeCursor();

                    if (!$institucionValida) {
                        throw new DomainException('La institución no existe.');
                    }
                }

                $consulta = $db->prepare(
                    'UPDATE clases
                     SET nombre = ?, descripcion = ?, color = ?,
                         docente_id = ?, institucion_id = ?
                     WHERE id = ?'
                );

                $consulta->execute([
                    $nombre,
                    $descripcion,
                    $color,
                    $docenteId,
                    $institucionId,
                    $id
                ]);

                $mensajeOperacion = 'Clase actualizada correctamente.';
                break;

            case 'eliminar_clase':

                if (($_POST['confirmacion'] ?? '') !== 'ELIMINAR') {
                    throw new DomainException('Escribe ELIMINAR para confirmar.');
                }

                $consulta = $db->prepare(
                    'SELECT id FROM clases WHERE id = ? FOR UPDATE'
                );
                $consulta->execute([$id]);
                $existe = $consulta->fetchColumn() !== false;
                $consulta->closeCursor();

                if (!$existe) {
                    throw new DomainException('La clase ya no existe.');
                }

                $db->prepare(
                    'DELETE FROM evaluacion_clases WHERE clase_id = ?'
                )->execute([$id]);

                $db->prepare(
                    'DELETE FROM clase_estudiantes WHERE clase_id = ?'
                )->execute([$id]);

                $db->prepare(
                    'DELETE FROM clases WHERE id = ?'
                )->execute([$id]);

                $mensajeOperacion = 'Clase eliminada definitivamente. Se conservaron las evaluaciones y sus resultados.';
                break;

            case 'editar_institucion':

                $nombre = trim((string)($_POST['nombre'] ?? ''));

                if ($nombre === '' || mb_strlen($nombre) > 150) {
                    throw new DomainException('Escribe un nombre válido.');
                }

                $consulta = $db->prepare(
                    'SELECT id FROM instituciones WHERE id = ? FOR UPDATE'
                );
                $consulta->execute([$id]);
                $existe = $consulta->fetchColumn() !== false;
                $consulta->closeCursor();

                if (!$existe) {
                    throw new DomainException('La institución no existe.');
                }

                $consulta = $db->prepare(
                    'SELECT id FROM instituciones
                     WHERE nombre = ? AND id <> ?'
                );
                $consulta->execute([$nombre, $id]);
                $duplicada = $consulta->fetchColumn() !== false;
                $consulta->closeCursor();

                if ($duplicada) {
                    throw new DomainException('Ya existe una institución con ese nombre.');
                }

                $db->prepare(
                    'UPDATE instituciones SET nombre = ? WHERE id = ?'
                )->execute([$nombre, $id]);

                $mensajeOperacion = 'Institución actualizada correctamente.';
                break;

            case 'eliminar_institucion':

                if (($_POST['confirmacion'] ?? '') !== 'ELIMINAR') {
                    throw new DomainException('Escribe ELIMINAR para confirmar.');
                }

                $consulta = $db->prepare(
                    'SELECT id FROM instituciones WHERE id = ? FOR UPDATE'
                );
                $consulta->execute([$id]);
                $existe = $consulta->fetchColumn() !== false;
                $consulta->closeCursor();

                if (!$existe) {
                    throw new DomainException('La institución no existe.');
                }

                $consulta = $db->prepare(
                    'SELECT id FROM clases
                     WHERE institucion_id = ? LIMIT 1 FOR UPDATE'
                );
                $consulta->execute([$id]);
                $tieneClases = $consulta->fetchColumn() !== false;
                $consulta->closeCursor();

                if ($tieneClases) {
                    throw new DomainException(
                        'La institución tiene clases asociadas. Cámbialas de institución primero.'
                    );
                }

                $db->prepare(
                    'DELETE FROM instituciones WHERE id = ?'
                )->execute([$id]);

                $mensajeOperacion = 'Institución eliminada definitivamente.';
                break;

            default:
                throw new DomainException('Operación no permitida.');
        }

        registrarAuditoria(
            $db,
            (int)$usuario['id'],
            null,
            $accion,
            ['id' => $id]
        );

        $db->commit();

        $_SESSION['mensaje_admin_clases'] = $mensajeOperacion;

    } catch (DomainException $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        $_SESSION['error_admin_clases'] = $exception->getMessage();

    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        error_log('Administración de clases: ' . $exception->getMessage());

        $_SESSION['error_admin_clases'] =
            'No se pudo completar la operación. No se aplicaron los cambios.';
    }

    header('Location: clases.php', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Método no permitido.');
}

$mensaje = $_SESSION['mensaje_admin_clases'] ?? null;
$error = $_SESSION['error_admin_clases'] ?? null;

unset($_SESSION['mensaje_admin_clases']);
unset($_SESSION['error_admin_clases']);

$claseDetalle = null;
$institucionDetalle = null;
$estudiantesClase = [];

$editarClase = leerId($_GET['editar'] ?? null);
$verClase = leerId($_GET['ver'] ?? null);
$editarInstitucion = leerId($_GET['editar_institucion'] ?? null);


$filtro = $_GET['institucion'] ?? '';
$filtroId = $filtro === 'ninguna' ? 'ninguna' : leerId($filtro);

try {
    $totales = $db->query(
        "SELECT (SELECT COUNT(*) FROM clases) AS clases,
                (SELECT COUNT(*) FROM instituciones) AS instituciones,
                (SELECT COUNT(DISTINCT docente_id) FROM clases) AS docentes,
                (SELECT COUNT(DISTINCT estudiante_id) FROM clase_estudiantes) AS estudiantes"
    )->fetch();

    $instituciones = $db->query(
        'SELECT i.id, i.nombre, COUNT(c.id) AS clases, COUNT(DISTINCT c.docente_id) AS docentes
         FROM instituciones i LEFT JOIN clases c ON c.institucion_id = i.id
         GROUP BY i.id, i.nombre ORDER BY i.nombre'
    )->fetchAll();

    $docentes = $db->query(
        "SELECT u.id, u.nombre, u.correo, u.activo, COUNT(c.id) AS clases,
                (SELECT COUNT(*) FROM evaluaciones e WHERE e.docente_id = u.id) AS evaluaciones
         FROM usuarios u JOIN roles r ON r.id = u.rol_id
         LEFT JOIN clases c ON c.docente_id = u.id
         WHERE r.nombre = 'docente'
         GROUP BY u.id, u.nombre, u.correo, u.activo ORDER BY u.nombre"
    )->fetchAll();

    $sql = 'SELECT c.id, c.nombre, c.descripcion, c.docente_id, c.institucion_id, c.color, c.codigo_union, c.codigo_activo, c.creado_en,
                   i.nombre AS institucion, u.nombre AS docente,
                   (SELECT COUNT(*) FROM clase_estudiantes ce WHERE ce.clase_id = c.id) AS estudiantes,
                   (SELECT COUNT(*) FROM evaluacion_clases ec WHERE ec.clase_id = c.id) AS evaluaciones
            FROM clases c JOIN usuarios u ON u.id = c.docente_id
            LEFT JOIN instituciones i ON i.id = c.institucion_id';
    if ($filtroId === 'ninguna') {
        $consulta = $db->prepare($sql . ' WHERE c.institucion_id IS NULL ORDER BY c.nombre');
        $consulta->execute();
    } elseif ($filtroId !== null) {
        $consulta = $db->prepare($sql . ' WHERE c.institucion_id = ? ORDER BY c.nombre');
        $consulta->execute([$filtroId]);
    } else {
        $consulta = $db->prepare($sql . ' ORDER BY i.nombre IS NULL, i.nombre, c.nombre');
        $consulta->execute();
    }
    $clases = $consulta->fetchAll();
    if ($editarClase || $verClase) {
        $consulta = $db->prepare(
            'SELECT c.*, u.nombre AS docente
             FROM clases c JOIN usuarios u ON u.id = c.docente_id
             WHERE c.id = ?'
        );

        $consulta->execute([$editarClase ?: $verClase]);
        $claseDetalle = $consulta->fetch() ?: null;
        $consulta->closeCursor();

        if (!$claseDetalle) {
            $error = 'No se encontró la clase.';
        }

        if ($verClase && $claseDetalle) {
            $consulta = $db->prepare(
                'SELECT u.nombre, u.correo, u.activo, ce.unido_en
                 FROM clase_estudiantes ce
                 JOIN usuarios u ON u.id = ce.estudiante_id
                 WHERE ce.clase_id = ?
                 ORDER BY u.nombre'
            );

            $consulta->execute([$verClase]);
            $estudiantesClase = $consulta->fetchAll();
        }
    }

    if ($editarInstitucion) {
        $consulta = $db->prepare(
            'SELECT id, nombre FROM instituciones WHERE id = ?'
        );
        $consulta->execute([$editarInstitucion]);
        $institucionDetalle = $consulta->fetch() ?: null;

        if (!$institucionDetalle) {
            $error = 'No se encontró la institución.';
        }
    }

} catch (Throwable $exception) {
    error_log('Error al consultar clases (administrador): ' . $exception);
    http_response_code(500);
    exit('No se pudieron consultar las clases. Inténtalo más tarde.');
}

$estadisticas = [
    ['Clases', (int)$totales['clases'], 'bi-easel', 'stat-azul'],
    ['Instituciones', (int)$totales['instituciones'], 'bi-building', 'stat-verde'],
    ['Docentes con clases', (int)$totales['docentes'], 'bi-person-badge', 'stat-naranja'],
    ['Estudiantes inscritos', (int)$totales['estudiantes'], 'bi-people', 'stat-celeste'],
];
$titulo = 'Gestionar clases';
$subtitulo = 'Todas las clases de la plataforma, por institución y docente.';
$seccion = 'clases';
$vista = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'vistas'
    . DIRECTORY_SEPARATOR . 'admin_clases.php';
require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'dashboard.php';
