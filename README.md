# Viajes Casal — CRM de Reservas y Confirmaciones

CRM en PHP + MySQL para gestionar reservas y generar la "Confirmación de
Servicios" en **PDF** y **Word**, lista para enviar al cliente. Pensado
para desplegarse en un hosting compartido como **Hostinger**, sin costos
adicionales (no requiere Node.js, ni servicios externos de pago).

## Que incluye

- Login con dos roles: **Administrador** y **Agente**.
- **Admin**: gestiona usuarios/agentes, catálogo de hoteles, catálogo de
  aerolíneas y la configuración de la agencia (logo, colores, teléfonos,
  redes sociales, políticas, términos y condiciones).
- **Agente**: crea y edita sus reservas, y descarga la confirmación en
  PDF o Word con un clic.
- Panel con buscador, filtros por estado y estadísticas rápidas.
- La confirmación en PDF y Word se genera con los datos de la reserva y
  la configuración de la agencia — no hay nada "quemado" en el código.

## Requisitos en Hostinger

Cualquier plan de hosting compartido de Hostinger (Premium, Business,
Cloud) incluye lo necesario:

- PHP 8.1 o superior (recomendado 8.2/8.3, configurable en hPanel).
- Una base de datos MySQL (se crea gratis desde hPanel).
- Acceso a Administrador de archivos o FTP.

No necesitas SSH ni Node.js. Las librerías de Composer (Dompdf para PDF,
PhpWord para Word) no se versionan en el repositorio de git — se
instalan aparte, de una de estas dos formas (ver paso 2):

- **Sin SSH:** te comparto un archivo `vendor.zip` ya listo; solo lo
  descomprimes dentro de la carpeta del proyecto.
- **Con SSH/Composer** (planes Business/Cloud de Hostinger): ejecutas
  `composer install --no-dev` tú mismo.

## Guía de despliegue paso a paso

### 1. Crear la base de datos

1. En hPanel de Hostinger, ve a **Bases de datos → Bases de datos MySQL**.
2. Crea una base de datos nueva (anota el nombre, usuario y contraseña
   que te asigna, ej. `u123456789_travelpartner`).
3. Abre **phpMyAdmin** desde hPanel, selecciona esa base de datos y ve a
   la pestaña **Importar**. Sube el archivo `database/schema.sql` de este
   proyecto y ejecuta la importación.
4. Esto crea las tablas y un usuario administrador de prueba:
   - Correo: `admin@viajescasal.com`
   - Contraseña: `CambiaEstaClave123!`
   - **Cámbiala en cuanto inicies sesión** (Admin → Usuarios → Editar).

### 2. Subir los archivos

La estructura del proyecto separa el código publico del privado:

```
travel_Partner/
├── app/          ← lógica de la app (NO debe ser accesible por URL)
├── database/     ← schema.sql (NO debe ser accesible por URL)
├── vendor/       ← librerías de Composer (NO debe ser accesible por URL)
├── public/       ← esto es lo unico que se sube a public_html
└── .env          ← credenciales (créalo tu, ver paso 3)
```

Antes de subir, resuelve la carpeta `vendor/` (no viene en el
repositorio de git):

- **Opción A — sin SSH:** descomprime el `vendor.zip` que te compartí
  dentro de la carpeta raíz del proyecto (debe quedar como
  `travel_Partner/vendor/...`).
- **Opción B — con SSH/Composer:** desde la raíz del proyecto ejecuta
  `composer install --no-dev --optimize-autoloader`.

**Recomendado:** en hPanel, sube TODO el contenido de la carpeta
`travel_Partner/` (incluyendo `app/`, `vendor/`, `database/`, `.env`) a
la raíz de tu cuenta de hosting, y luego cambia el **document root** de
tu dominio para que apunte a la subcarpeta `public/` (hPanel → Dominios
→ Administrar → Document root). Así `app/`, `vendor/` y `database/`
quedan fuera del alcance de cualquier visitante, aunque conozca la URL.

