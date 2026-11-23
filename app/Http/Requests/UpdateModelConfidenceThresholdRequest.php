<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateModelConfidenceThresholdRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array{confidence_threshold: list<string>}
     */
    public function rules(): array
    {
        return [
            'confidence_threshold' => ['required', 'numeric', 'between:0,1', 'decimal:0,3'],
        ];
    }
}
