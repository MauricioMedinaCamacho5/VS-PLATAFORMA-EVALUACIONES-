<?php
declare(strict_types=1);

// Plantilla común de los paneles (administrador, docente y estudiante).
// Variables: $usuario, $titulo y, según la página, $subtitulo, $seccion, $vista, $descripcion
// o los datos de gestión de roles ($usuarios, $mensaje, $pagina, $haySiguiente).

function escapar(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Iniciales para el avatar: primera letra de las dos primeras palabras ("Mauricio Medina" → "MM"). */
function iniciales(string $nombre): string
{
    $palabras = preg_split('/\s+/u', trim($nombre), -1, PREG_SPLIT_NO_EMPTY) ?: ['?'];
    $letras = mb_substr($palabras[0], 0, 1, 'UTF-8');
    if (isset($palabras[1])) {
        $letras .= mb_substr($palabras[1], 0, 1, 'UTF-8');
    }
    return mb_strtoupper($letras, 'UTF-8');
}

// Identificación visual de pruebas: nunca concede permisos de acceso.
$entornoPruebasLocal = PHP_SAPI === 'cli-server'
    && getenv('EVALUAEDU_PRUEBAS_LOCAL') === '1'
    && ($_SERVER['REMOTE_ADDR'] ?? '') === '127.0.0.1'
    && ($_SERVER['HTTP_HOST'] ?? '') === '127.0.0.1:8001'
    && !isset($_SERVER['HTTP_FORWARDED'])
    && !isset($_SERVER['HTTP_X_FORWARDED_FOR'])
    && !isset($_SERVER['HTTP_X_FORWARDED_HOST'])
    && !isset($_SERVER['HTTP_X_FORWARDED_PROTO']);
$sesionDePrueba = $entornoPruebasLocal
    && in_array($usuario['rol'], ['docente', 'estudiante'], true)
    && (int)($_SESSION['evaluaedu_prueba_usuario'] ?? 0) === (int)$usuario['id']
    && ($_SESSION['evaluaedu_prueba_rol'] ?? null) === $usuario['rol'];

$seccion = $seccion ?? (isset($usuarios) ? 'usuarios' : 'inicio');
$solicitudesDocentesPendientes = 0;
if ($usuario['rol'] === 'administrador') {
    $solicitudesDocentesPendientes = (int)db()->query(
        "SELECT COUNT(*) FROM solicitudes_docentes WHERE estado = 'pendiente'"
    )->fetchColumn();
}

// [clave, enlace, texto, ícono de Bootstrap Icons, ícono activo opcional (por defecto «-fill»)]
$enlacesMenu = match ($usuario['rol']) {
    'administrador' => [
        ['inicio', 'dashboard.php', 'Inicio', 'bi-house-door'],
        ['usuarios', 'usuarios.php', 'Gestionar usuarios', 'bi-people'],
        ['solicitudes_docentes', 'solicitudes_docentes.php', 'Solicitudes docentes', 'bi-bell'],
        ['clases', 'clases.php', 'Clases', 'bi-easel'],
        ['personalizacion', 'personalizacion.php', 'Personalización', 'bi-palette', 'bi-palette-fill'],
    ],
    'docente' => [
        ['inicio', 'dashboard.php', 'Inicio', 'bi-house-door'],
        ['clases', 'clases.php', 'Mis clases', 'bi-easel'],
        ['banco', 'banco.php', 'Banco de preguntas', 'bi-file-earmark-text'],
        ['resultados', 'resultados.php', 'Resultados', 'bi-bar-chart-line'],
    ],
    'solicitante_docente' => [
        ['solicitud_docente', 'solicitud.php', 'Estado de solicitud', 'bi-clipboard-check'],
    ],
    default => [
        ['inicio', 'dashboard.php', 'Inicio', 'bi-house-door'],
        ['clases', 'clases.php', 'Mis clases', 'bi-easel'],
        ['evaluaciones', 'evaluaciones.php', 'Mis evaluaciones', 'bi-clipboard-check'],
        ['resultados', 'resultados.php', 'Mis resultados', 'bi-bar-chart-line'],
    ],
};
$nombresRol = [
    'administrador' => 'Administrador',
    'docente' => 'Docente',
    'estudiante' => 'Estudiante',
    'solicitante_docente' => 'Docente en verificación',
];
$rolVisible = $nombresRol[$usuario['rol']] ?? ucfirst($usuario['rol']);

// Saludo y fecha iniciales (hora de Colombia); panel.js los ajusta a la hora del equipo del usuario.
$ahora = new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
$hora = (int)$ahora->format('G');
$saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
$dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$fechaHoy = ucfirst($dias[(int)$ahora->format('w')]) . ', ' . $ahora->format('j') . ' de '
    . $meses[(int)$ahora->format('n') - 1] . ' de ' . $ahora->format('Y');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1E3A8A">
    <title><?= escapar($titulo) ?> - Evaluaciones</title>


    <link rel="apple-touch-icon" href="../assets/img/logo-180.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/estilos.css?v=evaluaedu-usuarios-v6" rel="stylesheet">
    <script src="../assets/js/panel.js?v=13.1" defer></script>
    <script src="../assets/js/confirmacion.js" defer></script>
    <script src="../assets/js/custom-select.js?v=evaluaedu-select-menu-20261204" defer></script>
    <?php foreach ($scripts ?? [] as $script): ?>
        <script src="<?= escapar($script) ?>" defer></script>
    <?php endforeach; ?>
    <link rel="manifest" href="/manifest.webmanifest">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="EvaluaEdu">
    <script src="/assets/js/pwa.js?v=10.1" defer></script>
<link rel="stylesheet" href="/assets/css/navidad.css?v=12"><script src="/assets/js/navidad.js?v=12" defer></script><link rel="icon" type="image/svg+xml" href="/assets/img/navidad-copo.svg?v=11.2"><link rel="stylesheet" href="/assets/css/responsive-v13.css?v=13.4">
<script src="/assets/js/responsive-v13.js?v=13.4" defer></script>
</head>
<body>
<a class="visually-hidden-focusable btn btn-primary position-absolute m-2" style="z-index: 100" href="#contenido">Saltar al contenido</a>
<div class="app">
    <aside class="sidebar" id="sidebar" aria-label="Menú lateral">
        <a class="sidebar-brand" href="dashboard.php">
            <img class="brand-logo" src="../assets/img/logo-claro.svg" alt="" width="44" height="44">
            <span>Evaluaciones</span>
        </a>
        <button class="sidebar-close" id="sidebar-close" type="button" aria-label="Cerrar menú">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>

        <nav class="menu" aria-label="Menú principal">
            <span class="menu-titulo">Menú</span>
            <?php foreach ($enlacesMenu as $menuItem): ?>
                <?php [$menuClave, $menuEnlace, $menuTexto, $menuIcono] = $menuItem; $menuIconoActivo = $menuItem[4] ?? $menuIcono . '-fill'; ?>
                <a<?= in_array($menuItem, array_slice($enlacesMenu, 0, 4), true) ? ' data-v13-primary="1"' : '' ?> class="menu-link<?= $seccion === $menuClave ? ' active' : '' ?>"<?= $seccion === $menuClave ? ' aria-current="page"' : '' ?> href="<?= escapar($menuEnlace) ?>">
                    <i class="bi <?= escapar($seccion === $menuClave ? $menuIconoActivo : $menuIcono) ?>" aria-hidden="true"></i>
                    <span><?= escapar($menuTexto) ?></span>
                    <?php if ($menuClave === 'solicitudes_docentes' && $solicitudesDocentesPendientes > 0): ?>
                        <span class="notification-badge" aria-label="<?= $solicitudesDocentesPendientes ?> solicitudes pendientes"><?= $solicitudesDocentesPendientes > 99 ? '99+' : $solicitudesDocentesPendientes ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
            <?php if (modoPruebasActivo() || puedeAbrirPruebas($usuario)): ?>
                <span class="menu-titulo mt-3">Entorno de pruebas</span>
                <a class="menu-link" href="/admin/pruebas.php">
                    <i class="bi bi-tools" aria-hidden="true"></i>
                    <span><?= modoPruebasActivo() ? 'Cambiar perfil de prueba' : 'Modo de pruebas' ?></span>
                </a>
                <?php if (modoPruebasActivo()): ?>
                <a class="menu-link" href="/admin/pruebas.php?perfil=administrador">
                    <i class="bi bi-arrow-left-circle" aria-hidden="true"></i><span>Volver a administración</span>
                </a>
                <?php endif; ?>
            <?php elseif ($entornoPruebasLocal && $usuario['rol'] === 'administrador'): ?>
                <span class="menu-titulo mt-3">Desarrollo local</span>
                <a class="menu-link" href="/__pruebas">
                    <i class="bi bi-tools" aria-hidden="true"></i>
                    <span>Modo de pruebas</span>
                </a>
            <?php elseif ($sesionDePrueba): ?>
                <span class="menu-titulo mt-3">Entorno de pruebas</span>
                <a class="menu-link" href="/__pruebas">
                    <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                    <span>Cambiar perfil de prueba</span>
                </a>
                <a class="menu-link" href="/__pruebas?perfil=administrador">
                    <i class="bi bi-arrow-left-circle" aria-hidden="true"></i>
                    <span>Volver a administración</span>
                </a>
            <?php endif; ?>
        </nav>

        <a class="sidebar-user text-decoration-none text-reset" href="perfil.php" title="Editar mi perfil">
            <span class="avatar" aria-hidden="true"><?= escapar(iniciales($usuario['nombre'])) ?></span>
            <span class="sidebar-user-info">
                <span class="sidebar-user-name"><?= escapar($usuario['nombre']) ?></span>
                <span class="sidebar-user-role"><?= escapar($rolVisible) ?>
                    <?php if ($usuario['rol'] === 'docente' && (int)($usuario['docente_verificado'] ?? 0) === 1): ?>
                        <span class="verified-teacher-badge"><i class="bi bi-patch-check-fill" aria-hidden="true"></i>Verificado</span>
                    <?php endif; ?>
                </span>
            </span>
        </a>
            <form class="v13-mobile-logout" action="../logout.php" method="post">
            <input type="hidden" name="csrf" value="<?= escapar(csrfToken()) ?>">
            <button type="submit">
                <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>
                Cerrar sesi&oacute;n
            </button>
        </form>
</aside>
    <div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>

    <div class="main">
        <header class="topbar">
            <button class="menu-toggle" id="menu-toggle" type="button" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
                        <div class="v13-brand">
                <img src="/assets/img/logo-claro.svg" alt="">
                <span>EvaluaEdu</span>
            </div>

            <a class="v13-avatar" href="perfil.php" aria-label="Mi perfil">
                <?= escapar(iniciales($usuario['nombre'])) ?>
            </a>
<div class="topbar-greeting">
                <span class="greeting-label" id="greeting"><?= escapar($saludo) ?></span>
                <span class="greeting-name"><?= escapar($usuario['nombre']) ?></span>
                <span class="v13-role"><?= escapar($rolVisible) ?></span>
            </div>
            <div class="topbar-actions">
                <span class="topbar-date">
                    <i class="bi bi-calendar3" aria-hidden="true"></i>
                    <time id="today" datetime="<?= escapar($ahora->format('Y-m-d')) ?>"><?= escapar($fechaHoy) ?></time>
                </span>
                    <a class="btn btn-primary" href="perfil.php" title="Editar perfil" aria-label="Editar mi perfil">
                        <i class="bi bi-person-circle me-2" aria-hidden="true"></i>
                        <span>Mi perfil</span>
                    </a>
                <form action="../logout.php" method="post">
                    <input type="hidden" name="csrf" value="<?= escapar(csrfToken()) ?>">
                    <button class="btn btn-outline-primary btn-logout" type="submit">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                        <span>Cerrar sesión</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="content" id="contenido" tabindex="-1">
            <?php if ($sesionDePrueba || modoPruebasActivo()): ?>
                <div class="alert alert-warning d-flex align-items-center gap-2 mb-3" role="status">
                    <i class="bi bi-tools" aria-hidden="true"></i>
                    <span><strong>Modo de pruebas activo</strong> · Perfil: <?= escapar($rolVisible) ?> · Los cambios se guardan en la base de pruebas.</span>
                </div>
            <?php endif; ?>
            <div class="page-header">
                <h1><?= escapar($titulo) ?></h1>
                <?php if (!empty($subtitulo)): ?><p class="page-subtitle"><?= escapar($subtitulo) ?></p><?php endif; ?>
            </div>

            <?php if (($_GET['registro'] ?? '') === 'ok'): ?>
                <div class="registro-confirmacion" role="status" aria-live="polite">
                    <span class="registro-confirmacion-icono"><i class="bi bi-check-lg" aria-hidden="true"></i></span>
                    <div>
                        <h2>¡Cuenta creada correctamente!</h2>
                        <p>Ya iniciaste sesión y puedes comenzar a usar la plataforma.</p>
                    </div>
                </div>
                <script>
                    (() => {
                        const url = new URL(window.location.href);
                        url.searchParams.delete('registro');
                        window.history.replaceState(null, '', `${url.pathname}${url.search}${url.hash}`);
                    })();
                </script>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i><span><?= escapar($error) ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($mensaje) && is_string($mensaje)): ?>
                <div class="alert alert-success d-flex align-items-center gap-2 mb-4" role="status">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i><span><?= escapar($mensaje) ?></span>
                </div>
            <?php endif; ?>

            <?php if (isset($vista)): ?>
                <?php require $vista; ?>
            <?php elseif (isset($usuarios)): ?>
                <p class="text-secondary">Administra los roles y elimina cuentas cuando sea necesario. Las cuentas administrativas están protegidas.</p>
                <div class="user-list user-list-admin">
                    <?php foreach ($usuarios as $cuenta): ?>
                        <?php $idCuenta = escapar((string)$cuenta['id']); $activa = (int)$cuenta['activo'] === 1; ?>
                        <section class="info-card user-card card-hover">
                            <div class="user-card-info">
                                <span class="avatar" aria-hidden="true"><?= escapar(iniciales($cuenta['nombre'])) ?></span>
                                <div>
                                    <h2><?= escapar($cuenta['nombre']) ?></h2>
                                    <p><?= escapar($cuenta['correo']) ?> ·
                                        <span class="<?= $activa ? 'text-success' : 'text-danger' ?>"><?= $activa ? 'Activo' : 'Desactivado' ?></span></p>
                                </div>
                            </div>
                            <form class="role-form" method="post" action="usuarios.php">
                                <input type="hidden" name="csrf" value="<?= escapar(csrfToken()) ?>">
                                <input type="hidden" name="usuario_id" value="<?= $idCuenta ?>">
                                <label class="visually-hidden" for="rol-<?= $idCuenta ?>">Rol de <?= escapar($cuenta['nombre']) ?></label>
                                <select class="form-select" id="rol-<?= $idCuenta ?>" name="rol" required>
                                    <?php foreach (['estudiante', 'docente', 'administrador'] as $rol): ?>
                                        <option value="<?= escapar($rol) ?>"<?= $cuenta['rol'] === $rol ? ' selected' : '' ?>><?= escapar(ucfirst($rol)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1" aria-hidden="true"></i>Guardar rol</button>
                            </form>
                            <?php if ($usuario['rol'] === 'administrador' && in_array($cuenta['rol'], ['estudiante', 'docente'], true) && (int)$cuenta['id'] !== (int)$usuario['id']): ?>
                                <button type="button" class="btn btn-outline-danger" data-eliminar-id="<?= $idCuenta ?>" data-eliminar-nombre="<?= escapar($cuenta['nombre']) ?>" disabled>
                                    <i class="bi bi-trash3 me-1" aria-hidden="true"></i>Eliminar
                                </button>
                            <?php else: ?>
                                <span class="usuario-protegido">
                                    <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Protegido
                                </span>
                            <?php endif; ?>
                        </section>
                    <?php endforeach; ?>
                    <?php if (!$usuarios): ?><p>No hay usuarios en esta página.</p><?php endif; ?>
                </div>
                <nav class="pagination-links" aria-label="Páginas de usuarios">
                    <?php if ($pagina > 1): ?><a class="btn btn-outline-primary btn-sm" href="?pagina=<?= $pagina - 1 ?>"><i class="bi bi-chevron-left" aria-hidden="true"></i> Anterior</a><?php endif; ?>
                    <span class="text-secondary">Página <?= $pagina ?></span>
                    <?php if ($haySiguiente): ?><a class="btn btn-outline-primary btn-sm" href="?pagina=<?= $pagina + 1 ?>">Siguiente <i class="bi bi-chevron-right" aria-hidden="true"></i></a><?php endif; ?>
                </nav>
            <?php else: ?>
                <?php
                // Panel genérico (administrador): muestra el mensaje de una sola vez si lo hay.
                $mensaje = is_array($_SESSION['mensaje_evaluaciones'] ?? null) ? $_SESSION['mensaje_evaluaciones'] : null;
                unset($_SESSION['mensaje_evaluaciones']);
                require __DIR__ . DIRECTORY_SEPARATOR . 'vistas' . DIRECTORY_SEPARATOR . 'parcial_mensaje.php';
                ?>
                <section class="info-card card-hover empty-state" aria-labelledby="estado-title">
                    <span class="empty-icon" aria-hidden="true"><i class="bi bi-rocket-takeoff"></i></span>
                    <h2 id="estado-title">Tu espacio de trabajo</h2>
                    <p><?= escapar($descripcion) ?></p>
                    <span class="badge-pronto">Más módulos en desarrollo</span>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>
<nav class="v13-bottom-nav" aria-label="Navegacion movil">

    <?php
    $etiquetasMoviles = [
        'inicio' => 'Inicio',
        'usuarios' => 'Usuarios',
        'solicitudes_docentes' => 'Solicitudes',
        'clases' => 'Clases',
        'personalizacion' => 'Diseno',
        'banco' => 'Preguntas',
        'evaluaciones' => 'Evaluaciones',
        'resultados' => 'Resultados',
        'solicitud_docente' => 'Solicitud'
    ];

    $menuMovil = array_slice($enlacesMenu, 0, 4);
    ?>

    <?php foreach ($menuMovil as $item): ?>
        <?php
        [$claveMovil, $urlMovil, $textoMovil, $iconoMovil] = $item;
        $activoMovil = $seccion === $claveMovil;
        ?>

        <a href="<?= escapar($urlMovil) ?>"
           class="<?= $activoMovil ? 'active' : '' ?>"
           <?= $activoMovil ? 'aria-current="page"' : '' ?>>
            <i class="bi <?= escapar($iconoMovil) ?>" aria-hidden="true"></i>
            <span><?= escapar($etiquetasMoviles[$claveMovil] ?? $textoMovil) ?></span>
        </a>
    <?php endforeach; ?>

    <button type="button" id="v13-more"
        aria-label="Mas opciones"
        aria-controls="sidebar"
        aria-expanded="false">
    <i class="bi bi-three-dots" aria-hidden="true"></i>
    <span>M&aacute;s</span>
</button>
</nav>
<dialog class="confirmacion" id="dialogo-confirmacion" aria-labelledby="confirmacion-titulo" aria-describedby="confirmacion-mensaje">
    <div class="confirmacion-icono" aria-hidden="true">!</div>
    <h2 id="confirmacion-titulo">Confirmar acción</h2>
    <p id="confirmacion-mensaje"></p>
    <form method="dialog" class="confirmacion-acciones">
        <button type="submit" value="cancelar" class="confirmacion-cancelar" autofocus>Cancelar</button>
        <button type="submit" value="confirmar" class="confirmacion-aceptar" id="confirmacion-aceptar">Continuar</button>
    </form>
</dialog>
<?php if (isset($usuarios) && $usuario['rol'] === 'administrador'): ?>
<dialog class="confirmacion" id="dialogo-eliminar-usuario" aria-labelledby="eliminar-titulo" aria-describedby="eliminar-aviso">
    <div class="confirmacion-icono text-danger" aria-hidden="true"><i class="bi bi-trash3"></i></div>
    <h2 id="eliminar-titulo">Eliminar usuario definitivamente</h2>
    <p class="mb-2">Cuenta: <strong id="eliminar-nombre"></strong></p>
    <p id="eliminar-aviso">Esta acción es irreversible. Se eliminará la cuenta, sus clases, evaluaciones, preguntas, intentos, respuestas, calificaciones, inscripciones y solicitudes. También se perderán los resultados de otros estudiantes en las evaluaciones eliminadas. Las cuentas con fotos o documentos pendientes de gestionar deberán revisarse previamente.</p>
    <form method="post" action="usuarios.php" id="form-eliminar-usuario" class="mt-3">
        <input type="hidden" name="csrf" value="<?= escapar(csrfToken()) ?>">
        <input type="hidden" name="accion" value="eliminar">
        <input type="hidden" name="usuario_id" id="eliminar-id">
        <label class="form-label" for="eliminar-confirmacion">Escribe ELIMINAR para confirmar</label>
        <input class="form-control" id="eliminar-confirmacion" name="confirmacion" required pattern="ELIMINAR" autocomplete="off" spellcheck="false">
        <div class="confirmacion-acciones">
            <button type="button" class="btn btn-outline-primary" id="eliminar-cancelar" autofocus>Cancelar</button>
            <button type="submit" class="btn btn-danger" id="eliminar-enviar" disabled>Eliminar definitivamente</button>
        </div>
    </form>
</dialog>
<?php endif; ?>
</body>
</html>
