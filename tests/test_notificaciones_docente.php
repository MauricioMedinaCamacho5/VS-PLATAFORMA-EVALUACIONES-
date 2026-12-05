<?php
declare(strict_types=1);

namespace PHPMailer\PHPMailer {
    final class PHPMailer
    {
        public const ENCRYPTION_SMTPS = 'ssl';
        public const ENCRYPTION_STARTTLS = 'tls';
        public const CHARSET_UTF8 = 'UTF-8';
        public static array $sent = [];
        public static bool $failOnSend = false;
        public string $Host = '';
        public bool $SMTPAuth = false;
        public string $Username = '';
        public string $Password = '';
        public string $SMTPSecure = '';
        public int $Port = 0;
        public int $Timeout = 0;
        public string $CharSet = '';
        public string $Subject = '';
        public string $Body = '';
        public string $AltBody = '';
        private string $recipient = '';

        public function __construct(bool $exceptions = false)
        {
        }

        public function isSMTP(): void
        {
        }

        public function setFrom(string $address, string $name): void
        {
        }

        public function addAddress(string $address, string $name = ''): void
        {
            $this->recipient = $address;
        }

        public function isHTML(bool $isHtml = true): void
        {
        }

        public function send(): bool
        {
            if (self::$failOnSend) {
                throw new \RuntimeException('SMTP simulado como no disponible.');
            }
            self::$sent[] = [
                'recipient' => $this->recipient,
                'subject' => $this->Subject,
                'html' => $this->Body,
                'text' => $this->AltBody,
            ];
            return true;
        }
    }
}

namespace {
    require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'includes'
        . DIRECTORY_SEPARATOR . 'solicitudes_docentes.php';

    function assertMailTest(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
        echo "PASS: {$message}\n";
    }

    assertMailTest(function_exists('enviarCorreoAplicacion'), 'El helper SMTP existe para el módulo de solicitudes docentes');

    $db = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec(
        'CREATE TABLE roles (id INTEGER PRIMARY KEY, nombre TEXT NOT NULL);
         CREATE TABLE usuarios (
            id INTEGER PRIMARY KEY, rol_id INTEGER NOT NULL, nombre TEXT NOT NULL,
            correo TEXT NOT NULL, activo INTEGER NOT NULL
         );
         CREATE TABLE solicitudes_docentes (
            id INTEGER PRIMARY KEY, usuario_id INTEGER NOT NULL, institucion_nombre TEXT NOT NULL,
            notificacion_admin_en TEXT NULL
         );'
    );
    $db->exec(
        "INSERT INTO roles (id, nombre) VALUES (1, 'administrador'), (2, 'estudiante');
         INSERT INTO usuarios (id, rol_id, nombre, correo, activo) VALUES
            (10, 1, 'Admin Uno', 'admin1@example.invalid', 1),
            (11, 1, 'Admin Dos', 'admin2@example.invalid', 1),
            (12, 2, 'Docente <script>', 'docente@example.invalid', 1);
         INSERT INTO solicitudes_docentes (id, usuario_id, institucion_nombre)
            VALUES (20, 12, 'Colegio & Escuela');"
    );
    $smtp = [
        'host' => 'smtp.invalid',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'test',
        'password' => 'test',
        'from_address' => 'no-reply@example.invalid',
        'from_name' => 'EvaluaEdu test',
    ];

    $notified = notificarAdministradoresSolicitudDocente(
        $db,
        20,
        $smtp,
        'https://evaluaedu.example'
    );
    assertMailTest($notified, 'La notificación simulada se envía a todos los administradores activos');
    assertMailTest(count(\PHPMailer\PHPMailer\PHPMailer::$sent) === 2, 'Se intenta notificar a cada administrador activo');
    assertMailTest(
        str_contains(\PHPMailer\PHPMailer\PHPMailer::$sent[0]['html'], '&lt;script&gt;')
            && str_contains(\PHPMailer\PHPMailer\PHPMailer::$sent[0]['html'], 'Colegio &amp; Escuela'),
        'Los datos del solicitante se escapan en el correo HTML'
    );
    assertMailTest(
        $db->query('SELECT notificacion_admin_en FROM solicitudes_docentes WHERE id = 20')->fetchColumn() !== null,
        'La marca de notificación solo se registra tras envíos correctos'
    );

    $db->exec('UPDATE solicitudes_docentes SET notificacion_admin_en = NULL WHERE id = 20');
    \PHPMailer\PHPMailer\PHPMailer::$failOnSend = true;
    \PHPMailer\PHPMailer\PHPMailer::$sent = [];
    $failedDelivery = notificarAdministradoresSolicitudDocente($db, 20, $smtp, 'https://evaluaedu.example');
    assertMailTest(!$failedDelivery, 'Los errores SMTP se reflejan como fallo, sin respuesta de éxito');
    assertMailTest(
        $db->query('SELECT notificacion_admin_en FROM solicitudes_docentes WHERE id = 20')->fetchColumn() === null,
        'Un fallo SMTP no se marca como notificación exitosa'
    );

    \PHPMailer\PHPMailer\PHPMailer::$failOnSend = false;
    \PHPMailer\PHPMailer\PHPMailer::$sent = [];
    notificarSolicitanteDecisionDocente(
        $smtp,
        'docente@example.invalid',
        'Docente <script>',
        'rechazada',
        '<script>alert(1)</script>',
        'https://evaluaedu.example'
    );
    assertMailTest(
        count(\PHPMailer\PHPMailer\PHPMailer::$sent) === 1
            && str_contains(\PHPMailer\PHPMailer\PHPMailer::$sent[0]['html'], '&lt;script&gt;')
            && !str_contains(\PHPMailer\PHPMailer\PHPMailer::$sent[0]['html'], '<script>alert'),
        'La notificación de decisión escapa el nombre y la observación'
    );
}
