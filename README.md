# 🧀 Cremería Francis — Sistema POS

Sistema de Punto de Venta profesional diseñado para cremería/tienda de abarrotes.
Dark mode · PHP 8+ · MySQL · Bootstrap Icons · Chart.js · XAMPP

---

## 📋 Requisitos

| Software | Versión mínima |
|----------|---------------|
| XAMPP    | 8.0+          |
| PHP      | 8.0+          |
| MySQL    | 5.7+ / MariaDB 10.3+ |
| Apache   | 2.4+          |
| Navegador| Chrome, Firefox, Edge (modernos) |

---

## 🚀 Instalación (paso a paso)

### 1. Copiar el proyecto

```bash
# Copiar la carpeta cremeria_francis a:
C:\xampp\htdocs\cremeria_francis     # Windows
/opt/lampp/htdocs/cremeria_francis   # Linux
/Applications/XAMPP/htdocs/cremeria_francis  # macOS
```

### 2. Crear la base de datos

1. Iniciar XAMPP (Apache + MySQL)
2. Abrir **phpMyAdmin** → `http://localhost/phpmyadmin`
3. Clic en **Nueva base de datos** → Crear `cremeria_francis` (utf8mb4_unicode_ci)
4. Seleccionar la base de datos → pestaña **SQL**
5. Copiar y ejecutar el contenido de `/database/cremeria_francis.sql`

### 3. Configurar la conexión

Editar `/config/config.php` si es necesario:

```php
define('DB_HOST',   'localhost');   // Host de MySQL
define('DB_NAME',   'cremeria_francis');
define('DB_USER',   'root');        // Usuario (por defecto en XAMPP)
define('DB_PASS',   '');            // Contraseña (vacía por defecto en XAMPP)
define('APP_URL',   'http://localhost/cremeria_francis');
```

### 4. Permisos de la carpeta uploads

```bash
# Linux/macOS
chmod 755 /ruta/cremeria_francis/uploads

# Windows: clic derecho en /uploads → Propiedades → Seguridad → Permitir escritura
```

### 5. Acceder al sistema

```
URL: http://localhost/cremeria_francis
```

**Credenciales iniciales:**
- Correo: `admin@cremeria.com`
- Contraseña: `Admin123!`

> ⚠️ **Cambia la contraseña** después del primer acceso en Módulo → Usuarios.

---

## 🗂️ Estructura del proyecto

```
cremeria_francis/
├── index.php                  ← Login / punto de entrada
├── .htaccess                  ← Seguridad Apache
├── config/
│   ├── config.php             ← Constantes del sistema
│   └── Database.php           ← Conexión PDO (Singleton)
├── controllers/
│   ├── AuthController.php     ← Login / Logout
│   ├── ProductoController.php ← CRUD productos
│   ├── InventarioController.php ← Movimientos de stock
│   ├── PosController.php      ← AJAX del POS
│   ├── UsuarioController.php  ← CRUD usuarios
│   ├── ConfiguracionController.php ← Config. negocio
│   └── ReporteController.php  ← Exportación CSV
├── models/
│   ├── Model.php              ← Clase base
│   ├── UsuarioModel.php
│   ├── ProductoModel.php
│   ├── VentaModel.php
│   └── InventarioModel.php    ← También: CategoriaModel, ConfiguracionModel
├── views/
│   ├── partials/
│   │   ├── head.php
│   │   ├── sidebar.php
│   │   ├── topbar.php
│   │   └── footer.php
│   ├── dashboard/index.php
│   ├── pos/index.php
│   ├── productos/
│   │   ├── index.php
│   │   ├── nuevo.php
│   │   └── editar.php
│   ├── inventario/index.php
│   ├── tickets/
│   │   ├── ticket.php
│   │   └── historial.php
│   ├── usuarios/index.php
│   ├── reportes/index.php
│   └── configuracion/index.php
├── assets/
│   ├── css/style.css          ← Estilos dark mode
│   ├── js/app.js              ← JS + módulo POS
│   └── img/no-image.svg
├── uploads/                   ← Imágenes de productos/logo
├── helpers/helpers.php        ← Auth, flash, CSRF, upload, etc.
└── database/
    └── cremeria_francis.sql   ← Script SQL completo
```

