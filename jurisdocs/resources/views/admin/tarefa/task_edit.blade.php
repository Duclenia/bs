@extends('admin.layout.app')
@section('title','Editar tarefa')
@section('content')

<div class="page-title">
    <div class="title_left">
        <h3>Editar tarefa </h3>
    </div>

    <div class="title_right">
        <div class="form-group pull-right top_search">
            <a href="{{route('tarefas.index')}}" class="btn btn-primary">{{__('Back')}}</a>
        </div>
    </div>

</div>

<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
        @include('component.error')
        <div class="x_panel">
            <form id="add_client" name="add_client" role="form" method="POST" autocomplete="nope"
                  action="{{route('tarefas.update',encrypt($task->id))}}">
                {{ csrf_field() }}
                <input name="_method" type="hidden" value="PATCH">
                <div class="x_content">

                    <div class="row">

                        <div class="col-md-4 col-sm-12 col-xs-12 form-group">
                            <label for="task_subject">{{__('Subject')}} <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="task_subject" name="task_subject" value="{{old('task_subject', $task->task_subject ?? null) }}" autocomplete="off">
                        </div>

                        <div class="col-md-4 col-sm-12 col-xs-12 form-group">
                            <label for="start_date">Data de realiza&ccedil;&atilde;o <span class="text-danger">*</span></label>
                            <input type="text" readonly="" class="form-control dateFrom"
                                   id="start_date" name="start_date"

                                   value="{{ date($date_format_laravel, strtotime($task->inicio)) }}">
                        </div>

                        <div class="col-md-4 col-sm-12 col-xs-12 form-group">
                            <label for="hora_inicio">Hora de in&iacute;cio <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="hora_inicio" name="hora_inicio" required value="{{old('hora_inicio', $task->hora_inicio ?? null)}}">
                        </div>
                    </div>

                    <div class="row">

                        <div class="col-md-4 col-sm-12 col-xs-12 form-group">
                            <label for="hora_fim">Hora de t&eacute;rmino</label>
                            <input type="text" name="hora_termino" class="form-control" id="hora_termino" value="{{old('hora_termino', $task->hora_termino ?? null)}}">
                        </div>

                        <div class="col-md-4 col-sm-12 col-xs-12 form-group">
                            <label for="project_status_id">Estado <span class="text-danger">*</span></label>
                            <select class="form-control" id="project_status_id" name="project_status_id">
                                <option value="">Seleccionar estado</option>
                                @foreach(getTaskStatusList()  as $key=>$val)
                                <option value="{{$key}}"
                                        @if(isset($task) && $task->project_status == $key) selected="" @endif
                                        >{{$val}}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 col-sm-12 col-xs-12 form-group">
                            <label for="priority">{{__('Priority')}} <span class="text-danger">*</span></label>
                            <select class="form-control" id="priority" name="priority">
                                <option value="">Seleccionar prioridade</option>
                                @foreach(getTaskPriorityList() as $key=>$val)
                                <option value="{{$key}}"
                                        @if(isset($task) && $task->prioridade == $key) selected="" @endif
                                        >{{$val}}</option>
                                @endforeach
                            </select>
                        </div>

                    </div>

                    <div class="row">

                        <div class="col-md-4 col-sm-12 col-xs-12 form-group">
                            <label for="fullname">Respons&aacute;vel <span class="text-danger">*</span></label>

                            <select multiple class="form-control" id="assigned_to" name="assigned_to[]">
                                <option value="">Seleccionar</option>
                                @foreach($users as $key=>$val)
                                <option value="{{$val->id}}"
                                        @if(in_array($val->id, $user_ids))
                                        selected=""
                                        @endif
                                        >{{mb_strtoupper($val->nome.' '.$val->sobrenome)}}</option>
                                @endforeach
                            </select>

                        </div>

                        <div class="col-md-4 col-sm-12 col-xs-12 form-group">
                            <label for="fullname">Relacionada a</label>
                            <select  class="form-control selct2-width-100" id="related" name="related">
                                <option value="">Seleccionar</option>
                                <option value="case"
                                        @if(isset($task) && $task->rel_type=='case') selected="" @endif
                                        >Processo</option>
                                <option value="reuniao"
                                        @if(isset($task) && $task->rel_type=='reuniao') selected="" @endif
                                        >Reunião</option>
                                <option value="consulta"
                                        @if(isset($task) && $task->rel_type=='consulta') selected="" @endif
                                        >Consulta</option>
                                <option value="other"
                                        @if(isset($task) && $task->rel_type=='other') selected="" @endif
                                        >Outro</option>
                            </select>
                        </div>


                @php
                $caseStyle = ($task->rel_type=="case")? '' : 'hide';
                $reuniaoStyle = ($task->rel_type=="reuniao")? '' : 'hide';
                $consultaStyle = ($task->rel_type=="consulta")? '' : 'hide';
                @endphp

                <div class="col-md-4 col-sm-12 col-xs-12 form-group task_selection {{ $caseStyle }}" id="case_selection">
                    <label for="related_id">Processo</label>
                    <select class="form-control selct2-width-100" id="related_id" name="related_id">
                        <option value="">Seleccionar</option>
                        @foreach($cases as $key=>$val)
                        <option value="{{$val->id}}"
                                @if(isset($task) && $task->rel_id == $val->id) selected="" @endif>
                            <strong>{{($val->tipo_cliente == '2') ?  $val->nome.' '.$val->sobrenome : $val->instituicao }}</strong><br>
                            <div>{{ 'No - '.$val->no_interno.'BSA' }}</div>
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 col-sm-12 col-xs-12 form-group task_selection {{ $reuniaoStyle }}" id="reuniao_selection">
                    <label for="reuniao_id">Reunião</label>
                    <select name="related_id" class="form-control selct2-width-100" id="reuniao_id">
                        <option value="">Seleccionar</option>
                        @foreach($reunioes as $reuniao)
                        <option value="{{$reuniao->id}}"
                                @if(isset($task) && $task->rel_id == $reuniao->id) selected="" @endif>
                            {{$reuniao->vc_entidade}} - {{date('d/m/Y H:i', strtotime($reuniao->data . ' ' . $reuniao->hora))}}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4 col-sm-12 col-xs-12 form-group task_selection {{ $consultaStyle }}" id="consulta_selection">
                    <label for="consulta_id">Consulta</label>
                    <select name="related_id" class="form-control selct2-width-100" id="consulta_id">
                        <option value="">Seleccionar</option>
                        @foreach($consultas as $consulta)
                        <option value="{{$consulta->id}}"
                                @if(isset($task) && $task->rel_id == $consulta->id) selected="" @endif>
                            {{$consulta->vc_tipo}} - {{date('d/m/Y H:i', strtotime($consulta->data . ' ' . $consulta->hora))}}
                        </option>
                        @endforeach
                    </select>
                </div>
        </div>

        <div class="row">
            <div class="col-md-12 col-sm-12 col-xs-12 form-group">
                <label for="task_description">{{__('Description')}}</label>
                <textarea class="form-control" id="task_description"
                          name="task_description">{{old('task_description', $task->description  ?? null)}}</textarea>
            </div>
        </div>

        <div class="form-group pull-right">
            <div class="col-md-12 col-sm-6 col-xs-12">
                <a class="btn btn-danger" href="{{ route('tarefas.index') }}">{{__('Cancel')}}</a>
                <button type="submit" class="btn btn-success">
                    <i class="fa fa-save" id="show_loader"></i>&nbsp;{{__('Save')}}
                </button>
            </div>
        </div>

    </div>
</form>
</div>

</div>
</div>

<input type="hidden" name="select2Case"
       id="select2Case"
       value="{{route('select2Case') }}">

<input type="hidden" name="select2Reuniao"
       id="select2Reuniao"
       value="{{route('select2Reuniao') }}">

<input type="hidden" name="select2Consulta"
       id="select2Consulta"
       value="{{route('select2Consulta') }}">

<input type="hidden" name="date_format_datepiker"
       id="date_format_datepiker"
       value="{{$date_format_datepiker}}">
@endsection

@push('js')
<script src="{{asset('assets/admin/js/selectjs.js')}}"></script>
<script src="{{asset('assets/js/tarefa/task-validation.js')}}"></script>
@endpush
