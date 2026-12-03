# Repositorio Bibliográfico Institucional — TSJ La Huerta (`ReBI-lh`)

Plataforma web para la gestión de expedientes digitales de Residencia Profesional, dictamen documental y difusión en acceso abierto del acervo técnico del **Tecnológico Superior de Jalisco, Unidad Académica La Huerta (TSJ La Huerta)**.

---

## Funcionalidades principales

- **Catálogo público (`/`):** búsqueda multifactorial sin distinción de acentos, filtros por carrera oficial (`ISC`, `IIA`, `ARQ`, `LA`, `LCP`) y rango de años, vista en línea y descarga de PDFs, ficha técnica **Dublin Core (ISO 15836)** y generación de cita en formato **APA (7.ª edición)**.
- **Panel de estudiante (`/expediente`):** acceso institucional (`@lahuerta.tecmm.edu.mx`), apertura de expediente por periodo y carga/reemplazo de los **13 requisitos oficiales** (`.pdf` / `.docx` hasta 30 MB) con consulta de dictámenes y observaciones.
- **Panel de administración (`/panel-admin`):** revisión y calificación de documentos (`Aprobado`, `Rechazado`, `En revisión`), publicación directa de informes aprobados hacia el catálogo público, alta manual de acervo histórico (**Publicar Residencia**) y auditoría de documentos.

---

## Pila tecnológica

| Capa | Tecnologías |
| :--- | :--- |
| **Frontend (SPA)** | React 19, TypeScript, Vite, Tailwind CSS |
| **Backend (API REST)** | Laravel 12, Laravel Sanctum (Bearer Tokens), PHP 8.2+ |
| **Base de Datos** | PostgreSQL 16 |
| **Despliegue** | Ubuntu Server 24.04 LTS, Nginx, PHP-FPM 8.3, Cloudflare Tunnel |

---

## Estructura del proyecto

```text
repositorio_residencias/
├── backend/   # API REST en Laravel 12, modelos Eloquent, migraciones y pruebas PHPUnit
├── front/     # Aplicación SPA en React 19 + TypeScript + Vite
├── scripts/   # Script de respaldo (backup.sh) y plantilla Nginx (nginx-rebi.conf)
└── docs/      # Documentación técnica (Manual del Programador)
```

---

## Inicio rápido (desarrollo local)

### Requisitos previos
- PHP 8.2+ (con extensiones `mbstring`, `xml`, `pgsql`, `pdo`, `curl`, `zip`, `intl`, `bcmath`) y Composer 2.x
- Node.js 20+ y `npm`
- PostgreSQL 16 (`repositorio_residencias` y `repositorio_residencias_test`)

### 1. Backend (`backend/`)
```bash
cd backend
composer install
cp .env.example .env    # Ajustar credenciales de PostgreSQL
php artisan key:generate
php artisan migrate
php artisan serve
```

### 2. Frontend (`front/`)
```bash
cd front
npm install
# Crear .env con: VITE_API_URL=http://localhost:8000/api (o VITE_API_URL=/api detrás de Nginx)
npm run dev
```
La interfaz estará disponible en `http://localhost:5173`.

### 3. Pruebas y verificación de tipos
```bash
# Backend (usa la BD repositorio_residencias_test definida en phpunit.xml)
cd backend && php artisan test

# Frontend
cd front && npx tsc -b
```

---

## Documentación técnica completa

Para consultar la arquitectura detallada, modelos de datos, catálogo completo de endpoints REST, configuración de producción en Nginx/PHP-FPM y procedimientos de respaldo y restauración, revisa el **[Manual del Programador](docs/Manual_de_programador.md)**.
