![Logo de MOTOREPUESTOS Y MECÁNICA ROBLES](resources/images/logo.jpeg)

[![Autor](https://img.shields.io/badge/autor-Franyer_Sánchez-blue)](https://github.com/fadrian06)
[![Licencia](https://img.shields.io/badge/licencia-propietaria-red)](LICENSE)
[![PHP](https://img.shields.io/badge/PHP-8.4+-777bb4)](https://php.net)
[![Sitio Web](https://img.shields.io/badge/web-InfinityFree-22c55e)](https://motorepuestos-robles.infinityfreeapp.com)

> Desarrollado por **Franyer Sánchez** ([@fadrian06](https://github.com/fadrian06))
> para **MOTOREPUESTOS Y MECÁNICA ROBLES**.

Sistema web de gestión comercial y venta de repuestos automotrices con control de inventario por lote y trazabilidad de compras a clientes.

---

## Características Principales

- **Gestión de Ventas y Comprobantes (POS)** — Módulo de Punto de Venta con búsqueda reactiva de productos, selección manual de lote para garantizar trazabilidad, registro de ventas y emisión de comprobantes internos que no son facturas fiscales.
- **Gestión de Compras e Inventario por Lote (CRUD Completo)** — Órdenes de compra a proveedores con código de la compra, registro de ítems con costo unitario en USD y cantidad, actualización de compras no verificadas, anulación/eliminación atómica con sus ítems, y verificación para inmutabilidad del lote.
- **Directorio de Clientes** — Registro y administración de compradores particulares y talleres mecánicos para cotizaciones y ventas.
- **Catálogo de Productos y Repuestos (CRUD Completo)** — Gestión completa de repuestos clasificados por categoría, precio base en USD, búsqueda reactiva y validación legal de margen comercial.
- **Gestión de Vendedores y Permisos Granulares** — Control de acceso basado en permisos (`App\Enums\Permission`) con gestión de roles y restablecimiento de accesos.
- **Cotizaciones y Tasas de Cambio** — Registro y actualización en tiempo real de tasas oficiales USD/VES y USD/COP para cálculo y preservación histórica en ventas.
- **Seguridad y Autenticación Robusta** — Registro, inicio de sesión, verificación de correo electrónico vía token, recuperación y cambio de contraseñas.
- **Interfaz Moderna y Modo Oscuro** — UI responsiva optimizada con W3.CSS, variables de diseño de marca (`--brand-red`), Alpine.js para búsquedas reactivas en vivo, modales y alternador de tema claro/oscuro.
- **Próximas Fases:**
  - *Control de Mermas y Pérdidas* — Registro y trazabilidad de productos vencidos o dañados por lote (`products_losses`).

---

## Requisitos del Sistema

- **PHP 8.4 o superior** (`declare(strict_types=1);`, constructor promotion readonly, atributos `#[Override]` y `#[NoDiscard]`).
- **Extensiones de PHP:**
  - `pdo_sqlite` (desarrollo local / pruebas)
  - `pdo_mysql` (producción)
  - `mbstring`
  - `openssl`
  - `json`
- **Composer 2+**
- **Servidor Web:** Apache 2.4 con módulo `mod_rewrite` activo (o PHP Built-in Server para desarrollo).

---

## Instalación y Puesta en Marcha

1. **Clonar el repositorio:**
   ```bash
   git clone https://github.com/fadrian06/motorepuestos-robles.git
   cd motorepuestos-robles
   ```

2. **Instalar dependencias de Composer:**
   ```bash
   composer install
   ```

3. **Configurar el entorno:**
   ```bash
   cp .env.example .env
   ```
   Ajustar los parámetros de base de datos (`DB_CONNECTION=sqlite` o `mysql`) y configuración de correo SMTP en el archivo `.env`.

4. **Ejecutar el servidor local:**
   ```bash
   composer serve
   ```
   *El servidor quedará disponible en `http://localhost:80` (o el puerto configurado).*

---

## Respaldos y restauración

En **Sistema y Seguridad → Respaldos**, un usuario con el permiso
`Gestionar Respaldos` puede crear, descargar o restaurar respaldos de datos.
También se puede restaurar un archivo JSON descargado anteriormente. El
servidor conserva los diez respaldos más recientes y elimina automáticamente
los anteriores al crear uno nuevo.

Los respaldos contienen datos sensibles y no están cifrados. Por defecto se
guardan en `storage/backups`, con permisos de acceso restringidos al usuario
que ejecuta PHP. La configuración del servidor debe bloquear el acceso HTTP a
`storage`; esta protección se administra fuera del repositorio y la aplicación
no puede comprobarla. El servidor de desarrollo de `composer serve` ignora
`.htaccess`, por lo que los respaldos son accesibles directamente: úsalo solo
en localhost y con datos de prueba.

Para usar otra ubicación, configura `BACKUP_DIRECTORY` en `.env` con una ruta
absoluta fuera de la raíz pública y del proyecto; su directorio padre debe
existir y ser escribible. Los respaldos creados anteriormente no se trasladan
automáticamente. Las reglas de rutas de Apache también se administran fuera
del repositorio.

Restaurar reemplaza los datos actuales y requiere un respaldo del mismo motor
y con el esquema actual. Descarga y guarda copias externas en un lugar seguro:
los respaldos en el mismo servidor no protegen contra la pérdida de este.

---

## Scripts y Herramientas de Desarrollo

El proyecto integra herramientas de análisis estático, formato y pruebas automatizadas:

```bash
# Ejecutar linter y análisis estático con Carthage Mago
composer lint

# Formatear el código fuente según los estándares del proyecto
composer format

# Ejecutar la suite de pruebas automatizadas con PHPUnit
composer test

# Iniciar servidor de desarrollo local
composer serve
```

---

## Estructura del Proyecto

```text
motorepuestos-robles/
├── app/
│   ├── Enums/
│   │   └── Permission.php             # Enums de permisos del sistema (spatie-like)
│   ├── Http/
│   │   ├── Handlers/                  # Handlers PSR-15 individuales por acción (Single Responsibility)
│   │   └── Middlewares/               # Middlewares (Authenticate, Authorize, VerifyEmail, etc.)
│   └── Migration.php                  # Contrato base para migraciones de BD
├── database/
│   ├── database.sqlite                # Base de datos local SQLite (ignorado en git)
│   └── migrations/                    # Migraciones numeradas del sistema
├── resources/
│   ├── images/                        # Logotipos, favicons y banners
│   ├── scripts/                       # Alpine.js y librerías cliente
│   ├── styles/                        # W3.CSS con personalización de marca
│   └── views/
│       ├── emails/                    # Plantillas de correo (tokens de verificación y clave)
│       └── pages/                     # Vistas Twig del panel y formularios
├── routes/
│   └── web.php                        # Definición central de rutas y pipelines de middlewares
├── index.php                          # Punto de entrada HTTP único
├── composer.json                      # Dependencias y scripts de automatización
└── AGENTS.md                          # Guía de contexto y arquitectura para agentes AI
```

---

## Módulos y Rutas del Sistema

| Módulo | Rutas | Descripción |
| :--- | :--- | :--- |
| **Panel de Control** | `GET /` | Panel principal de métricas y accesos rápidos de operaciones. |
| **Productos** | `GET /productos`<br>`GET,POST /productos/registrar`<br>`GET,POST /productos/{id}`<br>`GET /productos/{id}/eliminar` | Catálogo de repuestos, registro, edición y eliminación de productos. |
| **Compras / Lotes** | `GET /compras`<br>`GET,POST /compras/registrar`<br>`GET,POST /compras/{id}`<br>`GET /compras/{id}/eliminar`<br>`GET /compras/{id}/verificar` | Control de compras por lote, registro atómico con ítems, edición, verificación de inmutabilidad y eliminación. |
| **Proveedores** | `GET /proveedores`<br>`GET,POST /proveedores/registrar`<br>`GET,POST /proveedores/{id}`<br>`GET /proveedores/{id}/eliminar` | Directorio, alta, modificación y eliminación con confirmación modal. |
| **Clientes** | `GET /clientes`<br>`GET,POST /clientes/registrar`<br>`GET,POST /clientes/{id}`<br>`GET /clientes/{id}/eliminar` | Cartera de compradores y talleres automotrices. |
| **Vendedores** | `GET /vendedores`<br>`GET,POST /vendedores/registrar` | Equipo comercial y asignación de permisos de usuario. |
| **Cotizaciones** | `GET,POST /cotizaciones` | Ajuste de tasas de cambio operativas USD / VES / COP. |
| **Ventas / POS** | `GET,POST /ventas`<br>`GET,POST /ventas/registrar` | Registro de ventas, selección de lotes y emisión de comprobantes internos que no son facturas fiscales. |
| **Autenticación** | `GET,POST /entrar`<br>`GET /salir`<br>`GET,POST /registrarse`<br>`GET,POST /verificar-correo`<br>`GET,POST /recuperar-clave`<br>`GET,POST /restablecer-clave`<br>`GET,POST /actualizar-clave` | Flujo de seguridad, verificación de correo y contraseñas. |

---

## Esquema de Base de Datos

### Tablas Implementadas:
- **`users`** — Cuentas de usuario con roles, permisos serializados, correo único y estado de verificación.
- **`exchange_rates`** — Historial y registro de tasas de cambio (`usd_ves`, `usd_cop`).
- **`clients`** — Cartera de clientes (`id`, `name`).
- **`suppliers`** — Proveedores con `name`, `tax_id` (RIF), `alias`, `seller`, `phone` y `address`.
- **`products`** — Catálogo de repuestos automotrices (`id`, `name`, `category`, `price`).
- **`purchases`** — Órdenes de compra (`id`, `user_id`, `supplier_id`, `supplier_invoice_code`, `created_at`, `verified_at`).
- **`purchases_items`** — Lotes y renglones de compra (`id`, `purchase_id`, `product_id`, `quantity`, `cost`).
- **`sales`** — Cabecera de ventas y sus comprobantes internos (`id`, `user_id`, `client_id`, `total`, `created_at`).
- **`sales_items`** — Detalle de productos vendidos enlazados al lote consumido (`id`, `sale_id`, `purchase_item_id`, `quantity`, `unit_price`).
- **`payments`** — Gestión de pagos aplicados a cada venta, soportando múltiples monedas y tasas de cambio.

### Tablas Planificadas:
- `products_losses` — Registro de pérdidas y mermas por lote (`purchase_item_id`, `quantity`, `reason`).

---

## Despliegue en Producción

El sistema está diseñado para ser compatible tanto con servidores dedicados como con entornos de hosting compartido (e.g. InfinityFree / cPanel con Apache + PHP 8.4+ + MySQL).

- Verificar que el módulo `mod_rewrite` esté activo.
- Asegurar que el archivo `.htaccess` en la raíz restrinja el acceso directo a los directorios protegidos (`app/`, `database/`, `resources/views/`, `routes/`, `vendor/`) y enrute todo el tráfico a través de `index.php`.

---

## Autor y Licencia

| | |
|---|---|
| **Desarrollador** | Franyer Sánchez |
| **GitHub** | [@fadrian06](https://github.com/fadrian06) |
| **Correo** | franyeradriansanchez@gmail.com |
| **Cliente** | MOTOREPUESTOS Y MECÁNICA ROBLES |
| **Año** | 2026 |

Ver el archivo [`LICENSE`](LICENSE) para más detalles sobre los términos de uso y derechos de autor.
