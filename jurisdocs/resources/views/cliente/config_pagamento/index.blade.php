@extends('admin.layout.app')
@section('title', 'Dados para Transferência')

@section('content')
<div class="page-title">
    <div class="title_left">
        <h3>Dados para Transferência Bancária</h3>
    </div>
</div>

<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
        <div class="x_panel">
            <div class="x_content">
                @if($config_pagamentos->count() > 0)
                    @foreach($config_pagamentos as $config)
                    <div class="col-md-6 col-sm-12 mb-3">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <h4 class="panel-title">
                                    <i class="fa fa-bank"></i> {{ $config->tipo_pagamento }}
                                </h4>
                            </div>
                            <div class="panel-body">
                                <table class="table table-borderless">
                                    <tr>
                                        <td><strong>Banco:</strong></td>
                                        <td>{{ $config->banco }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>IBAN:</strong></td>
                                        <td>{{ $config->iban }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Nº Conta:</strong></td>
                                        <td>{{ $config->numero_conta }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Titular:</strong></td>
                                        <td>{{ $config->titular_conta }}</td>
                                    </tr>
                                    @if($config->swift_code)
                                    <tr>
                                        <td><strong>SWIFT:</strong></td>
                                        <td>{{ $config->swift_code }}</td>
                                    </tr>
                                    @endif
                                    @if($config->observacoes)
                                    <tr>
                                        <td><strong>Observações:</strong></td>
                                        <td>{{ $config->observacoes }}</td>
                                    </tr>
                                    @endif
                                </table>
                            </div>
                        </div>
                    </div>
                    @endforeach
                @else
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> Nenhuma configuração de pagamento disponível no momento.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection