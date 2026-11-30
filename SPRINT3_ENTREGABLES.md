# 📦 SPRINT 3: Entregables del Proyecto — Aplicación Integrada

**Proyecto:** VS Plataforma de Evaluaciones en Línea  
**Fecha de entrega:** Noviembre 2026  
**Estado:** ✅ 100% Completado y Verificado  

---

## 📑 Tabla de Contenidos
1. [Construir interfaces](#1-construir-interfaces)
2. [Integrar frontend con API](#2-integrar-frontend-con-api)
3. [Implementar validaciones](#3-implementar-validaciones)
4. [Incorporar funcionalidades principales](#4-incorporar-funcionalidades-principales)
5. [Ejecutar pruebas de integración](#5-ejecutar-pruebas-de-integración)

---

## 1. Construir Interfaces

Se desarrollaron y estilizaron interfaces intuitivas, modernas y adaptables (*responsive*) para los 3 roles del sistema y la zona pública.

### 🖥️ Módulos de Interfaces Construidas:
* **Área Pública y Acceso:**
  * `public/landing.php`: Página de inicio con presentación, características y llamados a la acción.
  * `public/login.html`: Interfaz SPA con pestañas dinámicas para Inicio de Sesión y Registro con validación en tiempo real.
* **Módulo Docente:**
  * `public/docente/dashboard.php`: Métricas clave (total de evaluaciones, intentos recibidos, preguntas).
  * `public/docente/clases.php` y `clase_form.php`: Gestión de aulas, colores institucionales y códigos de acceso.
  * `public/docente/evaluaciones.php` y `evaluacion_form.php`: Programador de exámenes integrado con selector de fecha y hora **Flatpickr**, atajos temporales y estado en vivo.
  * `public/docente/preguntas.php` y `banco.php`: Editor de preguntas de opción múltiple, V/F y respuesta corta.
  * `public/docente/ia.php` e `ia_revision.php`: Interfaz para generar y revisar preguntas asistidas por Inteligencia Artificial.
  * `public/docente/resultados.php`: Reporte analítico de calificaciones por estudiante e intento.
* **Módulo Estudiante:**
  * `public/estudiante/dashboard.php`: Panel de bienvenida con evaluaciones disponibles y próximas.
  * `public/estudiante/clases.php` y `unirse.php`: Explorador de clases y formulario para ingresar códigos de acceso.
  * `public/estudiante/examen.php`: Interfaz interactiva de presentación de examen con **temporizador regresivo en vivo**, barra de progreso y estado de autoguardado en la nube.
  * `public/estudiante/resultado.php`: Desglose de puntuación, nota final y retroalimentación pedagógica.
* **Módulo Administrador:**
  * `public/admin/dashboard.php`: Panel general de supervisión de la plataforma.
  * `public/admin/usuarios.php`: Administración y cambio de roles de usuarios.
  * `public/admin/clases.php`: Auditoría global de clases e instituciones.
* **Común:**
  * `public/perfil.php` (en cada rol): Gestión de perfil personal y subida/cambio de avatar.

---

## 2. Integrar Frontend con API

La aplicación cuenta con una arquitectura integrada que combina comunicación asíncrona mediante **Fetch API / REST** con procesamiento seguro del lado del servidor.

### 🌐 Endpoints de la API REST Implementados:

| Método | Endpoint | Acción | Formato | Autenticación |
| :--- | :--- | :--- | :---: | :---: |
| `GET` | `/public/api/index.php?action=session` | Consulta el estado de sesión, usuario activo y token CSRF. | JSON | Cookie de Sesión |
| `POST` | `/public/api/index.php?action=login` | Autentica usuarios diferenciando portal público y administrativo. | JSON | Token CSRF |
| `POST` | `/public/api/index.php?action=register` | Registra estudiantes o docentes con validación de política de datos. | JSON | Token CSRF |
| `POST` | `/public/api/index.php?action=logout` | Cierre seguro de sesión y revocación de credenciales. | JSON | Token CSRF |
| `POST` | `/public/estudiante/examen_api.php` | **Autoguardado en tiempo real** de respuestas durante el examen (cada 30s). | JSON | Sesión Estudiante + CSRF |

### 🔄 Flujo de Integración en el Cliente:
1. **`public/assets/app.js`**: Consume la API con `fetch()`, gestiona cabeceras `X-CSRF-Token`, maneja respuestas HTTP y actualiza el DOM de forma reactiva sin recargar la página.
2. **`public/assets/js/examen.js`**: Realiza peticiones periódicas en segundo plano a `examen_api.php`, garantizando que ninguna respuesta del estudiante se pierda ante cortes de conexión.

---

## 3. Implementar Validaciones

Se implementó una estrategia de **doble validación (Frontend y Backend)** para garantizar la consistencia e integridad de los datos.

### 🛡️ Matriz de Validaciones:

| Área | Frontend (Cliente) | Backend (Servidor) |
| :--- | :--- | :--- |
| **Autenticación** | Longitud de clave en vivo, regex de email. | Hash Bcrypt seguro, filtro RFC de correo, verificación de rol activo. |
| **Seguridad CSRF** | Envío automático de `X-CSRF-Token`. | Comparación estricta con `hash_equals()` en cada petición `POST`. |
| **Evaluaciones** | Restricciones visuales en Flatpickr (mínimo fecha actual). | Comprobación de `apertura < cierre`, zona horaria Colombia (`America/Bogota`). |
| **Preguntas** | Opciones mínimas según tipo de pregunta. | Validación de puntajes (1-1000), sanitización UTF-8 contra XSS. |
| **Examen** | Bloqueo al expirar el temporizador local. | Verificación de tiempo en servidor con ventana de gracia para envíos tardíos. |
| **Inyección SQL** | — | **100% de consultas preparadas con PDO** y tipado estricto de parámetros. |

---

## 4. Incorporar Funcionalidades Principales

El sistema integra todos los casos de uso esenciales del ciclo evaluativo académico:

* **Control de Acceso Basado en Roles (RBAC):** Separación estricta de privilegios entre Administrador, Docente y Estudiante mediante middleware en `bootstrap.php`.
* **Gestión de Aulas Virtuales:** Generación automática de códigos alfanuméricos únicos (`normalizarCodigo()`) para que los estudiantes se unan fácilmente.
* **Motor de Evaluaciones:** Creación de pruebas con notas mínimas configurables, intentos permitidos y control de acceso por aula.
* **Integración con Inteligencia Artificial (Google Gemini API):** Módulo en `includes/ia.php` capaz de generar baterías de preguntas a partir de un tema o documento base.
* **Motor de Calificación Automática:** Evaluación inmediata de selección múltiple, verdadero/falso y respuesta corta normalizada (insensible a acentos o mayúsculas).

---

## 5. Ejecutar Pruebas de Integración

Se diseñó e implementó una suite integral de pruebas automatizadas que valida los 5 componentes del Sprint 3.

### 🧪 Ejecución de Pruebas:

#### Opción A: Desde la Consola (CLI)
```bash
php tests/test_integracion.php
```

#### Opción B: Desde el Navegador
Abre la siguiente URL en tu navegador con XAMPP activo:
👉 **[http://localhost/evaluaciones/public/test_runner.php](http://localhost/evaluaciones/public/test_runner.php)**

### 📊 Resultados de la Suite de Pruebas:

```text
=========================================================
   REPORTE DE PRUEBAS DE INTEGRACIÓN - SPRINT 3
=========================================================

[1. Interfaces]
  [PASÓ] Existencia de todas las interfaces clave del sistema
  [PASÓ] Componentes UI y librerías frontend (Flatpickr y Bootstrap)

[2. API REST]
  [PASÓ] Disponibilidad del endpoint central de API (public/api/index.php)
  [PASÓ] Integración con cliente JS en login.html (app.js)
  [PASÓ] Endpoint de autoguardado en tiempo real de exámenes (examen_api.php)

[3. Validaciones]
  [PASÓ] Validación de contraseña (mínimo 8 caracteres, límite 72 bytes)
  [PASÓ] Validación estricta de correo electrónico RFC
  [PASÓ] Validación y protección CSRF con hash_equals
  [PASÓ] Validación de tipos de preguntas y límites de puntaje
  [PASÓ] Validación de coherencia temporal (Apertura < Cierre y Zona Horaria Colombia)

[4. Funcionalidades]
  [PASÓ] Módulo de Clases: Formato y normalización de códigos de unión
  [PASÓ] Módulo de Evaluaciones: Lógica de estados y distintivos visuales
  [PASÓ] Módulo de Exámenes: Normalización y calificación de respuestas cortas
  [PASÓ] Módulo de Inteligencia Artificial (Google Gemini API)

[5. Integración]
  [PASÓ] Integridad estructural de la base de datos (conexión PDO)

---------------------------------------------------------
Total de pruebas: 15 | Pasadas: 15 | Fallidas: 0
Porcentaje de éxito: 100%
=========================================================
```

---
*Documento de entrega generado para Sprint 3.*
