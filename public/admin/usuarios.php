<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'auth.php';
$usuario = requerirRol('administrador');
$conexion = db();
$rolesPermitidos = ['estudiante', 'docente', 'administrador'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf'] ?? '';
    if (!is_string($csrf) || !hash_equals(csrfToken(), $csrf)) {
        http_response_code(403);
        exit('La sesión del formulario ha vencido. Recarga la página.');
    }

    if (($_POST['accion'] ?? '') === 'eliminar') {
        $idEliminar = filter_var($_POST['usuario_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $errorEliminar = null;
        if (!$idEliminar || ($_POST['confirmacion'] ?? '') !== 'ELIMINAR') {
            $errorEliminar = 'Debes seleccionar una cuenta y escribir ELIMINAR para confirmar.';
        } elseif ($idEliminar === (int)$usuario['id']) {
            $errorEliminar = 'No puedes eliminar tu propia cuenta.';
        } else {
            try {
                $conexion->beginTransaction();
                $bloqueo = $conexion->query("SELECT id FROM roles WHERE nombre = 'administrador' FOR UPDATE");
                if ($bloqueo->fetchColumn() === false) {
                    throw new RuntimeException('Falta el rol administrador.');
                }
                $bloqueo->closeCursor();
                $actor = $conexion->prepare("SELECT u.id FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE u.id = ? AND u.activo = 1 AND r.nombre = 'administrador' FOR UPDATE");
                $actor->execute([$usuario['id']]);
                $actorValido = $actor->fetchColumn() !== false;
                $actor->closeCursor();
                if (!$actorValido) {
                    throw new DomainException('Ya no tienes permiso para eliminar usuarios.');
                }
                $consulta = $conexion->prepare('SELECT u.id, u.foto_perfil, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id = u.rol_id WHERE u.id = ? FOR UPDATE');
                $consulta->execute([$idEliminar]);
                $objetivo = $consulta->fetch(PDO::FETCH_ASSOC);
                $consulta->closeCursor();
                if (!$objetivo || !in_array($objetivo['rol'], ['estudiante', 'docente'], true)) {
                    throw new DomainException('La cuenta no existe o su rol está protegido.');
                }
                if (!empty($objetivo['foto_perfil'])) {
                    throw new DomainException('La cuenta tiene una foto de perfil. Retírala antes de eliminar la cuenta.');
                }
                // Bloquear las evaluaciones y clases del usuario.
                foreach (['evaluaciones', 'clases'] as $tabla) {
                    $consulta = $conexion->prepare("SELECT id FROM $tabla WHERE docente_id = ? FOR UPDATE");
                    $consulta->execute([$idEliminar]);
                    $consulta->fetchAll(PDO::FETCH_COLUMN);
                    $consulta->closeCursor();
                }
                $consulta = $conexion->prepare('SELECT documento_ruta, documento_eliminar_pendiente FROM solicitudes_docentes WHERE usuario_id = ? FOR UPDATE');
                $consulta->execute([$idEliminar]);
                $solicitud = $consulta->fetch(PDO::FETCH_ASSOC);
                $consulta->closeCursor();
                if ($solicitud && (!empty($solicitud['documento_ruta']) || !empty($solicitud['documento_eliminar_pendiente']))) {
                    throw new DomainException('La cuenta tiene documentos históricos. Deben gestionarse antes de eliminarla.');
                }
                // Las respuestas, los tokens de recuperación y el historial de la solicitud
                // se eliminan mediante las claves foráneas ON DELETE CASCADE existentes.
                foreach ([
                    // Eliminar intentos de evaluaciones propias.
                    'DELETE FROM intentos WHERE evaluacion_id IN (SELECT id FROM evaluaciones WHERE docente_id = ?)',

                    // Eliminar intentos personales.
                    'DELETE FROM intentos WHERE estudiante_id = ?',

                    // Eliminar inscripciones y contenido propio.
                    'DELETE FROM clase_estudiantes WHERE estudiante_id = ?',
                    'DELETE FROM evaluaciones WHERE docente_id = ?',
                    'DELETE FROM clases WHERE docente_id = ?',
                    'DELETE FROM banco_preguntas WHERE docente_id = ?',

                    // Eliminar solicitudes y registros personales.
                    'DELETE FROM solicitudes_docentes WHERE usuario_id = ?',
                    'DELETE FROM recuperacion_password WHERE usuario_id = ?',
                    'DELETE FROM auditoria WHERE usuario_id = ?',
                ] as $sql) {
                    $consulta = $conexion->prepare($sql);
                    if (!$consulta->execute([$idEliminar])) {
                        throw new RuntimeException('No se pudo eliminar un registro asociado.');
                    }
                }
                $consulta = $conexion->prepare('DELETE FROM usuarios WHERE id = ?');
                if (!$consulta->execute([$idEliminar]) || $consulta->rowCount() !== 1) {
                    throw new RuntimeException('No se pudo eliminar la cuenta.');
                }
                $registro = $conexion->prepare('INSERT INTO auditoria (usuario_id, accion, detalle) VALUES (?, ?, ?)');
                if (!$registro->execute([$usuario['id'], 'usuario_eliminado', 'ID eliminado: ' . $idEliminar . '; rol: ' . $objetivo['rol']])) {
                    throw new RuntimeException('No se pudo registrar la eliminación.');
                }
                $conexion->commit();
                $_SESSION['mensaje_roles'] = 'Usuario eliminado definitivamente.';
            } catch (DomainException $exception) {
                if ($conexion->inTransaction()) $conexion->rollBack();
                $errorEliminar = $exception->getMessage();
            } catch (Throwable $exception) {
                if ($conexion->inTransaction()) $conexion->rollBack();
                error_log('Error al eliminar usuario: ' . $exception->getMessage());
                $errorEliminar = 'No se pudo eliminar la cuenta. No se aplicaron cambios. Revisa sus registros asociados.';
            }
        }
        if ($errorEliminar !== null) {
            $_SESSION['error_usuarios'] = $errorEliminar;
        }
        header('Location: usuarios.php', true, 303);
        exit;
    }

    $id = filter_var($_POST['usuario_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $rol = $_POST['rol'] ?? null;
    if ($id === false || $id === null || !is_string($rol) || !in_array($rol, $rolesPermitidos, true)) {
        $_SESSION['mensaje_roles'] = 'Selecciona un usuario y un rol válidos.';
        header('Location: usuarios.php', true, 303);
        exit;
    }

    try {
        $conexion->beginTransaction();
        // Serializa los cambios de rol para proteger al último administrador activo.
        $bloqueo = $conexion->prepare("SELECT id FROM roles WHERE nombre = 'administrador' FOR UPDATE");
        $bloqueo->execute();
        if ($bloqueo->fetch() === false) {
            throw new RuntimeException('Falta el rol administrador.');
        }
        $actor = $conexion->prepare(
            "SELECT u.id FROM usuarios u JOIN roles r ON r.id = u.rol_id
             WHERE u.id = ? AND u.activo = 1 AND r.nombre = 'administrador' FOR UPDATE"
        );
        $actor->execute([$usuario['id']]);
        if ($actor->fetch() === false) {
            $conexion->rollBack();
            $_SESSION['mensaje_acceso'] = 'Ya no tienes permiso para administrar roles.';
            header('Location: ../login.html', true, 303);
            exit;
        }
        $consulta = $conexion->prepare(
            'SELECT u.id, u.activo, r.nombre AS rol FROM usuarios u
             JOIN roles r ON r.id = u.rol_id WHERE u.id = ? FOR UPDATE'
        );
        $consulta->execute([$id]);
        $cuenta = $consulta->fetch();
        $nuevoRol = $conexion->prepare('SELECT id FROM roles WHERE nombre = ?');
        $nuevoRol->execute([$rol]);
        $rolId = $nuevoRol->fetchColumn();

        if ($cuenta === false || $rolId === false) {
            $mensaje = 'El usuario o el rol seleccionado no existe.';
        } elseif ($cuenta['rol'] === $rol) {
            $mensaje = 'El usuario ya tiene ese rol.';
        } else {
            $puedeCambiar = true;
            if ($cuenta['rol'] === 'administrador' && (int)$cuenta['activo'] === 1 && $rol !== 'administrador') {
                $total = $conexion->query(
                    "SELECT COUNT(*) FROM usuarios u JOIN roles r ON r.id = u.rol_id
                     WHERE r.nombre = 'administrador' AND u.activo = 1"
                )->fetchColumn();
                if ((int)$total <= 1) {
                    $puedeCambiar = false;
                }
            }
            $solicitudAprobada = true;
            if ($rol === 'docente' && $cuenta !== false) {
                $solicitudAprobada = $conexion->prepare(
                    "SELECT 1 FROM solicitudes_docentes WHERE usuario_id = ? AND estado = 'aprobada'"
                );
                $solicitudAprobada->execute([$id]);
                $solicitudAprobada = $solicitudAprobada->fetchColumn() !== false;
            }
            if (!$solicitudAprobada) {
                $mensaje = 'Solo se puede asignar el rol docente después de aprobar su solicitud.';
            } elseif (!$puedeCambiar) {
                $mensaje = 'No se puede cambiar el rol del último administrador activo.';
            } else {
                $actualizar = $conexion->prepare('UPDATE usuarios SET rol_id = ? WHERE id = ?');
                $actualizar->execute([$rolId, $id]);
                $mensaje = 'Rol actualizado correctamente.';
            }
        }
        $conexion->commit();
    } catch (Throwable $exception) {
        if ($conexion->inTransaction()) {
            $conexion->rollBack();
        }
        error_log('Error al cambiar el rol: ' . $exception);
        http_response_code(500);
        exit('No se pudo actualizar el rol. Inténtalo más tarde.');
    }

    if ($id === (int)$usuario['id'] && $rol !== 'administrador' && $mensaje === 'Rol actualizado correctamente.') {
        $_SESSION['mensaje_acceso'] = 'Tu rol cambió. Entra a tu nuevo panel.';
        header('Location: ../login.html', true, 303);
        exit;
    }
    $_SESSION['mensaje_roles'] = $mensaje;
    header('Location: usuarios.php', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Método no permitido.');
}

$pagina = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
if ($pagina === false) {
    http_response_code(400);
    exit('Página no válida.');
}
$pagina = $pagina ?? 1;
try {
    $consulta = $conexion->prepare(
        'SELECT u.id, u.nombre, u.correo, u.activo, r.nombre AS rol
         FROM usuarios u JOIN roles r ON r.id = u.rol_id ORDER BY u.id LIMIT 31 OFFSET :inicio'
    );
    $consulta->bindValue(':inicio', ($pagina - 1) * 30, PDO::PARAM_INT);
    $consulta->execute();
    $usuarios = $consulta->fetchAll();
    $haySiguiente = count($usuarios) > 30;
    if ($haySiguiente) {
        array_pop($usuarios);
    }
} catch (Throwable $exception) {
    error_log('Error al consultar usuarios: ' . $exception);
    http_response_code(500);
    exit('No se pudieron consultar los usuarios. Inténtalo más tarde.');
}
$mensaje = $_SESSION['mensaje_roles'] ?? null;
unset($_SESSION['mensaje_roles']);
$error = $_SESSION['error_usuarios'] ?? null;
unset($_SESSION['error_usuarios']);
$titulo = 'Gestionar usuarios';
$scripts = ['../assets/js/admin-usuarios.js?v=20261205-v5'];
require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'dashboard.php';
