# SIG-REFF

Sistema de gestión de pedidos y reparto de Reff Business. Permite administrar productos, clientes y proveedores, asignar pedidos a rutas y registrar entregas y devoluciones.

## Instalación local

Estas instrucciones usan PowerShell en Windows y SQLite, la base de datos predeterminada de [`.env.example`](.env.example).

### 1. Comprobar los requisitos

Necesitas Git, PHP 8.3 o superior compatible con Laravel 13, Composer 2 y Node.js con npm. Se recomienda Node.js 24.

```powershell
git --version
php -v
php -m | Select-String sqlite
composer -V
node -v
npm -v
```

Comprueba que aparezcan `pdo_sqlite` y `sqlite3`. Si faltan, ejecuta `php --ini`, abre el archivo de configuración activo y quita el punto y coma inicial de las líneas `extension=pdo_sqlite` y `extension=sqlite3`. Guarda y repite la comprobación.

### 2. Descargar el proyecto

Si ya tienes el proyecto, abre la terminal en la carpeta que contiene `artisan` y continúa con el paso 3.

```powershell
git clone https://github.com/Geyson2005/Sig-Reff.git
cd Sig-Reff
```

### 3. Instalar las dependencias y configurar Laravel

```powershell
composer install
npm ci
if (!(Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
```

El bloque crea la configuración local y genera la clave de la aplicación en una instalación nueva. Si ya tienes un archivo `.env`, comprueba que `APP_KEY` tenga valor y que `DB_CONNECTION=sqlite`. Mantén el archivo fuera de Git.

### 4. Crear la base de datos y los usuarios

En una instalación nueva, ejecuta lo siguiente desde la raíz del proyecto.

```powershell
if (!(Test-Path database/database.sqlite)) {
    New-Item -ItemType File -Path database/database.sqlite
}
php artisan migrate --seed
```

El proyecto crea las tablas y cuatro cuentas locales para los roles de gerencia, encargado y chofer. El catálogo de productos y los clientes empiezan vacíos.

Si ya cargaste los usuarios, ejecuta solo `php artisan migrate` para aplicar migraciones pendientes y evitar correos duplicados.

### 5. Compilar los recursos y abrir la aplicación

```powershell
npm run build
php artisan serve
```

Abre [la pantalla de inicio de sesión](http://127.0.0.1:8000/login). Si Laravel indica otro puerto, usa la dirección que aparece en la terminal.

Para probar el panel de gerencia, consulta el correo y la contraseña del registro con el rol `gerencia` en [RolesUsuariosSeeder.php](database/seeders/RolesUsuariosSeeder.php). El correo figura en `email` y la contraseña inicial está dentro de `Hash::make(...)`.

> **Importante** Las cuentas iniciales comparten una contraseña visible en el código. Úsalas solo en un entorno local. Antes de exponer la aplicación a internet, reemplaza esas credenciales y revisa los datos personales del archivo.

## Volver a iniciar el proyecto

Desde la carpeta del proyecto, ejecuta `php artisan serve`. Para detener el servidor, pulsa **Ctrl + C**.

Si vas a editar estilos o JavaScript, abre otra terminal en la misma carpeta y ejecuta `npm run dev`. Mantén ambas terminales abiertas y visita la dirección de Laravel.

## Problemas frecuentes

| Mensaje | Qué hacer |
| --- | --- |
| `Could not open input file: artisan` | Abre la terminal en la carpeta donde se encuentra `artisan`. |
| `could not find driver` | Comprueba que el PHP de la terminal tenga habilitado `pdo_sqlite` como indica el paso 1. |
| `No application encryption key has been specified` | Si `APP_KEY` está vacía, ejecuta `php artisan key:generate`. |
| `Vite manifest not found` | Ejecuta `npm ci` y después `npm run build`. |
