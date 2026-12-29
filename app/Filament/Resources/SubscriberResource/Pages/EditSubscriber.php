<?php

namespace App\Filament\Resources\SubscriberResource\Pages;

use App\Filament\Resources\SubscriberResource;
use App\Models\Area;
use App\Models\Subscriber;
use App\Services\MikrotikService;
use App\Support\BangladeshGeoData;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class EditSubscriber extends EditRecord
{
    protected static string $resource = SubscriberResource::class;

    protected static string $view = 'filament.resources.subscriber-resource.pages.edit-subscriber';

    public ?string $customer_id = null;

    public ?string $name = null;

    public ?string $pppoe_username = null;

    public ?string $phone = null;

    public ?string $mobile2 = null;

    public ?string $nid_number = null;

    public ?string $gender = '1';

    public ?string $contact_person = null;

    public ?string $contact_number = null;

    public ?string $email = null;

    public ?string $connection_type = 'home_pppoe';

    public ?string $other_service = null;

    public ?string $facebook_id = null;

    public ?string $flat_level = null;

    public ?string $house_no = null;

    public ?string $road_no = null;

    public ?int $area_id = null;

    public ?string $town = null;

    public ?string $district = 'Joypurhat';

    public ?string $thana = null;

    public string $country = 'Bangladesh';

    public ?string $postcode = null;

    public ?string $internal_reference = null;

    public ?string $comment = null;

    public int $otp_count = 0;

    // Real-time duplicate check status: null, 'ok', 'duplicate'
    public ?string $cidCheckStatus = null;

    public ?string $unameCheckStatus = null;

    public ?string $cidMessage = null;

    public ?string $unameMessage = null;

    // Quick add area modal
    public bool $showAreaModal = false;

    public ?string $new_area_name = null;

    public ?string $areaModalMsg = null;

    public function getTitle(): string
    {
        return 'EDIT Customer Info.';
    }

    public function getBreadcrumbs(): array
    {
        return [
            SubscriberResource::getUrl('index') => 'Customers',
            SubscriberResource::getUrl('view', ['record' => $this->record]) => $this->record->pppoe_username ?? 'Customer Details',
            'EDIT Customer Info.',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $sub = $this->record;

        $this->customer_id = (string) ($sub->customer_id ?? '');
        $this->name = (string) ($sub->name ?? '');
        $this->pppoe_username = (string) ($sub->pppoe_username ?? '');
        $this->phone = (string) ($sub->phone ?? '');
        $this->mobile2 = (string) ($sub->mobile2 ?? '');
        $this->nid_number = (string) ($sub->nid_number ?? '');

        // Map gender: '1' for male, '2' for female
        $this->gender = ($sub->gender === '2' || strtolower((string) $sub->gender) === 'female') ? '2' : '1';

        $this->contact_person = (string) ($sub->contact_person ?? '');
        $this->contact_number = (string) ($sub->contact_number ?? '');
        $this->email = (string) ($sub->email ?? '');

        // Map connection type: default home_pppoe
        $this->connection_type = (string) ($sub->connection_type ?? 'home_pppoe');
        if (! in_array($this->connection_type, array_keys(Subscriber::CONNECTION_TYPES))) {
            $this->connection_type = 'home_pppoe';
        }

        $this->other_service = (string) ($sub->other_service ?? '');
        $this->facebook_id = (string) ($sub->facebook_id ?? '');
        $this->flat_level = (string) ($sub->flat_level ?? '');
        $this->house_no = (string) ($sub->house_no ?? '');
        $this->road_no = (string) ($sub->road_no ?? '');
        $this->area_id = $sub->area_id ? (int) $sub->area_id : null;
        $this->town = (string) ($sub->town ?? '');

        $this->district = (string) ($sub->district ?? 'Joypurhat');
        if (empty($this->district)) {
            $this->district = 'Joypurhat';
        }

        $this->thana = (string) ($sub->thana ?? '');
        $this->country = 'Bangladesh';
        $this->postcode = (string) ($sub->postcode ?? '');
        $this->internal_reference = (string) ($sub->internal_reference ?? '');
        $this->comment = (string) ($sub->comment ?? '');
        $this->otp_count = (int) ($sub->otp_count ?? 0);
    }

    public function updatedDistrict(?string $value): void
    {
        $thanas = $this->getThanasProperty();
        if (! empty($this->thana) && ! in_array($this->thana, $thanas)) {
            $this->thana = ! empty($thanas) ? array_values($thanas)[0] : '';
        }
    }

    public function checkCid(): void
    {
        $val = trim((string) $this->customer_id);
        if ($val === '') {
            $this->cidCheckStatus = null;
            $this->cidMessage = null;

            return;
        }

        $exists = Subscriber::where('customer_id', $val)
            ->where('id', '!=', $this->record->id)
            ->exists();

        if ($exists) {
            $this->cidCheckStatus = 'duplicate';
            $this->cidMessage = 'Duplicate Customer ID.';
        } else {
            $this->cidCheckStatus = 'ok';
            $this->cidMessage = null;
        }
    }

    public function checkUname(): void
    {
        $val = trim((string) $this->pppoe_username);
        if ($val === '') {
            $this->unameCheckStatus = null;
            $this->unameMessage = null;

            return;
        }

        $exists = Subscriber::where('pppoe_username', $val)
            ->where('id', '!=', $this->record->id)
            ->exists();

        if ($exists) {
            $this->unameCheckStatus = 'duplicate';
            $this->unameMessage = 'Duplicate Login ID / Username.';
        } else {
            $this->unameCheckStatus = 'ok';
            $this->unameMessage = null;
        }
    }

    public function openAreaModal(): void
    {
        $this->new_area_name = '';
        $this->areaModalMsg = null;
        $this->showAreaModal = true;
    }

    public function closeAreaModal(): void
    {
        $this->showAreaModal = false;
        $this->new_area_name = '';
        $this->areaModalMsg = null;
    }

    public function saveArea(): void
    {
        $name = trim((string) $this->new_area_name);
        if ($name === '') {
            $this->areaModalMsg = 'Please enter an area name.';

            return;
        }

        $targetZoneId = Auth::user() && ! Auth::user()->isMainPop()
            ? Auth::user()->operatorZone()?->id
            : $this->record->zone_id;
        $area = Area::firstOrCreate(['zone_id' => $targetZoneId, 'name' => $name]);
        $this->area_id = $area->id;
        $this->showAreaModal = false;
        $this->new_area_name = '';
        $this->areaModalMsg = null;

        Notification::make()
            ->title('Area Added!')
            ->body("Area '{$area->name}' added and selected.")
            ->success()
            ->send();
    }

    public function getAreasProperty(): array
    {
        $targetZoneId = Auth::user() && ! Auth::user()->isMainPop()
            ? Auth::user()->operatorZone()?->id
            : $this->record->zone_id;

        return Area::query()
            ->when($targetZoneId === null, fn ($q) => $q->whereNull('zone_id'), fn ($q) => $q->where('zone_id', $targetZoneId))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->toArray();
    }

    public function getDistrictsProperty(): array
    {
        return BangladeshGeoData::getDistricts();
    }

    public function getThanasProperty(): array
    {
        return BangladeshGeoData::getThanas($this->district);
    }

    public function saveCustomer(): void
    {
        abort_unless(SubscriberResource::canEdit($this->record), 403);

        $actor = auth()->user();
        abort_unless($this->pppoe_username === $this->record->pppoe_username || $actor->hasActionPermission('edit_login_id'), 403);
        abort_unless(
            ((string) $this->phone === (string) $this->record->phone && (string) $this->mobile2 === (string) $this->record->mobile2)
            || $actor->hasActionPermission('edit_user_mobile'),
            403,
        );
        $this->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'pppoe_username' => [
                'required',
                'string',
                'max:60',
                Rule::unique('subscribers', 'pppoe_username')->ignore($this->record->id),
            ],
            'customer_id' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('subscribers', 'customer_id')->ignore($this->record->id),
            ],
            'phone' => ['required', 'regex:/^[0-9]{9,11}$/'],
            'mobile2' => ['nullable', 'regex:/^[0-9]{1,11}$/'],
            'house_no' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'thana' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'postcode' => ['nullable', 'numeric'],
            'otp_count' => ['nullable', 'integer'],
        ], [
            'name.min' => 'Name Must be at least 3 characters long',
            'phone.required' => 'Please enter Mobile 1',
            'phone.regex' => 'Mobile 1 must be 9 to 11 digits numeric',
            'mobile2.regex' => 'Mobile 2 must be up to 11 digits numeric',
            'house_no.required' => 'Please fill out the House no field.',
            'district.required' => 'Please select a District',
            'thana.required' => 'Please select a Thana',
            'pppoe_username.unique' => 'Duplicate Login ID / Username.',
            'customer_id.unique' => 'Duplicate Customer ID.',
        ]);

        $oldUsername = $this->record->pppoe_username;
        $oldPassword = $this->record->pppoe_password;

        // Build composite address text if necessary
        $addrParts = array_filter([
            $this->flat_level ? 'Flat: '.$this->flat_level : null,
            $this->house_no ? 'House: '.$this->house_no : null,
            $this->road_no ? 'Road: '.$this->road_no : null,
            $this->area_id ? (Area::find($this->area_id)?->name) : null,
            $this->town ?: null,
            $this->thana ?: null,
            $this->district ?: null,
        ]);
        $compositeAddress = ! empty($addrParts) ? implode(', ', $addrParts) : ($this->record->address ?? '');

        $changes = [
            'customer_id' => $this->customer_id !== '' ? trim((string) $this->customer_id) : null,
            'name' => trim((string) $this->name),
            'pppoe_username' => trim((string) $this->pppoe_username),
            'phone' => trim((string) $this->phone),
            'mobile2' => $this->mobile2 !== '' ? trim((string) $this->mobile2) : null,
            'nid_number' => $this->nid_number !== '' ? trim((string) $this->nid_number) : null,
            'gender' => $this->gender,
            'contact_person' => $this->contact_person !== '' ? trim((string) $this->contact_person) : null,
            'contact_number' => $this->contact_number !== '' ? trim((string) $this->contact_number) : null,
            'email' => $this->email !== '' ? trim((string) $this->email) : null,
            'connection_type' => $this->connection_type,
            'other_service' => $this->other_service !== '' ? trim((string) $this->other_service) : null,
            'facebook_id' => $this->facebook_id !== '' ? trim((string) $this->facebook_id) : null,
            'flat_level' => $this->flat_level !== '' ? trim((string) $this->flat_level) : null,
            'house_no' => trim((string) $this->house_no),
            'road_no' => $this->road_no !== '' ? trim((string) $this->road_no) : null,
            'area_id' => $this->area_id,
            'town' => $this->town !== '' ? trim((string) $this->town) : null,
            'district' => $this->district,
            'thana' => $this->thana,
            'country' => 'Bangladesh',
            'postcode' => $this->postcode !== '' ? trim((string) $this->postcode) : null,
            'internal_reference' => $this->internal_reference !== '' ? trim((string) $this->internal_reference) : null,
            'comment' => $this->comment !== '' ? trim((string) $this->comment) : null,
            'otp_count' => (int) $this->otp_count,
            'address' => $compositeAddress,
        ];

        if ($actor->isMainPop() && ! $actor->hasActionPermission('edit_customer_location')) {
            $locationFields = array_flip([
                'flat_level', 'house_no', 'road_no', 'area_id', 'town', 'district', 'thana', 'country', 'postcode', 'address',
            ]);
            $changes = array_diff_key($changes, $locationFields);
        }

        $this->record->update($changes);

        // Sync router if username changed
        if ($this->record->router && $oldUsername !== $this->record->pppoe_username) {
            try {
                app(MikrotikService::class)->syncSubscriber($this->record);
            } catch (\Throwable $e) {
                // Router sync warning
            }
        }

        Notification::make()
            ->title('Customer Info Saved Successfully!')
            ->body("Customer '{$this->record->name}' ({$this->record->pppoe_username}) has been updated.")
            ->success()
            ->send();

        $this->redirect(SubscriberResource::getUrl('view', ['record' => $this->record]));
    }
}
