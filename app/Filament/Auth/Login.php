<?php

namespace App\Filament\Auth;

use App\Domain\Equipe\Acesso;
use Filament\Auth\Pages\Login as LoginBase;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use SensitiveParameter;

/**
 * Login com usuário ou e-mail no mesmo campo (fase 21b). O campo continua se chamando "email" para o erro do Filament cair nele.
 */
class Login extends LoginBase
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('Usuário ou e-mail')
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        [$coluna, $valor] = Acesso::identificar($data['email']);

        return [
            $coluna => $valor,
            'password' => $data['password'],
        ];
    }
}
