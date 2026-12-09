# MWDownloads

[![WordPress Plugin](https://img.shields.io/wordpress/plugin/v/mwdownloads?label=WordPress.org)](https://wordpress.org/plugins/mwdownloads/)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/License-GPL--2.0--or--later-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

**MWDownloads** es un plugin para WordPress que permite subir certificados, diplomas y documentos descargables para que los visitantes los encuentren y descarguen mediante una interfaz AJAX moderna y rápida.

> **WordPress compatibility:** Tested up to **WordPress 7.2** · Requires **WordPress 6.4+** · Requires **PHP 7.4+**

---

## Características principales (v2.0.0)

- **UI moderna y limpia (sin Bootstrap ni jQuery):** Barra de búsqueda responsiva con estados *skeleton*, insignias por tipo de archivo (`PDF`, `DOCX`, `XLSX`, `ZIP`, imágenes), filtro por categorías y paginación (*Cargar más*).
- **Bloque de Gutenberg + Shortcode:** Usa el bloque **MWDownloads Search** (`mwdownloads/search`) o el shortcode `[search_mwdownload]`.
- **Metabox nativo en WP-Admin:** Integrado con la Biblioteca de Medios (`wp.media`), contador de descargas y columnas en el listado de *Downloads*.
- **Seguridad y privacidad:** Nonces verificados, validación de permisos (`edit_post`), almacenamiento por `attachment_id` (con retrocompatibilidad para metadatos `1.0.0`), escape estricto y `show_in_rest => false` por defecto.
- **Compatible con Block Themes (FSE) y Temas Clásicos:** Plantilla `/download/` adaptada a ambos sistemas.
- **Traducción incluida:** Español (`es_ES`) y plantilla `.pot`.

---

## Instalación y uso

1. Sube el plugin a `/wp-content/plugins/mwdownloads/` y actívalo en WordPress.
2. Ve a **Descargas -> Añadir nueva**, asigna un título (por ejemplo, número de identificación y nombre completo) y adjunta el archivo desde la Biblioteca de Medios.
3. Inserta el bloque **MWDownloads Search** o el shortcode `[search_mwdownload]` en cualquier página, o visita `/download/`.

### Atributos del shortcode

```text
[search_mwdownload title="Buscar Descargas" subtitle="Ingresa tu nombre o número de identificación" per_page="10" show_categories="yes" show_initial="no" category=""]
```

---

## Despliegue automático a WordPress.org (GitHub Actions)

Este repositorio incluye dos workflows:
- **`.github/workflows/ci.yml`:** Valida sintaxis PHP (`7.4` y `8.3`) y JavaScript en cada `push` a `main` o `pull_request`.
- **`.github/workflows/deploy.yml`:** Publica automáticamente en WordPress.org SVN (`https://plugins.svn.wordpress.org/mwdownloads`) al crear un tag semántico (por ejemplo `2.0.0`) utilizando los *Secrets* `SVN_USERNAME` y `SVN_PASSWORD`.

*(Los archivos de desarrollo como `.github/`, `.wordpress-org/` y `README.md` se excluyen automáticamente del paquete final mediante `.distignore`, manteniendo `readme.txt` como ficha oficial de WordPress.org.)*
