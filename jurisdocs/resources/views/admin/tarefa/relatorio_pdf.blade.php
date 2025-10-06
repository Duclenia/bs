<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Relatório de Tarefas</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
        }

        .header {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
        }

        .header-content {
            margin-left: 260px;
        }

        .filters {
            margin-bottom: 20px;
            background: #f5f5f5;
            padding: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }

        .status-pendente {
            color: #007bff;
        }

        .status-em-curso {
            color: #17a2b8;
        }

        .status-concluida {
            color: #28a745;
        }

        .prioridade-baixa {
            color: #007bff;
        }

        .prioridade-media {
            color: #17a2b8;
        }

        .prioridade-alta {
            color: #dc3545;
        }

        .prioridade-urgente {
            color: #dc3545;
            font-weight: bold;
        }
    </style>
</head>

<body>
    <div class="col-md-12">
        <div class="row">
            <div class="col-md-6">
                <img src="{{ public_path('uploads/logosistema.png') }}" alt="Logo">
            </div>
            
            <div class="col-md-6">
                <div class="header-content">
                    <h1>Relatório de Tarefas</h1>
                    <p>Gerado em: {{ date('d/m/Y H:i') }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="filters">
        <h3>Filtros Aplicados:</h3>
        @if (isset($filtros['data_inicio']) && $filtros['data_inicio'])
            <p><strong>Data Início:</strong> {{ date('d/m/Y', strtotime($filtros['data_inicio'])) }}</p>
        @endif
        @if (isset($filtros['data_fim']) && $filtros['data_fim'])
            <p><strong>Data Fim:</strong> {{ date('d/m/Y', strtotime($filtros['data_fim'])) }}</p>
        @endif
        @if (isset($filtros['status']) && $filtros['status'])
            <p><strong>Status:</strong> {{ ucfirst($filtros['status']) }}</p>
        @endif
        @if (isset($filtros['prioridade']) && $filtros['prioridade'])
            <p><strong>Prioridade:</strong> {{ $filtros['prioridade'] }}</p>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Assunto</th>
                <th>Data/Hora</th>
                <th>Estado</th>
                <th>Prioridade</th>
                <th>Membro</th>
                <th>Tipo</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tarefas as $tarefa)
                <tr>
                    <td>{{ $tarefa->task_subject }}</td>
                    <td>{{ date('d/m/Y H:i', strtotime($tarefa->inicio . ' ' . $tarefa->hora_inicio)) }}</td>
                    <td class="status-{{ str_replace(' ', '-', strtolower($tarefa->project_status)) }}">
                        {{ ucfirst($tarefa->project_status) }}
                    </td>
                    <td class="prioridade-{{ strtolower($tarefa->prioridade) }}">
                        {{ $tarefa->prioridade }}
                    </td>
                    <td>{{ $tarefa->nome . ' ' . $tarefa->sobrenome }}</td>
                    <td>
                        @if ($tarefa->rel_type == 'reuniao')
                            Reunião
                        @elseif($tarefa->rel_type == 'consulta')
                            Consulta
                        @elseif($tarefa->rel_type == 'case')
                            Processo
                        @else
                            {{ ucfirst($tarefa->rel_type) }}
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center;">Nenhuma tarefa encontrada com os filtros aplicados.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 30px; text-align: center; font-size: 10px; color: #666;">
        <p>Total de tarefas: {{ count($tarefas) }}</p>
    </div>
</body>

</html>
