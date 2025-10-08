@extends('admin.layout.app')
@section('title', 'Logs de Atividade')

@section('content')
<div class="page-title">
    <div class="title_left">
        <h3>Logs de Atividade - Agenda #{{ $agenda->id }}</h3>
    </div>
</div>

<div class="clearfix"></div>

<div class="row">
    <div class="col-md-12">
        <div class="x_panel">
            <div class="x_title">
                <h2>Histórico de Alterações</h2>
                <div class="clearfix"></div>
            </div>
            
            <div class="x_content">
                @if($logs->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Data/Hora</th>
                                    <th>Usuário</th>
                                    <th>Ação</th>
                                    <th>Detalhes</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($logs as $log)
                                <tr>
                                    <td>{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                                    <td>{{ $log->user->name ?? 'Sistema' }}</td>
                                    <td>
                                        <span class="badge 
                                            @if($log->acao == 'CREATE') badge-success
                                            @elseif($log->acao == 'UPDATE') badge-info
                                            @elseif($log->acao == 'DELETE') badge-danger
                                            @elseif($log->acao == 'STATUS_ALTERADO') badge-warning
                                            @elseif($log->acao == 'ENCAMINHADO') badge-primary
                                            @else badge-secondary
                                            @endif">
                                            {{ $log->acao }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($log->dados_anteriores || $log->dados_novos)
                                            <button class="btn btn-xs btn-info" onclick="showDetails({{ $log->id }})">
                                                Ver Detalhes
                                            </button>
                                            <div id="details-{{ $log->id }}" style="display: none;">
                                                @if($log->dados_anteriores)
                                                    <strong>Antes:</strong>
                                                    <pre>{{ json_encode($log->dados_anteriores, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                @endif
                                                @if($log->dados_novos)
                                                    <strong>Depois:</strong>
                                                    <pre>{{ json_encode($log->dados_novos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                @endif
                                            </div>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>{{ $log->ip_address ?? '-' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-info">
                        Nenhum log de atividade encontrado para esta agenda.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
function showDetails(logId) {
    const details = document.getElementById('details-' + logId);
    if (details.style.display === 'none') {
        details.style.display = 'block';
    } else {
        details.style.display = 'none';
    }
}
</script>
@endsection