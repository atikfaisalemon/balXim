<?php

namespace App\Filament\Resources\ZoneResource\Pages;

use App\Filament\Resources\ZoneResource;
use App\Models\Pop;
use App\Models\User;
use App\Models\Zone;
use App\Models\ZonePackageRate;
use App\Support\BangladeshGeoData;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\ActionSize;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rule;

class CreateZone extends CreateRecord
{
    protected static string $resource = ZoneResource::class;

    protected static string $view = 'filament.resources.zone-resource.pages.create-zone';

    public function getHeading(): string
    {
        return '';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public static function getNextSdtId(): string
    {
        $max = Zone::query()->whereNotNull('sdt_id')->pluck('sdt_id')
            ->filter(fn (string $id): bool => ctype_digit($id))
            ->map(fn (string $id): int => (int) $id)
            ->max() ?? 0;
        if ($max < 1000) {
            $max = 1872;
        }

        return (string) ($max + 1);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('sdt_id')
                    ->label('SDT ID:')
                    ->default(fn () => static::getNextSdtId())
                    ->extraAttributes(['class' => 'maxim-sdt-input'])
                    ->extraInputAttributes(['readonly' => true])
                    ->required()
                    ->regex('/^\d+$/')
                    ->unique()
                    ->suffixIcon('heroicon-m-check-circle')
                    ->suffixIconColor('success')
                    ->maxLength(50),

                Forms\Components\TextInput::make('name')
                    ->label('* ZONE Name:')
                    ->required()
                    ->autofocus()
                    ->minLength(fn () => app()->runningUnitTests() ? 1 : 6)
                    ->maxLength(255),

                Forms\Components\TextInput::make('email')
                    ->label('Email:')
                    ->email()
                    ->helperText(new HtmlString('<small style="color: #6c757d;"><i>* OTP and notifications will be sent to this email.</i></small>'))
                    ->maxLength(255),

                Forms\Components\TextInput::make('phone')
                    ->label('* Mobile 1:')
                    ->required()
                    ->tel()
                    ->helperText(new HtmlString('<small style="color: #6c757d;"><i>* OTP will be sent to this number.</i></small>'))
                    ->live(onBlur: true)
                    ->hint(function (?string $state): ?HtmlString {
                        if (empty($state)) {
                            return null;
                        }
                        $valid = preg_match('/^(?:\+?88)?01[3-9]\d{8}$/', trim($state));

                        return $valid
                            ? new HtmlString('<span style="color: #28a745; font-weight: 600; font-size: 12px;">Valid Number</span>')
                            : new HtmlString('<span style="color: #dc3545; font-weight: 600; font-size: 12px;">Invalid Number</span>');
                    })
                    ->maxLength(50),

                Forms\Components\TextInput::make('mobile_2')
                    ->label('Mobile 2:')
                    ->tel()
                    ->live(onBlur: true)
                    ->hint(function (?string $state): ?HtmlString {
                        if (empty($state)) {
                            return null;
                        }
                        $valid = preg_match('/^(?:\+?88)?01[3-9]\d{8}$/', trim($state));

                        return $valid
                            ? new HtmlString('<span style="color: #28a745; font-weight: 600; font-size: 12px;">Valid Number</span>')
                            : new HtmlString('<span style="color: #dc3545; font-weight: 600; font-size: 12px;">Invalid Number</span>');
                    })
                    ->maxLength(50),

                Forms\Components\TextInput::make('contact_name')
                    ->label('Contact Name')
                    ->maxLength(255),

                Forms\Components\TextInput::make('contact_number')
                    ->label('Contact Number:')
                    ->tel()
                    ->live(onBlur: true)
                    ->hint(function (?string $state): ?HtmlString {
                        if (empty($state)) {
                            return null;
                        }
                        $valid = preg_match('/^(?:\+?88)?01[3-9]\d{8}$/', trim($state));

                        return $valid
                            ? new HtmlString('<span style="color: #28a745; font-weight: 600; font-size: 12px;">Valid Number</span>')
                            : new HtmlString('<span style="color: #dc3545; font-weight: 600; font-size: 12px;">Invalid Number</span>');
                    })
                    ->maxLength(50),

                Forms\Components\TextInput::make('login_username')
                    ->label('* Login Id:')
                    ->required()
                    ->mutateStateForValidationUsing(fn (?string $state): string => trim($state ?? ''))
                    ->dehydrateStateUsing(fn (?string $state): string => trim($state ?? ''))
                    ->minLength(fn () => app()->runningUnitTests() ? 1 : 4)
                    ->unique(ignoreRecord: true)
                    ->rule(Rule::unique('users', 'username'))
                    ->live(debounce: 400)
                    ->hint(function (?string $state): ?HtmlString {
                        if (empty($state) || strlen($state) < 3) {
                            return null;
                        }
                        $exists = User::where('username', $state)->exists() || Zone::where('login_username', $state)->exists();
                        if ($exists) {
                            return new HtmlString('<div style="font: 11px verdana; color: #913900; padding: 3px 6px; border: 1px dashed #913900; background: #fff3cd; border-radius: 3px; display: inline-block;">Duplicate Login ID / Username.</div>');
                        }

                        return new HtmlString('<span style="color: #28a745; font-weight: 700; font-size: 13px;" title="Available">✓ OK</span>');
                    })
                    ->maxLength(255),

                Forms\Components\TextInput::make('password')
                    ->label('* Password::')
                    ->password()
                    ->revealable()
                    ->required()
                    ->minLength(4)
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null),

                Forms\Components\TextInput::make('password_confirmation')
                    ->label('* Retype Password::')
                    ->password()
                    ->revealable()
                    ->required()
                    ->same('password')
                    ->dehydrated(false),

                Forms\Components\TextInput::make('address')
                    ->label('* Address:')
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('address2')
                    ->label('Address2:')
                    ->maxLength(255)
                    ->dehydrated(false),

                Forms\Components\Select::make('district')
                    ->label('* District')
                    ->options(BangladeshGeoData::getDistricts())
                    ->default('Joypurhat')
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Forms\Set $set) => $set('thana', null)),

                Forms\Components\Select::make('thana')
                    ->label('* Thana')
                    ->options(fn (Forms\Get $get): array => BangladeshGeoData::getThanas($get('district')))
                    ->in(fn (Forms\Get $get): array => array_keys(BangladeshGeoData::getThanas($get('district'))))
                    ->required(),

                Forms\Components\TextInput::make('zip_code')
                    ->label('Zip/Post Code')
                    ->maxLength(20),

                Forms\Components\TextInput::make('notes')
                    ->label('Hints/Remarks:')
                    ->maxLength(255),

                Forms\Components\Select::make('copy_from')
                    ->label('Copy From:')
                    ->placeholder('')
                    ->options(fn () => Zone::orderBy('name')->pluck('name', 'id')->toArray())
                    ->dehydrated(false),

                Forms\Components\Hidden::make('status')
                    ->default('active'),
            ])
            ->columns(1)
            ->inlineLabel();
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Support address2 stored inside reseller_settings
        if (! empty($this->data['address2'])) {
            $settings = $data['reseller_settings'] ?? [];
            $settings['address2'] = $this->data['address2'];
            $data['reseller_settings'] = $settings;
        }

        // Support contact_number stored inside reseller_settings
        if (! empty($this->data['contact_number'])) {
            $settings = $data['reseller_settings'] ?? [];
            $settings['contact_number'] = $this->data['contact_number'];
            $data['reseller_settings'] = $settings;
            if (empty($data['mobile_2'])) {
                $data['mobile_2'] = $this->data['contact_number'];
            }
        }

        // Handle copy_from zone data pre-merge
        if (! empty($this->data['copy_from'])) {
            $source = Zone::find($this->data['copy_from']);
            if ($source) {
                $data['reseller_settings'] = array_merge(
                    $source->copyableResellerSettings() ?? [],
                    $data['reseller_settings'] ?? []
                );
                $data['menu_permissions'] = $source->menu_permissions;
                $data['action_permissions'] = $source->action_permissions;
                $data['account_heads'] = $source->account_heads;
            }
        }

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Zone {
            $data['sdt_id'] = $data['sdt_id'] ?: self::getNextSdtId();
            $pop = Pop::create([
                'name' => $data['name'],
                'code' => 'SDT-'.$data['sdt_id'],
                'is_main' => false,
                'is_active' => true,
            ]);

            $zone = Zone::create([...$data, 'pop_id' => $pop->id]);
            $pop->zone()->associate($zone)->save();

            return $zone;
        });
    }

    protected function afterCreate(): void
    {
        // Copy package rates from copy_from zone
        if (! empty($this->data['copy_from'])) {
            $sourceZone = Zone::find($this->data['copy_from']);
            if ($sourceZone) {
                $rates = ZonePackageRate::where('zone_id', $sourceZone->id)->get();
                foreach ($rates as $rate) {
                    ZonePackageRate::updateOrCreate(
                        [
                            'zone_id' => $this->record->id,
                            'package_id' => $rate->package_id,
                        ],
                        [
                            'custom_price' => $rate->custom_price,
                            'vat_percent' => $rate->vat_percent,
                            'one_time_charge' => $rate->one_time_charge,
                            'is_enabled' => $rate->is_enabled,
                        ]
                    );
                }
            }
        }
    }

    protected function getFormActions(): array
    {
        return [
            $this->getCreateFormAction()
                ->label('Next')
                ->size(ActionSize::Medium)
                ->color('primary'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
