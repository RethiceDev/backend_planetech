<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ProduitController extends Controller
{
    /**
     * Liste tous les produits sans restriction de stock ou de prix.
     * GET /api/produits
     */
    public function listes(Request $request)
    {
        $validated = $request->validate([
            'category_id'       => 'nullable|integer',
            'sous_categorie_id' => 'nullable|integer',
            'search'            => 'nullable|string|max:100',
            'per_page'          => 'nullable|integer|min:1|max:500',
            'page'              => 'nullable|integer|min:1',
        ]);

        $perPage = (int) ($validated['per_page'] ?? 24);

        $query = Product::with(['sousCategorie.category']);

        if ($request->filled('category_id')) {
            $categoryId = $validated['category_id'];

            $query->whereHas('sousCategorie.category', function ($q) use ($categoryId) {
                $q->where('id', $categoryId);
            });
        }

        if ($request->filled('sous_categorie_id')) {
            $query->where('sous_categorie_id', $validated['sous_categorie_id']);
        }

        if ($request->filled('search')) {
            $terme = trim($validated['search']);
            $terme = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $terme);
            $like  = '%' . $terme . '%';

            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('sousCategorie', function ($sq) use ($like) {
                        $sq->where('nom', 'like', $like)
                            ->orWhereHas('category', function ($cq) use ($like) {
                                $cq->where('nom', 'like', $like);
                            });
                    });
            });
        }

        $products = $query
            ->orderBy('sous_categorie_id')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage);

        return response()->json($products);
    }

    /**
     * Détail d'un produit par ID ou par slug.
     * GET /api/produits/{identifiant}
     */
    public function show(string $identifiant)
    {
        $cible = strtolower(trim(urldecode($identifiant)));
        $produit = null;

        // 1. Si l'identifiant est uniquement numérique (ex: 12)
        if (ctype_digit($cible)) {
            $produit = Product::with(['sousCategorie.category'])->find((int) $cible);
        }

        // 2. Si la table products possède une colonne slug
        if (!$produit && Schema::hasColumn('products', 'slug')) {
            $produit = Product::with(['sousCategorie.category'])
                ->where('slug', $cible)
                ->first();
        }

        // 3. Recherche multi-critères par mots significatifs
        if (!$produit) {
            $sansVille = preg_replace('/-cotonou$/', '', $cible);
            $motsVides = [
                'le', 'la', 'les', 'de', 'des', 'du', 'et', 'ou', 'vers',
                'pour', 'sur', 'avec', 'sans', 'en', 'au', 'aux', 'un', 'une', 'a'
            ];

            $mots = array_values(array_unique(array_filter(
                preg_split('/[^a-z0-9]+/', $sansVille) ?: [],
                fn ($m) => strlen($m) >= 2 && !in_array($m, $motsVides, true)
            )));

            if (!empty($mots)) {
                $candidats = Product::with(['sousCategorie.category'])
                    ->where(function ($q) use ($mots) {
                        foreach (array_slice($mots, 0, 8) as $mot) {
                            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $mot) . '%';
                            $q->orWhere('name', 'like', $like)
                              ->orWhere('description', 'like', $like);
                        }
                    })
                    ->limit(150)
                    ->get();

                $minMatches = count($mots) >= 2 ? 2 : 1;

                $classes = $candidats
                    ->map(function ($item) use ($cible, $mots) {
                        $slugItem = $this->genererSlugBackend($item);
                        $nameNorm = strtolower(Str::ascii((string) ($item->name ?? '')));
                        $descNorm = strtolower(Str::ascii((string) ($item->description ?? '')));

                        $matches = 0;
                        foreach ($mots as $mot) {
                            if (str_contains($nameNorm, $mot)) {
                                $matches += 2;
                            } elseif (str_contains($descNorm, $mot)) {
                                $matches += 1;
                            }
                        }

                        $score = $slugItem === $cible ? 10000 : $matches * 10;

                        return [
                            'item' => $item,
                            'score' => $score,
                            'matches' => $matches,
                        ];
                    })
                    ->filter(fn ($row) => $row['score'] >= 10000 || $row['matches'] >= $minMatches * 2 || ($minMatches === 1 && $row['matches'] >= 1))
                    ->sortByDesc('score');

                $produit = optional($classes->first())['item'];
            }
        }

        if (!$produit) {
            return response()->json(['message' => 'Produit introuvable'], 404);
        }

        return response()->json(['data' => $produit]);
    }

    private function genererSlugBackend(Product $produit): string
    {
        $nom = (string) ($produit->name ?? 'produit');
        $sansCodes = preg_replace('/\b\d{3,}\b/u', ' ', $nom);
        $slugBase = Str::slug($sansCodes);
        $mots = array_slice(array_filter(explode('-', $slugBase), fn ($m) => $m !== '' && $m !== 'cotonou'), 0, 6);
        $prefix = !empty($mots) ? implode('-', $mots) : 'produit';

        return $prefix . '-cotonou';
    }
}