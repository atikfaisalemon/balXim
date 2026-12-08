<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Support\StaffRolePermissions;
use Filament\Actions;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected static ?string $title = 'User List';

    protected static string $view = 'filament.resources.user-resource.pages.list-users';

    #[Url]
    public bool $teams = false;

    public string $teamSearch = '';

    protected function authorizeAccess(): void
    {
        abort_unless(UserResource::canViewAny() && (! $this->teams || $this->canManageGroups()), 403);
    }

    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    public function getHeading(): string
    {
        return '';
    }

    public function canManageGroups(): bool
    {
        return UserResource::canManageStaff('user_edit_links');
    }

    public function setStaffMenuLinkPermission(string $link, bool $allowed): void
    {
        abort_unless($this->getMountedTableAction()?->getName() === 'menuPermissions', 403);
        abort_unless($link !== 'logout' && array_key_exists($link, UserResource::assignableMenuPermissions()), 403);

        DB::transaction(function () use ($link, $allowed): void {
            $staff = UserResource::getEloquentQuery()->lockForUpdate()->findOrFail($this->getMountedTableActionRecordKey());
            abort_unless(UserResource::canSetStaffPermission($staff, 'user_edit_links') && ! $staff->is(Auth::user()), 403);

            $overrides = $staff->menu_link_permissions ?? [];
            $overrides[$link] = $allowed;
            $staff->menu_link_permissions = $overrides;
            $staff->save();
        }, attempts: 3);

        $this->getMountedTableActionRecord()?->refresh();
        Notification::make()->title('Menu permission updated')->success()->send();
    }

    public function getTeams(): LengthAwarePaginator
    {
        abort_unless($this->canManageGroups(), 403);

        return DB::table('user_teams')
            ->where('user_teams.workspace', Auth::user()->staffWorkspace())
            ->leftJoin('user_team_members', 'user_team_members.user_team_id', '=', 'user_teams.id')
            ->leftJoinSub(UserResource::getEloquentQuery()->select('users.id', 'users.name'), 'staff', 'staff.id', '=', 'user_team_members.user_id')
            ->where(function ($query): void {
                $search = '%'.$this->teamSearch.'%';
                $query->whereLike('user_teams.name', $search)->orWhereLike('staff.name', $search);
            })
            ->orderBy('user_teams.name')
            ->orderBy('staff.name')
            ->paginate((int) $this->getTableRecordsPerPage(), [
                'user_teams.id', 'user_teams.name', 'staff.id as member_id', 'staff.name as member_name',
            ], 'teamPage');
    }

    public function updatedTeamSearch(): void
    {
        $this->resetPage('teamPage');
    }

    public function getTableRecordsPerPage(): int
    {
        $perPage = (int) parent::getTableRecordsPerPage();

        return in_array($perPage, [25, 50, 100], true) ? $perPage : 25;
    }

    public function updatedTableRecordsPerPage(): void
    {
        parent::updatedTableRecordsPerPage();
        $this->resetPage('teamPage');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('exportCsv')
                ->label('Export Users (CSV)')
                ->url(fn (): string => route('users.export-csv')),
            Actions\CreateAction::make()->label('Add User'),
            $this->rolePermissionAction('roleMenus', 'Menu/Link to Role', 'menu_permissions', 'user_edit_links', UserResource::assignableMenuPermissions()),
            $this->rolePermissionAction('roleActions', 'Action permission to Role', 'action_permissions', 'user_edit_action', UserResource::assignableActionPermissions()),
            Actions\Action::make('addTeam')
                ->authorize(fn (): bool => $this->canManageGroups())
                ->label('Add Team')
                ->form([
                    TextInput::make('name')->label('Team Name')->required()->maxLength(255)
                        ->rule(fn () => Rule::unique('user_teams', 'name')->where('workspace', Auth::user()->staffWorkspace())),
                ])
                ->action(function (array $data): void {
                    DB::table('user_teams')->insertOrIgnore(['workspace' => Auth::user()->staffWorkspace(), 'name' => $data['name']]);
                }),
            Actions\Action::make('assignTeam')
                ->authorize(fn (): bool => $this->canManageGroups())
                ->label('Assign user to team')
                ->form([
                    Select::make('team')->label('Team')->options(fn () => DB::table('user_teams')->where('workspace', Auth::user()->staffWorkspace())->orderBy('name')->pluck('name', 'id'))
                        ->searchable()->required()
                        ->rule(fn () => Rule::exists('user_teams', 'id')->where('workspace', Auth::user()->staffWorkspace())),
                    Select::make('member')->label('User')->options(fn () => UserResource::getEloquentQuery()->orderBy('name')->pluck('name', 'id'))
                        ->searchable()->required(),
                ])
                ->action(function (array $data): void {
                    $member = UserResource::getEloquentQuery()->findOrFail($data['member']);

                    DB::table('user_team_members')->insertOrIgnore([
                        'user_team_id' => $data['team'],
                        'user_id' => $member->id,
                    ]);
                    $this->resetPage('teamPage');
                }),
            Actions\Action::make('removeTeamMember')
                ->authorize(fn (): bool => $this->canManageGroups())
                ->label('Remove team member')
                ->requiresConfirmation()
                ->action(function (array $arguments): void {
                    $member = UserResource::getEloquentQuery()->findOrFail($arguments['member']);
                    $teams = DB::table('user_teams')->where('workspace', Auth::user()->staffWorkspace())->select('id');

                    DB::table('user_team_members')->whereIn('user_team_id', $teams)
                        ->where('user_team_id', $arguments['team'])->where('user_id', $member->id)->delete();
                    $this->resetPage('teamPage');
                }),
        ];
    }

    private function rolePermissionAction(string $name, string $label, string $attribute, string $permission, array $options): Actions\Action
    {
        return Actions\Action::make($name)
            ->label($label)
            ->authorize(fn (): bool => UserResource::canManageStaff($permission)
                && (! Auth::user()->isMainPop() || Auth::user()->hasActionPermission('view_passwords')))
            ->mountUsing(function (Form $form) use ($attribute): void {
                $role = $this->getTableFilterState('role')['value'] ?? null;
                $defaults = $role === null ? [] : StaffRolePermissions::forRole(Auth::user(), $role)[$attribute];
                $form->fill([
                    'role' => $role,
                    $attribute => $defaults,
                ]);
            })
            ->form([
                Select::make('role')->options(fn (): array => UserResource::staffRoles())->in(fn (): array => array_keys(UserResource::staffRoles()))->required()
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set) use ($attribute): void {
                        $set($attribute, $state === null ? [] : StaffRolePermissions::forRole(Auth::user(), $state)[$attribute]);
                    }),
                CheckboxList::make($attribute)->label('Permissions')->options($options)->searchable()->columns(2),
            ])
            ->modalWidth(MaxWidth::FourExtraLarge)
            ->modalSubmitActionLabel('Save role permissions')
            ->modalDescription('Saving applies these permissions to existing users in this role and sets the defaults for new users.')
            ->action(function (array $data) use ($attribute, $options): void {
                $encoded = json_encode(array_values(array_intersect($data[$attribute] ?? [], array_keys($options))), JSON_THROW_ON_ERROR);

                DB::transaction(function () use ($data, $attribute, $encoded): void {
                    DB::table('user_role_permissions')->upsert([
                        'workspace' => Auth::user()->staffWorkspace(),
                        'role' => $data['role'],
                        $attribute => $encoded,
                    ], ['workspace', 'role'], [$attribute]);

                    UserResource::getEloquentQuery()->where('role', $data['role'])->whereKeyNot(Auth::id())
                        ->where('role', '!=', 'admin')->whereDoesntHave('managedZone')->update([$attribute => $encoded]);
                });

                Notification::make()->title('Role permissions saved')->success()->send();
            });
    }
}
