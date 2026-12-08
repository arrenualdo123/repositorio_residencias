# Manual del Programador — Repositorio Bibliográfico Institucional (REBI-TSJ / ReBI-lh)

**Institución:** Tecnológico Superior de Jalisco, Unidad Académica La Huerta (TSJ La Huerta)  
**Carrera:** Ingeniería en Sistemas Computacionales (`ISIC-2010-224`)  
**Autor:** Jese Salomon Arreola Torres (No. de Control: `220112251`)  
**Versión del sistema:** 1.0  
**Fecha:** Diciembre de 2026  

---

## 1. Propósito y Alcance

Este manual técnico documenta la arquitectura, configuración, estructura de código, base de datos, API REST, pruebas automatizadas y procedimientos de despliegue y mantenimiento del **Repositorio Bibliográfico Institucional para el TSJ La Huerta**. Está dirigido a desarrolladores, administradores de sistemas y personal de soporte del Departamento de Sistemas y Tecnologías de la Información encargados de mantener, auditar o extender la plataforma.

---

## 2. Arquitectura General y Pila Tecnológica

El sistema implementa una arquitectura desacoplada **Cliente-Servidor** basada en una aplicación de página única (**SPA**) que consume servicios **API REST** en formato JSON (y flujos binarios para documentos PDF/DOCX).

| Capa | Tecnología | Versión / Especificación | Función principal |
| :--- | :--- | :--- | :--- |
| **Frontend (SPA)** | React + TypeScript + Vite + Tailwind CSS | React `^19.2.8`, TypeScript `~6.0.2`, Vite `^8.4.1`, Tailwind `^4.3.3` | Interfaz por roles (`PublicView`, `StudentView`, `AdminView`), gestión de formularios, ficha Dublin Core y cita APA 7.ª ed. |
| **Backend (API REST)** | Laravel + PHP | Laravel `^12.0`, PHP `>= 8.2` (producción: `8.3`) | Lógica de negocio, validación de archivos, control de acceso (RBAC) y acceso a datos mediante Eloquent ORM. |
| **Autenticación** | Laravel Sanctum | `^4.0` | Emisión, almacenamiento (`personal_access_tokens`) y verificación de *Bearer Tokens*. |
| **Base de Datos** | PostgreSQL | PostgreSQL `16` | Persistencia relacional, llaves foráneas, restricciones de unicidad e índices de búsqueda. |
| **Almacenamiento** | Disco local privado (`local`) | `backend/storage/app/private` | Resguardo fuera de la raíz pública web para expedientes privados (`student-documents/`) y publicaciones (`public-repository/`). |
| **Servidor Web / Proxy** | Nginx + PHP-FPM | Ubuntu Server 24.04 LTS | Publicación de estáticos compilados (`front/dist`) y despacho de `/api` hacia Laravel vía socket Unix. |
| **Publicación externa** | Cloudflare Tunnel (`cloudflared`) | Servicio `systemd` | Exposición segura por HTTPS sin abrir puertos entrantes en el servidor. |
| **Pruebas y Calidad** | PHPUnit + ESLint + `tsc` | PHPUnit `^11.5.50`, ESLint `^10.9.0` | Pruebas de integración backend (`php artisan test`) y verificación estática de tipos frontend (`npx tsc -b`). |

---

## 3. Estructura del Repositorio

