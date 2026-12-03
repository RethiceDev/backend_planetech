<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Rapport de présence</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.5;">
    <h2>Bonjour {{ trim(($user->name ?? '') . ' ' . ($user->prenoms ?? '')) }},</h2>

    <p>
        Voici votre rapport de présence pour la période du <strong>{{ \Illuminate\Support\Carbon::parse($startDate)->format('d/m/Y') }}</strong>
        au <strong>{{ \Illuminate\Support\Carbon::parse($endDate)->format('d/m/Y') }}</strong>
        @if ($user->poste)
            (Poste : <strong>{{ $user->poste }}</strong>)
        @endif.
    </p>

    <ul>
        <li><strong>Jours pointés :</strong> {{ $summary['days_present'] }}</li>
        <li><strong>À l'heure :</strong> {{ $summary['days_ontime'] }}</li>
        <li><strong>En retard :</strong> {{ $summary['days_late'] }}</li>
        <li><strong>Jours ouvrés sans pointage (période) :</strong> {{ $summary['days_absent_estimate'] }}</li>
    </ul>

    @if ($attendances->isNotEmpty())
        <table border="1" cellpadding="8" cellspacing="0" style="border-collapse: collapse; width: 100%; margin-top: 12px;">
            <thead>
                <tr style="background-color: #f3f4f6;">
                    <th align="left">Date</th>
                    <th align="left">Statut</th>
                    <th align="left">Arrivée</th>
                    <th align="left">Départ</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($attendances as $att)
                    <tr>
                        <td>{{ $att->date?->format('d/m/Y') ?? $att->date }}</td>
                        <td>{{ $att->status === 'late' ? 'En retard' : "À l'heure" }}</td>
                        <td>{{ $att->check_in_at?->format('H:i') ?? '—' }}</td>
                        <td>{{ $att->check_out_at?->format('H:i') ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>Aucun pointage enregistré sur cette période.</p>
    @endif

    <p style="margin-top: 20px; font-size: 12px; color: #6b7280;">
        Message automatique — Planetech SARL.
    </p>
</body>
</html>
