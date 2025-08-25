<?php
namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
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
            'name'      => 'required|string|max:100',
            'email'     => [
                'required',
                'email',
                Rule::unique('users')->whereNull('deleted_at'),
            ],
            'password'  => 'required|min:8',
            'user_type' => ['required', Rule::in(User::$ROLES)],
            'status'    => ['nullable', Rule::in(User::$STATUS)],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'      => 'Name',
            'email'     => 'Email Address',
            'password'  => 'Password',
            'user_type' => 'User Type',
            'status'    => 'Status',
        ];
    }
}
