@extends('admin.layout.app')
@section('title', 'Detalhes da Reunião')

@section('content')
    <div class="page-title">
        <div class="title_left">
            <h3>Detalhes da Reunião</h3>
        </div>
        <div class="title_right">
            <div class="form-group pull-right top_search">
                <a href="{{ route('reuniao.index') }}" class="btn btn-primary">Voltar</a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <!-- Dados da Reunião -->
            <div class="x_panel">
                <div class="x_title">
                    <h2><i class="fa fa-calendar"></i> Dados da Reunião</h2>
                    <div class="clearfix"></div>
                </div>
                <div class="x_content">
                    <table class="countries_list">
                        <tbody>
                            <tr>
                                <th width="20%">Entidade:</th>
                                <td>{{ $appointment->vc_entidade }}</td>
                            </tr>
                            <tr>
                                <th>Data:</th>
                                <td>{{ date('d/m/Y', strtotime($appointment->data)) }}</td>
                            </tr>
                            <tr>
                                <th>Hora:</th>
                                <td>{{ date('H:i', strtotime($appointment->hora)) }}</td>
                            </tr>
                            <tr>
                                <th>Motivo:</th>
                                <td>{{ $appointment->vc_motivo }}</td>
                            </tr>
                            <tr>
                                <th>Plataforma:</th>
                                <td>{{ $appointment->vc_plataforma ?: '-' }}</td>
                            </tr>
                            @if ($appointment->join_url)
                                <tr>
                                    <th>Link da Reunião:</th>
                                    <td><a href="{{ $appointment->join_url }}"
                                            target="_blank">{{ Str::limit($appointment->join_url, 45, '...') }}</a></td>
                                </tr>
                            @endif
                            @if ($appointment->start_url)
                                <tr>
                                    <th>Link do Host:</th>
                                    <td><a href="{{ $appointment->start_url }}"
                                            target="_blank">{{ Str::limit($appointment->start_url, 45, '...') }}</a></td>
                                </tr>
                            @endif
                            <tr>
                                <th>Nota:</th>
                                <td>{{ $appointment->vc_nota ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Termo Aceito:</th>
                                <td>{{ $appointment->it_termo ? 'Sim' : 'Não' }}</td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td>
                                    @if ($appointment->activo == 'OPEN')
                                        <span class="badge badge-success">Aberto</span>
                                    @elseif($appointment->activo == 'CANCEL BY CLIENT')
                                        <span class="badge badge-warning">Cancelado pelo cliente</span>
                                    @elseif($appointment->activo == 'CANCEL BY ADVOCA')
                                        <span class="badge badge-danger">Cancelado pelo advogado</span>
                                    @elseif($appointment->activo == 'SERVED')
                                        <span class="badge badge-primary">Cliente Atendido</span>
                                    @elseif($appointment->activo == 'TO FORWARD')
                                        <span class="badge badge-info">Encaminhado</span>
                                    @elseif($appointment->activo == 'PENDING')
                                        <span class="badge badge-secondary">Pendente</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Observação:</th>
                                <td>{{ $appointment->observacao ?? '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- Informações do Cliente -->

            <div class="col-md-6">
                <div class="x_panel">
                    <div class="x_title">
                        <h2><i class="fa fa-user"></i> Informações do Cliente</h2>
                        <div class="clearfix"></div>
                    </div>
                    <div class="x_content">
                        <table class="countries_list">
                            <tbody>
                                <tr>
                                    <th width="20%">Nome:</th>
                                    <td>{{ $appointment->cliente_nome }} {{ $appointment->cliente_sobrenome }}</td>
                                </tr>
                                @if ($appointment->cliente_instituicao)
                                    <tr>
                                        <th>Instituição:</th>
                                        <td>{{ $appointment->cliente_instituicao }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <th>Telefone:</th>
                                    <td>{{ $appointment->telefone }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Informações do Advogado -->
            @if ($appointment->advogado_nome)
                <div class="col-md-6">
                    <div class="x_panel">
                        <div class="x_title">
                            <h2><i class="fa fa-user-md"></i> Informações do Advogado</h2>
                            <div class="clearfix"></div>
                        </div>
                        <div class="x_content">
                            <table class="countries_list">
                                <tbody>
                                    <tr>
                                        <th width="20%">Nome:</th>
                                        <td>{{ $appointment->advogado_nome }} {{ $appointment->advogado_sobrenome }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif




        <div class="col-md-4">
            <!-- Informações do Pagamento -->
            @if ($appointment->custo)
                <div class="x_panel">
                    <div class="x_title">
                        <h2><i class="fa fa-credit-card"></i> Informação do Pagamento</h2>
                        <div class="clearfix"></div>
                    </div>
                    <div class="x_content">
                        <table class="countries_list">
                            <tbody>
                                @if ($appointment->custo)
                                    <tr>
                                        <th>Valor da reunião:</th>
                                        <td class="text-success">
                                            <strong>{{ number_format($appointment->custo, 2, ',', '.') }} AOA</strong>
                                        </td>
                                    </tr>
                                @endif
                                @if ($appointment->status)
                                    <tr>
                                        <th>Status:</th>
                                        <td>
                                            @if ($appointment->status == 'aprovado')
                                                <span class="px-2 py-1 bg-green-100 text-success">Aprovado</span>
                                            @elseif ($appointment->status == 'rejeitado')
                                                <span class=" text-danger">Rejeitado</span>
                                            @else
                                                <span class=" text-warning">Pendente</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                                @if ($appointment->payment_type)
                                    <tr>
                                        <th>Metodo:</th>
                                        <td>{{ ucfirst($appointment->payment_type) }}</td>
                                    </tr>
                                @endif
                                @if ($appointment->reference_number)
                                    <tr>
                                        <th>Referência:</th>
                                        <td>{{ $appointment->reference_number }}</td>
                                    </tr>
                                @endif

                                @if ($appointment->inv_date)
                                    <tr>
                                        <th>Data do pagamento:</th>
                                        <td>{{ date('d/m/Y', strtotime($appointment->inv_date)) }}</td>
                                    </tr>
                                @endif

                            </tbody>
                        </table>
                        @if ($appointment->comprovativo)
                            <div class="text-center mt-3">
                                <a href="{{ url('jurisdocs/storage/app/public/' . $appointment->comprovativo) }}"
                                    target="_blank" class="btn btn-success btn-block" style="background-color: #2f568d">
                                    <i class="fa fa-download mr-2"></i>Baixar Comprovativo
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Ações -->
            <div class="x_panel">
                <div class="x_title">
                    <h2><i class="fa fa-cogs"></i> Ações</h2>
                    <div class="clearfix"></div>
                </div>
                <div class="x_content">
                    <div class="d-grid gap-3">
                        <a href="{{ route('reuniao.edit', encrypt($appointment->id)) }}" class="btn btn-outline-primary">
                            <i class="fa fa-edit mr-2"></i>Editar
                        </a>
                        @if ($appointment->activo == 'OPEN')
                            <button class="btn btn-outline-secondary" onclick="cancelarAgenda({{ $appointment->id }})">
                                <i class="fa fa-times mr-2"></i>Cancelar
                            </button>
                            <button class="btn btn-outline-secondary" onclick="reagendarReuniao({{ $appointment->id }})">
                                <i class="fa fa-calendar mr-2"></i>Reagendar
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function cancelarAgenda(id) {
            if (confirm('Tem certeza que deseja cancelar esta agenda?')) {
                // Implementar lógica de cancelamento
                console.log('Cancelar agenda ID:', id);
            }
        }

        function reagendarReuniao(id) {
            // Implementar lógica de reagendamento
            console.log('Reagendar reunião ID:', id);
        }
    </script>
@endsection
