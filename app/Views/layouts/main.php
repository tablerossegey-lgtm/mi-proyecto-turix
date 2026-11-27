<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TurixShop | Catálogo</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= base_url('css/estilos.css?v=1.7') ?>">
    <?= $this->renderSection('styles') ?>
    <link rel="icon" type="image/x-icon" href="<?= base_url('favicon_turix.ico') ?>">
    <script src="https://unpkg.com/htmx.org@1.9.10"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= base_url('js/carrito.js?v=1.5') ?>"></script>
    <script>
        // Función global para mostrar spinner en botones de submit
        function mostrarSpinner(form, text = 'Guardando...') {
            const btn = form.querySelector('button[type="submit"]');
            if (btn) {
                btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> ${text}`;
                setTimeout(() => {
                    btn.disabled = true;
                }, 0);
            }
        }

        (function () {
            // Delegación de eventos para modalDetalle al ocultarse
            document.addEventListener('hidden.bs.modal', function (e) {
                if (e.target.id === 'modalDetalle') {
                    const contenidoModal = document.getElementById('contenido-modal');
                    if (contenidoModal) {
                        contenidoModal.innerHTML = `
                            <div class="p-5 text-center text-white">
                                <div class="spinner-border text-warning" role="status"></div>
                                <p class="mt-2">Cargando información del producto...</p>
                            </div>
                        `;
                    }
                }
            });

            // Lógica del botón Scroll-To-Top (delegada)
            window.addEventListener('scroll', () => {
                const btnScrollTop = document.getElementById('btnScrollTop');
                if (btnScrollTop) {
                    if (window.scrollY > 300) {
                        btnScrollTop.classList.add('show');
                    } else {
                        btnScrollTop.classList.remove('show');
                    }
                }
            });

            document.addEventListener('click', function (e) {
                const btn = e.target.closest('#btnScrollTop');
                if (btn) {
                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });
                }
            });

            // Limpiar estados de Bootstrap (dropdowns, collapses y modales) antes del swap de HTMX
            document.addEventListener('htmx:beforeSwap', function (e) {
                if (typeof bootstrap !== 'undefined') {
                    // 1. Cerrar dropdowns abiertos
                    const openDropdowns = document.querySelectorAll('.dropdown-toggle.show');
                    openDropdowns.forEach(btn => {
                        const dropdown = bootstrap.Dropdown.getInstance(btn);
                        if (dropdown) {
                            dropdown.hide();
                        }
                    });

                    // 2. Cerrar menús colapsados abiertos
                    const openCollapses = document.querySelectorAll('.navbar-collapse.show');
                    openCollapses.forEach(collapseEl => {
                        const collapse = bootstrap.Collapse.getInstance(collapseEl);
                        if (collapse) {
                            collapse.hide();
                        }
                    });

                    // 3. Cerrar cualquier modal de Bootstrap abierto en la página (excepto si el swap ocurre dentro de él)
                    const openModals = document.querySelectorAll('.modal.show');
                    openModals.forEach(modalEl => {
                        if (e.detail && e.detail.target && modalEl.contains(e.detail.target)) {
                            return;
                        }
                        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                        modal.hide();
                    });

                    // 4. Forzar limpieza inmediata de clases y estilos del body/backdrops (solo si el swap no ocurre dentro de un modal que debe seguir abierto)
                    const targetInsideModal = Array.from(openModals).some(modalEl => e.detail && e.detail.target && modalEl.contains(e.detail.target));
                    if (!targetInsideModal) {
                        document.body.classList.remove('modal-open');
                        document.body.style.overflow = '';
                        document.body.style.paddingRight = '';

                        const backdrops = document.querySelectorAll('.modal-backdrop');
                        backdrops.forEach(el => el.remove());
                    }
                }
            });

            // Sincronizar clases de body y contador tras transiciones de HTMX
            document.addEventListener('htmx:afterSwap', function (e) {
                if (typeof actualizarContadorCart === 'function') {
                    actualizarContadorCart();
                }

                if (document.querySelector('.styles-admin-theme')) {
                    document.body.classList.add('admin-body');
                } else {
                    document.body.classList.remove('admin-body');
                }

                // Forzar limpieza diferida de clases y estilos de modales/backdrops para evitar scroll bloqueado por callbacks asíncronos de Bootstrap
                setTimeout(() => {
                    const openModals = document.querySelectorAll('.modal.show');
                    if (openModals.length === 0) {
                        document.body.classList.remove('modal-open');
                        document.body.style.overflow = '';
                        document.body.style.paddingRight = '';
                        document.documentElement.style.overflow = '';
                        document.documentElement.style.paddingRight = '';

                        const backdrops = document.querySelectorAll('.modal-backdrop');
                        backdrops.forEach(el => el.remove());
                    }
                }, 100);

                // Inicializar y mostrar toasts tras transiciones de HTMX
                if (typeof bootstrap !== 'undefined') {
                    const toasts = document.querySelectorAll('.toast:not(.showing):not(.show)');
                    toasts.forEach(toastEl => {
                        const toast = new bootstrap.Toast(toastEl);
                        toast.show();
                        toastEl.addEventListener('hidden.bs.toast', () => {
                            toastEl.remove();
                        });
                    });
                }

                // Sincronizar enlace de compartir si hay input de búsqueda activo
                const searchInputSwap = document.querySelector('input[name="q"]');
                if (searchInputSwap && searchInputSwap.value) {
                    if (typeof window.sincronizarUrlYCompartir === 'function') {
                        window.sincronizarUrlYCompartir(searchInputSwap);
                    }
                }
            });

            // Sincronizar URL del navegador con la búsqueda y gestionar botones de compartir
            window.sincronizarUrlYCompartir = function(input) {
                if (!input) return;
                const val = input.value.trim();
                const url = new URL(window.location);
                if (val) {
                    url.searchParams.set('q', val);
                } else {
                    url.searchParams.delete('q');
                }
                window.history.replaceState({}, '', url);

                const shareContainer = document.getElementById('share-search-container');
                const btnWhatsapp = document.getElementById('btn-whatsapp-busqueda');
                if (shareContainer) {
                    if (val) {
                        shareContainer.classList.remove('d-none');
                        if (btnWhatsapp) {
                            const shareText = `¡Hola! Te comparto estas opciones de "${val}" en TurixShop: ${url.href}`;
                            btnWhatsapp.href = `https://api.whatsapp.com/send?text=${encodeURIComponent(shareText)}`;
                        }
                    } else {
                        shareContainer.classList.add('d-none');
                    }
                }
            };

            window.copiarEnlaceBusqueda = function(btn) {
                const url = window.location.href;
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(url).then(() => mostrarFeedbackCopiado(btn));
                } else {
                    const textArea = document.createElement("textarea");
                    textArea.value = url;
                    textArea.style.position = "fixed";
                    textArea.style.left = "-9999px";
                    document.body.appendChild(textArea);
                    textArea.focus();
                    textArea.select();
                    try {
                        document.execCommand('copy');
                        mostrarFeedbackCopiado(btn);
                    } catch (err) {
                        console.error('Error al copiar', err);
                    }
                    document.body.removeChild(textArea);
                }
            };

            function mostrarFeedbackCopiado(btn) {
                if (!btn) return;
                const originalHtml = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check2-circle me-1 text-success"></i> ¡Copiado!';
                setTimeout(() => {
                    btn.innerHTML = originalHtml;
                }, 2000);
            }

            document.addEventListener('input', function(e) {
                if (e.target && e.target.matches('input[name="q"]')) {
                    window.sincronizarUrlYCompartir(e.target);
                }
            });

            document.addEventListener('search', function(e) {
                if (e.target && e.target.matches('input[name="q"]')) {
                    window.sincronizarUrlYCompartir(e.target);
                }
            });

            document.addEventListener('DOMContentLoaded', function() {
                const searchInput = document.querySelector('input[name="q"]');
                if (searchInput && searchInput.value) {
                    window.sincronizarUrlYCompartir(searchInput);
                }
            });
        })();
    </script>
