<?php

namespace App\Http\Controllers\Admin;


use Illuminate\Http\Request;
use App\Http\Requests\StoreAppointment;
use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, User, AgendamentoConsulta, Cliente, Agenda, AgendaNotificacao, AreaConsulta, Pais, Provincia, TipoConsulta, TipoDocumento, TipoPessoa};
use App\Helpers\LogActivity;
use App\Http\Controllers\Admin\AppointmentController;
use App\Services\ZoomService;
use App\Traits\DatatablTrait;

use Illuminate\Support\Facades\Gate;
use Barryvdh\DomPDF\PDF;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use function PHPSTORM_META\type;

class AppointmentConsultaController extends Controller
{

    use DatatablTrait;
    private $cliente;
    private $clienteAgenda;
    private $factura;
    private $pagamento;
    private $agenda;

    public function __construct()
    {
        $this->cliente = new Cliente();
        $this->factura = new FacturaController();
        $this->pagamento = new PagamentoController(new FacturaController());
        $this->agenda = new Agenda();
    }

    public function index()
    {

        if (Gate::denies('appointment_list'))
            return back();


        return view('admin.agendamento.consulta.appointment');
    }

    public function create()
    {

        if (Gate::denies('appointment_add'))
            return back();

        $data['client_list'] = $this->cliente->where('activo', 'S')->get();
        $data['country'] = Pais::all();
        $data['state'] = Provincia::all();
        $data['tiposconsultas'] = TipoConsulta::all();
        $data['areasconsultas'] = AreaConsulta::all();
        $data['tipospessoas'] = TipoPessoa::all();
        $data['tiposdocumentos'] = TipoDocumento::all();
        $data['advogado_list'] = DB::table('admin AS a')
            ->leftJoin('users AS u', 'a.user_id', '=', 'u.id')
            ->leftJoin('pessoasingular AS p', 'p.id', '=', 'a.pessoasingular_id')
            ->where('user_type', 'ADV')
            ->select('u.*', 'p.nome as nome', 'p.sobrenome as sobrenome')
            ->get();

        return view('admin.agendamento.consulta.appointment_create', $data);
    }


    public function getMobileno(Request $request)
    {
        $data = $this->cliente->with('utilizador')->findOrFail($request->id);
        return $data;
    }

    public function store(Agenda $a, StoreAppointment $request)
    {
        // Validação customizada do comprovativo
        if ($request->registrar_pagamento == '1' && !$request->hasFile('comprovativo')) {
            return back()->withErrors(['comprovativo' => 'O comprovativo é obrigatório quando escolher registrar pagamento.'])->withInput();
        }

        try {
            $documentPath = null;
            if ($request->hasFile('vc_doc')) {
                $file = $request->file('vc_doc');
                if ($file->getClientOriginalExtension() === 'pdf') {
                    $documentPath = $file->store('consultas/documentos', 'public');
                }
            }

            $agendaReuniao = AgendamentoConsulta::create([
                'vc_tipo' => $request->vc_tipo,
                'area_id' => $request->vc_area ? $request->vc_area : $request->vc_area_outro,
                'agenda_id' => $a->id,
                'it_termo' => $request->it_termo,
                'it_envDocs' => $request->it_envDocs ? $request->it_envDocs : 0,
                'vc_caminho_documento' => $documentPath,
            ]);

            if ($a->advogado_id) {
                $this->criarTarefaConsulta($a, $agendaReuniao);
            }

            $pagamento = null;
            $factura = null;
            if ($agendaReuniao && $request->custo > 0) {
                if ($request->registrar_pagamento == '1') {
                    $pagamento = $this->processarPagamento($request, $agendaReuniao);
                } else {
                    $factura = $this->gerarApenasFactura($request, $agendaReuniao);
                    $pagamento = $factura ? true : false;
                }
            } else {
                $pagamento = true;
            }

            if ($pagamento || $factura) {

                $user = auth()->user();
                ActivityLog::log('CRIAR', "{$user->name} criou a agenda de consulta #{$a->id} do tipo {$agendaReuniao->vc_tipo}");
                $processar =  $this->processarMudancaStatus($a->id, $a, 'consulta');
                return redirect()->route('consulta.index')->with('success', "Agendamento de consulta criado com sucesso.");
            } else {
                return back()->withErrors(['error' => 'Erro ao processar pagamento.']);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withErrors(['error' => 'Erro ao criar agendamento: ' . $e->getMessage()]);
        }
    }

    public function show($id)
    {
        $user = auth()->user();
        if (!$user->can('appointment_view')) return back();

        $data['appointment'] = Agenda::join('agendamento_consultas AS ar', 'ar.agenda_id', '=', 'agenda.id')
            ->leftJoin('area_consultas', 'area_consultas.id', '=', 'ar.area_id')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'agenda.cliente_id')
            ->leftJoin('admin AS adm', 'adm.user_id', '=', 'agenda.advogado_id')
            ->leftJoin('pessoasingular AS ps', 'ps.id', '=', 'adm.pessoasingular_id')
            ->leftJoin('factura as f', 'f.agenda_id', 'agenda.id')
            ->leftJoin('payment_receiveds as pr', 'pr.factura_id', 'f.id')
            ->where('agenda.id', decrypt($id))
            ->select(
                'f.*',
                'pr.*',
                'agenda.*',
                'ar.*',
                'agenda.id as id_agenda',
                'area_consultas.vc_area',
                'cl.nome as cliente_nome',
                'cl.sobrenome as cliente_sobrenome',
                'cl.instituicao as cliente_instituicao',
                'ps.nome as advogado_nome',
                'ps.sobrenome as advogado_sobrenome'
            )
            ->first();

        return view('admin.agendamento.consulta.appointment_show', $data);
    }