```text
repositorio_residencias/
├── backend/                          # API REST en Laravel 12
│   ├── app/
│   │   ├── Http/Controllers/         # Controladores REST (Auth, Student*, Admin*, RepositorySearch)
│   │   └── Models/                   # Modelos Eloquent (User, ResidenceExpedient, StudentDocument, RepositoryEntry)
│   ├── bootstrap/app.php             # Registro de rutas (web, api, console) y middlewares
│   ├── config/
│   │   ├── filesystems.php           # Configuración del disco 'local' -> storage/app/private
│   │   └── residence.php             # Catálogo oficial de carreras, periodos y 13 requisitos
│   ├── database/
│   │   ├── factories/UserFactory.php # Factoría de usuarios para pruebas
│   │   ├── migrations/               # 16 migraciones incrementales del esquema
│   │   └── seeders/DatabaseSeeder.php# Datos de ejemplo para desarrollo
│   ├── public/index.php              # Punto de entrada HTTP de Laravel
│   ├── routes/api.php                # Definición de rutas públicas y protegidas (auth:sanctum)
│   ├── storage/app/private/          # Almacenamiento real de archivos (privado y público controlado)
│   ├── tests/Feature/                # Pruebas automatizadas (AdminExpedientTest, RepositoryAndDocumentsTest)
│   ├── .env.example                  # Plantilla de variables de entorno del backend
│   ├── composer.json                 # Dependencias PHP y scripts (setup, dev, test)
│   └── phpunit.xml                   # Entorno de pruebas (DB_DATABASE=repositorio_residencias_test)
├── front/                            # Aplicación SPA en React 19 + TypeScript
│   ├── public/                       # Recursos estáticos públicos (favicon.svg; icontsj.png en producción)
│   ├── src/
│   │   ├── components/
│   │   │   ├── App.tsx               # Vistas PublicView, StudentView, AdminView y DublinCoreModal
│   │   │   ├── AuthModal.tsx         # Modal de inicio de sesión y registro con validación institucional
│   │   │   ├── AuthModal.css         # Estilos del modal de autenticación
│   │   │   └── App.css / landing.*   # Estilos complementarios
│   │   ├── Index.css                 # Variables de paleta institucional (--palette-a..f, --brand-navy)
│   │   ├── Index.tsx                 # Punto de montaje de React en #root
│   │   └── declarations.d.ts
│   ├── index.html                    # Documento HTML raíz (título ReBI-lh e ícono /icontsj.png)
│   ├── package.json                  # Dependencias Node y scripts (dev, build, lint, preview)
│   ├── tsconfig.json / tsconfig.app.json # Configuración TypeScript (noEmit: true)
│   └── vite.config.ts                # Configuración de Vite + plugin Tailwind CSS
├── scripts/
│   ├── backup.sh                     # Script de respaldo de PostgreSQL + storage/app en .tar.gz
│   └── nginx-rebi.conf               # Plantilla de configuración Nginx para SPA + /api
└── docs/                             # Documentación técnica del proyecto (Manual del Programador)
```

---

## 4. Requisitos e Instalación en Entorno de Desarrollo

### 4.1. Prerrequisitos de software
- **PHP >= 8.2** con extensiones: `cli`, `common`, `mbstring`, `xml`, `pgsql`, `pdo`, `curl`, `zip`, `intl`, `bcmath`.
- **Composer 2.x**
- **Node.js (LTS 20/22+)** y **npm**
- **PostgreSQL 16** (servidor y cliente `psql`)
- **Git**

### 4.2. Configuración de PostgreSQL (local)
El proyecto requiere dos bases de datos: `repositorio_residencias` (operación/desarrollo) y `repositorio_residencias_test` (pruebas automatizadas definidas en `backend/phpunit.xml`).

```bash
# Crear las bases de datos (el usuario y la contraseña deben coincidir con backend/.env)
sudo -u postgres createdb -O postgres repositorio_residencias
sudo -u postgres createdb -O postgres repositorio_residencias_test
```

### 4.3. Configuración del Backend
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
```

> Nota: `backend/.env` no se versiona (usa `backend/.env.example` como plantilla). `php artisan storage:link` no es necesario: los archivos se sirven por controladores autenticados/públicos controlados.

Variables clave en `backend/.env`:

```ini
APP_NAME=Laravel
APP_ENV=local
APP_DEBUG=true            # En producción: APP_ENV=production y APP_DEBUG=false
APP_URL=http://localhost

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=repositorio_residencias
DB_USERNAME=<usuario_postgres>
DB_PASSWORD=<contraseña_segura>

FILESYSTEM_DISK=local

