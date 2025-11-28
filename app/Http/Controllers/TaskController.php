<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Http\Requests\TaskFilterRequest;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    use ApiResponseTrait;

    protected TaskService $taskService;

    public function __construct(TaskService $taskService)
    {
        $this->taskService = $taskService;
    }

    /**
     * Afficher la liste des tâches de l'utilisateur avec filtrage optionnel.
     *
     * @param TaskFilterRequest $request
     * @return JsonResponse
     */
    public function index(TaskFilterRequest $request): JsonResponse
    {
        $userId = auth()->id();
        $filters = $request->validatedFilters();

        $tasks = $this->taskService->getTasks($userId, $filters);

        return $this->successResponse($tasks);
    }

    /**
     * Créer une nouvelle tâche.
     *
     * @param TaskRequest $request
     * @return JsonResponse
     */
    public function store(TaskRequest $request): JsonResponse
    {
        $userId = auth()->id();
        $task = $this->taskService->createTask($userId, $request->validated());

        return $this->successResponse($task, 'Tâche créée avec succès.', 201);
    }

    /**
     * Afficher une tâche spécifique.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $userId = auth()->id();
            $task = $this->taskService->getTask($userId, $id);

            return $this->successResponse($task);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 404);
        }
    }

    /**
     * Mettre à jour une tâche.
     *
     * @param TaskRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(TaskRequest $request, int $id): JsonResponse
    {
        try {
            $userId = auth()->id();
            $task = $this->taskService->updateTask($userId, $id, $request->validated());

            return $this->successResponse($task, 'Tâche mise à jour avec succès.');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 404);
        }
    }

    /**
     * Supprimer une tâche.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $userId = auth()->id();
            $this->taskService->deleteTask($userId, $id);

            return $this->successResponse(null, 'Tâche supprimée avec succès.');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 404);
        }
    }
}