# Laboratorio: Filtrado de datos mediante AJAX aplicado a un modelo EAV

Desarrollo de Aplicaciones Web II — V Ciclo · FISME / UNTRM

Catálogo de productos con atributos dinámicos (modelo **Entidad–Atributo–Valor**), filtros que se generan por categoría con **Fetch API + async/await** y búsqueda en tiempo real con **debounce de 400 ms**.

## Estructura (MVC)

```
lab-ajax-eav/
├── index.php                      # Front controller (enrutador ?c=&a=)
├── config/
│   ├── config.php                 # Datos de conexión (host, puerto, usuario)
│   └── Database.php               # Conexión PDO (Singleton)
├── controllers/
│   └── ProductosController.php    # index(), apiGetFiltros(), apiBuscar()
├── models/
│   ├── CategoriaModel.php
│   └── ProductoModel.php          # Consultas EAV
├── views/
│   ├── layout/header.php, footer.php
│   └── productos/index.php
├── public/
│   ├── css/styles.css
│   └── js/app.js                  # cargarFiltros(), buscar(), debounce()
└── database/
    └── eav_tienda.sql             # Esquema + datos de prueba
```

## Instalación (XAMPP)

1. Copia la carpeta a `C:\xampp\htdocs\lab-ajax-eav`.
2. En phpMyAdmin → **Importar** → `database/eav_tienda.sql` (crea la BD `eav_tienda`).
3. Revisa `config/config.php`: puerto de MySQL (`4404` configurado; el valor por defecto de XAMPP es `3306`), usuario y contraseña.
4. Abre `http://localhost:8080/lab-ajax-eav/` (o el puerto de tu Apache).

## FASE 1 — Repositorio en GitHub

El integrante que crea el repo:

```bash
# 1. Crear en github.com un repositorio PÚBLICO (ej. lab-ajax-eav), sin README
# 2. Settings → Collaborators → Add people (invitar a los demás integrantes)
cd C:\xampp\htdocs
git clone https://github.com/<usuario>/lab-ajax-eav.git
cd lab-ajax-eav
# copiar aquí el código base del MVC
git add .
git commit -m "Initial commit: código base MVC"
git push origin main
```

Los demás integrantes aceptan la invitación y ejecutan `git clone`. Flujo sugerido por fase:

```bash
git checkout -b fase2-bd-eav
# ...cambios...
git add . && git commit -m "Fase 2: esquema EAV y datos de prueba"
git push -u origin fase2-bd-eav     # luego Pull Request → main
```

Commits sugeridos: `Fase 2: esquema EAV` · `Fase 3: datos de prueba` · `Fase 4: endpoint apiGetFiltros` · `Paso 5: filtros dinámicos con Fetch` · `Paso 5: búsqueda con debounce y render seguro`.

## FASE 2 y 3 — Base de datos

| Tabla | Columnas |
|---|---|
| `categorias` | id (PK), nombre |
| `productos` | id (PK), nombre, id_categoria (FK → categorias) |
| `atributos` | id (PK), nombre |
| `valores_productos` | id (PK), producto_id (FK → productos), atributo_id (FK → atributos), valor |

`valores_productos` tiene `UNIQUE(producto_id, atributo_id)` para que un producto no repita un atributo.

> Nota: la guía lista las columnas como `id_producto` / `id_atributo`, pero sus propios `INSERT` usan `producto_id` / `atributo_id`. Se usaron estos últimos para que el script de la guía se ejecute sin cambios.

Datos cargados: **7 categorías, 22 productos, 12 atributos, 110 valores** (los de la guía + más de 5 adicionales por tabla).

## FASE 4 — Endpoint JSON

`GET index.php?c=productos&a=apiGetFiltros&categoria_id=2`

```json
{
  "ok": true,
  "categoria_id": 2,
  "filtros": [
    { "id": 1, "nombre": "Marca", "valores": ["Apple", "Motorola", "Samsung", "Xiaomi"] },
    { "id": 6, "nombre": "Almacenamiento", "valores": ["128GB", "256GB"] }
  ]
}
```

Errores: `400` si `categoria_id` no es un entero válido, `404` si la categoría no existe, `500` ante fallo de BD.

Endpoint de búsqueda: `GET index.php?c=productos&a=apiBuscar&categoria_id=2&q=sam&filtros[6]=256GB`

## PASO 5 — Interactividad

- `cargarFiltros()` se dispara en el `change` del select de categoría; usa `fetch` con `async/await` y genera un `<select>` por atributo.
- Al pasar de **Ropa de Hombre** a **Teléfonos** desaparece *Talla/Material* y aparecen *Año, Sist. Operativo, Almacenamiento, Memoria RAM*.
- Buscador con evento `input` + `debounce(400)`: escribir "motorola" (8 teclas) genera **1** sola petición (ver contador "Peticiones al servidor").
- Las peticiones anteriores se cancelan con `AbortController` para que una respuesta lenta no sobrescriba la más reciente.
- Toda la tabla se pinta con `createElement` + `textContent` (sin `innerHTML`), lo que evita XSS.

### Prueba de XSS

```sql
INSERT INTO productos VALUES (99, '<img src=x onerror=alert(1)>', 1);
```

Busca "img": el texto aparece literal en la tabla y no se ejecuta ninguna alerta. Luego elimina la fila: `DELETE FROM productos WHERE id = 99;`

## Seguridad aplicada

- Consultas preparadas PDO (sin concatenar datos del usuario) → evita inyección SQL.
- Validación de parámetros en el controlador (`filter_input`, longitud máxima, filtros solo `int => string`).
- Salida HTML del servidor escapada con `htmlspecialchars`; salida del cliente con `textContent`.
- Errores de BD registrados en el log y no mostrados al usuario.
