@extends('admin.layout.app')
@section('title', 'Detalhes da Consulta')

<style>
    .alert-inf {
        color: #0d0d0e;
        background-color: #ffff;
        border-color: #013a46;
    }
</style>

@section('content')
    <div class="page-title">
        <div class="title_left">
            <h3>Detalhes da Consulta</h3>
        </div>
        <div class="title_right">
            <div class="form-group pull-right top_search">
                <a href="{{ route('cliente.consulta.index') }}" class="btn btn-primary">Voltar</a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="x_panel">
                <div class="x_title">
                    <h2><i class="fa fa-calendar"></i> Dados da Consulta</h2>
                    <div class="clearfix"></div>
                </div>
                <div class="x_content">
                    <table class="countries_list">
                        <tbody>
                            <tr>
                                <th width="20%">Tipo:</th>
                                <td>{{ $appointment->vc_tipo }}</td>
                            </tr>
                            <tr>
                                <th>Área:</th>
                                <td>{{ $appointment->vc_area }}</td>
                            </tr>
                            <tr>
                                <th>Data:</th>
                                <td>{{ date('d/m/Y', strtotime($appointment->data)) }}</td>
                            </tr>
                            <tr>
                                <th>Hora:</th>
                                <td>{{ date('H:i', strtotime($appointment->hora)) }}</td>
                            </tr>
                            <tr>
                                <th>Plataforma:</th>
                                <td>{{ $appointment->vc_plataforma ?: '-' }}</td>
                            </tr>
                            @if ($appointment->join_url)
                                <tr>
                                    <th>Link da Consulta:</th>
                                    <td><a href="{{ $appointment->join_url }}"
                                            target="_blank">{{ Str::limit($appointment->join_url, 45, '...') }}</a></td>
                                </tr>
                            @endif
                            @if ($appointment->start_url)
                                <tr>
                                    <th>Link do Host:</th>
                                    <td><a href="{{ $appointment->start_url }}"
                                            target="_blank">{{ Str::limit($appointment->start_url, 45, '...') }}</a></td>
                                </tr>
                            @endif
                            <tr>
                                <th>Nota:</th>
                                <td>{{ $appointment->vc_nota ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th>Termo Aceito:</th>
                                <td>{{ $appointment->it_termo ? 'Sim' : 'Não' }}</td>
                            </tr>
                            <tr>
                                <th>Envio de Documentos:</th>
                                <td>{{ $appointment->it_envDocs ? 'Sim' : 'Não' }}</td>
                            </tr>
                            @if ($appointment->vc_caminho_documento)
                                <tr>
                                    <th>Documento:</th>
                                    <td>
                                        <a href="{{ asset('storage/' . $appointment->vc_caminho_documento) }}"
                                            target="_blank" class="btn btn-sm btn-info">
                                            <i class="fa fa-file-pdf-o"></i> Ver Documento
                                        </a>
                                    </td>
                                </tr>
                            @endif
                            <tr>
                                <th>Status:</th>
                                <td>
                                    @if ($appointment->activo == 'OPEN')
                                        <span class="badge badge-success">Aberto</span>
                                    @elseif($appointment->activo == 'CANCEL BY CLIENT')
                                        <span class="badge badge-warning">Cancelado pelo cliente</span>
                                    @elseif($appointment->activo == 'CANCEL BY ADVOCA')
                                        <span class="badge badge-danger">Cancelado pelo advogado</span>
                                    @elseif($appointment->activo == 'SERVED')
                                        <span class="badge badge-primary">Cliente Atendido</span>
                                    @elseif($appointment->activo == 'TO FORWARD')
                                        <span class="badge badge-info">Encaminhado</span>
                                    @elseif($appointment->activo == 'PENDING')
                                        <span class="badge badge-secondary">Pendente</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Observação:</th>
                                <td>{{ $appointment->observacao ?? '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($appointment->cliente_nome || $appointment->cliente_instituicao)
                <div class="x_panel">
                    <div class="x_title">
                        <h2><i class="fa fa-user"></i> Informações do Cliente</h2>
                        <div class="clearfix"></div>
                    </div>
                    <div class="x_content">
                        <table class="countries_list">
                            <tbody>
                                <tr>
                                    <th width="20%">Nome:</th>
                                    <td>{{ $appointment->cliente_nome }} {{ $appointment->cliente_sobrenome }}</td>
                                </tr>
                                @if ($appointment->cliente_instituicao)
                                    <tr>
                                        <th>Instituição:</th>
                                        <td>{{ $appointment->cliente_instituicao }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <th>Telefone:</th>
                                    <td>{{ $appointment->telefone }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($appointment->advogado_nome)
                <div class="x_panel">
                    <div class="x_title">
                        <h2><i class="fa fa-user-md"></i> Informações do Advogado</h2>
                        <div class="clearfix"></div>
                    </div>
                    <div class="x_content">
                        <table class="countries_list">
                            <tbody>
                                <tr>
                                    <th width="20%">Nome:</th>
                                    <td>{{ $appointment->advogado_nome }} {{ $appointment->advogado_sobrenome }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="x_panel">
                <div class="x_title">
                    <h2><i class="fa fa-tasks"></i> Membros da Consulta</h2>
                    <div class="clearfix"></div>
                </div>
                <div class="x_content">
                    <table class="table table-striped" id="tarefasTable">
                        <thead>
                            <tr>
                                <th>Assunto</th>
                                <th>Membro</th>
                                <th>Status</th>
                                <th>Prioridade</th>
                            </tr>
                        </thead>
                        <tbody id="tarefasTableBody">
                            <!-- Tarefas serão carregadas aqui via AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <!-- Informações do Pagamento -->
            @if ($appointment->custo)
                <div class="x_panel">
                    <div class="x_title">
                        <h2><i class="fa fa-credit-card"></i> Pagamento</h2>
                        <div class="clearfix"></div>
                    </div>
                    <div class="x_content">
                        <table class="countries_list">
                            <tbody>
                                @if ($appointment->custo)
                                    <tr>
                                        <th>Valor:</th>
                                        <td class="text-success">
                                            <strong>{{ number_format($appointment->custo, 2, ',', '.') }}
                                                AOA</strong>
                                        </td>
                                    </tr>
                                @endif
                                @if ($appointment->payment_type)
                                    <tr>
                                        <th>Forma:</th>
                                        <td>{{ ucfirst($appointment->payment_type) }}</td>
                                    </tr>
                                @endif
                                @if ($appointment->reference_number)
                                    <tr>
                                        <th>Referência:</th>
                                        <td>{{ $appointment->reference_number }}</td>
                                    </tr>
                                @endif
                                @if ($appointment->status)
                                    <tr>
                                        <th>Status:</th>
                                        <td>
                                            @if ($appointment->status == 'Aprovado')
                                                <span class="badge badge-success">Aprovado</span>
                                            @elseif ($appointment->status == 'Rejeitado')
                                                <span class="badge badge-danger">Rejeitado</span>
                                            @else
                                                <span class="badge badge-warning">Pendente</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                                @if ($appointment->created_at)
                                    <tr>
                                        <th>Data:</th>
                                        <td>{{ date('d/m/Y H:i', strtotime($appointment->created_at)) }}</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                        @if ($appointment->comprovativo)
                            <div class="text-center mt-3">
                                <a href="{{ url('jurisdocs/storage/app/public/' . $appointment->comprovativo) }}"
                                    target="_blank" class="btn btn-success btn-block"
                                    style="background-color: #2c4f81; border-color: #2c4f81;">
                                    <i class="fa fa-download mr-2"></i>Baixar Comprovativo
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Notas -->
            <div class="x_panel">
                <div class="x_title">
                    <h2><i class="fa fa-sticky-note"></i> Notas</h2>
                    <div class="clearfix"></div>
                </div>
                <div class="x_content">
                    <button class="btn btn-primary btn-sm mb-3" onclick="toggleNotaForm()">
                        <i class="fa fa-plus mr-2"></i>Adicionar Nota
                    </button>

                    <div id="notaForm" style="display: none;" class="mb-3">
                        <form id="addNotaForm">
                            <div class="form-group">
                                <textarea class="form-control" id="notaText" rows="3" placeholder="Digite sua nota aqui..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-success btn-sm">
                                <i class="fa fa-save mr-2"></i>Salvar
                            </button>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="toggleNotaForm()">
                                Cancelar
                            </button>
                        </form>
                    </div>

                    <div id="notasList">
                        <!-- Notas serão carregadas aqui via AJAX -->
                    </div>
                </div>
            </div>

            <!-- Ações -->
            <div class="x_panel">
                <div class="x_title">
                    <h2><i class="fa fa-cogs"></i> Acções</h2>
                    <div class="clearfix"></div>
                </div>
                <div class="x_content">
                    <div class="d-grid gap-3">
                        <a href="{{ route('consulta.edit', encrypt($appointment->id_agenda)) }}" class="btn btn-outline-primary">
                            <i class="fa fa-edit mr-2"></i>Editar
                        </a>
                        @if ($appointment->activo == 'OPEN')
                            <button class="btn btn-outline-secondary" onclick="cancelarAgenda({{ $appointment->id_agenda }})">
                                <i class="fa fa-times mr-2"></i>Cancelar Agenda
                            </button>
                            <button class="btn btn-outline-secondary"
                                onclick="reagendarConsulta({{ $appointment->id_agenda }})">
                                <i class="fa fa-calendar mr-2"></i>Reagendar
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleNotaForm() {
            const form = document.getElementById('notaForm');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
            if (form.style.display === 'block') {
                document.getElementById('notaText').focus();
            }
        }

        document.getElementById('addNotaForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const nota = document.getElementById('notaText').value.trim();
            if (nota) {
                fetch('{{ route('consulta.addNota', $appointment->id_agenda) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            nota: nota
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            loadNotas();
                            document.getElementById('notaText').value = '';
                            toggleNotaForm();
                        }
                    });
            }
        });

        function loadTarefas() {
            fetch('{{ route('consulta.getTarefas', $appointment->id_agenda) }}')
                .then(response => response.json())
                .then(data => {

                    const tbody = document.getElementById('tarefasTableBody');
                    tbody.innerHTML = '';
                    if (data.length === 0) {
                        tbody.innerHTML =
                            '<tr><td colspan="4" class="text-center text-muted">Nenhum membro atribuído a esta consulta.</td></tr>';
                        return;
                    }
                    data.forEach(tarefa => {

                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>${tarefa.task_subject}</td>
                            <td>${tarefa.membro_nome} ${tarefa.membro_sobre}</td>
                            <td><span class="badge badge-info">${tarefa.project_status}</span></td>
                            <td><span class="badge badge-warning">${tarefa.prioridade}</span></td>
                        `;
                        tbody.appendChild(row);
                    });
                });
        }

        function loadNotas() {
            fetch('{{ route('consulta.getNotas', $appointment->id_agenda) }}')
                .then(response => response.json())
                .then(data => {
                    const notasList = document.getElementById('notasList');
                    notasList.innerHTML = '';
                    data.forEach(nota => {
                        const notaDiv = document.createElement('div');
                        notaDiv.className = 'card mb-2';
                        notaDiv.style.border = '2px solid #007bff';
                        notaDiv.style.borderRadius = '4px';
                        notaDiv.style.marginBottom = '14px';
                        notaDiv.innerHTML = `
                            <div class="card-body py-2" style="padding: 12px;">
                                <p class="mb-2">${nota.nota}</p>
                                <div class="text-right">
                                    <small class="text-muted">${nota.created_at} - ${nota.user_name}</small>
                                </div>
                            </div>
                        `;
                        notasList.appendChild(notaDiv);
                    });
                });
        }

        function cancelarAgenda(id) {
            if (confirm('Tem certeza que deseja cancelar esta agenda?')) {
                console.log('Cancelar agenda ID:', id);
            }
        }

        function reagendarConsulta(id) {
            console.log('Reagendar consulta ID:', id);
        }

        document.addEventListener('DOMContentLoaded', function() {
            loadTarefas();
            loadNotas();
        });
    </script>
@endsection