    public function appointmentList(Request $request)
    {

        $user = auth()->user();
        $isEdit = $user->can('appointment_edit');

        $columns = array(
            0 => 'id',
            1 => 'name',
            2 => 'advogado',
            3 => 'vc_area',
            4 => 'date_time',
            5 => 'is_active',
            6 => 'status_pagamento',
        );

        $totalData = DB::table('agenda AS a')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
            ->Join('agendamento_consultas as ac', 'ac.agenda_id', '=', 'a.id')
            ->select('a.id AS id', 'a.activo AS status', 'a.data AS date', 'a.nome AS name', 'a.nome AS appointment_name', 'cl.nome AS nome_cliente', 'cl.sobrenome AS sobrenome_cliente', 'cl.instituicao', 'cl.tipo AS tipo_cliente', 'a.cliente_id AS client_id', 'a.type As type')
            ->count();
        $totalRec = $totalData;

        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')];
        $dir = $request->input('order.0.dir');

        $search = $request->input('search.value');

        $terms = DB::table('agenda AS a')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
            ->Join('agendamento_consultas as ac', 'ac.agenda_id', '=', 'a.id')
            ->leftJoin('area_consultas', 'area_consultas.id', '=', 'ac.area_id')
            ->join('admin AS adm', 'adm.user_id', '=', 'a.advogado_id')
            ->join('pessoasingular AS ps', 'ps.id', '=', 'adm.pessoasingular_id')
            ->leftJoin('factura as f', 'a.id', 'f.agenda_id')
            ->leftJoin('payment_receiveds As p', 'p.factura_id', '=', 'f.id')
            ->select('area_consultas.vc_area', 'f.id as factura_id', 'cl.tipo as tipo', 'cl.nome as nome_cliente', 'cl.instituicao', 'cl.sobrenome as apelido_cliente', 'p.status as status_pagamento', 'a.*', 'ps.nome as nome_advogado', 'ps.sobrenome as apelido_advogado')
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
                    //->orWhere('acs.area_consulta', 'LIKE', "%{$search}%")
                    ->orWhere('a.activo', 'LIKE', "%{$search}%");
            })
            ->offset($start)
            ->limit($limit)
            ->orderBy($order, $dir)
            ->get();

        $totalFiltered = DB::table('agenda AS a')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
            ->Join('agendamento_consultas as ac', 'ac.agenda_id', '=', 'a.id')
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
                    // ->orWhere('acs.area_consulta', 'LIKE', "%{$search}%")
                    ->orWhere('a.activo', 'LIKE', "%{$search}%");
            })
            ->offset($start)
            ->limit($limit)
            ->orderBy($order, $dir)
            ->count();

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
                if ($term->activo == 'OPEN') {
                    $con .= "selected";
                }
                $con .= ">Aberto</option>";

                //for CANCEL BY CLIENT status

                $con .= "<option value='CANCEL BY CLIENT'";
                if ($term->activo == 'CANCEL BY CLIENT') {
                    $con .= "selected";
                }
                $con .= ">Remarcado pelo cliente</option>";


                //for CANCEL BY ADVOCATE status
                $con .= "<option value='CANCEL BY ADVOCA'";
                if ($term->activo == 'CANCEL BY ADVOCA') {
                    $con .= "selected";
                }
                $con .= ">Remarcado pelo advogado(a)</option>";

                $con .= "<option value='SERVED'";
                if ($term->activo == 'SERVED') {
                    $con .= "selected";
                }
                $con .= ">Cliente Atendido(a)</option>";

                $con .= "<option value='TO FORWARD'";

                if ($term->activo == 'TO FORWARD') {
                    $con .= "selected";
                }
                $con .= ">Encaminhar para outro advogado</option>";

                $con .= "<option value='PENDING'";
                if ($term->activo == 'PENDING') {
                    $con .= "selected";
                }
                $con .= ">Pendente</option>";
                $con .= "</select>";

                if ($isEdit == "1") {
                    $nestedData['is_active'] = $con;
                } else {
                    $nestedData['is_active'] = "";
                }

                $nestedData['id'] = $term->id;
                $nestedData['date_time'] = date(LogActivity::commonDateFromatType(), strtotime($term->data)) . ' ' . date('H:i', strtotime($term->hora));
                $nestedData['advogado'] = htmlspecialchars($term->nome_advogado . ' ' . $term->apelido_advogado);
                $nestedData['vc_area'] = htmlspecialchars($term->vc_area);
                $clientName = ($term->tipo == 2) ? $term->nome_cliente . ' ' . $term->apelido_cliente : $term->instituicao;
                $nestedData['name'] = htmlspecialchars($clientName);
                $nestedData['status_pagamento'] = ($term->status_pagamento)? $term->status_pagamento:'Não Realizado';

                $paymentApproved = $term->status_pagamento === 'Aprovado';

                if ($isEdit == "1") {
                    $actions = [
                        'view' => route('consulta.show', encrypt($term->id)),
                        'edit' => route('consulta.edit', encrypt($term->id)),
                        'edit_permission' => $isEdit,
                    ];

                    if ($paymentApproved && $term->factura_id) {

                        $actions['view_factura'] = url('admin/create-Invoice-view-detail/' . encrypt($term->factura_id) . '/view');
                        $actions['download_factura'] = url('admin/create-Invoice-view-detail/' . encrypt($term->factura_id) . '/print');
                    } else if ($term->factura_id) {

                        $actions['payment_histroy_modal'] = collect([
                            'id' => $term->factura_id,
                            'action' => url('admin/show_payment_history/' . encrypt($term->factura_id)),
                            'target' => '#clientPaymenthistroymodal'
                        ]);
                    }

                    $nestedData['action'] = $this->action($actions);
                } else {
                    $nestedData['action'] = $this->action([
                        'view' => route('consulta.show', encrypt($term->id)),
                    ]);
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

        $data['appointment'] = Agenda::join('agendamento_consultas AS ac', 'ac.agenda_id', '=', 'agenda.id')
            ->where('agenda.id', decrypt($id))
            ->select('agenda.*', 'ac.vc_area as vc_area', 'ac.vc_tipo', 'ac.vc_nota', 'ac.it_termo', 'ac.it_envDocs', 'ac.vc_caminho_documento')
            ->first();
        $data['client_list'] = $this->cliente->where('id',  $data['appointment']->cliente_id)->get();

        return view('admin.agendamento.consulta.appointment_edit', $data);
    }

    public function update(StoreAppointment $request, $id)
    {

        $agenda = Agenda::findOrFail($id);
        Agenda::where('id', $id)->update([
            'nome' => $request->vc_entidade,
            'telefone' => $request->mobile,
            'data' => date('Y-m-d', strtotime(LogActivity::commonDateFromat($request->date))),
            'hora' => date('H:i:s', strtotime($request->time)),
            'observacao' => $request->vc_nota,
            'email' => $request->email,
            'vc_plataforma' => $request->vc_plataforma,
        ]);

        if (empty($agenda->join_url)) {

            if ($request->vc_plataforma == 'zoom') {
                $zoom = new ZoomService();
                $data = $zoom->createMeeting(
                    $request->vc_tipo ?: 'reunião',
                    "{$request->date}T{$request->time}:00",
                    60
                );
                Agenda::where('id', $id)->update([
                    'join_url' => $data['join_url'],
                    'start_url' => $data['start_url'],
                ]);
            }
        }
        $documentPath = null;

        if ($request->hasFile('vc_doc')) {
            $file = $request->file('vc_doc');
            if ($file->getClientOriginalExtension() === 'pdf') {
                $documentPath = $file->store('consultas/documentos', 'public');
            }
        }

        $updateData = [
            'vc_tipo' => $request->vc_tipo,
            'vc_area' => addslashes($request->vc_area),
            'vc_nota' => addslashes($request->vc_nota),
            'it_termo' => $request->it_termo,
            'it_envDocs' => $request->it_envDocs,
        ];

        if ($documentPath) {
            $updateData['vc_caminho_documento'] = $documentPath;
        }

        AgendamentoConsulta::where('agenda_id', $id)->update($updateData);

        return redirect()->route('consulta.index')->with('success', "Agendamento de consulta atualizado.");
    }

    public function destroy($id) {}

    public function getAdvogados()
    {
        $advogados = DB::table('admin AS a')
            ->leftJoin('users AS u', 'a.user_id', '=', 'u.id')
            ->leftJoin('pessoasingular AS p', 'p.id', '=', 'a.pessoasingular_id')
            ->where('user_type', 'ADV')
            ->select('u.id', 'p.nome', 'p.sobrenome')
            ->get();

        return response()->json($advogados);
    }

    public function processarPagamento(Request $request, AgendamentoConsulta $a_consulta)
    {
        $custo = preg_replace('/\x{00A0}|\s/u', '', $request->custo);

        $facturaData = [
            'client_id' => $a_consulta->agenda->cliente_id,
            'agenda_id' => $a_consulta->agenda_id,
            'inc_Date' => date('Y-m-d'),
            'due_Date' => date('Y-m-d', strtotime('+30 days')),
            'subTotal' => intval($custo),
            'total' => intval($custo),
            'taxVal' => 0,
            'tex_type' => 'none',
            'tax' => 0,
            'note' => 'Factura gerada automaticamente para consulta',
            'invoice_id' => $this->factura->generateInvoice(),
            'invoice_items' => [[
                'description' => 'Consulta - ' . $a_consulta->vc_tipo,
                'services' => 1,
                'rate' => intval($custo),
                'qty' => 1,
                'amount' => intval($custo),
            ]]
        ];
        $facturaRequest = new Request($facturaData);
        $factura = $this->factura->storeFactura($facturaRequest);

        if ($factura) {
            return $this->pagamento->registarPagamento($request, $a_consulta->agenda->cliente_id, $factura->id);
        }
    }

    public function gerarApenasFactura(Request $request, AgendamentoConsulta $a_consulta)
    {
        $custo = preg_replace('/\x{00A0}|\s/u', '', $request->custo);

        $facturaData = [
            'client_id' => $a_consulta->agenda->cliente_id,
            'agenda_id' => $a_consulta->agenda_id,
            'inc_Date' => date('Y-m-d'),
            'due_Date' => date('Y-m-d', strtotime('+30 days')),
            'subTotal' => intval($custo),
            'total' => intval($custo),
            'taxVal' => 0,
            'tex_type' => 'none',
            'tax' => 0,
            'note' => 'Factura gerada automaticamente para consulta',
            'invoice_id' => $this->factura->generateInvoice(),
            'invoice_items' => [[
                'description' => 'Consulta - ' . $a_consulta->vc_tipo,
                'services' => 1,
                'rate' => intval($custo),
                'qty' => 1,
                'amount' => intval($custo),
            ]]
        ];
        $facturaRequest = new Request($facturaData);
        $factura = $this->factura->storeFactura($facturaRequest);
        return true;
    }

    private function criarTarefaConsulta($agenda, $agendaConsulta)
    {

        $tarefa = new \App\Models\Tarefa();
        $tarefa->rel_type = 'consulta';
        $tarefa->rel_id = $agenda->id;
        $tarefa->task_subject = 'Consulta: ' . $agendaConsulta->vc_area;
        $tarefa->project_status = 'pendente';
        $tarefa->prioridade = 'Média';
        $tarefa->inicio = $agenda->data;
        $tarefa->hora_inicio = $agenda->hora;
        $tarefa->hora_termino = date('H:i:s', strtotime($agenda->hora . ' +1 hour'));
        $tarefa->descricao = 'Tarefa criada automaticamente para consulta: ' . $agendaConsulta->vc_area;
        $tarefa->save();

        $admin = DB::table('admin')->where('user_id', $agenda->advogado_id)->first();

        if ($admin && $admin->user_id) {
            $tarefaMembro = new \App\Models\TarefaMembro();
            $tarefaMembro->tarefa_id = $tarefa->id;
            $tarefaMembro->membro_id = $admin->id;
            $tarefaMembro->save();
        }
    }
    public function relatorio()
    {
        $data['advogados'] = DB::table('admin AS a')
            ->join('pessoasingular AS p', 'a.pessoasingular_id', '=', 'p.id')
            ->select('a.id', 'p.nome', 'p.sobrenome')
            ->get();

        return view('admin.agendamento.consulta.relatorio', $data);
    }

    public function gerarRelatorio(Request $request)
    {
        if (Auth::user()->user_type == 'ADV') {
            $query = DB::table('agenda AS a')
                ->join('agendamento_consultas AS ar', 'ar.agenda_id', '=', 'a.id')
                ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
                ->leftJoin('area_consultas as acs', 'acs.id', '=', 'ar.area_id')
                ->leftJoin('admin AS adm', 'adm.user_id', '=', 'a.advogado_id')
                ->leftJoin('pessoasingular AS ps', 'ps.id', '=', 'adm.pessoasingular_id')
                ->where('a.advogado_id', Auth::user()->id)
                ->select('a.*', 'acs.vc_area', 'ar.vc_tipo', 'cl.nome as cliente_nome', 'cl.sobrenome as cliente_sobrenome', 'cl.instituicao', 'ps.nome as advogado_nome', 'ps.sobrenome as advogado_sobrenome');
        } else {
            $query = DB::table('agenda AS a')
                ->join('agendamento_consultas AS ar', 'ar.agenda_id', '=', 'a.id')
                ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
                ->leftJoin('area_consultas as acs', 'acs.id', '=', 'ar.area_id')
                ->leftJoin('admin AS adm', 'adm.user_id', '=', 'a.advogado_id')
                ->leftJoin('pessoasingular AS ps', 'ps.id', '=', 'adm.pessoasingular_id')
                ->select('a.*', 'acs.vc_area', 'ar.vc_tipo', 'cl.nome as cliente_nome', 'cl.sobrenome as cliente_sobrenome', 'cl.instituicao', 'ps.nome as advogado_nome', 'ps.sobrenome as advogado_sobrenome');
        }
        if ($request->data_inicio) {
            $query->whereDate('a.data', '>=', $request->data_inicio);
        }
        if ($request->data_fim) {
            $query->whereDate('a.data', '<=', $request->data_fim);
        }
        if ($request->status) {
            $query->where('a.activo', $request->status);
        }
        if ($request->advogado_id) {
            $query->where('a.advogado_id', $request->advogado_id);
        }

        $reunioes = $query->get();
        $data = ['reunioes' => $reunioes, 'filtros' => $request->all()];

        $pdf = \PDF::loadView('admin.agendamento.consulta.relatorio_pdf', $data);
        return $pdf->stream('relatorio_consultas_' . date('Y-m-d') . '.pdf');
    }
    public function getAgendaDetails($id)
    {
        $agenda = Agenda::leftJoin('admin AS adm', 'adm.user_id', '=', 'agenda.advogado_id')
            ->leftJoin('pessoasingular AS ps', 'ps.id', '=', 'adm.pessoasingular_id')
            ->where('agenda.id', $id)
            ->select('agenda.*', 'ps.nome as advogado_nome', 'ps.sobrenome as advogado_sobrenome')
            ->first();

        if ($agenda) {
            return response()->json([
                'advogado_id' => $agenda->advogado_id,
                'advogado_nome' => $agenda->advogado_nome . ' ' . $agenda->advogado_sobrenome,
                'data' => $agenda->data,
                'hora' => $agenda->hora
            ]);
        }
        return response()->json(['error' => 'Agenda não encontrada'], 404);
    }

    public function reagendar(Request $request)
    {

        $agenda = Agenda::find($request->agendamento_id);
        if (!$agenda) {
            return response()->json(['success' => false, 'message' => 'Agenda não encontrada'], 404);
        }
        $agenda->data = $request->nova_data;
        $agenda->hora = $request->novo_horario;
        $agenda->activo = $request->status;
        $agenda->save();

        return response()->json(['success' => true, 'message' => 'Agenda reagendada com sucesso']);
    }

    public function addNota(Request $request, $id)
    {
        DB::table('nota_agendas')->insert([
            'agenda_id' => $id,
            'nota' => $request->nota,
            'user_id' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return response()->json(['success' => true]);
    }

    public function getNotas($id)
    {
        $notas = DB::table('nota_agendas')
            ->join('users', 'nota_agendas.user_id', '=', 'users.id')
            ->where('agenda_id', $id)
            ->select('nota_agendas.*', 'users.name as user_name')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($notas);
    }

    public function getTarefasConsulta($id)
    {
        $tarefas = DB::table('tarefa AS t')
            ->join('tarefa_membro AS tm', 't.id', '=', 'tm.tarefa_id')
            ->join('admin AS a', 'tm.membro_id', '=', 'a.id')
            ->join('pessoasingular as p', 'a.pessoasingular_id', 'p.id')
            ->where('t.rel_type', 'consulta')
            ->where('t.rel_id', $id)
            ->select('t.*', 'p.nome as membro_nome', 'p.sobrenome as membro_sobre')
            ->get();

        return response()->json($tarefas);
    }
     public function processarMudancaStatus($agenda_id, $agenda, $tipo_agenda)
    {
        $agenda = Agenda::with(['cliente', 'advogado'])->find($agenda_id);
        $clienteNome = $agenda->cliente ? $agenda->cliente->nome : 'Cliente';
        $advogadoNome = $agenda->advogado && $agenda->advogado->admin && $agenda->advogado->admin->pessoasingular
            ? $agenda->advogado->admin->pessoasingular->nome . ' ' . $agenda->advogado->admin->pessoasingular->sobrenome
            : 'Advogado';
        $cliente_email = $agenda->cliente ? $agenda->cliente->user->email : 'Cliente';
        $dataFormatada = date('d/m/Y H:i', strtotime($agenda->data . ' ' . $agenda->hora));

        $mensagem = "Agendamento criado para {$clienteNome} com {$advogadoNome} em {$dataFormatada}";
        $titulo = "Agendamento Criado";

        $dadosEmail = [
            'cliente_email' => $cliente_email,
            'advogado_nome' => $advogadoNome,
            'assunto' => "Criar Agendamento {$tipo_agenda}",
            'cliente_nome' => $clienteNome,
            'data_agendamento' => $agenda->data ? date('d/m/Y H:i', strtotime($agenda->data . ' ' . $agenda->hora)) : 'Data não disponível',
            'status' => $this->traduzirStatus($agenda->activo),
            'plataforma' => $agenda->vc_plataforma,
            'join_url' => $agenda->join_url,
        ];

        return AgendaNotificacao::criarNotificacao(
            $agenda->id,
            'novo_agendamento',
            $mensagem,
            $titulo,
            $dadosEmail
        );
    }

    public function traduzirStatus($status)
    {
        $traducoes = [
            'OPEN' => 'Aberto',
            'CANCEL BY CLIENT' => 'Cancelado pelo Cliente',
            'CANCEL BY ADVOCA' => 'Cancelado pelo Advogado',
            'COMPLETED' => 'Concluído',
            'TO FORWARD' => 'Encaminhado',
            'SERVED' => 'Cliente Atendido',
            'PENDING' => 'Pendente',
            'CLOSED' => 'Fechado',
        ];

        return $traducoes[$status] ?? $status;
    }
}
