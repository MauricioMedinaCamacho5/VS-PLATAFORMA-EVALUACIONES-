# Plataforma de evaluaciones: base inicial

**Estado: no publicar todavía.** El proyecto incluye varios módulos funcionales
para uso local, pero no se ha validado en InfinityFree ni completado una
auditoría de seguridad de producción.

## Contenido

```text
evaluaciones/
  .htaccess                 Deniega el acceso web a la raíz del proyecto
  app/bootstrap.php         Configuración, PDO, sesión y CSRF
  app/dashboard.php         Plantilla compartida de los paneles
  includes/auth.php         Control de acceso por rol
  config.example.php        Plantilla de configuración
  config.production.example.php Plantilla privada para producción
  database/evaluaciones.sql  Esquema y cuentas de prueba (instalación nueva)
  database/migrations/       Migraciones versionadas sin cuentas de prueba
  sql/actualizacion_clases.sql Migración a clases para bases ya existentes
  scripts/package-infinityfree.ps1 Crea un paquete sin credenciales ni datos de prueba
  includes/clases.php       Clases, códigos de unión e instituciones
  includes/examen.php       Intentos, autoguardado y calificación en el servidor
  public/
    unirse.php              Enlace para unirse a una clase (?codigo=AB12CD)
    .htaccess
    index.php               Página principal pública
    index.html              Redirección de compatibilidad a index.php
    landing.php             Portada visual principal
    login.html              Interfaz de acceso y registro
    api/index.php           API JSON de sesión y autenticación
    admin/dashboard.php     Panel del administrador
    admin/usuarios.php      Consulta y cambio de roles
    docente/dashboard.php   Panel del docente
    estudiante/dashboard.php Panel del estudiante
    logout.php              Cierre de sesión mediante POST con CSRF
    assets/                 CSS y JavaScript del módulo inicial
```

La raíz pública es exclusivamente `public/`. La denegación mediante `.htaccess`
requiere que Apache tenga habilitado `AllowOverride All`; para mayor seguridad
se recomienda configurar un VirtualHost cuyo `DocumentRoot` sea esa carpeta.
Comprueba siempre que Apache rechaza el acceso directo a `app/bootstrap.php`,
`config.example.php`, `database/evaluaciones.sql` y `sql/actualizacion_clases.sql`
antes de usar el sistema.
El directorio `public` habilita expresamente el acceso heredado de la raíz.

## Instalación inicial en XAMPP

1. Conserva el proyecto en una sola carpeta y usa Apache y MySQL de XAMPP;
   no copies otra versión a `htdocs` ni inicies el servidor integrado de PHP.
   Requiere PHP 8.1 o superior.
2. En phpMyAdmin importa `database/evaluaciones.sql` en una instalación vacía.
   El script crea `evaluaciones_db` y sus tablas. No lo importes sobre datos
   existentes: no es una migración. Si tu base se creó con una versión anterior
   (con tablas `grupos`), haz una copia de seguridad y ejecuta en su lugar
   `sql/actualizacion_clases.sql`, que convierte los grupos en clases. Para una
   base anterior que no tenga `recuperacion_password`, ejecuta
   `sql/actualizacion_recuperacion_password.sql`.
3. Copia `config.example.php` a
   `C:\xampp\evaluaciones-config\config.php`, **fuera de htdocs**, y ajusta
   usuario y contraseña de MySQL. Copia también `.env.example` a
   `C:\xampp\evaluaciones-config\.env` y completa allí los datos SMTP. Mantén
   ese `.env` fuera de `htdocs` y del repositorio. Para otra ubicación define
   la variable de entorno del proceso Apache `EVALUACIONES_CONFIG` con la ruta
   absoluta; por defecto, `.env` se busca junto a `config.php`, o en la ruta
   indicada por `EVALUACIONES_ENV`.
4. Define `privacy_notice` con un aviso real aprobado por el responsable del
   tratamiento. En producción, si está vacío, el registro permanece
   deshabilitado. La aplicación registra el texto aceptado y la fecha; esto no
   acredita por sí solo el cumplimiento de la Ley 1581 de 2012.
