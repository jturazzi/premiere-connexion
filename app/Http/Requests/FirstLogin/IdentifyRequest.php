<?php

namespace App\Http\Requests\FirstLogin;

use Illuminate\Foundation\Http\FormRequest;

class IdentifyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Les utilisateurs saisissent souvent leur identifiant sous la forme
     * "DOMAINE\jdupont" ou "jdupont@domaine.lan" (habitude de l'ouverture de
     * session Windows) : on ne garde que le sAMAccountName.
     */
    protected function prepareForValidation(): void
    {
        $value = $this->input('samaccountname');

        if (! is_string($value)) {
            return;
        }

        $value = trim($value);

        if (str_contains($value, '\\')) {
            $value = substr($value, strrpos($value, '\\') + 1);
        }

        if (str_contains($value, '@')) {
            $value = strstr($value, '@', true);
        }

        $this->merge(['samaccountname' => trim($value)]);
    }

    public function rules(): array
    {
        return [
            // sAMAccountName : 20 caractères max côté AD.
            'samaccountname' => ['required', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'samaccountname.required' => 'Veuillez saisir votre identifiant.',
            'samaccountname.max' => 'Identifiant invalide.',
        ];
    }
}
