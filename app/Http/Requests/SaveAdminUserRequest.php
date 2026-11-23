<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveAdminUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() === true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }

        if (! $this->route('user') instanceof User) {
            $this->merge(['is_active' => false]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $account = $this->route('user');
        $email = Rule::unique(User::class);

        if ($account instanceof User) {
            $email->ignore($account);
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', $email],
            'password' => [$account instanceof User ? 'nullable' : 'required', 'string', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::in([User::AdministratorRole, User::ResearcherRole])],
            'is_active' => [$account instanceof User ? 'required' : 'sometimes', 'boolean'],
        ];
    }
}