---

## 🎯 Módulos del sistema

| Módulo | URL | Roles |
|--------|-----|-------|
| Login | `/index.php` | Todos |
| Dashboard | `/views/dashboard/index.php` | Admin, Vendedor |
| Punto de Venta | `/views/pos/index.php` | Admin, Vendedor |
| Productos | `/views/productos/index.php` | Admin, Vendedor |
| Inventario | `/views/inventario/index.php` | Admin, Vendedor |
| Ventas/Tickets | `/views/tickets/historial.php` | Admin, Vendedor |
| Usuarios | `/views/usuarios/index.php` | **Solo Admin** |
| Reportes | `/views/reportes/index.php` | **Solo Admin** |
| Configuración | `/views/configuracion/index.php` | **Solo Admin** |

---

## 🔒 Seguridad implementada

- **Sesiones seguras** con httponly, SameSite=Lax
- **CSRF tokens** en todos los formularios POST
- **PDO + Prepared Statements** (100% sin SQL injection)
- **password_hash / password_verify** con Bcrypt (cost 12)
- **Validación de tipos MIME** en uploads de imágenes
- **Soft delete** en usuarios y productos (no se borran datos)
- **.htaccess** protege `/database/`, `/config/`, archivos `.sql`
- Sanitización con `htmlspecialchars` en todas las salidas

---

## 🎨 Paleta de colores (dark mode)

| Variable | Hex | Uso |
|----------|-----|-----|
| `--cf-bg` | `#0F172A` | Fondo principal |
| `--cf-surface` | `#1E293B` | Cards, sidebar |
| `--cf-primary` | `#2563EB` | Acciones principales |
| `--cf-success` | `#10B981` | Éxito, stock OK |
| `--cf-danger` | `#EF4444` | Errores, eliminar |
| `--cf-warning` | `#F59E0B` | Bajo stock, alertas |
| `--cf-text` | `#F8FAFC` | Texto principal |

---

## 📦 Dependencias (CDN — sin instalación)

- **Bootstrap Icons 1.11.3** — iconografía
- **Google Fonts: Nunito** — tipografía
- **Chart.js 4.4.3** — gráficas del dashboard y reportes

> No requiere Composer, npm, ni ningún gestor de paquetes.

---

## 🧾 Flujo de una venta

```
Vendedor inicia sesión
    → Abre módulo POS
    → Escanea código / busca producto por nombre
    → Agrega al carrito (valida stock en tiempo real)
    → Selecciona método de pago (efectivo / tarjeta / transferencia)
    → Ingresa monto recibido → sistema calcula cambio
    → Clic en "Cobrar"
    → AJAX → PosController → VentaModel::registrarVenta()
        → Inserta en ventas + detalle_ventas
        → Decrementa stock en productos
        → Registra movimiento en movimientos_inventario
        → Devuelve venta_id
    → Abre ticket imprimible en nueva ventana
```

---

## 🔧 Personalización rápida

### Cambiar IVA
En `/views/configuracion/index.php` → campo **IVA (%)** → guardar.

### Agregar categorías
En **Configuración** → sección Categorías → nueva categoría.

### Cambiar logo y pie de ticket
En **Configuración** → subir logo → editar pie de ticket → guardar.

### Deshabilitar IVA
Configurar **IVA = 0** en la pantalla de configuración.

---

## 📞 Soporte

Sistema desarrollado como solución POS comercial.
Para modificaciones, agregar módulos o integrar impresora térmica,
contactar al desarrollador del proyecto.

---

**Versión:** 1.0.0 | **Licencia:** Privada | **© Cremería Francis**
