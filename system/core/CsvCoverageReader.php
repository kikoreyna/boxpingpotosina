<?php namespace System\Core;

class CsvCoverageReader
{
    const FIELDS = ['postal', 'cobertura', 'dias', 'ciudad', 'colonia', 'municipio', 'estado', 'sucursal', 'plaza'];

    public static function rows($file, array $mapping, $separator, $encoding)
    {
        if( !in_array($separator, [',', ';', "\t"], true) || !in_array($encoding, ['UTF-8', 'Windows-1252'], true) )
            throw new \RuntimeException('Selecciona un separador y codificación válidos.');
        $handle = fopen($file, 'rb');
        if( !$handle )
            throw new \RuntimeException('No se pudo leer el archivo CSV.');

        try {
            $header = fgetcsv($handle, 0, $separator, '"', '');
            if( !$header )
                throw new \RuntimeException('El CSV no contiene encabezados.');
            $header = self::convert($header, $encoding);
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            $header = array_map('trim', $header);
            $indices = [];
            foreach( self::FIELDS as $field )
            {
                $name = $mapping[$field] ?? '';
                if( !is_string($name) )
                    throw new \RuntimeException('La configuración de columnas no es válida.');
                if( $name === '' )
                    continue;
                $matches = array_keys($header, $name, true);
                if( count($matches) !== 1 )
                    throw new \RuntimeException("La columna {$name} no existe o está duplicada en el CSV.");
                $indices[$field] = $matches[0];
            }
            if( !isset($indices['postal']) || (!isset($indices['cobertura']) && !isset($indices['dias'])) )
                throw new \RuntimeException('Selecciona la columna de código postal y al menos cobertura o días.');
            if( count(array_unique(array_values($indices))) !== count($indices) )
                throw new \RuntimeException('Cada dato debe usar una columna diferente.');

            $line = 1;
            $count = 0;
            while( ($row = fgetcsv($handle, 0, $separator, '"', '')) !== false )
            {
                $line++;
                if( $row === [null] )
                    continue;
                if( count($row) !== count($header) )
                    throw new \RuntimeException("El registro {$line} tiene un número de columnas incorrecto.");
                $row = self::convert($row, $encoding);
                $values = array_fill_keys(self::FIELDS, '');
                foreach( $indices as $field => $index )
                    $values[$field] = trim($row[$index]);
                if( !preg_match('/^[0-9]{1,5}$/', $values['postal']) )
                    throw new \RuntimeException("Código postal inválido en el registro {$line}.");
                $values['postal'] = str_pad($values['postal'], 5, '0', STR_PAD_LEFT);
                if( $values['cobertura'] === '' && $values['dias'] === '' )
                    throw new \RuntimeException("El registro {$line} no tiene cobertura ni días de entrega.");
                foreach( $values as $value )
                {
                    if( mb_strlen($value, 'UTF-8') > 255 )
                        throw new \RuntimeException("Un campo del registro {$line} excede 255 caracteres.");
                }
                if( ++$count > 300000 )
                    throw new \RuntimeException('El archivo supera el límite de 300 000 registros.');
                yield [$values['postal'], $values['sucursal'], $values['plaza'], $values['estado'], $values['municipio'], $values['ciudad'], $values['colonia'], $values['cobertura'], $values['dias']];
            }
            if( !feof($handle) )
                throw new \RuntimeException('No se pudo leer el CSV completo.');
            if( !$count )
                throw new \RuntimeException('El CSV no contiene registros de cobertura.');
        }
        finally {
            fclose($handle);
        }
    }

    private static function convert(array $values, $encoding)
    {
        foreach( $values as &$value )
        {
            if( $encoding === 'Windows-1252' )
                $value = mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
            elseif( !mb_check_encoding($value, 'UTF-8') )
                throw new \RuntimeException('El CSV no es UTF-8 válido. Selecciona la codificación correcta.');
        }
        return $values;
    }
}
