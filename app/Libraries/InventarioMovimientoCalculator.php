<?php

namespace App\Libraries;

use InvalidArgumentException;

class InventarioMovimientoCalculator
{
    public const TIPO_ENTRADA = 'entrada';
    public const TIPO_SALIDA  = 'salida';

    public const ESTADO_ACTIVO    = 'activo';
    public const ESTADO_CANCELADO = 'cancelado';

    public const UBICACION_CASA    = 1;
    public const UBICACION_OFICINA = 2;

    public const MOTIVOS_SALIDA = [
        'Obsequio a cliente frecuente',
        'Premio de rifa',
        'Premio de dinámica',
        'Obsequio promocional',
        'Producto dañado',
        'Producto extraviado',
        'Uso interno',
        'Ajuste de inventario',
        'Otro',
    ];

    public const MOTIVOS_ENTRADA = [
        'Devolución al inventario',
        'Ajuste de inventario',
        'Otro',
    ];

    /**
     * Devuelve los motivos válidos según el tipo de movimiento.
     */
    public function obtenerMotivosPorTipo(string $tipo): array
    {
        return match ($tipo) {
            self::TIPO_ENTRADA => self::MOTIVOS_ENTRADA,
            self::TIPO_SALIDA  => self::MOTIVOS_SALIDA,
            default            => [],
        };
    }

    /**
     * Devuelve todos los motivos únicos disponibles (útil para filtros).
     */
    public function obtenerTodosLosMotivos(): array
    {
        return array_values(array_unique(array_merge(self::MOTIVOS_SALIDA, self::MOTIVOS_ENTRADA)));
    }

    /**
     * Valida y normaliza los datos de entrada para registrar un movimiento de inventario.
     *
     * @throws InvalidArgumentException si alguna regla de negocio no se cumple
     */
    public function validarDatosMovimiento(array $input, ?float $costoProductoActual = null): array
    {
        $tipo = strtolower(trim((string) ($input['tipo_movimiento'] ?? '')));
        if (!in_array($tipo, [self::TIPO_ENTRADA, self::TIPO_SALIDA], true)) {
            throw new InvalidArgumentException('El tipo de movimiento debe ser Entrada o Salida.');
        }

        $motivo = trim((string) ($input['motivo'] ?? ''));
        $motivosValidos = $this->obtenerMotivosPorTipo($tipo);
        if (!in_array($motivo, $motivosValidos, true)) {
            throw new InvalidArgumentException('El motivo seleccionado no es válido para este tipo de movimiento.');
        }

        $observaciones = trim((string) ($input['observaciones'] ?? ''));
        if ($motivo === 'Otro' && $observaciones === '') {
            throw new InvalidArgumentException('Las observaciones son obligatorias cuando el motivo es "Otro".');
        }

        $cantidadRaw = $input['cantidad'] ?? null;
        if (!is_numeric($cantidadRaw) || (int) $cantidadRaw != (float) $cantidadRaw || (int) $cantidadRaw <= 0) {
            throw new InvalidArgumentException('La cantidad de piezas debe ser un número entero mayor a cero.');
        }
        $cantidad = (int) $cantidadRaw;

        $idUbicacion = (int) ($input['id_ubicacion'] ?? 0);
        if (!in_array($idUbicacion, [self::UBICACION_CASA, self::UBICACION_OFICINA], true)) {
            throw new InvalidArgumentException('Debes seleccionar una ubicación válida (Casa u Oficina).');
        }

        $costoRaw = $input['costo_unitario'] ?? null;
        if ($costoRaw === null || $costoRaw === '' || !is_numeric($costoRaw)) {
            if ($costoProductoActual === null || $costoProductoActual < 0) {
                throw new InvalidArgumentException('El producto no tiene un costo de adquisición registrado. Debes capturarlo antes de guardar el movimiento.');
            }
            $costoUnitario = round((float) $costoProductoActual, 2);
        } else {
            $costoUnitario = round((float) $costoRaw, 2);
        }

        if ($costoUnitario < 0) {
            throw new InvalidArgumentException('El costo unitario de adquisición no puede ser negativo.');
        }
        if ($costoProductoActual === null && $costoUnitario <= 0) {
            throw new InvalidArgumentException('Debes ingresar un costo de adquisición válido mayor a cero para este producto.');
        }

        $fecha = trim((string) ($input['fecha_movimiento'] ?? ''));
        if ($fecha === '') {
            $fecha = date('Y-m-d');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            throw new InvalidArgumentException('La fecha del movimiento no tiene un formato válido.');
        }

        $idCliente = !empty($input['id_cliente']) ? (int) $input['id_cliente'] : null;

        return [
            'tipo_movimiento'  => $tipo,
            'motivo'           => $motivo,
            'cantidad'         => $cantidad,
            'id_ubicacion'     => $idUbicacion,
            'costo_unitario'   => $costoUnitario,
            'costo_total'      => round($cantidad * $costoUnitario, 2),
            'id_cliente'       => $idCliente,
            'observaciones'    => $observaciones !== '' ? $observaciones : null,
            'fecha_movimiento' => $fecha,
        ];
    }

