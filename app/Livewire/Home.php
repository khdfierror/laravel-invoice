<?php

namespace App\Livewire;

use App\Models\Invoice;
use App\Models\Platform;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Http\Middleware\Authenticate;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use RyanChandler\LaravelCloudflareTurnstile\Rules\Turnstile;

class Home extends Page implements HasSchemas
{
    use InteractsWithSchemas;

    protected static ?string $title = 'Invoice';

    protected static ?string $slug = '/';

    protected string $view = 'livewire.home';

    protected static string $layout = 'filament-panels::components.layout.base';

    /**
     * @var string | array<string>
     */
    protected static string | array $withoutRouteMiddleware = [
        Authenticate::class,
    ];

    public array $data = [];

    public function mount(): void
    {
        $this->fillForm();
    }

    protected function fillForm()
    {
        $data = [
            'turnstile' => null,
            'platform_id' => Platform::value('id'),
            'invoice_number' => strtoupper(Str::random(16)),
            'customer_name' => fake('id_ID')->name(),
            'customer_email' => Str::slug(fake('id_ID')->name(), '.') . "@deka.dev",
            'customer_phone' => preg_replace('/[^0-9]/', '', fake('id_ID')->phoneNumber()),
            'amount' => 1000,
            'expired_in' => 120,
            'description' => null,
        ];

        $this->form->fill($data);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                ...(App::isLocal() ? [] : [
                    Hidden::make('turnstile')
                        ->required()
                        ->rules([
                            app(Turnstile::class),
                        ]),
                ]),
                Hidden::make('platform_id'),
                TextInput::make('invoice_number')
                    ->required()
                    ->maxLength(255)
                    ->default(strtoupper(Str::random(16)))
                    ->disabled(fn(string $operation, Get $get): bool => $operation === 'edit' || !$get('platform_id'))
                    ->placeholder('Invoice number')
                    ->helperText('Invoice number cannot be changed after it is saved')
                    ->prefix(function (Get $get): ?string {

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

            ])->statePath('data');
    }

    public function submit()
    {
        $data = $this->form->getState();

        DB::beginTransaction();
        try {
            $data['expires_at'] = now()->addMinutes($data['expired_in']);
            $invoice = Invoice::create($data);

            // CreatePayment::fromInvoice($invoice);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        $this->redirect(route('invoice', [
            'invoice' => $invoice->id,
        ]));

        Notification::make()
            ->title('Invoice created')
            ->body('Invoice has been created')
            ->success()
            ->send();
    }
}
