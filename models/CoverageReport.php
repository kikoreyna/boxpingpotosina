<?php namespace Models;

use System\Core\Model;

class CoverageReport extends Model
{
    public function clients()
    {
        return $this->pdo->query('SELECT id, nombre, alias FROM clientes ORDER BY nombre, id')->fetchAll(\PDO::FETCH_OBJ);
    }

    public function consolidations()
    {
        return $this->pdo->query('SELECT c.id, c.numero, cl.nombre AS cliente FROM consolidados c LEFT JOIN clientes cl ON cl.id = c.cliente_id ORDER BY c.id DESC')->fetchAll(\PDO::FETCH_OBJ);
    }

    public function mexWarehouseEntries($depotId, $from, $to, $clientId = null)
    {
        if( !is_int($depotId) || $depotId < 1 )
            throw new \InvalidArgumentException('Selecciona una bodega MEX válida.');
        if( $clientId !== null && (!is_int($clientId) || $clientId < 1) )
            throw new \InvalidArgumentException('Selecciona un cliente válido.');
        if( $error = self::dateRangeError($from, $to) )
            throw new \InvalidArgumentException($error);

        $clientFilter = '';
        $values = [$depotId];
        if( $clientId !== null )
        {
            $clientFilter = ' AND (e.cliente_id = ? OR c.cliente_id = ?)';
            $values[] = $clientId;
            $values[] = $clientId;
        }
        $values[] = $from.' 00:00:00';
        $values[] = $to.' 23:59:59';
        $stmt = $this->pdo->prepare(
            "SELECT e.numero AS entrada, e.recibido_at AS fecha_entrada,
                    b.nombre AS bodega, c.numero AS consolidado, COALESCE(cl.nombre, cc.nombre) AS cliente
             FROM entradas e
             INNER JOIN bodegas_mex b ON b.id = e.bodega_mex_id AND b.deleted_at IS NULL
             LEFT JOIN consolidados c ON c.id = e.consolidado_id
             LEFT JOIN clientes cl ON cl.id = e.cliente_id
             LEFT JOIN clientes cc ON cc.id = c.cliente_id
             WHERE e.bodega_mex_id = ? AND e.en_bodega_mex_by IS NOT NULL
                   {$clientFilter} AND e.recibido_at >= ? AND e.recibido_at <= ?
             ORDER BY e.recibido_at, e.id"
        );
        $stmt->execute($values);
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }

    public function filterName($type, $id)
    {
        $table = $type === 'cliente' ? 'clientes' : 'consolidados';
        $column = $type === 'cliente' ? 'nombre' : 'numero';
        $stmt = $this->pdo->prepare("SELECT {$column} FROM {$table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetchColumn();
    }

    public static function dateRangeError($from, $to)
    {
        foreach( [$from, $to] as $date )
        {
            if( !is_string($date) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $date)
                || (int) substr($date, 0, 4) < 1000 )
                return 'Selecciona fechas de entrada válidas para el reporte.';
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if( !$parsed || $parsed->format('Y-m-d') !== $date )
                return 'Selecciona fechas de entrada válidas para el reporte.';
        }
        return $from > $to ? 'La fecha inicial no puede ser posterior a la fecha final.' : '';
    }

