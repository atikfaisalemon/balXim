<?php

namespace App\Filament\Pages;

use App\Models\Pop;
use App\Models\SmsLog;
use App\Models\Subscriber;
use App\Models\Zone;
use App\Services\PanelDashboardService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class DueReportPage extends Page implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationGroup = 'HOME / SOHO';

    protected static ?string $navigationLabel = 'Due Report';

    protected static ?string $title = 'Customer Due Report (Receivables)';

    protected static ?int $navigationSort = 11;

    protected static string $view = 'filament.pages.due-report-page';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return ($user?->isMainPop() || $user?->hasZoneMenuLinkPermission('due_report', $user->hasActionPermission('view_reports'))) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => app(PanelDashboardService::class)->homeSubscribers(Auth::user())->where('balance', '<', 0))
            ->header(view('filament.hooks.responsive-table-columns', ['label' => 'Show all columns and totals']))
            ->columns([
                Tables\Columns\TextColumn::make('customer_id')
                    ->label('Cust ID')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('pppoe_username')
                    ->label('Username')
                    ->weight('bold')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Customer')
                    ->extraHeaderAttributes(['class' => 'responsive-table-identity'])
                    ->extraCellAttributes(['class' => 'responsive-table-identity'])
                    ->wrapHeader()
                    ->wrap()
                    ->searchable()
                    ->description(fn (Subscriber $record): string => $record->phone),

                Tables\Columns\TextColumn::make('pop.name')
                    ->label('POP')
                    ->badge()
                    ->color('warning')
                    ->sortable(),

                Tables\Columns\TextColumn::make('zone.name')
                    ->label('Zone')
                    ->badge()
                    ->color('info')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('package.name')
                    ->label('Package')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('balance')
                    ->label('Outstanding Due')
                    ->extraHeaderAttributes(['class' => 'responsive-table-primary responsive-table-amount'])
                    ->extraCellAttributes(['class' => 'responsive-table-primary'])
                    ->wrapHeader()
                    ->alignEnd()
                    ->weight('bold')
                    ->color('danger')
                    ->formatStateUsing(fn ($state): string => '৳'.number_format(abs((float) $state), 2))
                    ->sortable()
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->label('Total Overdue')->money('BDT')),

                Tables\Columns\TextColumn::make('expiry_date')
                    ->label('Expiry Date')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->description(fn (Subscriber $record): string => $record->expiry_date ? $record->expiry_date->diffForHumans() : '-'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state): string => match ($state) {
                        'active' => 'success',
                        'expired' => 'warning',
                        default => 'danger',
                    })
                    ->formatStateUsing(fn ($state): string => strtoupper((string) $state)),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('pop_id')
                    ->label('POP')
                    ->options(fn () => Pop::pluck('name', 'id'))
                    ->visible(fn (): bool => Auth::user()?->isMainPop() ?? true),

                Tables\Filters\SelectFilter::make('zone_id')
                    ->label('Zone / SDT')
                    ->options(fn () => Zone::pluck('name', 'id')),

                Tables\Filters\Filter::make('overdue_7')
                    ->label('> 7 Days Expired')
                    ->query(fn (Builder $query): Builder => $query->where('expiry_date', '<', now()->subDays(7))),

                Tables\Filters\Filter::make('overdue_30')
                    ->label('> 30 Days Expired')
                    ->query(fn (Builder $query): Builder => $query->where('expiry_date', '<', now()->subDays(30))),
            ])
            ->actions(Tables\Actions\ActionGroup::make([
                Tables\Actions\Action::make('send_sms')
                    ->label('SMS Reminder')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('info')
                    ->form([
                        Forms\Components\Textarea::make('message')
                            ->label('SMS Text')
                            ->default(fn (Subscriber $record): string => "Dear {$record->name}, your internet bill of ৳".number_format(abs((float) $record->balance), 2).' is overdue. Please settle to avoid disconnection. Signal Icon ISP')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (Subscriber $record, array $data): void {
                        SmsLog::create([
                            'subscriber_id' => $record->id,
                            'phone' => $record->phone,
                            'message' => $data['message'],
                            'status' => 'sent',
                            'sent_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Due Reminder SMS Sent')
                            ->body("SMS dispatched to {$record->phone}")
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('receive_payment')
                    ->label('Receive')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->form([
                        Forms\Components\TextInput::make('amount')
                            ->label('Amount Paid (৳)')
                            ->numeric()
                            ->default(fn (Subscriber $record): float => abs((float) $record->balance))
                            ->required(),
                        Forms\Components\Select::make('payment_method')
                            ->label('Method')
                            ->options([
                                'cash' => 'Cash',
                                'bkash' => 'bKash',
                                'nagad' => 'Nagad',
                                'bank' => 'Bank Transfer',
                            ])
                            ->default('cash')
                            ->required(),
                        Forms\Components\TextInput::make('remarks')
                            ->label('Remarks')
                            ->placeholder('Payment note'),
                    ])
                    ->action(function (Subscriber $record, array $data): void {
                        $record->receivePayment(
                            amount: (float) $data['amount'],
                            paymentMethod: $data['payment_method'],
                            remarks: $data['remarks'] ?? 'Due settled from Due Report',
                            collectedBy: Auth::user()?->name ?? 'Admin'
                        );

                        Notification::make()
                            ->title('Payment Received')
                            ->body("Collected ৳{$data['amount']} from {$record->name}")
                            ->success()
                            ->send();
                    }),
            ])->extraAttributes(['aria-label' => 'Due report actions']))
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('send_batch_sms')
                        ->label('Send Due SMS to Selected')
                        ->icon('heroicon-o-envelope')
                        ->color('info')
                        ->form([
                            Forms\Components\Textarea::make('message_template')
                                ->label('SMS Template')
                                ->helperText('Available variables: {name}, {due}')
                                ->default('Dear {name}, your bill of ৳{due} is overdue. Please settle to avoid disconnection. Signal Icon ISP')
                                ->required()
                                ->rows(3),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $count = 0;
                            foreach ($records as $sub) {
                                $msg = str_replace(
                                    ['{name}', '{due}'],
                                    [$sub->name, number_format(abs((float) $sub->balance), 2)],
                                    $data['message_template']
                                );

                                SmsLog::create([
                                    'subscriber_id' => $sub->id,
                                    'phone' => $sub->phone,
                                    'message' => $msg,
                                    'status' => 'sent',
                                    'sent_at' => now(),
                                ]);
                                $count++;
                            }

                            Notification::make()
                                ->title('Batch SMS Sent')
                                ->body("Sent {$count} reminder SMS messages successfully.")
                                ->success()
                                ->send();
                        }),
                ]),
            ]);
    }

    public function getHeaderWidgets(): array
    {
        return [
            //
        ];
    }
}
