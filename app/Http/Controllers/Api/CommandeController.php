<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\CommandeAdminMail;
use App\Mail\CommandeConfirmationMail;
use App\Models\Commande;
use App\Models\Product;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CommandeController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type_client' => ['required', 'in:particulier,entreprise'],
            'nom' => ['required', 'string', 'max:255'],
            'raison_sociale' => ['required_if:type_client,entreprise', 'nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'telephone' => ['required', 'string', 'max:50'],

            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.designation' => ['required_without:items.*.product_id', 'nullable', 'string', 'max:255'],
            'items.*.quantite' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.prix_unitaire' => ['nullable', 'numeric', 'min:0'],
            'items.*.sur_devis' => ['nullable', 'boolean'],
        ], [
            'items.*.designation.required_without' => 'Chaque article doit avoir une désignation.',
            'items.*.quantite.required' => 'Chaque article doit avoir une quantité.',
            'items.*.quantite.min' => 'Chaque quantité doit être au moins égale à 1.',
        ]);

        $commande = DB::transaction(function () use ($validated) {
            do {
                $reference = 'CMD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
            } while (Commande::where('reference', $reference)->exists());

            $commande = Commande::create([
                'reference' => $reference,
                'type_client' => $validated['type_client'],
                'nom' => $validated['nom'],
                'raison_sociale' => $validated['type_client'] === 'entreprise'
                    ? $validated['raison_sociale']
                    : null,
                'email' => $validated['email'],
                'telephone' => $validated['telephone'],
                // Le total final / pro forma est validé et géré depuis le tableau de bord admin.
                'total' => null,
                'statut' => 'recue',
            ]);

            foreach ($validated['items'] as $item) {
                $disponible = null;

                if (!empty($item['product_id'])) {
                    $produit = Product::findOrFail($item['product_id']);
                    $productId = $produit->id;
                    $designation = !empty($item['designation'])
                        ? trim($item['designation'])
                        : $produit->name;

                    // On enregistre l'état de disponibilité connu au moment de la commande
                    // tout en permettant à l'admin de le modifier librement ensuite.
                    $disponible = (bool) $produit->stock;
                    $prixCatalogue = $produit->price !== null && (float) $produit->price > 0
                        ? (float) $produit->price
                        : null;
                    $surDevis = $prixCatalogue === null;
                } else {
                    $productId = null;
                    $designation = trim($item['designation']);
                    $prixCatalogue = null;
                    $surDevis = true;
                }

                $commande->items()->create([
                    'product_id' => $productId,
                    'designation' => $designation,
                    'quantite' => (int) $item['quantite'],
                    'prix_unitaire' => $prixCatalogue,
                    'total_ligne' => $prixCatalogue !== null
                        ? $prixCatalogue * (int) $item['quantite']
                        : null,
                    'sur_devis' => $surDevis,
                    'disponible' => $disponible,
                ]);
            }

            return $commande;
        });

        $commande->load('items');

        $pdfData = null;

        try {
            $pdf = Pdf::loadView('pdf.commande', ['commande' => $commande])
                ->setPaper('a4', 'portrait');

            $pdfData = $pdf->output();
        } catch (\Throwable $e) {
            Log::error('Erreur génération PDF commande: ' . $e->getMessage());
        }

        if ($pdfData !== null) {
            try {
                $emailPlanetech = config('mail.admin_address') ?? config('mail.from.address');
                Mail::to($emailPlanetech)->send(new CommandeAdminMail($commande, $pdfData));
                Log::info('Email PLANETECH envoyé avec succès à ' . $emailPlanetech);
            } catch (\Throwable $e) {
                Log::error('Erreur envoi email PLANETECH : ' . $e->getMessage());
            }

            try {
                Mail::to($commande->email)->send(new CommandeConfirmationMail($commande, $pdfData));
                Log::info('Email client avec PDF envoyé avec succès à ' . $commande->email);
            } catch (\Throwable $e) {
                Log::error('Erreur envoi email client : ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Votre demande a bien été enregistrée. Nous vous contacterons avec la disponibilité, les prix et la pro forma si nécessaire.',
            'reference' => $commande->reference,
            'commande' => $commande,
        ], 201);
    }
}
