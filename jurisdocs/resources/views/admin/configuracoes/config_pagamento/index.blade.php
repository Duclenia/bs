@extends('admin.layout.app')
@section('title', 'Configurações de Pagamento')

@section('content')
<div class="page-title">
    <div class="title_left">
        <h3>Configurações de Pagamento</h3>
    </div>
    <div class="title_right">
        <div class="form-group pull-right top_search">
            <a href="{{ route('admin.config-pagamento.create') }}" class="btn btn-success">
                <i class="fa fa-plus"></i> Adicionar
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
        @include('component.error')
        <div class="x_panel">
            <div class="x_content">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th>Banco</th>
                            <th>IBAN</th>
                            <th>Nº Conta</th>
                            <th>Titular</th>
                            <th>Tipo</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($config_pagamentos as $config)
                        <tr>
                            <td>{{ $config->banco }}</td>
                            <td>{{ $config->iban }}</td>
                            <td>{{ $config->numero_conta }}</td>
                            <td>{{ $config->titular_conta }}</td>
                            <td>{{ $config->tipo_pagamento }}</td>
                            <td>
                                <span class="badge {{ $config->ativo ? 'badge-success' : 'badge-danger' }}">
                                    {{ $config->ativo ? 'Ativo' : 'Inativo' }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('admin.config-pagamento.edit', $config->id) }}" class="btn btn-primary btn-sm">
                                    <i class="fa fa-edit"></i>
                                </a>
                                <form action="{{ route('admin.config-pagamento.destroy', $config->id) }}" method="POST" style="display: inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Tem certeza?')">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection