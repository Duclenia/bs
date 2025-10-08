@extends('admin.layout.app')
@section('title', 'Adicionar Configuração de Pagamento')

@section('content')
<div class="page-title">
    <div class="title_left">
        <h3>Adicionar Configuração de Pagamento</h3>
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
                <form method="POST" action="{{ route('admin.config-pagamento.store') }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Banco <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="banco" value="{{ old('banco') }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>IBAN <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="iban" value="{{ old('iban') }}" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Número da Conta <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="numero_conta" value="{{ old('numero_conta') }}" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Titular da Conta <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="titular_conta" value="{{ old('titular_conta') }}" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Código SWIFT</label>
                            <input type="text" class="form-control" name="swift_code" value="{{ old('swift_code') }}">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Tipo de Pagamento <span class="text-danger">*</span></label>
                            <select class="form-control" name="tipo_pagamento" required>
                                <option value="">Selecione...</option>
                                <option value="transferencia">Transferência Bancária</option>
                                <option value="multicaixa">Multicaixa Express</option>
                                <option value="cheque">Cheque</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 form-group">
                            <label>Observações</label>
                            <textarea class="form-control" name="observacoes" rows="3">{{ old('observacoes') }}</textarea>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 form-group">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="ativo" id="ativo" value="1" checked>
                                <label class="form-check-label" for="ativo">Ativo</label>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-success">Salvar</button>
                            <a href="{{ route('admin.config-pagamento.index') }}" class="btn btn-danger">Cancelar</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection