@extends('admin.layout.app')
@section('title','Detalhes do cliente')
@section('content')
<div class="page-title">
    <div class="title_left">
        <h4>Nome do cliente : {{mb_strtoupper($name)}} </h4>
    </div>

    <div class="title_right">
        <div class="form-group pull-right top_search">
            <a href="{{route('clients.index')}}" class="btn btn-primary">Voltar</a>

        </div>
    </div>

</div>

<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
        <div class="x_panel">
            <div class="" role="tabpanel" data-example-id="togglable-tabs">
                <ul id="myTab" class="nav nav-tabs bar_tabs" role="tablist">
                    <li role="presentation" class="{{ request()->is('admin/clients/*') ? 'active' : '' }}"><a
                            href="{{ route('clients.show', [encrypt($client->id)]) }}">Detalhes do cliente</a>
                    </li>
                </ul>

            </div>

            <div class="x_content">

                <div class="dashboard-widget-content">
                    <div class="col-md-6 hidden-small">
                        <table class="countries_list">
                            <tbody>
                                <tr>
                                    <td>N&ordm; de registo</td>
                                    <td class="fs15 fw700 text-right">{!! str_pad($client->id, 5, '0', STR_PAD_LEFT) !!}</td>
                                </tr>
                                <tr>
                                    <td>Nome</td>
                                    <td class="fs15 fw700 text-right">{{ mb_strtoupper($client->full_name)}}</td>
                                </tr>

                                <tr>
                                    <td>N&ordm; de Identifica&ccedil;&atilde;o Fiscal</td>
                                    <td class="fs15 fw700 text-right">{{ strtoupper($client->nif) ?? ''}}</td>
                                </tr>

                                <tr>
                                    <td>Telefone</td>
                                    <td class="fs15 fw700 text-right">{{ $client->telefone ?? '' }}</td>
                                </tr>
                                <tr>
                                    <td>Nome de refer&ecirc;ncia</td>
                                    <td class="fs15 fw700 text-right">{{ $client->nome_referencia ?? '' }}</td>
                                </tr>
                                <tr>
                                    <td>Pa&iacute;s de Nascimento</td>
                                    <td class="fs15 fw700 text-right">{{ $client->pais->nome ?? '' }}</td>
                                </tr>
                                <tr>
                                    <td>Estado / Prov&iacute;ncia</td>
                                    <td class="fs15 fw700 text-right">{{ $client->provincia->nome ?? '' }}</td>
                                </tr>
                                <tr>
                                    <td>Cidade</td>
                                    <td class="fs15 fw700 text-right">{{ $client->municipio->nome ?? '' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="col-md-6 hidden-small">

                        <table class="countries_list">
                            <tbody>

                                <tr>
                                    <td>E-mail</td>
                                    <td class="fs15 fw700 text-right s">{{ $client->email ?? '' }}</td>
                                </tr>
                                <tr>
                                    <td>Telefone Alternativo.</td>
                                    <td class="fs15 fw700 text-right">{{ $client->alternate_no ?? '' }} </td>
                                </tr>

                                <tr>
                                    <td>Morada :</td>
                                    <td class="fs15 fw700 text-right">{{ $client->endereco ?? '' }}</td>

                                </tr>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>

</div>

@endsection


 {{-- <div class="">
        <div class="page-title">
            <div class="title_left">
                <h3>Detalhes da Reunião</h3>
            </div>
            <div class="title_right">
                <div class="form-group pull-right top_search">
                    <a href="{{ route('reuniao.index') }}" class="btn btn-primary">{{ __('Back') }}</a>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="x_panel">
                    <div class="x_content">
                        <div class="row">
                            <div class="col-md-6 hidden-small">
                                <h4>Informações da Reunião</h4>
                                <table class="countries_list">
                                    <tbody>

                                        <tr>
                                            <th>Motivo:</th>
                                            <td>{{ $appointment->vc_motivo }}</td>
                                        </tr>
                                        <tr>
                                            <th>Plataforma:</th>
                                            <td>{{ $appointment->vc_plataforma ?: '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Link para juntar ao meeting :</th>
                                            <td>

                                                @if ($appointment->join_url)
                                                    <a href="{{ $appointment->join_url }}"
                                                        target="_blank">{{ Str::limit($appointment->join_url, 45, '...') }}</a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Link do meeting:</th>
                                            <td>
                                                @if ($appointment->start_url)
                                                    <a href="{{ $appointment->start_url }}"
                                                        target="_blank">{{ Str::limit($appointment->start_url, 45, '...') }}</a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Nota:</th>
                                            <td>{{ $appointment->vc_nota ?? '-' }}</td>
                                        </tr>
                                        <br>
                                        <tr>
                                            <th>Termo Aceito:</th>
                                            <td>{{ $appointment->it_termo ? 'Sim' : 'Não' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="col-md-6 hidden-small">
                                <h4>Informações da Agenda</h4>
                                <table class="countries_list">
                                    <tbody>
                                        @if ($appointment->advogado_nome)
                                            <tr>
                                                <th>Advogado:</th>
                                                <td>{{ $appointment->advogado_nome }}
                                                    {{ $appointment->advogado_sobrenome }}</td>
                                            </tr>
                                        @endif
                                        <tr>
                                            <th width="30%">Data:</th>
                                            <td>{{ date('d/m/Y', strtotime($appointment->data)) }}</td>
                                        </tr>
                                        <tr>
                                            <th>Hora:</th>
                                            <td>{{ date('H:i', strtotime($appointment->hora)) }}</td>
                                        </tr>
                                        <tr>
                                            <th>Telefone:</th>
                                            <td>{{ $appointment->telefone }}</td>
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
                                                @elseif($appointment->activo == 'TO FORWARD')
                                                    <span class="badge badge-danger">Encaminhado para o advogado</span>
                                                @elseif($appointment->activo == 'PENDING')
                                                    <span class="badge badge-danger">Pendente</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Observação:</th>
                                            <td>{{ $appointment->observacao ?? '-' }}</td>
                                        </tr>


                                        @if ($appointment->comprovativo)
                                            <br><br>
                                            <tr>
                                                <th>Comprovativo:</th>
                                                <td>

                                                    <a href="{{ url('jurisdocs/storage/app/public/' . $appointment->comprovativo) }}"
                                                        target="_blank" class="btn btn-sm btn-success">
                                                        <i class="fa fa-file-pdf-o"></i> Ver Comprovativo
                                                    </a>
                                                </td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <br><br>
                        @if ($appointment->cliente_nome || $appointment->cliente_instituicao)
                            <div class="row">
                                <div class="col-md-12">
                                    <h4>Informações do Cliente</h4>
                                    <table class="countries_list">
                                        <tbody>
                                            <tr>
                                                <th width="15%">Nome:</th>
                                                <td>{{ $appointment->cliente_nome }} {{ $appointment->cliente_sobrenome }}
                                                </td>
                                            </tr>
                                            @if ($appointment->cliente_instituicao)
                                                <tr>
                                                    <th>Instituição:</th>
                                                    <td>{{ $appointment->cliente_instituicao }}</td>
                                                </tr>
                                            @endif
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        @if ($appointment->custo)
                            <br><br>
                            <div class="row">
                                <div class="col-md-12">
                                    <h4>Informações do Pagamento</h4>
                                    <table class="countries_list">
                                        <tbody>
                                            @if ($appointment->custo)
                                                <tr>
                                                    <th width="15%">Valor da Reunião:</th>
                                                    <td>{{ number_format($appointment->custo, 2, ',', '.') }} AOA</td>
                                                </tr>
                                            @endif
                                            @if ($appointment->payment_type)
                                                <tr>
                                                    <th>Forma de Pagamento:</th>
                                                    <td>{{ ucfirst($appointment->payment_type) }}</td>
                                                </tr>
                                            @endif
                                            @if ($appointment->reference_number)
                                                <tr>
                                                    <th>Referência de Pagamento:</th>
                                                    <td>{{ $appointment->reference_number }}</td>
                                                </tr>
                                            @endif
                                            @if ($appointment->status)
                                                <tr>
                                                    <th>Status do Pagamento:</th>
                                                    <td>
                                                        @if ($appointment->status == 'aprovado')
                                                            <span class="badge badge-success">Aprovado</span>
                                                        @elseif ($appointment->status == 'rejeitado')
                                                            <span class="badge badge-danger">Rejeitado</span>
                                                        @elseif ($appointment->status == 'em analise')
                                                            <span class="badge badge-danger">Em análise</span>

                                                        @else
                                                            <span class="badge badge-warning">Pendente</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endif
                                            @if ($appointment->inv_date)
                                                <tr>
                                                    <th>Data do Pagamento:</th>
                                                    <td>{{ date('d/m/Y H:i', strtotime($appointment->inv_date)) }}</td>
                                                </tr>
                                            @endif
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div> --}}
