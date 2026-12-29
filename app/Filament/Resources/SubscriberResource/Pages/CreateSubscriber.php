<?php

namespace App\Filament\Resources\SubscriberResource\Pages;

use App\Filament\Resources\SubscriberResource;
use App\Models\Area;
use App\Models\DistributionBox;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\BillingService;
use App\Support\BangladeshGeoData;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

class CreateSubscriber extends CreateRecord
{
    protected static string $resource = SubscriberResource::class;

    protected static string $view = 'filament.resources.subscriber-resource.pages.create-subscriber';

    private const CUSTOMER_TYPES = ['home_pppoe', 'office_pppoe', 'mess_pppoe', 'cable_tv', 'home_static', 'office_static'];

    #[Locked]
    public int $registrationStep = 1;

    #[Locked]
    public bool $includeDevice = false;

    /** @var array<string, mixed> */
    public array $registration = [];

    public bool $showAreaForm = false;

    public string $areaName = '';

    public function mount(): void
    {
        parent::mount();

        $cycleDays = SubscriberResource::billingCycleDayOptions();
        $today = now()->day;
        $this->registration = [
            'customer_id' => Subscriber::suggestCustomerId(Auth::user()->operatorZone()),
            'district' => filled(Auth::user()->district) ? Auth::user()->district : 'Joypurhat',
            'billing_cycle_day' => isset($cycleDays[$today]) ? $today : array_key_first($cycleDays),
            'link' => ['connection' => 'Fiber Optic', 'cables' => array_fill(0, 3, ['id' => null, 'core' => null, 'length' => null, 'color' => null])],
        ];
    }

    public function getHeading(): string
    {
        return '';
    }

    public function getTitle(): string
    {
        return 'Create Customer';
    }

    public function getMaxContentWidth(): MaxWidth
    {
        return MaxWidth::Full;
    }

    public function updatedRegistrationDistrict(): void
    {
        $this->registration['thana'] = null;
    }

    public function nextCustomerStep(): void
    {
        $this->authorizeAccess();
        abort_unless($this->registrationStep === 1, 404);

        $this->validate($this->customerRules(), attributes: $this->fieldLabels());
        $this->showRegistrationStep(2);
    }

    public function nextDeviceStep(bool $skip = false): void
    {
        $this->authorizeAccess();
        abort_unless($this->registrationStep === 2, 404);

        if (! $skip) {
            $this->validate($this->deviceRules(), attributes: $this->fieldLabels());
        }

        $this->includeDevice = ! $skip;
        $this->showRegistrationStep(3);
    }

    public function editCustomerStep(int $step): void
    {
        $this->authorizeAccess();
        abort_unless($step >= 1 && $step < $this->registrationStep, 404);

        $this->resetValidation();
        $this->showRegistrationStep($step);
    }

    public function addArea(): void
    {
        $this->authorizeAccess();
        abort_unless($this->registrationStep === 1, 404);

        $this->areaName = trim($this->areaName);
        $this->validate(['areaName' => ['required', 'string', 'max:255']], attributes: ['areaName' => 'area name']);
        $zoneId = Auth::user() && ! Auth::user()->isMainPop() ? Auth::user()->operatorZone()?->id : null;
        $this->registration['area_id'] = Area::firstOrCreate([
            'zone_id' => $zoneId,
            'name' => $this->areaName,
        ])->id;
        $this->reset('areaName', 'showAreaForm');
    }

