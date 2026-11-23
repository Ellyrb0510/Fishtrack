<?php

namespace App\Http\Requests;

use App\Models\MonitoringSession;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateMonitoringSessionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $monitoringSession = $this->route('monitoringSession');

        if (! $monitoringSession instanceof MonitoringSession) {
            return false;
        }

        Gate::authorize('update', $monitoringSession);

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'study_site' => ['required', 'string', 'max:150'],
            'survey_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'sampling_protocol' => ['nullable', 'required_with:sampling_effort_seconds', 'string', 'alpha_dash:ascii', 'lowercase', 'max:80'],
            'sampling_effort_seconds' => ['nullable', 'required_with:sampling_protocol', 'integer', 'between:1,4294967295'],
        ];
    }
}
