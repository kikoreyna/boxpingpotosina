document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('coverage-upload')
    if (!form) return
    const file = document.getElementById('coverage_file')
    const transport = document.getElementById('coverage_transport')
    const separator = document.getElementById('csv_separator')
    const encoding = document.getElementById('csv_encoding')
    const config = document.getElementById('csv_config')
    const error = document.getElementById('csv_header_error')
    const columns = Array.from(config.querySelectorAll('.csv-column'))
    const saved = JSON.parse(document.getElementById('coverage-configurations').textContent)
    let generation = 0

    function parseHeader(text, delimiter, truncated) {
        const values = []
        let value = ''
        let quoted = false
        for (let i = 0; i < text.length; i++) {
            const char = text[i]
            if (char === '"') {
                if (quoted && text[i + 1] === '"') { value += '"'; i++ }
                else quoted = !quoted
            } else if (char === delimiter && !quoted) {
                values.push(value.trim())
                value = ''
            } else if ((char === '\r' || char === '\n') && !quoted) {
                values.push(value.trim())
                return values
            } else value += char
        }
        if (quoted || truncated) throw new Error('No se pudo leer el encabezado completo del CSV.')
        values.push(value.trim())
        return values
    }

    function normalize(value) {
        return value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase().trim()
    }

    async function refresh(preserve) {
        const current = ++generation
        const selected = file.files[0]
        const isCsv = selected && /\.csv$/i.test(selected.name)
        config.hidden = !isCsv
        config.disabled = !isCsv
        error.hidden = true
        if (!isCsv) return
        const previous = Object.fromEntries(columns.map(input => [input.dataset.field, input.value]))
        columns.forEach(input => { input.replaceChildren(new Option('No disponible', '')) })
        error.textContent = 'Leyendo los encabezados del archivo...'
        error.hidden = false
        try {
            const bytes = await selected.slice(0, 262144).arrayBuffer()
            if (current !== generation) return
            const truncated = selected.size > bytes.byteLength
            const text = new TextDecoder(encoding.value, { fatal: true }).decode(bytes, { stream: truncated }).replace(/^\uFEFF/, '')
            const delimiters = { coma: ',', punto_coma: ';', tabulador: '\t' }
            const headers = parseHeader(text, delimiters[separator.value], truncated)
            if (headers.length < 2) throw new Error('No se encontraron columnas. Verifica el separador del CSV.')
            const settings = saved[transport.value]
            const keepPrevious = preserve && Object.values(previous).some(Boolean)
            const aliases = { postal: ['CP', 'CODIGO POSTAL', 'POSTAL'], cobertura: ['COBERTURA', 'ZONA'], dias: ['DIAS', 'DIAS DE ENTREGA'], ciudad: ['CIUDAD', 'DESTINO'], colonia: ['COLONIA'], municipio: ['MUNICIPIO'], estado: ['ESTADO'], sucursal: ['SUCURSAL'], plaza: ['PLAZA'] }
            columns.forEach(input => {
                const field = input.dataset.field
                input.replaceChildren(new Option('No disponible', ''))
                headers.forEach(header => {
                    if (header && headers.filter(item => item === header).length === 1)
                        input.add(new Option(header, header))
                })
                const guess = headers.find(header => aliases[field].includes(normalize(header)))
                const hasSaved = settings && settings.columnas && Object.prototype.hasOwnProperty.call(settings.columnas, field)
                const desired = keepPrevious ? previous[field] : (hasSaved ? settings.columnas[field] : (guess || ''))
                input.value = desired === '' || headers.includes(desired) ? desired : ''
            })
            error.hidden = true
        } catch (exception) {
            columns.forEach(input => { input.replaceChildren(new Option('No disponible', '')) })
            error.textContent = exception.message
            error.hidden = false
        }
    }

    transport.addEventListener('change', function () {
        const settings = saved[transport.value]
        columns.forEach(input => { input.value = '' })
        separator.value = settings && settings.separador ? settings.separador : 'coma'
        encoding.value = settings && settings.codificacion ? settings.codificacion : 'UTF-8'
        refresh(false)
    })
    file.addEventListener('change', function () { refresh(false) })
    separator.addEventListener('change', function () { refresh(true) })
    encoding.addEventListener('change', function () { refresh(true) })
    columns.forEach(input => input.addEventListener('change', function () {
        if (error.textContent === 'Cada dato debe usar una columna diferente.' || error.textContent === 'Selecciona código postal y al menos cobertura o días de entrega.') error.hidden = true
    }))
    form.addEventListener('submit', function (event) {
        if (!config.disabled && (!error.hidden || !document.getElementById('csv_postal').value || (!document.getElementById('csv_cobertura').value && !document.getElementById('csv_dias').value))) {
            event.preventDefault()
            if (error.hidden) error.textContent = 'Selecciona código postal y al menos cobertura o días de entrega.'
            error.hidden = false
            return
        }
        const selected = columns.map(input => input.value).filter(Boolean)
        if (!config.disabled && new Set(selected).size !== selected.length) {
            event.preventDefault()
            error.textContent = 'Cada dato debe usar una columna diferente.'
            error.hidden = false
            return
        }
        if (!confirm('Se actualizará la cobertura de la transportadora seleccionada según el tipo de carga. ¿Continuar?')) event.preventDefault()
    })
})
