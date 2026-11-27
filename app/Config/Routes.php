<?php

use App\Controllers\PruebaNeubox;
use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');
$routes->get('catalogo', 'Catalogo::index');
$routes->get('venta-especial', 'Catalogo::ventaEspecial');
$routes->get('catalogo/ofertas', 'Catalogo::ventaEspecial');
$routes->get('categorias', 'Categorias::index');
$routes->get('catalogo/categoria/(:num)', 'Catalogo::porCategoria/$1');
$routes->post('catalogo/buscar', 'Catalogo::buscar');
$routes->post('catalogo/buscar-ofertas', 'Catalogo::buscarOfertas');
$routes->post('catalogo/buscar/(:num)', 'Catalogo::buscar/$1');
$routes->get('catalogo/detalle/(:num)', 'Catalogo::detalle/$1');

// Catálogo Especial de Frazadas por Encargo
$routes->get('frazadas', 'Frazadas::index');
$routes->post('frazadas/buscar', 'Frazadas::buscar');

// Catálogo Especial de Toallas por Encargo
$routes->get('toallas', 'Toallas::index');
$routes->post('toallas/buscar', 'Toallas::buscar');

// Rutas de Autenticación
$routes->get('login', 'AuthController::index');
$routes->post('login', 'AuthController::login');
$routes->get('logout', 'AuthController::logout');
$routes->get('autologin', 'AuthController::autologin');

// Rutas de Administración de Galerías (Protegidas por Filtro)
$routes->group('admin', ['filter' => 'adminAuth'], function($routes) {
    $routes->get('productos', 'AdminProductos::index');
    $routes->post('productos', 'AdminProductos::index');
    $routes->post('productos/config-venta-especial', 'AdminProductos::guardarConfigVentaEspecial');
    $routes->post('productos/crear', 'AdminProductos::crear');
    $routes->post('productos/editar/(:num)', 'AdminProductos::editar/$1');
    $routes->get('productos/galeria/(:num)', 'AdminProductos::galeria/$1');
    $routes->post('productos/subir-imagen/(:num)', 'AdminProductos::subirImagen/$1');
    $routes->post('productos/cambiar-principal/(:num)', 'AdminProductos::cambiarPrincipal/$1');
    $routes->post('productos/eliminar-imagen/(:num)', 'AdminProductos::eliminarImagen/$1');
    $routes->post('productos/actualizar-orden/(:num)', 'AdminProductos::actualizarOrden/$1');

    // Rutas de Movimientos de Inventario (integrado en Gestión de Productos)
    $routes->get('productos/movimientos', 'InventarioMovimientos::index');
    $routes->post('productos/movimientos/registrar', 'InventarioMovimientos::registrar');
    $routes->post('productos/movimientos/cancelar/(:num)', 'InventarioMovimientos::cancelar/$1');
    $routes->get('productos/movimientos/exportar', 'InventarioMovimientos::exportar');
    $routes->get('productos/buscar-clientes', 'InventarioMovimientos::buscarClientes');

    // Rutas de Pedidos Encargados por Clientes
    $routes->get('encargos', 'PedidosEncargados::index');
    $routes->post('encargos/crear', 'PedidosEncargados::crear');
    $routes->post('encargos/editar/(:num)', 'PedidosEncargados::editar/$1');
    $routes->post('encargos/eliminar/(:num)', 'PedidosEncargados::eliminar/$1');

    // Rutas de Cuentas de Clientes
    $routes->get('cuentas', 'CuentasClientes::index');
    $routes->get('cuentas/ranking', 'RankingFidelidad::index');
    $routes->get('cuentas/ranking/detalle/(:num)', 'RankingFidelidad::detalle/$1');
    $routes->get('cuentas/ranking/exportar', 'RankingFidelidad::exportar');
    $routes->get('cuentas/compras/(:num)', 'CuentasClientes::obtenerCompras/$1');
    $routes->post('cuentas/crear', 'CuentasClientes::crear');
    $routes->post('cuentas/abonar', 'CuentasClientes::registrarAbono');
    $routes->post('cuentas/editar/(:num)', 'CuentasClientes::editar/$1');
    $routes->post('cuentas/eliminar/(:num)', 'CuentasClientes::eliminar/$1');
    $routes->post('cuentas/toggle/(:num)', 'CuentasClientes::toggleEstado/$1');
    $routes->post('cuentas/entrega/(:num)', 'CuentasClientes::actualizarEstatusEntrega/$1');
    $routes->post('cuentas/editar-cliente/(:num)', 'CuentasClientes::editarCliente/$1');
    $routes->post('cuentas/crear-cliente', 'CuentasClientes::crearCliente');
    $routes->get('cuentas/buscar-productos', 'CuentasClientes::buscarProductosJson');

    // Rutas de Cupones y Descuentos en Cuentas de Clientes
    $routes->get('cuentas/cupones/generar-codigo', 'Cupones::generarCodigo');
    $routes->get('cuentas/cupones/disponibles/(:num)', 'Cupones::disponibles/$1');
    $routes->get('cuentas/cupones/detalle/(:num)', 'Cupones::detalle/$1');
    $routes->post('cuentas/cupones/crear', 'Cupones::crear');
    $routes->post('cuentas/cupones/editar/(:num)', 'Cupones::editar/$1');
    $routes->post('cuentas/cupones/cancelar/(:num)', 'Cupones::cancelar/$1');

    // Rutas de Caja Chica
    $routes->get('caja', 'CajaChica::index');
    $routes->post('caja/crear', 'CajaChica::crear');
    $routes->post('caja/eliminar/(:num)', 'CajaChica::eliminar/$1');

    // Rutas de Fondos de Ahorro
    $routes->get('fondos', 'FondosAhorro::index');
    $routes->post('fondos/aportar', 'FondosAhorro::registrarAportacion');
    $routes->post('fondos/aportar-extraordinaria', 'FondosAhorro::registrarAportacionExtraordinaria');
    $routes->post('fondos/configurar', 'FondosAhorro::guardarConfiguracion');
    $routes->get('fondos/eliminar/(:num)', 'FondosAhorro::eliminarAportacion/$1');

    // Rutas de Ventas de Semillas y Repelente
    $routes->get('semillas', 'VentasSemillas::index');
    $routes->post('semillas/crear', 'VentasSemillas::crear');
    $routes->post('semillas/entregar', 'VentasSemillas::entregarBea');
    $routes->post('semillas/eliminar/(:num)', 'VentasSemillas::eliminar/$1');

    // Rutas de Compras a Proveedores
    $routes->get('compras', 'ComprasProveedores::index');
    $routes->post('compras/crear', 'ComprasProveedores::crear');
    $routes->get('compras/detalle/(:num)', 'ComprasProveedores::detalle/$1');
    $routes->get('compras/editar/(:num)', 'ComprasProveedores::editar/$1');
    $routes->post('compras/actualizar/(:num)', 'ComprasProveedores::actualizar/$1');
    $routes->post('compras/eliminar/(:num)', 'ComprasProveedores::eliminar/$1');

    // Rutas de Rifas y Dinámicas
    $routes->get('dinamicas', 'RifasDinamicas::index');
    $routes->post('dinamicas/guardar', 'RifasDinamicas::guardar');
    $routes->post('dinamicas/actualizar/(:num)', 'RifasDinamicas::actualizar/$1');
    $routes->post('dinamicas/estado/(:num)', 'RifasDinamicas::cambiarEstado/$1');
    $routes->get('dinamicas/detalle/(:num)', 'RifasDinamicas::detalle/$1');
    $routes->post('dinamicas/sincronizar/(:num)', 'RifasDinamicas::sincronizar/$1');
    $routes->post('dinamicas/participantes/manual/(:num)', 'RifasDinamicas::registrarParticipanteManual/$1');
    $routes->post('dinamicas/participantes/estado/(:num)/(:num)', 'RifasDinamicas::cambiarEstadoParticipante/$1/$2');
    $routes->post('dinamicas/participantes/notificar/(:num)/(:num)', 'RifasDinamicas::marcarNotificado/$1/$2');
    $routes->post('dinamicas/cerrar/(:num)', 'RifasDinamicas::cerrarParticipaciones/$1');
    $routes->post('dinamicas/premios/guardar/(:num)', 'RifasDinamicas::guardarPremio/$1');
    $routes->post('dinamicas/premios/eliminar/(:num)/(:num)', 'RifasDinamicas::eliminarPremio/$1/$2');
    $routes->post('dinamicas/ganadores/registrar/(:num)', 'RifasDinamicas::registrarGanador/$1');
    $routes->post('dinamicas/ganadores/entrega/(:num)/(:num)', 'RifasDinamicas::actualizarEntregaPremio/$1/$2');
    $routes->get('dinamicas/imprimir/(:num)', 'RifasDinamicas::imprimir/$1');
    $routes->get('dinamicas/exportar/(:num)', 'RifasDinamicas::exportar/$1');
});