    /**
     * Calcula las existencias posteriores para un movimiento y valida que no haya salidas mayores al disponible.
     *
     * @throws InvalidArgumentException si se intenta retirar más piezas de las disponibles
     */
    public function calcularStockMovimiento(string $tipo, int $cantidad, int $stockUbicacionActual, int $stockTotalActual): array
    {
        if ($cantidad <= 0) {
            throw new InvalidArgumentException('La cantidad debe ser mayor a cero.');
        }

        if ($tipo === self::TIPO_SALIDA) {
            if ($cantidad > $stockUbicacionActual) {
                throw new InvalidArgumentException(
                    "No hay suficiente existencia en la ubicación seleccionada (disponible: {$stockUbicacionActual}, solicitado: {$cantidad})."
                );
            }
            $stockUbicacionPosterior = $stockUbicacionActual - $cantidad;
            $stockTotalPosterior = max(0, $stockTotalActual - $cantidad);
        } elseif ($tipo === self::TIPO_ENTRADA) {
            $stockUbicacionPosterior = $stockUbicacionActual + $cantidad;
            $stockTotalPosterior = $stockTotalActual + $cantidad;
        } else {
            throw new InvalidArgumentException('Tipo de movimiento inválido.');
        }

        return [
            'existencia_anterior'        => $stockUbicacionActual,
            'existencia_posterior'       => $stockUbicacionPosterior,
            'existencia_total_anterior'  => $stockTotalActual,
            'existencia_total_posterior' => $stockTotalPosterior,
        ];
    }

    /**
     * Calcula las existencias al revertir/cancelar un movimiento, validando que no genere negativos.
     *
     * @throws InvalidArgumentException si la reversión genera existencias negativas
     */
    public function calcularStockReversion(string $tipoOriginal, int $cantidad, int $stockUbicacionActual, int $stockTotalActual): array
    {
        if ($tipoOriginal === self::TIPO_ENTRADA) {
            if ($stockUbicacionActual < $cantidad) {
                throw new InvalidArgumentException(
                    "No es posible cancelar esta entrada porque dejaría la ubicación con existencia negativa (actual: {$stockUbicacionActual}, a revertir: {$cantidad})."
                );
            }
            $stockUbicacionNuevo = $stockUbicacionActual - $cantidad;
            $stockTotalNuevo = max(0, $stockTotalActual - $cantidad);
        } elseif ($tipoOriginal === self::TIPO_SALIDA) {
            $stockUbicacionNuevo = $stockUbicacionActual + $cantidad;
            $stockTotalNuevo = $stockTotalActual + $cantidad;
        } else {
            throw new InvalidArgumentException('Tipo de movimiento original inválido.');
        }

        return [
            'stock_ubicacion_nuevo' => $stockUbicacionNuevo,
            'stock_total_nuevo'     => $stockTotalNuevo,
        ];
    }

    /**
     * Calcula los 7 indicadores del historial a partir de un listado de movimientos (excluyendo cancelados).
     */
    public function calcularIndicadores(array $movimientos): array
    {
        $indicadores = [
            'total_piezas_ingresadas'          => 0,
            'total_piezas_retiradas'           => 0,
            'costo_obsequios_clientes'         => 0.00,
            'costo_premios_rifas_dinamicas'    => 0.00,
            'costo_obsequios_promocionales'    => 0.00,
            'costo_danados_extraviados'        => 0.00,
            'costo_total_salidas'              => 0.00,
        ];

        foreach ($movimientos as $mov) {
            if (($mov['estado'] ?? self::ESTADO_ACTIVO) !== self::ESTADO_ACTIVO) {
                continue;
            }

            $tipo = $mov['tipo_movimiento'] ?? '';
            $motivo = $mov['motivo'] ?? '';
            $cantidad = (int) ($mov['cantidad'] ?? 0);
            $costoTotal = (float) ($mov['costo_total'] ?? 0.0);

            if ($tipo === self::TIPO_ENTRADA) {
                $indicadores['total_piezas_ingresadas'] += $cantidad;
                continue;
            }

            if ($tipo === self::TIPO_SALIDA) {
                $indicadores['total_piezas_retiradas'] += $cantidad;
                $indicadores['costo_total_salidas'] += $costoTotal;

                if ($motivo === 'Obsequio a cliente frecuente') {
                    $indicadores['costo_obsequios_clientes'] += $costoTotal;
                } elseif ($motivo === 'Premio de rifa' || $motivo === 'Premio de dinámica') {
                    $indicadores['costo_premios_rifas_dinamicas'] += $costoTotal;
                } elseif ($motivo === 'Obsequio promocional') {
                    $indicadores['costo_obsequios_promocionales'] += $costoTotal;
                } elseif ($motivo === 'Producto dañado' || $motivo === 'Producto extraviado') {
                    $indicadores['costo_danados_extraviados'] += $costoTotal;
                }
            }
        }

        foreach ([
            'costo_obsequios_clientes',
            'costo_premios_rifas_dinamicas',
            'costo_obsequios_promocionales',
            'costo_danados_extraviados',
            'costo_total_salidas',
        ] as $key) {
            $indicadores[$key] = round($indicadores[$key], 2);
        }

        return $indicadores;
    }
}
