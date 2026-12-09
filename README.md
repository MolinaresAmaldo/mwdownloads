# MWDownloads

[![WordPress Plugin](https://img.shields.io/wordpress/plugin/v/mwdownloads?label=WordPress.org)](https://wordpress.org/plugins/mwdownloads/)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/License-GPL--2.0--or--later-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

**MWDownloads** es un plugin para WordPress que permite subir, verificar y gestionar certificados, diplomas y documentos descargables mediante una interfaz AJAX moderna y rápida.

> **WordPress compatibility:** Tested up to **WordPress 7.2** · Requires **WordPress 6.4+** · Requires **PHP 7.4+**

---

## Características principales (v2.1.0)

- **Buscador AJAX moderno (sin Bootstrap ni jQuery):** Búsqueda instantánea por título, número de documento (`_mwdownloads_doc_id`) o código de verificación, con estados *skeleton*, insignias por tipo de archivo (`PDF`, `DOCX`, `XLSX`, `ZIP`, imágenes), filtro por categorías y paginación (*Cargar más*).
- **Carga Masiva (*Bulk Upload*):** Arrastra y suelta múltiples archivos o selecciónalos de la Biblioteca de Medios; extrae automáticamente el número de identificación inicial del nombre del archivo, edita títulos en lote y publica todo con barra de progreso.
- **Verificación de Certificados (`[mwdownloads_verify]`):** Genera códigos únicos (`MWD-YYYY-XXXXXX`), enlaces directos `?mwd_verify=` y ofrece un widget/bloque de validación pública (válido, expirado o inexistente).
- **Vista Previa Modal (PDF e Imágenes):** Permite previsualizar el certificado antes de descargarlo.
- **Protección con PIN/Contraseña y Fecha de Expiración:** Oculta la URL de descarga hasta validar el PIN con `wp_hash_password` y permite programar vencimientos.
- **Panel de Ajustes, Estadísticas y Exportación CSV:** KPIs, Top 5 más descargados, selector de color de marca, modo de búsqueda parcial o exacta, slug configurable y reporte CSV seguro.
- **Bloques de Gutenberg + Shortcodes:** Bloques `mwdownloads/search` y `mwdownloads/verify`, y shortcodes `[search_mwdownload]`, `[mwdownloads]` y `[mwdownloads_verify]`.
- **Compatible con Block Themes (FSE) y Temas Clásicos:** Plantillas de archivo e individual adaptadas a WordPress 7.2.

---

## Instalación y uso

1. Sube el plugin a `/wp-content/plugins/mwdownloads/` y actívalo en WordPress.
2. Ve a **Descargas -> Añadir nueva** o **Descargas -> Carga Masiva** para publicar certificados y archivos.
3. Configura color de marca, privacidad y métricas en **Descargas -> Ajustes y Estadísticas**.
4. Inserta `[search_mwdownload]` o `[mwdownloads_verify]` (o sus bloques de Gutenberg) en cualquier página, o visita `/download/`.
