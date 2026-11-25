<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\RawSql;

class CreateInventarioMovimientosTable extends Migration
{
    public function up()
    {
        /** @var \CodeIgniter\Database\BaseConnection $db */
        $db = $this->db;

        // 1. Agregar costo_adquisicion a t_inventario si no existe
        if (!$db->fieldExists('costo_adquisicion', 't_inventario')) {
            $this->forge->addColumn('t_inventario', [
                'costo_adquisicion' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '12,2',
                    'null'       => true,
                    'default'    => null,
                    'after'      => 'precio',
                ],
            ]);
        }

        // 2. Crear tabla t_inventario_movimientos
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'id_producto' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'id_ubicacion' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'id_cliente' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
                'default'    => null,
            ],
            'id_usuario' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
                'default'    => null,
            ],
            'tipo_movimiento' => [
                'type'       => 'VARCHAR',
                'constraint' => '20',
            ],
            'motivo' => [
                'type'       => 'VARCHAR',
                'constraint' => '100',
            ],
            'cantidad' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'existencia_anterior' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'existencia_posterior' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'existencia_total_anterior' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'existencia_total_posterior' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'costo_unitario' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0.00,
            ],
            'costo_total' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => 0.00,
            ],
            'observaciones' => [
                'type'    => 'TEXT',
                'null'    => true,
                'default' => null,
            ],
            'fecha_movimiento' => [
                'type' => 'DATE',
            ],
            'estado' => [
                'type'       => 'VARCHAR',
                'constraint' => '20',
                'default'    => 'activo',
            ],
            'motivo_cancelacion' => [
                'type'    => 'TEXT',
                'null'    => true,
                'default' => null,
            ],
            'cancelado_por' => [
                'type'       => 'INT',
                'constraint' => 11,
                'null'       => true,
                'default'    => null,
            ],
            'fecha_cancelacion' => [
                'type'    => 'DATETIME',
                'null'    => true,
                'default' => null,
            ],
            'idempotency_token' => [
                'type'       => 'VARCHAR',
                'constraint' => '64',
                'null'       => true,
                'default'    => null,
            ],
            'creado_en' => [
                'type'    => 'TIMESTAMP',
                'default' => new RawSql('CURRENT_TIMESTAMP'),
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('id_producto', false, false, 'idx_mov_producto');
        $this->forge->addKey('id_ubicacion', false, false, 'idx_mov_ubicacion');
        $this->forge->addKey('id_cliente', false, false, 'idx_mov_cliente');
        $this->forge->addKey('id_usuario', false, false, 'idx_mov_usuario');
        $this->forge->addKey('fecha_movimiento', false, false, 'idx_mov_fecha');
        $this->forge->addKey('tipo_movimiento', false, false, 'idx_mov_tipo');
        $this->forge->addKey('motivo', false, false, 'idx_mov_motivo');
        $this->forge->addKey('estado', false, false, 'idx_mov_estado');
        $this->forge->addUniqueKey('idempotency_token', 'uq_mov_idempotency');

        $this->forge->addForeignKey('id_producto', 't_inventario', 'id', 'RESTRICT', 'CASCADE', 'fk_mov_producto');
        $this->forge->addForeignKey('id_ubicacion', 't_ubicaciones', 'id', 'RESTRICT', 'CASCADE', 'fk_mov_ubicacion');

        $this->forge->createTable('t_inventario_movimientos', true);
    }

    public function down()
    {
        $this->forge->dropTable('t_inventario_movimientos', true);

        /** @var \CodeIgniter\Database\BaseConnection $db */
        $db = $this->db;
        if ($db->fieldExists('costo_adquisicion', 't_inventario')) {
            $this->forge->dropColumn('t_inventario', 'costo_adquisicion');
        }
    }
}
