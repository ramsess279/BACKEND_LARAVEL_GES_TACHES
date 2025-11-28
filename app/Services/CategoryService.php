<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

class CategoryService
{
    /**
     * Récupérer les catégories de l'utilisateur.
     *
     * @param int $userId
     * @return Collection
     */
    public function getCategories(int $userId): Collection
    {
        return Category::where('user_id', $userId)->get();
    }

    /**
     * Créer une nouvelle catégorie pour l'utilisateur.
     *
     * @param int $userId
     * @param array $data
     * @return Category
     */
    public function createCategory(int $userId, array $data): Category
    {
        $data['user_id'] = $userId;
        return Category::create($data);
    }

    /**
     * Récupérer une catégorie spécifique de l'utilisateur.
     *
     * @param int $userId
     * @param int $categoryId
     * @return Category
     * @throws \Exception
     */
    public function getCategory(int $userId, int $categoryId): Category
    {
        $category = Category::where('user_id', $userId)->find($categoryId);

        if (!$category) {
            throw new \Exception('Category not found');
        }

        return $category;
    }

    /**
     * Mettre à jour une catégorie de l'utilisateur.
     *
     * @param int $userId
     * @param int $categoryId
     * @param array $data
     * @return Category
     * @throws \Exception
     */
    public function updateCategory(int $userId, int $categoryId, array $data): Category
    {
        $category = $this->getCategory($userId, $categoryId);
        $category->update($data);
        return $category->fresh();
    }

    /**
     * Supprimer une catégorie de l'utilisateur.
     *
     * @param int $userId
     * @param int $categoryId
     * @return bool
     * @throws \Exception
     */
    public function deleteCategory(int $userId, int $categoryId): bool
    {
        $category = $this->getCategory($userId, $categoryId);
        return $category->delete();
    }
}