# Expiración de tokens Sanctum en minutos (1440 = 24 horas)
SANCTUM_TOKEN_EXPIRATION=1440
```

### 4.4. Configuración del Frontend
```bash
cd front
npm ci   # recomendado (usa package-lock.json); alternativamente: npm install
```

Archivo `front/.env` (no se versiona; créalo manualmente):
- **En desarrollo local** (sin Nginx, usando `php artisan serve` + `npm run dev`):
  ```ini
  VITE_API_URL=http://localhost:8000/api
  ```
- **En producción detrás de Nginx** (mismo origen que sirve la SPA y hace proxy de `/api`):
  ```ini
  VITE_API_URL=/api
  ```

> En producción, frontend y API comparten el mismo origen (`/` y `/api` detrás de Nginx), por lo que CORS no interviene. La configuración CORS del backend aplica principalmente al desarrollo local (`localhost:5173`).

### 4.5. Ejecución en desarrollo
Abrir dos terminales:
```bash
# Terminal 1: Backend API en http://127.0.0.1:8000
cd backend
php artisan serve
```
```bash
# Terminal 2: Frontend Vite en http://localhost:5173
cd front
npm run dev
```

---

## 5. Capa de Datos y Modelos Eloquent

### 5.1. Reglas de configuración institucional (`backend/config/residence.php`)
Centraliza tres catálogos consumidos por backend y frontend:
- **Carreras oficiales (`careers`):**
  - `ISC`: Ingeniería en Sistemas Computacionales
  - `IIA`: Ingeniería en Industrias Alimentarias
  - `ARQ`: Arquitectura
  - `LA`: Licenciatura en Administración
  - `LCP`: Licenciatura en Contador Público
- **Periodos (`periods`):** `Ene-Jul`, `Ago-Dic`.
- **Requisitos del expediente (`requirements`):** 13 códigos obligatorios (`technical-report-docx`, `technical-report-pdf`, `report-cover`, `presentation-letter`, `acceptance-letter`, `release-letter`, `follow-up-1`, `follow-up-2`, `advisory-1`, `advisory-2`, `advisory-3`, `advisory-4`, `advisor-evaluation`), especificando título y extensión permitida (`.docx` o `.pdf`).

### 5.2. Modelos de dominio y relaciones

| Modelo | Tabla | Relaciones | Comportamiento especial (`booted` / `casts`) |
| :--- | :--- | :--- | :--- |
| `User` | `users` | `hasMany(StudentDocument)`, `hasMany(ResidenceExpedient)` | Usa `HasApiTokens` (Sanctum). `password` con cast `'hashed'` (Bcrypt). `approved_at` (`datetime`, nullable) controla la validación de cuentas institucionales; `isApproved()` devuelve `true` cuando no es `null`. Oculta `password` y `remember_token`. |
| `ResidenceExpedient` | `residence_expedients` | `belongsTo(User)`, `hasMany(StudentDocument, 'expedient_id')` | Llave única `UNIQUE(user_id, career_code, period)`. |
| `StudentDocument` | `student_documents` | `belongsTo(User)`, `belongsTo(ResidenceExpedient, 'expedient_id')` | En `creating`: autogenera `identifier` (`Str::uuid()`). Llave única `UNIQUE(expedient_id, requirement_code)`. |
| `RepositoryEntry` | `repository_entries` | Entidad autónoma (sin llaves foráneas para preservar acervo histórico) | `published` cast a `boolean`. En `creating`: autogenera `identifier` (`UUID`). En `saving`: normaliza `search_title`, `search_summary` y `search_text` con `Str::lower(Str::ascii(...))`. |

### 5.3. Esquema e historial de migraciones relevantes
Las migraciones en `backend/database/migrations/` construyen las 4 tablas de dominio más las tablas estándar del framework (`personal_access_tokens`, `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`). Destacan:
- `2026_10_05_101000` y `2026_10_05_101100`: incorporan `identifier` (`uuid()->unique()`) y los campos de búsqueda normalizada (`search_title`, `search_summary`, `search_text`).
- `2026_10_21_090000` y `2026_11_09_000002`: migran claves obsoletas (`ISIC` → `ISC`, `IADM` → `LA`, `COPU` → `LCP`) y nombres de carreras en `repository_entries`.
- `2026_10_26_151202`: agrega la columna `feedback` (`text`, nullable) a `student_documents`.
- `2026_11_08_000001`: agrega `file_path`, `file_name` y `file_size` a `repository_entries`.
- `2026_12_07_142040`: agrega `approved_at` (`timestamp`, nullable) a `users` y marca como aprobadas (`approved_at = now()`) las cuentas existentes, para no bloquear usuarios previos. Las nuevas cuentas institucionales quedan pendientes hasta que un administrador las valide.

### 5.4. Almacenamiento de archivos (`config/filesystems.php`)
El disco predeterminado es `'local'`, cuya raíz física es `backend/storage/app/private`:
- **Documentos privados de alumnos:** `student-documents/{user_id}/{expedient_id}/{hash}.{ext}` (o `student-documents/{user_id}/...` en carga directa). Nunca se sirven directamente por Nginx; pasan por `StudentDocumentController::download` previa validación de propiedad o rol `admin`.
- **Publicaciones del catálogo abierto:** `public-repository/{uuid}.{ext}`. Al publicar un informe aprobado (`publishApprovedReport`), el archivo se **copia** del expediente privado a `public-repository/` para mantener inmutable el expediente original del alumno.

---

## 6. Seguridad, RBAC y Especificación de la API REST

### 6.1. Autenticación y Control de Acceso Basado en Roles (RBAC)
1. **Registro (`AuthController::register`):** El rol **no** se toma del cuerpo enviado por el cliente. Si el correo termina en `@lahuerta.tecmm.edu.mx` (sin distinguir mayúsculas), se asigna `role = 'institutional'` y se exige `career_code` válido de `config('residence.careers')`. Cualquier otro dominio recibe `role = 'reader'` y se aprueba automáticamente (`approved_at = now()`). Las cuentas institucionales se crean **pendientes** (`approved_at = null`) y reciben token, pero no pueden crear expediente ni subir documentos hasta que un administrador las apruebe. No existe verificación por correo/SMTP (fuera del alcance); la validez se controla por dominio y por revisión administrativa.
2. **Validación manual de cuentas institucionales:** El administrador consulta la cola de pendientes en el panel (`GET /api/admin/users/pending`), verifica el correo contra la lista oficial de alumnos y aprueba (`PATCH /api/admin/users/{user}/approve`) o rechaza/elimina (`DELETE /api/admin/users/{user}`). Sin SMTP, la “notificación” es interna: el panel muestra el contador de pendientes y el alumno ve en pantalla el estado “cuenta en revisión” al intentar usar **Mi Expediente**.
3. **Inicio de sesión (`AuthController::login`):** Valida el hash con `Hash::check` y emite un token Sanctum (`$user->createToken('auth_token')->plainTextToken`). El perfil devuelve `approved` para que el frontend pueda mostrar el estado de validación.
4. **Límite de intentos (rate limiting):** Las rutas `POST /api/register` y `POST /api/login` aplican `throttle:6,1` (máximo 6 intentos por minuto por IP) para mitigar fuerza bruta y abuso de registro.
5. **Expiración de tokens:** Sanctum expira tokens según `config/sanctum.php` (`expiration`), configurado como `(int) env('SANCTUM_TOKEN_EXPIRATION', 1440)` minutos (24 horas por defecto). Al expirar, las peticiones protegidas responden `401` y el cliente debe iniciar sesión nuevamente.
6. **Sesión en el frontend:** El token se guarda en `localStorage` (`auth_token`) y se envía como `Authorization: Bearer <token>`. Al cerrar sesión se revoca el token actual en backend (`POST /api/logout`) y el frontend limpia la sesión local.
7. **Autorización por controlador:** Las rutas privadas se protegen con `middleware('auth:sanctum')`. Dentro de cada método se verifica el rol mediante `abort_unless($request->user()->role === '...', 403)`, la aprobación institucional (`ensureApprovedInstitutional`) y la propiedad de recursos (`abort_unless($request->user()->id === $expedient->user_id, 404)`). Las acciones de expediente responden `403` mientras la cuenta institucional esté pendiente.

### 6.2. Catálogo de Endpoints (`backend/routes/api.php`)

#### Rutas Públicas
| Método | Ruta | Controlador@Método | Descripción / Parámetros |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/register` | `AuthController@register` | Registro (`name`, `email`, `password`, `password_confirmation`, `career_code` si es institucional). Las cuentas institucionales quedan pendientes (`approved: false`); las externas se aprueban automáticamente. Protegida con `throttle:6,1`. |
| `POST` | `/api/login` | `AuthController@login` | Autenticación (`email`, `password`). Devuelve `{ user, token }`. Protegida con `throttle:6,1`. |
| `GET` | `/api/careers` | Closure (`routes/api.php`) | Devuelve `{ careers }` desde `config('residence.careers')`. |
| `GET` | `/api/repository/search` | `RepositorySearchController@index` | Búsqueda pública paginada (15/pág.) con `published=true` y `type='Residencia'`. Filtros: `q`, `title`, `summary`, `career` (tolera mayúsculas, sin acentos y siglas `ISC`–`LCP`), `year_from`, `year_to`. |
| `GET` | `/api/repository/{entry}/file` | `RepositorySearchController@download` | Descarga del archivo si `published=true`. Con `?preview=1` se muestra en línea solo si el archivo es PDF; para `.docx` u otro formato se fuerza la descarga con el MIME real. |