    public function entries($type, $id, $paquetexpressOnly = false, $from = null, $to = null)
    {
        $column = $type === 'cliente' ? 'e.cliente_id' : 'e.consolidado_id';
        $transport = $paquetexpressOnly ? " AND UPPER(TRIM(t.nombre)) = 'PAQUETEXPRESS'" : '';
        $dates = '';
        $values = [$id];
        if( $type === 'cliente' )
        {
            $error = self::dateRangeError($from, $to);
            if( $error )
                throw new \InvalidArgumentException($error);
            $dates = ' AND e.created_at >= ? AND e.created_at <= ?';
            $values[] = $from.' 00:00:00';
            $values[] = $to.' 23:59:59';
        }
        $stmt = $this->pdo->prepare(
            "SELECT e.numero AS entrada, e.id AS entrada_id, cs.numero AS consolidado,
                    cl.nombre AS cliente, d.postal AS destinatario_postal,
                    s.rastreo, s.cobertura, s.direccion, s.postal, s.ciudad, s.estado, s.pais,
                    t.nombre AS transportadora, a.nombre AS aliado, a.direccion AS aliado_direccion,
                    a.postal AS aliado_postal, a.ciudad AS aliado_ciudad, a.estado AS aliado_estado, a.pais AS aliado_pais
             FROM entradas e
             LEFT JOIN consolidados cs ON cs.id = e.consolidado_id
             LEFT JOIN clientes cl ON cl.id = e.cliente_id
             LEFT JOIN entrada_destinatario d ON d.id = (SELECT MAX(d2.id) FROM entrada_destinatario d2 WHERE d2.entrada_id = e.id)
             LEFT JOIN salidas s ON s.entrada_id = e.id
             LEFT JOIN transportadoras t ON t.id = s.transportadora_id
             LEFT JOIN aliados_domicilio a ON a.id = s.aliado_domicilio_id
             WHERE {$column} = ? {$transport} {$dates}
             ORDER BY e.id, s.id"
        );
        $stmt->execute($values);
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }

    private function measureDateFilter($type, $id, $from, $to, $optionalConsolidatedDates)
    {
        if( !in_array($type, ['cliente', 'consolidado'], true) )
            throw new \InvalidArgumentException('El tipo de filtro no es válido.');
        $values = [$id];
        $dates = '';
        if( !$optionalConsolidatedDates || $type === 'cliente' || $from !== '' || $to !== '' )
        {
            if( $error = self::dateRangeError($from, $to) )
                throw new \InvalidArgumentException($error);
            $dates = ' AND e.created_at >= ? AND e.created_at <= ?';
            $values[] = $from.' 00:00:00';
            $values[] = $to.' 23:59:59';
        }
        return [$dates, $values];
    }

    public function measures($type, $id, $from, $to, $optionalConsolidatedDates = false)
    {
        [$dates, $values] = $this->measureDateFilter($type, $id, $from, $to, $optionalConsolidatedDates);
        $column = $type === 'cliente' ? 'e.cliente_id' : 'e.consolidado_id';
        $stmt = $this->pdo->prepare(
            "SELECT e.id AS entrada_id, e.numero AS entrada, e.created_at AS fecha_entrada,
                    c.numero AS consolidado, cl.nombre AS cliente,
                    m.etapa, m.peso, m.medida_peso, m.ancho, m.altura, m.profundidad, m.medida_volumen
             FROM entradas e
             LEFT JOIN consolidados c ON c.id = e.consolidado_id
             LEFT JOIN clientes cl ON cl.id = e.cliente_id
             LEFT JOIN entrada_medidas m ON m.entrada_id = e.id
             WHERE {$column} = ? {$dates}
             ORDER BY e.id, m.id"
        );
        $stmt->execute($values);
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }

    public function complementaryEntries($type, $id, $from, $to)
    {
        [$dates, $values] = $this->measureDateFilter($type, $id, $from, $to, true);
        $column = $type === 'cliente' ? 'e.cliente_id' : 'e.consolidado_id';
        $stmt = $this->pdo->prepare(
            "SELECT e.id AS entrada_id, e.numero AS entrada, e.created_at AS fecha_entrada,
                    c.numero AS consolidado, cl.nombre AS cliente,
                    d.id AS destinatario_id, d.nombre AS destinatario_nombre, d.telefono AS destinatario_telefono,
                    d.direccion AS destinatario_direccion, d.postal AS destinatario_postal,
                    d.referencias AS destinatario_referencias, d.ciudad AS destinatario_ciudad,
                    d.estado AS destinatario_estado, d.pais AS destinatario_pais, d.verificacion_at,
                    s.id AS salida_id, s.rastreo, s.cobertura, s.direccion, s.postal, s.ciudad, s.estado, s.pais,
                    t.nombre AS transportadora, a.nombre AS aliado, a.direccion AS aliado_direccion,
                    a.postal AS aliado_postal, a.ciudad AS aliado_ciudad, a.estado AS aliado_estado, a.pais AS aliado_pais
             FROM entradas e
             LEFT JOIN consolidados c ON c.id = e.consolidado_id
             LEFT JOIN clientes cl ON cl.id = e.cliente_id
             LEFT JOIN entrada_destinatario d ON d.id = (SELECT MAX(d2.id) FROM entrada_destinatario d2 WHERE d2.entrada_id = e.id)
             LEFT JOIN salidas s ON s.entrada_id = e.id
             LEFT JOIN transportadoras t ON t.id = s.transportadora_id
             LEFT JOIN aliados_domicilio a ON a.id = s.aliado_domicilio_id
             WHERE {$column} = ? {$dates}
             ORDER BY e.id, s.id"
        );
        $stmt->execute($values);
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }

