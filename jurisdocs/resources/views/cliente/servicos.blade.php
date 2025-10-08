@extends('admin.layout.app')
@section('title', 'Serviços')
@section('content')
    <div class="">
        @component('component.heading', [
            'page_title' => 'Serviços Disponíveis',
            'permission' => 1,
        ])
        @endcomponent

        <div class="clearfix"></div>

        <div class="row">
            @forelse($servicos as $servico)
                <div class="col-md-4 col-sm-6 col-xs-12 mb-4">
                    <div class="x_panel">
                        <div class="x_title">
                            <h2>{{ $servico->nome }}</h2>
                            <div class="clearfix"></div>
                        </div>
                        <div class="x_content text-center">
                            <div class="pricing-card">
                                <div class="price-tag">
                                    <span class="currency">kz</span>
                                    <span class="amount">{{ number_format($servico->valor, 2, ',', '.') }}</span>
                                </div>
                                <div class="service-description mt-3">
                                    <p class="text-muted">Serviço profissional de qualidade</p>
                                </div>
                                <div class="mt-4">

                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-md-12">
                    <div class="x_panel">
                        <div class="x_content text-center">
                            <h4>Nenhum serviço disponível no momento</h4>
                            <p class="text-muted">Entre em contato conosco para mais informações</p>
                        </div>
                    </div>
                </div>
            @endforelse
        </div>
    </div>


@endsection

@push('style')
<style>
.pricing-card {
    padding: 20px;
}

.price-tag {
    font-size: 2.5rem;
    font-weight: bold;
    color: #2A3F5F;
    margin-bottom: 20px;
}

.currency {
    font-size: 1.5rem;
    vertical-align: top;
}

.amount {
    font-size: 3rem;
}

.service-description {
    min-height: 50px;
}

.x_panel {
    transition: transform 0.2s;
}

.x_panel:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.mb-4 {
    margin-bottom: 1.5rem;
}
</style>
@endpush

@push('js')

@endpush
