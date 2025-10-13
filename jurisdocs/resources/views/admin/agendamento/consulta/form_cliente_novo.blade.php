<input type="hidden" name="new_client" value="1">
<div class="row">
    <div class="col-md-6 form-group">
        <label for="tipo_consulta">Tipo de Consulta <span class="text-danger">*</span></label>
        <select class="form-control" id="new_tipo_consulta" name="vc_tipo" required>
            <option value="">-- Selecionar --</option>
            <option value="Primeira consulta" {{ old('tipo_consulta') == 'Primeira consulta' ? 'selected' : '' }}>
                Primeira consulta</option>
            <option value="Consulta de seguimento"
                {{ old('tipo_consulta') == 'Consulta de seguimento' ? 'selected' : '' }}>Consulta de seguimento
            </option>
            <option value="Consulta urgente" {{ old('tipo_consulta') == 'Consulta urgente' ? 'selected' : '' }}>
                Consulta urgente</option>
        </select>
    </div>

    <div class="col-md-6 form-group">
        @if (!empty($areasconsultas))
            <label class="discount_text">Seleccionar a Área do Direito
                <er class="rest">*</er>
            </label>
            <select class="form-control select2" id="new_areas_direito" name="vc_area" required>
                <option value="">--Seleccionar--</option>
                @foreach ($areasconsultas as $list)
                    <option value="{{ $list->id }}">
                        {{ $list->vc_area }}
                    </option>
                @endforeach
            </select>
        @endif
    </div>

</div>

<div class="col-md-6 form-group" id="vc_area_outro" style="display: none;">
    <label for="outra_area_direito">Especifique a outra área do Direito:</label>
    <input type="text" class="form-control" name="vc_area_outro">
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            @if (!empty($advogado_list) && count($advogado_list) > 0)
                <label class="discount_text">Seleccionar o Advogado
                    <er class="rest">*</er>
                </label>
                <select class="form-control selct2-width-100" name="advogado_id" id="new_select_advogado">
                    <option value="">Seleccionar Advogado</option>
                    @foreach ($advogado_list as $list)
                        <option value="{{ $list->id }}">
                            {{ str_pad($list->id, 5, '0', STR_PAD_LEFT) . ' - ' . $list->nome . ' ' . $list->sobrenome }}
                        </option>
                    @endforeach
                </select>
            @endif
        </div>
    </div>

</div>

<div class="row">
    <div class="col-md-12 form-group">
        <label for="vc_motivo">Nota síntese / Principal preocupação <span class="text-danger">*</span></label>
        <textarea class="form-control" id="new_vc_motivo" name="vc_nota" rows="4" required>{{ old('vc_motivo') }}</textarea>
    </div>
</div>


<div class="row">
    <div class="col-md-4 form-group">
        <label for="data2">{{ __('Data Preferencial') }} <span class="text-danger">*</span></label>
        <input type="date" class="form-control" id="new_data" name="date" value="{{ old('date') }}" required>
    </div>

    <div class="col-md-4 form-group">
        <label for="hora2">{{ __('Horario Preferencial') }} <span class="text-danger">*</span></label>
        <select class="form-control" name="time" id="new_hora" required></select>
    </div>
    <div class="col-md-4 form-group">
        <label for="vc_plataforma">Plataforma preferida <span class="text-danger">*</span></label>
        <select class="form-control" id="new_vc_plataforma" name="vc_plataforma" required>
            <option value="">-- Selecionar --</option>

            <option value="zoom" {{ old('vc_plataforma') == 'zoom' ? 'selected' : '' }}>Zoom</option>

            <option value="Chamada Telefónica" {{ old('vc_plataforma') == 'Chamada Telefónica' ? 'selected' : '' }}>
                Chamada Telefónica</option>
            <option value="Presencial" {{ old('vc_plataforma') == 'Presencial' ? 'selected' : '' }}>Presencial
            </option>
        </select>
    </div>



</div>


<br>
<div class="row">
    <div class="col-md-6 form-group">
        <label> Deseja enviar documentos antes da consulta?</label><br>
        <label><input type="radio" name="it_envDocs" value="1" class="form-control" id="new_radio-sim">
            Sim</label>
        <label><input type="radio" name="it_envDocs" value="0" class="form-control" id="new_radio-nao">
            Não</label>
    </div>

    <div class="col-md-6 form-group" id="documento-input" style="display: none;">
        <label for="documento">Selecione o Documento:</label>
        <input type="file" name="vc_doc" class="form-control file">
    </div>
</div>
