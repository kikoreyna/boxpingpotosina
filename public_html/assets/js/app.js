$(function () {
    $('[data-toggle="tooltip"]').tooltip();
    
    function updateWayoutCoverage() {
        const coverage = $('input[name="cobertura"]:checked').val()
        const isOcurre = coverage === 'ocurre'
        const isAlly = coverage === 'domicilio_aliado'
        const $occureFields = $('#address_ocurre')
        const $allyFields = $('#address_ally')
        const $allySelect = $('#ally_id')
        const $transport = $('#wayout_transportadora')
        const allyId = $allySelect.val()

        $occureFields.prop('disabled', !isOcurre).toggle(isOcurre)
        $allyFields.prop('disabled', !isAlly).toggle(isAlly)
        $allySelect.prop('required', isAlly)
        if ($allySelect[0]) {
            $allySelect[0].setCustomValidity(isAlly && !allyId ? 'Selecciona un aliado de los resultados.' : '')
        }
        $transport.prop('required', isAlly)

        $transport.find('option').each(function () {
            const allowedAllies = (this.dataset.allies || '').split(',')
            const allowed = !isAlly || !this.value || !allyId || allowedAllies.includes(allyId)
            this.disabled = !allowed
            if (!allowed && this.selected) {
                $transport.val('')
            }
        })
    }

    function updateAllyAddress() {
        const selected = $('#ally_id option:selected')[0]
        const details = selected && selected.value ? selected.dataset : {}
        $('#ally_address').val(details.address || '')
        $('#ally_postal').val(details.postal || '')
        $('#ally_city').val(details.city || '')
        $('#ally_state').val(details.state || '')
        $('#ally_country').val(details.country || '')
    }

    function normalizeAllySearch(value) {
        return value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim()
    }

    $('#ally_search').on('input', function () {
        const search = normalizeAllySearch(this.value)
        const $allySelect = $('#ally_id')
        let matches = 0

        $allySelect.val('')
        $allySelect.find('option').each(function () {
            if (!this.value) return

            const name = normalizeAllySearch(this.dataset.name || '')
            const city = normalizeAllySearch(this.dataset.city || '')
            const matchesSearch = name.includes(search) || city.includes(search)
            this.hidden = !matchesSearch
            this.disabled = !matchesSearch
            if (matchesSearch) matches++
        })

        if ($allySelect.find('option[value!=""]').length) {
            $('#ally_no_results').prop('hidden', matches > 0)
        }
        updateAllyAddress()
        updateWayoutCoverage()
    })

    $('#ally_id').on('change', updateAllyAddress)
    $('input[name="cobertura"], #ally_id').on('change', updateWayoutCoverage)
    updateAllyAddress()
    updateWayoutCoverage()

    $('#frm-new-observation').on('submit', function (event) {
        event.preventDefault()

        $this = $(this)
        $input_observation = $this.find('textarea[name="observacion"]')
        $waiting_observation = $this.find('#waiting-observation')
        $response_observation = $this.find('#response-observation')
        
        $.ajax({
            url: $this.attr('action'),
            method: 'POST',
            data: $this.serialize(),
            dataType: 'JSON',
            beforeSend: function () {
                $input_observation.fadeOut()
            }
        })
        .done( function (response) {
            let saved = JSON.parse(response.saved)
            let li = `<li class="list-group-item list-group-item-action">
                        <span class="d-block">${saved.observacion}</span>
                        <small class="text-secondary">${saved.nombre} | ${saved.creado_at}</small>
                      </li>`
            $('#observations-content').prepend(li)
            $this.trigger('reset')
        })
        .fail( function (response) {
            // response
        })
        .always( function (response) {
            $response_observation.html(response.message);
            $response_observation.fadeIn().delay(1000).fadeOut( function () {
                $input_observation.fadeIn()
            })
        })
    })
})
