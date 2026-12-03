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
        <li><strong>Absences :</strong> {{ $summary['days_absent_estimate'] }}</li>
    </ul>

    @if (! empty($attendances) && count($attendances) > 0)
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
                @foreach ($attendances as $row)
                    @php
                        $isRow = is_array($row);
                        $att = $isRow ? ($row['attendance'] ?? null) : $row;
                        $dayLabel = $isRow && isset($row['date'])
                            ? \Illuminate\Support\Carbon::parse($row['date'])->format('d/m/Y')
                            : ($att?->date?->format('d/m/Y') ?? '—');

                        if (! $att) {
                            $statusLabel = 'Absent';
                            $statusColor = '#b91c1c';
                        } elseif ($att->status === 'late') {
                            $statusLabel = 'En retard';
                            $statusColor = '#b45309';
                        } else {
                            $statusLabel = "À l'heure";
                            $statusColor = '#15803d';
                        }
                    @endphp
                    <tr>
                        <td>{{ $dayLabel }}</td>
                        <td style="color: {{ $statusColor }}; font-weight: bold;">{{ $statusLabel }}</td>
                        <td>{{ $att?->check_in_at?->format('H:i') ?? '—' }}</td>
                        <td>{{ $att?->check_out_at?->format('H:i') ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>Aucun jour ouvré sur cette période.</p>
    @endif

    <p style="margin-top: 20px; font-size: 12px; color: #6b7280;">
        Message automatique — Planetech SARL.
    </p>
</body>
</html>
