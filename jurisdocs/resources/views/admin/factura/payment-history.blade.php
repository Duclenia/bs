<div class="modal fade" tabindex="-1" role="dialog" aria-hidden="true" id="clientPaymenthistroymodal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Hist&oacute;rico de pagamento</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th width="15%">Factura Nº</th>
                                    <th width="15%">Valor</th>
                                    <th width="15%">Data de recebimento</th>
                                    <th width="15%">Forma de pagamento</th>
                                    <th width="15%">Comprovativo</th>
                                    <th width="15%">Estado</th>

                                </tr>
                            </thead>
                            <tbody>
                                @forelse($getPaymentHistory as $history)
                                    <tr>
                                        <td>{{ $history->factura_no }}</td>
                                        <td>
                                            {{ number_format($history->amount, 2, ',', '.') }} AOA
                                        </td>
                                        <td>{{ date($date_format_laravel, strtotime($history->receiving_date)) }}</td>
                                        <td>{{ $history->payment_type }} @if ($history->payment_type == 'Cheque')
                                                ({{ date($date_format_laravel, strtotime($history->cheque_date)) }})
                                            @endif
                                        </td>
                                        <td>
                                            @if ($history->comprovativo)
                                                <a href="{{ url('jurisdocs/storage/app/public/' . $history->comprovativo) }}"
                                                    target="_blank" class="btn btn-sm btn-success">
                                                    <i class="fa fa-file-pdf-o"></i> Ver Comprovativo
                                                </a>
                                            @elseif($history->reference_number)
                                                {{ $history->reference_number }}
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td>
                                            <select name="status" class="appointment-select2" id="status"
                                                onchange="change_status('{{ $history->id }}', getval(this), 'payment_receiveds')">
                                                <option value="Pendente"
                                                    {{ ($history->status ?? 'Pendente') == 'Pendente' ? 'selected' : '' }}
                                                    style="color: #f39c12;">Pendente</option>
                                                <option value="Aprovado"
                                                    {{ ($history->status ?? 'Pendente') == 'Aprovado' ? 'selected' : '' }}
                                                    style="color: #27ae60;">Confirmado</option>
                                                <option value="Rejeitado"
                                                    {{ ($history->status ?? 'Pendente') == 'Rejeitado' ? 'selected' : '' }}
                                                    style="color: #e74c3c;">Rejeitado</option>
                                                <option value="Em análise"
                                                    {{ ($history->status ?? 'Pendente') == 'Em análise' ? 'selected' : '' }}
                                                    style="color: #f39c12;">Em análise</option>
                                            </select>
                                        </td>

                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center">Nenhum registo encontrado.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    var common_change_state = '{{ url('common_change_state') }}';

    function getval(element) {
        return element.value;
    }

    function change_status(id, status, table) {
        console.log(id, status, table, common_change_state);
        $.confirm({
            title: 'Tem a certeza de que pretende alterar o estado?',
            content: 'Esta ação irá alterar o estado do agendamento.',
            icon: 'fa fa-question-circle',
            animation: 'scale',
            closeAnimation: 'scale',
            opacity: 0.5,
            buttons: {
                confirm: {
                    text: 'Sim!',
                    btnClass: 'btn-orange',
                    action: function() {
                        $.ajaxSetup({
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                            }
                        });
                        $.ajax({
                            url: common_change_state,
                            type: "POST",
                            dataType: "JSON",
                            data: {
                                id: id,
                                status: status,
                                table: table
                            },
                            async: false,
                            success: function(data) {
                                if (data.errors) {
                                    message.fire({
                                        type: 'error',
                                        title: 'Error',
                                        text: "Problem in delete!!! Please try again."
                                    });
                                } else {
                                    message.fire({
                                        type: 'success',
                                        title: 'Sucesso',
                                        text: "Estado alterado com sucesso."
                                    });
                                }
                                var d = $('#Appointmentdatatable').DataTable();
                                d.destroy();
                                DatatableRemoteAjaxDemo.init();
                            },
                            error: function(jqXHR, textStatus, errorThrown) {
                                alert('Error adding / update data', errorThrown);
                            }
                        });
                    }
                },
                cancel: {
                    text: 'Cancelar',
                    btnClass: 'btn-default',
                    action: function() {
                        // Apenas fechar o diálogo
                    }
                }
            }
        });
    }
</script>
