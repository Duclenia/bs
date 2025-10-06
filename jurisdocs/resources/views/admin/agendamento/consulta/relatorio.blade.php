@extends('admin.layout.app')
@section('title', 'Relatório de Reuniões')
@section('content')

<div class="page-title">
    <div class="title_left">
        <h3>Relatório de Consultas</h3>
    </div>
    <div class="title_right">
        <div class="form-group pull-right top_search">
            <a href="{{route('reuniao.index')}}" class="btn btn-primary">Voltar</a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12 col-sm-12 col-xs-12">
        <div class="x_panel">
            <div class="x_title">
                <h2>Filtros do Relatório</h2>
                <div class="clearfix"></div>
            </div>
            <div class="x_content">
                <form method="POST" action="{{route('consulta.gerarRelatorio')}}" target="_blank">
                    @csrf
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>Data Início</label>
                            <input type="date" class="form-control" name="data_inicio">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Data Fim</label>
                            <input type="date" class="form-control" name="data_fim">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Status</label>
                            <select class="form-control" name="status">
                                <option value="">Todos</option>
                                <option value="OPEN">Aberto</option>
                                <option value="SERVED">Cliente Atendido</option>
                                <option value="CANCEL BY CLIENT">Cancelado pelo Cliente</option>
                                <option value="CANCEL BY ADVOCA">Cancelado pelo Advogado</option>
                                <option value="PENDING">Pendente</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Advogado</label>
                            <select class="form-control" name="advogado_id">
                                <option value="">Todos</option>
                                @foreach($advogados as $advogado)
                                    <option value="{{$advogado->id}}">{{$advogado->nome}} {{$advogado->sobrenome}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-file-pdf-o"></i> Gerar Relatório PDF
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
