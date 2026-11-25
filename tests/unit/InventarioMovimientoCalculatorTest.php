<?php

use App\Libraries\InventarioMovimientoCalculator;
use App\Libraries\XlsxExporter;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class InventarioMovimientoCalculatorTest extends TestCase
{
    private InventarioMovimientoCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new InventarioMovimientoCalculator();
    }

    public function testSalidaObsequioClienteFrecuenteYPremioRifa(): void
    {
        $obsequio = $this->calculator->validarDatosMovimiento([
            'tipo_movimiento'  => 'salida',
            'motivo'           => 'Obsequio a cliente frecuente',
            'cantidad'         => 2,
            'id_ubicacion'     => InventarioMovimientoCalculator::UBICACION_OFICINA,
            'costo_unitario'   => 45.50,
            'id_cliente'       => 12,
            'observaciones'    => 'Cliente VIP',
            'fecha_movimiento' => '2026-11-24',
        ], 45.50);

        $this->assertSame('salida', $obsequio['tipo_movimiento']);
        $this->assertSame('Obsequio a cliente frecuente', $obsequio['motivo']);
        $this->assertSame(91.00, $obsequio['costo_total']);
        $this->assertSame(12, $obsequio['id_cliente']);

        $stockObsequio = $this->calculator->calcularStockMovimiento('salida', 2, 5, 8);
        $this->assertSame(5, $stockObsequio['existencia_anterior']);
        $this->assertSame(3, $stockObsequio['existencia_posterior']);
        $this->assertSame(8, $stockObsequio['existencia_total_anterior']);
        $this->assertSame(6, $stockObsequio['existencia_total_posterior']);

        $rifa = $this->calculator->validarDatosMovimiento([
            'tipo_movimiento'  => 'salida',
            'motivo'           => 'Premio de rifa',
            'cantidad'         => 1,
            'id_ubicacion'     => InventarioMovimientoCalculator::UBICACION_CASA,
            'costo_unitario'   => 120.00,
            'id_cliente'       => 25,
            'fecha_movimiento' => '2026-11-24',
        ], 120.00);

        $this->assertSame('Premio de rifa', $rifa['motivo']);
        $this->assertSame(120.00, $rifa['costo_total']);
    }

    public function testEntradaPorAjusteDeInventario(): void
    {
        $entrada = $this->calculator->validarDatosMovimiento([
            'tipo_movimiento'  => 'entrada',
            'motivo'           => 'Ajuste de inventario',
            'cantidad'         => 4,
            'id_ubicacion'     => InventarioMovimientoCalculator::UBICACION_CASA,
            'costo_unitario'   => 30.00,
            'fecha_movimiento' => '2026-11-24',
        ], 30.00);

        $this->assertSame('entrada', $entrada['tipo_movimiento']);
        $this->assertSame(120.00, $entrada['costo_total']);

        $stock = $this->calculator->calcularStockMovimiento('entrada', 4, 1, 6);
        $this->assertSame(1, $stock['existencia_anterior']);
        $this->assertSame(5, $stock['existencia_posterior']);
        $this->assertSame(6, $stock['existencia_total_anterior']);
        $this->assertSame(10, $stock['existencia_total_posterior']);
    }

    public function testNoPermiteRetirarMasPiezasDeLasDisponibles(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No hay suficiente existencia');
        $this->calculator->calcularStockMovimiento('salida', 5, 3, 10);
    }

    public function testNoPermiteCantidadesCeroONegativas(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator->validarDatosMovimiento([
            'tipo_movimiento' => 'salida',
            'motivo'          => 'Uso interno',
            'cantidad'        => 0,
            'id_ubicacion'    => 1,
            'costo_unitario'  => 25.00,
        ], 25.00);
    }

    public function testMotivoOtroExigeObservaciones(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('observaciones son obligatorias');
        $this->calculator->validarDatosMovimiento([
            'tipo_movimiento' => 'entrada',
            'motivo'          => 'Otro',
            'cantidad'        => 1,
            'id_ubicacion'    => 2,
            'costo_unitario'  => 20.00,
            'observaciones'   => '   ',
        ], 20.00);
    }

    public function testSolicitaCostoSiProductoNoTieneRegistrado(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('costo de adquisición');
        $this->calculator->validarDatosMovimiento([
            'tipo_movimiento' => 'salida',
            'motivo'          => 'Uso interno',
            'cantidad'        => 1,
            'id_ubicacion'    => 2,
            'costo_unitario'  => '',
        ], null);
    }

    public function testReversionDeMovimientosYValidacionDeNegativos(): void
    {
        // Revertir una salida de 3 piezas en ubicación con 2 disponibles -> pasa a 5
        $revSalida = $this->calculator->calcularStockReversion('salida', 3, 2, 7);
        $this->assertSame(5, $revSalida['stock_ubicacion_nuevo']);
        $this->assertSame(10, $revSalida['stock_total_nuevo']);

        // Revertir una entrada de 4 piezas en ubicación con 3 disponibles -> debe fallar
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('existencia negativa');
        $this->calculator->calcularStockReversion('entrada', 4, 3, 8);
    }

    public function testIndicadoresExcluyenCancelados(): void
    {
        $movimientos = [
            ['estado' => 'activo', 'tipo_movimiento' => 'entrada', 'motivo' => 'Ajuste de inventario', 'cantidad' => 5, 'costo_total' => 250.00],
            ['estado' => 'activo', 'tipo_movimiento' => 'salida', 'motivo' => 'Obsequio a cliente frecuente', 'cantidad' => 2, 'costo_total' => 100.00],
            ['estado' => 'activo', 'tipo_movimiento' => 'salida', 'motivo' => 'Premio de rifa', 'cantidad' => 1, 'costo_total' => 80.00],
            ['estado' => 'activo', 'tipo_movimiento' => 'salida', 'motivo' => 'Premio de dinámica', 'cantidad' => 1, 'costo_total' => 40.00],
            ['estado' => 'activo', 'tipo_movimiento' => 'salida', 'motivo' => 'Obsequio promocional', 'cantidad' => 3, 'costo_total' => 60.00],
            ['estado' => 'activo', 'tipo_movimiento' => 'salida', 'motivo' => 'Producto dañado', 'cantidad' => 1, 'costo_total' => 50.00],
            ['estado' => 'activo', 'tipo_movimiento' => 'salida', 'motivo' => 'Producto extraviado', 'cantidad' => 1, 'costo_total' => 30.00],
            // Cancelado: no debe sumar
            ['estado' => 'cancelado', 'tipo_movimiento' => 'salida', 'motivo' => 'Obsequio a cliente frecuente', 'cantidad' => 10, 'costo_total' => 999.00],
        ];

        $ind = $this->calculator->calcularIndicadores($movimientos);

        $this->assertSame(5, $ind['total_piezas_ingresadas']);
        $this->assertSame(9, $ind['total_piezas_retiradas']);
        $this->assertSame(100.00, $ind['costo_obsequios_clientes']);
        $this->assertSame(120.00, $ind['costo_premios_rifas_dinamicas']);
        $this->assertSame(60.00, $ind['costo_obsequios_promocionales']);
        $this->assertSame(80.00, $ind['costo_danados_extraviados']);
        $this->assertSame(360.00, $ind['costo_total_salidas']);
    }

    public function testExportacionExcelGeneraBinarioValido(): void
    {
        $exporter = new XlsxExporter();
        $bin = $exporter->generarBinario('Movimientos', [
            ['Fecha', 'Producto', 'Tipo', 'Cantidad', 'Costo Total'],
            ['24/11/2026', 'Taza Snoopy', 'Salida', 1, ['v' => 85.00, 's' => 3]],
        ]);

        $this->assertNotEmpty($bin);
        // XLSX es un archivo ZIP (firma PK)
        $this->assertSame('PK', substr($bin, 0, 2));
    }
}