**Alternativa mas simple (si no puedes cambiar el document root):** sube
el contenido de `public/` directo a `public_html/`, y sube las carpetas
`app/`, `vendor/`, `database/` y el archivo `.env` UN NIVEL ARRIBA de
`public_html/` (es decir, como hermanas de `public_html`, en la raíz de
tu cuenta). El archivo `.htaccess` incluido bloquea el acceso directo por
si acaso terminan expuestas.

### 3. Configurar las credenciales (`.env`)

1. Copia `.env.example` a `.env` (mismo nivel que `composer.json`, es
   decir junto a las carpetas `app/`, `public/`, `vendor/`).
2. Rellena los datos reales de tu base de datos:

```
APP_ENV=production
APP_URL=https://tu-dominio.com
DB_HOST=localhost
DB_NAME=u123456789_travelpartner
DB_USER=u123456789_admin
DB_PASS=tu-contrasena-real
APP_KEY=una-cadena-aleatoria-larga-y-unica
```

En Hostinger, `DB_HOST` casi siempre es `localhost`.

### 4. Primer ingreso

1. Visita `https://tu-dominio.com/login.php` (o `https://tu-dominio.com`
   si el document root apunta a `public/`).
2. Entra con `admin@viajescasal.com` / `CambiaEstaClave123!`.
3. Ve a **Admin → Usuarios** y cambia la contraseña del administrador
   (o crea tu propio usuario admin y desactiva el de prueba).
4. Ve a **Admin → Configuración** y sube tu logo real, define tus
   colores de marca, teléfonos de contacto, redes sociales y políticas.
   Estos datos se usan automáticamente en cada PDF/Word que generes.
5. Da de alta tus hoteles y aerolíneas frecuentes en **Admin → Hoteles**
   y **Admin → Aerolíneas** para agilizar la carga de reservas.
6. Crea usuarios **Agente** para tu equipo desde **Admin → Usuarios**.

### 5. Uso diario

1. **Nueva reserva** → llena los datos del cliente, vuelo, hotel,
   traslados, actividades, seguro y notas.
2. Al guardar se genera un folio único (`VC-2026-00001`, etc.).
3. Desde la vista de la reserva: **Descargar PDF** o **Descargar Word**
   — el archivo queda listo para enviar por WhatsApp o correo.
4. Cambia el estado de la reserva (Borrador / Confirmada / Cancelada)
   según avance la venta.

## Seguridad

- Contraseñas con `password_hash` (bcrypt), nunca en texto plano.
- Protección CSRF en todos los formularios.
- Sesiones con cookies `HttpOnly` + `Secure` (bajo HTTPS) + `SameSite`.
- Carpetas sensibles (`app/`, `vendor/`, `database/`, `.env`) bloqueadas
  por `.htaccess` como defensa adicional.
- Validación de tipo real de archivo (no solo extensión) al subir
  imágenes; PHP deshabilitado dentro de `assets/uploads/`.
- Cada agente solo ve/edita sus propias reservas; el Admin ve todas.

## Desarrollo local (opcional, para quien quiera modificar el código)

Requiere PHP 8.1+, Composer y MySQL/MariaDB instalados:

```bash
composer install
cp .env.example .env   # y ajusta DB_HOST/DB_NAME/DB_USER/DB_PASS a tu MySQL local
mysql -u root -e "CREATE DATABASE travelpartner"
mysql -u root travelpartner < database/schema.sql
cd public && php -S 127.0.0.1:8000
```

Abre `http://127.0.0.1:8000`.

## Sugerencias de mejora a futuro

Ideas para siguientes iteraciones, no incluidas en esta primera versión:

- **Envío directo por WhatsApp/Email** del PDF generado (API de
  WhatsApp Business o correo SMTP) en vez de solo descargarlo.
- **Firma/aceptación del cliente** en línea (liga publica de solo
  lectura de su confirmación, sin necesidad de login).
- **Historial de cambios** por reserva (quién y cuándo modificó qué).
- **Reportes** de ventas por agente/mes y comisiones.
- **Recordatorios automáticos** (ej. avisar 48h antes del check-in).
- Exportar el listado de reservas a Excel.
