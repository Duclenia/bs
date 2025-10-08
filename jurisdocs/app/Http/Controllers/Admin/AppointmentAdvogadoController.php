<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\{Agenda, AgendamentoConsulta, AgendamentoReuniao};
use App\Helpers\LogActivity;
use App\Traits\DatatablTrait;
use DB;

class AppointmentAdvogadoController extends Controller
{
    use DatatablTrait;

    public function index()
    {
        return view('admin.agendamento.advogado.appointment');
    }

    public function appointmentList(Request $request)
    {
        $user = auth()->user();
        $advogadoId = $user->id;

        $columns = array(
            0 => 'id',
            1 => 'tipo',
            2 => 'cliente',
            3 => 'data_hora',
            4 => 'detalhes',
            5 => 'status'
        );

        $totalData = DB::table('agenda AS a')
            ->leftJoin('factura AS f', 'f.agenda_id', '=', 'a.id')
            ->leftJoin('payment_receiveds AS pr', 'pr.factura_id', '=', 'f.id')
            ->where('a.advogado_id', $advogadoId)
            ->where('pr.status', 'Aprovado')
            ->count();

        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')];
        $dir = $request->input('order.0.dir');
        $search = $request->input('search.value');

        $terms = DB::table('agenda AS a')
            ->leftJoin('agendamento_reuniaos AS ar', 'ar.agenda_id', '=', 'a.id')
            ->leftJoin('agendamento_consultas AS ac', 'ac.agenda_id', '=', 'a.id')
            ->leftJoin('area_consultas as acs', 'acs.id', '=', 'ac.area_id')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
            ->leftJoin('factura AS f', 'f.agenda_id', '=', 'a.id')
            ->leftJoin('payment_receiveds AS pr', 'pr.factura_id', '=', 'f.id')
            ->select(
                'a.id',
                'a.data',
                'a.hora',
                'a.activo',
                'cl.nome as cliente_nome',
                'cl.sobrenome as cliente_sobrenome',
                'cl.instituicao',
                'ar.vc_entidade as reuniao_entidade',
                'ar.vc_motivo as reuniao_motivo',
                'ac.vc_tipo as consulta_tipo',
                'acs.vc_area as consulta_area',
                DB::raw('CASE WHEN ar.id IS NOT NULL THEN "Reunião" ELSE "Consulta" END as tipo_agendamento')
            )
            ->where('a.advogado_id', $advogadoId)
            ->where('pr.status', 'Aprovado')
            ->when($request->input('appoint_date_from'), function ($query, $item) {
                $item = LogActivity::commonDateFromat($item);
                return $query->whereDate('a.data', '>=', date('Y-m-d', strtotime($item)));
            })
            ->when($request->input('appoint_date_to'), function ($query, $item) {
                $item = LogActivity::commonDateFromat($item);
                return $query->whereDate('a.data', '<=', date('Y-m-d', strtotime($item)));
            })
            ->where(function ($query) use ($search) {
                return $query->where('cl.nome', 'LIKE', "%{$search}%")
                    ->orWhere('cl.sobrenome', 'LIKE', "%{$search}%")
                    ->orWhere('cl.instituicao', 'LIKE', "%{$search}%")
                    ->orWhere('ar.vc_entidade', 'LIKE', "%{$search}%")
                    ->orWhere('ac.vc_tipo', 'LIKE', "%{$search}%");
            })
            ->offset($start)
            ->limit($limit)
            ->orderBy($order, $dir)
            ->get();

        $totalFiltered = DB::table('agenda AS a')
            ->leftJoin('agendamento_reuniaos AS ar', 'ar.agenda_id', '=', 'a.id')
            ->leftJoin('agendamento_consultas AS ac', 'ac.agenda_id', '=', 'a.id')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
            ->leftJoin('factura AS f', 'f.agenda_id', '=', 'a.id')
            ->leftJoin('payment_receiveds AS pr', 'pr.factura_id', '=', 'f.id')
            ->where('a.advogado_id', $advogadoId)
            ->where('pr.status', 'Aprovado')
            ->when($request->input('appoint_date_from'), function ($query, $item) {
                $item = LogActivity::commonDateFromat($item);
                return $query->whereDate('a.data', '>=', date('Y-m-d', strtotime($item)));
            })
            ->when($request->input('appoint_date_to'), function ($query, $item) {
                $item = LogActivity::commonDateFromat($item);
                return $query->whereDate('a.data', '<=', date('Y-m-d', strtotime($item)));
            })
            ->where(function ($query) use ($search) {
                return $query->where('cl.nome', 'LIKE', "%{$search}%")
                    ->orWhere('cl.sobrenome', 'LIKE', "%{$search}%")
                    ->orWhere('cl.instituicao', 'LIKE', "%{$search}%")
                    ->orWhere('ar.vc_entidade', 'LIKE', "%{$search}%")
                    ->orWhere('ac.vc_tipo', 'LIKE', "%{$search}%");
            })
            ->count();

        $data = array();
        if (!empty($terms)) {
            foreach ($terms as $term) {
                $nestedData['id'] = $term->id;
                $nestedData['tipo'] = $term->tipo_agendamento;

                $cliente = $term->cliente_nome . ' ' . $term->cliente_sobrenome;
                if ($term->instituicao) {
                    $cliente .= ' (' . $term->instituicao . ')';
                }
                $nestedData['cliente'] = htmlspecialchars($cliente);

                $nestedData['data_hora'] = date('d/m/Y H:i', strtotime($term->data . ' ' . $term->hora));

                if ($term->tipo_agendamento == 'Reunião') {
                    $nestedData['detalhes'] = htmlspecialchars($term->reuniao_entidade . ' - ' . $term->reuniao_motivo);
                } else {
                    $nestedData['detalhes'] = htmlspecialchars($term->consulta_tipo . ' - ' . $term->consulta_area);
                }
                $viewRoute = route('advogado.show', encrypt($term->id));

                if ($term->activo == 'OPEN') {
                    $statusText = '<span class="badge badge-success">Aberto</span>';
                } elseif ($term->activo == 'CANCEL BY CLIENT') {
                    $statusText = '<span class="badge badge-warning">Cancelado pelo cliente</span>';
                } elseif ($term->activo == 'CANCEL BY ADVOCA') {
                    $statusText = '<span class="badge badge-danger">Cancelado pelo advogado</span>';
                } elseif ($term->activo == 'SERVED') {

                    $statusText = '<span class="badge badge-primary">Atendido</span>';
                } elseif ($term->activo == 'PENDING') {
                    $statusText = '<span class="badge badge-secondary">Pendente</span>';
                } elseif ($term->activo == 'TO FORWARD') {
                    $statusText = '<span class="badge badge-secondary">Reencaminhado</span>';
                } else {
                    $statusText = '<span class="badge badge-info">' . $term->activo . '</span>';
                }
                $nestedData['status'] = $statusText;

                $actions = [
                    'view' => $viewRoute
                ];
                $nestedData['action'] = $this->action($actions);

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

    public function show($id)
    {
        $user = auth()->user();
        $advogadoId = $user->id;

        // Verificar se é reunião ou consulta
        $agenda = DB::table('agenda AS a')
            ->leftJoin('agendamento_reuniaos AS ar', 'ar.agenda_id', '=', 'a.id')
            ->leftJoin('agendamento_consultas AS ac', 'ac.agenda_id', '=', 'a.id')
            ->where('a.id', decrypt($id))
            ->where('a.advogado_id', $advogadoId)
            ->select('a.*', 'ar.id as reuniao_id', 'ac.id as consulta_id')
            ->first();

        if (!$agenda) {
            return back()->with('error', 'Agendamento não encontrado.');
        }

        if ($agenda->reuniao_id) {
            // É uma reunião
            $data['appointment'] = Agenda::join('agendamento_reuniaos AS ar', 'ar.agenda_id', '=', 'agenda.id')
                ->leftJoin('cliente AS cl', 'cl.id', '=', 'agenda.cliente_id')
                ->leftJoin('admin AS adm', 'adm.user_id', '=', 'agenda.advogado_id')
                ->leftJoin('pessoasingular AS ps', 'ps.id', '=', 'adm.pessoasingular_id')
                ->leftJoin('factura as f', 'f.agenda_id', 'agenda.id')
                ->leftJoin('payment_receiveds as pr', 'pr.factura_id', 'f.id')
                ->where('agenda.id', decrypt($id))
                ->where('agenda.advogado_id', $advogadoId)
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
        } else {
            // É uma consulta
            $data['appointment'] = Agenda::join('agendamento_consultas AS ac', 'ac.agenda_id', '=', 'agenda.id')
                ->leftJoin('cliente AS cl', 'cl.id', '=', 'agenda.cliente_id')
                ->leftJoin('admin AS adm', 'adm.user_id', '=', 'agenda.advogado_id')
                ->leftJoin('pessoasingular AS ps', 'ps.id', '=', 'adm.pessoasingular_id')
                ->leftJoin('factura as f', 'f.agenda_id', 'agenda.id')
                ->leftJoin('payment_receiveds as pr', 'pr.factura_id', 'f.id')
                ->where('agenda.id', decrypt($id))
                ->where('agenda.advogado_id', $advogadoId)
                ->select(
                    'f.*',
                    'pr.*',
                    'agenda.*',
                    'ac.*',
                    'agenda.id as id_agenda',
                    'cl.nome as cliente_nome',
                    'cl.sobrenome as cliente_sobrenome',
                    'cl.instituicao as cliente_instituicao',
                    'ps.nome as advogado_nome',
                    'ps.sobrenome as advogado_sobrenome'
                )
                ->first();

            return view('admin.agendamento.consulta.appointment_show', $data);
        }
    }
}
