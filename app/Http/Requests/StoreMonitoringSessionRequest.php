<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMonitoringSessionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'video_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('videos', 'id')->where(fn (Builder $query) => $query->where('user_id', $this->user()->getAuthIdentifier())),
            ],
            'title' => ['required', 'string', 'max:150'],
            'study_site' => ['required', 'string', 'max:150'],
            'survey_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'sampling_protocol' => ['nullable', 'required_with:sampling_effort_seconds', 'string', 'max:80', 'regex:/^[\p{L}\p{N}\s\-_]+$/u'],
            'sampling_effort_seconds' => ['nullable', 'required_with:sampling_protocol', 'integer', 'between:1,4294967295'],
        ];
    }
}
