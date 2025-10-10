@extends('admin.layout.app')
@section('title', 'Logs de Atividade')

@section('content')
<div class="page-title">
    <div class="title_left">
        <h3>Logs de Atividade do Sistema</h3>
    </div>
</div>

<div class="clearfix"></div>

<div class="row">
    <div class="col-md-12">
        <div class="x_panel">
            <div class="x_content">
                @if($logs->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Data/Hora</th>
                                    <th>Usuário</th>
                                    <th>Ação</th>
                                    <th>Descrição</th>
                                    <th>Dispositivo</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($logs as $log)
                                <tr>
                                    <td>{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                    <td>{{ $log->user->name ?? 'Sistema' }}</td>
                                    <td>
                                        <span class="badge badge-info">{{ $log->acao }}</span>
                                    </td>
                                    <td>{{ $log->descricao }}</td>
                                    <td>{{ Str::limit($log->dispositivo, 30) ?? '-' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-info">
                        Nenhum log de atividade encontrado.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection