<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TaskFilterRequest extends FormRequest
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
        return [
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|string|in:todo,in_progress,done',
            'priority' => 'nullable|string|in:low,medium,high',
            'category_id' => 'nullable|integer|exists:categories,id',
            'filter_date' => 'nullable|string|in:overdue,today,this_week',
            'sort_by' => 'nullable|string|in:priority,due_date,created_at,status',
            'sort_order' => 'nullable|string|in:asc,desc',
        ];
    }

    /**
     * Get the validated data from the request.
     *
     * @return array
     */
    public function validatedFilters(): array
    {
        return $this->only(['search', 'status', 'priority', 'category_id', 'filter_date', 'sort_by', 'sort_order']);
    }
}
