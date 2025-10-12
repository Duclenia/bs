<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Requests\StoreAppointment;
use App\Http\Controllers\Controller;
use App\Models\{Cliente, Agenda, AgendaNotificacao, Pais, Provincia, TipoDocumento, TipoPessoa};
use App\Helpers\LogActivity;
use App\Models\ActivityLog;

use App\Services\ZoomService;
use App\Traits\DatatablTrait;
use Gate;
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller
{

    use DatatablTrait;
    private $cliente;
    private $agendaReuniao;
    private $agendaConsulta;
    private $clienteAgenda;


    public function __construct(
        Cliente $cliente,
        ClienteController $client,
        AppointmentReuniaoController $ar,
        AppointmentConsultaController $ac

    ) {
        $this->cliente = $cliente;
        $this->agendaReuniao = $ar;
        $this->agendaConsulta = $ac;
        $this->clienteAgenda = $client;
    }

    public function index()
    {
        if (Gate::denies('appointment_list'))
            return back();
        return view('admin.appointment.appointment');
    }

    public function create()
    {
        if (Gate::denies('appointment_add'))
            return back();

        $data['client_list'] = $this->cliente->where('activo', 'S')->get();
        $data['country'] = Pais::all();
        $data['state'] = Provincia::all();
        $data['tipospessoas'] = TipoPessoa::all();
        $data['tiposdocumentos'] = TipoDocumento::all();
        $data['servico_reuniao'] = \App\Models\Servico::where('nome', 'LIKE', '%reuniao%')->where('activo', 'S')->first();

        return view('admin.agendamento.reuniao.appointment_create', $data);
    }

    public function create_consulta()
    {
        if (Gate::denies('appointment_add'))
            return back();

        $data['client_list'] = $this->cliente->where('activo', 'S')->get();
        $data['country'] = Pais::all();
        $data['state'] = Provincia::all();
        $data['tipospessoas'] = TipoPessoa::all();
        $data['tiposdocumentos'] = TipoDocumento::all();
        $data['servico_consulta'] = \App\Models\Servico::where('nome', 'LIKE', '%consulta%')->where('activo', 'S')->first();

        return view('admin.agendamento.consulta.appointment_create', $data);
    }

    public function getMobileno(Request $request)
    {
        $data = $this->cliente->findOrFail($request->id);
        return $data;
    }

    public function checkAppointmentExists(Request $request)
    {
        try {
            $cliente_id = $request->cliente_id;
            $advogado_id = $request->advogado_id;
            $data = $request->data;

            if (!$cliente_id || !$advogado_id || !$data) {
                return response()->json(['exists' => false]);
            }

            $exists = Agenda::where('cliente_id', $cliente_id)
                ->where('advogado_id', $advogado_id)
                ->whereDate('data', date('Y-m-d', strtotime($data)))
                ->where('activo', '!=', 'CANCEL BY CLIENT')
                ->where('activo', '!=', 'CANCEL BY ADVOCA')
                ->where('activo', '!=', 'CANCEL BY ADVOCATE')
                ->exists();

            return response()->json(['exists' => $exists]);
        } catch (\Exception $e) {
            return response()->json(['exists' => false, 'error' => $e->getMessage()]);
        }
    }

    public function store(StoreAppointment $request)
    {
        try {
            $agenda = $this->criarAgenda($request);

            // Criar corpo de email para novo agendamento
            $emailPadrao = $this->criarCorpoEmailNovoAgendamento($agenda->id);


            $clienteNome = $agenda->cliente;
            $advogadoNome = $agenda->advogado->admin->pessoasingular;
            $dataFormatada = date('d/m/Y H:i', strtotime($agenda->data . '' . $agenda->hora));

            if ($request->type_agenda == "reuniao") {
                $mensagem = "Novo agendamento de reunião criado para {$clienteNome->nome} com o advogado {$advogadoNome->nome} {$advogadoNome->sobrenome} em {$dataFormatada}";
                $titulo = "Novo Agendamento - Reunião";
                \App\Models\AgendaNotificacao::criarNotificacao($agenda->id, 'novo_agendamento', $mensagem, $titulo, $emailPadrao);
                return $this->agendaReuniao->store($agenda, $request);
            } else {
                $mensagem = "Novo agendamento de consulta criado para {$clienteNome->nome} com o advogado {$advogadoNome->nome} {$advogadoNome->sobrenome} em {$dataFormatada}";
                $titulo = "Novo Agendamento - Consulta";
                \App\Models\AgendaNotificacao::criarNotificacao($agenda->id, 'novo_agendamento', $mensagem, $titulo, $emailPadrao);
                return $this->agendaConsulta->store($agenda, $request);
            }
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Erro ao criar agendamento: ' . $e->getMessage()])->withInput();
        }
    }

    private function criarAgenda(StoreAppointment $request): Agenda
    {

        $agenda = new Agenda();
        $agenda->cliente_id = $request->type == "new"  ? $this->clienteAgenda->storeCliente($request)
            : $request->exists_client;
        $agenda->email = $request->email;
        $agenda->telefone = $request->mobile;
        $agenda->data = date('Y-m-d H:i:s', strtotime(LogActivity::commonDateFromat($request->date)));
        $agenda->hora = date('H:i:s', strtotime($request->time));
        $agenda->observacao = addslashes($request->vc_nota);
        $agenda->type = $request->type;
        $agenda->advogado_id = $request->advogado_id;
        $custo = preg_replace('/\x{00A0}|\s/u', '', $request->custo);
        // Pega só a parte antes do ponto
        $agenda->custo = intval($custo);
        $agenda->vc_plataforma = $request->vc_plataforma;
        $agenda->join_url = "https://us05web.zoom.us/j/89339571156?pwd=dEWpXOcOwbsQhrEGhOqICahp2w5q6S.1";
        $agenda->start_url = 'https://us05web.zoom.us/s/89339571156?zak=eyJ0eXAiOiJKV1QiLCJzdiI6IjAwMDAwMiIsInptX3NrbSI6InptX28ybSIsImFsZyI6IkhTMjU2In0.eyJpc3MiOiJ3ZWIiLCJjbHQiOjAsIm1udW0iOiI4OTMzOTU3MTE1NiIsImF1ZCI6ImNsaWVudHNtIiwidWlkIjoiWjBlcmRHVmhTaGVpMHhFZzFMVU9BQSIsInppZCI6ImJiNGE3MmMzODRmZDQzZmFhMDdjNzM1MjljZDBkNDk3Iiwic2siOiIwIiwic3R5IjoxMDAsIndjZCI6InVzMDUiLCJleHAiOjE3NTkzMzg3NjAsImlhdCI6MTc1OTMzMTU2MCwiYWlkIjoiUGp6MzEwZU9Ra3k5YXVvdS1KVWhPQSIsImNpZCI6IiJ9.IWw8vOsI3s_NmvwEKxq2w27CYJCWJo1BICL8QSdA1OE';
        /* if ($request->vc_plataforma == 'zoom') {
            $zoom = new ZoomService();
            $data = $zoom->createMeeting($request->vc_tipo ?: 'reunião', "{$request->date}T{$request->time}:00", 60);
            $agenda->join_url = $data['join_url'];
            $agenda->start_url = $data['start_url'];
        } */

        $agenda->save();

        return $agenda;
    }

    private function criarCorpoEmailNovoAgendamento($agendaId)
    {
        $agenda = DB::table('agenda')
            ->leftJoin('cliente', 'agenda.cliente_id', '=', 'cliente.id')
            ->leftJoin('admin', 'agenda.advogado_id', '=', 'admin.user_id')
            ->leftJoin('pessoasingular as ps', 'admin.pessoasingular_id', '=', 'ps.id')
            ->select('agenda.*', 'cliente.nome as cliente_nome', 'ps.nome as advogado_nome', 'ps.sobrenome as advogado_sobrenome')
            ->where('agenda.id', $agendaId)
            ->first();

        if (!$agenda) {
            return [
                'titulo' => 'Novo Agendamento',
                'corpo' => 'Agendamento criado com sucesso.'
            ];
        }

        $dados = [
            'titulo' => 'Novo Agendamento Criado',
            'cliente_nome' => $agenda->cliente_nome ?? 'Cliente',
            'advogado_nome' => ($agenda->advogado_nome ?? 'Advogado') . ' ' . ($agenda->advogado_sobrenome ?? ''),
            'data_agendamento' => $agenda->data ? date('d/m/Y H:i', strtotime($agenda->data . '' . $agenda->hora)) : 'Data não disponível',
            'status' => 'Aberto'
        ];

        $corpo = view('emails.agendamento-criado', $dados)->render();

        return [
            'titulo' => $dados['titulo'],
            'corpo' => $corpo
        ];
    }

    public function show($id) {}

    public function appointmentList(Request $request)
    {

        $user = auth()->user();
        $isEdit = $user->can('appointment_edit');

        $columns = array(
            0 => 'id',
            1 => 'name',
            2 => 'date',
            3 => 'time',
            4 => 'mobile',
            5 => 'is_active'

        );

        $totalData = DB::table('agenda AS a')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
            ->count();

        $totalRec = $totalData;

        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')];
        $dir = $request->input('order.0.dir');

        $search = $request->input('search.value');

        $terms = DB::table('agenda AS a')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
            ->select('a.id AS id', 'a.activo AS status', 'a.telefone AS mobile', 'a.data AS date', 'a.nome AS name', 'a.nome AS appointment_name', 'cl.nome AS nome_cliente', 'cl.sobrenome AS sobrenome_cliente', 'cl.instituicao', 'cl.tipo AS tipo_cliente', 'a.cliente_id AS client_id', 'a.type As type', 'a.hora AS time')
            ->when($request->input('appoint_date_from'), function ($query, $iterm) {
                $iterm = LogActivity::commonDateFromat($iterm);
                return $query->whereDate('a.data', '>=', date('Y-m-d', strtotime($iterm)));
            })
            ->when($request->input('appoint_date_to'), function ($query, $iterm) {
                $iterm = LogActivity::commonDateFromat($iterm);
                return $query->whereDate('a.data', '<=', date('Y-m-d', strtotime($iterm)));
            })
            ->where(function ($query) use ($search) {
                return $query->where('a.telefone', 'LIKE', "%{$search}%")
                    ->orWhere('a.nome', 'LIKE', "%{$search}%")
                    ->orWhere('cl.nome', 'LIKE', "%{$search}%")
                    ->orWhere('cl.sobrenome', 'LIKE', "%{$search}%")
                    ->orWhere('cl.instituicao', 'LIKE', "%{$search}%")
                    ->orWhere('a.activo', 'LIKE', "%{$search}%");
            })
            ->offset($start)
            ->limit($limit)
            ->orderBy($order, $dir)
            ->get();

        $totalFiltered = $terms->count();

        $data = array();
        if (!empty($terms)) {

            foreach ($terms as $term) {
                $edit = route('agenda.edit', $term->id);
                $token = csrf_field();

                $action_delete = route('agenda.destroy', $term->id);

                $delete = "<form action='{$action_delete}' method='post' onsubmit ='return  confirmDelete()'>
                {$token}
                            <input name='_method' type='hidden' value='DELETE'>
                            <button class='dropdown-item text-center' type='submit'  style='background: transparent;
    border: none;'>DELETE</button>
                          </form>";

                $con = '<select name="status" class="appointment-select2" id="status" onchange="change_status(' . "'" . $term->id . "'" . ',' . 'getval(this)' . ',' . "'" . 'agenda' . "'" . ')">';

                //for open status
                $con .= "<option value='OPEN'";
                if ($term->status == 'OPEN') {
                    $con .= "selected";
                }
                $con .= ">Aberto</option>";

                //for CANCEL BY CLIENT status

                $con .= "<option value='CANCEL BY CLIENT'";
                if ($term->status == 'CANCEL BY CLIENT') {
                    $con .= "selected";
                }
                $con .= ">Cancelado pelo cliente</option>";


                //for CANCEL BY ADVOCATE status
                $con .= "<option value='CANCEL BY ADVOCATE'";
                if ($term->status == 'CANCEL BY ADVOCATE') {
                    $con .= "selected";
                }

                $con .= "</select>";


                if ($isEdit == "1") {
                    $nestedData['is_active'] = $con;
                } else {
                    $nestedData['is_active'] = "";
                }

                if (empty($request->input('search.value'))) {
                    $final = $totalRec - $start;
                    $nestedData['id'] = $final;
                    $totalRec--;
                } else {
                    $start++;
                    $nestedData['id'] = $start;
                }
                $nestedData['date'] = date(LogActivity::commonDateFromatType(), strtotime($term->date));
                $nestedData['time'] = date('g:i a', strtotime($term->time));


                $nestedData['mobile'] = htmlspecialchars($term->mobile);
                if ($term->type == "new") {
                    $nestedData['name'] = htmlspecialchars($term->appointment_name);
                } else {

                    $clientName = ($term->tipo_cliente == 2) ? $term->nome_cliente . ' ' . $term->sobrenome_cliente : $term->instituicao;

                    $nestedData['name'] = htmlspecialchars($clientName);
                }

                if ($isEdit == "1") {
                    $nestedData['action'] = $this->action([
                        'edit' => route('agenda.edit', encrypt($term->id)),
                        'edit_permission' => $isEdit,
                    ]);
                } else {
                    $nestedData['action'] = [];
                }

                $data[] = $nestedData;
            }
        }

        $json_data = array(
            "draw" => intval($request->input('draw')),
            "recordsTotal" => intval($totalData),
            "recordsFiltered" => intval($totalFiltered),
            "data" => $data
        );

        echo json_encode($json_data);
    }

    public function edit($id)
    {

        $user = auth()->user();
        if (!$user->can('appointment_edit'))
            return back();

        $data['client_list'] = $this->cliente->where('activo', 'S')->get();
        $data['appointment'] = Agenda::findOrFail(decrypt($id));

        return view('admin.appointment.appointment_edit', $data);
    }

    public function update(StoreAppointment $request, $id)
    {

        $agenda = Agenda::findOrFail($id);

        if ($request->type == "new")
            $agenda->nome = $request->new_client;
        else
            $agenda->cliente_id = $request->exists_client;

        Agenda::findOrFail('id', $id)->update([
            'assunto' => $request->assunto,
            'telefone' => $request->mobile,
            'data' => date('Y-m-d H:i', strtotime(LogActivity::commonDateFromat($request->date))),
            'hora' => date('H:i:s', strtotime($request->time)),
            'observacao' => $request->note,

        ]);

        return redirect()->route('agenda.index')->with('success', "Agenda actualizada.");
    }

    public function checkClientEmailExists(Request $request)
    {
        $count = DB::table('users')->where('email', $request->email)->count();

        return response()->json([
            'exists' => $count > 0
        ]);
    }

    public function destroy($id) {}

    public function changeStatus(Request $request)
    {
        try {
            DB::beginTransaction();

            $agenda = Agenda::with(['cliente', 'advogado.admin.pessoasingular'])->findOrFail($request->id);
            $statusAnterior = $agenda->activo;
            $novoStatus = $request->status;

            // Atualizar status
            $agenda->update(['activo' => $novoStatus]);

            // Criar notificação e enviar email
            $this->processarMudancaStatus($agenda, $statusAnterior, $novoStatus);

            // Log da mudança
            $user = auth()->user();
            ActivityLog::log('ALTERAR', "{$user->name} alterou status da agenda #{$agenda->id} de {$statusAnterior} para {$novoStatus}");

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Status alterado com sucesso!'
            ]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'success' => false,
                'message' => 'Erro ao alterar status: ' . $e->getMessage()
            ], 500);
        }
    }

    // encaminhar agendamento para outro advogado
    public function encaminharAgendamento(Request $request)
    {
        try {
            DB::beginTransaction();
            $agenda = Agenda::findOrFail($request->agendamento_id);
            $old_advogado = $agenda->advogado_id;

            // Log do encaminhamento
            $user = auth()->user();
            ActivityLog::log('ENCAMINHAR', "{$user->name} encaminhou agenda #{$agenda->id} para outro advogado");

            $agenda->update([
                'advogado_id' => $request->novo_advogado_id,
                'data' => $request->nova_data,
                'hora' => $request->novo_horario,
                'activo' => 'TO FORWARD',
                'id_old_advogado' => $old_advogado
            ]);
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Consulta encaminhada com sucesso!'
            ]);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Erro ao encaminhar consulta: ' . $request
            ], 500);
        }
    }

    public function uploadComprovativo(Request $request)
    {
        $request->validate([
            'agendamento_id' => 'required|exists:agenda,id',
            'comprovativo' => 'required|file|mimes:pdf|max:10240'
        ]);

        try {
            $file = $request->file('comprovativo');
            $path = $file->store('agendamento/comprovativos', 'public');

            $agenda = Agenda::find($request->agendamento_id);
            $agenda->update([
                'vc_caminho_pdf' => $path
            ]);

            // Log do upload de comprovativo
            $user = auth()->user();
            ActivityLog::log('UPLOAD', "{$user->name} enviou comprovativo para agenda #{$agenda->id}");

            return response()->json([
                'success' => true,
                'message' => 'Comprovativo enviado com sucesso!',
                'path' => $path
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao enviar comprovativo: ' . $e->getMessage()
            ], 500);
        }
    }

    public function viewLogs()
    {
        $logs = ActivityLog::with('user')->orderBy('created_at', 'desc')->get();

        return view('admin.logs.index', compact('logs'));
    }

    private function processarMudancaStatus($agenda, $statusAnterior, $novoStatus)
    {
        $clienteNome = $agenda->cliente ? $agenda->cliente->nome : 'Cliente';
        $advogadoNome = $agenda->advogado && $agenda->advogado->admin && $agenda->advogado->admin->pessoasingular
            ? $agenda->advogado->admin->pessoasingular->nome . ' ' . $agenda->advogado->admin->pessoasingular->sobrenome
            : 'Advogado';

        $dataFormatada = date('d/m/Y H:i', strtotime($agenda->data . ' ' . $agenda->hora));

        $mensagem = "Status do agendamento com {$clienteNome} foi alterado de {$this->traduzirStatus($statusAnterior)} para {$this->traduzirStatus($novoStatus)} - Data: {$dataFormatada}";
        $titulo = "Status Alterado - Agendamento";

        $dadosEmail = [
            'status_anterior' => $statusAnterior,
            'novo_status' => $novoStatus
        ];

        AgendaNotificacao::criarNotificacao(
            $agenda->id,
            'status_alterado',
            $mensagem,
            $titulo,
            $dadosEmail
        );
    }

    private function traduzirStatus($status)
    {
        $traducoes = [
            'OPEN' => 'Aberto',
            'CANCEL BY CLIENT' => 'Cancelado pelo Cliente',
            'CANCEL BY ADVOCATE' => 'Cancelado pelo Advogado',
            'COMPLETED' => 'Concluído',
            'TO FORWARD' => 'Encaminhado'
        ];

        return $traducoes[$status] ?? $status;
    }
}
