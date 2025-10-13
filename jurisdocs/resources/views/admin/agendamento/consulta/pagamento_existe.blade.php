
@if (auth()->user()->user_type === 'SuperAdmin')
    <div class="col-md-6 form-group">
        <label for="existing_custo">Custo da Consulta<span class="text-danger">*</span></label>
        <div class="input-group">
            <input type="text" class="form-control" id="existing_custo" name="custo"
                value="{{ old('custo') }}" placeholder="0,00">
            <span class="input-group-addon">AOA</span>
        </div>
    </div>
    
    <div class="col-md-6 form-group">
        <label>Deseja registrar o pagamento agora?<span class="text-danger">*</span></label>
        <div>
            <label class="radio-inline">
                <input type="radio" name="registrar_pagamento" value="1" id="existing_registrar_sim" required> Sim
            </label>
            <label class="radio-inline">
                <input type="radio" name="registrar_pagamento" value="0" id="existing_registrar_nao" required> Não (apenas gerar fatura)
            </label>
        </div>
        <small class="text-muted">Se escolher "Não", apenas a fatura será gerada sem registrar o pagamento.</small>
        <div id="existing_invoice_only_notice" class="alert alert-info" style="display: none; margin-top: 10px;">
            <i class="fa fa-info-circle"></i> Apenas a fatura será gerada. O pagamento poderá ser registrado posteriormente.
        </div>
    </div>
@endif

<div id="existing_payment_fields" style="display: none;">
    <div class="col-md-6">
        <div class="form-group">
            <label>Forma de Pagamento<span class="text-danger">*</span></label>
            <select class="form-control" name="forma_pagamento" id="existing_forma_pagamento">
                <option value="">Selecione...</option>
                <option value="dinheiro">Dinheiro</option>
                <option value="transferencia">Transferência Bancária</option>
                <option value="multicaixa">Multicaixa Express</option>
                <option value="cheque">Cheque</option>
            </select>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label>Referência do Pagamento</label>
            <input type="text" class="form-control" name="referencia_pagamento" id="existing_referencia_pagamento"
                placeholder="Número da transferência, cheque, etc.">
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Observações sobre o Pagamento</label>
            <textarea class="form-control" name="observacoes_pagamento" id="existing_observacoes_pagamento" rows="3"
                placeholder="Informações adicionais sobre o pagamento..."></textarea>
        </div>
    </div>

    <div class="col-md-12">
        <div class="contct-info">
            <div class="form-group">
                <label>Comprovativo (PDF) <span class="text-danger">*</span></label>
                <input type="file" class="form-control" id="existing_comprovativo" name="comprovativo" accept=".pdf">
                <small class="text-muted">Apenas arquivos PDF são aceitos (máx. 10MB)</small>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12 form-group">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="it_termo" id="existing_it_termo" value="1"
                {{ old('it_termo') ? 'checked' : '' }}>
            <label class="form-check-label" for="existing_it_termo">
                Autorização para tratamento de dados pessoais. Autorizo o tratamento dos meus dados
                para fins de
                agendamento e
                comunicação.
                <a href="#" data-toggle="modal" data-target="#termosModal" style="color: #3f6fb3">Ver
                    termos</a>
            </label>
        </div>
    </div>
</div>
