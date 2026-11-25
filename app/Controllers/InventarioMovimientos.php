<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\InventarioMovimientoCalculator;
use App\Libraries\XlsxExporter;
use App\Models\ClienteModel;
use App\Models\InventarioMovimientoModel;
use App\Models\InventarioUbicacionModel;
use App\Models\ProductoModel;
use App\Models\UbicacionModel;
use InvalidArgumentException;
use Throwable;

class InventarioMovimientos extends BaseController
{
    protected ProductoModel $productoModel;
    protected InventarioMovimientoModel $movimientoModel;
    protected InventarioUbicacionModel $ubicacionStockModel;
    protected UbicacionModel $ubicacionModel;
    protected ClienteModel $clienteModel;
    protected InventarioMovimientoCalculator $calculator;

    public function __construct()
    {
        $this->productoModel = new ProductoModel();
        $this->movimientoModel = new InventarioMovimientoModel();
        $this->ubicacionStockModel = new InventarioUbicacionModel();
        $this->ubicacionModel = new UbicacionModel();
        $this->clienteModel = new ClienteModel();
        $this->calculator = new InventarioMovimientoCalculator();
    }

    /**
     * Historial de movimientos de inventario con filtros, indicadores y paginación.
     */
    public function index()
    {
        $filtros = $this->extraerFiltros();

        $movimientos = $this->movimientoModel
            ->construirConsultaFiltrada($filtros)
            ->paginate(20);
        $pager = $this->movimientoModel->pager;

        $paramsActivos = array_filter($filtros, static fn($v) => $v !== null && $v !== '');
        if (!empty($paramsActivos)) {
            $pager->only(array_keys($paramsActivos));
        }

        $indicadores = $this->movimientoModel->obtenerIndicadoresFiltrados($filtros);
        $ubicaciones = $this->ubicacionModel->orderBy('id', 'ASC')->findAll();
        $clienteSeleccionado = !empty($filtros['id_cliente'])
            ? $this->clienteModel->find((int) $filtros['id_cliente'])
            : null;

        $data = [
            'titulo'              => 'Historial de Movimientos de Inventario',
            'movimientos'         => $movimientos,
            'pager'               => $pager,
            'filtros'             => $filtros,
            'indicadores'         => $indicadores,
            'ubicaciones'         => $ubicaciones,
            'motivos_todos'       => $this->calculator->obtenerTodosLosMotivos(),
            'clienteSeleccionado' => $clienteSeleccionado,
        ];

        return view('admin_productos/movimientos', $data);
    }