    public function observations($type, $id, $from = '', $to = '')
    {
        if( !in_array($type, ['cliente', 'consolidado'], true) )
            throw new \InvalidArgumentException('El tipo de filtro no es válido.');
        $column = $type === 'cliente' ? 'e.cliente_id' : 'e.consolidado_id';
        $dates = '';
        $values = [$id];
        if( $from !== '' || $to !== '' )
        {
            if( $error = self::dateRangeError($from, $to) )
                throw new \InvalidArgumentException($error);
            $dates = ' AND e.created_at >= ? AND e.created_at <= ?';
            $values[] = $from.' 00:00:00';
            $values[] = $to.' 23:59:59';
        }
        $stmt = $this->pdo->prepare(
            "SELECT e.id AS entrada_id, e.numero AS entrada, e.created_at AS fecha_entrada,
                    c.numero AS consolidado, cl.nombre AS cliente, e.observaciones
             FROM entradas e
             LEFT JOIN consolidados c ON c.id = e.consolidado_id
             LEFT JOIN clientes cl ON cl.id = e.cliente_id
             WHERE {$column} = ? {$dates}
             ORDER BY e.id"
        );
        $stmt->execute($values);
        return $stmt->fetchAll(\PDO::FETCH_OBJ);
    }

    public function paquetexpressLoads()
    {
        return $this->pdo->query(
            "SELECT t.nombre, l.cargado_at, l.tipo_carga FROM transportadoras t
             INNER JOIN transportadora_coberturas_cargas l ON l.transportadora_id = t.id
             WHERE UPPER(TRIM(t.nombre)) = 'PAQUETEXPRESS' ORDER BY t.id"
        )->fetchAll(\PDO::FETCH_OBJ);
    }

    public function coverageByPostals(array $postals)
    {
        $result = [];
        foreach( array_chunk(array_values(array_unique($postals)), 500) as $chunk )
        {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $stmt = $this->pdo->prepare(
                "SELECT c.postal, c.cobertura FROM transportadora_coberturas c
                 INNER JOIN transportadoras t ON t.id = c.transportadora_id
                 WHERE UPPER(TRIM(t.nombre)) = 'PAQUETEXPRESS' AND c.postal IN ({$placeholders})
                 GROUP BY c.postal, c.cobertura ORDER BY c.postal, c.cobertura"
            );
            $stmt->execute($chunk);
            foreach( $stmt->fetchAll(\PDO::FETCH_OBJ) as $row )
                $result[$row->postal][] = $row->cobertura === '' ? 'No especificada' : $row->cobertura;
        }
        return $result;
    }

    public static function postal($value)
    {
        $value = trim((string) $value);
        return preg_match('/^[0-9]{1,5}$/', $value) ? str_pad($value, 5, '0', STR_PAD_LEFT) : null;
    }

    public static function zone($postal, array $coverage)
    {
        $postal = self::postal($postal);
        if( $postal === null )
            return ['text' => 'CP inválido o ausente', 'plus' => false, 'unknown' => true];
        if( !isset($coverage[$postal]) )
            return ['text' => 'Sin información', 'plus' => false, 'unknown' => true];
        $values = $coverage[$postal];
        $plus = count(array_intersect($values, ['ZONA PLUS', 'ZONA PLUS ESPECIAL'])) > 0;
        $text = implode(', ', $values);
        if( count($values) > 1 )
            $text .= ' (cobertura variable; verificar colonia)';
        return ['text' => $text, 'plus' => $plus, 'unknown' => in_array('No especificada', $values, true)];
    }

    public static function address(array $parts)
    {
        return implode(', ', array_filter(array_map(function($value) {
            return trim((string) $value);
        }, $parts), 'strlen'));
    }
}
