<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #0d6efd; padding-bottom: 15px; margin-bottom: 25px; }
        .header h1 { margin: 0; font-size: 20px; color: #0d6efd; }
        .meta { margin-bottom: 20px; color: #6c757d; }
        table { width: 100%; border-collapse: collapse; }
        table th { background: #0d6efd; color: #fff; padding: 8px; text-align: left; font-size: 10px; }
        table td { padding: 7px 8px; border-bottom: 1px solid #dee2e6; }
        table tr:nth-child(even) { background: #f8f9fa; }
        .summary { margin-top: 25px; padding: 15px; background: #f8f9fa; border: 1px solid #dee2e6; }
        .footer { margin-top: 30px; text-align: center; font-size: 10px; color: #6c757d; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $title }}</h1>
        <p>AutoShare — Rapport généré le {{ now()->format('d/m/Y à H:i') }}</p>
    </div>

    <div class="meta">
        <strong>Période :</strong> {{ $data['period'] ?? 'Non spécifiée' }}<br>
        @if (isset($data['generated_by']))
            <strong>Généré par :</strong> {{ $data['generated_by'] }}<br>
        @endif
    </div>

    @if (isset($data['summary']) && is_array($data['summary']))
        <div class="summary">
            <strong>Résumé</strong>
            <table style="margin-top:10px;">
                @foreach ($data['summary'] as $label => $value)
                    <tr>
                        <td style="border:none;background:transparent;width:60%;">{{ $label }}</td>
                        <td style="border:none;background:transparent;font-weight:bold;">{{ $value }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    @if (isset($data['rows']) && is_array($data['rows']) && count($data['rows']) > 0)
        @php $headers = $data['headers'] ?? array_keys($data['rows'][0]); @endphp
        <table style="margin-top:25px;">
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        <th>{{ is_string($header) ? $header : '' }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($data['rows'] as $row)
                    <tr>
                        @if (is_array($row))
                            @foreach ($row as $cell)
                                <td>{{ $cell }}</td>
                            @endforeach
                        @else
                            <td colspan="{{ count($headers) }}">{{ $row }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p style="text-align:center;color:#6c757d;margin-top:40px;">Aucune donnée à afficher pour cette période.</p>
    @endif

    <div class="footer">
        Document confidentiel — AutoShare © {{ date('Y') }}
    </div>
</body>
</html>
