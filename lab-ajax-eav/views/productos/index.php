<section class="panel">
    <div class="controles">
        <div class="campo">
            <label for="categoria">Categoría</label>
            <select id="categoria">
                <option value="">Todas las categorías</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>">
                        <?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo campo-busqueda">
            <label for="buscador">Buscar</label>
            <input type="search" id="buscador" placeholder="Nombre, marca, color, almacenamiento…" autocomplete="off">
        </div>
    </div>

    <div class="filtros-cabecera">
        <h2>Filtros</h2>
        <button type="button" id="limpiar" class="btn-link" hidden>Limpiar filtros</button>
    </div>
    <div id="filtros" class="filtros" aria-live="polite">
        <p class="vacio">Selecciona una categoría para cargar sus filtros.</p>
    </div>
</section>

<section class="panel">
    <div class="resultados-cabecera">
        <h2>Productos <span id="total" class="badge">0</span></h2>
        <div class="estado">
            <span id="estado" class="estado-texto">Listo</span>
            <span class="contador">Peticiones al servidor: <strong id="peticiones">0</strong></span>
        </div>
    </div>

    <div class="tabla-wrap">
        <table class="tabla">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th>Atributos</th>
                </tr>
            </thead>
            <tbody id="resultados"></tbody>
        </table>
    </div>
</section>
