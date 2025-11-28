<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    protected CategoryService $categoryService;

    public function __construct(CategoryService $categoryService)
    {
        $this->categoryService = $categoryService;
    }

    /**
     * Afficher la liste des catégories de l'utilisateur.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $userId = auth()->id();
        $categories = $this->categoryService->getCategories($userId);

        return response()->json([
            'success' => true,
            'data' => $categories,
        ]);
    }

    /**
     * Créer une nouvelle catégorie.
     *
     * @param CategoryRequest $request
     * @return JsonResponse
     */
    public function store(CategoryRequest $request): JsonResponse
    {
        $userId = auth()->id();
        $category = $this->categoryService->createCategory($userId, $request->validated());

        return response()->json([
            'success' => true,
            'data' => $category,
            'message' => 'Catégorie créée avec succès.',
        ], 201);
    }

    /**
     * Afficher une catégorie spécifique.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $userId = auth()->id();
            $category = $this->categoryService->getCategory($userId, $id);

            return response()->json([
                'success' => true,
                'data' => $category,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Mettre à jour une catégorie.
     *
     * @param CategoryRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(CategoryRequest $request, int $id): JsonResponse
    {
        try {
            $userId = auth()->id();
            $category = $this->categoryService->updateCategory($userId, $id, $request->validated());

            return response()->json([
                'success' => true,
                'data' => $category,
                'message' => 'Catégorie mise à jour avec succès.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Supprimer une catégorie.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $userId = auth()->id();
            $this->categoryService->deleteCategory($userId, $id);

            return response()->json([
                'success' => true,
                'message' => 'Catégorie supprimée avec succès.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }
}