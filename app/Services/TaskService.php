<?php

namespace App\Services;

use App\Models\Task;
use App\Enums\TaskStatus;
use App\Events\TaskCreated;
use App\Events\TaskUpdated;
use App\Events\TaskDeleted;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;

class TaskService
{
    protected FileService $fileService;

    public function __construct(FileService $fileService)
    {
        $this->fileService = $fileService;
    }
    /**
     * Récupérer les tâches de l'utilisateur avec filtrage optionnel.
     *
     * @param int $userId
     * @param array $filters
     * @return LengthAwarePaginator
     */
    public function getTasks(int $userId, array $filters = []): LengthAwarePaginator
    {
        $query = Task::where('user_id', $userId)->with('category');

        // Recherche full-text sur title et description
        if (isset($filters['search']) && $filters['search']) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        // Filtrage par statut
        if (isset($filters['status']) && $filters['status']) {
            $query->where('status', $filters['status']);
        }

        // Filtrage par priorité
        if (isset($filters['priority']) && $filters['priority']) {
            $query->where('priority', $filters['priority']);
        }

        // Filtrage par catégorie
        if (isset($filters['category_id']) && $filters['category_id']) {
            $query->where('category_id', $filters['category_id']);
        }

        // Filtrage par dates
        if (isset($filters['filter_date']) && $filters['filter_date']) {
            switch ($filters['filter_date']) {
                case 'overdue':
                    $query->where('due_date', '<', now());
                    break;
                case 'today':
                    $query->whereDate('due_date', today());
                    break;
                case 'this_week':
                    $query->whereBetween('due_date', [now()->startOfWeek(), now()->endOfWeek()]);
                    break;
            }
        }

        // Tri
        if (isset($filters['sort_by']) && $filters['sort_by']) {
            $sortOrder = $filters['sort_order'] ?? 'asc';
            $allowedSorts = ['priority', 'due_date', 'created_at', 'status'];
            if (in_array($filters['sort_by'], $allowedSorts)) {
                $query->orderBy($filters['sort_by'], $sortOrder);
            }
        }

        return $query->paginate(15);
    }

    /**
     * Créer une nouvelle tâche pour l'utilisateur.
     *
     * @param int $userId
     * @param array $data
     * @return Task
     */
    public function createTask(int $userId, array $data): Task
    {
        if (isset($data['file']) && $data['file'] instanceof UploadedFile) {
            $filePath = $this->fileService->uploadFile($data['file'], $userId);
            $data['file_path'] = $filePath;
            unset($data['file']);
        }

        $data['user_id'] = $userId;
        $task = Task::create($data);
        // broadcast(new TaskCreated($task));
        return $task;
    }

    /**
     * Récupérer une tâche spécifique de l'utilisateur.
     *
     * @param int $userId
     * @param int $taskId
     * @return Task
     * @throws \Exception
     */
    public function getTask(int $userId, int $taskId): Task
    {
        $task = Task::where('user_id', $userId)->with('category')->find($taskId);

        if (!$task) {
            throw new \Exception('Task not found');
        }

        return $task;
    }

    /**
     * Mettre à jour une tâche de l'utilisateur.
     *
     * @param int $userId
     * @param int $taskId
     * @param array $data
     * @return Task
     * @throws \Exception
     */
    public function updateTask(int $userId, int $taskId, array $data): Task
    {
        $task = $this->getTask($userId, $taskId);

        if (isset($data['file']) && $data['file'] instanceof UploadedFile) {
            // Supprimer l'ancien fichier si existe
            if ($task->file_path) {
                $this->fileService->deleteFile($task->file_path);
            }
            $filePath = $this->fileService->uploadFile($data['file'], $userId);
            $data['file_path'] = $filePath;
            unset($data['file']);
        }

        $task->update($data);
        $updatedTask = $task->fresh();
        // broadcast(new TaskUpdated($updatedTask));
        return $updatedTask;
    }

    /**
     * Supprimer une tâche de l'utilisateur.
     *
     * @param int $userId
     * @param int $taskId
     * @return bool
     * @throws \Exception
     */
    public function deleteTask(int $userId, int $taskId): bool
    {
        $task = $this->getTask($userId, $taskId);

        // Supprimer le fichier si existe
        if ($task->file_path) {
            $this->fileService->deleteFile($task->file_path);
        }

        // broadcast(new TaskDeleted($task));
        return $task->delete();
    }
}