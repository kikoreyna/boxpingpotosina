<?php namespace System\Core;

class PaquetexpressCoverageReader
{
    public static function rows($file)
    {
        if( !class_exists('\ZipArchive') || !class_exists('\XMLReader') || !class_exists('\DOMDocument') || !function_exists('mb_strlen') )
            throw new \RuntimeException('Se requieren las extensiones ZIP, XMLReader, DOM y mbstring de PHP.');

        $zip = new \ZipArchive;
        if( $zip->open($file) !== true )
            throw new \RuntimeException('No se pudo abrir el archivo Excel.');

        $previousErrors = libxml_use_internal_errors(true);
        libxml_clear_errors();
        try {
            foreach( ['xl/workbook.xml', 'xl/_rels/workbook.xml.rels'] as $entry )
            {
                $stat = $zip->statName($entry);
                if( !$stat || $stat['size'] > 1024 * 1024 )
                    throw new \RuntimeException('El libro Excel es inválido o excede el tamaño permitido.');
            }
            $workbook = $zip->getFromName('xl/workbook.xml');
            $relationships = $zip->getFromName('xl/_rels/workbook.xml.rels');
            if( $workbook === false || $relationships === false )
                throw new \RuntimeException('El archivo no contiene un libro Excel válido.');

            $document = new \DOMDocument;
            if( !$document->loadXML($workbook, LIBXML_NONET) )
                throw new \RuntimeException('No se pudo leer el libro Excel.');
            $sheetId = null;
            foreach( $document->getElementsByTagNameNS('*', 'sheet') as $sheet )
            {
                if( trim($sheet->getAttribute('name')) === 'COBERTURA COMERCIAL' )
                    $sheetId = $sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
            }
            if( !$sheetId )
                throw new \RuntimeException('No se encontró la hoja COBERTURA COMERCIAL.');

            $document = new \DOMDocument;
            if( !$document->loadXML($relationships, LIBXML_NONET) )
                throw new \RuntimeException('No se pudieron leer las hojas del Excel.');
            $sheetPath = null;
            foreach( $document->getElementsByTagNameNS('*', 'Relationship') as $relationship )
            {
                if( $relationship->getAttribute('Id') === $sheetId )
                    $sheetPath = ltrim($relationship->getAttribute('Target'), '/');
            }
            if( $sheetPath && strpos($sheetPath, 'xl/') !== 0 )
                $sheetPath = 'xl/'.$sheetPath;
            if( !$sheetPath || !preg_match('~^xl/worksheets/sheet[0-9]+\.xml$~', $sheetPath) )
                throw new \RuntimeException('La hoja de cobertura no es válida.');

            foreach( [$sheetPath => 150 * 1024 * 1024, 'xl/sharedStrings.xml' => 40 * 1024 * 1024] as $entry => $limit )
            {
                $stat = $zip->statName($entry);
                if( $stat && $stat['size'] > $limit )
                    throw new \RuntimeException('El contenido del Excel excede el tamaño permitido.');
            }
            if( !$zip->statName($sheetPath) )
                throw new \RuntimeException('No se encontró el contenido de la hoja de cobertura.');

            $strings = [];
            $shared = $zip->getFromName('xl/sharedStrings.xml');
            if( $shared !== false )
            {
                $reader = new \XMLReader;
                if( !$reader->XML($shared, null, LIBXML_NONET | LIBXML_COMPACT) )
                    throw new \RuntimeException('No se pudieron leer los textos del Excel.');
                while( $reader->read() )
                {
                    if( $reader->nodeType === \XMLReader::ELEMENT && $reader->localName === 'si' )
                    {
                        $element = $reader->expand();
                        $text = '';
                        foreach( $element->getElementsByTagNameNS('*', 't') as $part )
                            $text .= $part->textContent;
                        $strings[] = $text;
                    }
                }
                $reader->close();
                self::checkXmlErrors();
                unset($shared);
            }

            $reader = new \XMLReader;
            if( !$reader->open('zip://'.realpath($file).'#'.$sheetPath, null, LIBXML_NONET | LIBXML_COMPACT) )
                throw new \RuntimeException('No se pudo leer la hoja de cobertura.');

            $headers = ['CODIGO POSTAL', 'SUCURSAL', 'PLAZA', 'ESTADO', 'DELEGACION Y MUNICIPIO', 'CIUDAD', 'COLONIA', 'COBERTURA'];
            $headerSeen = false;
            $count = 0;
            while( $reader->read() )
            {
                if( $reader->nodeType !== \XMLReader::ELEMENT || $reader->localName !== 'row' )
                    continue;

                $element = $reader->expand();
                $rowNumber = $element->getAttribute('r');
                $values = array_fill(0, 8, '');
                foreach( $element->getElementsByTagNameNS('*', 'c') as $cell )
                {
                    if( !preg_match('/^([A-H])[0-9]+$/', $cell->getAttribute('r'), $match) )
                        continue;
                    $index = ord($match[1]) - ord('A');
                    if( $cell->getElementsByTagNameNS('*', 'f')->length )
                        throw new \RuntimeException("La fila {$rowNumber} contiene fórmulas; guarda sus valores antes de importar.");
                    $nodes = $cell->getElementsByTagNameNS('*', 'v');
                    $value = $nodes->length ? $nodes->item(0)->textContent : '';
                    if( $cell->getAttribute('t') === 's' )
                    {
                        if( !ctype_digit($value) || !array_key_exists((int) $value, $strings) )
                            throw new \RuntimeException("Texto inválido en la fila {$rowNumber}.");
                        $value = $strings[(int) $value];
                    }
                    elseif( $cell->getAttribute('t') === 'inlineStr' )
                    {
                        $value = '';
                        foreach( $cell->getElementsByTagNameNS('*', 't') as $text )
                            $value .= $text->textContent;
                    }
                    $values[$index] = trim($value);
                }
                if( !$headerSeen )
                {
                    if( array_map('strtoupper', $values) !== $headers )
                        throw new \RuntimeException('Las columnas del Excel no coinciden con el formato de Paquetexpress esperado.');
                    $headerSeen = true;
                    continue;
                }
                if( count(array_filter($values, 'strlen')) === 0 )
                    continue;
                if( !preg_match('/^[0-9]{1,5}$/', $values[0]) )
                    throw new \RuntimeException("Código postal inválido en la fila {$rowNumber}.");
                $values[0] = str_pad($values[0], 5, '0', STR_PAD_LEFT);
                if( !in_array($values[7], ['PAQUETEXPRESS', 'ZONA PLUS', 'ZONA PLUS ESPECIAL'], true) )
                    throw new \RuntimeException("Cobertura no reconocida en la fila {$rowNumber}: {$values[7]}.");
                foreach( $values as $value )
                {
                    if( mb_strlen($value, 'UTF-8') > 255 )
                        throw new \RuntimeException("Un campo de la fila {$rowNumber} excede 255 caracteres.");
                }
                $count++;
                if( $count > 300000 )
                    throw new \RuntimeException('El archivo supera el límite de 300 000 registros.');
                yield $values;
            }
            $reader->close();
            self::checkXmlErrors();
            if( !$headerSeen || !$count )
                throw new \RuntimeException('El archivo no contiene registros de cobertura.');
        }
        finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
            $zip->close();
        }
    }

    private static function checkXmlErrors()
    {
        foreach( libxml_get_errors() as $error )
        {
            if( $error->level >= LIBXML_ERR_ERROR )
                throw new \RuntimeException('El archivo Excel contiene XML incompleto o inválido.');
        }
        libxml_clear_errors();
    }
}
