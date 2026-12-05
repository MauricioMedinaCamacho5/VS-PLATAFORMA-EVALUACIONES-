<?php
declare(strict_types=1);

function configuracionCorreoRecuperacion(array $config, string $envPath): array
{
    if (!is_file($envPath)) {
        throw new RuntimeException('Crea el archivo .env privado con la configuración SMTP de Gmail.');
    }
    $correo = parse_ini_file($envPath, false, INI_SCANNER_RAW);
    if (!is_array($correo)) {
        throw new RuntimeException('No se pudo leer el archivo .env privado de SMTP.');
    }
    $appUrl = $correo['APP_URL'] ?? null;
    if (!is_string($appUrl) || trim($appUrl) === '') {
        $appUrl = $config['app_url'] ?? null;
    }
    $environment = $config['environment'] ?? null;
    $isProduction = is_string($environment) && strtolower(trim($environment)) === 'production';
    $allowedSchemes = $isProduction ? ['https'] : ['http', 'https'];
    $partesUrl = is_string($appUrl) ? parse_url($appUrl) : false;
    if (!is_string($appUrl)
        || filter_var($appUrl, FILTER_VALIDATE_URL) === false
        || !is_array($partesUrl)
        || !in_array($partesUrl['scheme'] ?? '', $allowedSchemes, true)
        || empty($partesUrl['host'])
        || isset($partesUrl['user'])
        || isset($partesUrl['pass'])
        || isset($partesUrl['query'])
        || isset($partesUrl['fragment'])) {
        throw new RuntimeException('Configura APP_URL en .env o app_url en el archivo privado de configuración.');
    }
    $host = $correo['SMTP_HOST'] ?? null;
    $port = filter_var($correo['SMTP_PORT'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    $encryption = $correo['SMTP_ENCRYPTION'] ?? null;
    $username = $correo['SMTP_USERNAME'] ?? null;
    $password = $correo['SMTP_PASSWORD'] ?? null;
    $fromAddress = $correo['SMTP_FROM_ADDRESS'] ?? null;
    $fromName = $correo['SMTP_FROM_NAME'] ?? null;
    if (is_string($username)) {
        $username = trim($username);
    }
    if (is_string($fromAddress)) {
        $fromAddress = trim($fromAddress);
    }
    if (is_string($host) && strtolower(trim($host)) === 'smtp.gmail.com' && is_string($password)) {
        $password = preg_replace('/\s+/', '', $password) ?? '';
    }
    if (!is_string($host) || trim($host) === ''
        || $port === false
        || !in_array($encryption, ['tls', 'ssl'], true)
        || !is_string($username) || $username === ''
        || !is_string($password) || $password === ''
        || !is_string($fromAddress) || filter_var($fromAddress, FILTER_VALIDATE_EMAIL) === false
        || !is_string($fromName) || trim($fromName) === '') {
        throw new RuntimeException('Completa host, puerto, cifrado, usuario y remitente SMTP.');
    }

    return [
        'app_url' => rtrim($appUrl, '/'),
        'smtp' => [
            'host' => trim($host),
            'port' => $port,
            'encryption' => $encryption,
            'username' => $username,
            'password' => $password,
            'from_address' => $fromAddress,
            'from_name' => trim($fromName),
        ],
    ];
}

function enviarCorreoRecuperacion(array $smtp, string $destinatario, string $nombre, string $enlace): void
{
    $nombreHtml = htmlspecialchars($nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $enlaceHtml = htmlspecialchars($enlace, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    enviarCorreoAplicacion(
        $smtp,
        $destinatario,
        $nombre,
        'Recupera tu contraseña',
        '<!doctype html><html lang="es"><body>'
            . '<h1>Recupera tu contraseña</h1>'
            . '<p>Hola ' . $nombreHtml . ', recibimos una solicitud para cambiar la contraseña de tu cuenta.</p>'
            . '<p><a href="' . $enlaceHtml . '">Crear una contraseña nueva</a></p>'
            . '<p>El enlace vence en 30 minutos y solo se puede usar una vez. Si no solicitaste este cambio, ignora este mensaje.</p>'
            . '</body></html>',
        "Hola {$nombre}, recibimos una solicitud para cambiar la contraseña de tu cuenta.\n\n"
            . "Abre este enlace para crear una contraseña nueva (vence en 30 minutos y solo se puede usar una vez):\n{$enlace}\n\n"
            . 'Si no solicitaste este cambio, ignora este mensaje.'
    );
}

function enviarCorreoAplicacion(
    array $smtp,
    string $destinatario,
    string $nombre,
    string $asunto,
    string $cuerpoHtml,
    string $cuerpoTexto
): void {
    if (filter_var($destinatario, FILTER_VALIDATE_EMAIL) === false
        || preg_match('/[\r\n]/', $asunto)
        || trim($asunto) === '') {
        throw new InvalidArgumentException('El destinatario o el asunto del correo no son válidos.');
    }
    require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = $smtp['host'];
    $mail->SMTPAuth = true;
    $mail->Username = $smtp['username'];
    $mail->Password = $smtp['password'];
    $mail->SMTPSecure = $smtp['encryption'] === 'ssl'
        ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = $smtp['port'];
    $mail->Timeout = 10;
    $mail->CharSet = PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;
    $mail->setFrom($smtp['from_address'], $smtp['from_name']);
    $mail->addAddress($destinatario, $nombre);
    $mail->isHTML(true);
    $mail->Subject = $asunto;
    $mail->Body = $cuerpoHtml;
    $mail->AltBody = $cuerpoTexto;
    $mail->send();
}
