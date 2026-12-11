<?php

namespace App\Filament\Auth;

use App\Domain\Equipe\Acesso;
use App\Filament\Resources\Colaboradores\ColaboradorResource;
use App\Models\Colaborador;
use Filament\Auth\Pages\EditProfile;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Perfil (fase 21b): e-mail opcional para quem entra por usuário, o próprio PIN do PDV e a ficha do colaborador (só leitura).
 */
class EditarPerfil extends EditProfile
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getNameFormComponent(),
                TextEntry::make('usuario')
                    ->label('Usuário')
                    ->state(fn () => $this->getUser()->usuario)
                    ->placeholder('— (entra pelo e-mail; o dono cria em Sistema → Usuários)'),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
                $this->getCurrentPasswordFormComponent(),
                TextInput::make('pin')
                    ->label('PIN do PDV')
                    ->password()
                    ->revealable()
                    ->regex(Acesso::FORMATO_PIN)
                    ->validationMessages(['regex' => 'O PIN tem de 4 a 6 números.'])
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->helperText(fn () => 'De 4 a 6 números, para trocar de operador no PDV sem sair.'
                        .($this->getUser()->temPin() ? ' Você já tem PIN; em branco = mantém.' : '')),
                $this->minhaFicha(),
            ]);
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label('E-mail')
            ->email()
            ->required(fn () => blank($this->getUser()->usuario))
            ->maxLength(255)
            ->unique(ignoreRecord: true)
            ->live(debounce: 500);
    }

    /** Os dados da ficha do colaborador ligado a este login (o próprio, só leitura; o dono edita em Equipe). */
    private function minhaFicha(): Section
    {
        /** @var ?Colaborador $ficha */
        $ficha = $this->getUser()->colaborador;
        $remuneracao = $ficha?->remuneracaoEm(today());

        return Section::make('Minha ficha')
            ->description('Para corrigir algum dado, fale com o dono.')
            ->visible($ficha !== null)
            ->schema($ficha === null ? [] : [
                TextEntry::make('ficha_funcao')->label('Função')->state($ficha->funcao)->placeholder('—'),
                TextEntry::make('ficha_admissao')->label('Admissão')->state($ficha->admissao?->format('d/m/Y'))->placeholder('—'),
                TextEntry::make('ficha_telefone')->label('Telefone')->state($ficha->telefone)->placeholder('—'),
                TextEntry::make('ficha_pix')->label('Chave Pix')->state($ficha->chave_pix)->placeholder('—'),
                TextEntry::make('ficha_emergencia')->label('Contato de emergência')->state($ficha->contato_emergencia)->placeholder('—'),
                TextEntry::make('ficha_remuneracao')->label('Remuneração')->state(ColaboradorResource::rotuloRemuneracao($remuneracao))->placeholder('—'),
            ]);
    }
}
