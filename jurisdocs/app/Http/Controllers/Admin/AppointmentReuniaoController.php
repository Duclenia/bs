<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Requests\StoreAppointment;
use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, Cliente, AgendamentoReuniao, Agenda, AgendaNotificacao, Pais, Provincia, TipoDocumento, TipoPessoa, Factura, NotaAgenda, PaymentReceived};
use App\Helpers\LogActivity;
use App\Services\ZoomService;
use App\Traits\DatatablTrait;
use Illuminate\Support\Facades\Gate;
use Barryvdh\DomPDF\PDF;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;


class AppointmentReuniaoController extends Controller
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


        return view('admin.agendamento.reuniao.appointment');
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
        $data['advogado_list'] = DB::table('admin AS a')
            ->leftJoin('users AS u', 'a.user_id', '=', 'u.id')
            ->leftJoin('pessoasingular AS p', 'p.id', '=', 'a.pessoasingular_id')
            ->where('user_type', 'ADV')
            ->select('u.*', 'p.nome as nome', 'p.sobrenome as sobrenome')
            ->get();
        return view('admin.agendamento.reuniao.appointment_create', $data);
    }


    public function getMobileno(Request $request)
    {

        $data = $this->cliente->findOrFail($request->id);

        return $data;
    }
    public function store(Agenda $a, Request $request)
    {
      
        /* try { */
            if ($request->type == "new") {
                $vc_entidade = $request->instituicao
                    ? $request->instituicao
                    : $request->f_name . ' ' . $request->l_name;
            } else {
                $cliente = $this->cliente->where('id', $request->exists_client)->first();
                $vc_entidade = $request->vc_entidade
                    ? $request->vc_entidade
                    : $cliente->full_name;
            }
            $agendaReuniao = AgendamentoReuniao::create([
                'vc_entidade' => $vc_entidade,
                'vc_motivo'   => $request->vc_motivo,
                'vc_nota'     => $request->vc_nota,
                'agenda_id'   => $a->id,
                'it_termo'    => $request->it_termo,
            ]);

            if ($a->advogado_id) {
                $this->criarTarefaReuniao($a, $agendaReuniao);
            }

            $pagamento = null;
            if ($agendaReuniao && $request->custo > 0) {
                if ($request->registrar_pagamento == '1') {
                    $pagamento = $this->processarPagamento($request, $agendaReuniao);
                } else {
                    // Apenas gerar fatura sem registrar pagamento
                    $factura = $this->gerarApenasFactura($request, $agendaReuniao);
                    $pagamento = $factura ? true : false; // Considera como sucesso se a fatura foi gerada
                }
            } else {
                $pagamento = true; // Sem custo, continua normalmente
            }

            if ($pagamento || $factura) {
                $user = auth()->user();
                ActivityLog::log('CRIAR', "{$user->name} criou a agenda de reunião #{$a->id} do tipo {$agendaReuniao->vc_motivo}");
                $processar =  $this->processarMudancaStatus($a->id, $a, 'reunião');
                return redirect()->route('reuniao.index')->with('success', "Agendamento de reunião criado com sucesso.");
            } else {
                return back()->withErrors(['error' => 'Erro ao processar pagamento.']);
            }
       /*  } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withErrors(['error' => 'Erro ao criar agendamento: ' . $e->getMessage()]);
        } */
    }


    public function processarPagamento(Request $request, AgendamentoReuniao $a_reuniao)
    {
        $custo = preg_replace('/\x{00A0}|\s/u', '', $request->custo);

        $facturaData = [
            'client_id' => $a_reuniao->agenda->cliente_id,
            'agenda_id' => $a_reuniao->agenda_id,
            'inc_Date' => date('Y-m-d'),
            'due_Date' => date('Y-m-d', strtotime('+30 days')),
            'subTotal' => intval($custo),
            'total' => intval($custo),
            'taxVal' => 0,
            'tex_type' => 'none',
            'tax' => 0,
            'note' => 'Factura gerada automaticamente para reunião',
            'invoice_id' => $this->factura->generateInvoice(),
            'invoice_items' => [[
                'description' => 'Reunião - ' . $a_reuniao->vc_motivo,
                'services' => 2,
                'rate' => intval($custo),
                'qty' => 1,
                'amount' => intval($custo),
            ]]
        ];
        $facturaRequest = new Request($facturaData);
        $factura = $this->factura->storeFactura($facturaRequest);

        if ($factura) {
            return $this->pagamento->registarPagamento($request, $a_reuniao->agenda->cliente_id, $factura->id);
        }
    }

    public function gerarApenasFactura(Request $request, AgendamentoReuniao $a_reuniao)
    {
        $custo = preg_replace('/\x{00A0}|\s/u', '', $request->custo);

        $facturaData = [
            'client_id' => $a_reuniao->agenda->cliente_id,
            'agenda_id' => $a_reuniao->agenda_id,
            'inc_Date' => date('Y-m-d'),
            'due_Date' => date('Y-m-d', strtotime('+30 days')),
            'subTotal' => intval($custo),
            'total' => intval($custo),
            'taxVal' => 0,
            'tex_type' => 'none',
            'tax' => 0,
            'note' => 'Factura gerada automaticamente para reunião',
            'invoice_id' => $this->factura->generateInvoice(),
            'invoice_items' => [[
                'description' => 'Reunião - ' . $a_reuniao->vc_motivo,
                'services' => 2,
                'rate' => intval($custo),
                'qty' => 1,
                'amount' => intval($custo),
            ]]
        ];
        $facturaRequest = new Request($facturaData);
        $factura = $this->factura->storeFactura($facturaRequest);
        return true;
    }

    public function show($id)
    {
        $user = auth()->user();
        if (!$user->can('appointment_view')) return back();

        $data['appointment'] = Agenda::join('agendamento_reuniaos AS ar', 'ar.agenda_id', '=', 'agenda.id')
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
                'cl.nome as cliente_nome',
                'cl.sobrenome as cliente_sobrenome',
                'cl.instituicao as cliente_instituicao',
                'ps.nome as advogado_nome',
                'ps.sobrenome as advogado_sobrenome'
            )
            ->first();

        return view('admin.agendamento.reuniao.appointment_show', $data);
    }

    public function appointmentList(Request $request)
    {

        $user = auth()->user();
        $isEdit = $user->can('appointment_edit');

        /*
          |----------------
          | Listing colomns
          |----------------
        */
        $columns = array(
            0 => 'id',
            1 => 'vc_entidade',
            2 => 'advogado',
            3 => 'date_time',
            4 => 'is_active',
            5 => 'status_pagamento',
        );

        $totalData = DB::table('agenda AS a')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
            ->Join('agendamento_reuniaos as ac', 'ac.agenda_id', '=', 'a.id')
            ->select('ac.vc_entidade as vc_entidade', 'a.id AS id', 'a.activo AS status', 'a.telefone AS mobile', 'a.data AS date', 'a.nome AS name', 'a.nome AS appointment_name', 'cl.nome AS nome_cliente', 'cl.sobrenome AS sobrenome_cliente', 'cl.instituicao', 'cl.tipo AS tipo_cliente', 'a.cliente_id AS client_id', 'a.type As type')
            ->count();

        $totalRec = $totalData;

        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')];
        $dir = $request->input('order.0.dir');

        $search = $request->input('search.value');

        $terms = DB::table('agenda AS a')
            ->Join('agendamento_reuniaos as ar', 'ar.agenda_id', '=', 'a.id')
            ->join('admin AS adm', 'adm.user_id', '=', 'a.advogado_id')
            ->join('pessoasingular AS ps', 'ps.id', '=', 'adm.pessoasingular_id')
            ->leftJoin('factura as f', 'a.id', 'f.agenda_id')
            ->leftJoin('payment_receiveds As p', 'p.factura_id', '=', 'f.id')
            ->select('f.id as factura_id', 'p.status as status_pagamento', 'ar.vc_entidade as vc_entidade', 'a.*', 'ps.nome as nome_advogado', 'ps.sobrenome as apelido_advogado')
            ->orderBy('id', 'DESC')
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
                    ->orWhere('vc_entidade', 'LIKE', "%{$search}%")
                    ->orWhere('a.activo', 'LIKE', "%{$search}%");
            })
            ->offset($start)
            ->limit($limit)
            ->orderBy($order, $dir)
            ->get();

        $totalFiltered = DB::table('agenda AS a')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
            ->Join('agendamento_reuniaos as ac', 'ac.agenda_id', '=', 'a.id')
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
                    ->orWhere('vc_entidade', 'LIKE', "%{$search}%")
                    ->orWhere('a.activo', 'LIKE', "%{$search}%");
            })
            ->offset($start)
            ->limit($limit)
            ->orderBy($order, $dir)
            ->count();

        $data = array();
        if (!empty($terms)) {

            foreach ($terms as $term) {

                $edit = route('reuniao.edit', $term->id);
                $token = csrf_field();

                $action_delete = route('agenda.destroy', $term->id);

                $delete = "<form action='{$action_delete}' method='post' onsubmit ='return  confirmDelete()'>
                {$token}
                            <input name='_method' type='hidden' value='DELETE'>
                            <button class='dropdown-item text-center' type='submit'  style='background: transparent;
    border: none;'>DELETE</button>
                          </form>";


                $con = '<select name="status" class="appointment-select2" id="status" onchange="change_status(' . "'" . $term->id . "'" . ',' . 'getval(this)' . ',' . "'" . 'agenda' . "'" . ')">';

                $con .= "<option value='OPEN'";
                if ($term->activo == 'OPEN') {
                    $con .= "selected";
                }
                $con .= ">Aberto</option>";

                $con .= "<option value='CANCEL BY CLIENT'";
                if ($term->activo == 'CANCEL BY CLIENT') {
                    $con .= "selected";
                }
                $con .= ">Remarcado pelo cliente</option>";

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
                $nestedData['vc_entidade'] = htmlspecialchars($term->vc_entidade);
                $nestedData['status_pagamento'] = ($term->status_pagamento) ? $term->status_pagamento : 'Não Realizado';

                $paymentApproved = $term->status_pagamento === 'Aprovado';

                if ($isEdit == "1") {
                    $actions = [
                        'view' => route('reuniao.show', encrypt($term->id)),
                        'edit' => route('reuniao.edit', encrypt($term->id)),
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
                        'view' => route('reuniao.show', encrypt($term->id)),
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
        if (!$user->can('appointment_edit')) return back();

        $data['appointment'] = Agenda::join('agendamento_reuniaos AS a', 'a.agenda_id', '=', 'agenda.id')
            ->where('agenda.id', decrypt($id))
            ->select('agenda.*', 'a.vc_entidade', 'a.vc_motivo', 'a.vc_nota', 'a.it_termo')
            ->first();
        $data['client_list'] = $this->cliente->where('id',  $data['appointment']->cliente_id)->get();

        return view('admin.agendamento.reuniao.appointment_edit', $data);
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
            'assunto' => "dd",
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

        AgendamentoReuniao::where('agenda_id', $id)->update([
            'vc_entidade' => $request->vc_entidade,
            'vc_motivo' => addslashes($request->vc_motivo),
            'vc_nota' => addslashes($request->vc_nota),
            'it_termo' => $request->it_termo ? 1 : 0
        ]);

        return redirect()->route('reuniao.index')->with('success', "Agendamento de reunião atualizado.");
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

    public function getTarefasReuniao($id)
    {
        $tarefas = DB::table('tarefa AS t')
            ->join('tarefa_membro AS tm', 't.id', '=', 'tm.tarefa_id')
            ->join('admin AS a', 'tm.membro_id', '=', 'a.id')
            ->join('pessoasingular as p', 'a.pessoasingular_id', 'p.id')
            ->where('t.rel_type', 'reuniao')
            ->where('t.rel_id', $id)
            ->select('t.*', 'p.nome as membro_nome', 'p.sobrenome as membro_sobre')
            ->get();

        return response()->json($tarefas);
    }

    private function criarTarefaReuniao($agenda, $agendaReuniao)
    {
        $tarefa = new \App\Models\Tarefa();
        $tarefa->rel_type = 'reuniao';
        $tarefa->rel_id = $agenda->id;
        $tarefa->task_subject = 'Reunião: ' . $agendaReuniao->vc_entidade;
        $tarefa->project_status = 'pendente';
        $tarefa->prioridade = 'Média';
        $tarefa->inicio = $agenda->data;
        $tarefa->hora_inicio = $agenda->hora;
        $tarefa->hora_termino = date('H:i:s', strtotime($agenda->hora . ' +1 hour'));
        $tarefa->descricao = 'Tarefa criada automaticamente para reunião: ' . $agendaReuniao->vc_motivo;
        $tarefa->save();

        // Atribuir tarefa ao advogado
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

        return view('admin.agendamento.reuniao.relatorio', $data);
    }

    public function gerarRelatorio(Request $request)
    {
        if (Auth::user()->user_type == 'ADV') {
            $query = DB::table('agenda AS a')
                ->join('agendamento_reuniaos AS ar', 'ar.agenda_id', '=', 'a.id')
                ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
                ->leftJoin('admin AS adm', 'adm.user_id', '=', 'a.advogado_id')
                ->leftJoin('pessoasingular AS ps', 'ps.id', '=', 'adm.pessoasingular_id')
                ->where('a.advogado_id', Auth::user()->id)
                ->select('a.*', 'ar.vc_entidade', 'ar.vc_motivo', 'cl.nome as cliente_nome', 'cl.sobrenome as cliente_sobrenome', 'cl.instituicao', 'ps.nome as advogado_nome', 'ps.sobrenome as advogado_sobrenome');
        } else {
            $query = DB::table('agenda AS a')
                ->join('agendamento_reuniaos AS ar', 'ar.agenda_id', '=', 'a.id')
                ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
                ->leftJoin('admin AS adm', 'adm.user_id', '=', 'a.advogado_id')
                ->leftJoin('pessoasingular AS ps', 'ps.id', '=', 'adm.pessoasingular_id')
                ->select('a.*', 'ar.vc_entidade', 'ar.vc_motivo', 'cl.nome as cliente_nome', 'cl.sobrenome as cliente_sobrenome', 'cl.instituicao', 'ps.nome as advogado_nome', 'ps.sobrenome as advogado_sobrenome');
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

        $pdf = \PDF::loadView('admin.agendamento.reuniao.relatorio_pdf', $data);
        return $pdf->stream('relatorio_reunioes_' . date('Y-m-d') . '.pdf');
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

    public function destroy($id) {}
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