#### Rutas Protegidas — Alumno (`auth:sanctum`, rol `institutional`)
| Método | Ruta | Controlador@Método | Descripción / Reglas |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/logout` | `AuthController@logout` | Revoca el token actual (`currentAccessToken()->delete()`). *(Cualquier rol autenticado)*. |
| `GET` | `/api/user` | `AuthController@user` | Retorna el perfil del usuario autenticado. *(Cualquier rol autenticado)*. |
| `GET` | `/api/student/expedients` | `StudentExpedientController@index` | Lista expedientes del alumno, catálogo de 13 requisitos, documentos heredados sin expediente y carreras/periodos. |
| `POST` | `/api/student/career` | `StudentExpedientController@storeCareer` | Configura `career_code` si aún es nulo (`409` si ya existe). |
| `POST` | `/api/student/expedients` | `StudentExpedientController@store` | Crea o recupera (`firstOrCreate`) el expediente para `period_name` + `year` usando la carrera del perfil. |
| `GET` | `/api/student/documents` | `StudentDocumentController@index` | Lista documentos propios del usuario autenticado. |
| `POST` | `/api/student/documents` | `StudentDocumentController@store` | Carga directa de PDF (`max:30720` KB = 30 MB). |
| `POST` | `/api/student/expedients/{expedient}/documents` | `StudentDocumentController@storeForRequirement` | Sube o reemplaza un requisito (`requirement_code`, `file` `.pdf`/`.docx`, máx. 30 MB). Restablece `status = 'Recibido'`, limpia `feedback` y borra el archivo previo del disco. |
| `GET` | `/api/student/documents/{document}/file` | `StudentDocumentController@download` | Descarga privada permitida solo al dueño o al rol `admin` (`404` en otro caso). |

#### Rutas Protegidas — Administrador (`auth:sanctum`, rol `admin`)
| Método | Ruta | Controlador@Método | Descripción / Reglas |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/admin/documents` | `AdminDocumentController@index` | Resumen global (`active_students`, `uploaded_documents`, `documents_under_review`) y últimos 100 documentos. |
| `GET` | `/api/admin/expedients` | `AdminExpedientController@index` | Lista expedientes con los 13 requisitos. Filtros: `career_code`, `period_name`, `year`, `search`. |
| `PATCH` | `/api/admin/documents/{document}/review` | `AdminExpedientController@reviewDocument` | Evalúa un documento (`status` en `Aprobado`, `Rechazado`, `En revisión`; `feedback` opcional máx. 1000 caracteres). |
| `POST` | `/api/admin/expedients/{expedient}/publish-report` | `AdminExpedientController@publishApprovedReport` | Promueve al catálogo público (`repository_entries`) el informe técnico aprobado (`technical-report-pdf` o `technical-report-docx`), copiando el archivo a `public-repository/`. |
| `GET` | `/api/admin/repository/entries` | `AdminRepositoryEntryController@index` | Lista paginada (20/pág.) de fichas del catálogo (publicadas y ocultas) con búsqueda por `search`. |
| `POST` | `/api/admin/repository/entries` | `AdminRepositoryEntryController@store` | Alta manual de ficha histórica (`title`, `type='Residencia'`, `author`, `career` —normalizada al catálogo oficial—, `institution`, `year`, `description`, `file` `.pdf`/`.docx` hasta 30 MB). |
| `PATCH` | `/api/admin/repository/entries/{entry}/toggle` | `AdminRepositoryEntryController@togglePublish` | Alterna la visibilidad pública (`published` true/false). |
| `DELETE` | `/api/admin/repository/entries/{entry}` | `AdminRepositoryEntryController@destroy` | Elimina la ficha y su archivo físico en `public-repository/`. |
| `GET` | `/api/admin/users/pending` | `AdminUserController@index` | Lista las cuentas institucionales con `approved_at = null` (nombre, correo, carrera y fecha de registro). |
| `PATCH` | `/api/admin/users/{user}/approve` | `AdminUserController@approve` | Aprueba una cuenta institucional pendiente (`approved_at = now()`); desde ese momento puede crear expediente y subir documentos. |
| `DELETE` | `/api/admin/users/{user}` | `AdminUserController@destroy` | Rechaza y elimina una solicitud pendiente (útil para correos falsos o no listados). |

