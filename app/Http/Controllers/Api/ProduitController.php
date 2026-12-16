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

    // 1. Recherche par ID numérique
    if (ctype_digit($cible)) {
        $produit = Product::with(['sousCategorie.category'])->find((int) $cible);
    }

    // 2. Recherche exacte par colonne slug
    if (!$produit && Schema::hasColumn('products', 'slug')) {
        $produit = Product::with(['sousCategorie.category'])
            ->where('slug', $cible)
            ->first();
    }

    // 3. Recherche secours uniquement si ni ID ni slug exact n'a correspondu
    if (!$produit) {
        $sansVille = preg_replace('/-cotonou$/', '', $cible);
        $motsVides = [
            'le', 'la', 'les', 'de', 'des', 'du', 'et', 'ou', 'vers',
            'pour', 'sur', 'avec', 'sans', 'en', 'au', 'aux', 'un', 'une', 'a',
            'video', 'projecteur', 'ecran', 'hd', 'adaptateur', 'cable'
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
                        $q->orWhere('name', 'like', $like);
                    }
                })
                ->get();

            $classes = $candidats
                ->map(function ($item) use ($cible, $mots) {
                    $nameNorm = strtolower(Str::ascii((string) ($item->name ?? '')));
                    $slugDb = strtolower((string) ($item->slug ?? ''));

                    $matches = 0;
                    foreach ($mots as $mot) {
                        if (str_contains($nameNorm, $mot)) {
                            $matches += 1;
                        }
                    }

                    $exactSlug = ($slugDb !== '' && $slugDb === $cible) || ($this->genererSlugBackend($item) === $cible);
                    $score = $exactSlug ? 10000 : ($matches * 20);

                    return [
                        'item' => $item,
                        'score' => $score,
                        'matches' => $matches,
                    ];
                })
                ->filter(fn ($row) => $row['score'] >= 10000 || $row['matches'] >= min(2, count($mots)))
                ->sortByDesc('score')
                ->values();

            // Évite de renvoyer un faux positif si les 2 premiers candidats sont à égalité parfaite
            if ($classes->isNotEmpty()) {
                $premier = $classes->first();
                $deuxieme = $classes->get(1);

                if ($premier['score'] >= 10000 || !$deuxieme || $premier['score'] > $deuxieme['score']) {
                    $produit = $premier['item'];
                }
            }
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