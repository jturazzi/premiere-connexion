<?php

namespace App\Http\Requests\FirstLogin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class SetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $samaccountname = (string) $this->session()->get('first_login.samaccountname', '');

        return [
            'password' => [
                'required',
                'confirmed',
                Password::min(12)->mixedCase()->numbers()->symbols(),
                // Règle de complexité AD : le mot de passe ne doit pas contenir
                // le sAMAccountName. On la vérifie ici pour éviter un refus
                // tardif (et peu explicite) de l'annuaire.
                function (string $attribute, mixed $value, Closure $fail) use ($samaccountname) {
                    if (mb_strlen($samaccountname) >= 3
                        && is_string($value)
                        && mb_stripos($value, $samaccountname) !== false) {
                        $fail('Le mot de passe ne doit pas contenir votre identifiant.');
                    }
                },
            ],
        ];
    }
}
