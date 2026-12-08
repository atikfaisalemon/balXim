<x-filament-panels::page class="maxim-customer-create" x-data x-on:customer-registration-step.window="$nextTick(() => window.scrollTo(0, 0))">
    <style>
        main.fi-main:has(.maxim-customer-create) {
            max-width: none;
            padding: 0 clamp(15px, 2.5vw, 36px) 0 clamp(15px, 3.1vw, 44px) !important;
            background: #fff !important;
        }

        .maxim-customer-create > section {
            padding-top: 54px;
            padding-bottom: 36px;
        }

        .maxim-registration {
            --surface: #fff;
            --ink: #212529;
            --line: #bfd7dc;
            --field: #d0d0d0;
            --teal: #469bad;
            width: min(100%, 1140px);
            margin-inline: auto;
            color: var(--ink);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            font-size: 16px;
        }

        .dark .maxim-registration {
            --surface: #212529;
            --ink: #f4f6f7;
            --line: #5a7076;
            --field: #75848b;
        }

        .dark main.fi-main:has(.maxim-customer-create) {
            background: #212529 !important;
        }

        .maxim-registration-narrow { max-width: 740px; }

        .maxim-registration-pane {
            position: relative;
            border: 1px solid var(--line);
            border-radius: 3px;
            padding: 0 15px 16px;
            background: var(--surface);
        }

        .maxim-registration h1 {
            margin: 0 0 20px;
            padding: 4px 8px 8px;
            min-height: 45px;
            border: 1px solid var(--line);
            border-radius: 10px;
            font-size: 24px;
            line-height: 30px;
            font-weight: 750;
            text-align: center;
        }

        .maxim-registration-narrow h1 {
            border: 0;
            border-radius: 0;
            background: var(--teal);
            color: #14252e;
        }

        .maxim-registration-main-fields {
            max-width: 750px;
            margin-inline: auto;
        }

        .maxim-registration-narrow-fields {
            max-width: 480px;
            margin-inline: auto;
        }

        .maxim-registration-pair {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            column-gap: 34px;
            row-gap: 13px;
        }

        .maxim-registration-row {
            display: grid;
            grid-template-columns: 30% minmax(0, 1fr);
            align-items: start;
            gap: 0 30px;
            padding-right: 3px;
        }

        .maxim-registration-main-fields .maxim-registration-row { grid-template-columns: 27% minmax(0, 1fr); }
        .maxim-registration-narrow-fields .maxim-registration-row { grid-template-columns: 28% minmax(0, 1fr); }

        .maxim-registration-main-fields .maxim-registration-row + .maxim-registration-row,
        .maxim-registration-narrow-fields .maxim-registration-row + .maxim-registration-row {
            margin-top: 14px;
        }

        .maxim-registration-label {
            padding-top: 5px;
            text-align: right;
            font-weight: 700;
            line-height: 1.2;
        }

        .maxim-registration input:not([type='radio']),
        .maxim-registration select {
            width: 100%;
            min-width: 0;
            height: 26px;
            padding: 1px 5px;
            border: 1px solid var(--field);
            border-radius: 3px;
            background-color: var(--surface);
            color: var(--ink);
            font: inherit;
            line-height: 1.2;
        }

        .maxim-registration select { padding-right: 1.25rem; }

        .maxim-registration :is(input, select):focus {
            outline: 0;
            border-color: #80bdff;
            box-shadow: 0 0 0 3px #007bff32;
        }

        .maxim-registration input[type='radio'] {
            appearance: auto;
            margin: 0;
            width: auto;
            height: auto;
            vertical-align: baseline;
        }

        .maxim-registration .maxim-registration-phone { max-width: 336px; }
        .maxim-registration .maxim-registration-choice {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 4px 10px;
            font-size: 13px;
            min-height: 26px;
        }

        .maxim-registration hr {
            margin: 23px 19px 16px;
            border: 0;
            border-top: 1px solid #929292;
        }

        .maxim-registration-group { margin-inline: 19px; }
        .maxim-registration-document {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(130px, 1fr);
            gap: 4px 8px;
        }

        .maxim-registration-document .maxim-registration-choice { justify-content: center; }
        .maxim-registration-document .maxim-registration-choice label:last-child { flex-basis: 100%; text-align: center; }
        .maxim-registration-document .nid { color: #2467ab; }
        .maxim-registration-document .passport { color: #398447; }
        .maxim-registration-document .other { color: #ad413d; }

        .maxim-registration-area {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: start;
            gap: clamp(8px, 3vw, 44px);
        }

        .maxim-registration-button {
            border: 1px solid transparent;
            border-radius: 4px;
            padding: 7px 12px;
            background: var(--teal);
            color: #fff;
            cursor: pointer;
            min-height: 38px;
        }

        .maxim-registration-button:hover { background: #367f91; }
        .maxim-registration-button:disabled { opacity: .65; cursor: wait; }

        .maxim-registration-next { display: flex; justify-content: center; padding-top: 19px; }
        .maxim-registration-narrow .maxim-registration-next { padding-top: 10px; }

        .maxim-registration-area-button {
            display: grid;
            place-items: center;
            width: 32px;
            height: 33px;
            background: #c93e46;
            border-radius: 4px;
            color: #fff;
        }

        .maxim-registration-area-button svg { width: 17px; height: 17px; }
        .maxim-registration-area-form { margin: 12px auto 0; max-width: 435px; }
        .maxim-registration-area-form input { margin-block: 4px 6px; }

        .maxim-registration-skip {
            display: block;
            margin: -20px 0 18px auto;
            background: #ffca45;
            color: #212529;
        }

        .maxim-registration-skip:hover { background: #ebae16; }
        .maxim-registration-device { margin-top: 48px; }
        .maxim-registration-cables {
            max-width: 484px;
            margin: 15px 8px 24px;
        }

        .maxim-registration-cables thead th {
            text-align: left;
            padding: 0 1px !important;
            background: var(--surface) !important;
            color: var(--ink) !important;
            font-size: inherit !important;
            letter-spacing: normal !important;
            text-transform: none !important;
        }
        .maxim-registration-cables td { padding: 1px; }
        .maxim-registration-error { margin: 0 0 14px; padding: 6px 10px; color: #a2212d; background: #fff1f2; font-size: 14px; }
        .maxim-registration-billing-cycle { padding-top: 16px; }

        @media (min-width: 1024px) {
            body:has(.maxim-customer-create) .fi-layout { --sidebar-width: 250px; }
            .maxim-registration-main-fields { transform: translateX(-24px); }
            .maxim-registration-narrow-fields { transform: translateX(-25px); }
        }

        @media (max-width: 900px) {
            .maxim-registration-pair { column-gap: 16px; }
            .maxim-registration-row { column-gap: 12px; }
            .maxim-registration-group { margin-inline: 0; }
        }

        @media (max-width: 760px) {
            .maxim-customer-create > section { padding-top: 23px; }
            .maxim-registration-device { margin-top: 0; }
            .maxim-registration-pair { grid-template-columns: minmax(0, 1fr); }
            .maxim-registration .maxim-registration-row { grid-template-columns: 34% minmax(0, 1fr); }
            .maxim-registration-document { grid-template-columns: minmax(0, 1fr); }
            .maxim-registration-cables { margin-inline: 0; font-size: 13px; }
        }
    </style>

    @if ($registrationStep === 1)
        <div class="maxim-registration" wire:key="customer-profile">
            <form wire:submit="nextCustomerStep">
                <div class="maxim-registration-pane">
                    <h1>Create Customer</h1>

                    @if ($errors->any())
                        <ul class="maxim-registration-error" role="alert">
                            @foreach ($errors->unique() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="maxim-registration-main-fields">
                        @foreach ([
                            'customer_id' => ['Customer ID:', 'text', 50, false],
                            'name' => ['* Name / Company Name:', 'text', 255, true],
                            'pppoe_username' => ['* Login Id:', 'text', 60, true],
                            'pppoe_password' => ['* Password:', 'password', 255, true],
                            'password_confirmation' => ['Retype Password:', 'password', 255, true],
                            'phone' => ['* Mobile 1:', 'tel', 11, true],
                        ] as $field => [$label, $type, $length, $required])
                            <div class="maxim-registration-row">
                                <label class="maxim-registration-label" for="create-customer-{{ $field }}">{{ $label }}</label>
                                <input id="create-customer-{{ $field }}" type="{{ $type }}" wire:model="registration.{{ $field }}"
                                    maxlength="{{ $length }}" @required($required) @class(['maxim-registration-phone' => $field === 'phone'])
                                    @if ($field === 'customer_id') value="{{ $registration['customer_id'] ?? '' }}" inputmode="numeric" pattern="[0-9]+" @endif
                                    autocomplete="{{ $type === 'password' ? 'new-password' : 'off' }}" @if ($field === 'name') autofocus @endif>
                            </div>
                        @endforeach

                        <div class="maxim-registration-row">
                            <label class="maxim-registration-label" for="create-customer-type">* Customer Type:</label>
                            <select id="create-customer-type" wire:model="registration.connection_type" required>
                                <option value=""></option>
                                @foreach ($customerTypes as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="maxim-registration-row">
                            <span class="maxim-registration-label" id="create-customer-gender">* Gender:</span>
                            <div class="maxim-registration-choice" role="group" aria-labelledby="create-customer-gender">
                                <label><input type="radio" name="customer-gender" wire:model="registration.gender" value="1" required>পুরুষ / Male</label>
                                <label><input type="radio" name="customer-gender" wire:model="registration.gender" value="2" required>মহিলা / Female</label>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="maxim-registration-group maxim-registration-pair">
                        <div class="maxim-registration-row">
                            <label class="maxim-registration-label" for="create-customer-document">* NID/Passport #:</label>
                            <div class="maxim-registration-document">
                                <input id="create-customer-document" type="text" wire:model="registration.nid_number" maxlength="50" required>
                                <div class="maxim-registration-choice" role="group" aria-label="Document type">
                                    @foreach (['nid' => 'NID', 'passport' => 'Passport', 'other' => 'Other'] as $value => $label)
                                        <label class="{{ $value }}">
                                            <input type="radio" name="document-type" wire:model="registration.identity_document_type" value="{{ $value }}" required>{{ $label }}
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @foreach ([
                            'date_of_birth' => ['Date of Birth:', 'date'],
                            'contact_person' => ['Contact Person:', 'text'],
                            'contact_number' => ['Contact Number:', 'tel'],
                            'facebook_id' => ['Facebook ID:', 'text'],
                            'email' => ['Email:', 'email'],
                        ] as $field => [$label, $type])
                            <div class="maxim-registration-row">
                                <label class="maxim-registration-label" for="create-customer-{{ $field }}">{{ $label }}</label>
                                <input id="create-customer-{{ $field }}" type="{{ $type }}" wire:model="registration.{{ $field }}">
                            </div>
                        @endforeach
                    </div>

                    <hr>

                    <div class="maxim-registration-group maxim-registration-pair">
                        @foreach (['flat_level' => 'Flat/Level:', 'house_no' => '* House No:', 'road_no' => 'Road No:'] as $field => $label)
                            <div class="maxim-registration-row">
                                <label class="maxim-registration-label" for="create-customer-{{ $field }}">{{ $label }}</label>
                                <input id="create-customer-{{ $field }}" type="text" wire:model="registration.{{ $field }}" @required($field === 'house_no')>
                            </div>
                        @endforeach

                        <div class="maxim-registration-row">
                            <label class="maxim-registration-label" for="create-customer-area">Area:</label>
                            <div class="maxim-registration-area">
                                <select id="create-customer-area" wire:model="registration.area_id">
                                    <option value="">Select One</option>
                                    @foreach ($areas as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="button" wire:click="$toggle('showAreaForm')" class="maxim-registration-area-button" aria-label="Add Area" title="Add Area" aria-expanded="{{ $showAreaForm ? 'true' : 'false' }}">
                                    <x-filament::icon icon="heroicon-m-plus" aria-hidden="true" />
                                </button>
                            </div>
                        </div>

                        <div class="maxim-registration-row">
                            <label class="maxim-registration-label" for="create-customer-district">* District:</label>
                            <select id="create-customer-district" wire:model.live="registration.district" required>
                                <option value=""></option>
                                @foreach ($districts as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="maxim-registration-row">
                            <label class="maxim-registration-label" for="create-customer-thana">* Thana:</label>
                            <select id="create-customer-thana" wire:model="registration.thana" required>
                                <option value=""></option>
                                @foreach ($thanas as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        @foreach (['postcode' => 'Post Code:', 'internal_reference' => 'Remarks:'] as $field => $label)
                            <div class="maxim-registration-row">
                                <label class="maxim-registration-label" for="create-customer-{{ $field }}">{{ $label }}</label>
                                <input id="create-customer-{{ $field }}" type="text" wire:model="registration.{{ $field }}">
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="maxim-registration-next">
                    <button type="submit" class="maxim-registration-button" wire:loading.attr="disabled">Next</button>
                </div>
            </form>

            @if ($showAreaForm)
                <form wire:submit="addArea" class="maxim-registration-pane maxim-registration-area-form">
                    <label for="create-customer-area-name">Area Name</label>
                    <input id="create-customer-area-name" type="text" wire:model="areaName" required>
                    <button type="submit" class="maxim-registration-button" wire:loading.attr="disabled">Add Area</button>
                </form>
            @endif
        </div>
    @elseif ($registrationStep === 2)
        <form wire:submit="nextDeviceStep" class="maxim-registration maxim-registration-narrow maxim-registration-device" wire:key="customer-device">
            <div class="maxim-registration-pane">
                <h1>Device &amp; Link Info</h1>
                <button type="button" class="maxim-registration-button maxim-registration-skip" wire:click="nextDeviceStep(true)" wire:loading.attr="disabled">Skip</button>

                @if ($errors->any())
                    <ul class="maxim-registration-error" role="alert">
                        @foreach ($errors->unique() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @endif

                <div class="maxim-registration-narrow-fields">
                    @foreach ([
                        'link.connection' => ['Conn. type:', ['UTP', 'Fiber Optic'], 'Select one'],
                        'link.device' => ['* Device:', ['MC', 'GPON', 'XPON', 'EPON'], 'Select One'],
                        'link.serial_number' => ['Serial No:', null, null],
                        'link.onu_ownership' => ['ONU Ownership:', ['Company', 'Customer'], ''],
                        'box_id' => ['VLAN/Box Name:', $boxes, ''],
                        'link.switch_port' => ['SW Port No:', null, null],
                    ] as $field => [$label, $options, $placeholder])
                        <div class="maxim-registration-row">
                            <label class="maxim-registration-label" for="create-device-{{ $loop->index }}">{{ $label }}</label>
                            @if ($options !== null)
                                <select id="create-device-{{ $loop->index }}" wire:model="registration.{{ $field }}" @required(in_array($field, ['link.connection', 'link.device'], true))>
                                    <option value="">{{ $placeholder }}</option>
                                    @foreach ($options as $value => $option)
                                        <option value="{{ $field === 'box_id' ? $value : $option }}">{{ $option }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input id="create-device-{{ $loop->index }}" type="{{ $field === 'link.switch_port' ? 'number' : 'text' }}" wire:model="registration.{{ $field }}">
                            @endif
                        </div>
                    @endforeach
                </div>

                <table class="maxim-registration-cables" aria-label="Cable information">
                    <thead><tr><th scope="col">Cable ID</th><th scope="col">Core</th><th scope="col">Length</th><th scope="col">Core Color</th></tr></thead>
                    <tbody>
                        @for ($index = 0; $index < 3; $index++)
                            <tr wire:key="create-cable-{{ $index }}">
                                <td><input type="text" maxlength="100" wire:model="registration.link.cables.{{ $index }}.id" aria-label="Cable {{ $index + 1 }} ID"></td>
                                <td style="width: 38px"><input type="number" min="0" wire:model="registration.link.cables.{{ $index }}.core" aria-label="Cable {{ $index + 1 }} core"></td>
                                <td><input type="number" min="0" step="any" wire:model="registration.link.cables.{{ $index }}.length" aria-label="Cable {{ $index + 1 }} length"></td>
                                <td>
                                    <select wire:model="registration.link.cables.{{ $index }}.color" aria-label="Cable {{ $index + 1 }} core color">
                                        <option value=""></option>
                                        @foreach ($colors as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                        @endfor
                    </tbody>
                </table>

                <div class="maxim-registration-narrow-fields">
                    <div class="maxim-registration-row">
                        <label class="maxim-registration-label" for="create-device-remarks">Remarks:</label>
                        <input id="create-device-remarks" type="text" wire:model="registration.link.remarks">
                    </div>
                    <div class="maxim-registration-row">
                        <label class="maxim-registration-label" for="create-device-staff">Connected By:</label>
                        <select id="create-device-staff" wire:model="registration.link.connected_by">
                            <option value=""></option>
                            @foreach ($staff as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="maxim-registration-next">
                    <button type="button" class="sr-only focus:not-sr-only" wire:click="editCustomerStep(1)">Back to Create Customer</button>
                    <button type="submit" class="maxim-registration-button" wire:loading.attr="disabled">Next</button>
                </div>
            </div>
        </form>
    @else
        <form wire:submit="finishRegistration" class="maxim-registration maxim-registration-narrow" wire:key="customer-plan">
            <div class="maxim-registration-pane">
                <h1>Package &amp; Billing Cycle</h1>

                @if ($errors->any())
                    <ul class="maxim-registration-error" role="alert">
                        @foreach ($errors->unique() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @endif

                <div class="maxim-registration-narrow-fields">
                    @foreach (['pop_id' => ['* POP:', $pops], 'package_id' => ['* Package:', $packages]] as $field => [$label, $options])
                        <div class="maxim-registration-row">
                            <label class="maxim-registration-label" for="create-package-{{ $field }}">{{ $label }}</label>
                            <select id="create-package-{{ $field }}" wire:model="registration.{{ $field }}" required>
                                <option value=""></option>
                                @foreach ($options as $value => $option)
                                    <option value="{{ $value }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach

                    <div class="maxim-registration-row maxim-registration-billing-cycle">
                        <label class="maxim-registration-label" for="create-billing-cycle">* Billing Cycle:</label>
                        <select id="create-billing-cycle" wire:model="registration.billing_cycle_day" required>
                            <option value=""></option>
                            @foreach ($billDays as $day)
                                <option value="{{ $day }}">Day of {{ $day }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="maxim-registration-next">
                    <button type="button" @class(['sr-only focus:not-sr-only' => ! $errors->any()]) wire:click="editCustomerStep(1)">Back to Create Customer</button>
                    @if ($includeDevice)
                        <button type="button" @class(['sr-only focus:not-sr-only' => ! $errors->has('registration.box_id')]) wire:click="editCustomerStep(2)">Back to Device &amp; Link Info</button>
                    @endif
                    <button type="submit" class="maxim-registration-button" wire:loading.attr="disabled">Next</button>
                </div>
            </div>
        </form>
    @endif
</x-filament-panels::page>
