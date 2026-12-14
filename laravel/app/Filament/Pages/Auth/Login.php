<?php

namespace App\Filament\Pages\Auth;

use Filament\Actions\Action;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Schema;
use Livewire\Attributes\Unexposed;

class Login extends BaseLogin
{
    protected string $view = 'filament.auth.login';

    #[Unexposed]
    public function getTitle(): string
    {
        return 'Admin Sign In';
    }

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getEmailFormComponent()->label('Email')->placeholder('you@example.com'),
            $this->getPasswordFormComponent()->placeholder('Enter your password'),
        ]);
    }

    protected function getAuthenticateFormAction(): Action
    {
        return parent::getAuthenticateFormAction()->label('Sign In');
    }
}
