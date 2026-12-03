# Wispy's Jerseys

Tienda en línea de playeras de futbol (clubes y selecciones, réplica y retro).
Proyecto académico — Desarrollo de Sitios Web, BUAP. Autor: Osvaldo Juárez Tlamani.

## Requisitos
- XAMPP 8.2 o superior (Apache + PHP 8.1+ + MariaDB/MySQL)
- Navegador moderno (Chrome, Edge, Firefox, Safari)

## Instalación rápida
1. Copia la carpeta `wispys-jerseys` dentro de `C:\xampp\htdocs\`.
2. Abre el panel de XAMPP y enciende **Apache** y **MySQL**.
3. Entra a http://localhost/phpmyadmin, pestaña **Importar**, y carga `database/wispys_jerseys.sql`
   (crea la base `wispys_jerseys` con datos de ejemplo).
4. Abre http://localhost/wispys-jerseys/

Si tu MySQL tiene contraseña, edítala en `includes/config.php`.

## Usuarios de prueba
| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | admin@wispysjerseys.mx | Admin123! |
| Cliente | cliente@correo.com | Cliente123! |

## Alternativa sin XAMPP
```
mysql -u root < database/wispys_jerseys.sql
php -S localhost:8000
```

Los pagos son **simulados**: no se cobra dinero ni se guardan datos de tarjeta.
