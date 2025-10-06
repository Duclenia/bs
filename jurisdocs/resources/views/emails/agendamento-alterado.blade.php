<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #007bff; color: white; padding: 20px; text-align: center; }
        .content { padding: 30px; background: #f9f9f9; }
        .footer { background: #333; color: white; padding: 15px; text-align: center; font-size: 12px; }
        .status { background: #e7f3ff; padding: 15px; border-left: 4px solid #007bff; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Alteração de Status - Agendamento</h1>
        </div>
        
        <div class="content">
            <p>Dignissimo(a) <strong>{{ $cliente_nome }}</strong>,</p>
            
            <p>O agendamento com o advogado <strong>{{ $advogado_nome }}</strong>, que vai se realizar na data <strong>{{ $data_agendamento }}</strong>, foi alterado para <strong>'{{ $novo_status }}'</strong>.</p>
            
            @if($status_anterior)
            <div class="status">
                <strong>Alteração:</strong> {{ $status_anterior }} → {{ $novo_status }}
            </div>
            @endif
            
            <p>Para mais informações, acesse sua conta no sistema JurisDocs.</p>
        </div>
        
        <div class="footer">
            <p>Atenciosamente,<br><strong>Equipe JurisDocs</strong></p>
        </div>
    </div>
</body>
</html>