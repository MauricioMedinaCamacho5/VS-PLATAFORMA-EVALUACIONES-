<?php
declare(strict_types=1);

header('Cache-Control: no-store, private');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="theme-color" content="#1E3A8A">
    <title>Recuperar cuenta · Evaluaciones</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="assets/css/estilos.css" rel="stylesheet">
    <script src="assets/js/recuperacion.js" defer></script>
<link rel="stylesheet" href="/assets/css/navidad.css?v=12"><script src="/assets/js/navidad.js?v=12" defer></script><link rel="icon" type="image/svg+xml" href="/assets/img/navidad-copo.svg?v=11.2"><link rel="stylesheet" href="/assets/css/responsive-publico-v13.css?v=13.4">
</head>
<body>
<main class="auth">
    <section class="auth-hero" aria-labelledby="welcome-title">
        <a class="auth-brand" href="index.php" aria-label="Evaluaciones, inicio">
            <img class="brand-logo" src="assets/img/logo-claro.svg" alt="" width="44" height="44">
            <span>Evaluaciones</span>
        </a>
        <div>
            <h1 id="welcome-title">Recupera el acceso a tu cuenta.</h1>
            <p class="lead">Te enviaremos un enlace seguro al correo asociado a tu cuenta.</p>
        </div>
        <p class="auth-hero-footer mb-0">Plataforma de evaluaciones</p>
    </section>
    <section class="auth-side">
        <div class="auth-card" aria-labelledby="recovery-title">
            <p id="status" class="status" role="status" aria-live="polite">Conectando con el servidor...</p>
            <h2 id="recovery-title">¿Olvidaste tu contraseña?</h2>
            <p class="auth-muted">Escribe el correo de tu cuenta. Si está registrado, recibirás instrucciones para restablecerla.</p>
            <form id="request-reset-form">
                <label class="form-label" for="recovery-email">Correo electrónico</label>
                <input class="form-control" id="recovery-email" name="correo" type="email" placeholder="tu@correo.com" maxlength="254" required autocomplete="email">
                <button class="btn btn-primary btn-submit" id="request-reset-submit" type="submit" disabled>
                    <i class="bi bi-envelope me-2" aria-hidden="true"></i>Enviar enlace de recuperación
                </button>
            </form>
            <p class="form-footer"><a class="text-button" href="login.html">Volver a iniciar sesión</a></p>
        </div>
        <a class="auth-home" href="index.php"><i class="bi bi-house-door-fill" aria-hidden="true"></i><span>INICIO</span></a>
    </section>
</main>
</body>
</html>
