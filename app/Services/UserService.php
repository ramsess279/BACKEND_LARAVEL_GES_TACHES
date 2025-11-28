<?php

namespace App\Services;

use App\Models\User;
use App\Services\CategoryService;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;

class UserService
{
    protected CategoryService $categoryService;

    public function __construct(CategoryService $categoryService)
    {
        $this->categoryService = $categoryService;
    }

    /**
     * Inscrire un nouvel utilisateur et créer les catégories par défaut.
     *
     * @param array $data
     * @return User
     * @throws \Exception
     */
    public function register(array $data): User
    {
        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);

        // Créer les catégories par défaut
        $this->createDefaultCategories($user->id);

        return $user;
    }

    /**
     * Créer les catégories par défaut pour un utilisateur.
     *
     * @param int $userId
     * @return void
     */
    private function createDefaultCategories(int $userId): void
    {
        $defaultCategories = ['Travail', 'Personnel', 'Urgent'];

        foreach ($defaultCategories as $categoryName) {
            $this->categoryService->createCategory($userId, ['name' => $categoryName]);
        }
    }

    /**
     * Authentifier l'utilisateur et retourner le token JWT.
     *
     * @param array $credentials
     * @return array
     * @throws \Exception
     */
    public function login(array $credentials): array
    {
        if (!$token = JWTAuth::attempt($credentials)) {
            throw new \Exception('Invalid credentials');
        }

        $user = JWTAuth::user();

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * Déconnecter l'utilisateur en invalidant le token.
     *
     * @return bool
     */
    public function logout(): bool
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
            return true;
        } catch (JWTException $e) {
            return false;
        }
    }

    /**
     * Mettre à jour les informations de l'utilisateur.
     *
     * @param int $userId
     * @param array $data
     * @return User
     * @throws \Exception
     */
    public function updateUser(int $userId, array $data): User
    {
        $user = User::findOrFail($userId);

        // Validation des données
        if (isset($data['email']) && $data['email'] !== $user->email) {
            $existingUser = User::where('email', $data['email'])->where('id', '!=', $userId)->first();
            if ($existingUser) {
                throw new \Exception('Email already in use');
            }
        }

        $user->update($data);
        return $user->fresh();
    }
}