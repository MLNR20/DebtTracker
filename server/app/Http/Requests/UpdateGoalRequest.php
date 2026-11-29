<?php

namespace App\Http\Requests;

use App\Models\Goal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGoalRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules()
    {
        // Upper bounds match the decimal(12, 2) columns.
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'target_amount' => ['sometimes', 'required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'current_amount' => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999999999.99'],
            'target_date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['sometimes', 'required', Rule::in(Goal::STATUSES)],
        ];
    }
}