---

## 7. Arquitectura del Frontend (`front/`)

### 7.1. Componentes y flujo de vistas
- **`front/src/Index.tsx`:** Punto de montaje de React en `#root` (importa `App.tsx` y `Index.css`).
- **`front/src/components/App.tsx`:**
  - Enrutamiento SPA con History API (`window.history` + `popstate`) para soportar URLs reales (`/`, `/expediente`, `/panel-admin`) y los botones Atrás/Adelante del navegador.
  - `Header`: barra superior con botón dinámico según el rol autenticado (**`Panel Admin`** para `admin`, **`Mi Expediente`** para `institutional` o **`Residencias`** para visitantes) además del enlace **`Buscar`** hacia `/`.
  - `request<T>(endpoint, options)`: wrapper sobre `fetch` que lee `auth_token` de `localStorage`, inyecta `Authorization: Bearer <token>`, respeta `FormData` omitiendo `Content-Type: application/json` al subir archivos y extrae mensajes de error JSON.
  - `resolveApiFileUrl(url)` y `downloadPrivateFile(url, filename, mode)`: resuelven rutas `/api/...` respecto a `VITE_API_URL` (compatible con túneles y local), descargan archivos protegidos con Bearer Token en un `Blob` y abren PDFs en pestaña nueva cuando `mode = 'preview'` (`Ver` / `Ver Archivo`) o descargan cuando `mode = 'download'`.
  - `PublicView`: buscador multifactorial, filtros por carrera y rango de años, paginación, tarjetas de resultados con botones **`Descargar PDF`** y **`Ver en línea`** (`?preview=1`; la vista en línea solo aplica a PDF).
  - `DublinCoreModal`: despliega los 11 metadatos Dublin Core (`dc:*`) y genera la referencia en formato APA 7.ª edición con copiado al portapapeles (`navigator.clipboard.writeText`).
  - `StudentView` y `RequirementRow`: configuración inicial de carrera (si aplica), apertura de expediente y gestión individual de carga/reemplazo de los 13 requisitos con visualización de `status`, `feedback` y mensajes de error del servidor. Si la cuenta institucional está pendiente (`approved = false`), muestra una tarjeta **“Cuenta en revisión”** y bloquea la creación/carga hasta la aprobación administrativa.
  - `AdminView`: pestañas de **Expedientes por Periodo**, **Catálogo Publicado**, **Publicar Residencia** (alta directa con selector `<select>` de las 5 carreras oficiales), **Auditoría de Documentos** y **Usuarios pendientes (N)** (cola de cuentas institucionales con acciones **Aprobar** / **Rechazar**), junto con métricas en tiempo real (`Summary`).
