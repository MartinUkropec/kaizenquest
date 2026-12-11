<?php

namespace App\Http\Requests\Tasks;

use App\Enums\TaskType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create/update a task. Curriculum fields are editable too; the seeder would overwrite
 * them on the next re-seed, which is documented in database/curriculum/SCHEMA.md.
 */
class TaskRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $partial = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'title' => [$partial, 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'type' => [$partial, Rule::enum(TaskType::class)],
            'difficulty' => [$partial, 'integer', 'between:1,3'],
            'estimated_hours' => [$partial, 'numeric', 'min:0.25', 'max:200'],
            'notes' => ['nullable', 'string', 'max:100000'],
            'proof_url' => ['nullable', 'url:https,http', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'názov',
            'description' => 'popis',
            'type' => 'typ',
            'difficulty' => 'náročnosť',
            'estimated_hours' => 'odhad hodín',
            'notes' => 'poznámky',
            'proof_url' => 'dôkaz',
        ];
    }
}
