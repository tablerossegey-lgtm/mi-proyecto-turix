<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<link class="styles-admin-theme" rel="stylesheet" href="<?= base_url('css/admin.css?v=1.5') ?>">

<?php
    $queryExport = array_filter($filtros, static fn($v) => $v !== null && $v !== '');
    $urlExportar = base_url('admin/productos/movimientos/exportar') . (!empty($queryExport) ? '?' . http_build_query($queryExport) : '');
?>

<div class="container py-4">
    <!-- Encabezado -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h2 class="fw-bold mb-1 admin-title">Historial de Movimientos de Inventario</h2>
            <p class="text-muted mb-0">Consulta entradas, salidas, costos históricos y cancelaciones sin afectar caja ni ventas.</p>
            <div class="admin-subtitle-line" style="background: #8b5cf6;"></div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= $urlExportar ?>"
               class="btn btn-success rounded-pill px-4 fw-bold d-inline-flex align-items-center gap-2 shadow-sm">
                <i class="fas fa-file-excel"></i> Exportar Excel
            </a>
            <a href="<?= base_url('admin/productos') ?>"
               hx-boost="true"
               class="btn btn-outline-dark rounded-pill px-4 fw-semibold d-inline-flex align-items-center gap-2">
                <i class="fas fa-arrow-left"></i> Volver a Gestión de Productos
            </a>
        </div>
    </div>

    <!-- Notificaciones Toast -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
        <?php if (session()->getFlashdata('success')): ?>
            <div id="toast-mov-success" class="toast align-items-center text-white bg-dark border-0 shadow-lg rounded-3" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="4500">
                <div class="d-flex">
                    <div class="toast-body d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill text-success fs-5"></i>
                        <div>
                            <strong>¡Operación exitosa!</strong><br>
                            <span class="small text-white-50"><?= esc(session()->getFlashdata('success')) ?></span>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white m-auto me-2" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div id="toast-mov-error" class="toast align-items-center text-white bg-dark border-0 shadow-lg rounded-3" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="5500">
                <div class="d-flex">
                    <div class="toast-body d-flex align-items-center gap-2">
                        <i class="bi bi-exclamation-circle-fill text-danger fs-5"></i>
                        <div>
                            <strong>¡Atención!</strong><br>
                            <span class="small text-white-50"><?= esc(session()->getFlashdata('error')) ?></span>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white m-auto me-2" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Indicadores (7 Tarjetas Informativas) -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-3">
            <div class="card border-0 shadow-sm admin-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-white-50 small fw-semibold">Piezas ingresadas</div>
                        <div class="fs-4 fw-bold text-success mt-1"><?= number_format($indicadores['total_piezas_ingresadas']) ?> <span class="fs-6 fw-normal">pzs</span></div>
                    </div>
                    <span class="badge bg-success bg-opacity-25 text-success p-2 rounded-3"><i class="fas fa-arrow-down"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="card border-0 shadow-sm admin-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-white-50 small fw-semibold">Piezas retiradas</div>
                        <div class="fs-4 fw-bold text-danger mt-1"><?= number_format($indicadores['total_piezas_retiradas']) ?> <span class="fs-6 fw-normal">pzs</span></div>
                    </div>
                    <span class="badge bg-danger bg-opacity-25 text-danger p-2 rounded-3"><i class="fas fa-arrow-up"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="card border-0 shadow-sm admin-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-white-50 small fw-semibold">Obsequios clientes frec.</div>
                        <div class="fs-4 fw-bold text-warning mt-1">$<?= number_format($indicadores['costo_obsequios_clientes'], 2) ?></div>
                    </div>
                    <span class="badge bg-warning bg-opacity-25 text-warning p-2 rounded-3"><i class="fas fa-heart"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="card border-0 shadow-sm admin-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-white-50 small fw-semibold">Premios rifas y dinámicas</div>
                        <div class="fs-4 fw-bold text-info mt-1">$<?= number_format($indicadores['costo_premios_rifas_dinamicas'], 2) ?></div>
                    </div>
                    <span class="badge bg-info bg-opacity-25 text-info p-2 rounded-3"><i class="fas fa-trophy"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-4">
            <div class="card border-0 shadow-sm admin-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-white-50 small fw-semibold">Obsequios promocionales</div>
                        <div class="fs-4 fw-bold text-white mt-1">$<?= number_format($indicadores['costo_obsequios_promocionales'], 2) ?></div>
                    </div>
                    <span class="badge bg-secondary bg-opacity-25 text-white p-2 rounded-3"><i class="fas fa-gift"></i></span>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl-4">
            <div class="card border-0 shadow-sm admin-card h-100 p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-white-50 small fw-semibold">Productos dañados / extraviados</div>
                        <div class="fs-4 fw-bold text-danger mt-1">$<?= number_format($indicadores['costo_danados_extraviados'], 2) ?></div>
                    </div>
                    <span class="badge bg-danger bg-opacity-25 text-danger p-2 rounded-3"><i class="fas fa-exclamation-triangle"></i></span>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-12 col-xl-4">
            <div class="card border-0 shadow-sm admin-card h-100 p-3" style="border-left: 4px solid #8b5cf6 !important;">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="text-white-50 small fw-semibold">Costo total de salidas (adquisición)</div>
                        <div class="fs-4 fw-bold mt-1" style="color: #c4b5fd;">$<?= number_format($indicadores['costo_total_salidas'], 2) ?></div>
                    </div>
                    <span class="badge p-2 rounded-3" style="background: rgba(139,92,246,0.2); color: #c4b5fd;"><i class="fas fa-calculator"></i></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="card border-0 shadow-sm admin-card p-3 p-md-4 mb-4">
        <form method="GET" action="<?= base_url('admin/productos/movimientos') ?>" id="formFiltrosMovimientos">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-4 col-lg-3">
                    <label for="filtro_q" class="form-label text-white-50 small fw-semibold mb-1">Producto o SKU</label>
                    <input type="search"
                           id="filtro_q"
                           name="q"
                           class="form-control form-control-sm bg-dark text-white border-secondary"
                           placeholder="Buscar por nombre, SKU..."
                           value="<?= esc($filtros['q'] ?? '') ?>">
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <label for="filtro_fecha_inicio" class="form-label text-white-50 small fw-semibold mb-1">Fecha desde</label>
                    <input type="date"
                           id="filtro_fecha_inicio"
                           name="fecha_inicio"
                           class="form-control form-control-sm bg-dark text-white border-secondary"
                           value="<?= esc($filtros['fecha_inicio'] ?? '') ?>">
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <label for="filtro_fecha_fin" class="form-label text-white-50 small fw-semibold mb-1">Fecha hasta</label>
                    <input type="date"
                           id="filtro_fecha_fin"
                           name="fecha_fin"
                           class="form-control form-control-sm bg-dark text-white border-secondary"
                           value="<?= esc($filtros['fecha_fin'] ?? '') ?>">
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <label for="filtro_tipo" class="form-label text-white-50 small fw-semibold mb-1">Tipo</label>
                    <select id="filtro_tipo" name="tipo" class="form-select form-select-sm bg-dark text-white border-secondary">
                        <option value="">Todos</option>
                        <option value="entrada" <?= ($filtros['tipo'] ?? '') === 'entrada' ? 'selected' : '' ?>>Entrada</option>
                        <option value="salida" <?= ($filtros['tipo'] ?? '') === 'salida' ? 'selected' : '' ?>>Salida</option>
                    </select>
                </div>

                <div class="col-6 col-md-4 col-lg-3">
                    <label for="filtro_motivo" class="form-label text-white-50 small fw-semibold mb-1">Motivo</label>
                    <select id="filtro_motivo" name="motivo" class="form-select form-select-sm bg-dark text-white border-secondary">
                        <option value="">Todos los motivos</option>
                        <?php foreach ($motivos_todos as $mot): ?>
                            <option value="<?= esc($mot) ?>" <?= ($filtros['motivo'] ?? '') === $mot ? 'selected' : '' ?>>
                                <?= esc($mot) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <label for="filtro_ubicacion" class="form-label text-white-50 small fw-semibold mb-1">Ubicación</label>
                    <select id="filtro_ubicacion" name="id_ubicacion" class="form-select form-select-sm bg-dark text-white border-secondary">
                        <option value="">Todas</option>
                        <?php foreach ($ubicaciones as $u): ?>
                            <option value="<?= (int) $u['id'] ?>" <?= (string) ($filtros['id_ubicacion'] ?? '') === (string) $u['id'] ? 'selected' : '' ?>>
                                <?= esc($u['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12 col-md-8 col-lg-4">
                    <label class="form-label text-white-50 small fw-semibold mb-1">Cliente beneficiado</label>
                    <div class="position-relative" id="filtro_cliente_container">
                        <input type="hidden" name="id_cliente" id="filtro_id_cliente" value="<?= esc($filtros['id_cliente'] ?? '') ?>">
                        <div class="input-group input-group-sm">
                            <input type="text"
                                   id="filtro_cliente_search"
                                   class="form-control bg-dark text-white border-secondary"
                                   placeholder="Buscar cliente..."
                                   autocomplete="off"
                                   value="<?= $clienteSeleccionado ? esc($clienteSeleccionado['nombre']) : '' ?>">
                            <button type="button"
                                    id="filtro_btn_limpiar_cliente"
                                    class="btn btn-outline-secondary <?= $clienteSeleccionado ? '' : 'd-none' ?>"
                                    title="Quitar filtro de cliente">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div class="dropdown-menu w-100 p-2 shadow-lg"
                             id="filtro_cliente_dropdown"
                             style="max-height: 200px; overflow-y: auto; background-color: #2a2e3d; border: 1px solid rgba(255,255,255,0.12); border-radius: 0.5rem; display: none; position: absolute; z-index: 1060; left: 0; right: 0;">
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-6 d-flex gap-2 justify-content-lg-end">
                    <button type="submit" class="btn btn-sm btn-warning fw-bold rounded-pill px-4">
                        <i class="fas fa-filter me-1"></i> Filtrar
                    </button>
                    <a href="<?= base_url('admin/productos/movimientos') ?>" class="btn btn-sm btn-outline-light rounded-pill px-4">
                        <i class="fas fa-eraser me-1"></i> Limpiar filtros
                    </a>
                </div>
            </div>
        </form>
    </div>

    <!-- Tabla del Historial -->
    <div class="card border-0 shadow-sm admin-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 admin-table" style="font-size: 0.86rem;">
                <thead class="text-muted admin-table-thead">
                    <tr>
                        <th class="ps-3 py-3 admin-table-th">Fecha</th>
                        <th class="py-3 admin-table-th">Imagen</th>
                        <th class="py-3 admin-table-th">SKU</th>
                        <th class="py-3 admin-table-th">Producto</th>
                        <th class="py-3 admin-table-th text-center">Tipo</th>
                        <th class="py-3 admin-table-th">Motivo</th>
                        <th class="py-3 admin-table-th text-center">Cantidad</th>
                        <th class="py-3 admin-table-th">Ubicación</th>
                        <th class="py-3 admin-table-th text-center">Exist. Ant.</th>
                        <th class="py-3 admin-table-th text-center">Exist. Post.</th>
                        <th class="py-3 admin-table-th text-end">Costo Unit.</th>
                        <th class="py-3 admin-table-th text-end">Costo Total</th>
                        <th class="py-3 admin-table-th">Cliente</th>
                        <th class="py-3 admin-table-th">Observaciones</th>
                        <th class="py-3 admin-table-th">Usuario</th>
                        <th class="py-3 pe-3 admin-table-th text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($movimientos)): ?>
                        <?php foreach ($movimientos as $m): ?>
                            <?php
                                $srcUrl = obtener_ruta_imagen($m['foto_producto'] ?? '', $m['nombre_categoria'] ?? '');
                                $esCancelado = ($m['estado'] === 'cancelado');
                                $esEntrada = ($m['tipo_movimiento'] === 'entrada');
                            ?>
                            <tr class="admin-table-tr <?= $esCancelado ? 'opacity-50' : '' ?>">
                                <td class="ps-3 py-3 text-nowrap">
                                    <?= date('d/m/Y', strtotime($m['fecha_movimiento'])) ?>
                                </td>
                                <td class="py-3">
                                    <div class="rounded-3 overflow-hidden d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #2a2e3d;">
                                        <img src="<?= $srcUrl ?>"
                                             alt="<?= esc($m['nombre_producto'] ?? '') ?>"
                                             class="img-fluid"
                                             style="width: 100%; height: 100%; object-fit: cover;"
                                             onerror="this.src='<?= base_url('uploads/SinImagen.png') ?>'; this.onerror=null;">
                                    </div>
                                </td>
                                <td class="py-3">
                                    <span class="badge text-dark font-monospace px-2 py-1 admin-sku-badge">
                                        <?= esc($m['codigo_sku'] ?? '') ?>
                                    </span>
                                </td>
                                <td class="py-3" style="min-width: 170px;">
                                    <div class="fw-semibold text-white"><?= esc($m['nombre_producto'] ?? '') ?></div>
                                    <?php if ($esCancelado): ?>
                                        <span class="badge bg-secondary text-white mt-1" title="<?= esc($m['motivo_cancelacion'] ?? '') ?>">
                                            <i class="fas fa-ban me-1"></i> Cancelado
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 text-center">
                                    <?php if ($esEntrada): ?>
                                        <span class="badge bg-success text-white rounded-pill px-2.5 py-1 fw-bold">
                                            <i class="fas fa-arrow-down me-1"></i> Entrada
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger text-white rounded-pill px-2.5 py-1 fw-bold">
                                            <i class="fas fa-arrow-up me-1"></i> Salida
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3"><?= esc($m['motivo']) ?></td>
                                <td class="py-3 text-center fw-bold <?= $esEntrada ? 'text-success' : 'text-danger' ?>">
                                    <?= $esEntrada ? '+' : '-' ?><?= (int) $m['cantidad'] ?>
                                </td>
                                <td class="py-3">
                                    <span class="badge bg-secondary bg-opacity-50 text-white"><?= esc($m['nombre_ubicacion'] ?? '') ?></span>
                                </td>
                                <td class="py-3 text-center text-white-50"><?= (int) $m['existencia_anterior'] ?></td>
                                <td class="py-3 text-center fw-bold text-info"><?= (int) $m['existencia_posterior'] ?></td>
                                <td class="py-3 text-end text-nowrap">$<?= number_format((float) $m['costo_unitario'], 2) ?></td>
                                <td class="py-3 text-end text-nowrap fw-bold text-warning">$<?= number_format((float) $m['costo_total'], 2) ?></td>
                                <td class="py-3"><?= !empty($m['nombre_cliente']) ? esc($m['nombre_cliente']) : '<span class="text-white-50">-</span>' ?></td>
                                <td class="py-3" style="max-width: 200px;">
                                    <?php if (!empty($m['observaciones'])): ?>
                                        <span class="small text-white-50"><?= esc($m['observaciones']) ?></span>
                                    <?php else: ?>
                                        <span class="text-white-50">-</span>
                                    <?php endif; ?>
                                    <?php if ($esCancelado && !empty($m['motivo_cancelacion'])): ?>
                                        <div class="small text-danger mt-1">
                                            <strong>Cancelación:</strong> <?= esc($m['motivo_cancelacion']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 text-nowrap">
                                    <?= esc($m['nombre_usuario_responsable'] ?: ($m['username_responsable'] ?: 'Sistema')) ?>
                                </td>
                                <td class="py-3 pe-3 text-end text-nowrap">
                                    <?php if (!$esCancelado): ?>
                                        <button type="button"
                                                class="btn btn-outline-danger btn-sm rounded-2 fw-semibold"
                                                onclick="abrirCancelarMovimiento(<?= (int) $m['id'] ?>, '<?= esc($m['nombre_producto'] ?? '', 'js') ?>', '<?= esc($m['motivo'], 'js') ?>', <?= (int) $m['cantidad'] ?>)">
                                            <i class="fas fa-ban"></i> Cancelar
                                        </button>
                                    <?php else: ?>
                                        <span class="small text-white-50" title="Cancelado por <?= esc($m['nombre_usuario_cancela'] ?? 'Admin') ?> el <?= !empty($m['fecha_cancelacion']) ? date('d/m/Y H:i', strtotime($m['fecha_cancelacion'])) : '' ?>">
                                            Revertido
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="16" class="text-center py-5 text-muted">
                                <i class="fas fa-box-open fs-1 opacity-50 mb-3 d-block"></i>
                                <h5 class="fw-bold admin-product-title">No hay movimientos registrados</h5>
                                <p class="mb-0">Ajusta los filtros o registra un nuevo movimiento desde Gestión de Productos.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="p-3">
            <?php if (isset($pager)): ?>
                <?= $pager->links('default', 'bootstrap_pagination') ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Cancelar Movimiento -->
<div class="modal fade" id="modalCancelarMovimiento" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 text-white" style="background-color: #1f222b;">
            <div class="modal-header py-3 px-4 border-bottom border-secondary border-opacity-25">
                <h5 class="modal-title fw-bold text-white">
                    <i class="fas fa-ban text-danger me-2"></i> Cancelar Movimiento
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formCancelarMovimiento" method="POST" action="">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <p class="small text-white-50 mb-3">
                        Estás por cancelar el movimiento de <strong id="canc_producto" class="text-white"></strong>
                        (<span id="canc_detalle" class="text-warning"></span>). Esta acción revertirá el stock en la ubicación correspondiente y conservará el registro para auditoría.
                    </p>
                    <div class="mb-2">
                        <label for="motivo_cancelacion" class="form-label text-white-50 small fw-semibold">
                            Motivo de cancelación <span class="badge bg-danger ms-1">Obligatorio</span>
                        </label>
                        <textarea class="form-control text-white"
                                  id="motivo_cancelacion"
                                  name="motivo_cancelacion"
                                  rows="3"
                                  required
                                  placeholder="Explica por qué se cancela este movimiento..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top border-secondary border-opacity-25 px-4 py-3 d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-light rounded-pill px-4" data-bs-dismiss="modal">Cerrar</button>
                    <button type="submit" id="btnConfirmarCancelacion" class="btn btn-danger rounded-pill px-4 fw-bold">
                        <i class="fas fa-check me-1"></i> Confirmar Cancelación
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
    document.body.classList.add('admin-body');

    document.querySelectorAll('.toast').forEach(toastEl => {
        if (typeof bootstrap !== 'undefined') {
            new bootstrap.Toast(toastEl).show();
        }
    });

    window.abrirCancelarMovimiento = function(id, producto, motivo, cantidad) {
        if (typeof bootstrap === 'undefined') return;
        const form = document.getElementById('formCancelarMovimiento');
        form.action = '<?= base_url('admin/productos/movimientos/cancelar/') ?>' + id;
        document.getElementById('canc_producto').textContent = producto;
        document.getElementById('canc_detalle').textContent = `${motivo} - ${cantidad} pzs`;
        document.getElementById('motivo_cancelacion').value = '';

        const btn = document.getElementById('btnConfirmarCancelacion');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check me-1"></i> Confirmar Cancelación';

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCancelarMovimiento')).show();
    };

    const formCancel = document.getElementById('formCancelarMovimiento');
    if (formCancel) {
        formCancel.addEventListener('submit', function(e) {
            const motivo = document.getElementById('motivo_cancelacion').value.trim();
            if (!motivo) {
                e.preventDefault();
                alert('El motivo de cancelación es obligatorio.');
                return;
            }
            const btn = document.getElementById('btnConfirmarCancelacion');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Cancelando...';
        });
    }

    // Buscador de cliente para filtro
    let debounceTimer = null;
    const cliInput = document.getElementById('filtro_cliente_search');
    const cliHidden = document.getElementById('filtro_id_cliente');
    const cliDropdown = document.getElementById('filtro_cliente_dropdown');
    const btnLimpiarCli = document.getElementById('filtro_btn_limpiar_cliente');

    async function buscarClientesFiltro(q) {
        if (!cliDropdown) return;
        try {
            const resp = await fetch('<?= base_url('admin/productos/buscar-clientes') ?>?q=' + encodeURIComponent(q));
            const data = await resp.json();
            cliDropdown.innerHTML = '';

            if (!data.clientes || data.clientes.length === 0) {
                cliDropdown.innerHTML = '<div class="text-white-50 p-2 text-center small">Sin resultados</div>';
                cliDropdown.style.display = 'block';
                return;
            }

            data.clientes.forEach(c => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dropdown-item text-white border-0 py-2 px-3 rounded-2 text-start';
                btn.style.background = 'transparent';
                btn.style.fontSize = '0.82rem';
                btn.textContent = c.nombre + (c.cel ? ` (${c.cel})` : '');
                btn.addEventListener('click', () => {
                    cliHidden.value = c.idCliente;
                    cliInput.value = c.nombre;
                    btnLimpiarCli.classList.remove('d-none');
                    cliDropdown.style.display = 'none';
                });
                cliDropdown.appendChild(btn);
            });
            cliDropdown.style.display = 'block';
        } catch (err) {
            cliDropdown.style.display = 'none';
        }
    }

    if (cliInput) {
        cliInput.addEventListener('focus', () => buscarClientesFiltro(cliInput.value.trim()));
        cliInput.addEventListener('input', () => {
            cliHidden.value = '';
            btnLimpiarCli.classList.add('d-none');
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => buscarClientesFiltro(cliInput.value.trim()), 250);
        });
    }

    if (btnLimpiarCli) {
        btnLimpiarCli.addEventListener('click', () => {
            cliHidden.value = '';
            cliInput.value = '';
            btnLimpiarCli.classList.add('d-none');
            cliDropdown.style.display = 'none';
        });
    }

    document.addEventListener('click', (e) => {
        const cont = document.getElementById('filtro_cliente_container');
        if (cont && cliDropdown && !cont.contains(e.target)) {
            cliDropdown.style.display = 'none';
        }
    });
})();
</script>
<?= $this->endSection() ?>
