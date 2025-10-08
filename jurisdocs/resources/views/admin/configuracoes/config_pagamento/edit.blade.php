@extends('admin.layout.app')
@section('title', 'Editar Configuração de Pagamento')

@section('content')
<div class="page-title">
    <div class="title_left">
        <h3>Editar Configuração de Pagamento</h3>
    </div>
    <div class="title_right">
        <div class="form-group pull-right top_search">
            <a href="{{ route('admin.config-pagamento.index') }}" class="btn btn-primary">Voltar</a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
        @include('component.error')
        <div class="x_panel">
            <div class="x_content">
                <form method="POST" action="{{ route('admin.config-pagamento.update', $config_pagamento->id) }}">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Banco <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="banco" value="{{ old('banco', $config_pagamento->banco) }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>IBAN <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="iban" value="{{ old('iban', $config_pagamento->iban) }}" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Número da Conta <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="numero_conta" value="{{ old('numero_conta', $config_pagamento->numero_conta) }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Titular da Conta <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="titular_conta" value="{{ old('titular_conta', $config_pagamento->titular_conta) }}" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Código SWIFT</label>
                            <input type="text" class="form-control" name="swift_code" value="{{ old('swift_code', $config_pagamento->swift_code) }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Tipo de Pagamento <span class="text-danger">*</span></label>
                            <select class="form-control" name="tipo_pagamento" required>
                                <option value="">Selecione...</option>
                                <option value="transferencia" {{ $config_pagamento->tipo_pagamento == 'transferencia' ? 'selected' : '' }}>Transferência Bancária</option>
                                <option value="multicaixa" {{ $config_pagamento->tipo_pagamento == 'multicaixa' ? 'selected' : '' }}>Multicaixa Express</option>
                                <option value="cheque" {{ $config_pagamento->tipo_pagamento == 'cheque' ? 'selected' : '' }}>Cheque</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 form-group">
                            <label>Observações</label>
                            <textarea class="form-control" name="observacoes" rows="3">{{ old('observacoes', $config_pagamento->observacoes) }}</textarea>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 form-group">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="ativo" id="ativo" value="1" {{ $config_pagamento->ativo ? 'checked' : '' }}>
                                <label class="form-check-label" for="ativo">Ativo</label>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-success">Atualizar</button>
                            <a href="{{ route('admin.config-pagamento.index') }}" class="btn btn-danger">Cancelar</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection