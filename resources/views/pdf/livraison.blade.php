@php
    // Logo : chargé automatiquement si le contrôleur ne le fournit pas
    if (empty($logo)) {
        $cheminLogo = public_path('images/logo.png');
        if (is_file($cheminLogo)) {
            $logo = 'data:image/png;base64,' . base64_encode(file_get_contents($cheminLogo));
        }
    }

    // Signature + cachet : chargés automatiquement si le contrôleur ne les fournit pas
    if (empty($cachet)) {
        $cheminCachet = storage_path('app/private/cachet-signature.png');
        if (is_file($cheminCachet)) {
            $cachet = 'data:image/png;base64,' . base64_encode(file_get_contents($cheminCachet));
        }
    }
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Bordereau de Livraison - {{ $livraison->numero_bl }}</title>
    <style>
        @page { margin: 30px 40px 90px 40px; }
        body { font-family: DejaVu Sans, sans-serif; color: #111; font-size: 12px; line-height: 1.5; margin: 0; }

        /* ===== EN-TÊTE AVEC LOGO ===== */
        table.entete { width: 100%; border-collapse: collapse; border-bottom: 2px solid #1b4d3e; margin-bottom: 18px; }
        table.entete td { vertical-align: middle; padding: 0 0 12px 0; }
        td.logo-cell { width: 110px; padding-right: 15px; }
        td.logo-cell img { width: 100px; height: auto; display: block; }
        td.txt-cell { text-align: center; }
        .nom { font-size: 22px; font-weight: bold; color: #1b4d3e; letter-spacing: 1px; margin-bottom: 4px; }
        .lignes { font-size: 9px; line-height: 1.5; color: #444; }

        /* ===== TITRE ===== */
        .title { text-align: center; font-size: 20px; font-weight: bold; text-decoration: underline; margin: 16px 0 6px 0; letter-spacing: 0.5px; }
        .ref { text-align: center; font-size: 12px; color: #555; margin-bottom: 18px; }

        /* ===== CLIENT / DATE ===== */
        table.infos { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        table.infos td { vertical-align: top; width: 50%; padding: 0; }
        .bloc-titre { font-size: 10px; font-weight: bold; color: #1b4d3e; margin-bottom: 4px; }
        .bloc p { margin: 0 0 2px 0; }

        /* ===== TABLEAU DES ARTICLES (quadrillé) ===== */
        table.articles { width: 100%; border-collapse: collapse; }
        table.articles th {
            background: #1b4d3e; color: #fff; font-size: 11px; text-align: center;
            padding: 7px 5px; border: 1px solid #000;
        }
        table.articles td {
            border: 1px solid #000; padding: 6px 8px; font-size: 11px; vertical-align: middle;
        }
        table.articles tr { page-break-inside: avoid; }
        .c { text-align: center; }
        .r { text-align: right; white-space: nowrap; }

        /* ===== OBSERVATION & RÉCEPTION ===== */
        .observation { margin-top: 14px; font-size: 11px; }
        .note { margin-top: 12px; font-size: 10px; color: #555; }
        .footer-date { text-align: right; margin-top: 18px; font-style: italic; }

        /* ===== SIGNATURES + CACHET ===== */
        table.signature { width: 100%; border-collapse: collapse; margin-top: 10px; page-break-inside: avoid; }
        table.signature td.reception { width: 55%; vertical-align: top; font-size: 11px; }
        table.signature td.sig { width: 45%; text-align: center; vertical-align: top; }
        .sig-image { height: 150px; }
        .sig-image img { max-height: 150px; max-width: 100%; }

        /* ===== PIED DE PAGE ===== */
        .legal-footer {
            position: fixed; bottom: -60px; left: 0; right: 0;
            text-align: center; font-size: 9px; font-style: italic; font-weight: bold;
            color: #1b4d3e; border-top: 1.5px solid #1b4d3e; padding-top: 8px; line-height: 1.6;
        }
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

    <div class="title">BORDEREAU DE LIVRAISON</div>
    <div class="ref">
        N° {{ $livraison->numero_bl }}
        &nbsp;-&nbsp; Commande {{ $commande->reference }}
    </div>

    <table class="infos">
        <tr>
            <td class="bloc">
                <div class="bloc-titre">CLIENT</div>
                @if($commande->type_client === 'entreprise' && $commande->raison_sociale)
                    <p><strong>{{ $commande->raison_sociale }}</strong></p>
                    <p>Contact : {{ $commande->nom }}</p>
                @else
                    <p><strong>{{ $commande->nom }}</strong></p>
                @endif
                @if($commande->telephone)
                    <p>{{ $commande->telephone }}</p>
                @endif
                @if($commande->email)
                    <p>{{ $commande->email }}</p>
                @endif
            </td>
            <td class="bloc" style="text-align: right;">
                <div class="bloc-titre">DATE</div>
                <p>Cotonou, le {{ optional($livraison->date_livraison)->format('d/m/Y') ?? now()->format('d/m/Y') }}</p>
            </td>
        </tr>
    </table>

    <table class="articles">
        <thead>
            <tr>
                <th style="width: 6%;">N°</th>
                <th>Désignation</th>
                <th style="width: 15%;">Qté Commandée</th>
                <th style="width: 15%;">Qté Livrée</th>
                <th style="width: 15%;">Reste à livrer</th>
            </tr>
        </thead>
        <tbody>
            @foreach($livraison->items as $i => $ligne)
                @php
                    $cmdItem = $ligne->commandeItem;
                    $qteCmd = (int) ($cmdItem?->quantite ?? $ligne->quantite_livree);
                    $qteLivree = (int) $ligne->quantite_livree;
                    $reste = max(0, $qteCmd - (int) ($cmdItem?->quantite_livree ?? $qteLivree));
                @endphp
                <tr>
                    <td class="c">{{ $i + 1 }}</td>
                    <td>{{ $cmdItem?->designation ?? $cmdItem?->produit?->designation ?? 'Article' }}</td>
                    <td class="c">{{ $qteCmd }}</td>
                    <td class="c"><strong>{{ $qteLivree }}</strong></td>
                    <td class="c">{{ $reste }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if(!empty($livraison->observation))
        <div class="observation">
            <strong>Observation :</strong> {{ $livraison->observation }}
        </div>
    @endif

    <div class="note">
        Les quantités indiquées dans la colonne « Qté Livrée » correspondent à la présente livraison.
    </div>

    <div class="footer-date">
        Fait à Cotonou, le {{ optional($livraison->date_livraison)->format('d/m/Y') ?? now()->format('d/m/Y') }}
    </div>

    <table class="signature">
        <tr>
            <td class="reception">
                <div class="bloc-titre">RÉCEPTIONNAIRE / CLIENT</div>
                <p>Nom, signature et date de réception :</p>
            </td>
            <td class="sig">
                <div class="sig-image">
                    @if(!empty($cachet))
                        <img src="{{ $cachet }}" alt="Signature et cachet">
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="legal-footer">
        04 BP : 0624 Cotonou . Compte Bancaire : 010002670139 Ora Bank . RCCM : RB/COT/13-B-9794 - IFU N° : 3201300290010<br>
        Capital social : 1.000.000 FCFA - Tél : +229 01 64 54 99 59 / 0168 68 18 85 - Email : planetechsarlbenin@gmail.com
    </div>

</body>
</html>