<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // The routes check permissions; the controller checks who may change whom.
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'email' => is_string($this->input('email')) ? strtolower(trim($this->input('email'))) : $this->input('email'),
        ]);
    }

    public function rules(): array
    {
        // Never "user" (that is a customer), "superadmin" only for Super Admin, and "admin" only for admin or Super Admin.
        $isSuper = systemControl()->isSuperAdmin(Auth::user());
        $roles = Role::where('name', '!=', 'user')
            ->when(! $isSuper, fn ($query) => $query->where('name', '!=', 'superadmin'))
            ->when(! $isSuper && ! Auth::user()?->hasRole('admin'), fn ($query) => $query->where('name', '!=', 'admin'))
            ->pluck('name')->all();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', 'string', Rule::in($roles)],
        ];

        if ($this->isMethod('post')) {
            // An existing account, customer or removed staff, is never turned into staff silently.
            $rules['email'] = ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'This email already has an account. Customers cannot be made staff from here, and removed staff can be restored from Removed.',
            'role.in' => 'Choose one of the roles in the list.',
        ];
    }
}
