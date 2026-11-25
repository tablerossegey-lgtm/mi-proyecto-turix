<?php

namespace App\Models;

use CodeIgniter\Model;

class InventarioMovimientoModel extends Model
{
    protected $table            = 't_inventario_movimientos';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'id_producto',
        'id_ubicacion',
        'id_cliente',
        'id_usuario',
        'tipo_movimiento',
        'motivo',
        'cantidad',
        'existencia_anterior',
        'existencia_posterior',
        'existencia_total_anterior',
        'existencia_total_posterior',
        'costo_unitario',
        'costo_total',
        'observaciones',
        'fecha_movimiento',
        'estado',
        'motivo_cancelacion',
        'cancelado_por',
        'fecha_cancelacion',
        'idempotency_token',
    ];
    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    /**
     * Construye el query base con joins de producto, categoría, ubicación, cliente y usuarios.
     */
    public function construirConsultaFiltrada(array $filtros = [])
    {
        $builder = $this->select('t_inventario_movimientos.*,
                p.codigo_sku,
                p.descripcion AS nombre_producto,
                p.foto AS foto_producto,
                cat.nombre AS nombre_categoria,
                u.nombre AS nombre_ubicacion,
                c.nombre AS nombre_cliente,
                c.cel AS cel_cliente,
                usr.nombre_completo AS nombre_usuario_responsable,
                usr.nombre_usuario AS username_responsable,
                usr_canc.nombre_completo AS nombre_usuario_cancela')
            ->join('t_inventario p', 'p.id = t_inventario_movimientos.id_producto', 'left')
            ->join('t_categorias cat', 'cat.idCategoria = p.id_categoria', 'left')
            ->join('t_ubicaciones u', 'u.id = t_inventario_movimientos.id_ubicacion', 'left')
            ->join('t_clientes c', 'c.idCliente = t_inventario_movimientos.id_cliente', 'left')
            ->join('t_usuarios usr', 'usr.id = t_inventario_movimientos.id_usuario', 'left')
            ->join('t_usuarios usr_canc', 'usr_canc.id = t_inventario_movimientos.cancelado_por', 'left');

        $this->aplicarFiltros($builder, $filtros);

        $builder->orderBy('t_inventario_movimientos.fecha_movimiento', 'DESC')
                ->orderBy('t_inventario_movimientos.id', 'DESC');

        return $builder;
    }

    /**
     * Calcula los indicadores agregados directamente en base de datos respetando los filtros activos
     * y excluyendo siempre los movimientos cancelados.
     */
    public function obtenerIndicadoresFiltrados(array $filtros = []): array
    {
        $db = $this->db;
        $builder = $db->table('t_inventario_movimientos')
            ->select("
                COALESCE(SUM(CASE WHEN t_inventario_movimientos.estado = 'activo' AND t_inventario_movimientos.tipo_movimiento = 'entrada' THEN t_inventario_movimientos.cantidad ELSE 0 END), 0) AS total_piezas_ingresadas,
                COALESCE(SUM(CASE WHEN t_inventario_movimientos.estado = 'activo' AND t_inventario_movimientos.tipo_movimiento = 'salida' THEN t_inventario_movimientos.cantidad ELSE 0 END), 0) AS total_piezas_retiradas,
                COALESCE(SUM(CASE WHEN t_inventario_movimientos.estado = 'activo' AND t_inventario_movimientos.tipo_movimiento = 'salida' AND t_inventario_movimientos.motivo = 'Obsequio a cliente frecuente' THEN t_inventario_movimientos.costo_total ELSE 0 END), 0) AS costo_obsequios_clientes,
                COALESCE(SUM(CASE WHEN t_inventario_movimientos.estado = 'activo' AND t_inventario_movimientos.tipo_movimiento = 'salida' AND t_inventario_movimientos.motivo IN ('Premio de rifa', 'Premio de dinámica') THEN t_inventario_movimientos.costo_total ELSE 0 END), 0) AS costo_premios_rifas_dinamicas,
                COALESCE(SUM(CASE WHEN t_inventario_movimientos.estado = 'activo' AND t_inventario_movimientos.tipo_movimiento = 'salida' AND t_inventario_movimientos.motivo = 'Obsequio promocional' THEN t_inventario_movimientos.costo_total ELSE 0 END), 0) AS costo_obsequios_promocionales,
                COALESCE(SUM(CASE WHEN t_inventario_movimientos.estado = 'activo' AND t_inventario_movimientos.tipo_movimiento = 'salida' AND t_inventario_movimientos.motivo IN ('Producto dañado', 'Producto extraviado') THEN t_inventario_movimientos.costo_total ELSE 0 END), 0) AS costo_danados_extraviados,
                COALESCE(SUM(CASE WHEN t_inventario_movimientos.estado = 'activo' AND t_inventario_movimientos.tipo_movimiento = 'salida' THEN t_inventario_movimientos.costo_total ELSE 0 END), 0) AS costo_total_salidas
            ", false)
            ->join('t_inventario p', 'p.id = t_inventario_movimientos.id_producto', 'left')
            ->join('t_clientes c', 'c.idCliente = t_inventario_movimientos.id_cliente', 'left');

        $this->aplicarFiltros($builder, $filtros);

        $row = $builder->get()->getRowArray() ?: [];

        return [
            'total_piezas_ingresadas'       => (int) ($row['total_piezas_ingresadas'] ?? 0),
            'total_piezas_retiradas'        => (int) ($row['total_piezas_retiradas'] ?? 0),
            'costo_obsequios_clientes'      => round((float) ($row['costo_obsequios_clientes'] ?? 0), 2),
            'costo_premios_rifas_dinamicas' => round((float) ($row['costo_premios_rifas_dinamicas'] ?? 0), 2),
            'costo_obsequios_promocionales' => round((float) ($row['costo_obsequios_promocionales'] ?? 0), 2),
            'costo_danados_extraviados'     => round((float) ($row['costo_danados_extraviados'] ?? 0), 2),
            'costo_total_salidas'           => round((float) ($row['costo_total_salidas'] ?? 0), 2),
        ];
    }

    /**
     * Obtiene todos los registros filtrados (sin paginar) para exportación a Excel.
     */
    public function obtenerParaExportar(array $filtros = []): array
    {
        return $this->construirConsultaFiltrada($filtros)->findAll();
    }

    private function aplicarFiltros($builder, array $filtros): void
    {
        if (!empty($filtros['fecha_inicio'])) {
            $builder->where('t_inventario_movimientos.fecha_movimiento >=', $filtros['fecha_inicio']);
        }
        if (!empty($filtros['fecha_fin'])) {
            $builder->where('t_inventario_movimientos.fecha_movimiento <=', $filtros['fecha_fin']);
        }
        if (!empty($filtros['tipo'])) {
            $builder->where('t_inventario_movimientos.tipo_movimiento', $filtros['tipo']);
        }
        if (!empty($filtros['motivo'])) {
            $builder->where('t_inventario_movimientos.motivo', $filtros['motivo']);
        }
        if (!empty($filtros['id_ubicacion'])) {
            $builder->where('t_inventario_movimientos.id_ubicacion', (int) $filtros['id_ubicacion']);
        }
        if (!empty($filtros['id_cliente'])) {
            $builder->where('t_inventario_movimientos.id_cliente', (int) $filtros['id_cliente']);
        }
        if (!empty($filtros['q'])) {
            $q = trim((string) $filtros['q']);
            $builder->groupStart()
                ->like('p.descripcion', $q)
                ->orLike('p.codigo_sku', $q)
                ->orLike('t_inventario_movimientos.observaciones', $q)
                ->orLike('c.nombre', $q)
                ->groupEnd();
        }
    }
}
