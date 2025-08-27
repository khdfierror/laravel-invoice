<?php

namespace App\Filament\Resources\Platforms\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PlatformForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Platform Information')
                    ->description('Enter the details for the platform, including its name, prefix, URL, description, and whether it is active.')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->placeholder('Example: Running Event')
                            ->maxLength(255),
                        TextInput::make('prefix')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(10)
                            ->placeholder('Example: RE')
                            ->helperText('Unique prefix for invoice number'),
                        TextInput::make('url')
                            ->label('URL')
                            ->url()
                            ->maxLength('255')
                            ->placeholder('Example: https://runningevent.com'),
                        Textarea::make('description')
                            ->maxLength(1000)
                            ->autosize()
                            ->placeholder('Platform description'),
                        Toggle::make('is_active')
                            ->label('Is Active?')
                            ->default(true)
                            ->helperText('Whether the platform is active or not')
                    ]),
            ])->columns(1);
    }
}