5. Configura un VirtualHost en
   `C:\xampp\apache\conf\extra\httpd-vhosts.conf` para que su
   `DocumentRoot` sea la carpeta `public/` de este mismo proyecto:

   ```apache
   <VirtualHost *:80>
       ServerName localhost
       DocumentRoot "C:/ruta/al/proyecto/public"
       <Directory "C:/ruta/al/proyecto/public">
           Options -Indexes +FollowSymLinks
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

   Reinicia Apache. La URL de la plataforma será `http://localhost/`; el
   inicio de sesión está en `http://localhost/login.html`. No abras los
   archivos con doble clic (`file://`): la aplicación necesita Apache y PHP
   para comunicarse con MySQL.
6. MySQL de XAMPP debe escuchar solo en `127.0.0.1`. En
   `C:\xampp\mysql\bin\my.ini`, la opción del servidor `[mysqld]` debe tener
   `bind-address=127.0.0.1`; reinicia MySQL desde XAMPP y comprueba que el
   puerto 3306 no escuche en `0.0.0.0` ni `::`. La aplicación debe conectarse
   por loopback.

### Abrir en Chrome

Inicia Apache y MySQL desde XAMPP Control Panel y abre
`http://localhost/`. Opcionalmente, desde VS Code puedes ejecutar
**Tasks: Run Task > Abrir proyecto de XAMPP en Chrome**; la tarea solo comprueba
que Apache y MySQL estén disponibles y abre Chrome, no inicia ni detiene
servidores. Para crear una ventana de escritorio en Chrome, abre el menú
**Guardar y compartir > Crear acceso directo**, marca **Abrir como ventana** y
confirma. Ese acceso directo usa el proyecto local de este computador.

## Preparar el proyecto para InfinityFree

La configuración local de XAMPP permanece separada. No copies el archivo
privado de XAMPP a InfinityFree ni compartas credenciales por chat.

1. La URL prevista es `https://evaluaedu.infy.click` (sin `www`). La plantilla
   [config.production.example.php](./config.production.example.php) establece
   `environment=production`, `allow_public_teacher_registration=false`,
   `allow_teacher_applications=true` y la URL HTTPS. Copia esa plantilla como `config.php` y completa host, nombre,
   usuario y contraseña de MySQL con los valores del panel de InfinityFree.
   No uses las credenciales locales de XAMPP.
