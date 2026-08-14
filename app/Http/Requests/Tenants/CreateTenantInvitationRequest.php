<?php

namespace App\Http\Requests\Tenants;

use App\Enums\TenantRole;
use App\Rules\UniqueTenantInvitation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateTenantInvitationRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255', new UniqueTenantInvitation($this->route('tenant'))],
            'role' => ['required', 'string', Rule::enum(TenantRole::class)],
        ];
    }
}
