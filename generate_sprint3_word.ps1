<#
.SYNOPSIS
Generador del Documento Oficial Word (.docx) para Sprint 3
Autor: Mauricio Medina Camacho
Instructor: Javier Pinto
Institución: SENA - Centro de la Industria, la Empresa y los Servicios - Regional Huila
#>

Add-Type -AssemblyName System.IO.Compression.FileSystem

$baseDir = "c:\Users\mauri\OneDrive\Documentos\VS-PLATAFORMA-EVALUACIONES\VS-PLATAFORMA-EVALUACIONES--2"
$tempDir = Join-Path $baseDir "docx_build"
$outputDocx = Join-Path $baseDir "SPRINT_3_DOCUMENTACION_MAURICIO_MEDINA.docx"

if (Test-Path $tempDir) { Remove-Item -Recurse -Force $tempDir }
if (Test-Path $outputDocx) { Remove-Item -Force $outputDocx }

New-Item -ItemType Directory -Path "$tempDir\_rels" -Force | Out-Null
New-Item -ItemType Directory -Path "$tempDir\word\_rels" -Force | Out-Null
New-Item -ItemType Directory -Path "$tempDir\word\media" -Force | Out-Null

# Copiar Logo SENA
Copy-Item "$baseDir\sena_logo.png" "$tempDir\word\media\image1.png" -Force

# 1. [Content_Types].xml
$contentTypes = @'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Default Extension="png" ContentType="image/png"/>
  <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
  <Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>
</Types>
'@
[System.IO.File]::WriteAllText("$tempDir\[Content_Types].xml", $contentTypes, [System.Text.Encoding]::UTF8)

# 2. _rels/.rels
$rels = @'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>
'@
[System.IO.File]::WriteAllText("$tempDir\_rels\.rels", $rels, [System.Text.Encoding]::UTF8)

# 3. word/_rels/document.xml.rels
$docRels = @'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rIdStyles" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
  <Relationship Id="rIdLogo" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/image1.png"/>
</Relationships>
'@
[System.IO.File]::WriteAllText("$tempDir\word\_rels\document.xml.rels", $docRels, [System.Text.Encoding]::UTF8)

# 4. word/styles.xml
$styles = @'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
  <w:docDefaults>
    <w:rPrDefault>
      <w:rPr>
        <w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:cs="Times New Roman"/>
        <w:sz w:val="24"/>
        <w:szCs w:val="24"/>
        <w:lang w:val="es-CO"/>
      </w:rPr>
    </w:rPrDefault>
    <w:pPrDefault>
      <w:pPr>
        <w:spacing w:line="276" w:lineRule="auto" w:after="140"/>
      </w:pPr>
    </w:pPrDefault>
  </w:docDefaults>
  <w:style w:type="paragraph" w:default="1" w:styleId="Normal">
    <w:name w:val="Normal"/>
    <w:qFormat/>
    <w:rPr>
      <w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:cs="Times New Roman"/>
      <w:sz w:val="24"/>
      <w:szCs w:val="24"/>
    </w:rPr>
  </w:style>
</w:styles>
'@
[System.IO.File]::WriteAllText("$tempDir\word\styles.xml", $styles, [System.Text.Encoding]::UTF8)

# Helper functions for OpenXML building
function XmlEscape([string]$text) {
    if ([string]::IsNullOrEmpty($text)) { return "" }
    return $text.Replace("&", "&amp;").Replace("<", "&lt;").Replace(">", "&gt;").Replace('"', "&quot;").Replace("'", "&apos;")
}

