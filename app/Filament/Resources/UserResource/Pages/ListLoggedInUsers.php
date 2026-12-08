<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ListLoggedInUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected static ?string $title = 'Logged in Users';

    protected function authorizeAccess(): void
    {
        abort_unless(UserResource::canViewAny(), 403);
    }

    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    public function table(Table $table): Table
    {
        $activity = $this->activeSessionActivity();

        return $table
            ->query(UserResource::getEloquentQuery()->whereKey(array_keys($activity))->where('status', 'active'))
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('username')->label('Username')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('role')->label('Role')->searchable(),
                Tables\Columns\TextColumn::make('last_activity')
                    ->label('Last Activity')
                    ->state(fn (User $record): Carbon => Carbon::createFromTimestamp($activity[$record->getKey()], config('app.timezone')))
                    ->dateTime('d M Y, h:i A'),
            ])
            ->defaultSort('name')
            ->emptyStateHeading('No active sessions')
            ->emptyStateDescription(
                in_array(config('session.driver'), ['database', 'file'], true) ? null : 'This session driver does not provide a session list.',
            )
            ->recordUrl(null);
    }

    /** @return array<int, int> */
    private function activeSessionActivity(): array
    {
        $cutoff = now()->subMinutes((int) config('session.lifetime'))->timestamp;

        if (config('session.driver') === 'file') {
            return $this->fileSessionActivity($cutoff);
        }

        if (config('session.driver') !== 'database') {
            return [];
        }

        return DB::connection(config('session.connection'))
            ->table(config('session.table'))
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', $cutoff)
            ->groupBy('user_id')
            ->selectRaw('user_id, MAX(last_activity) AS last_seen')
            ->pluck('last_seen', 'user_id')
            ->all();
    }

    /** @return array<int, int> */
    private function fileSessionActivity(int $cutoff): array
    {
        $guard = Filament::auth();
        $directory = config('session.files');

        if (! $guard instanceof SessionGuard || ! File::isDirectory($directory)) {
            return [];
        }

        $activity = [];
        $session = clone app('session')->driver();

        foreach (File::files($directory) as $file) {
            try {
                $lastSeen = $file->getMTime();
            } catch (RuntimeException) {
                continue;
            }

            if ($lastSeen < $cutoff) {
                continue;
            }

            $session->flush();
            $session->setId($file->getFilename());
            $session->start();
            $userId = $session->get($guard->getName());

            if ($userId !== null) {
                $activity[$userId] = max($activity[$userId] ?? 0, $lastSeen);
            }
        }

        return $activity;
    }
}
