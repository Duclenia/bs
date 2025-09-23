<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Relatório de Reuniões</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        .header { text-align: center; margin-bottom: 30px; }
        .filters { margin-bottom: 20px; background: #f5f5f5; padding: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Relatório de Reuniões</h1>
        <p>Gerado em: {{ date('d/m/Y H:i') }}</p>
    </div>

    <div class="filters">
        <h3>Filtros Aplicados:</h3>
        @if(isset($filtros['data_inicio']) && $filtros['data_inicio'])
            <p><strong>Data Início:</strong> {{ date('d/m/Y', strtotime($filtros['data_inicio'])) }}</p>
        @endif
        @if(isset($filtros['data_fim']) && $filtros['data_fim'])
            <p><strong>Data Fim:</strong> {{ date('d/m/Y', strtotime($filtros['data_fim'])) }}</p>
        @endif
        @if(isset($filtros['status']) && $filtros['status'])
            <p><strong>Status:</strong> {{ $filtros['status'] }}</p>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Entidade</th>
                <th>Data/Hora</th>
                <th>Cliente</th>
                <th>Advogado</th>
                <th>Motivo</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reunioes as $reuniao)
                <tr>
                    <td>{{ $reuniao->vc_entidade }}</td>
                    <td>{{ date('d/m/Y H:i', strtotime($reuniao->data . ' ' . $reuniao->hora)) }}</td>
                    <td>{{ $reuniao->instituicao ?: $reuniao->cliente_nome . ' ' . $reuniao->cliente_sobrenome }}</td>
                    <td>{{ $reuniao->advogado_nome }} {{ $reuniao->advogado_sobrenome }}</td>
                    <td>{{ $reuniao->vc_motivo }}</td>
                    <td>{{ $reuniao->activo }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center;">Nenhuma reunião encontrada com os filtros aplicados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div style="margin-top: 30px; text-align: center; font-size: 10px; color: #666;">
        <p>Total de reuniões: {{ count($reunioes) }}</p>
    </div>
</body>
</html>