function P([string]$text, [string]$align = "both", [int]$sz = 24, [bool]$bold = $false, [bool]$italic = $false, [int]$spaceBefore = 0, [int]$spaceAfter = 140, [string]$color = "000000") {
    $safeText = XmlEscape $text
    $bTag = if ($bold) { "<w:b/>" } else { "" }
    $iTag = if ($italic) { "<w:i/>" } else { "" }
    $colorTag = if ($color -ne "000000") { "<w:color w:val=`"$color`"/>" } else { "" }
    return @"
    <w:p>
      <w:pPr>
        <w:jc w:val="$align"/>
        <w:spacing w:before="$spaceBefore" w:after="$spaceAfter" w:line="276" w:lineRule="auto"/>
      </w:pPr>
      <w:r>
        <w:rPr>
          <w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:cs="Times New Roman"/>
          <w:sz w:val="$sz"/>
          <w:szCs w:val="$sz"/>
          $bTag
          $iTag
          $colorTag
        </w:rPr>
        <w:t xml:space="preserve">$safeText</w:t>
      </w:r>
    </w:p>
"@
}

function Heading1([string]$text) {
    return P -text $text -align "left" -sz 32 -bold $true -spaceBefore 280 -spaceAfter 140 -color "1E293B"
}

function Heading2([string]$text) {
    return P -text $text -align "left" -sz 28 -bold $true -spaceBefore 200 -spaceAfter 100 -color "334155"
}

function BoxScreenshot([string]$title, [string]$instruction) {
    $safeTitle = XmlEscape $title
    $safeInst = XmlEscape $instruction
    return @"
    <w:tbl>
      <w:tblPr>
        <w:tblW w:w="9200" w:type="dxa"/>
        <w:jc w:val="center"/>
        <w:tblBorders>
          <w:top w:val="dashed" w:sz="12" w:space="0" w:color="39A900"/>
          <w:left w:val="dashed" w:sz="12" w:space="0" w:color="39A900"/>
          <w:bottom w:val="dashed" w:sz="12" w:space="0" w:color="39A900"/>
          <w:right w:val="dashed" w:sz="12" w:space="0" w:color="39A900"/>
        </w:tblBorders>
        <w:shd w:val="clear" w:color="auto" w:fill="F8FAFC"/>
      </w:tblPr>
      <w:tr>
        <w:tc>
          <w:tcPr>
            <w:tcW w:w="9200" w:type="dxa"/>
            <w:tcMar>
              <w:top w:w="300" w:type="dxa"/>
              <w:bottom w:w="300" w:type="dxa"/>
              <w:left w:w="300" w:type="dxa"/>
              <w:right w:w="300" w:type="dxa"/>
            </w:tcMar>
          </w:tcPr>
          <w:p>
            <w:pPr><w:jc w:val="center"/><w:spacing w:after="80"/></w:pPr>
            <w:r>
              <w:rPr>
                <w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/>
                <w:sz w:val="24"/><w:szCs w:val="24"/><w:b/><w:color w:val="1E293B"/>
              </w:rPr>
              <w:t>📷 $safeTitle</w:t>
            </w:r>
          </w:p>
          <w:p>
            <w:pPr><w:jc w:val="center"/><w:spacing w:after="240"/></w:pPr>
            <w:r>
              <w:rPr>
                <w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/>
                <w:sz w:val="22"/><w:szCs w:val="22"/><w:i/><w:color w:val="64748B"/>
              </w:rPr>
              <w:t>[ $safeInst ]</w:t>
            </w:r>
          </w:p>
          <w:p>
            <w:pPr><w:jc w:val="center"/><w:spacing w:after="80"/></w:pPr>
            <w:r>
              <w:rPr><w:sz w:val="20"/><w:color w:val="94A3B8"/></w:rPr>
              <w:t>(Haz clic aquí y presiona Ctrl + V para pegar la imagen)</w:t>
            </w:r>
          </w:p>
        </w:tc>
      </w:tr>
    </w:tbl>
    <w:p><w:pPr><w:spacing w:after="160"/></w:pPr></w:p>
"@
}

# Image OpenXML block for SENA Logo on cover page
$senaLogoXml = @"
    <w:p>
      <w:pPr><w:jc w:val="center"/><w:spacing w:before="300" w:after="240"/></w:pPr>
      <w:r>
        <w:drawing>
          <wp:inline distT="0" distB="0" distL="0" distR="0">
            <wp:extent cx="1600000" cy="1600000"/>
            <wp:docPr id="1" name="Logo SENA"/>
            <wp:cNvGraphicFramePr>
              <a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/>
            </wp:cNvGraphicFramePr>
            <a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">
              <a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">
                <pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">
                  <pic:nvPicPr>
                    <pic:cNvPr id="0" name="image1.png"/>
                    <pic:cNvPicPr/>
                  </pic:nvPicPr>
                  <pic:blipFill>
                    <a:blip r:embed="rIdLogo"/>
                    <a:stretch><a:fillRect/></a:stretch>
                  </pic:blipFill>
                  <pic:spPr>
                    <a:xfrm>
                      <a:off x="0" y="0"/>
                      <a:ext cx="1600000" cy="1600000"/>
                    </a:xfrm>
                    <a:prstGeom prst="rect"><a:avLst/></a:prstGeom>
                  </pic:spPr>
                </pic:pic>
              </a:graphicData>
            </a:graphic>
          </wp:inline>
        </w:drawing>
      </w:r>
    </w:p>
"@

# Assembly of the Body
$docBody = New-Object System.Text.StringBuilder

# ==========================================
# PORTADA
# ==========================================
$null = $docBody.Append($senaLogoXml)
$null = $docBody.Append((P -text "SERVICIO NACIONAL DE APRENDIZAJE (SENA)" -align "center" -sz 28 -bold $true -spaceAfter 60 -color "39A900"))
$null = $docBody.Append((P -text "CENTRO DE LA INDUSTRIA, LA EMPRESA Y LOS SERVICIOS" -align "center" -sz 24 -bold $true -spaceAfter 40))
$null = $docBody.Append((P -text "REGIONAL HUILA" -align "center" -sz 24 -bold $true -spaceAfter 400))

$null = $docBody.Append((P -text "SPRINT 3: INFORME DE IMPLEMENTACIÓN Y ENTREGABLES" -align "center" -sz 32 -bold $true -spaceAfter 100 -color "1E293B"))
$null = $docBody.Append((P -text "APLICACIÓN WEB INTEGRADA — PLATAFORMA DE EVALUACIONES" -align "center" -sz 28 -bold $true -spaceAfter 400 -color "0284C7"))

$null = $docBody.Append((P -text "Programa de Formación: Análisis y Desarrollo de Software (ADSO)" -align "center" -sz 24 -spaceAfter 300))

$null = $docBody.Append((P -text "Presentado por:" -align "center" -sz 24 -bold $true -spaceAfter 40))
$null = $docBody.Append((P -text "Mauricio Medina Camacho" -align "center" -sz 28 -bold $true -spaceAfter 200 -color "1E293B"))

$null = $docBody.Append((P -text "Instructor Líder:" -align "center" -sz 24 -bold $true -spaceAfter 40))
$null = $docBody.Append((P -text "Javier Pinto" -align "center" -sz 26 -spaceAfter 400))

$null = $docBody.Append((P -text "Neiva, Huila — Colombia" -align "center" -sz 24 -spaceAfter 40))
$null = $docBody.Append((P -text "Noviembre de 2026" -align "center" -sz 24 -spaceAfter 100))

# Salto de página tras la portada
$null = $docBody.Append("<w:p><w:r><w:br w:type=`"page`"/></w:r></w:p>")

# ==========================================
# INTRODUCCIÓN Y CONTEXTO
# ==========================================
$null = $docBody.Append((Heading1 "1. Introducción y Alcance del Sprint 3"))
$null = $docBody.Append((P "El presente documento técnico registra de manera detallada y estructurada el cumplimiento integral de todos los entregables correspondientes al Sprint 3 del proyecto 'Plataforma de Evaluaciones en Línea'. El objetivo fundamental de este ciclo de desarrollo consistió en lograr una aplicación plenamente integrada, combinando interfaces de usuario responsivas, consumo de servicios API seguros, validaciones rigurosas en dos niveles (cliente y servidor), incorporación de funcionalidades pedagógicas avanzadas y la verificación formal mediante una suite automatizada de pruebas de integración."))

$null = $docBody.Append((P "A continuación, se desarrolla cada uno de los cinco entregables requeridos en la rúbrica oficial de evaluación, aportando la justificación técnica y los espacios destinados a las evidencias gráficas del aplicativo funcionando en el entorno XAMPP."))

# ==========================================
# ENTREGABLE 1: CONSTRUIR INTERFACES
# ==========================================
$null = $docBody.Append((Heading1 "2. Entregable 1: Construir Interfaces"))
$null = $docBody.Append((P "Se diseñó y construyó un ecosistema de interfaces web modernas, limpias e intuitivas bajo lineamientos de accesibilidad, usabilidad y diseño responsivo, adaptables tanto a dispositivos de escritorio como a tabletas y teléfonos móviles."))

$null = $docBody.Append((Heading2 "2.1. Arquitectura de Interfaces por Rol"))
$null = $docBody.Append((P "• Área Pública y Acceso: Dispone de una página de aterrizaje (landing.php) informativa y atractiva, complementada con un portal de acceso y registro (login.html) mediante componentes visuales de cambio dinámico entre inicio de sesión y registro de usuario."))
$null = $docBody.Append((P "• Panel Docente: Diseñado para la productividad pedagógica, incluye gestión de aulas virtuales con códigos alfanuméricos, panel de control con métricas en tiempo real, creación y programación de exámenes, banco personal de preguntas y módulo interactivo de revisión de preguntas generadas por Inteligencia Artificial."))
$null = $docBody.Append((P "• Panel Estudiante: Enfocado en la concentración durante la prueba, ofrece listado de evaluaciones disponibles y próximas, visualización de clases inscritas, pantalla de presentación de examen con temporizador regresivo dinámico, barra de progreso interactiva y reporte detallado de resultados y retroalimentación."))
$null = $docBody.Append((P "• Panel Administrador: Módulo centralizado para la auditoría de clases, supervisión institucional y asignación o cambio de roles a los usuarios registrados."))
$null = $docBody.Append((P "• Componentes Especializados: Integración de la librería Flatpickr para la selección elegante y validada de fecha y hora, badges de estado en vivo (Disponible, Próxima, Cerrada) e interfaz de edición de perfil con avatar personalizable."))

$null = $docBody.Append((Heading2 "2.2. Evidencias Gráficas de Interfaces Construidas"))
$null = $docBody.Append((BoxScreenshot "Captura 1: Página de Aterrizaje (Landing Page) y Menú de Acceso" "Pegar aquí captura de pantalla de la página principal pública (landing.php)"))
$null = $docBody.Append((BoxScreenshot "Captura 2: Pantalla de Inicio de Sesión y Registro con Validación en Vivo" "Pegar aquí captura del formulario en login.html mostrando los campos y mensajes visuales"))
$null = $docBody.Append((BoxScreenshot "Captura 3: Panel del Docente y Formulario de Exámenes con Flatpickr" "Pegar aquí captura de evaluacion_form.php con el selector de fecha y hora desplegado"))
$null = $docBody.Append((BoxScreenshot "Captura 4: Interfaz de Presentación de Examen con Cronómetro en Vivo" "Pegar aquí captura de estudiante/examen.php con el temporizador y barra de progreso"))
$null = $docBody.Append((BoxScreenshot "Captura 5: Pantalla de Calificación y Retroalimentación Pedagógica" "Pegar aquí captura de estudiante/resultado.php con la nota obtenida y desglose"))

# Salto de página
$null = $docBody.Append("<w:p><w:r><w:br w:type=`"page`"/></w:r></w:p>")

# ==========================================
# ENTREGABLE 2: INTEGRAR FRONTEND CON API
# ==========================================
$null = $docBody.Append((Heading1 "3. Entregable 2: Integrar Frontend con API"))
$null = $docBody.Append((P "La plataforma implementa una arquitectura híbrida optimizada que integra el frontend con endpoints RESTful mediante peticiones asíncronas con la Fetch API de JavaScript, transmitiendo cargas en formato JSON y protegiendo las transacciones con tokens CSRF y cookies de sesión seguras."))

$null = $docBody.Append((Heading2 "3.1. Especificación de Endpoints Integrados"))
$null = $docBody.Append((P "1. GET /public/api/index.php?action=session: Consulta de forma reactiva el estado de autenticación del usuario, entregando su rol, nombre, token CSRF vigente, texto de política de privacidad y si posee códigos de vinculación pendientes."))
$null = $docBody.Append((P "2. POST /public/api/index.php?action=login: Procesa credenciales de acceso con verificación hash bcrypt, validando adicionalmente el portal de origen ('publico' vs 'admin') para impedir accesos cruzados no autorizados."))
$null = $docBody.Append((P "3. POST /public/api/index.php?action=register: Endpoint para el alta de nuevas cuentas de docentes y estudiantes con verificación de política de privacidad y unicidad de correo en base de datos."))
$null = $docBody.Append((P "4. POST /public/api/index.php?action=logout: Cierre de sesión seguro, regeneración del identificador de sesión y destrucción de cookies activas."))
$null = $docBody.Append((P "5. POST /public/estudiante/examen_api.php: Endpoint de autoguardado en tiempo real ejecutado automáticamente cada 30 segundos durante la presentación del examen, garantizando la persistencia de respuestas ante caídas de fluido eléctrico o desconexión."))

$null = $docBody.Append((Heading2 "3.2. Evidencias Gráficas de Integración con API"))
$null = $docBody.Append((BoxScreenshot "Captura 6: Consumo de Endpoints API desde Thunder Client o Consola del Navegador" "Pegar aquí captura de prueba del endpoint /api/index.php?action=session o login mostrando respuesta JSON"))
$null = $docBody.Append((BoxScreenshot "Captura 7: Autoguardado Asíncrono en Tiempo Real (examen_api.php)" "Pegar aquí captura de la pestaña Network en DevTools mostrando las peticiones fetch de guardado"))

# ==========================================
# ENTREGABLE 3: IMPLEMENTAR VALIDACIONES
# ==========================================
$null = $docBody.Append((Heading1 "4. Entregable 3: Implementar Validaciones"))
$null = $docBody.Append((P "Para garantizar la integridad lógica y la seguridad de la información, se implementó una estrategia de validación en dos capas independientes y complementarias: validación del lado del cliente (Frontend) y validación del lado del servidor (Backend)."))

$null = $docBody.Append((Heading2 "4.1. Mecanismos de Validación Implementados"))
$null = $docBody.Append((P "• Validación de Formularios de Acceso: Verificación en tiempo real de longitud mínima de contraseña (8 caracteres mínimo, máximo 72 bytes por estándar Bcrypt), comprobación estricta de estructura RFC de correo electrónico y obligatoriedad en la aceptación de la política de tratamiento de datos personales."))
$null = $docBody.Append((P "• Protección Antifraude y CSRF: Implementación de tokens criptográficos generados por el servidor y cotejados en cada petición POST mediante hash_equals(), neutralizando ataques de falsificación de peticiones en sitios cruzados."))
$null = $docBody.Append((P "• Prevención de Inyección SQL: La totalidad de interacciones con la base de datos se realiza a través de Sentencias Preparadas con PDO (Prepared Statements), con vinculación estricta de parámetros y tipos de datos."))
$null = $docBody.Append((P "• Coherencia Temporal de Evaluaciones: Se configuró la zona horaria oficial 'America/Bogota' tanto en PHP como en la sesión de MySQL (-05:00), validando rigurosamente que la fecha de cierre sea siempre posterior a la fecha de apertura y restringiendo la presentación únicamente dentro del rango programado."))
$null = $docBody.Append((P "• Control de Tiempo de Examen: Validación en el servidor que contrasta el inicio de la prueba contra el tiempo límite permitido más un margen de tolerancia (gracia), enviando y calificando automáticamente las respuestas si el estudiante excede el tiempo."))

$null = $docBody.Append((Heading2 "4.2. Evidencias Gráficas de Validaciones"))
$null = $docBody.Append((BoxScreenshot "Captura 8: Mensajes de Validación en Pantalla ante Datos Inválidos" "Pegar aquí captura de los avisos de error bajo los campos en el registro o creación de examen"))

# Salto de página
$null = $docBody.Append("<w:p><w:r><w:br w:type=`"page`"/></w:r></w:p>")

# ==========================================
# ENTREGABLE 4: FUNCIONALIDADES PRINCIPALES
# ==========================================
$null = $docBody.Append((Heading1 "5. Entregable 4: Incorporar Funcionalidades Principales"))
$null = $docBody.Append((P "El sistema incorpora de manera funcional e integrada todas las operaciones de negocio necesarias para soportar el ciclo de evaluación académica moderno:"))

$null = $docBody.Append((Heading2 "5.1. Módulos y Funcionalidades Integradas"))
$null = $docBody.Append((P "1. Control de Acceso Basado en Roles (RBAC): Control de acceso estricto mediante middleware que restringe las rutas según el rol (Administrador, Docente, Estudiante)."))
$null = $docBody.Append((P "2. Gestión de Aulas Virtuales con Códigos de Unión: Creación de clases identificadas por color e institución, generando códigos alfanuméricos normalizados (ej. AB12CD) y enlaces de invitación directa."))
$null = $docBody.Append((P "3. Ciclo Completo de Evaluaciones: Configuración de notas mínimas aprobatorias, intentos permitidos, opción de orden aleatorio de preguntas y retroalimentación configurable."))
$null = $docBody.Append((P "4. Integración de Inteligencia Artificial (Google Gemini API): Incorporación de la API de Google Gemini en includes/ia.php para generar cuestionarios automáticos a partir de temarios o documentos de texto, con interfaz de revisión previa a su almacenamiento."))
$null = $docBody.Append((P "5. Motor de Calificación Automática: Procesamiento instantáneo de respuestas para preguntas de opción múltiple, falso/verdadero y preguntas de respuesta corta con normalización ortográfica (insensible a tildes y mayúsculas)."))

$null = $docBody.Append((Heading2 "5.2. Evidencias Gráficas de Funcionalidades Principales"))
$null = $docBody.Append((BoxScreenshot "Captura 9: Gestión de Aulas Virtuales y Códigos de Invitación" "Pegar aquí captura de docente/clases.php mostrando las tarjetas con código y enlaces"))
$null = $docBody.Append((BoxScreenshot "Captura 10: Generador de Preguntas con Inteligencia Artificial (Gemini API)" "Pegar aquí captura de docente/ia.php mostrando la generación y revisión de preguntas asistidas por IA"))

# ==========================================
# ENTREGABLE 5: PRUEBAS DE INTEGRACIÓN
# ==========================================
$null = $docBody.Append((Heading1 "6. Entregable 5: Ejecutar Pruebas de Integración"))
$null = $docBody.Append((P "Se diseñó, construyó y ejecutó una suite automatizada de pruebas de integración que valida de extremo a extremo la integridad estructural, la seguridad, la persistencia en base de datos y la operatividad de los módulos."))

$null = $docBody.Append((Heading2 "6.1. Herramientas de Pruebas Implementadas"))
$null = $docBody.Append((P "• Suite de Pruebas por Consola (CLI): Ubicada en tests/test_integracion.php, permite la ejecución desatendida desde terminal arrojando resultados por módulo."))
$null = $docBody.Append((P "• Panel Visual de Pruebas (Web): Ubicado en public/test_runner.php, accesible desde navegador (http://localhost/evaluaciones/public/test_runner.php) para inspección visual directa con métricas en milisegundos."))

$null = $docBody.Append((Heading2 "6.2. Resultados Oficiales de la Ejecución (100% de Éxito)"))
$null = $docBody.Append((P "• Total de Pruebas Ejecutadas: 15"))
$null = $docBody.Append((P "• Pruebas Aprobadas (PASÓ): 15"))
$null = $docBody.Append((P "• Pruebas Fallidas: 0"))
$null = $docBody.Append((P "• Porcentaje de Éxito: 100.0%"))

$null = $docBody.Append((Heading2 "6.3. Evidencias Gráficas de las Pruebas de Integración"))
$null = $docBody.Append((BoxScreenshot "Captura 11: Ejecución de Pruebas de Integración por Consola (CLI)" "Pegar aquí captura de la terminal ejecutando php tests/test_integracion.php mostrando 15/15 PASÓ"))
$null = $docBody.Append((BoxScreenshot "Captura 12: Panel Visual de Pruebas en Navegador (test_runner.php)" "Pegar aquí captura de http://localhost/evaluaciones/public/test_runner.php con los badges verdes"))

# Salto de página
$null = $docBody.Append("<w:p><w:r><w:br w:type=`"page`"/></w:r></w:p>")

# ==========================================
# CONCLUSIONES
# ==========================================
$null = $docBody.Append((Heading1 "7. Conclusiones y Estado del Entregable"))
$null = $docBody.Append((P "1. Integración Plena: Todos los componentes construidos en los diferentes sprints convergen en una solución armónica y funcional que opera con estabilidad en el entorno local XAMPP."))
$null = $docBody.Append((P "2. Robustez Técnica: La implementación de validaciones en dos niveles junto con el uso de PDO y protección contra CSRF garantiza un software confiable y alineado con los estándares de seguridad web."))
$null = $docBody.Append((P "3. Verificación Demostrable: El cumplimiento de la rúbrica queda completamente certificado tanto por la documentación técnica provista como por la suite de pruebas automatizadas con el 100% de casos aprobados."))
$null = $docBody.Append((P "4. Repositorio Actualizado: Todos los archivos de código fuente, pruebas y documentación se encuentran sincronizados y respaldados en el repositorio oficial de GitHub de la formación."))

# Finalize document.xml
$documentXml = @"
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"
            xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"
            xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"
            xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"
            xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">
  <w:body>
$($docBody.ToString())
    <w:sectPr>
      <w:pgSz w:w="12240" w:h="15840"/>
      <w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="720" w:footer="720" w:gutter="0"/>
    </w:sectPr>
  </w:body>
</w:document>
"@

[System.IO.File]::WriteAllText("$tempDir\word\document.xml", $documentXml, [System.Text.Encoding]::UTF8)

# Comprimir a archivo DOCX
[System.IO.Compression.ZipFile]::CreateFromDirectory($tempDir, $outputDocx)

# Limpiar carpeta temporal
Remove-Item -Recurse -Force $tempDir

Write-Host "========================================================="
Write-Host "DOCUMENTO WORD GENERADO EXITOSAMENTE:"
Write-Host $outputDocx
Write-Host "Tamaño: $((Get-Item $outputDocx).Length) bytes"
Write-Host "========================================================="