    /**
     * Registra una entrada o salida de inventario dentro de una transacción de BD.
     * No afecta caja, ventas, cuentas de clientes, rifas ni ranking de fidelidad.
     */
    public function registrar()
    {
        $isAjax = $this->request->isAJAX() || str_contains($this->request->getHeaderLine('Accept'), 'application/json');
        $input = $this->request->getPost();
        if (empty($input)) {
            $json = $this->request->getJSON(true);
            if (is_array($json)) {
                $input = $json;
            }
        }

        $idProducto = (int) ($input['id_producto'] ?? 0);
        if ($idProducto <= 0) {
            return $this->responderError($isAjax, 'Producto inválido o no especificado.');
        }

        $idempotencyToken = trim((string) ($input['idempotency_token'] ?? ''));
        if ($idempotencyToken !== '') {
            $existente = $this->movimientoModel->where('idempotency_token', $idempotencyToken)->first();
            if ($existente) {
                return $this->responderExito($isAjax, 'Este movimiento ya fue registrado previamente (duplicado evitado).', $existente);
            }
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $producto = $this->productoModel->obtenerPorIdConCategoria($idProducto);
            if (!$producto) {
                throw new InvalidArgumentException('El producto seleccionado no existe.');
            }

            $costoActual = null;
            if (isset($producto['costo_adquisicion']) && $producto['costo_adquisicion'] !== null && $producto['costo_adquisicion'] !== '') {
                $costoActual = (float) $producto['costo_adquisicion'];
            } elseif (isset($producto['ultimo_costo_compra']) && $producto['ultimo_costo_compra'] !== null && $producto['ultimo_costo_compra'] !== '') {
                $costoActual = (float) $producto['ultimo_costo_compra'];
            }

            $datos = $this->calculator->validarDatosMovimiento($input, $costoActual);

            if ($datos['id_cliente'] !== null) {
                $cliente = $this->clienteModel->find($datos['id_cliente']);
                if (!$cliente) {
                    throw new InvalidArgumentException('El cliente beneficiado seleccionado no existe.');
                }
            }

            // Bloquear fila de ubicación para evitar condiciones de carrera en concurrencia
            $filaUbicacion = $db->query(
                'SELECT cantidad FROM t_inventario_ubicaciones WHERE id_producto = ? AND id_ubicacion = ? FOR UPDATE',
                [$idProducto, $datos['id_ubicacion']]
            )->getRowArray();

            $stockUbicacionActual = $filaUbicacion ? (int) $filaUbicacion['cantidad'] : 0;

            $desgloseActual = $this->ubicacionStockModel->obtenerStockDesglosado($idProducto);
            $stockTotalActual = !empty($desgloseActual) ? (int) array_sum($desgloseActual) : (int) ($producto['stock'] ?? 0);

            $calculoStock = $this->calculator->calcularStockMovimiento(
                $datos['tipo_movimiento'],
                $datos['cantidad'],
                $stockUbicacionActual,
                $stockTotalActual
            );

            // 1. Actualizar primero el stock de la ubicación seleccionada
            $this->ubicacionStockModel->guardarStock(
                $idProducto,
                $datos['id_ubicacion'],
                $calculoStock['existencia_posterior']
            );

            // 2. Actualizar el stock total del producto (y costo_adquisicion si aún no tenía)
            $updateProducto = ['stock' => $calculoStock['existencia_total_posterior']];
            if (($producto['costo_adquisicion'] ?? null) === null && $datos['costo_unitario'] > 0) {
                $updateProducto['costo_adquisicion'] = $datos['costo_unitario'];
            }
            $this->productoModel->update($idProducto, $updateProducto);

            // 3. Registrar el movimiento histórico con su costo vigente
            $registro = [
                'id_producto'                => $idProducto,
                'id_ubicacion'               => $datos['id_ubicacion'],
                'id_cliente'                 => $datos['id_cliente'],
                'id_usuario'                 => session()->get('id') ? (int) session()->get('id') : null,
                'tipo_movimiento'            => $datos['tipo_movimiento'],
                'motivo'                     => $datos['motivo'],
                'cantidad'                   => $datos['cantidad'],
                'existencia_anterior'        => $calculoStock['existencia_anterior'],
                'existencia_posterior'       => $calculoStock['existencia_posterior'],
                'existencia_total_anterior'  => $calculoStock['existencia_total_anterior'],
                'existencia_total_posterior' => $calculoStock['existencia_total_posterior'],
                'costo_unitario'             => $datos['costo_unitario'],
                'costo_total'                => $datos['costo_total'],
                'observaciones'              => $datos['observaciones'],
                'fecha_movimiento'           => $datos['fecha_movimiento'],
                'estado'                     => InventarioMovimientoCalculator::ESTADO_ACTIVO,
                'idempotency_token'          => $idempotencyToken !== '' ? $idempotencyToken : null,
            ];

            $this->movimientoModel->insert($registro);
            $idMovimiento = $this->movimientoModel->getInsertID();

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Error de base de datos al guardar el movimiento.');
            }

            $db->transCommit();

            $registro['id'] = $idMovimiento;
            return $this->responderExito(
                $isAjax,
                'Movimiento de inventario registrado correctamente.',
                $registro
            );
        } catch (InvalidArgumentException $e) {
            $db->transRollback();
            return $this->responderError($isAjax, $e->getMessage(), 422);
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'Error al registrar movimiento de inventario: ' . $e->getMessage());
            return $this->responderError($isAjax, 'Ocurrió un error inesperado al registrar el movimiento.', 500);
        }
    }

    /**
     * Cancela un movimiento activo, revierte la afectación de inventario y conserva auditoría.
     */
    public function cancelar($id)
    {
        $isAjax = $this->request->isAJAX() || str_contains($this->request->getHeaderLine('Accept'), 'application/json');
        $motivoCancelacion = trim((string) $this->request->getPost('motivo_cancelacion'));

        if ($motivoCancelacion === '') {
            return $this->responderError($isAjax, 'Debes indicar obligatoriamente el motivo de cancelación.', 422);
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $movimiento = $db->query(
                'SELECT * FROM t_inventario_movimientos WHERE id = ? FOR UPDATE',
                [(int) $id]
            )->getRowArray();

            if (!$movimiento) {
                throw new InvalidArgumentException('El movimiento solicitado no existe.');
            }

            if ($movimiento['estado'] !== InventarioMovimientoCalculator::ESTADO_ACTIVO) {
                throw new InvalidArgumentException('Este movimiento ya se encuentra cancelado.');
            }

            $idProducto = (int) $movimiento['id_producto'];
            $idUbicacion = (int) $movimiento['id_ubicacion'];
            $cantidad = (int) $movimiento['cantidad'];

            $filaUbicacion = $db->query(
                'SELECT cantidad FROM t_inventario_ubicaciones WHERE id_producto = ? AND id_ubicacion = ? FOR UPDATE',
                [$idProducto, $idUbicacion]
            )->getRowArray();

            $stockUbicacionActual = $filaUbicacion ? (int) $filaUbicacion['cantidad'] : 0;

            $desgloseActual = $this->ubicacionStockModel->obtenerStockDesglosado($idProducto);
            $producto = $this->productoModel->find($idProducto);
            $stockTotalActual = !empty($desgloseActual) ? (int) array_sum($desgloseActual) : (int) ($producto['stock'] ?? 0);

            $reversion = $this->calculator->calcularStockReversion(
                $movimiento['tipo_movimiento'],
                $cantidad,
                $stockUbicacionActual,
                $stockTotalActual
            );

            // 1. Revertir ubicación primero
            $this->ubicacionStockModel->guardarStock(
                $idProducto,
                $idUbicacion,
                $reversion['stock_ubicacion_nuevo']
            );

            // 2. Revertir stock global
            $this->productoModel->update($idProducto, [
                'stock' => $reversion['stock_total_nuevo'],
            ]);

            // 3. Marcar movimiento como cancelado (sin eliminar físicamente)
            $this->movimientoModel->update((int) $id, [
                'estado'             => InventarioMovimientoCalculator::ESTADO_CANCELADO,
                'motivo_cancelacion' => $motivoCancelacion,
                'cancelado_por'      => session()->get('id') ? (int) session()->get('id') : null,
                'fecha_cancelacion'  => date('Y-m-d H:i:s'),
            ]);

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Error de base de datos al cancelar el movimiento.');
            }

            $db->transCommit();

            return $this->responderExito(
                $isAjax,
                'Movimiento cancelado y stock revertido correctamente.'
            );
        } catch (InvalidArgumentException $e) {
            $db->transRollback();
            return $this->responderError($isAjax, $e->getMessage(), 422);
        } catch (Throwable $e) {
            $db->transRollback();
            log_message('error', 'Error al cancelar movimiento de inventario: ' . $e->getMessage());
            return $this->responderError($isAjax, 'Ocurrió un error inesperado al cancelar el movimiento.', 500);
        }
    }

    /**
     * Exporta los movimientos filtrados a Excel (.xlsx).
     */
    public function exportar()
    {
        $filtros = $this->extraerFiltros();
        $movimientos = $this->movimientoModel->obtenerParaExportar($filtros);
        $indicadores = $this->movimientoModel->obtenerIndicadoresFiltrados($filtros);

        $rows = [
            [['v' => 'TurixShop - Historial de Movimientos de Inventario', 's' => 1]],
            ['Generado:', date('d/m/Y H:i'), 'Registros:', count($movimientos)],
            [
                'Piezas ingresadas:', (int) $indicadores['total_piezas_ingresadas'],
                'Piezas retiradas:', (int) $indicadores['total_piezas_retiradas'],
                'Costo total salidas:', ['v' => (float) $indicadores['costo_total_salidas'], 's' => 3],
            ],
            [],
            [
                ['v' => 'Fecha', 's' => 2],
                ['v' => 'SKU', 's' => 2],
                ['v' => 'Producto', 's' => 2],
                ['v' => 'Tipo', 's' => 2],
                ['v' => 'Motivo', 's' => 2],
                ['v' => 'Cantidad', 's' => 2],
                ['v' => 'Ubicación', 's' => 2],
                ['v' => 'Exist. Anterior', 's' => 2],
                ['v' => 'Exist. Posterior', 's' => 2],
                ['v' => 'Costo Unitario ($)', 's' => 2],
                ['v' => 'Costo Total ($)', 's' => 2],
                ['v' => 'Cliente Beneficiado', 's' => 2],
                ['v' => 'Observaciones', 's' => 2],
                ['v' => 'Usuario Responsable', 's' => 2],
                ['v' => 'Estado', 's' => 2],
            ],
        ];

        foreach ($movimientos as $m) {
            $estadoTexto = ($m['estado'] === 'cancelado')
                ? 'Cancelado (' . ($m['motivo_cancelacion'] ?? 'Sin motivo') . ')'
                : 'Activo';

            $rows[] = [
                date('d/m/Y', strtotime($m['fecha_movimiento'])),
                (string) ($m['codigo_sku'] ?? ''),
                (string) ($m['nombre_producto'] ?? ''),
                ucfirst((string) $m['tipo_movimiento']),
                (string) $m['motivo'],
                (int) $m['cantidad'],
                (string) ($m['nombre_ubicacion'] ?? ''),
                (int) $m['existencia_anterior'],
                (int) $m['existencia_posterior'],
                ['v' => (float) $m['costo_unitario'], 's' => 3],
                ['v' => (float) $m['costo_total'], 's' => 3],
                (string) ($m['nombre_cliente'] ?: '-'),
                (string) ($m['observaciones'] ?: '-'),
                (string) ($m['nombre_usuario_responsable'] ?: ($m['username_responsable'] ?: 'Sistema')),
                $estadoTexto,
            ];
        }

        $exporter = new XlsxExporter();
        $binary = $exporter->generarBinario(
            'Movimientos',
            $rows,
            [14, 18, 36, 12, 28, 12, 14, 15, 16, 18, 18, 26, 32, 24, 28]
        );

        $filename = 'movimientos_inventario_turixshop_' . date('Ymd_His') . '.xlsx';

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Cache-Control', 'max-age=0')
            ->setBody($binary);
    }

    /**
     * Búsqueda JSON de clientes del catálogo para el selector con buscador.
     */
    public function buscarClientes()
    {
        $q = trim((string) $this->request->getGet('q'));
        $builder = $this->clienteModel->select('idCliente, nombre, cel, tipoCliente')
            ->orderBy('nombre', 'ASC');

        if ($q !== '') {
            $builder->groupStart()
                ->like('nombre', $q)
                ->orLike('cel', $q)
                ->groupEnd();
        }

        $clientes = $builder->findAll(25);

        return $this->response->setJSON([
            'success'  => true,
            'clientes' => $clientes,
        ]);
    }

    private function extraerFiltros(): array
    {
        return [
            'fecha_inicio' => trim((string) $this->request->getVar('fecha_inicio')),
            'fecha_fin'    => trim((string) $this->request->getVar('fecha_fin')),
            'q'            => trim((string) $this->request->getVar('q')),
            'tipo'         => trim((string) $this->request->getVar('tipo')),
            'motivo'       => trim((string) $this->request->getVar('motivo')),
            'id_ubicacion' => trim((string) $this->request->getVar('id_ubicacion')),
            'id_cliente'   => trim((string) $this->request->getVar('id_cliente')),
        ];
    }

    private function responderExito(bool $isAjax, string $mensaje, array $data = [])
    {
        if ($isAjax) {
            return $this->response->setJSON([
                'success' => true,
                'message' => $mensaje,
                'data'    => $data,
            ]);
        }
        return redirect()->back()->with('success', $mensaje);
    }

    private function responderError(bool $isAjax, string $mensaje, int $status = 400)
    {
        if ($isAjax) {
            return $this->response->setStatusCode($status)->setJSON([
                'success' => false,
                'message' => $mensaje,
            ]);
        }
        return redirect()->back()->withInput()->with('error', $mensaje);
    }
}