    public function finishRegistration(BillingService $billing): void
    {
        $this->authorizeAccess();
        abort_unless($this->registrationStep === 3, 404);

        if (blank($this->registration['customer_id'] ?? null)) {
            $this->registration['customer_id'] = Subscriber::suggestCustomerId(Auth::user()->operatorZone());
        }
        $values = $this->validate([
            ...$this->customerRules(),
            ...($this->includeDevice ? $this->deviceRules() : []),
            'registration.pop_id' => ['required', 'integer'],
            'registration.package_id' => ['required', 'integer'],
            'registration.billing_cycle_day' => ['required', 'integer', Rule::in(array_keys(SubscriberResource::billingCycleDayOptions()))],
        ], attributes: $this->fieldLabels())['registration'];

        $user = Auth::user();
        $zone = $user->operatorZone();
        $pop = $this->availablePops()->find($values['pop_id']);
        $package = Package::query()->availableForZone($zone)->where('is_active', true)->find($values['package_id']);
        if (! $pop || ! $package) {
            throw ValidationException::withMessages(! $pop
                ? ['registration.pop_id' => 'Select a POP available to your account.']
                : ['registration.package_id' => 'Select a package available to your account.']);
        }

        $boxId = $this->includeDevice ? ($values['box_id'] ?? null) : null;
        if ($boxId && ! $this->availableBoxes()->where(fn (Builder $query) => $query->whereNull('pop_id')->orWhere('pop_id', $pop->id))->whereKey($boxId)->exists()) {
            throw ValidationException::withMessages(['registration.box_id' => 'Choose a VLAN/box for the selected POP.']);
        }

        $router = $this->resolveRouter($pop);
        if (! $router) {
            throw ValidationException::withMessages(['registration.pop_id' => 'Assign an active router to this POP before creating a customer.']);
        }

        $device = $this->includeDevice ? $values['link'] : null;
        $address = implode(', ', array_filter([
            $values['flat_level'] ?? null, $values['house_no'], $values['road_no'] ?? null,
            filled($values['area_id'] ?? null) ? Area::find($values['area_id'])?->name : null, $values['thana'], $values['district'], $values['postcode'] ?? null,
        ]));
        $day = (int) $values['billing_cycle_day'];
        $expiry = now()->addDays($package->validity_days ?: 30)->startOfDay();
        $expiry->day(min($day, $expiry->daysInMonth));
        if ($expiry->lte(today())) {
            $expiry->addMonthNoOverflow()->day(min($day, $expiry->daysInMonth));
        }

        unset($values['password_confirmation'], $values['link']);

        try {
            $this->record = $billing->registerSubscriber([
                ...$values,
                'address' => $address,
                'router_id' => $router->id,
                'zone_id' => $zone?->id,
                'box_id' => $boxId,
                'device_link_details' => $device,
                'expiry_date' => $expiry,
                'billing_cycle' => 'monthly_rolling',
                'status' => 'active',
            ], $zone);
        } catch (UniqueConstraintViolationException $exception) {
            if (Subscriber::where('customer_id', $values['customer_id'])->exists()) {
                throw ValidationException::withMessages(['registration.customer_id' => 'This Customer ID is already in use.']);
            }

            if (Subscriber::where('pppoe_username', $values['pppoe_username'])->exists()) {
                throw ValidationException::withMessages(['registration.pppoe_username' => 'This Login Id is already in use.']);
            }

            throw $exception;
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['registration.package_id' => $exception->getMessage()]);
        }

        $this->reset('registration');
        $this->getCreatedNotification()?->send();
        $this->redirect($this->getRedirectUrl());
    }

    protected function getViewData(): array
    {
        return match ($this->registrationStep) {
            1 => [
                'customerTypes' => array_replace(array_fill_keys(self::CUSTOMER_TYPES, ''), array_intersect_key(Subscriber::CONNECTION_TYPES, array_flip(self::CUSTOMER_TYPES))),
                'districts' => BangladeshGeoData::getDistricts(),
                'thanas' => BangladeshGeoData::getThanas($this->registration['district'] ?? null),
                'areas' => Area::visibleTo(Auth::user())->orderBy('name')->pluck('name', 'id'),
            ],
            2 => [
                'boxes' => $this->availableBoxes()->orderBy('name')->pluck('name', 'id'),
                'staff' => User::visibleTo(Auth::user())->where('status', 'active')->orderBy('name')->pluck('name', 'id'),
                'colors' => Pop::CORE_COLORS,
            ],
            3 => [
                'pops' => $this->availablePops()->orderBy('name')->pluck('name', 'id'),
                'packages' => Package::query()->availableForZone(Auth::user()->operatorZone())->where('is_active', true)->orderBy('name')->pluck('name', 'id'),
                'billDays' => array_keys(SubscriberResource::billingCycleDayOptions()),
            ],
        };
    }

    private function showRegistrationStep(int $step): void
    {
        $this->registrationStep = $step;
        $this->dispatch('customer-registration-step');
    }

    private function customerRules(): array
    {
        return [
            'registration.customer_id' => ['nullable', 'string', 'max:50', 'regex:'.Subscriber::CUSTOMER_ID_PATTERN, Rule::unique(Subscriber::class, 'customer_id')],
            'registration.name' => ['required', 'string', 'max:255'],
            'registration.pppoe_username' => ['required', 'string', 'max:60', Rule::unique(Subscriber::class, 'pppoe_username')],
            'registration.pppoe_password' => ['required', 'string', 'max:255'],
            'registration.password_confirmation' => ['required', 'same:registration.pppoe_password'],
            'registration.phone' => ['required', 'regex:/^01[0-9]{9}$/'],
            'registration.connection_type' => ['required', Rule::in(self::CUSTOMER_TYPES)],
            'registration.gender' => ['required', Rule::in(['1', '2'])],
            'registration.nid_number' => ['required', 'string', 'max:50'],
            'registration.identity_document_type' => ['required', Rule::in(['nid', 'passport', 'other'])],
            'registration.date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'registration.contact_person' => ['nullable', 'string', 'max:255'],
            'registration.contact_number' => ['nullable', 'string', 'max:50'],
            'registration.facebook_id' => ['nullable', 'string', 'max:255'],
            'registration.email' => ['nullable', 'email', 'max:255'],
            'registration.flat_level' => ['nullable', 'string', 'max:100'],
            'registration.house_no' => ['required', 'string', 'max:120'],
            'registration.road_no' => ['nullable', 'string', 'max:100'],
            'registration.area_id' => [
                'nullable',
                'integer',
                Rule::exists(Area::class, 'id')->where(function ($query): void {
                    $user = Auth::user();
                    $zoneId = $user && ! $user->isMainPop() ? $user->operatorZone()?->id : null;
                    if ($zoneId === null) {
                        $query->whereNull('zone_id');
                    } else {
                        $query->where('zone_id', $zoneId);
                    }
                }),
            ],
            'registration.district' => ['required', Rule::in(array_keys(BangladeshGeoData::getDistricts()))],
            'registration.thana' => ['required', Rule::in(array_keys(BangladeshGeoData::getThanas($this->registration['district'] ?? null)))],
            'registration.postcode' => ['nullable', 'string', 'max:20'],
            'registration.internal_reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    private function deviceRules(): array
    {
        return [
            'registration.box_id' => ['nullable', 'integer'],
            'registration.link.connection' => ['required', Rule::in(['UTP', 'Fiber Optic'])],
            'registration.link.device' => ['required', Rule::in(['MC', 'GPON', 'XPON', 'EPON'])],
            'registration.link.serial_number' => ['nullable', 'string', 'max:100'],
            'registration.link.onu_ownership' => ['nullable', Rule::in(['Company', 'Customer'])],
            'registration.link.switch_port' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'registration.link.cables' => ['nullable', 'array', 'list', 'max:3'],
            'registration.link.cables.*' => ['array:id,core,length,color'],
            'registration.link.cables.*.id' => ['nullable', 'string', 'max:100'],
            'registration.link.cables.*.core' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'registration.link.cables.*.length' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'registration.link.cables.*.color' => ['nullable', Rule::in(array_keys(Pop::CORE_COLORS))],
            'registration.link.remarks' => ['nullable', 'string', 'max:255'],
            'registration.link.connected_by' => ['nullable', 'integer', Rule::in(User::visibleTo(Auth::user())->where('status', 'active')->pluck('id')->all())],
        ];
    }

    private function fieldLabels(): array
    {
        return [
            'registration.customer_id' => 'Customer ID',
            'registration.pppoe_username' => 'Login Id',
            'registration.pppoe_password' => 'Password',
            'registration.password_confirmation' => 'Retype Password',
            'registration.phone' => 'Mobile 1',
            'registration.connection_type' => 'Customer Type',
            'registration.nid_number' => 'NID/Passport number',
            'registration.identity_document_type' => 'document type',
            'registration.pop_id' => 'POP',
            'registration.package_id' => 'Package',
            'registration.billing_cycle_day' => 'Billing Cycle',
            'registration.link.device' => 'Device',
        ];
    }

    private function availablePops(): Builder
    {
        $user = Auth::user();
        $zone = $user->operatorZone();
        $pops = $zone?->customerPops() ?? Pop::query()->when(! $user->isMainPop(), fn (Builder $query): Builder => $query->whereKey($user->pop_id));

        return $pops->where('is_active', true);
    }

    private function availableBoxes(): Builder
    {
        $user = Auth::user();
        $zone = $user->operatorZone();

        return DistributionBox::query()->when(! $user->isMainPop(), fn (Builder $boxes): Builder => $boxes->where(fn (Builder $query): Builder => $query
            ->whereIn('pop_id', $this->availablePops()->select('id'))
            ->when($zone, fn (Builder $owned, $zone): Builder => $owned->orWhere('zone_id', $zone->id))));
    }

    private function resolveRouter(Pop $pop): ?Router
    {
        if ($pop->router_id) {
            return Router::where('is_active', true)->find($pop->router_id);
        }

        $router = Router::where('is_active', true)->whereIn('id', Subscriber::where('pop_id', $pop->id)->select('router_id'))->orderBy('id')->first();
        if ($router) {
            return $router;
        }

        $activeRouters = Router::where('is_active', true)->limit(2)->get();

        return $activeRouters->count() === 1 ? $activeRouters->first() : null;
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Auth::user();
        $data['customer_id'] = filled($data['customer_id'] ?? null)
            ? (string) $data['customer_id']
            : Subscriber::suggestCustomerId($user?->operatorZone());
        if (! preg_match(Subscriber::CUSTOMER_ID_PATTERN, $data['customer_id'])) {
            throw ValidationException::withMessages(['data.customer_id' => 'The Customer ID must contain digits only.']);
        }

        if ($user && ! $user->isMainPop()) {
            // Branch POP can only create subscribers belonging to their own POP
            $data['pop_id'] = $user->pop_id;
            $data['zone_id'] = $user->operatorZone()?->id;
        } elseif (empty($data['pop_id'])) {
            // When Main POP creates a user and no POP is specified, default to Main POP
            $data['pop_id'] = $user?->pop_id ?? Pop::where('is_main', true)->value('id');
        }

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        $user = Auth::user();

        return $user && ! $user->isMainPop()
            ? app(BillingService::class)->registerSubscriber($data, $user->operatorZone())
            : parent::handleRecordCreation($data);
    }
}
