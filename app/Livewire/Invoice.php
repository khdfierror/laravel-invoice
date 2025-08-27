<?php

namespace App\Livewire;

use App\Models\Invoice as Model;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Concerns\InteractsWithInfolists;
use Filament\Infolists\Contracts\HasInfolists;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class Invoice extends Page implements HasInfolists
{
    use InteractsWithInfolists;

    protected static ?string $title = 'Invoice';

    protected static ?string $slug = '/invoice/{invoice}';

    protected string $view = 'livewire.invoice';

    protected static string $layout = 'filament-panels::components.layout.base';

    public Model $invoice;

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('id')
                ->label('ID'),
            TextEntry::make('platforms.name'),
            TextEntry::make('invoice_number'),
            TextEntry::make('customer_name'),
            TextEntry::make('customer_phone'),
            TextEntry::make('customer_email'),
            TextEntry::make('amount')
                ->prefix('Rp. ')
                ->numeric(),
            TextEntry::make('status')
                ->badge(),
            TextEntry::make('expires_at')
                ->dateTime(),
            TextEntry::make('created_at')
                ->dateTime(),
            TextEntry::make('updated_at')
                ->dateTime(),
            TextEntry::make('deleted_at')
                ->placeholder('-')
                ->dateTime(),
        ])
            ->columns(2)
            ->record($this->invoice);
    }
}
