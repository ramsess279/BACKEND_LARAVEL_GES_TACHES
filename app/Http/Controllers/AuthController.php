<?php

namespace App\Http\Controllers;

use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Connexion de l'utilisateur.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        try {
            $result = $this->userService->login($request->only(['email', 'password']));

            return response()->json([
                'success' => true,
                'user' => $result['user'],
                'token' => $result['token'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 401);
        }
    }

    /**
     * Inscription d'un nouvel utilisateur.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        try {
            $user = $this->userService->register($request->only(['name', 'email', 'password']));

            return response()->json([
                'success' => true,
                'user' => $user,
                'message' => 'User registered successfully',
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Déconnexion de l'utilisateur.
     *
     * @return JsonResponse
     */
    public function logout(): JsonResponse
    {
        $success = $this->userService->logout();

        return response()->json([
            'success' => $success,
            'message' => $success ? 'Logged out successfully' : 'Failed to logout',
        ]);
    }

    /**
     * Mettre à jour les informations de l'utilisateur connecté.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function update(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $request->user()->id,
        ]);

        try {
            $user = $this->userService->updateUser($request->user()->id, $request->only(['name', 'email']));

            return response()->json([
                'success' => true,
                'user' => $user,
                'message' => 'User updated successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}