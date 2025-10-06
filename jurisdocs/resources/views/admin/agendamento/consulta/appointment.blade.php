@extends('admin.layout.app')
@section('title', 'Agenda')
@push('style')
    <link rel="stylesheet" type="text/css" href="{{ asset('assets/admin/jquery-confirm-master/css/jquery-confirm.css') }}">
@endpush
@section('content')
    <div class="">

     <div class="page-title">
            <div class="title_left">
                <h3>Agendamento de Consulta</h3>
            </div>
            <div class="title_right">

            </div>
        </div>

        <div class="clearfix"></div>

        <div class="row">
            <div class="col-md-12 col-sm-12 col-xs-12">

                <div class="x_panel">

                    <div class="x_title">
                        <div class="row">
                            <div class="col-md-2">
                                @if(auth()->user()->can('appointment_add'))
                                    <a href="{{route('consulta.create')}}" class="btn btn-primary">
                                        <i class="fa fa-plus"></i> Agendar
                                    </a>
                                @endif
                            </div>
                            <div class="col-md-10 text-right">
                                <div class="form-inline pull-right">
                                    <div class="form-group" style="margin-right: 10px;">
                                        <label for="date_from" style="margin-right: 5px;">De:</label>
                                        <input type="text" class="form-control dateFrom" id="date_from" autocomplete="off" readonly="" style="width: 120px;">
                                    </div>
                                    <div class="form-group" style="margin-right: 10px;">
                                        <label for="date_to" style="margin-right: 5px;">Até:</label>
                                        <input type="text" class="form-control dateTo" id="date_to" autocomplete="off" readonly="" style="width: 120px;">
                                    </div>
                                    <button class="btn btn-danger" type="button" id="btn_clear" name="btn_clear" style="margin-right: 5px;">
                                        {{ __('Clear') }}
                                    </button>
                                    <button type="submit" id="search" class="btn btn-success">
                                        <i class="fa fa-search"></i>&nbsp;{{ __('Search') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="clearfix"></div>
                    </div>

                    <div class="x_content">

                        <table id="Appointmentdatatable" class="table appointment_table text-center"
                            data-url="{{ route('appointmentConsulta.list') }}">
                            <thead>
                                <tr>
                                    <th class="text-center">No</th>
                                    <th class="text-center" width="15%" >{{ __('Client') }}</th>
                                    <th class="text-center" width="15%">Advogado</th>
                                    <th class="text-center" width="25%">Area de Consulta</th>
                                    <th class="text-center" width="25%">{{ __('Date') }}</th>
                                    <th class="text-center" width="25%">Estado (Consulta)</th>
                                    <th class="text-center" width="25%" data-orderable="false">Estado (Pagamento)</th>
                                    <th class="text-center" data-orderable="false">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <div id="load-modal"></div>

    <div class="modal fade" id="modal-common" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content" id="show_modal">
            </div>
        </div>
    </div>

    <div class="modal fade" id="forwardModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Encaminhar para Outro Advogado</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form>
                        <input type="hidden" id="consultaId">
                        <div class="form-group">
                            <label>Novo Advogado <span class="text-danger">*</span></label>
                            <select class="form-control" id="novoAdvogado" required>
                                <option value="">Selecionar Advogado</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Nova Data <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="novaData" readonly required>
                        </div>
                        <div class="form-group">
                            <label>Novo Horário <span class="text-danger">*</span></label>
                            <select class="form-control" id="novoHorario" required>
                                <option value="">Selecionar horário</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Motivo do Encaminhamento</label>
                            <textarea class="form-control" name="motivo" rows="3" placeholder="Descreva o motivo do encaminhamento..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" id="btnConfirmarEncaminhamento">Confirmar
                        Encaminhamento</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="rescheduleModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Reagendar Reunião</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form>
                        <input type="hidden" id="rescheduleAgendaId">
                        <input type="hidden" id="rescheduleAdvogado">
                        <input type="hidden" id="rescheduleStatus">
                        <div class="form-group">
                            <label>Advogado</label>
                            <input type="text" class="form-control" id="rescheduleAdvogadoNome" readonly>
                        </div>
                        <div class="form-group">
                            <label>Nova Data <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="rescheduleData" readonly required>
                        </div>
                        <div class="form-group">
                            <label>Novo Horário <span class="text-danger">*</span></label>
                            <select class="form-control" id="rescheduleHorario" required>
                                <option value="">Selecionar horário</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-success" id="btnConfirmarReagendamento">Confirmar
                        Reagendamento</button>
                </div>
            </div>
        </div>
    </div>


    <input type="hidden" name="token-value" id="token-value" value="{{ csrf_token() }}">
    <input type="hidden" name="date_format_datepiker" id="date_format_datepiker" value="{{ $date_format_datepiker }}">
    <input type="hidden" name="common_change_state" id="common_change_state" value="{{ url('common_change_state') }}">

@endsection

@push('js')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/pt.js"></script>

    <script src="{{ asset('assets/admin/jquery-confirm-master/js/jquery-confirm.js') }}"></script>
    <script src="{{ asset('assets/js/appointment/appointmentConsulta-datatable.js') }}"></script>

    <script>
        window.routes = {
            getAdvogados: '{{ route('consulta.getAdvogados') }}',
            blockedDates: '{{ route('horario_advogado.blockedDates', '') }}',
            availableTimes: '{{ route('horario_advogado.availableTimesByAdvogado', ['advogado_id' => '__ADVOGADO__', 'date' => '__DATA__']) }}',
            encaminhar: '{{ route('agenda.encaminhar') }}',
            uploadComprovativo: '{{ route('agenda.uploadComprovativo') }}',
            agendaDetails: '{{ url('admin/agenda') }}',
            reagendar: '{{ url('admin/agenda/reagendar') }}'
        };
    </script>

    <script src="{{ asset('assets/js/appointment/forward-lawyer.js') }}"></script>
    <script src="{{ asset('assets/js/appointment/upload-Payment.js') }}"></script>
@endpush