- **`front/src/components/AuthModal.tsx`:** Maneja el modal deslizante de login y registro, consultando `/api/careers` al montarse y validando en cliente el dominio institucional `@lahuerta.tecmm.edu.mx` para el perfil estudiante.

### 7.2. Sistema de diseño (`front/src/Index.css`)
Los colores institucionales se gestionan mediante variables CSS globales (`--palette-a` a `--palette-f` con variantes al 80 %, 60 %, 40 % y 20 %, además de `--brand-navy: #1e1b4b`), facilitando ajustes visuales globales desde una única hoja de estilos.

---

## 8. Pruebas Automatizadas y Verificación de Tipos

### 8.1. Backend (`PHPUnit`)
Configurado en `backend/phpunit.xml` con `APP_ENV=testing` y `DB_DATABASE=repositorio_residencias_test`. Todas las pruebas usan `RefreshDatabase` y `Storage::fake('local')`.

```bash
cd backend
php artisan test
```

Cobertura implementada:
- `tests/Feature/AdminExpedientTest.php` (4 pruebas): listado y filtrado por carrera/año, bloqueo `403` a no administradores, dictamen con `Rechazado` + `feedback`, y publicación en catálogo de un informe técnico `Aprobado`.
- `tests/Feature/RepositoryAndDocumentsTest.php` (5 pruebas): búsqueda pública insensible a acentos filtrando solo `type='Residencia'` y `published=true`, carga privada y bloqueo `404` entre alumnos, bloqueo `403` a rol `reader`, creación de expediente con 13 requisitos usando la carrera del perfil, y asignación forzada de rol `institutional` con catálogo oficial vigente en `/api/register` y `/api/careers`.
- `tests/Feature/UserApprovalTest.php` (4 pruebas): registro institucional pendiente que no puede crear expediente hasta ser aprobado, aprobación por administrador que habilita el expediente, registro externo auto-aprobado, bloqueo `403` a no administradores en la cola de pendientes y eliminación de solicitudes rechazadas.
- `tests/Unit/ExampleTest.php` y `tests/Feature/ExampleTest.php` (2 pruebas base del framework).

