@php
    use Carbon\Carbon;
    use Illuminate\Support\Str;

    $etats = [
        'neuf'                  => 'Neuf',
        'partiellement_utilise' => 'Partiellement utilisé',
        'vieux'                 => 'Usagé',
        'defectueux'            => 'Défectueux',
    ];

    $titres = [
        'argent'         => 'DÉCHARGE DE REMISE DE FONDS',
        'materiel'       => 'DÉCHARGE DE REMISE DE MATÉRIEL',
        'responsabilite' => 'DÉCHARGE DE RESPONSABILITÉ',
    ];

    $dateLongue = Carbon::parse($decharge->created_at)->locale('fr')->translatedFormat('j F Y');
    $heure      = Carbon::parse($decharge->created_at)->format('H\hi');
    $lieu       = config('decharge.lieu');

    // ---- Remise d'argent : salaire ou autre motif ? ----
    $estSalaire = false;
    if ($decharge->type === 'argent') {
        $motifNormalise = Str::lower(Str::ascii((string) $decharge->motif));
        $estSalaire = Str::contains($motifNormalise, ['salaire', 'paie', 'paye', 'remuneration', 'solde de tout compte']);
    }

    $titre = $titres[$decharge->type] ?? 'DÉCHARGE';
    if ($estSalaire) {
        $titre = 'DÉCHARGE DE PAIEMENT DE SALAIRE';
    }

    // Montants en lettres
$enLettres = function ($n) {
    if (!class_exists(\NumberFormatter::class)) return null;
    $txt = (new \NumberFormatter('fr', \NumberFormatter::SPELLOUT))->format((int) round((float) $n));
    return $txt === false ? null : mb_strtoupper(mb_substr($txt, 0, 1)) . mb_substr($txt, 1) . ' francs CFA';
};
$montantLettres = $decharge->type === 'argent' ? $enLettres($decharge->somme) : null;
$totalLettres   = !is_null($decharge->montant_total) ? $enLettres($decharge->montant_total) : null;

// Colonnes facultatives du tableau de matériel
$afficherEtat = $decharge->items->contains(fn ($i) => !empty($i->etat));
$afficherPrix = $decharge->items->contains(fn ($i) => $i->prix_unitaire !== null || $i->prix_global !== null);

// Colonnes facultatives du tableau de matériel
$afficherEtat = $decharge->items->contains(fn ($i) => !empty($i->etat));
$afficherPrix = $decharge->items->contains(fn ($i) => $i->prix_unitaire !== null || $i->prix_global !== null);

    // Accords singulier / pluriel pour le matériel
    $nbTotal = (int) $decharge->items->sum('quantite');
    $pluriel = $nbTotal > 1;

    $leMateriel = $pluriel ? 'ces matériels' : 'ce matériel';

$totalTxt = null;
if (!is_null($decharge->montant_total)) {
    $totalTxt = '<strong>' . number_format((float) $decharge->montant_total, 0, ',', ' ') . ' FCFA</strong>'
        . ($totalLettres ? ' (<em>' . e($totalLettres) . '</em>)' : '');
}

    // ---- Rôle, entreprise et coordonnées facultatifs du bénéficiaire ----
    $qualiteParts = [];
    if (!empty(trim((string) $decharge->role))) {
        $qualiteParts[] = 'agissant en qualité de <strong>' . e(trim($decharge->role)) . '</strong>';
    }
    if (!empty(trim((string) $decharge->entreprise))) {
        $qualiteParts[] = (empty($qualiteParts) ? 'au sein de ' : 'au sein de ')
            . '<strong>' . e(trim($decharge->entreprise)) . '</strong>';
    }
    $qualiteTxt = !empty($qualiteParts) ? ', ' . implode(' ', $qualiteParts) : '';

    $contactParts = [];
    if (!empty(trim((string) $decharge->numero))) {
        $contactParts[] = 'joignable au <strong>' . e(trim($decharge->numero)) . '</strong>';
    }
    if (!empty(trim((string) $decharge->email))) {
        $contactParts[] = (empty($contactParts) ? 'joignable à' : 'et à')
            . ' l\'adresse électronique <strong>' . e(trim($decharge->email)) . '</strong>';
    }
    $contactTxt = !empty($contactParts) ? ', ' . implode(' ', $contactParts) : '';

    // Entreprise du bénéficiaire (vide = rien n'est affiché)
