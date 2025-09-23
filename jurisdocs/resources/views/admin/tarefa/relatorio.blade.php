@extends('admin.layout.app')
@section('title', 'Relatório de Tarefas')
@section('content')

<div class="page-title">
    <div class="title_left">
        <h3>Relatório de Tarefas</h3>
    </div>
    <div class="title_right">
        <div class="form-group pull-right top_search">
            <a href="{{route('tarefas.index')}}" class="btn btn-primary">Voltar</a>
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
                <form method="POST" action="{{route('tarefas.gerarRelatorio')}}" target="_blank">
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
                                <option value="pendente">Pendente</option>
                                <option value="em curso">Em Curso</option>
                                <option value="concluída">Concluída</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Prioridade</label>
                            <select class="form-control" name="prioridade">
                                <option value="">Todas</option>
                                <option value="Baixa">Baixa</option>
                                <option value="Média">Média</option>
                                <option value="Alta">Alta</option>
                                <option value="Urgente">Urgente</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Membro</label>
                            <select class="form-control" name="membro_id">
                                <option value="">Todos</option>
                                @foreach($users as $user)
                                    <option value="{{$user->id}}">{{$user->nome}}</option>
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
