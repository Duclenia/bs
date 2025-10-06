 $(document).ready(function() {
            let blockedDays = [];
            let minDate = '';
            let flatpickrInstances = {};

            window.initializeFlatpickr = function(advogadoId = null) {
                Object.values(flatpickrInstances).forEach(instance => {
                    if (instance && instance.destroy) instance.destroy();
                });
                flatpickrInstances = {};

                const url = advogadoId ? `/bs/admin/blocked-dates/${advogadoId}` : '/bs/admin/blocked-dates';

                $.get(url, function(response) {
                    blockedDays = response.blocked_days;
                    minDate = response.min_date;

                    ['#new_data', '#existing_data'].forEach(selector => {
                        const element = document.querySelector(selector);
                        if (element) {
                            flatpickrInstances[selector] = flatpickr(selector, {
                                dateFormat: "Y-m-d",
                                minDate: minDate,
                                disable: [function(date) {
                                    return blockedDays.includes(date.getDay());
                                }],
                                locale: flatpickr.l10ns.pt,
                                onChange: function(selectedDates, dateStr, instance) {
                                    $(instance.element).trigger('change');
                                }
                            });
                        }
                    });
                });
            }

            $(document).on('change', '#existing_select_advogado, #new_select_advogado', function() {
                const advogadoId = $(this).val();
                $('#new_data, #existing_data').val('');
                $('#new_hora, #existing_hora').html('<option value="">Selecionar horário</option>');
                initializeFlatpickr(advogadoId);
            });

            $(document).on('change', '#existing_data, #new_data', function() {
                const date = $(this).val();
                const horaSelect = $(this).attr('id') === 'existing_data' ? '#existing_hora' : '#new_hora';
                const advogadoSelect = $(this).closest('form').find(
                    '#existing_select_advogado, #new_select_advogado');
                const advogadoId = advogadoSelect.val();

                if (date && advogadoId) {
                    $.ajax({
                        url: `/bs/admin/available-times-advogado/${advogadoId}/${date}`,
                        type: 'GET',
                        success: function(response) {
                            let options = '<option value="">Selecionar horário</option>';
                            if (response.available_times && response.available_times.length >
                                0) {
                                response.available_times.forEach(time => {
                                    options +=
                                        `<option value="${time}">${time}</option>`;
                                });
                            } else {
                                options +=
                                '<option value="">Nenhum horário disponível</option>';
                            }
                            $(horaSelect).html(options);
                        },
                        error: function() {
                            $(horaSelect).html(
                                '<option value="">Erro ao carregar horários</option>');
                        }
                    });
                } else {
                    $(horaSelect).html('<option value="">Selecionar horário</option>');
                }
            });

            window.initializeFlatpickr();
        });