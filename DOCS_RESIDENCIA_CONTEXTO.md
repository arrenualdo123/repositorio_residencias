# CONTEXTO MAESTRO DEL PROYECTO: REPOSITORIO BIBLIOGRÁFICO INSTITUCIONAL (REBI-TSJ)

> **PROPÓSITO DE ESTE ARCHIVO:**  
> Este documento contiene todo el contexto técnico, académico, histórico y metodológico del proyecto para que cualquier asistente de IA (Antigravity en Windows/Linux, Claude, GPT, etc.) tenga contexto total inmutable y no genere código o documentación contradictoria.

---

## 1. INFORMACIÓN INSTITUCIONAL Y ACADÉMICA
* **Proyecto:** Residencia Profesional para titulación de Ingeniería en Sistemas Computacionales.
* **Tema Oficial:** *“REPOSITORIO BIBLIOGRÁFICO INSTITUCIONAL PARA EL TECNOLÓGICO SUPERIOR DE JALISCO, UNIDAD ACADÉMICA LA HUERTA”*
* **Institución:** Tecnológico Superior de Jalisco, Unidad Académica La Huerta (**TSJ LA HUERTA**). *(Nota: Toda referencia previa a "TecNM Campus La Huerta" fue reemplazada oficialmente por "TSJ La Huerta")*.
* **Estudiante / Residente:** Jese Salomon Arreola Torres
* **Número de Control:** 220112251
* **Plan de Estudios:** ISIC-2010-224
* **Asesor Interno:** Mtro. José Luis González Ortiz *(Dato clave: El asesor escribió su propia tesis de maestría en 2014 sobre este mismo tema en la institución; por ello, el informe replica rigurosamente el estándar académico de diagramas, diccionario de datos y normalización de su tesis).*

---

## 2. ARQUITECTURA TÉCNICA IMPLEMENTADA
El software está 100% desarrollado y probado:
* **Frontend:** React 19 + TypeScript + Vite + Tailwind CSS (Single Page Application desacoplada).
* **Backend:** Laravel 12 + PHP 8.3 (API RESTful pura, comunicación exclusiva en JSON).
* **Base de Datos:** PostgreSQL 16 relacional, integridad referencial estricta (PK, FK, CASCADE, UNIQUE).
* **Autenticación y Seguridad:** Laravel Sanctum (Bearer Tokens criptográficos) + Control de Acceso Basado en Roles (RBAC: `admin`, `institutional`, `reader`).
* **Servidor Físico de Despliegue:** Ubuntu Server 24.04 LTS con Nginx y PHP-FPM en IP local `192.168.11.204` / VPN Tailscale `100.105.230.109`.
* **Hardware del Servidor:** PC física institucional con unidad lectora de CD/DVD (usada para digitalizar y rescatar acervo histórico de residencias pasadas hacia `/residencias_test`).

### Carreras Oficiales Únicas (5):
1. `ISC`: Ingeniería en Sistemas Computacionales
2. `IIA`: Ingeniería en Industrias Alimentarias
3. `ARQ`: Arquitectura
4. `LA`: Licenciatura en Administración
5. `LCP`: Licenciatura en Contador Público

### Identidad Visual y Colores Institucionales:
* **Color Primario (Letra D del manual):** PANTONE 1785 C (`#ff4d63`) al **100% sólido** (sin transparencias ni deslavados al 80%).
* **Hover de Botones:** `#e63950` (rojo sólido más intenso, nunca transparente).
* **Cintillo Superior Oficial:** Azul marino profundo (`#1e1b4b`) con detalles en dorado (`#ffae31`) y texto: `TSJ LA HUERTA | TECNOLÓGICO SUPERIOR DE JALISCO · UNIDAD ACADÉMICA LA HUERTA`.
* **Footer Oficial:** Incluye ubicación física (*Av. Rafael Palomera No. 161, La Huerta, Jalisco*), enlaces a sistemas y biblioteca, y declaración de Acceso Abierto con metadatos Dublin Core.

---

## 3. CRONOGRAMA OFICIAL DE ACTIVIDADES (16 SEMANAS / SCRUM)
* **Semana 1:** Levantamiento y validación de requerimientos (Sprint 0 / Fase Inicial).
* **Semanas 2 a 5:** Sprint 1: Diseño de la arquitectura y configuración inicial del sistema.
* **Semanas 6 a 9:** Sprint 2: Desarrollo del repositorio y gestión documental (Expedientes y 11 requisitos).
* **Semanas 10 a 13:** Sprint 3: Implementación del motor de búsqueda y consulta pública (Catálogo, Dublin Core, APA).
* **Semanas 14 a 16:** Sprint 4: Validación, pruebas, documentación técnica/usuario y entrega del sistema.

---

## 4. ESTRUCTURA DEL INFORME DE RESIDENCIA
* **Capítulo I: Generalidades del proyecto** (Redactado: Introducción, Planteamiento, Problemas priorizados, Objetivos, Justificación).
* **Capítulo II: Marco Teórico** (Redactado: Gestión del conocimiento, Acceso Abierto Vía Verde, Literatura Gris, Dublin Core, PDF/A, OAIS, Arquitectura REST, RBAC, Metodología Scrum).
* **Capítulo III: Desarrollo** (En proceso):
  * `3.1. Levantamiento y Análisis de Requerimientos (Semana 1)` -> Factibilidad, RF, RNF, Actores, Product Backlog, Diagrama de Casos de Uso con Tablas CU-01 a CU-05. *(Listo)*
  * `3.2. Sprint 1: Diseño de Arquitectura y Configuración Inicial (Semanas 2 a 5)` -> Arquitectura Cliente-Servidor, Diagrama Entidad-Relación E-R (Figura validada), Modelo Relacional, Diccionario de Datos (tablas users, residence_expedients, student_documents, repository_entries), Normalización 1FN-3FN, Diagrama de Clases, Diagrama de Secuencia Login/RBAC. *(Listo el texto; pendiente diagramas 2, 3 y 4).*
  * `3.3. Sprint 2: Módulo de Administración Documental (Semanas 6 a 9)` -> Expediente digital de 11 requisitos, validación PDF/DOCX, panel de revisión y feedback del admin, publicación de informe, diagrama de secuencia de revisión. *(Pendiente de redacción).*
  * `3.4. Sprint 3: Motor de Búsqueda y Catálogo (Semanas 10 a 13)` -> Búsqueda full-text normalizada, filtros por carrera y año, metadatos Dublin Core, citas APA 7ª ed., visor/descarga de PDF, diagrama de secuencia de búsqueda. *(Pendiente de redacción).*
* **Capítulo IV: Resultados** (Muestra las evidencias del sistema real operando: capturas de PostgreSQL y tablas creadas, capturas de pantalla de la interfaz web funcionando, pruebas funcionales, pruebas de carga y concurrencia).
* **Capítulo V: Conclusiones y Trabajo Futuro**.

---

## 5. REGLAS PARA ASISTENTES DE IA
1. **No inventar tecnologías ni dependencias:** El stack es únicamente React 19 + Laravel 12 + PostgreSQL 16 + Tailwind CSS.
2. **Respetar la terminología institucional:** La institución es siempre **TSJ La Huerta**. Las carreras son únicamente las 5 oficiales.
3. **Respetar la paleta gráfica:** El color de acento es el rojo sólido `#ff4d63` (Letra D).
4. **Continuidad del documento:** Seguir redactando el Capítulo III a partir de la sección donde se quedó (actualmente listos 3.1 y 3.2, listo para redactar el 3.3).
