<?php

namespace App\Filament\Resources\Invoices\Schemas;

use App\Models\Platform;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('platform_id')
                    ->relationship('platforms', 'name')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->live()
                    ->default(fn() => Auth::user()->platforms()->value('id') ?: Platform::value('id'))
                    ->disabled(fn(string $operation): bool => $operation === 'edit')
                    ->helperText('Platform cannot be changed after the invoice is created')
                    ->afterStateUpdated(function (Set $set, $state, string $operation) {
                        if ($operation === 'create' && $state) {
                            $platform = Platform::find($state);
                            if ($platform) {
                                $randomString = $platform->generateRandom(16);
                                $set('invoice_number', $randomString);
                            }
                        }
                    }),
                TextInput::make('invoice_number')
                    ->required()
                    ->maxLength(255)
                    ->default(strtoupper(Str::random(16)))
                    ->disabled(fn(string $operation, Get $get): bool => $operation === 'edit' || !$get('platform_id'))
                    ->placeholder('Invoice number')
                    ->helperText('Invoice number cannot be changed after it is saved')
                    ->prefix(function (string $operation, Get $get): ?string {
                        if ($operation !== 'create') {
                            return null;
                        }

                        $platformId = $get('platform_id');
                        if ($platformId) {
                            $platform = Platform::find($platformId);
                            return $platform ? $platform->prefix . '-' : null;
                        }
                        return null;
                    })
                    ->suffixAction(
                        Action::make('generate_invoice_number')
                            ->label('Generate')
                            ->icon('heroicon-m-arrow-path')
                            ->color('primary')
                            ->visible(fn(string $operation): bool => $operation === 'create')
                            ->action(function (Set $set, Get $get) {
                                $platformId = $get('platform_id');
                                if ($platformId) {
                                    $platform = Platform::find($platformId);
                                    if ($platform) {
                                        $randomString = $platform->generateRandom(16);
                                        $set('invoice_number', $randomString);

                                        Notification::make()
                                            ->title('Invoice number generated')
                                            ->body('Success! New invoice number has been generated')
                                            ->success()
                                            ->send();
                                    }
                                } else {
                                    Notification::make()
                                        ->title('Platform required')
                                        ->body('Please select a platform first')
                                        ->warning()
                                        ->send();
                                }
                            })
                    ),
                Section::make('Customer Information')
                    ->description('Enter the details for the customer, including their name, email, and phone number.')
                    ->headerActions([
                        Action::make('generate_customer')
                            ->label('Generate Customer')
                            ->icon('heroicon-m-arrow-path')
                            ->color('gray')
                            ->size('sm')
                            ->action(function (Set $set) {
                                $name = fake('id_ID')->name();
                                $set('customer_name', $name);
                                $set('customer_email', Str::slug($name, '.') . "@gmail.com");
                                $set('customer_phone', preg_replace('/[^0-9]/', '', fake('id_ID')->phoneNumber()));
                                $set('customer_phone', '08' . str_pad(strval(mt_rand(1000000000, 9999999999)), 10, '0', STR_PAD_LEFT));

                                Notification::make()
                                    ->title('Customer generated')
                                    ->body('Success! Customer has been generated')
                                    ->success()
                                    ->send();
                            })
                    ])
                    ->schema([
                        TextInput::make('customer_name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Example: Ramadhan Khadafi'),

                        TextInput::make('customer_email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Example: khadafi@example.com'),

                        TextInput::make('customer_phone')
                            ->label('Phone')
                            ->required()
                            ->maxLength(20)
                            ->placeholder('Example: 081234567890')
                            ->helperText('Customer phone'),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make('Payment Detail')
                    ->description('Enter the details for the payment, including the amount and expiration time.')
                    ->schema([
                        TextInput::make('amount')
                            ->required()
                            ->numeric()
                            ->prefix('Rp')
                            ->placeholder('100000')
                            ->helperText('Invoice amount in Rupiah'),

                        TextInput::make('expired_in')
                            ->label('Expired In (minutes)')
                            ->numeric()
                            ->default(120)
                            ->minValue(5)
                            ->maxValue(1440)
                            ->required()
                            ->helperText('Payment will expire in specified minutes'),
                    ])
                    ->columns(2)
                    ->hidden(fn(string $operation): bool => $operation === 'edit')
                    ->columnSpanFull(),

                Textarea::make('description')
                    ->label('Description')
                    ->rows(3)
                    ->placeholder('Additional notes for this invoice')
                    ->helperText('Additional description for this invoice')
                    ->columnSpanFull(),

            ]);
    }
}
