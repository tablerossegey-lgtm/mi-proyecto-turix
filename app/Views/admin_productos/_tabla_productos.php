<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 admin-table">
        <thead class="text-muted admin-table-thead">
            <tr>
                <th class="ps-4 py-3 admin-table-th">Foto</th>
                <th class="py-3 admin-table-th">SKU</th>
                <th class="py-3 admin-table-th">Descripción</th>
                <th class="py-3 admin-table-th">Categoría</th>
                <th class="py-3 text-center admin-table-th">Imágenes Galería</th>
                <th class="py-3 text-center admin-table-th">Encargos Pendientes</th>
                <th class="py-3 text-end pe-4 admin-table-th" style="min-width: 215px;">Acciones</th>
            </tr>
        </thead>
        <tbody id="productos-tabla-body">
            <?php if (!empty($productos)): ?>
                <?php foreach ($productos as $p): ?>
                    <?php 
                        $srcUrl = obtener_ruta_imagen($p['foto'] ?? '', $p['nombre_categoria'] ?? '');
                    ?>
                    <tr class="admin-table-tr">
                        <td class="ps-4 py-3">
                            <div class="rounded-3 overflow-hidden d-flex align-items-center justify-content-center admin-img-thumb-container">
                                <img src="<?= $srcUrl ?>" 
                                     alt="<?= esc($p['descripcion']) ?>" 
                                     class="img-fluid admin-img-thumb" 
                                     onerror="this.src='<?= base_url('uploads/SinImagen.png') ?>'; this.onerror=null;">
                            </div>
                        </td>
                        <td class="py-3">
                            <span class="badge text-dark font-monospace px-2.5 py-1.5 admin-sku-badge">
                                <?= esc($p['codigo_sku']) ?>
                            </span>
                        </td>
                        <td class="py-3">
                            <div class="fw-semibold admin-product-title"><?= esc($p['descripcion']) ?></div>
                            <div class="text-white-50 small mt-1 d-flex flex-wrap align-items-center gap-1">
                                <span>ID: <?= $p['id'] ?> | Precio: <strong class="text-warning">$<?= number_format($p['precio'], 2) ?></strong> | Stock: <strong class="text-info"><?= $p['stock'] ?> pzs</strong> <span class="opacity-75">(Casa: <?= $p['stock_casa'] ?>, Oficina: <?= $p['stock_oficina'] ?>)</span></span>
                                <?php 
                                    $promoStatus = obtener_estado_promo_admin($p);
                                    if ($promoStatus): ?>
                                        <span class="badge <?= $promoStatus['badge'] ?> px-2 py-0.5 rounded-pill fw-bold shadow-sm" style="font-size: 0.72rem;">
                                            <i class="fas <?= $promoStatus['icono'] ?> me-1"></i> <?= esc($promoStatus['texto']) ?>
                                        </span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-3">
                            <span class="text-white-50 fw-medium"><?= esc($p['nombre_categoria'] ?: 'Sin Categoría') ?></span>
                        </td>
                        <td class="py-3 text-center">
                            <?php if ($p['total_imagenes'] > 0): ?>
                                <span class="badge bg-warning text-dark fw-bold rounded-pill px-3 py-1.5 shadow-sm">
                                    <i class="fas fa-images me-1"></i> <?= $p['total_imagenes'] ?>
                                </span>
                            <?php else: ?>
                                <span class="badge rounded-pill px-3 py-1.5 text-muted admin-gallery-badge-empty">
                                    Vacía
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 text-center">
                            <?php if ($p['total_encargos_pendientes'] > 0): ?>
                                <a href="<?= base_url('admin/encargos?estado=Pendiente&producto_id=' . $p['id']) ?>" 
                                   hx-boost="true"
                                   class="badge bg-info text-dark fw-bold rounded-pill px-3 py-1.5 shadow-sm text-decoration-none hover-shadow">
                                    <i class="fas fa-clipboard-list me-1"></i> <?= $p['total_encargos_pendientes'] ?> pzas
                                </a>
                            <?php else: ?>
                                <span class="text-white-50 opacity-30 small">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 text-end pe-4">
                            <div class="admin-actions-grid">
                                <a href="<?= base_url('admin/encargos?nuevo_encargo_producto_id=' . $p['id']) ?>" 
                                   hx-boost="true"
                                   class="btn btn-outline-info btn-sm fw-bold rounded-2 shadow-sm hover-info-btn"
                                   title="Crear encargo">
                                    <i class="fas fa-cart-plus"></i> Encargar
                                </a>
                                <button type="button" 
                                        class="btn btn-outline-success btn-sm fw-bold rounded-2 shadow-sm btn-copiar-producto-admin" 
                                        title="Copiar info para WhatsApp"
                                        onclick="copiarInfoProducto(<?= htmlspecialchars(json_encode([
                                            'descripcion' => $p['descripcion'],
                                            'categoria' => $p['nombre_categoria'] ?: 'Sin Categoría',
                                            'precio' => number_format($p['precio'], 2),
                                            'stock' => $p['stock']
                                        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>, this)">
                                    <i class="bi bi-clipboard"></i> Copiar
                                </button>
                                <button type="button" 
                                        class="btn btn-warning btn-sm fw-bold rounded-2 shadow-sm hover-warning text-dark" 
                                        title="Editar datos de producto"
                                        data-producto="<?= htmlspecialchars(json_encode([
                                            'id'                 => $p['id'],
                                            'codigo_sku'         => $p['codigo_sku'],
                                            'descripcion'        => $p['descripcion'],
                                            'precio'             => $p['precio'],
                                            'precio_promo'       => $p['precio_promo'] ?? '0.00',
                                            'fecha_inicio_promo' => $p['fecha_inicio_promo'] ?? '',
                                            'fecha_fin_promo'    => $p['fecha_fin_promo'] ?? '',
                                            'stock'              => $p['stock'],
                                            'stock_casa'         => $p['stock_casa'],
                                            'stock_oficina'      => $p['stock_oficina'],
                                            'id_categoria'       => $p['id_categoria'],
                                            'masDetalle'         => $p['masDetalle'] ?? '',
                                        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"
                                        onclick="window.abrirEditarProducto(JSON.parse(this.dataset.producto))">  
                                    <i class="fas fa-edit text-dark"></i> Editar
                                </button>
                                <a href="<?= base_url('admin/productos/galeria/' . $p['id']) ?>" 
                                   hx-boost="true"
                                   class="btn btn-outline-light btn-sm fw-bold rounded-2 shadow-sm"
                                   title="Administrar galería">
                                    <i class="fas fa-photo-video"></i> Galerías
                                </a>
                                <?php
                                    $costoVigente = null;
                                    if (isset($p['costo_adquisicion']) && $p['costo_adquisicion'] !== null && $p['costo_adquisicion'] !== '') {
                                        $costoVigente = (float) $p['costo_adquisicion'];
                                    } elseif (isset($p['ultimo_costo_compra']) && $p['ultimo_costo_compra'] !== null && $p['ultimo_costo_compra'] !== '') {
                                        $costoVigente = (float) $p['ultimo_costo_compra'];
                                    }
                                ?>
                                <button type="button"
                                        class="btn btn-turix-purple btn-sm fw-bold rounded-2 shadow-sm btn-movimiento-span"
                                        title="Registrar movimiento de inventario"
                                        data-movimiento="<?= htmlspecialchars(json_encode([
                                            'id'                => (int) $p['id'],
                                            'codigo_sku'        => $p['codigo_sku'],
                                            'descripcion'       => $p['descripcion'],
                                            'foto_url'          => $srcUrl,
                                            'stock'             => (int) $p['stock'],
                                            'stock_casa'        => (int) $p['stock_casa'],
                                            'stock_oficina'     => (int) $p['stock_oficina'],
                                            'costo_adquisicion' => $costoVigente,
                                        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"
                                        onclick="window.abrirRegistrarMovimiento(JSON.parse(this.dataset.movimiento))">
                                    <i class="fas fa-exchange-alt"></i> Registrar movimiento
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center py-5 text-muted">
                        <div class="mb-3">
                            <i class="fas fa-search fs-1 text-muted opacity-50"></i>
                        </div>
                        <h5 class="fw-bold admin-product-title">No se encontraron productos</h5>
                        <p class="mb-0">Prueba con otro término de búsqueda o SKU.</p>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div id="productos-paginacion-container">
    <?php if (isset($pager)): ?>
        <?= $pager->links('default', 'bootstrap_pagination') ?>
    <?php endif; ?>
</div>
