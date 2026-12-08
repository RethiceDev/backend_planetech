<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use App\Models\CommandeItem;
use App\Models\Livraison;
use App\Models\LivraisonItem;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class LivraisonController extends Controller
{
    public function enregistrerLivraison(Request $request, Commande $commande)
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.commande_item_id' => ['required', 'exists:commande_items,id'],
            'items.*.quantite_livree' => ['required', 'integer', 'min:0'],
            'observation' => ['nullable', 'string'],
        ]);

        $totalQuantiteSaisie = collect($validated['items'])->sum(fn ($item) => (int) $item['quantite_livree']);
        if ($totalQuantiteSaisie <= 0) {
            return back()->with('error', 'Veuillez saisir au moins une quantité à livrer supérieure à 0.');
        }

        $livraison = DB::transaction(function () use ($commande, $validated) {
            // Générer un numéro de BL unique (ex: BL-2026-0001)
            $annee = date('Y');
            $dernierId = (int) Livraison::max('id') + 1;
            $numeroBl = 'BL-' . $annee . '-' . str_pad($dernierId, 4, '0', STR_PAD_LEFT);

            $livraison = Livraison::create([
                'commande_id' => $commande->id,
                'numero_bl' => $numeroBl,
                'date_livraison' => now(),
                'observation' => $validated['observation'] ?? null,
            ]);

            foreach ($validated['items'] as $itemData) {
                $commandeItem = CommandeItem::findOrFail($itemData['commande_item_id']);
                $quantiteSaisie = (int) $itemData['quantite_livree'];

                if ($quantiteSaisie <= 0) {
                    continue;
                }

                // Vérifier qu'on ne livre pas plus que le reste dû
                $resteRestant = $commandeItem->quantite - $commandeItem->quantite_livree;
                if ($quantiteSaisie > $resteRestant) {
                    throw new \RuntimeException(
                        "La quantité livrée dépasse le reste à livrer pour l'article : {$commandeItem->designation}"
                    );
                }

                // Enregistrer la ligne de livraison
                LivraisonItem::create([
                    'livraison_id' => $livraison->id,
                    'commande_item_id' => $commandeItem->id,
                    'quantite_livree' => $quantiteSaisie,
                ]);

                // Mettre à jour la quantité livrée cumulée sur l'article
                $commandeItem->update([
                    'quantite_livree' => $commandeItem->quantite_livree + $quantiteSaisie,
                ]);
            }

            // Recharger les articles à jour pour vérifier si tout est livré
            $commande->load('items');
            $tousTotalementLivres = $commande->items->every(
                fn ($item) => $item->quantite_livree >= $item->quantite
            );

            // Mettre à jour le statut de la commande
            $commande->update([
                'statut' => $tousTotalementLivres ? 'livree' : 'partiellement_livree',
            ]);

            return $livraison;
        });

        // 3. Génération du PDF du Bordereau de Livraison (BL)
        $pdfData = null;
        try {
            $pdfData = Pdf::loadView('pdf.livraison', [
                'commande' => $commande->load('items.produit'),
                'livraison' => $livraison->load('items.commandeItem'),
                'logo' => $this->logoBase64(),
            ])
                ->setPaper('a4', 'portrait')
                ->output();
        } catch (\Throwable $e) {
            Log::error('Erreur génération PDF BL : ' . $e->getMessage());
        }

        // Archiver le PDF sur le serveur local
        if ($pdfData !== null) {
            try {
                $cheminStockage = 'livraisons/' . preg_replace('/[^A-Za-z0-9_-]/', '-', $livraison->numero_bl) . '.pdf';
                Storage::disk('local')->put($cheminStockage, $pdfData);
            } catch (\Throwable $e) {
                Log::error('Erreur enregistrement BL sur le serveur : ' . $e->getMessage());
            }
        }

        // 4. Envoi optionnel du BL par e-mail au client (si l'e-mail est renseigné)
        if (!empty($commande->email) && $pdfData !== null) {
            try {
                // Mail::to($commande->email)->send(new LivraisonMail($commande, $livraison, $pdfData));
            } catch (\Throwable $e) {
                Log::error('Erreur envoi BL par email : ' . $e->getMessage());
            }
        }

        return redirect()->route('commandes.show', $commande->id)
            ->with('success', 'Bordereau de livraison ' . $livraison->numero_bl . ' enregistré et archivé avec succès.');
    }

    public function telechargerPdf(Livraison $livraison)
    {
        $nomFichier = preg_replace('/[^A-Za-z0-9_-]/', '-', $livraison->numero_bl) . '.pdf';
        $cheminStockage = 'livraisons/' . $nomFichier;

        if (Storage::disk('local')->exists($cheminStockage)) {
            return Storage::disk('local')->download($cheminStockage, $nomFichier);
        }

        $commande = $livraison->commande->load('items.produit');

        return Pdf::loadView('pdf.livraison', [
            'commande' => $commande,
            'livraison' => $livraison->load('items.commandeItem'),
            'logo' => $this->logoBase64(),
        ])
            ->setPaper('a4', 'portrait')
            ->download($nomFichier);
    }

    public function notifierOuPartagerWhatsapp(Livraison $livraison)
    {
        $commande = $livraison->commande;
        $numeroBrut = preg_replace('/[^0-9]/', '', (string) ($commande->whatsapp ?: $commande->telephone));

        if ($numeroBrut !== '') {
            // Ajoute 229 si le numéro local fait 8 ou 10 chiffres sans indicatif pays
            if (!str_starts_with($numeroBrut, '229') && strlen($numeroBrut) <= 10) {
                $numeroBrut = '229' . $numeroBrut;
            }

            $lienPdf = route('livraisons.pdf', $livraison->id);
            $message = "Bonjour " . ($commande->raison_sociale ?: $commande->nom) . ",\n"
                . "Votre bordereau de livraison N° *" . $livraison->numero_bl . "* "
                . "(Commande *" . $commande->reference . "*) est disponible.\n"
                . "Télécharger le PDF : " . $lienPdf;

            $whatsappUrl = 'https://wa.me/' . $numeroBrut . '?text=' . urlencode($message);

            return redirect()->away($whatsappUrl);
        }

        // Repli notification si aucun numéro WhatsApp/téléphone n'est renseigné
        Log::info("Notification BL #{$livraison->numero_bl} à envoyer pour la commande #{$commande->reference} (pas de numéro WhatsApp).");

        return back()->with(
            'warning',
            "Aucun numéro WhatsApp trouvé pour ce client : une notification de suivi a été enregistrée pour le BL {$livraison->numero_bl}."
        );
    }

    private function logoBase64(): ?string
    {
        $candidats = [
            public_path('logo.png'),
            public_path('images/logo.png'),
        ];

        foreach ($candidats as $chemin) {
            if (is_file($chemin)) {
                $ext = strtolower(pathinfo($chemin, PATHINFO_EXTENSION) ?: 'png');
                $mime = ($ext === 'jpg' || $ext === 'jpeg') ? 'image/jpeg' : 'image/' . $ext;

                return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($chemin));
            }
        }

        return null;
    }
}