<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>{{ $assunto }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: #28a745;
            color: white;
            padding: 20px;
            text-align: center;
        }

        .content {
            padding: 30px;
            background: #f9f9f9;
        }

        .footer {
            background: #333;
            color: white;
            padding: 15px;
            text-align: center;
            font-size: 12px;
        }

        .info {
            background: #d4edda;
            padding: 15px;
            border-left: 4px solid #28a745;
            margin: 20px 0;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>Novo Agendamento Criado</h1>
        </div>

        <div class="content">
            <p>Dignissimo(a) <strong>{{ $cliente_nome }}</strong>,</p>

            <p>Seu agendamento com o advogado <strong>{{ $advogado_nome }}</strong> foi criado com sucesso.</p>

            <div class="info">
                <strong>Detalhes do Agendamento:</strong><br>
                <p><strong>Data: {{ $data_agendamento }}<br></p>
                <p><strong>Status: {{ $status }}</p>
                <p><strong>Plataforma:</strong> {{ $plataforma }}</p>
                <p><strong>Link de participação: </strong><a href="{{ $join_url }}">{{ $join_url }}</a></p>
            </div>

            <p>Para mais informações, acesse sua conta no sistema JurisDocs.</p>
        </div>

        <div class="footer">
            <p>Atenciosamente,<br><strong>Equipe JurisDocs</strong></p>
        </div>
    </div>
</body>

</html>
