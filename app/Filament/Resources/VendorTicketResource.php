<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VendorTicketResource\Pages;
use App\Models\VendorTicket;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class VendorTicketResource extends Resource
{
    protected static ?string $model = VendorTicket::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static ?string $navigationGroup = 'VENDOR';

    protected static ?string $navigationLabel = 'List My Ticket';

    protected static ?int $navigationSort = 3;

    public static function getNavigationItems(): array
    {
        [$listTickets] = parent::getNavigationItems();

        return [
            NavigationItem::make('Create Ticket')
                ->group(static::getNavigationGroup())
                ->icon('heroicon-o-plus-circle')
                ->url(static::getUrl(parameters: ['action' => 'create']))
                ->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName().'.index')
                    && request()->query('action') === 'create')
                ->visible(fn (): bool => static::canCreate())
                ->sort(2),
            $listTickets->isActiveWhen(fn (): bool => request()->routeIs(static::getRouteBaseName().'.*')
                && request()->query('action') !== 'create'),
        ];
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasMenuPermission('vendor')) ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('vendor_name')
                    ->label('Upstream Provider / Carrier Name')
                    ->placeholder('e.g. Summit, Fiber@Home, BTCL')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('topic')
                    ->label('Complain Topic / Subject')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('assigned_to')
                    ->label('Assigned Carrier Team')
                    ->placeholder('e.g. NOC Escalation L2')
                    ->maxLength(255),
                Forms\Components\Select::make('status')
                    ->options([
                        'Open' => 'Open',
                        'In Progress' => 'In Progress',
                        'Closed' => 'Closed',
                    ])
                    ->default('Open')
                    ->required(),
                Forms\Components\Textarea::make('details')
                    ->label('Issue Details & Circuit ID')
                    ->required()
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('ticket_number')
                    ->label('Ticket Id')
                    ->weight('bold')
                    ->color('primary')
                    ->searchable(),
                Tables\Columns\TextColumn::make('vendor_name')
                    ->label('Carrier / Vendor')
                    ->searchable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('topic')
                    ->label('Type / Subject')
                    ->limit(30),
                Tables\Columns\TextColumn::make('assigned_to')
                    ->label('Ticket Assigned To')
                    ->default('Carrier NOC'),
                Tables\Columns\TextColumn::make('opened_at')
                    ->label('Date')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'danger' => 'Open',
                        'warning' => 'In Progress',
                        'success' => 'Closed',
                    ]),
            ])
            ->defaultSort('id', 'desc')
            ->actions([
                Tables\Actions\Action::make('close')
                    ->label('Close Ticket')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (VendorTicket $r): bool => $r->status !== 'Closed')
                    ->requiresConfirmation()
                    ->action(function (VendorTicket $record) {
                        $record->update(['status' => 'Closed', 'closed_at' => now()]);
                        Notification::make()->title('Vendor Ticket Closed')->success()->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVendorTickets::route('/'),
        ];
    }
}