</head>

<body style="min-height: 100vh; display: flex; flex-direction: column;">

    <nav class="navbar navbar-expand-lg navbar-dark shadow-sm" hx-boost="true">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?= base_url() ?>">
                <img src="<?= base_url('images/logoTurix.png') ?>" alt="Logo TurixShop" class="logo-navbar">
                <span>TURIX<span style="color: var(--turix-yellow);">SHOP</span></span>
            </a>

            <!-- Botón del Carrito para Móvil/Tableta (se muestra a la izquierda del menú hamburguesa) -->
            <div class="d-flex align-items-center ms-auto me-3 d-lg-none">
                <a class="position-relative mobile-cart-btn" href="#" data-bs-toggle="modal"
                    data-bs-target="#modalCarrito" onclick="renderCarritoModal()">
                    <i class="bi bi-cart3 fs-4"></i>
                    <span class="cart-badge" style="display: none; top: -6px; right: -8px;">0</span>
                </a>
            </div>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <!-- Enlaces del Público -->
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 align-items-lg-center ms-lg-3 gap-lg-2">
                    <li class="nav-item">
                        <a class="nav-link <?= (url_is('') || url_is('/')) ? 'active fw-bold text-warning' : 'text-white-50' ?>"
                            id="nav-link-inicio" href="<?= base_url() ?>">
                            <i class="bi bi-house me-1"></i> Inicio
                        </a>
                    </li>
                    <?php if (debe_mostrar_venta_especial_home()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= (url_is('venta-especial') || url_is('catalogo/ofertas')) ? 'active fw-bold text-danger' : 'text-white-50' ?>"
                            id="nav-link-venta-especial" href="<?= base_url('venta-especial') ?>">
                            <i class="bi bi-rocket-takeoff text-danger me-1"></i> Venta Especial
                            <span class="badge bg-danger rounded-pill ms-1 animate-pulse"
                                style="font-size: 0.65rem; padding: 2px 7px;">OFERTAS</span>
                        </a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link <?= ((url_is('catalogo') || strpos(current_url(), 'catalogo') !== false) && !url_is('catalogo/ofertas')) ? 'active fw-bold text-warning' : 'text-white-50' ?>"
                            id="nav-link-catalogo" href="<?= base_url('catalogo') ?>">
                            <i class="bi bi-bag me-1"></i> Catálogo
                        </a>
                    </li>
                    <?php
                    $esFrazadas = url_is('frazadas') || strpos(current_url(), 'frazadas') !== false;
                    $esToallas = url_is('toallas') || strpos(current_url(), 'toallas') !== false;
                    $esEncargos = $esFrazadas || $esToallas;
                    ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= $esEncargos ? 'active fw-bold text-warning' : 'text-white-50' ?>"
                            href="#" id="nav-link-encargos" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-stars me-1"></i> Encargos
                        </a>
                        <ul class="dropdown-menu dropdown-menu-dark shadow-lg border-0 p-2 mt-2 custom-admin-dropdown"
                            aria-labelledby="nav-link-encargos">
                            <li>
                                <a class="dropdown-item d-flex align-items-center justify-content-between gap-3 py-2 px-3 rounded <?= $esFrazadas ? 'active fw-bold' : '' ?>"
                                    id="nav-link-frazadas" href="<?= base_url('frazadas') ?>">
                                    <span><i class="bi bi-grid-3x3-gap me-2"></i>Frazadas</span>
                                    <span class="badge bg-warning text-dark rounded-pill" style="font-size: 0.65rem;">490+</span>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center justify-content-between gap-3 py-2 px-3 rounded <?= $esToallas ? 'active fw-bold' : '' ?>"
                                    id="nav-link-toallas" href="<?= base_url('toallas') ?>">
                                    <span><i class="bi bi-grid-3x3-gap me-2"></i>Toallas</span>
                                    <span class="badge bg-warning text-dark rounded-pill" style="font-size: 0.65rem;">60+</span>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item d-none d-lg-block">
                        <a class="nav-link text-white-50 nav-cart-btn" href="#" data-bs-toggle="modal"
                            data-bs-target="#modalCarrito" onclick="renderCarritoModal()">
                            <i class="bi bi-cart3 me-1"></i> Carrito
                            <span class="cart-badge" style="display: none;">0</span>
                        </a>
                    </li>
                </ul>

                <!-- Enlaces Administrativos -->
                <?php if (session()->get('isLoggedIn')): ?>
                    <div class="d-flex flex-column flex-lg-row gap-2 align-items-lg-center">
                        <div class="dropdown">
                            <button
                                class="btn btn-outline-warning btn-sm dropdown-toggle rounded-pill px-3 py-1.5 fw-bold d-inline-flex align-items-center gap-2"
                                type="button" id="adminDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-shield-lock"></i> Admin
                            </button>
                            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end shadow-lg border-0 p-2 mt-2 custom-admin-dropdown"
                                aria-labelledby="adminDropdown">
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 rounded admin-item-gallery"
                                        id="admin-item-gallery" href="<?= base_url('admin/productos') ?>">
                                        <i class="bi bi-box-seam"></i> Gestión de Productos
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 rounded admin-item-orders"
                                        id="admin-item-orders" href="<?= base_url('admin/encargos') ?>">
                                        <i class="bi bi-card-list"></i> Pedidos Encargados
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 rounded admin-item-accounts"
                                        id="admin-item-accounts" href="<?= base_url('admin/cuentas') ?>">
                                        <i class="bi bi-wallet2"></i> Cuentas Clientes
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 rounded admin-item-ranking"
                                        id="admin-item-ranking" href="<?= base_url('admin/cuentas/ranking') ?>">
                                        <i class="bi bi-trophy text-warning"></i> Ranking de Fidelidad
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 rounded admin-item-dinamicas"
                                        id="admin-item-dinamicas" href="<?= base_url('admin/dinamicas') ?>">
                                        <i class="bi bi-gift text-warning"></i> Rifas y dinámicas
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 rounded admin-item-caja"
                                        id="admin-item-caja" href="<?= base_url('admin/caja') ?>">
                                        <i class="bi bi-cash-coin"></i> Consultar mi Caja
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 rounded admin-item-fondos"
                                        id="admin-item-fondos" href="<?= base_url('admin/fondos') ?>">
                                        <i class="bi bi-piggy-bank"></i> Fondos de Ahorro
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 rounded admin-item-semillas"
                                        id="admin-item-semillas" href="<?= base_url('admin/semillas') ?>">
                                        <i class="bi bi-tree"></i> Venta Snacks
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 rounded admin-item-compras"
                                        id="admin-item-compras" href="<?= base_url('admin/compras') ?>">
                                        <i class="bi bi-cart-check"></i> Compras Proveedores
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider border-secondary opacity-25 my-2">
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 rounded admin-item-logout"
                                        id="admin-item-logout" href="<?= base_url('logout') ?>" hx-boost="false">
                                        <i class="bi bi-box-arrow-right"></i> Salir
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container mt-4" id="main-content" style="flex: 1;">
        <?= $this->renderSection('content') ?>
    </div>

    <div class="modal fade" id="modalDetalle" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" id="contenido-modal" style="background-color: #1a252f;">
                <div class="p-5 text-center text-white">
                    <div class="spinner-border text-warning" role="status"></div>
                    <p class="mt-2">Cargando información del producto...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Carrito -->
    <div class="modal fade" id="modalCarrito" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md">
            <div class="modal-content border-0 shadow-lg"
                style="background-color: #1a252f; color: #ffffff; border-radius: 20px;">
                <div class="modal-header border-bottom border-secondary border-opacity-25 p-4">
                    <h5 class="modal-title fw-bold text-white d-flex align-items-center gap-2">
                        <i class="bi bi-cart3 text-warning"></i> Tu Carrito de Compras
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body p-4" style="max-height: 400px; overflow-y: auto;" id="lista-carrito-modal">
                    <!-- Los productos se cargarán dinámicamente aquí -->
                </div>
                <div class="modal-footer border-top border-secondary border-opacity-25 p-4 flex-column gap-3">
                    <div class="d-flex justify-content-between align-items-center w-100 p-3 rounded-3"
                        style="background: rgba(0, 0, 0, 0.2); border: 1px solid rgba(255, 255, 255, 0.05); margin-bottom: 0.5rem;">
                        <span class="fw-bold text-uppercase"
                            style="font-size: 0.85rem; letter-spacing: 0.5px; color: rgba(255, 255, 255, 0.6);">Total
                            estimado:</span>
                        <span class="text-white fs-3" id="total-carrito-modal"
                            style="font-family: 'Outfit', sans-serif; font-weight: 800;">$0.00</span>
                    </div>
                    <div class="d-grid gap-2 w-100">
                        <button type="button"
                            class="btn btn-whatsapp-premium fw-bold py-3 shadow d-flex align-items-center justify-content-center gap-2"
                            id="btn-enviar-pedido-whatsapp" onclick="enviarPedidoWhatsApp()">
                            <i class="fab fa-whatsapp fs-5"></i> Confirmar Pedido por WhatsApp
                        </button>
                        <button type="button" class="btn btn-outline-secondary text-white border-secondary py-2"
                            data-bs-dismiss="modal">
                            Seguir Comprando
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="text-center py-4 mt-auto border-top">
        <p class="text-muted small">
            &copy; <?= date('Y') ?> TurixShop
            <a href="<?= base_url('login') ?>" class="text-secondary ms-2 opacity-50 text-decoration-none"
                title="Administración">
                <i class="bi bi-lock-fill" style="font-size: 0.8rem;"></i>
            </a>
        </p>
    </footer>

    <!-- Botón Scroll-To-Top Flotante -->
    <button type="button" class="btn btn-warning rounded-circle btn-scroll-top" id="btnScrollTop"
        aria-label="Ir arriba">
        <i class="bi bi-arrow-up"></i>
    </button>

    <?= $this->renderSection('scripts') ?>
</body>

</html>