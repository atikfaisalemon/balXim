<?php

namespace App\Filament\Pages;

use App\Models\MobileBankingLog;
use App\Models\Payment;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;

class TransactionSearchPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static ?string $navigationGroup = 'REPORTS';

    protected static ?string $navigationLabel = 'Trnx Search';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.transaction-search-page';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($user->isMainPop()) {
            return true;
        }

        return $user->hasMenuPermission('reports') || $user->hasActionPermission('view_reports');
    }

    public ?array $data = [];

    public $searchResults = [];

    public $hasSearched = false;

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('search_query')
                    ->label('Transaction ID / Phone Number / Reference *')
                    ->placeholder('e.g. 9KJ882A1B, BKH98231XA, or 01711...')
                    ->required()
                    ->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function search(): void
    {
        $this->hasSearched = true;
        $q = trim($this->form->getState()['search_query'] ?? '');

        if (empty($q)) {
            $this->searchResults = [];

            return;
        }

        $payments = Payment::with(['subscriber', 'invoice'])
            ->where('transaction_id', 'like', "%{$q}%")
            ->orWhere('received_by', 'like', "%{$q}%")
            ->get();

        $mbLogs = MobileBankingLog::with(['subscriber', 'pop'])
            ->where('trx_id', 'like', "%{$q}%")
            ->orWhere('sender_number', 'like', "%{$q}%")
            ->orWhere('customer_username', 'like', "%{$q}%")
            ->get();

        $this->searchResults = [
            'payments' => $payments,
            'mbLogs' => $mbLogs,
        ];
    }
}
