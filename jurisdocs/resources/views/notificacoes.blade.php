@extends('admin.layout.app')
@section('title', 'Notificações')
@section('content')
    @component('component.heading', [
        'page_title' => 'Notificações de Agendamento',
    ])
    @endcomponent
    <div class="row">
        <div class="col-md-12 col-sm-12 col-xs-12">
            @include('component.error')
            <div class="x_panel">
                <div class="x_title">
                    <h2>Suas Notificações</h2>
                    <div class="clearfix"></div>
                </div>
                <div class="x_content">
                    @forelse($agenda_notificacoes as $notificacao)
                        <div class="alert {{ $notificacao->lida ? 'alert-secondary' : 'alert-info' }} notification-item"
                            data-id="{{ $notificacao->id }}" style="border-left: 4px solid #007bff;">
                            <div class="row">
                                <div class="col-md-10">
                                    <h5 class="alert-heading">
                                        <i class="fa fa-calendar-alt"></i> {{ $notificacao->titulo }}
                                        @if (!$notificacao->lida)
                                            <span class="badge badge-primary ml-2">Nova</span>
                                        @endif
                                    </h5>
                                    <p class="mb-2">{{ $notificacao->mensagem }}</p>
                                    <small class="text-muted">
                                        <i class="fa fa-clock"></i>
                                        {{ date('d/m/Y H:i', strtotime($notificacao->created_at)) }}
                                        @if ($notificacao->cliente_nome)
                                            | <i class="fa fa-user"></i> Cliente: {{ $notificacao->cliente_nome }}
                                        @endif
                                        @if ($notificacao->agenda_data)
                                            | <i class="fa fa-calendar"></i> Data:
                                            {{ date('d/m/Y H:i', strtotime($notificacao->agenda_data . '' . $notificacao->agenda_hora)) }}
                                        @endif
                                    </small>
                                </div>
                                <div class="col-md-2 text-right">
                                    @if (!$notificacao->lida)
                                        <button type="button" class="btn btn-sm btn-primary mark-as-read"
                                            data-id="{{ $notificacao->id }}">
                                            <i class="fa fa-check"></i> Marcar como Lida
                                        </button>
                                    @else
                                        <span class="badge badge-success"><i class="fa fa-check"></i> Lida</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-5">
                            <i class="fa fa-bell-slash fa-4x text-muted mb-3"></i>
                            <h4>Nenhuma notificação encontrada</h4>
                            <p class="text-muted">Você não possui notificações no momento.</p>
                        </div>
                    @endforelse

                    @if ($agenda_notificacoes->count() > 0)
                        <div class="text-center mt-3">
                            <button type="button" class="btn btn-success" id="mark-all">
                                <i class="fa fa-check-double"></i> Marcar Todas como Lidas
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" name="date_format_datepiker" id="date_format_datepiker" value="{{ $date_format_datepiker }}">

@endsection

@push('js')
    <script>
        $(document).ready(function() {
            // Marcar notificação individual como lida
            $('.mark-as-read').click(function(e) {
                e.preventDefault();
                var notificationId = $(this).data('id');
                var $notification = $(this).closest('.notification-item');

                $.ajax({
                    url: '{{ route('markNotification') }}',
                    method: 'POST',
                    data: {
                        id: notificationId,
                        _token: '{{ csrf_token() }}'
                    },
                    success: function() {
                        $notification.removeClass('alert-info').addClass('alert-secondary');
                        $notification.find('.badge-primary').remove();
                        $notification.find('.mark-as-read').replaceWith(
                            '<span class="badge badge-success"><i class="fas fa-check"></i> Lida</span>'
                            );
                    }
                });
            });

            // Marcar todas como lidas
            $('#mark-all').click(function(e) {
                e.preventDefault();

                $.ajax({
                    url: '{{ route('markNotification') }}',
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}'
                    },
                    success: function() {
                        location.reload();
                    }
                });
            });
        });
    </script>
@endpush
