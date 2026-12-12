<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/includes/pruebas.php';

$usuario = requerirRol('administrador');

if (
    modoPruebasActivo() ||
    getenv('EVALUAEDU_PRUEBAS_LOCAL') === '1' ||
    isset($_SESSION['evaluaedu_prueba_usuario'])
) {
    http_response_code(403);
    exit('La personalización no está disponible en el modo de pruebas.');
}

$db = db();
$error = '';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $csrf = $_POST['csrf'] ?? '';

        if (!is_string($csrf) || !hash_equals(csrfToken(), $csrf)) {
            http_response_code(403);
            exit('Sesión vencida. Recarga la página.');
        }

        $cantidad = filter_var(
            $_POST['cantidad_nieve'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 10, 'max_range' => 100]]
        );

        $velocidad = $_POST['velocidad_nieve'] ?? '';
        $fecha = $_POST['fecha_fin'] ?? '';

        if ($cantidad === false || !in_array(
            $velocidad,
            ['suave', 'normal', 'rapida'],
            true
        )) {
            throw new DomainException('Configuración no válida.');
        }

        if (!is_string($fecha)) {
            throw new DomainException('Fecha no válida.');
        }

        if ($fecha !== '') {
            $f = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);

            if (!$f || $f->format('Y-m-d') !== $fecha) {
                throw new DomainException('Fecha no válida.');
            }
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
            throw new DomainException('Acceso no autorizado.');
        }

        $consulta = $db->prepare(
            "UPDATE personalizacion_plataforma SET
                navidad_activa = ?,
                nieve_activa = ?,
                cantidad_nieve = ?,
                velocidad_nieve = ?,
                copo_logo = ?,
                copo_favicon = ?,
                fecha_fin = ?
             WHERE id = 1"
        );

        $consulta->execute([
            isset($_POST['navidad_activa']) ? 1 : 0,
            isset($_POST['nieve_activa']) ? 1 : 0,
            $cantidad,
            $velocidad,
            isset($_POST['copo_logo']) ? 1 : 0,
            isset($_POST['copo_favicon']) ? 1 : 0,
            $fecha === '' ? null : $fecha
        ]);

        $db->commit();

        header('Location: personalizacion.php?guardado=1', true, 303);
        exit;
    }
} catch (DomainException $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    $error = $e->getMessage();
} catch (Throwable $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Personalizacion: ' . $e->getMessage());
    $error = 'No se pudo guardar la configuración.';
}

try {
    $preferencias = $db->query(
        'SELECT * FROM personalizacion_plataforma WHERE id = 1'
    )->fetch(PDO::FETCH_ASSOC);

    if (!$preferencias) {
        throw new RuntimeException('Configuración inexistente');
    }
} catch (Throwable $e) {
    http_response_code(503);
    exit('Primero debes instalar la migración de personalización V12.');
}

$titulo = 'Personalización';
$subtitulo = 'Configura la apariencia de EvaluaEdu.';
$seccion = 'personalizacion';
$vista = dirname(__DIR__, 2) . '/app/vistas/admin_personalizacion.php';

require dirname(__DIR__, 2) . '/app/dashboard.php';