<x-filament-panels::page>
    {{-- FontAwesome 5 CDN matching exact maXim icon styles --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

    <style>
        /* Clean default header actions */
        .fi-header-actions {
            display: none !important;
        }

        .maxim-edit-container {
            width: 100%;
            max-width: 880px;
            margin: 0 auto;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            color: #212529;
        }

        .maxim-edit-card {
            background-color: #ffffff;
            border: 1px solid #dcdcdc;
            border-radius: 4px;
            padding: 25px 30px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .dark .maxim-edit-card {
            background-color: #181824;
            border-color: #3b3b4f;
            color: #e2e8f0;
        }

        .maxim-page-title {
            text-align: center;
            font-size: 17px;
            font-weight: bold;
            color: #111111;
            margin-bottom: 8px;
            letter-spacing: 0.3px;
        }

        .dark .maxim-page-title {
            color: #f1f5f9;
        }

        .maxim-divider {
            border: 0;
            border-top: 1px solid #cccccc;
            margin: 12px 0 25px 0;
        }

        .dark .maxim-divider {
            border-top-color: #3b3b4f;
        }

        .maxim-form-row {
            display: flex;
            align-items: center;
            margin-bottom: 11px;
            min-height: 34px;
        }

        @media (max-width: 768px) {
            .maxim-form-row {
                flex-direction: column;
                align-items: flex-start;
                margin-bottom: 14px;
            }
        }

        .maxim-label-col {
            width: 38%;
            text-align: right;
            font-weight: bold;
            padding-right: 18px;
            color: #111111;
            font-size: 13px;
            white-space: nowrap;
        }

        .dark .maxim-label-col {
            color: #cbd5e1;
        }

        @media (max-width: 768px) {
            .maxim-label-col {
                width: 100%;
                text-align: left;
                padding-right: 0;
                margin-bottom: 4px;
            }
        }

        .maxim-input-col {
            width: 62%;
            text-align: left;
        }

        @media (max-width: 768px) {
            .maxim-input-col {
                width: 100%;
            }
        }

        .maxim-input {
            width: 100%;
            max-width: 380px;
            height: 32px;
            padding: 4px 10px;
            font-size: 13px;
            color: #333333;
            background-color: #ffffff;
            border: 1px solid #cccccc;
            border-radius: 3px;
            outline: none;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .dark .maxim-input {
            background-color: #212130;
            border-color: #4b4b66;
            color: #f1f5f9;
        }

        .maxim-input:focus {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        .maxim-input-sm {
            max-width: 200px !important;
        }

        .maxim-select {
            width: 100%;
            max-width: 380px;
            height: 32px;
            padding: 4px 10px;
            font-size: 13px;
            color: #333333;
            background-color: #ffffff;
            border: 1px solid #cccccc;
            border-radius: 3px;
            outline: none;
            cursor: pointer;
        }

        .dark .maxim-select {
            background-color: #212130;
            border-color: #4b4b66;
            color: #f1f5f9;
        }

        .maxim-select:focus {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        }

        /* Bordered section for Customer Type, Other Service, Facebook ID */
        .maxim-box-section {
            border: 1px solid #b5b5b5;
            border-radius: 4px;
            padding: 12px 14px 6px 14px;
            margin: 14px 0 16px 0;
            background-color: #fafafa;
        }

        .dark .maxim-box-section {
            background-color: #1a1a27;
            border-color: #3b3b4f;
        }

        .btn-maxim-area-add {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            background-color: #dc3545;
            color: #ffffff;
            border: 1px solid #dc3545;
            border-radius: 3px;
            cursor: pointer;
            font-size: 13px;
            transition: background-color 0.15s ease-in-out;
            margin-left: 6px;
        }

        .btn-maxim-area-add:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }

        .btn-maxim-save {
            background-color: #007bff;
            border: 1px solid #007bff;
            color: #ffffff;
            padding: 6px 36px;
            font-size: 14px;
            font-weight: bold;
            border-radius: 4px;
            cursor: pointer;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.15);
            transition: background-color 0.15s ease-in-out, border-color 0.15s ease-in-out;
        }

        .btn-maxim-save:hover {
            background-color: #0069d9;
            border-color: #0062cc;
        }

        .btn-maxim-cancel {
            background-color: #6c757d;
            border: 1px solid #6c757d;
            color: #ffffff;
            padding: 6px 20px;
            font-size: 13px;
            font-weight: 500;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background-color 0.15s ease-in-out;
        }

        .btn-maxim-cancel:hover {
            background-color: #5a6268;
            border-color: #545b62;
        }

        /* Maxim exact duplicate notification box */
        .maxim-dup-notice {
            font: 11px verdana, sans-serif;
            color: #913900;
            padding: 4px 8px;
            border: 1px dashed #913900;
            background-color: #fff3cd;
            margin-top: 5px;
            border-radius: 3px;
            display: inline-block;
        }

        .maxim-field-error {
            color: #dc3545;
            font-size: 12px;
            margin-top: 4px;
            font-weight: 500;
        }

        /* Modal styles */
        .maxim-modal-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }

        .maxim-modal-dialog {
            background-color: #ffffff;
            border-radius: 5px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }

        .dark .maxim-modal-dialog {
            background-color: #1f1f2e;
            color: #f1f5f9;
        }

        .maxim-modal-header {
            padding: 12px 18px;
            background-color: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-weight: bold;
            font-size: 14px;
        }

        .dark .maxim-modal-header {
            background-color: #262638;
            border-bottom-color: #3b3b4f;
        }

        .maxim-modal-body {
            padding: 18px;
        }

        .maxim-modal-footer {
            padding: 10px 18px;
            background-color: #f8f9fa;
            border-top: 1px solid #dee2e6;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }

        .dark .maxim-modal-footer {
            background-color: #262638;
            border-top-color: #3b3b4f;
        }
    </style>

    <div class="maxim-edit-container">
        <div class="maxim-edit-card">
            {{-- Header --}}
            <div class="maxim-page-title">
                EDIT Customer Info.
            </div>
            <hr class="maxim-divider">

            <form wire:submit.prevent="saveCustomer">
                {{-- Row 1: Customer ID --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>* Customer ID:</b>
                    </div>
                    <div class="maxim-input-col">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <input
                                type="text"
                                wire:model.live.debounce.400ms="customer_id"
                                wire:change="checkCid"
                                class="maxim-input maxim-input-sm"
                                placeholder="1176"
                            >
                            @if($cidCheckStatus === 'ok')
                                <span title="Available" style="color: #28a745; font-size: 15px;">
                                    <i class="fa fa-check-circle"></i>
                                </span>
                            @elseif($cidCheckStatus === 'duplicate')
                                <span title="Duplicate" style="color: #dc3545; font-size: 15px;">
                                    <i class="fa fa-times-circle"></i>
                                </span>
                            @endif
                        </div>
                        @if($cidCheckStatus === 'duplicate')
                            <div class="maxim-dup-notice">{{ $cidMessage }}</div>
                        @endif
                        @error('customer_id')
                            <div class="maxim-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Row 2: Company Name / First Name --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>*Company Name/First Name:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="text"
                            wire:model="name"
                            class="maxim-input"
                            required
                        >
                        @error('name')
                            <div class="maxim-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Row 3: Login ID / Username --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>* Login ID / Username:</b>
                    </div>
                    <div class="maxim-input-col">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <input
                                type="text"
                                wire:model.live.debounce.400ms="pppoe_username"
                                @readonly(! auth()->user()?->hasActionPermission('edit_login_id'))
                                wire:change="checkUname"
                                class="maxim-input"
                                maxlength="60"
                                required
                            >
                            @if($unameCheckStatus === 'ok')
                                <span title="Available" style="color: #28a745; font-size: 15px;">
                                    <i class="fa fa-check-circle"></i>
                                </span>
                            @elseif($unameCheckStatus === 'duplicate')
                                <span title="Duplicate" style="color: #dc3545; font-size: 15px;">
                                    <i class="fa fa-times-circle"></i>
                                </span>
                            @endif
                        </div>
                        @if($unameCheckStatus === 'duplicate')
                            <div class="maxim-dup-notice">{{ $unameMessage }}</div>
                        @endif
                        @error('pppoe_username')
                            <div class="maxim-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Row 4: Mobile 1 --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>* Mobile 1:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="text"
                            wire:model="phone"
                            @readonly(! auth()->user()?->hasActionPermission('edit_user_mobile'))
                            maxlength="11"
                            class="maxim-input"
                            oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                            required
                        >
                        @error('phone')
                            <div class="maxim-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Row 5: Mobile 2 --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>Mobile 2:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="text"
                            wire:model="mobile2"
                            @readonly(! auth()->user()?->hasActionPermission('edit_user_mobile'))
                            maxlength="11"
                            class="maxim-input"
                            oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                        >
                        @error('mobile2')
                            <div class="maxim-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Row 6: NID/Passport No --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>* NID/Passport No:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="text"
                            wire:model="nid_number"
                            class="maxim-input"
                            placeholder="e.g. 19902692512345678"
                        >
                        @error('nid_number')
                            <div class="maxim-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Row 7: Gender --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>* Gender:</b>
                    </div>
                    <div class="maxim-input-col" style="display: flex; align-items: center; gap: 24px;">
                        <label style="cursor: pointer; display: inline-flex; align-items: center; gap: 6px; font-weight: normal;">
                            <input
                                type="radio"
                                wire:model="gender"
                                value="1"
                                style="cursor: pointer;"
                            >
                            <span>পুরুষ / Male</span>
                        </label>
                        <label style="cursor: pointer; display: inline-flex; align-items: center; gap: 6px; font-weight: normal;">
                            <input
                                type="radio"
                                wire:model="gender"
                                value="2"
                                style="cursor: pointer;"
                            >
                            <span>মহিলা / Female</span>
                        </label>
                    </div>
                </div>

                {{-- Row 8: Contact Person --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>Contact Person:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="text"
                            wire:model="contact_person"
                            class="maxim-input"
                        >
                    </div>
                </div>

                {{-- Row 9: Contact Number --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>Contact Number:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="text"
                            wire:model="contact_number"
                            class="maxim-input"
                            oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                        >
                    </div>
                </div>

                {{-- Row 10: Email --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>Email:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="email"
                            wire:model="email"
                            class="maxim-input"
                        >
                        @error('email')
                            <div class="maxim-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Grouped Section: Customer Type, Other Service, Facebook ID --}}
                <div class="maxim-box-section">
                    {{-- Customer Type --}}
                    <div class="maxim-form-row">
                        <div class="maxim-label-col">
                            <b>* Customer Type:</b>
                        </div>
                        <div class="maxim-input-col">
                            <select wire:model="connection_type" class="maxim-select">
                                <option value="mess_pppoe">Mess (PPPoE)</option>
                                <option value="home_pppoe">Home (PPPoE)</option>
                                <option value="office_pppoe">Office (PPPoE)</option>
                                <option value="home_static">Home (Static IP)</option>
                                <option value="office_static">Office (Static IP)</option>
                                <option value="cable_tv">CableTV</option>
                            </select>
                        </div>
                    </div>

                    {{-- Other Service --}}
                    <div class="maxim-form-row">
                        <div class="maxim-label-col">
                            <b>Other Service :</b>
                        </div>
                        <div class="maxim-input-col">
                            <input
                                type="text"
                                wire:model="other_service"
                                maxlength="13"
                                class="maxim-input"
                            >
                        </div>
                    </div>

                    {{-- Facebook ID --}}
                    <div class="maxim-form-row" style="margin-bottom: 4px;">
                        <div class="maxim-label-col">
                            <b>Facebook ID:</b>
                        </div>
                        <div class="maxim-input-col">
                            <input
                                type="text"
                                wire:model="facebook_id"
                                maxlength="200"
                                class="maxim-input"
                            >
                        </div>
                    </div>
                </div>

                {{-- Row 11: Flat/Level --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>Flat/Level:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="text"
                            wire:model="flat_level"
                            class="maxim-input"
                        >
                    </div>
                </div>

                {{-- Row 12: House No --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>* House No:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="text"
                            wire:model="house_no"
                            class="maxim-input"
                            required
                        >
                        @error('house_no')
                            <div class="maxim-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Row 13: Road No --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>Road No:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="text"
                            wire:model="road_no"
                            class="maxim-input"
                        >
                    </div>
                </div>

                {{-- Row 14: Area --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>Area:</b>
                    </div>
                    <div class="maxim-input-col">
                        <div style="display: flex; align-items: center; max-width: 380px;">
                            <select wire:model="area_id" class="maxim-select" style="flex: 1;">
                                <option value="">-- Select Area --</option>
                                @foreach($this->areas as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                            <button
                                type="button"
                                wire:click="openAreaModal"
                                class="btn-maxim-area-add"
                                title="Add Area"
                            >
                                <i class="fa fa-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Row 15: Town --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>Town:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="text"
                            wire:model="town"
                            class="maxim-input"
                        >
                    </div>
                </div>

                {{-- Row 16: District --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>District:</b>
                    </div>
                    <div class="maxim-input-col">
                        <select wire:model.live="district" class="maxim-select">
                            @foreach($this->districts as $dist)
                                <option value="{{ $dist }}" @selected($dist === $district)>{{ $dist }}</option>
                            @endforeach
                        </select>
                        @error('district')
                            <div class="maxim-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Row 17: Thana --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>* Thana:</b>
                    </div>
                    <div class="maxim-input-col">
                        <select wire:model="thana" class="maxim-select" required>
                            <option value="">-- Select Thana --</option>
                            @foreach($this->thanas as $th)
                                <option value="{{ $th }}" @selected($th === $thana)>{{ $th }}</option>
                            @endforeach
                        </select>
                        @error('thana')
                            <div class="maxim-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Row 18: Country --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>Country:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="text"
                            wire:model="country"
                            class="maxim-input"
                            readonly
                            style="background-color: #e9ecef; cursor: not-allowed;"
                        >
                    </div>
                </div>

                {{-- Row 19: Postcode --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>Postcode:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="text"
                            wire:model="postcode"
                            class="maxim-input maxim-input-sm"
                            oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                        >
                        @error('postcode')
                            <div class="maxim-field-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                {{-- Row 20: Internal Reference --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>Internal Reference:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="text"
                            wire:model="internal_reference"
                            class="maxim-input"
                        >
                    </div>
                </div>

                {{-- Row 21: Remarks --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>Remarks:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="text"
                            wire:model="comment"
                            class="maxim-input"
                        >
                    </div>
                </div>

                {{-- Row 22: OTP Count --}}
                <div class="maxim-form-row">
                    <div class="maxim-label-col">
                        <b>OTP Count:</b>
                    </div>
                    <div class="maxim-input-col">
                        <input
                            type="number"
                            wire:model="otp_count"
                            class="maxim-input maxim-input-sm"
                            min="0"
                        >
                    </div>
                </div>

                {{-- Submit Button --}}
                <div style="text-align: center; margin-top: 28px; display: flex; justify-content: center; align-items: center; gap: 14px;">
                    <button type="submit" class="btn-maxim-save">
                        Save
                    </button>
                    <a href="{{ App\Filament\Resources\SubscriberResource::getUrl('view', ['record' => $record]) }}" class="btn-maxim-cancel">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Quick Add Area Modal --}}
    @if($showAreaModal)
        <div class="maxim-modal-backdrop" wire:click.self="closeAreaModal">
            <div class="maxim-modal-dialog">
                <div class="maxim-modal-header">
                    <span>Add New Area</span>
                    <button type="button" wire:click="closeAreaModal" style="background: none; border: none; font-size: 18px; cursor: pointer; color: #888;">&times;</button>
                </div>
                <div class="maxim-modal-body">
                    <label style="display: block; font-weight: bold; margin-bottom: 6px;">Area Name:</label>
                    <input
                        type="text"
                        wire:model="new_area_name"
                        class="maxim-input"
                        style="max-width: 100%; width: 100%;"
                        placeholder="e.g. BAROIL"
                        autofocus
                        wire:keydown.enter="saveArea"
                    >
                    @if($areaModalMsg)
                        <div class="maxim-field-error" style="margin-top: 6px;">{{ $areaModalMsg }}</div>
                    @endif
                </div>
                <div class="maxim-modal-footer">
                    <button type="button" wire:click="closeAreaModal" class="btn-maxim-cancel" style="padding: 5px 14px;">Cancel</button>
                    <button type="button" wire:click="saveArea" class="btn-maxim-save" style="padding: 5px 20px;">Save Area</button>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
