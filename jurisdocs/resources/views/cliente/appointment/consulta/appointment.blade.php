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

                                    <a href="{{route('cliente.consulta.create')}}" class="btn btn-primary">
                                        <i class="fa fa-plus"></i> Agendar
                                    </a>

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

                        <table id="Appointmentdatatable" class="table appointment_table"
                            data-url="{{ route('cliente.appointmentConsulta.list') }}">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>{{ __('Client Name') }}</th>
                                    <th width="10%">Advogado</th>
                                    <th width="20%">Area de Consulta</th>
                                    <th width="10%">{{ __('Date') }}</th>
                                    <th>Estado (pagamento)</th>
                                    <th data-orderable="false">Estado (Consulta)</th>
                                    <th data-orderable="false">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="uploadModal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Upload de Comprovativo</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="uploadForm" enctype="multipart/form-data">
                            <input type="hidden" id="uploadConsultaId" name="consulta_id">

                            <div class="form-group">
                                <label>Comprovativo (PDF) <span class="text-danger">*</span></label>
                                <input type="file" class="form-control" id="comprovativo" name="comprovativo"
                                    accept=".pdf" required>
                                <small class="text-muted">Apenas arquivos PDF são aceitos (máx. 10MB)</small>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-success" id="btnUploadComprovativo">Enviar
                            Comprovativo</button>
                    </div>
                </div>
            </div>
        </div>
    </div>



    <input type="hidden" name="token-value" id="token-value" value="{{ csrf_token() }}">
    <input type="hidden" name="date_format_datepiker" id="date_format_datepiker" value="{{ $date_format_datepiker }}">
    <input type="hidden" name="common_change_state" id="common_change_state" value="{{ url('common_change_state') }}">

@endsection

@push('js')
    <script src="{{ asset('assets/admin/jquery-confirm-master/js/jquery-confirm.js') }}"></script>
    <script src="{{ asset('assets/js/appointment/appointmentConsulta-datatable.js') }}"></script>
    <script>
        window.routes = {
            getAdvogados: '{{ route('consulta.getAdvogados') }}',
            blockedDates: '{{ route('horario_advogado.blockedDates', '') }}',
            availableTimes: '{{ route('horario_advogado.availableTimesByAdvogado', ['advogado_id' => '__ADVOGADO__', 'date' => '__DATA__']) }}',
            encaminhar: '{{ route('agenda.encaminhar') }}',
            uploadComprovativo: '{{ route('agenda.uploadComprovativo') }}'
        };
    </script>
    <script src="{{ asset('assets/js/appointment/upload-Payment.js') }}"></script>
@endpush
