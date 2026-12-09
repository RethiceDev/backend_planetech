<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\DechargeMail;
use App\Models\Decharge;
use App\Models\DechargeItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class DechargeController extends Controller
{
    public function index()
    {
        $decharges = Decharge::with('items', 'echeances')
            ->latest()
            ->paginate(10);

        return view('admin.decharges', compact('decharges'));
    }

    public function store(Request $request)
    {
        // Engagement facultatif : on ignore les lignes d'échéance totalement vides
        $request->merge([
            'echeances' => collect($request->input('echeances', []))
                ->filter(fn ($e) => filled($e['date'] ?? null) || filled($e['montant'] ?? null))
                ->values()
                ->all(),
        ]);

        // 1. Validation
        $validated = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'montant_total' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'role' => ['nullable', 'string', 'max:255'],
            'entreprise' => ['nullable', 'string', 'max:255'],
            'numero' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],

            'type' => ['required', 'in:argent,materiel,responsabilite'],

            'fournisseur_nom' => ['required_if:type,materiel', 'nullable', 'string', 'max:255'],
            'fournisseur_entreprise' => ['nullable', 'string', 'max:255'],
            'fournisseur_numero' => ['required_if:type,materiel', 'nullable', 'string', 'max:50'],
            'fournisseur_email' => ['nullable', 'email', 'max:255'],

            'somme' => ['required_if:type,argent', 'nullable', 'numeric', 'min:0'],
            'motif' => ['required_if:type,argent', 'nullable', 'string', 'max:255'],

            'description' => ['required_if:type,responsabilite', 'nullable', 'string', 'max:10000'],

            'materiels' => ['required_if:type,materiel', 'nullable', 'array', 'min:1'],
            'materiels.*.designation' => ['required_if:type,materiel', 'nullable', 'string', 'max:255'],
            'materiels.*.quantite' => ['nullable', 'integer', 'min:1'],
            'materiels.*.prix_unitaire' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'materiels.*.prix_global' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'materiels.*.etat' => ['nullable', 'in:neuf,partiellement_utilise,vieux,defectueux'],

            // Engagement facultatif : échéancier de paiement (matériel)
            'echeances' => ['nullable', 'array', 'max:24'],
            'echeances.*.date' => ['required', 'date', 'after_or_equal:today'],
            'echeances.*.montant' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],

            // Engagement facultatif : livraison (argent)
            'date_livraison' => ['nullable', 'date', 'after_or_equal:today'],
            'date_justificatifs' => [
                'nullable',
                'date',
                Rule::when($request->filled('date_livraison'), ['after_or_equal:date_livraison']),
            ],
        ]);

        $type = $validated['type'];
        $echeances = [];

        // 2. Vérifications avant la transaction
        if ($type === 'materiel') {
            $materiels = $validated['materiels'] ?? [];

            if (count($materiels) === 0) {
                throw ValidationException::withMessages([
                    'materiels' => 'Ajoutez au moins un matériel.',
                ]);
            }

            foreach ($materiels as $index => $item) {
                if (trim($item['designation'] ?? '') === '') {
                    throw ValidationException::withMessages([
                        "materiels.$index.designation" => 'La désignation du matériel est obligatoire.',
                    ]);
                }
            }

            // Échéancier de paiement (facultatif) : classé par date
            $echeances = collect($validated['echeances'] ?? [])
                ->map(fn ($e) => [
                    'date' => $e['date'],
                    'montant' => round((float) $e['montant'], 2),
                ])
                ->sortBy('date')
                ->values()
                ->all();

            // Le contrôle du total ne s'applique que si un échéancier est saisi
            if (count($echeances) > 0) {
                $totalReference = (isset($validated['montant_total']) && $validated['montant_total'] !== '')
                    ? round((float) $validated['montant_total'], 2)
                    : round(collect($materiels)->sum(fn ($i) => $this->prixGlobalLigne($i) ?? 0), 2);

                if ($totalReference <= 0) {
                    throw ValidationException::withMessages([
                        'echeances' => 'Renseignez le montant total (ou les prix du matériel) pour définir l’échéancier de paiement.',
                    ]);
                }

                $totalEcheances = round(collect($echeances)->sum('montant'), 2);

                if (abs($totalEcheances - $totalReference) > 0.009) {
                    throw ValidationException::withMessages([
                        'echeances' => sprintf(
                            'Le total des échéances (%s) doit être égal au montant total (%s).',
                            number_format($totalEcheances, 2, ',', ' '),
                            number_format($totalReference, 2, ',', ' ')
                        ),
                    ]);
                }
            }
        }

        // 3. Enregistrement transactionnel
        try {
            $decharge = DB::transaction(function () use ($validated, $type, $echeances) {
                $engagementArgent = $type === 'argent' && !$this->estSalaire($validated['motif'] ?? null);

                $decharge = Decharge::create([
                    'nom' => trim($validated['nom']),
                    'role' => !empty($validated['role']) ? trim($validated['role']) : null,
                    'entreprise' => !empty($validated['entreprise']) ? trim($validated['entreprise']) : null,

                    'montant_total' => ($type === 'materiel' && isset($validated['montant_total']) && $validated['montant_total'] !== '')
                        ? (float) $validated['montant_total']
                        : null,

                    'numero' => trim($validated['numero']),

                    'email' => !empty($validated['email'])
                        ? strtolower(trim($validated['email']))
                        : null,

                    'fournisseur_nom' => $type === 'materiel'
                        ? trim($validated['fournisseur_nom'])
                        : null,

                    'fournisseur_entreprise' => ($type === 'materiel' && !empty($validated['fournisseur_entreprise']))
                        ? trim($validated['fournisseur_entreprise'])
                        : null,

                    'fournisseur_numero' => $type === 'materiel'
                        ? trim($validated['fournisseur_numero'])
                        : null,

                    'fournisseur_email' => ($type === 'materiel' && !empty($validated['fournisseur_email']))
                        ? strtolower(trim($validated['fournisseur_email']))
                        : null,

                    'type' => $type,

                    'somme' => $type === 'argent' ? ($validated['somme'] ?? null) : null,
                    'motif' => $type === 'argent' ? ($validated['motif'] ?? null) : null,

                    'description' => $type === 'responsabilite' ? ($validated['description'] ?? null) : null,

                    // Engagement facultatif (jamais pour un salaire)
                    'date_livraison' => $engagementArgent ? ($validated['date_livraison'] ?? null) : null,
                    'date_justificatifs' => $engagementArgent ? ($validated['date_justificatifs'] ?? null) : null,
                ]);

                if ($type === 'materiel') {
                    $sommeItems = 0;

                    foreach ($validated['materiels'] as $item) {
                        $quantite = (isset($item['quantite']) && $item['quantite'] !== '') ? (int) $item['quantite'] : null;
                        $prixUnitaire = (isset($item['prix_unitaire']) && $item['prix_unitaire'] !== '') ? (float) $item['prix_unitaire'] : null;
                        $prixGlobal = $this->prixGlobalLigne($item);

                        $sommeItems += $prixGlobal ?? 0;

                        DechargeItem::create([
                            'decharge_id' => $decharge->id,
                            'designation' => trim($item['designation']),
                            'quantite' => $quantite,
                            'prix_unitaire' => $prixUnitaire,
                            'prix_global' => $prixGlobal,
                            'etat' => !empty($item['etat']) ? $item['etat'] : null,
                        ]);
                    }

                    // Montant total non saisi : on prend la somme des lignes
                    if ($decharge->montant_total === null && $sommeItems > 0) {
                        $decharge->update(['montant_total' => $sommeItems]);
                    }

                    // Échéancier de paiement (si renseigné)
                    if (count($echeances) > 0) {
                        $decharge->echeances()->createMany(
                            collect($echeances)->map(fn ($e, $i) => [
                                'date_echeance' => $e['date'],
                                'montant' => $e['montant'],
                                'ordre' => $i,
                            ])->all()
                        );
                    }
                }

                return $decharge;
            });
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Erreur lors de l’enregistrement d’une décharge.', [
                'type' => $type,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'fichier' => $e->getFile(),
                'ligne' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()
                ->back()
                ->with('error', "Une erreur est survenue lors de l'enregistrement de la décharge. Consultez les journaux Laravel pour identifier la cause.")
                ->withInput();
        }

        // 4. Recharger les relations
        $decharge->load('items', 'echeances');

        // 5. Destinataires
        $emailPrincipal = $type === 'materiel'
            ? $decharge->fournisseur_email
            : $decharge->email;

        $emailPrincipal = (is_string($emailPrincipal) && trim($emailPrincipal) !== '')
            ? strtolower(trim($emailPrincipal))
            : null;

        $destinataires = collect([
            $emailPrincipal,
            config('decharge.admin_email'),
        ])
            ->filter(fn ($mail) => is_string($mail) && trim($mail) !== '')
            ->map(fn ($mail) => strtolower(trim($mail)))
            ->unique()
            ->values();

        // 6. Envoi des e-mails
        $erreursMail = [];

        foreach ($destinataires as $destinataire) {
            try {
                Mail::to($destinataire)->send(new DechargeMail($decharge));
            } catch (Throwable $e) {
                Log::error('Échec de l’envoi de l’e-mail de décharge.', [
                    'reference' => $decharge->reference,
                    'destinataire' => $destinataire,
                    'exception' => get_class($e),
                    'message' => $e->getMessage(),
                    'fichier' => $e->getFile(),
                    'ligne' => $e->getLine(),
                ]);

                $erreursMail[] = $destinataire;
            }
        }

        // 7. Message de retour
        if (count($erreursMail) > 0) {
            return redirect()
                ->back()
                ->with(
                    'warning',
                    'La décharge ' . $decharge->reference
                    . ' a été enregistrée, mais certains e-mails n’ont pas pu être envoyés : '
                    . implode(', ', $erreursMail)
                );
        }

        $message = 'La décharge ' . $decharge->reference . ' a été enregistrée';

        $message .= $emailPrincipal
            ? ' et transmise par e-mail.'
            : '. Aucune adresse e-mail renseignée : imprimez le PDF et faites-le signer à la main.';

        return redirect()->back()->with('success', $message);
    }

    public function pdf(Request $request, Decharge $decharge)
    {
        $decharge->load('items', 'echeances');

        $logo = null;
        $logoPath = public_path('images/logo.png');

        if (is_file($logoPath) && is_readable($logoPath)) {
            $logoContent = file_get_contents($logoPath);

            if ($logoContent !== false) {
                $logo = 'data:image/png;base64,' . base64_encode($logoContent);
            }
        }

        $pdf = Pdf::loadView('pdf.decharge', [
            'decharge' => $decharge,
            'logo' => $logo,
        ])->setPaper('a4', 'portrait');

        $filename = ($decharge->reference ?: 'decharge-' . $decharge->id) . '.pdf';

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    /**
     * Prix global d'une ligne de matériel (prix global saisi, sinon quantité x prix unitaire).
     */
    private function prixGlobalLigne(array $item): ?float
    {
        $quantite = (isset($item['quantite']) && $item['quantite'] !== '') ? (int) $item['quantite'] : null;
        $prixUnitaire = (isset($item['prix_unitaire']) && $item['prix_unitaire'] !== '') ? (float) $item['prix_unitaire'] : null;
        $prixGlobal = (isset($item['prix_global']) && $item['prix_global'] !== '') ? (float) $item['prix_global'] : null;

        if ($prixGlobal === null && $prixUnitaire !== null && $quantite !== null) {
            $prixGlobal = round($prixUnitaire * $quantite, 2);
        }

        return $prixGlobal;
    }

    /**
     * Le motif correspond-il à un paiement de salaire ? (mêmes mots que le PDF et le formulaire)
     */
    private function estSalaire(?string $motif): bool
    {
        $m = Str::lower(Str::ascii((string) $motif));

        return Str::contains($m, ['salaire', 'paie', 'paye', 'remuneration', 'solde de tout compte']);
    }
}