$entrepriseBenef = trim((string) $decharge->entreprise);
$societeMateriel = $entrepriseBenef !== '' ? '<strong>' . e($entrepriseBenef) . '</strong>' : null;

// Fournisseur / livreur
$fournisseurTxt = '<strong>' . e($decharge->fournisseur_nom ?: '........................') . '</strong>';
if (trim((string) $decharge->fournisseur_entreprise) !== '') {
    $fournisseurTxt .= ' (représentant l\'entreprise <strong>' . e(trim($decharge->fournisseur_entreprise)) . '</strong>)';
}

    // ---- Partie qui signe à droite ----
    $partieDroite = $decharge->type === 'materiel'
        ? ($decharge->fournisseur_entreprise ?: 'le fournisseur')
        : 'PLANETECH SARL';
$delaiMed = (int) config('decharge.delai_mise_en_demeure', 7);
$penalite = config('decharge.penalite_retard'); // facultatif, ex. : "1 % du montant par mois de retard"

@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ $decharge->reference }}</title>
    <style>
        @page { margin: 28px 40px 50px 40px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11.5px; color: #1f2937; line-height: 1.6; }

        .entete { width: 100%; border-collapse: collapse; border-bottom: 3px double #000000; margin-bottom: 6px; }
        .entete td { vertical-align: middle; padding: 0 0 6px 0; }
        .entete .logo-cell { width: 95px; text-align: left; }
        .entete .logo-cell img { width: 85px; }
        .entete .txt-cell { text-align: center; }
        .entete .nom { font-family: 'Times', serif; font-size: 30px; font-weight: bold; letter-spacing: 2px; color: #000000; line-height: 1.1; border-bottom: 1px solid #000000; padding-bottom: 3px; margin-bottom: 4px; }
        .entete .lignes { font-family: 'Times', serif; font-size: 9.5px; font-style: italic; font-weight: bold; color: #000000; line-height: 1.45; }

        .titre { text-align: center; margin: 22px 0 4px; font-size: 16px; font-weight: bold; color: #1b4d3e; letter-spacing: 0.5px; }
        .ref { text-align: center; font-size: 10.5px; color: #6b7280; margin-bottom: 20px; }

        p.texte { text-align: justify; margin: 0 0 10px; }

        .encadre { border: 1px solid #bbf7d0; background: #f0fdf4; padding: 10px 14px; margin: 12px 0; }

        table.list { width: 100%; border-collapse: collapse; margin: 8px 0 12px; }
        table.list th { background: #1b4d3e; color: #ffffff; padding: 6px; text-align: left; font-size: 10.5px; border: 1px solid #1b4d3e; }
        table.list td { border: 1px solid #cbd5e1; padding: 6px; font-size: 10.5px; }

        .engagement-paiement { border-left: 3px solid #1b4d3e; background: #f8fafc; padding: 8px 12px; margin: 10px 0 12px; }
        .engagement-paiement ol { margin: 4px 0 0; padding-left: 18px; }
        .engagement-paiement li { margin-bottom: 4px; text-align: justify; }

        .conclusion { margin-top: 16px; }

        /* Zones de signature : laissées vides, à remplir à la main après impression */
        table.sign { width: 100%; margin-top: 26px; border-collapse: collapse; page-break-inside: avoid; }
        table.sign td { width: 50%; vertical-align: top; text-align: center; padding: 0 10px; }
        .sign-titre { font-weight: bold; font-size: 11px; margin-bottom: 6px; }
        .sign-box { height: 90px; border-bottom: 1px solid #94a3b8; }
        .sign-nom { font-size: 10.5px; margin-top: 4px; color: #475569; }

        .footer { position: fixed; bottom: -30px; left: 0; right: 0; text-align: center; font-size: 9px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 6px; }
    </style>
</head>
<body>

    <table class="entete">
        <tr>
            <td class="logo-cell">
                @if(!empty($logo))
                    <img src="{{ $logo }}" alt="PLANETECH SARL">
                @endif
            </td>
            <td class="txt-cell">
                <div class="nom">PLANETECH SarL</div>
                <div class="lignes">
                    Tous Travaux de BTP - Conception - Etudes et de Réalisation d'Ouvrage d'Art<br>
                    Vente et Négoce de Matériel Electrique - Plomberie - Réseau Informatique - Téléphone<br>
                    Climatiseur - Fond Caméra de Surveillance - Alarme - Incendie et Intrusion<br>
                    Expertise et Maîtrise d'Ouvrage - Commerce Général
                </div>
            </td>
        </tr>
    </table>

    <div class="titre">{{ $titre }}</div>
    <div class="ref">Référence : <strong>{{ $decharge->reference }}</strong></div>

    {{-- ===================== PRÉAMBULE (commun) ===================== --}}
    <p class="texte">
        Je soussigné(e), <strong>{{ $decharge->nom }}</strong>{!! $qualiteTxt !!}{!! $contactTxt !!},
        reconnais et déclare par la présente ce qui suit :
    </p>

    {{-- ===================== CORPS SELON LE TYPE ===================== --}}
    @if($decharge->type === 'argent' && $estSalaire)

        {{-- ---- Salaire ---- --}}
        <p class="texte">
            Avoir reçu de la société <strong>PLANETECH SARL</strong>, ce jour, la somme de
            <strong>{{ number_format((float) $decharge->somme, 0, ',', ' ') }} FCFA</strong>@if($montantLettres)
            (<em>{{ $montantLettres }}</em>)@endif,
            en paiement de : <strong>{{ $decharge->motif }}</strong>.
        </p>

        <p class="texte">
            Je reconnais avoir perçu cette somme intégralement, au titre de la rémunération indiquée ci-dessus.
        </p>

        <p class="texte">
            En conséquence, <strong>PLANETECH SARL est déchargée de toute obligation de paiement</strong>
            relative à cette somme, dont je reconnais avoir pris possession intégralement.
        </p>

    @elseif($decharge->type === 'argent')

        {{-- ---- Remise de fonds (hors salaire) ---- --}}
        <p class="texte">
            Avoir reçu de la société <strong>PLANETECH SARL</strong>, ce jour, la somme de
            <strong>{{ number_format((float) $decharge->somme, 0, ',', ' ') }} FCFA</strong>@if($montantLettres)
            (<em>{{ $montantLettres }}</em>)@endif,
            au titre de : <strong>{{ $decharge->motif }}</strong>.
        </p>

        @if($decharge->date_livraison || $decharge->date_justificatifs)
    <p class="texte">
        Je m'engage à affecter cette somme exclusivement à l'usage pour lequel elle m'a été remise,
        et à respecter les engagements suivants :
    </p>

    <div class="engagement-paiement">
        <p class="texte"><strong>Engagements de livraison et de justification</strong></p>
        <ol>
            @if($decharge->date_livraison)
                <li>
                    Livrer à PLANETECH SARL, au plus tard le
                    <strong>{{ $decharge->date_livraison->locale('fr')->translatedFormat('j F Y') }}</strong>,
                    le bien, la prestation ou le résultat attendu au titre de : {{ $decharge->motif }}.
                </li>
            @endif
            @if($decharge->date_justificatifs)
                <li>
                    Remettre à PLANETECH SARL, au plus tard le
                    <strong>{{ $decharge->date_justificatifs->locale('fr')->translatedFormat('j F Y') }}</strong>,
                    les justificatifs de l'emploi des fonds (factures, bordereaux de livraison, reçus)
                    et lui restituer tout reliquat à cette même date.
                </li>
            @endif
            <li>
                À défaut de livraison ou de justification à ces dates, sauf report accordé par écrit par
                PLANETECH SARL, et après une mise en demeure restée sans effet pendant {{ $delaiMed }} jours,
                restituer l'intégralité des sommes reçues ou non justifiées.
            </li>
        </ol>
    </div>
@else
    {{-- Sans engagement : texte d'origine --}}
    <p class="texte">
        Je m'engage à affecter cette somme exclusivement à l'usage pour lequel elle m'a été remise,
        et à en justifier l'emploi auprès de PLANETECH SARL sur simple demande, pièces à l'appui.
        Tout reliquat éventuel devra lui être restitué dans les meilleurs délais.
    </p>
@endif

        <p class="texte">
            En conséquence, <strong>PLANETECH SARL est déchargée de toute obligation de remise</strong>
            relative à cette somme, dont je reconnais avoir pris possession intégralement.
        </p>

    @elseif($decharge->type === 'materiel')

    <p class="texte">
        Avoir reçu de la part de {!! $fournisseurTxt !!}, ce jour,{!! $societeMateriel ? ' par ' . $societeMateriel . ',' : '' !!}
        {{ $pluriel ? 'les matériels et/ou documents désignés' : 'le matériel ou document désigné' }}
        ci-après, selon les informations indiquées :
    </p>

    <table class="list">
        <thead>
            <tr>
                <th width="28">N°</th>
                <th>Désignation</th>
                <th width="40" style="text-align:center;">Qté</th>
                @if($afficherPrix)
                    <th width="85" style="text-align:right;">Prix unitaire</th>
                    <th width="85" style="text-align:right;">Prix global</th>
                @endif
                @if($afficherEtat)
                    <th width="110">État à la réception</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach($decharge->items as $i => $item)
                <tr>
                    <td style="text-align:center;">{{ $i + 1 }}</td>
                    <td>{{ $item->designation }}</td>
                    <td style="text-align:center;">{{ $item->quantite }}</td>
                    @if($afficherPrix)
                        <td style="text-align:right;">{{ $item->prix_unitaire !== null ? number_format($item->prix_unitaire, 0, ',', ' ') : '—' }}</td>
                        <td style="text-align:right;">{{ $item->prix_global !== null ? number_format($item->prix_global, 0, ',', ' ') : '—' }}</td>
                    @endif
                    @if($afficherEtat)
                        <td>{{ !empty($item->etat) ? ($etats[$item->etat] ?? ucfirst(str_replace('_', ' ', $item->etat))) : '—' }}</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>

    @if(!is_null($decharge->montant_total))
        <p class="texte">
            <strong>Montant total : {{ number_format((float) $decharge->montant_total, 0, ',', ' ') }} FCFA</strong>
            @if($totalLettres) (<em>{{ $totalLettres }}</em>) @endif
        </p>
    @endif

    @if($decharge->echeances->isNotEmpty())
    @php $debiteurTxt = $societeMateriel ?: 'le déclarant'; @endphp

    <div class="engagement-paiement">
        <p class="texte">
            <strong>Engagement de paiement.</strong>
            Pour le règlement de {{ $pluriel ? 'ces matériels' : 'ce matériel' }}, {!! $debiteurTxt !!}
            s'engage à payer à {{ $partieDroite }} la somme totale de
            <strong>{{ number_format((float) $decharge->echeances->sum('montant'), 0, ',', ' ') }} FCFA</strong>
            selon l'échéancier suivant :
        </p>

        <table class="list">
            <thead>
                <tr>
                    <th width="40">N°</th>
                    <th>Date d'échéance</th>
                    <th style="text-align:right;">Montant (FCFA)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($decharge->echeances as $k => $ech)
                    <tr>
                        <td style="text-align:center;">{{ $k + 1 }}</td>
                        <td>{{ $ech->date_echeance->locale('fr')->translatedFormat('j F Y') }}</td>
                        <td style="text-align:right;">{{ number_format((float) $ech->montant, 0, ',', ' ') }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="2"><strong>Total</strong></td>
                    <td style="text-align:right;"><strong>{{ number_format((float) $decharge->echeances->sum('montant'), 0, ',', ' ') }}</strong></td>
                </tr>
            </tbody>
        </table>

        <ol>
            <li>Chaque échéance est payable au plus tard à la date indiquée, sans autre avis ni rappel.</li>
            <li>
                À défaut de paiement à une échéance, et après une mise en demeure écrite restée sans effet pendant
                {{ $delaiMed }} jours, la totalité du solde restant dû devient immédiatement exigible.
            </li>
            @if(!empty($penalite))
                <li>Tout retard de paiement donne lieu à une pénalité de {{ $penalite }}.</li>
            @endif
            <li>Chaque paiement fait l'objet d'un reçu daté et signé par la partie qui le reçoit.</li>
        </ol>
    </div>
@else
    {{-- Anciennes décharges (sans échéancier) --}}
    <p class="texte engagement-paiement">
        <strong>Engagement de paiement :</strong> Les parties conviennent que le règlement des sommes dues au titre
        {{ $pluriel ? 'des matériels et/ou documents listés' : 'du matériel ou document listé' }} ci-dessus
        interviendra selon les modalités et échéances convenues entre elles, sous réserve de conformité
        et de validation des pièces justificatives correspondantes.
    </p>
@endif

    <p class="texte">
        @if($societeMateriel)
            {{ $decharge->nom }} ( représentant de {!! $societeMateriel !!} ) reconnaît {{ $pluriel ? 'les avoir reçus' : 'l\'avoir reçu' }}
            et s'engage à {{ $pluriel ? 'les' : 'le' }} traiter selon les termes de la convention d'intervention ou de dépôt convenue.
        @else
            Je reconnais {{ $pluriel ? 'les avoir reçus' : 'l\'avoir reçu' }}
            et m'engage à {{ $pluriel ? 'les' : 'le' }} traiter selon les termes de la convention d'intervention ou de dépôt convenue.
        @endif
    </p>

    <p class="texte">
        La présente décharge atteste de la réception effective{!! $societeMateriel ? ' par ' . $societeMateriel : '' !!}
        {{ $pluriel ? 'des éléments listés' : 'de l\'élément listé' }} ci-dessus à la date mentionnée.
    </p>

    @elseif($decharge->type === 'responsabilite')

        <p class="texte">
            Assumer, en toute connaissance de cause, l'entière responsabilité de la situation,
            de l'opération ou de l'engagement décrit ci-dessous :
        </p>

        <div class="encadre">
            {!! nl2br(e($decharge->description)) !!}
        </div>

        <p class="texte">
            Je déclare avoir été pleinement informé(e) des conditions et des risques qui s'y rattachent,
            et agir de ma propre initiative. En conséquence,
            <strong>PLANETECH SARL est dégagée de toute responsabilité</strong>
            à ce titre, pour tout dommage, préjudice ou litige qui pourrait en résulter.
        </p>

    @endif

    {{-- ===================== CONCLUSION (commune) ===================== --}}
    <p class="texte conclusion">
        La présente décharge est établie pour servir et valoir ce que de droit.
    </p>

    <p class="texte">
        Fait @if($lieu) à <strong>{{ $lieu }}</strong>, @endif le <strong>{{ $dateLongue }}</strong> à {{ $heure }}.
    </p>

    {{-- ===================== SIGNATURES (à la main après impression) ===================== --}}
    <table class="sign">
        <tr>
            <td>
                <div class="sign-titre">Le déclarant<br><span style="font-weight:normal; font-size:9.5px;">(précédé de la mention « Lu et approuvé »)</span></div>
                <div class="sign-box"></div>
                <div class="sign-nom">{{ $decharge->nom }}</div>
            </td>
            <td>
                <div class="sign-titre">Pour {{ $partieDroite }}<br><span style="font-weight:normal; font-size:9.5px;">(cachet et signature)</span></div>
                <div class="sign-box"></div>
                <div class="sign-nom">&nbsp;</div>
            </td>
        </tr>
    </table>

    <div class="footer">
        PLANETECH SARL — Décharge {{ $decharge->reference }} — Établie le {{ $dateLongue }} — © {{ date('Y') }}
    </div>

</body>
</html>
