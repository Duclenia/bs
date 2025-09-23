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
                                    <th>Factura No</th>
                                    <th>Valor</th>
                                    <th>Data de recebimento</th>
                                    <th>Forma de pagamento</th>
                                    <th>Comprovativo</th>
                                    <th>Status</th>
                                    <th>{{ __('Note') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($getPaymentHistory as $history)
                                    <tr>
                                        <td>{{ $history->factura_no }}</td>
                                        <td>
                                            {{ round($history->amount) }}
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
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td>
                                            <select name="status" class="appointment-select2" id="status"
                                                onchange="change_status('{{ $history->id }}', getval(this), 'payment_receiveds')">
                                                <option value="pendente"
                                                    {{ ($history->status ?? 'pendente') == 'pendente' ? 'selected' : '' }}
                                                    style="color: #f39c12;">Pendente</option>
                                                <option value="aprovado"
                                                    {{ ($history->status ?? 'pendente') == 'aprovado' ? 'selected' : '' }}
                                                    style="color: #27ae60;">Confirmado</option>
                                                <option value="rejeitado"
                                                    {{ ($history->status ?? 'pendente') == 'rejeitado' ? 'selected' : '' }}
                                                    style="color: #e74c3c;">Rejeitado</option>
                                                <option value="em analise"
                                                    {{ ($history->status ?? 'pendente') == 'em analise' ? 'selected' : '' }}
                                                    style="color: #f39c12;">Em análise</option>
                                            </select>
                                        </td>
                                        <td>{{ $history->note }}</td>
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
