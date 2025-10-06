<?php

namespace App\Http\Controllers\Cliente;

use App\Models\AgendamentoConsulta;
use App\Models\AgendamentoReuniao;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\{
    Cliente,
    Agenda
};
use App\Helpers\LogActivity;
use App\Http\Controllers\Cliente\AppointmentConsultaController;
use App\Http\Controllers\Cliente\AppointmentReuniaoController;

use App\Services\ZoomService;

use App\Traits\DatatablTrait;
use Illuminate\Auth\Access\Gate;
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller
{

    use DatatablTrait;


    private $cliente;
    private $agendaReuniao;
    private $agendaConsulta;
    private $clienteAgenda;

    public function __construct(Cliente $cliente, AppointmentConsultaController $ac, AppointmentReuniaoController $ar)
    {
        $this->cliente = $cliente;
        $this->agendaReuniao = $ar;
        $this->agendaConsulta = $ac;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return view('cliente.appointment.appointment');
    }
    public function consulta()
    {
        return view('cliente.appointment.consulta.appointment');
    }
    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $cliente = auth()->user()->cliente;

        if ($cliente->activo == 'S')
            return view('cliente.appointment.reuniao.appointment_create');
        else
            return back();
    }
    public function create_consulta()
    {
        $cliente = auth()->user()->cliente;

        if ($cliente->activo == 'S')
            return view('cliente.appointment.consulta.appointment_create');
        else
            return back();
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {

        try {
            $cliente = auth()->user()->cliente;

            $agenda = new Agenda();

            $agenda->cliente_id =  $agenda->cliente_id = $cliente->id;
            $agenda->email = $request->email;
            $agenda->telefone = $request->mobile;
            $agenda->data = date('Y-m-d H:i:s', strtotime(LogActivity::commonDateFromat($request->date)));
            $agenda->hora = date('H:i:s', strtotime($request->time));
            $agenda->observacao = addslashes($request->vc_nota);
            $agenda->type = 'exists';
            $custo = preg_replace('/\x{00A0}|\s/u', '', $request->custo);
            // Pega só a parte antes do ponto
            $agenda->custo = intval($custo);
            $agenda->advogado_id = $request->advogado_id;

            if ($request->vc_plataforma == 'zoom') {
                $zoom = new ZoomService();
                $data = $zoom->createMeeting(
                    $request->vc_tipo ?: 'reunião',
                    "{$request->date}T{$request->time}:00",
                    60
                );
                $agenda->vc_plataforma = $request->vc_plataforma;
                $agenda->join_url = $data['join_url'];
                $agenda->start_url = $data['start_url'];
            }
            $agenda->save();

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
            // Em produção, use log ao invés de dd()
            //dd(['message' => $e->getMessage(), 'trace' => $e->getTrace()]);
            return back()->with('error', 'Erro ao criar agenda.');
        }
    }


    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    public function appointmentList(Request $request)
    {

        $user = auth()->user();
        $isEdit = $user->can('appointment_edit');

        $cliente = $user->cliente;

        /*
          |----------------
          | Listing colomns
          |----------------
         */
        $columns = array(
            0 => 'id',
            1 => 'data',
            2 => 'hora',
            3 => 'tipo',
            4 => 'detalhes',
            5 => 'activo'
        );

        $totalData = DB::table('agenda AS a')
            ->leftJoin('agendamento_reuniaos AS ar', 'ar.agenda_id', '=', 'a.id')
            ->leftJoin('agendamento_consultas AS ac', 'ac.agenda_id', '=', 'a.id')
            ->where('a.cliente_id', $cliente->id)
            ->count();
        $totalRec = $totalData;

        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')];
        $dir = $request->input('order.0.dir');

        $search = $request->input('search.value');

        $terms = DB::table('agenda AS a')
            ->leftJoin('agendamento_reuniaos AS ar', 'ar.agenda_id', '=', 'a.id')
            ->leftJoin('agendamento_consultas AS ac', 'ac.agenda_id', '=', 'a.id')
            ->select(
                'a.id',
                'a.activo AS status',
                'a.data AS date',
                'a.hora AS time',
                'ar.vc_entidade',
                'ar.vc_motivo',
                'ar.vc_pataforma as reuniao_plataforma',
                'ac.vc_tipo',
                'ac.vc_area',
                'ac.vc_pataforma as consulta_plataforma'
            )
            ->where('a.cliente_id', $cliente->id)
            ->when($request->input('appoint_date_from'), function ($query, $iterm) {
                $iterm = LogActivity::commonDateFromat($iterm);
                return $query->whereDate('a.data', '>=', date('Y-m-d', strtotime($iterm)));
            })
            ->when($request->input('appoint_date_to'), function ($query, $iterm) {
                $iterm = LogActivity::commonDateFromat($iterm);
                return $query->whereDate('a.data', '<=', date('Y-m-d', strtotime($iterm)));
            })
            ->where(function ($query) use ($search) {
                return $query->where('a.activo', 'LIKE', "%{$search}%");
            })
            ->offset($start)
            ->limit($limit)
            ->orderBy($order, $dir)
            ->get();

        /*
          |--------------------------------------------
          | For table search filter from frontend site inside two table namely courses and courseterms.
          |--------------------------------------------
         */

        /*
          |----------------------------------------------------------------------------------------------------------------------------------
          | Creating json array with all records based on input from front end site like all,searcheded,pagination record (i.e 10,20,50,100).
          |----------------------------------------------------------------------------------------------------------------------------------
         */

        $totalFiltered = $terms->count();

        $data = array();
        if (!empty($terms)) {

            foreach ($terms as $term) {

                /**
                 * For HTMl action option like edit and delete
                 */

                $token = csrf_field();

                // $action_delete = '"'.route('sale-Admin.destroy', $cat->id).'"';
                $action_delete = route('cliente.agenda.destroy', $term->id);

                $delete = "<form action='{$action_delete}' method='post' onsubmit ='return  confirmDelete()'>
                {$token}
                            <input name='_method' type='hidden' value='DELETE'>
                            <button class='dropdown-item text-center' type='submit'  style='background: transparent;
    border: none;'>DELETE</button>
                          </form>";

                /**
                 * -/End
                 */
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
                $con .= ">Cancelado pelo cliente</option>";


                //for CANCEL BY ADVOCATE status
                $con .= "<option value='CANCEL BY ADVOCATE'";
                if ($term->activo == 'CANCEL BY ADVOCATE') {
                    $con .= "selected";
                }
                //$con .= ">Cancelado pelo advogado(a)</option>";


                $con .= "</select>";


                if ($isEdit) {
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

                // Determinar tipo e detalhes
                if ($term->vc_entidade) {
                    $nestedData['tipo'] = 'Reunião';
                    $nestedData['detalhes'] = $term->vc_entidade . ' - ' . $term->vc_motivo;
                } elseif ($term->vc_tipo) {
                    $nestedData['tipo'] = 'Consulta';
                    $nestedData['detalhes'] = $term->vc_tipo . ' - ' . $term->vc_area;
                } else {
                    $nestedData['tipo'] = 'Agenda';
                    $nestedData['detalhes'] = '-';
                }

                $nestedData['action'] = $this->action([
                    'edit' => route('cliente.agenda.edit', encrypt($term->id)),
                    'edit_permission' => 1
                ]);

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

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $appointment = Agenda::findOrFail(decrypt($id));

        return view('cliente.appointment.appointment_edit', compact('appointment'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $agenda = Agenda::findOrFail($id);

        $agenda->assunto = addslashes($request->assunto);
        $agenda->data = date('Y-m-d H:i', strtotime(LogActivity::commonDateFromat($request->date)));
        $agenda->hora = date('H:i:s', strtotime($request->time));
        $agenda->observacao = $request->note;
        $agenda->save();

        return redirect()->route('cliente.agenda.index')->with('success', "Agenda actualizada.");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
