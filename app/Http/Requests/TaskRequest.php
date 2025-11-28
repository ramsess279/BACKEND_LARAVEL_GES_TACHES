<?php

namespace App\Http\Requests;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TaskRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = auth()->id();
        $isUpdate = $this->isMethod('put') || $this->isMethod('patch');

        return [
            'title' => ($isUpdate ? 'sometimes|' : 'required|') . 'string|max:255',
            'description' => 'nullable|string',
            'status' => [$isUpdate ? 'sometimes' : 'required', Rule::enum(TaskStatus::class)],
            'priority' => ['nullable', Rule::enum(TaskPriority::class)],
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('user_id', $userId),
            ],
            'due_date' => 'nullable|date',
            'file' => 'nullable|file|mimes:jpeg,png,jpg,gif,pdf,doc,docx|max:10240',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Le titre de la tâche est requis.',
            'status.required' => 'Le statut de la tâche est requis.',
            'status.enum' => 'Le statut doit être une valeur valide.',
            'priority.enum' => 'La priorité doit être une valeur valide.',
            'category_id.exists' => 'La catégorie sélectionnée n\'existe pas ou ne vous appartient pas.',
            'due_date.after' => 'La date d\'échéance doit être dans le futur.',
            'file.mimes' => 'Le fichier doit être de type image, PDF ou document Word.',
            'file.max' => 'Le fichier ne doit pas dépasser 10 Mo.',
        ];
    }
}