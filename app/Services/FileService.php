<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class FileService
{
    /**
     * Upload un fichier pour un utilisateur.
     *
     * @param UploadedFile $file
     * @param int $userId
     * @return string Le chemin relatif du fichier
     */
    public function uploadFile(UploadedFile $file, int $userId): string
    {
        $path = $file->store("tasks/{$userId}", 'local');
        return $path;
    }

    /**
     * Supprime un fichier.
     *
     * @param string $filePath
     * @return bool
     */
    public function deleteFile(string $filePath): bool
    {
        if (Storage::disk('local')->exists($filePath)) {
            return Storage::disk('local')->delete($filePath);
        }
        return true; // Si le fichier n'existe pas, considérer comme supprimé
    }
}