### 8.2. Frontend (`TypeScript` y `ESLint`)
```bash
cd front
npx tsc -b      # Verificación estricta de tipos (noEmit: true)
npm run lint    # Análisis estático con ESLint
```

---

## 9. Compilación, Despliegue en Producción y Respaldos

### 9.1. Compilación de producción del Frontend
Cada modificación en `front/src/`, `front/index.html` o `front/.env` requiere recompilar los estáticos servidos por Nginx:

```bash
cd /var/www/repositorio_residencias/front
npm run build
```
Esto ejecuta `tsc -b && vite build` y genera el resultado optimizado en `front/dist/`.

### 9.2. Integración con Nginx y PHP-FPM
Nginx actúa como proxy reverso y servidor de archivos estáticos (ver plantilla en `scripts/nginx-rebi.conf`):
1. Las rutas de navegación SPA (`/`) usan `try_files $uri $uri/ /index.html;`.
2. Las peticiones a `/api/` se dirigen a `/var/www/repositorio_residencias/backend/public/index.php` mediante `php8.3-fpm.sock`.
3. Debe mantenerse `client_max_body_size 40M;` (o superior) en el bloque `server` de Nginx y ajustar PHP-FPM (`/etc/php/8.3/fpm/php.ini`) con `upload_max_filesize = 35M` y `post_max_size = 40M` para permitir cargas de hasta 30 MB sin recibir errores `HTTP 413` ni rechazos silenciosos de PHP.

