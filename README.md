# MWDownloads

[![WordPress Plugin](https://img.shields.io/wordpress/plugin/v/mwdownloads?label=WordPress.org)](https://wordpress.org/plugins/mwdownloads/)
[![License: GPL-2.0-or-later](https://img.shields.io/badge/License-GPL--2.0--or--later-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)

**MWDownloads** es un plugin para WordPress que permite subir, proteger, verificar y gestionar certificados, diplomas y documentos descargables mediante una interfaz AJAX moderna, segura y rápida.

> **WordPress compatibility:** Tested up to **WordPress 7.2** · Requires **WordPress 6.4+** · Requires **PHP 7.4+**

---

## Características principales (v2.2.0)

- **Bóveda Privada (*Private Vault*) + Enlaces Firmados:** Almacena archivos en `wp-content/uploads/mwdownloads-private/` bloqueado con `.htaccess` y los entrega únicamente mediante enlaces HMAC temporales (15 min) vía PHP (`X-Content-Type-Options: nosniff`).
- **Verificación por Correo (OTP de 6 dígitos):** Exige un código único enviado al correo del titular (con correo enmascarado `m***@dominio.com`, *rate-limit* y expiración configurable) antes de permitir la descarga.
- **Propiedad por Usuario de WordPress:** Restringe certificados privados a un usuario autenticado específico; otros usuarios ni siquiera los ven en la búsqueda.
- **Buscador AJAX moderno (sin Bootstrap ni jQuery):** Búsqueda instantánea por título, número de documento o código de verificación, con *skeleton*, insignias por tipo de archivo, filtro por categorías y paginación.
- **Carga Masiva (*Bulk Upload*):** Arrastra múltiples archivos o selecciónalos de la Biblioteca de Medios; extrae el ID del nombre de archivo, asigna correo OTP y envía todo directamente a la Bóveda Privada.
- **Verificación de Certificados (`[mwdownloads_verify]`):** Códigos únicos `MWD-AAAA-XXXXXX`, enlaces directos `?mwd_verify=` y bloque Gutenberg (`mwdownloads/verify`).
- **Vista Previa Modal (PDF e Imágenes), PIN de acceso, Expiración y Panel de Estadísticas + Exportación CSV.**

---

## Instalación y uso

1. Sube el plugin a `/wp-content/plugins/mwdownloads/` y actívalo en WordPress.
2. En **Descargas -> Ajustes y Estadísticas**, activa la **Bóveda Privada** si deseas que cada nuevo archivo quede bloqueado frente a URLs directas.
3. Crea descargas desde **Descargas -> Añadir nueva** o **Descargas -> Carga Masiva**, configurando opcionalmente Correo OTP, Usuario dueño, PIN o Expiración.
4. Inserta `[search_mwdownload]` o `[mwdownloads_verify]` (o sus bloques de Gutenberg) en cualquier página, o visita `/download/`.
