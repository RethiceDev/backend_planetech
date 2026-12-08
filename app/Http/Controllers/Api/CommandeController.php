<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CommandeController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type_client' => ['nullable', 'in:particulier,entreprise'],
            'nom' => ['required', 'string', 'max:255'],
            'quartier' => ['required', 'string', 'max:255'],
            'whatsapp' => ['required', 'string', 'max:50'],
            'raison_sociale' => ['nullable', 'string', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:50'],

            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.designation' => ['required_without:items.*.product_id', 'nullable', 'string', 'max:255'],
            'items.*.quantite' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.prix_unitaire' => ['nullable', 'numeric', 'min:0'],
            'items.*.sur_devis' => ['nullable', 'boolean'],
        ], [
            'nom.required' => 'Veuillez renseigner votre nom complet.',
            'quartier.required' => 'Veuillez renseigner votre adresse ou quartier.',
            'whatsapp.required' => 'Veuillez renseigner votre numéro WhatsApp.',
            'items.*.designation.required_without' => 'Chaque article doit avoir une désignation.',
            'items.*.quantite.required' => 'Chaque article doit avoir une quantité.',
            'items.*.quantite.min' => 'Chaque quantité doit être au moins égale à 1.',
        ]);

        $commande = DB::transaction(function () use ($validated) {
            do {
                $reference = 'CMD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
            } while (Commande::where('reference', $reference)->exists());

            $whatsapp = trim($validated['whatsapp']);

            $commande = Commande::create([
                'reference' => $reference,
                'type_client' => $validated['type_client'] ?? 'particulier',
                'nom' => trim($validated['nom']),
                'quartier' => trim($validated['quartier']),
                'raison_sociale' => ($validated['type_client'] ?? 'particulier') === 'entreprise'
                    ? ($validated['raison_sociale'] ?? null)
                    : null,
                'telephone' => $validated['telephone'] ?? $whatsapp,
                'whatsapp' => $whatsapp,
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

        return response()->json([
            'success' => true,
            'message' => 'Merci ! Votre commande a été envoyée sur WhatsApp. Notre équipe vous répond dans quelques minutes pour la confirmation et la pro forma.',
            'reference' => $commande->reference,
            'commande' => $commande,
        ], 201);
    }
}