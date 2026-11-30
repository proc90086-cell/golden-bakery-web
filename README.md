# Golden Bakery · Sistema web de pedidos (CRUD)

Aplicativo web en **PHP + MySQL** para registrar, consultar, editar y eliminar pedidos de minitortas.
Estilo basado en la guía de Figma "trabajo de la unidad 2" (colores #C8952C, #E9617F, #FFF8EE; tipografías Fraunces y Poppins).

**Página pública** (`index.php` + `sitio.css` + `img/`): el diseño de Figma (inicio, nosotros, productos, galería con filtros, cómo pedir y contacto). El formulario **Haz tu pedido** guarda el pedido en la base de datos y abre WhatsApp con el resumen.

**Panel de administración** (CRUD, estilo simple con `estilos.css`):

| Operación | Archivo | Cómo se usa |
|---|---|---|
| Registrar (Create) | `pedido.php` (o el formulario de `index.php`) | Botón **+ Nuevo pedido** |
| Consultar (Read) | `admin.php` | Lista, buscador y filtro por estado |
| Editar (Update) | `pedido.php?id=N` | Botón **Editar** |
| Eliminar (Delete) | `eliminar.php` | Botón **Eliminar** (pide confirmación) |

Otros archivos: `db.php` (conexión por variables de entorno + creación automática de la tabla),
`layout.php` (cabecera y pie), `estilos.css`, `schema.sql` (tabla + datos de ejemplo), `Dockerfile` (para Render).

## Variables de entorno

| Variable | Ejemplo (TiDB Cloud) |
|---|---|
| `DB_HOST` | `gateway01.us-east-1.prod.aws.tidbcloud.com` |
| `DB_PORT` | `4000` |
| `DB_NAME` | `golden_bakery` |
| `DB_USER` | `xxxxxxxx.root` |
| `DB_PASS` | (la contraseña que generaste) |
| `DB_SSL`  | `true` |

## Probar en tu PC (opcional, con XAMPP)
1. Copia la carpeta a `C:\xampp\htdocs\golden-bakery-web`.
2. Inicia Apache y MySQL, importa `schema.sql` en phpMyAdmin.
3. Abre `http://localhost/golden-bakery-web` (usa localhost / root / sin contraseña por defecto).

## Publicación
TiDB Cloud Starter (base MySQL gratis en la nube) + GitHub + Render (hosting gratis con dominio `*.onrender.com`).
Ver la guía paso a paso que acompaña al proyecto.
