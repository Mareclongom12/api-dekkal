<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use Illuminate\Http\Request;

class CategorieController extends Controller
{
    private function estAdmin(Request $request): bool
    {
        return $request->user()->role === 'admin';
    }

    public function index()
    {
        return response()->json(Categorie::all());
    }

    public function store(Request $request)
    {
        if (!$this->estAdmin($request)) {
            return response()->json(['message' => 'Accès réservé aux administrateurs.'], 403);
        }

        $donnees = $request->validate([
            'libelle' => 'required|string|max:255|unique:categories,libelle',
        ]);

        $categorie = Categorie::create($donnees);

        return response()->json($categorie, 201);
    }

    public function show(Categorie $categorie)
    {
        return response()->json($categorie);
    }

    public function update(Request $request, Categorie $categorie)
    {
        if (!$this->estAdmin($request)) {
            return response()->json(['message' => 'Accès réservé aux administrateurs.'], 403);
        }

        $donnees = $request->validate([
            'libelle' => 'required|string|max:255|unique:categories,libelle,' . $categorie->id,
        ]);

        $categorie->update($donnees);

        return response()->json($categorie);
    }

    public function destroy(Request $request, Categorie $categorie)
    {
        if (!$this->estAdmin($request)) {
            return response()->json(['message' => 'Accès réservé aux administrateurs.'], 403);
        }

        // La suppression en cascade effacerait les événements et leurs billets
        if ($categorie->evenements()->exists()) {
            return response()->json([
                'message' => 'Cette catégorie contient des événements : elle ne peut pas être supprimée.'
            ], 400);
        }

        $categorie->delete();

        return response()->json(['message' => 'Catégorie supprimée.']);
    }
}
