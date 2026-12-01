# TecnoStock - Sistema de Control de Inventario

Sistema web desarrollado en **PHP 8**, **MySQL** y **Bootstrap 5** para la gestión de catálogo de productos, control de movimientos de stock y alertas de inventario mínimo.

## Características Principales
- **Autenticación segura:** Inicio de sesión con sesiones PHP y contraseñas encriptadas (`password_hash` / `password_verify`).
- **Gestión de Catálogo (CRUD):** Registro y edición de productos con creación dinámica de categorías y prevención de duplicados.
- **Borrado Lógico:** Desactivación y reactivación de productos conservando su integridad referencial.
- **Trazabilidad de Stock:** Registro de entradas y salidas mediante transacciones PDO, actualización automática de existencias e historial de movimientos con observaciones.
- **Panel de Resumen y Filtros:** Indicadores KPI en tiempo real y búsqueda combinada por código, nombre y categoría.

## Instalación Local (XAMPP)
1. Clonar o descargar este repositorio dentro de `C:\xampp\htdocs\tecnostock`.
2. Iniciar los servicios **Apache** y **MySQL** desde el Panel de Control de XAMPP.
3. Abrir **phpMyAdmin** (`http://localhost/phpmyadmin`), crear una base de datos llamada `tecnostock` e importar el archivo `database.sql`.
4. Verificar las credenciales de conexión en `conexion.php` (por defecto usuario `root` sin contraseña).
5. Acceder desde el navegador a `http://localhost/tecnostock/login.php`.

## Credenciales de Acceso (Demo)
- **Correo:** `admin@tecnostock.cl`
- **Contraseña:** `admin123`