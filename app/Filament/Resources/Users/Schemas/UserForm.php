<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Account')
                    ->description('People who can sign in to this admin.')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email address')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->rule(Password::min(12)->letters()->mixedCase()->numbers())
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(fn (string $operation): string => $operation === 'create'
                                ? 'At least 12 characters, with upper and lower case letters and a number.'
                                : 'Leave blank to keep the current password.'),
                        Toggle::make('is_active')
                            ->label('Can sign in')
                            ->default(true)
                            ->helperText('Switch off to lock this account out straight away.')
                            ->disabled(fn (?User $record): bool => $record?->is(auth()->user()) ?? false)
                            ->dehydrated(fn (?User $record): bool => ! ($record?->is(auth()->user()) ?? false)),
                    ]),
            ]);
    }
}