2. InfinityFree restringe el acceso PHP fuera del `htdocs` asignado al sitio en
   los planes gratuitos; algunos dominios secundarios con carpeta propia tienen
   condiciones distintas. Para evitar depender de esa excepción, el paquete
   crea `htdocs/evaluaciones-config/` con un `.htaccess` propio y el `.htaccess`
   raíz también deniega toda esa ruta. Sube allí `config.php` (copia de
   [config.production.example.php](./config.production.example.php)) y `.env`
   (copia de [.env.production.example](./.env.production.example)). Completa
   Gmail con contraseña de aplicación: `smtp.gmail.com`, puerto 587 y
   `tls`/STARTTLS. No uses `mail()`, los puertos 25 y 465 ni la contraseña
   habitual de Gmail. InfinityFree documenta la salida por el puerto 587 y
   PHP 8.3; el proyecto requiere PHP 8.1 o superior. La prueba real de Gmail
   debe hacerse en el hosting después de publicar con autorización y configurar
   las credenciales. Consulta la [respuesta oficial sobre carpetas privadas y
   variables de entorno](https://forum.infinityfree.com/t/sa-topic-title-ilagay-mo-does-infinityfree-support-php-environment-variables-and-private-c/121148)
   y la [documentación de puertos salientes de
   InfinityFree](https://forum.infinityfree.com/t/can-i-connect-to-other-servers-from-my-website-sockets-curl-and-apis/49348)
   y su [guía de Gmail SMTP](https://forum.infinityfree.com/t/how-to-send-email-with-gmail-smtp/49239).
3. En `config.php`, sustituye `privacy_notice` vacío por el aviso aprobado por
   el responsable. En producción, el registro se bloquea mientras ese aviso
   esté vacío. `allow_teacher_applications=true` permite presentar solicitudes,
   pero nunca asigna el rol docente por sí solo: cada cuenta queda pendiente
   hasta que un administrador verifique la vinculación. El registro público de
   administradores no está habilitado. Promueve la primera cuenta administrativa
   mediante un procedimiento privado y controlado antes de abrir el registro.
   Las solicitudes docentes se verifican directamente con la institución.
   La plataforma ya no recibe documentos de acreditación; la opción de
   almacenamiento documental no habilita cargas nuevas. Los archivos históricos,
   si existen, se conservan y no se eliminan automáticamente.
4. La base InfinityFree que indicaste está vacía. Para instalar el esquema,
   selecciona **esa base** en phpMyAdmin e importa
   `database/migrations/001_initial_schema.sql`. No crea/selecciona una base
   por nombre, no inserta cuentas de prueba y usa `CREATE TABLE IF NOT EXISTS`.
   Para una base que ya tiene el esquema inicial, importa también
   `database/migrations/002_password_recovery.sql` si aún falta la tabla de
   recuperación y después `database/migrations/003_teacher_approval.sql` para
   las solicitudes docentes. Ejecuta cada migración una sola vez en la base
   seleccionada; la migración 003 no elimina tablas ni registros existentes.
   Antes de migrar una base con datos, exporta una copia y revisa el esquema;
   las migraciones existentes en `sql/actualizacion_clases.sql` son históricas
   y contienen eliminación de tablas, por lo que **no deben ejecutarse en
   producción**. Las migraciones nuevas no se ejecutan automáticamente.
5. Instala dependencias localmente con `composer install` si falta `vendor/`.
   Luego ejecuta desde la raíz del proyecto:

   ```powershell
   .\scripts\package-infinityfree.ps1
   ```

   Crea `dist/infinityfree-<fecha>.zip` con `app/`, `includes/`, `public/` y
   `vendor/`, más un `.htaccess` que reescribe al directorio público y deniega
   el acceso HTTP a código privado. No incluye configuración, `.env`, SQL,
   tests, archivos Git, el test runner ni fotos de perfil locales. Extrae su
   contenido en `htdocs`; la carpeta `evaluaciones-config` protegida se incluye
   vacía salvo por su `.htaccess`. Antes de copiar credenciales, crea
   temporalmente `evaluaciones-config/protection-check.txt` con texto inocuo,
   solicita `https://evaluaedu.infy.click/evaluaciones-config/protection-check.txt`
   y confirma que responde `403` o `404` sin mostrar ese texto. Elimina el
   archivo de prueba; si muestra el contenido, no coloques secretos hasta
   corregir las reglas.
6. Antes de abrirlo al público, comprueba HTTPS en
   `https://evaluaedu.infy.click`, registro/inicio de sesión, accesos a
   `/app/bootstrap.php`, `/vendor/autoload.php` y cualquier archivo de prueba
   dentro de `/evaluaciones-config/` (deben quedar denegados) y el
   endpoint `/test_runner.php` (debe quedar bloqueado) y el flujo de
   recuperación. El `.htaccess` del paquete redirige HTTP a HTTPS usando las
   señales de proxy documentadas por InfinityFree; verifica que HTTP responda
   con redirección a la URL HTTPS y que esa URL abra la plataforma sin bucles.
   En producción, PHP marca la cookie de sesión como `Secure` y rechaza `APP_URL`
   HTTP al generar enlaces de recuperación. InfinityFree indica que los
   subdominios gratuitos disponen de HTTPS [sin el prefijo `www`](https://forum.infinityfree.com/t/why-ssl-doesnt-work-on-www-subdomains-and-other-free-subdomain-ssl-issues/116209).
   No habilites HSTS hasta que la verificación en el hosting haya terminado.

Esta preparación no publica ni modifica bases de datos. Para cada cambio
futuro: prueba primero en XAMPP, genera y revisa un nuevo ZIP, exporta una
copia de la base de producción antes de migrar, sube solo los archivos
necesarios y aplica por separado una migración versionada revisada. No subas
un volcado de la base local: contiene cuentas de prueba y datos propios.
InfinityFree aún no ha sido probado con este paquete; su publicación, las
migraciones y el envío SMTP real requieren autorización separada.

### Recuperar una contraseña

1. Ejecuta `composer install` en la carpeta del proyecto para instalar
   PHPMailer y el lector de PDF.
2. En el archivo privado `config.php`, define `app_url` como
   `http://localhost`, o define `APP_URL=http://localhost` en `.env` (tiene
   prioridad). En el `.env`
   privado configura Gmail con `smtp.gmail.com`, puerto `587`, cifrado `tls`,
   tu dirección Gmail y una contraseña de aplicación. Activa la verificación
   en dos pasos de Google y guarda la clave de aplicación en `SMTP_PASSWORD`
   sin espacios; usa la misma dirección en `SMTP_USERNAME` y
   `SMTP_FROM_ADDRESS`. No uses la contraseña normal de Gmail.
   La URL de recuperación funciona en este computador; para otros dispositivos
   se necesita un dominio o una dirección de red accesible.
3. La cuenta Gmail configurada es el único remitente del sistema; los usuarios
   pueden recibir mensajes en cualquier correo válido, incluidas direcciones
   Gmail, Hotmail/Outlook, Yahoo e institucionales. La entrega depende del
   servicio SMTP y de los filtros del destinatario.
4. Si la base de datos es anterior y no tiene la tabla
   `recuperacion_password`, ejecuta `sql/actualizacion_recuperacion_password.sql`.
   Las instalaciones nuevas ya la incluyen.

El enlace enviado vence en 30 minutos y se puede usar una sola vez. Si pruebas
la aplicación con un túnel temporal, actualiza `app_url` a la URL actual; el
enlace dejará de funcionar si ese túnel cambia.

El SQL crea un administrador, dos docentes y cinco estudiantes con direcciones
`admin@example.test`, `docente1@example.test`, `docente2@example.test` y
`estudiante1@example.test` a `estudiante5@example.test`. Todos usan la
contraseña **SoloPrueba-2026!**. Son datos exclusivamente locales: elimínalos
o cambia sus contraseñas antes de cualquier uso real. Las cuentas de prueba no
representan una aceptación real del aviso.

## Comprobaciones del módulo inicial

- Inicia sesión con cada una de las cuentas de prueba y verifica que se abre
  el panel del rol correspondiente y muestra su nombre. Cierra la sesión.
  Las credenciales incorrectas y cuentas desactivadas deben rechazarse.
- Con sesión iniciada, abre `login.html` y verifica la redirección al panel.
  Intenta abrir el panel de otro rol: debe mostrar un mensaje de acceso
  denegado y un enlace al panel correcto. Sin sesión debe pedir iniciar sesión.
- En el entorno local, con un aviso configurado, registra por separado un
  estudiante y un docente con contraseñas de al menos 8 caracteres y acepta el
  aviso. En producción, solo se permite el registro público de estudiantes;
  el servidor rechaza un rol docente enviado directamente a la API.
- Con configuración de producción y el aviso vacío, verifica que no se puede
  registrar ninguna cuenta.
- Comprueba que una solicitud POST sin la cabecera CSRF se rechaza. Cambiar
  el rol o desactivar al usuario en la base de datos se refleja al consultar
  la sesión de nuevo.
- Intenta abrir los archivos privados por HTTP y confirma que Apache responde
  con acceso denegado. Si no lo hace, no expongas el proyecto: corrige la
  configuración de Apache o usa un VirtualHost con raíz en `public/`.

## Cambiar una cuenta existente a administrador

En phpMyAdmin, selecciona `evaluaciones_db` y ejecuta:

```sql
UPDATE usuarios
SET rol_id = (SELECT id FROM roles WHERE nombre = 'administrador')
WHERE correo = 'mauriciomedinacamacho5@gmail.com';
```

La cuenta debe existir y estar activa. Revisa las filas afectadas; si es cero,
comprueba el correo. El cambio de rol se refleja al siguiente acceso a una
página protegida.

Para cambiar otros roles, entra con una cuenta administradora y abre **Gestionar
roles**. Selecciona estudiante, docente o administrador y pulsa **Guardar
rol**. El registro público permite escoger estudiante o docente, pero no
administrador; los cambios de rol se
aplican también a sesiones ya iniciadas al efectuar la siguiente solicitud.
La aplicación impide quitar el rol al último administrador activo. Si un
administrador cambia su propio rol, deberá continuar en el panel del nuevo rol.
Solo el administrador puede acceder a la página y modificar roles; los cambios
requieren un token CSRF válido.

**Importante:** el registro público de docentes está habilitado únicamente en
desarrollo para conservar el comportamiento local. La configuración de
producción lo desactiva; un administrador debe verificar y asignar ese rol
desde **Gestionar roles**. No copies `config.example.php` a InfinityFree.

## Generar preguntas con IA (Google Gemini)

1. **Composer y el lector de PDF.** Instala Composer con el instalador oficial
   (getcomposer.org → Composer-Setup.exe) y, cuando pregunte por PHP, elige
   `C:\xampp\php\php.exe`. Luego, en la carpeta del proyecto, ejecuta
   `composer install`; instala `smalot/pdfparser` y PHPMailer en `vendor/`.
   Sin esto no se leen PDF (sí TXT y texto pegado) y la recuperación por correo
   no puede enviar enlaces.
2. **cURL en Apache.** En algunos XAMPP la extensión cURL carga en consola pero
   no en Apache (en `apache\logs\error.log` aparece «Unable to load dynamic library
   'curl'»). Solución: en `C:\xampp\apache\conf\extra\httpd-xampp.conf`, antes de
   `LoadModule php_module`, añade
   `LoadFile "C:/xampp/php/brotlicommon.dll"` y `LoadFile "C:/xampp/php/brotlidec.dll"`,
   y reinicia Apache.
3. **Clave.** Copia `config/config.ejemplo.php` como `config/config.php` (ya está
   en `.gitignore`) y escribe tu clave gratuita de aistudio.google.com/apikey en
   `GEMINI_API_KEY`. `GEMINI_MODELO` debe ser un modelo vigente: `gemini-2.0-flash`
   fue retirado el 1 de junio de 2026.

La clave solo se usa en el servidor (`includes/ia.php`). Al pegar texto o subir
un PDF/TXT, no hace falta escribir el tema: Gemini lo identifica desde el
material y lo muestra en la pantalla de revisión para que el docente lo
confirme. Las preguntas generadas quedan en un borrador de la sesión hasta que
el docente las aprueba; solo las aprobadas se guardan. El nivel gratuito de
Gemini tiene límites por minuto y por día, y Google puede usar lo que se le envía
para mejorar sus productos: no envíes datos personales de estudiantes en los
textos.

## Pendiente

Ya existen clases con código de unión, evaluaciones asignadas a clases, un
editor básico de preguntas (selección múltiple, verdadero/falso y respuesta corta
con comparación exacta) y la presentación con temporizador, autoguardado y
calificación automática en el servidor.

El docente ya puede guardar preguntas de selección múltiple, verdadero/falso y
respuesta corta en su banco privado, eliminarlas y agregarlas a sus evaluaciones
que todavía no tienen intentos. El panel de resultados permite filtrar por
evaluación, consultar promedios y revisar las respuestas y calificaciones de
cada intento calificado; solo muestra evaluaciones propias. Desde el detalle de
cada clase puede entrar al apartado individual de un estudiante para consultar
las notas y respuestas de las evaluaciones asignadas allí. La recuperación de
contraseña por correo usa enlaces de un solo uso, con vencimiento y tokens
almacenados con hash; requiere configurar SMTP. Aún faltan creación, edición y
desactivación de usuarios desde administración, edición y reordenamiento de
preguntas, revisión manual de respuestas
abiertas, revisión de IA, exportación, auditoría operativa y PWA. Tampoco hay
límite de intentos al escribir códigos de clase. Los paneles
usan Bootstrap 5 desde CDN y cuentan con estilos básicos si no hay conexión.
Las tablas son una base inicial, no una garantía de que esos flujos funcionen.
También faltan protección contra fuerza bruta, pruebas integrales, revisión
legal y las mediciones de rendimiento y concurrencia solicitadas.
No se ha demostrado el cumplimiento de WCAG ni los umbrales de 3/5/30 segundos
o de 200 estudiantes simultáneos.

Una PWA en un celular distinto del servidor necesita HTTPS con un certificado
confiable; HTTP de una IP de red local no es un contexto seguro para instalarla.