Comandos operativos en el servidor (`ubuntuserver`):
```bash
# Validar sintaxis y recargar Nginx / reiniciar PHP-FPM tras cambios
sudo nginx -t
sudo systemctl restart php8.3-fpm && sudo systemctl reload nginx

# Verificar estado de servicios y habilitación al arranque
sudo systemctl is-enabled nginx postgresql php8.3-fpm cloudflared
sudo systemctl status nginx php8.3-fpm postgresql cloudflared --no-pager
```

### 9.3. Respaldo y Restauración (`scripts/backup.sh`)
El script `scripts/backup.sh` genera un archivo comprimido diario en `/var/backups/repositorio_residencias/backup_repositorio_YYYYMMDD_HHMMSS.tar.gz` (se recomienda configurar `BACKUP_DIR` hacia un segundo disco montado en `/mnt/...` o copiar periódicamente los archivos generados a otro equipo mediante `scp`/`rsync` por Tailscale para protegerse ante fallas físicas de disco) que contiene:
1. Volcado binario completo de PostgreSQL (`pg_dump -F c -b`).
2. Empaquetado íntegro de `/var/www/repositorio_residencias/backend/storage/app` (incluyendo `private/`).
3. Rotación automática que elimina respaldos con más de 7 días de antigüedad (`-mtime +7 -delete`).

Ejecución manual o programación en `crontab` (como `root`, diario a las 02:00 h):
```bash
chmod +x /var/www/repositorio_residencias/scripts/backup.sh
sudo /var/www/repositorio_residencias/scripts/backup.sh
```
Línea sugerida en `sudo crontab -e`:
```cron
0 2 * * * /var/www/repositorio_residencias/scripts/backup.sh >> /var/log/rebi_backup.log 2>&1
```

Procedimiento de restauración ante desastre:
```bash
mkdir -p /tmp/restore && tar -xzf backup_repositorio_YYYYMMDD_HHMMSS.tar.gz -C /tmp/restore
sudo -u postgres pg_restore -d repositorio_residencias --clean --if-exists /tmp/restore/database_*.sql
sudo tar -xzf /tmp/restore/storage_*.tar.gz -C /var/www/repositorio_residencias/backend/storage/app
sudo chown -R www-data:www-data /var/www/repositorio_residencias/backend/storage
```

---

## 10. Solución de Problemas Frecuentes

| Síntoma | Causa habitual | Solución |
| :--- | :--- | :--- |
| **"No se pudo cargar la lista de carreras"** (`Failed to fetch`) | `front/.env` apunta a una URL antigua (ej. túnel anterior o `localhost:8000` en servidor). | Establecer `VITE_API_URL=/api` en `front/.env`, ejecutar `npm run build` y verificar que Nginx redirige `/api`. |
| **Error `413` o rechazo de PDFs mayores a 2 MB** | Límite por defecto de PHP (`upload_max_filesize = 2M`, `post_max_size = 8M`) o de Nginx (`1M`) menor al límite de Laravel (30 MB). | Configurar `upload_max_filesize = 35M` y `post_max_size = 40M` en `/etc/php/8.3/fpm/php.ini`, `client_max_body_size 40M;` en Nginx, reiniciar `php8.3-fpm` y recargar `nginx`. |
| **Permiso denegado al guardar/borrar archivos en `storage/`** | Propietario incorrecto en el servidor (archivos creados como `root` o usuario SSH en lugar de `www-data`). | `sudo chown -R www-data:www-data /var/www/repositorio_residencias/backend/storage /var/www/repositorio_residencias/backend/bootstrap/cache` |
