<?php

namespace App\Filament\Resources\LibraryPolicies\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class LibraryPolicyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('language')
                    ->required(),
                TextInput::make('tier')
                    ->required(),
                TextInput::make('allowed_versions'),
                Textarea::make('reason')
                    ->columnSpanFull(),
                TextInput::make('replacement_suggestion'),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
