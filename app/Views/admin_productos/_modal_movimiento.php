<!-- Modal Registrar Movimiento de Inventario -->
<div class="modal fade" id="modalRegistrarMovimiento" tabindex="-1" aria-labelledby="modalRegistrarMovimientoLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 text-white" style="background-color: #1f222b;">
            <div class="modal-header py-3 px-4 border-bottom border-secondary border-opacity-25">
                <h5 class="modal-title fw-bold text-white d-flex align-items-center gap-2" id="modalRegistrarMovimientoLabel">
                    <i class="fas fa-exchange-alt" style="color: #a855f7;"></i> Registrar Movimiento de Inventario
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formRegistrarMovimiento" action="<?= base_url('admin/productos/movimientos/registrar') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="id_producto" id="mov_id_producto" value="">
                <input type="hidden" name="idempotency_token" id="mov_idempotency_token" value="">

                <div class="modal-body p-4">
                    <!-- Ficha del producto seleccionado -->
                    <div class="p-3 rounded-3 mb-4 border border-secondary border-opacity-25" style="background-color: #15181e;">
                        <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                            <div class="rounded-3 overflow-hidden d-flex align-items-center justify-content-center flex-shrink-0" style="width: 72px; height: 72px; background-color: #2a2e3d;">
                                <img id="mov_foto_preview"
                                     src="<?= base_url('uploads/SinImagen.png') ?>"
                                     alt="Producto"
                                     class="img-fluid"
                                     style="width: 100%; height: 100%; object-fit: cover;"
                                     onerror="this.src='<?= base_url('uploads/SinImagen.png') ?>'; this.onerror=null;">
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <span id="mov_sku" class="badge text-dark font-monospace px-2 py-1 admin-sku-badge"></span>
                                    <h6 id="mov_nombre_producto" class="fw-bold text-white mb-0"></h6>
                                </div>
                                <div class="d-flex flex-wrap gap-2 mt-2 small">
                                    <span class="badge bg-info bg-opacity-25 text-info border border-info border-opacity-25 px-2.5 py-1">
                                        Total actual: <strong id="mov_stock_total">0</strong> pzs
                                    </span>
                                    <span class="badge bg-secondary bg-opacity-25 text-white border border-secondary border-opacity-25 px-2.5 py-1">
                                        Casa: <strong id="mov_stock_casa">0</strong> pzs
                                    </span>
                                    <span class="badge bg-secondary bg-opacity-25 text-white border border-secondary border-opacity-25 px-2.5 py-1">
                                        Oficina: <strong id="mov_stock_oficina">0</strong> pzs
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Alerta de error dentro del modal -->
                    <div id="mov_error_alert" class="alert alert-danger border-0 rounded-3 py-2 px-3 small d-none mb-3">
                        <i class="fas fa-exclamation-triangle me-1"></i> <span id="mov_error_text"></span>
                    </div>

                    <!-- Alerta si el producto no tiene costo de adquisición -->
                    <div id="mov_sin_costo_alert" class="alert alert-warning border-0 rounded-3 py-2 px-3 small d-none mb-3 text-dark">
                        <i class="fas fa-info-circle me-1"></i>
                        <strong>Costo de adquisición pendiente:</strong> Este producto no tiene registrado un costo de adquisición. Ingresa el costo unitario antes de guardar (no se usará el precio de venta).
                    </div>

                    <div class="row g-3">
                        <!-- Tipo de movimiento -->
                        <div class="col-12 col-md-6">
                            <label class="form-label text-white-50 small fw-semibold d-block">Tipo de movimiento *</label>
                            <div class="btn-group w-100" role="group" aria-label="Tipo de movimiento">
                                <input type="radio" class="btn-check" name="tipo_movimiento" id="mov_tipo_salida" value="salida" checked>
                                <label class="btn btn-outline-danger fw-bold" for="mov_tipo_salida">
                                    <i class="fas fa-arrow-up me-1"></i> Salida
                                </label>

                                <input type="radio" class="btn-check" name="tipo_movimiento" id="mov_tipo_entrada" value="entrada">
                                <label class="btn btn-outline-success fw-bold" for="mov_tipo_entrada">
                                    <i class="fas fa-arrow-down me-1"></i> Entrada
                                </label>
                            </div>
                        </div>

                        <!-- Fecha del movimiento -->
                        <div class="col-12 col-md-6">
                            <label for="mov_fecha_movimiento" class="form-label text-white-50 small fw-semibold">Fecha del movimiento *</label>
                            <input type="date"
                                   class="form-control text-white"
                                   id="mov_fecha_movimiento"
                                   name="fecha_movimiento"
                                   value="<?= date('Y-m-d') ?>"
                                   required>
                        </div>

                        <!-- Motivo del movimiento -->
                        <div class="col-12 col-md-6">
                            <label for="mov_motivo" class="form-label text-white-50 small fw-semibold">Motivo del movimiento *</label>
                            <select class="form-select text-white bg-dark border-secondary" id="mov_motivo" name="motivo" required>
                                <!-- Se llena dinámicamente según Entrada o Salida -->
                            </select>
                        </div>

                        <!-- Ubicación del inventario -->
                        <div class="col-12 col-md-6">
                            <label for="mov_id_ubicacion" class="form-label text-white-50 small fw-semibold">Ubicación del inventario *</label>
                            <select class="form-select text-white bg-dark border-secondary" id="mov_id_ubicacion" name="id_ubicacion" required>
                                <option value="1">Casa (Disponible: 0 pzs)</option>
                                <option value="2">Oficina (Disponible: 0 pzs)</option>
                            </select>
                        </div>

                        <!-- Cantidad de piezas -->
                        <div class="col-12 col-md-4">
                            <label for="mov_cantidad" class="form-label text-white-50 small fw-semibold">Cantidad de piezas *</label>
                            <input type="number"
                                   min="1"
                                   step="1"
                                   class="form-control text-white"
                                   id="mov_cantidad"
                                   name="cantidad"
                                   value="1"
                                   required>
                        </div>

                        <!-- Costo unitario de adquisición -->
                        <div class="col-12 col-md-4">
                            <label for="mov_costo_unitario" class="form-label text-white-50 small fw-semibold">Costo unitario ($) *</label>
                            <input type="number"
                                   min="0"
                                   step="0.01"
                                   class="form-control text-white"
                                   id="mov_costo_unitario"
                                   name="costo_unitario"
                                   placeholder="0.00"
                                   required>
                        </div>

                        <!-- Costo total calculado automáticamente -->
                        <div class="col-12 col-md-4">
                            <label for="mov_costo_total_display" class="form-label text-white-50 small fw-semibold">Costo total ($)</label>
                            <input type="text"
                                   class="form-control text-warning fw-bold bg-dark border-secondary"
                                   id="mov_costo_total_display"
                                   value="$0.00"
                                   readonly>
                        </div>

                        <!-- Cliente beneficiado con buscador -->
                        <div class="col-12" id="mov_cliente_group">
                            <label class="form-label text-white-50 small fw-semibold">
                                Cliente beneficiado <span class="text-white-50 fw-normal">(cuando corresponda)</span>
                            </label>
                            <div class="position-relative" id="mov_cliente_container">
                                <input type="hidden" name="id_cliente" id="mov_id_cliente" value="">
                                <div class="input-group">
                                    <span class="input-group-text bg-dark border-secondary text-white-50">
                                        <i class="fas fa-user-search"></i>
                                    </span>
                                    <input type="text"
                                           class="form-control text-white"
                                           id="mov_cliente_search"
                                           placeholder="Buscar cliente por nombre o teléfono..."
                                           autocomplete="off">
                                    <button type="button"
                                            class="btn btn-outline-secondary d-none"
                                            id="mov_btn_limpiar_cliente"
                                            title="Quitar cliente seleccionado">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <div class="dropdown-menu w-100 p-2 shadow-lg"
                                     id="mov_cliente_dropdown"
                                     style="max-height: 210px; overflow-y: auto; background-color: #2a2e3d; border: 1px solid rgba(255,255,255,0.12); border-radius: 0.5rem; display: none; position: absolute; z-index: 1065; left: 0; right: 0;">
                                </div>
                            </div>
                        </div>

                        <!-- Observaciones -->
                        <div class="col-12">
                            <label for="mov_observaciones" class="form-label text-white-50 small fw-semibold">
                                Observaciones <span id="mov_obs_required_badge" class="badge bg-danger ms-1 d-none">Obligatorio</span>
                            </label>
                            <textarea class="form-control text-white"
                                      id="mov_observaciones"
                                      name="observaciones"
                                      rows="2"
                                      placeholder="Detalles adicionales del movimiento..."></textarea>
                        </div>
                    </div>

                    <div class="mt-3 p-2 rounded-3 small text-white-50 border border-secondary border-opacity-25" style="background-color: rgba(139, 92, 246, 0.08);">
                        <i class="fas fa-shield-alt me-1" style="color: #c4b5fd;"></i>
                        Este movimiento actualiza únicamente el inventario y su control interno; <strong>no afecta caja, ventas, cuentas de clientes, rifas ni Ranking de Fidelidad</strong>.
                    </div>
                </div>

                <div class="modal-footer d-flex justify-content-between px-4 py-3 border-top border-secondary border-opacity-25">
                    <button type="button" class="btn btn-outline-light rounded-pill px-4" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" id="mov_btn_submit" class="btn btn-turix-purple-solid rounded-pill px-4 fw-bold">
                        <i class="fas fa-save me-1"></i> Guardar Movimiento
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function() {
    const MOTIVOS_SALIDA = <?= json_encode(\App\Libraries\InventarioMovimientoCalculator::MOTIVOS_SALIDA, JSON_UNESCAPED_UNICODE) ?>;
    const MOTIVOS_ENTRADA = <?= json_encode(\App\Libraries\InventarioMovimientoCalculator::MOTIVOS_ENTRADA, JSON_UNESCAPED_UNICODE) ?>;

    let productoActual = null;
    let isSubmittingMov = false;
    let clienteDebounce = null;

    function generarTokenIdempotencia() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return 'mov_' + Date.now() + '_' + Math.random().toString(36).slice(2, 11);
    }

    function actualizarMotivos() {
        const tipo = document.querySelector('input[name="tipo_movimiento"]:checked')?.value || 'salida';
        const select = document.getElementById('mov_motivo');
        if (!select) return;

        const lista = tipo === 'entrada' ? MOTIVOS_ENTRADA : MOTIVOS_SALIDA;
        select.innerHTML = '';
        lista.forEach(m => {
            const opt = document.createElement('option');
            opt.value = m;
            opt.textContent = m;
            select.appendChild(opt);
        });
        actualizarReglaObservaciones();
    }

    function actualizarReglaObservaciones() {
        const motivo = document.getElementById('mov_motivo')?.value || '';
        const obs = document.getElementById('mov_observaciones');
        const badge = document.getElementById('mov_obs_required_badge');
        if (!obs || !badge) return;

        if (motivo === 'Otro') {
            obs.required = true;
            badge.classList.remove('d-none');
        } else {
            obs.required = false;
            badge.classList.add('d-none');
        }
    }

    function recalcularCostoTotal() {
        const cantidad = parseFloat(document.getElementById('mov_cantidad')?.value || '0') || 0;
        const costo = parseFloat(document.getElementById('mov_costo_unitario')?.value || '0') || 0;
        const total = Math.max(0, cantidad * costo);
        const display = document.getElementById('mov_costo_total_display');
        if (display) {
            display.value = '$' + total.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    }

    function actualizarOpcionesUbicacion(stockCasa, stockOficina) {
        const select = document.getElementById('mov_id_ubicacion');
        if (!select) return;
        select.options[0].textContent = `Casa (Disponible: ${stockCasa} pzs)`;
        select.options[1].textContent = `Oficina (Disponible: ${stockOficina} pzs)`;
    }

    function mostrarErrorModal(msg) {
        const alertBox = document.getElementById('mov_error_alert');
        const textEl = document.getElementById('mov_error_text');
        if (alertBox && textEl) {
            textEl.textContent = msg;
            alertBox.classList.remove('d-none');
        }
    }

    function ocultarErrorModal() {
        const alertBox = document.getElementById('mov_error_alert');
        if (alertBox) alertBox.classList.add('d-none');
    }

    function limpiarClienteSeleccionado() {
        const hidden = document.getElementById('mov_id_cliente');
        const input = document.getElementById('mov_cliente_search');
        const btn = document.getElementById('mov_btn_limpiar_cliente');
        const dd = document.getElementById('mov_cliente_dropdown');
        if (hidden) hidden.value = '';
        if (input) input.value = '';
        if (btn) btn.classList.add('d-none');
        if (dd) dd.style.display = 'none';
    }

    async function buscarClientesCatalogo(termino) {
        const dd = document.getElementById('mov_cliente_dropdown');
        if (!dd) return;
        try {
            const resp = await fetch('<?= base_url('admin/productos/buscar-clientes') ?>?q=' + encodeURIComponent(termino));
            const data = await resp.json();
            dd.innerHTML = '';

            if (!data.clientes || data.clientes.length === 0) {
                dd.innerHTML = '<div class="text-white-50 p-2 text-center small">No se encontraron clientes</div>';
                dd.style.display = 'block';
                return;
            }

            data.clientes.forEach(c => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dropdown-item text-white border-0 py-2 px-3 rounded-2 text-start';
                btn.style.background = 'transparent';
                btn.style.fontSize = '0.85rem';
                btn.innerHTML = `<strong>${escapeHtml(c.nombre)}</strong>` +
                    (c.cel ? ` <span class="text-white-50 ms-1">(${escapeHtml(c.cel)})</span>` : '');
                btn.addEventListener('click', () => {
                    document.getElementById('mov_id_cliente').value = c.idCliente;
                    document.getElementById('mov_cliente_search').value = c.nombre + (c.cel ? ` (${c.cel})` : '');
                    document.getElementById('mov_btn_limpiar_cliente').classList.remove('d-none');
                    dd.style.display = 'none';
                });
                dd.appendChild(btn);
            });
            dd.style.display = 'block';
        } catch (err) {
            dd.style.display = 'none';
        }
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    window.abrirRegistrarMovimiento = function(producto) {
        if (typeof bootstrap === 'undefined') return;
        productoActual = producto;
        isSubmittingMov = false;
        ocultarErrorModal();

        document.getElementById('mov_id_producto').value = producto.id;
        document.getElementById('mov_idempotency_token').value = generarTokenIdempotencia();
        document.getElementById('mov_foto_preview').src = producto.foto_url || '<?= base_url('uploads/SinImagen.png') ?>';
        document.getElementById('mov_sku').textContent = producto.codigo_sku || '';
        document.getElementById('mov_nombre_producto').textContent = producto.descripcion || '';
        document.getElementById('mov_stock_total').textContent = producto.stock ?? 0;
        document.getElementById('mov_stock_casa').textContent = producto.stock_casa ?? 0;
        document.getElementById('mov_stock_oficina').textContent = producto.stock_oficina ?? 0;

        actualizarOpcionesUbicacion(producto.stock_casa ?? 0, producto.stock_oficina ?? 0);

        // Seleccionar ubicación con stock por defecto si es salida
        const selectUbi = document.getElementById('mov_id_ubicacion');
        if ((producto.stock_oficina ?? 0) > 0) {
            selectUbi.value = '2';
        } else {
            selectUbi.value = '1';
        }

        document.getElementById('mov_tipo_salida').checked = true;
        actualizarMotivos();

        document.getElementById('mov_cantidad').value = 1;
        document.getElementById('mov_fecha_movimiento').value = '<?= date('Y-m-d') ?>';
        document.getElementById('mov_observaciones').value = '';
        limpiarClienteSeleccionado();

        const costoInput = document.getElementById('mov_costo_unitario');
        const sinCostoAlert = document.getElementById('mov_sin_costo_alert');
        if (producto.costo_adquisicion !== null && producto.costo_adquisicion !== undefined && producto.costo_adquisicion !== '') {
            costoInput.value = parseFloat(producto.costo_adquisicion).toFixed(2);
            sinCostoAlert.classList.add('d-none');
        } else {
            costoInput.value = '';
            sinCostoAlert.classList.remove('d-none');
        }

        recalcularCostoTotal();

        const btnSubmit = document.getElementById('mov_btn_submit');
        if (btnSubmit) {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = '<i class="fas fa-save me-1"></i> Guardar Movimiento';
        }

        const modalEl = document.getElementById('modalRegistrarMovimiento');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    };

    document.querySelectorAll('input[name="tipo_movimiento"]').forEach(radio => {
        radio.addEventListener('change', actualizarMotivos);
    });

    const motivoSel = document.getElementById('mov_motivo');
    if (motivoSel) motivoSel.addEventListener('change', actualizarReglaObservaciones);

    const cantInp = document.getElementById('mov_cantidad');
    if (cantInp) cantInp.addEventListener('input', recalcularCostoTotal);

    const costoInp = document.getElementById('mov_costo_unitario');
    if (costoInp) costoInp.addEventListener('input', recalcularCostoTotal);

    const cliInput = document.getElementById('mov_cliente_search');
    if (cliInput) {
        cliInput.addEventListener('focus', () => buscarClientesCatalogo(cliInput.value.trim()));
        cliInput.addEventListener('input', () => {
            document.getElementById('mov_id_cliente').value = '';
            document.getElementById('mov_btn_limpiar_cliente').classList.add('d-none');
            clearTimeout(clienteDebounce);
            clienteDebounce = setTimeout(() => buscarClientesCatalogo(cliInput.value.trim()), 250);
        });
    }

    const btnLimpiarCli = document.getElementById('mov_btn_limpiar_cliente');
    if (btnLimpiarCli) btnLimpiarCli.addEventListener('click', limpiarClienteSeleccionado);

    document.addEventListener('click', function(e) {
        const container = document.getElementById('mov_cliente_container');
        const dd = document.getElementById('mov_cliente_dropdown');
        if (container && dd && !container.contains(e.target)) {
            dd.style.display = 'none';
        }
    });

    const formMov = document.getElementById('formRegistrarMovimiento');
    if (formMov) {
        formMov.addEventListener('submit', async function(e) {
            e.preventDefault();
            if (isSubmittingMov) return;
            ocultarErrorModal();

            const tipo = document.querySelector('input[name="tipo_movimiento"]:checked')?.value || 'salida';
            const motivo = document.getElementById('mov_motivo').value;
            const cantidad = parseInt(document.getElementById('mov_cantidad').value || '0', 10);
            const idUbicacion = parseInt(document.getElementById('mov_id_ubicacion').value || '0', 10);
            const costoRaw = document.getElementById('mov_costo_unitario').value.trim();
            const obs = document.getElementById('mov_observaciones').value.trim();

            if (!cantidad || cantidad <= 0) {
                mostrarErrorModal('La cantidad de piezas debe ser mayor a cero.');
                return;
            }
            if (costoRaw === '' || isNaN(parseFloat(costoRaw)) || parseFloat(costoRaw) < 0) {
                mostrarErrorModal('Debes ingresar un costo unitario de adquisición válido.');
                return;
            }
            if (motivo === 'Otro' && obs === '') {
                mostrarErrorModal('Las observaciones son obligatorias cuando el motivo es "Otro".');
                document.getElementById('mov_observaciones').focus();
                return;
            }
            if (tipo === 'salida' && productoActual) {
                const disp = idUbicacion === 1 ? (productoActual.stock_casa ?? 0) : (productoActual.stock_oficina ?? 0);
                if (cantidad > disp) {
                    const ubiNom = idUbicacion === 1 ? 'Casa' : 'Oficina';
                    mostrarErrorModal(`No hay suficiente stock en ${ubiNom} (disponible: ${disp}, solicitado: ${cantidad}).`);
                    return;
                }
            }

            isSubmittingMov = true;
            const btnSubmit = document.getElementById('mov_btn_submit');
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Guardando...';

            try {
                const formData = new FormData(formMov);
                const resp = await fetch(formMov.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: formData
                });
                const res = await resp.json();

                if (!resp.ok || !res.success) {
                    mostrarErrorModal(res.message || 'No se pudo registrar el movimiento.');
                    isSubmittingMov = false;
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = '<i class="fas fa-save me-1"></i> Guardar Movimiento';
                    return;
                }

                // Cerrar modal y recargar tabla/página para reflejar existencias actualizadas
                const modalEl = document.getElementById('modalRegistrarMovimiento');
                bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                window.location.href = '<?= base_url('admin/productos') ?>?mov_ok=1';
            } catch (err) {
                mostrarErrorModal('Error de conexión al guardar el movimiento.');
                isSubmittingMov = false;
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = '<i class="fas fa-save me-1"></i> Guardar Movimiento';
            }
        });
    }
})();
</script>
