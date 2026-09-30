<x-filament-panels::page
    @class([
        'fi-resource-create-record-page',
        'fi-resource-' . str_replace('/', '-', $this->getResource()::getSlug()),
    ])
>
    <div class="maxim-zone-wrapper">
        <div class="maxim-zone-card">
            <div class="maxim-zone-header">
                <span id="modal_success_msg"></span>
                <legend class="maxim-zone-legend">Create SDT/Zone</legend>
            </div>

            <x-filament-panels::form
                id="form"
                :wire:key="$this->getId() . '.forms.' . $this->getFormStatePath()"
                wire:submit="create"
            >
                <div class="maxim-zone-form-body">
                    {{ $this->form }}
                </div>

                <div class="maxim-zone-actions-container">
                    <x-filament-panels::form.actions
                        :actions="$this->getCachedFormActions()"
                        :full-width="false"
                    />
                </div>
            </x-filament-panels::form>
        </div>
    </div>

    <style>
        .maxim-zone-wrapper {
            width: 100%;
            display: flex;
            justify-content: center;
            padding: 10px 0 35px 0;
            background-color: transparent;
        }

        .maxim-zone-card {
            width: 100%;
            max-width: 780px;
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-radius: 4px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
            padding: 24px 36px 32px 36px;
        }

        .maxim-zone-header {
            text-align: center;
            margin-bottom: 24px;
        }

        .maxim-zone-legend {
            font-size: 24px;
            font-weight: 500;
            color: #212529;
            margin: 0;
            padding: 0;
            border-bottom: none;
            display: block;
            text-align: center;
            font-family: inherit;
        }

        .maxim-zone-form-body {
            width: 100%;
        }

        /* Hide Filament's default red trailing asterisk since maXim labels already contain leading '*' */
        .maxim-zone-card .fi-fo-field-wrp-label sup {
            display: none !important;
        }

        /* 2-column horizontal grid matching maXim JSP col-sm-4 / col-sm-6 */
        @media (min-width: 640px) {
            .maxim-zone-card .fi-fo-field-wrp {
                margin-bottom: 12px !important;
            }

            .maxim-zone-card .fi-fo-field-wrp > .grid,
            .maxim-zone-card .fi-fo-field-wrp > div {
                display: flex !important;
                flex-direction: row !important;
                align-items: flex-start !important;
                width: 100% !important;
                gap: 0 !important;
            }

            .maxim-zone-card .fi-fo-field-wrp > div > div:first-child,
            .maxim-zone-card .fi-fo-field-wrp-label {
                width: 32% !important;
                min-width: 32% !important;
                max-width: 32% !important;
                text-align: right !important;
                justify-content: flex-end !important;
                padding-right: 18px !important;
                padding-top: 7px !important;
                margin-bottom: 0 !important;
                white-space: nowrap !important;
            }

            .maxim-zone-card .fi-fo-field-wrp > div > div:first-child *,
            .maxim-zone-card .fi-fo-field-wrp-label label,
            .maxim-zone-card .fi-fo-field-wrp-label span {
                font-weight: 700 !important;
                font-size: 14px !important;
                color: #212529 !important;
                text-align: right !important;
                white-space: nowrap !important;
                letter-spacing: 0.1px;
            }

            .maxim-zone-card .fi-fo-field-wrp > div > div:nth-child(2),
            .maxim-zone-card .fi-fo-field-wrp-content {
                width: 68% !important;
                min-width: 68% !important;
                max-width: 68% !important;
                flex: 1 1 68% !important;
            }

            .maxim-zone-card .fi-input-wrp,
            .maxim-zone-card .fi-fo-select,
            .maxim-zone-card .fi-select-input {
                width: 100% !important;
                max-width: 420px !important;
                min-height: 38px !important;
                height: 38px !important;
            }
        }

        @media (max-width: 639px) {
            .maxim-zone-card {
                padding: 16px;
            }

            .maxim-zone-card .fi-fo-field-wrp-label {
                text-align: left !important;
                justify-content: flex-start !important;
                font-weight: 700 !important;
                margin-bottom: 4px !important;
            }

            .maxim-zone-card .fi-input-wrp,
            .maxim-zone-card .fi-select-input {
                width: 100% !important;
                max-width: 100% !important;
            }
        }

        /* Bootstrap form control styling */
        .maxim-zone-card .fi-input-wrp,
        .maxim-zone-card .fi-select-input {
            border: 1px solid #ced4da !important;
            border-radius: 4px !important;
            background-color: #ffffff !important;
            box-shadow: none !important;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }

        .maxim-zone-card .fi-input-wrp:focus-within,
        .maxim-zone-card .fi-select-input:focus-within {
            border-color: #80bdff !important;
            outline: 0 !important;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25) !important;
        }

        .maxim-zone-card input,
        .maxim-zone-card select {
            font-size: 14px !important;
            padding: 6px 12px !important;
            color: #495057 !important;
            height: 100% !important;
        }

        /* Readonly SDT ID Input */
        .maxim-zone-card .maxim-sdt-input .fi-input-wrp,
        .maxim-zone-card .maxim-sdt-input input {
            background-color: #e9ecef !important;
            color: #495057 !important;
            font-weight: 600 !important;
            cursor: default !important;
        }

        /* Helper texts in italic */
        .maxim-zone-card .fi-fo-field-wrp-helper-text {
            margin-top: 3px !important;
            font-size: 12px !important;
            font-style: italic !important;
            color: #6c757d !important;
        }

        /* Centered Next Button */
        .maxim-zone-actions-container {
            display: flex !important;
            justify-content: center !important;
            align-items: center !important;
            margin-top: 24px !important;
            margin-bottom: 8px !important;
        }

        .maxim-zone-actions-container .fi-form-actions {
            justify-content: center !important;
            width: 100% !important;
        }

        .maxim-zone-actions-container button,
        .maxim-zone-actions-container .fi-btn {
            background-color: #007bff !important;
            border-color: #007bff !important;
            color: #ffffff !important;
            font-size: 15px !important;
            font-weight: 500 !important;
            padding: 7px 46px !important;
            border-radius: 4px !important;
            box-shadow: 0 2px 4px rgba(0, 123, 255, 0.25) !important;
            cursor: pointer !important;
            transition: all 0.15s ease-in-out !important;
        }

        .maxim-zone-actions-container button:hover,
        .maxim-zone-actions-container .fi-btn:hover {
            background-color: #0069d9 !important;
            border-color: #0062cc !important;
            box-shadow: 0 4px 8px rgba(0, 123, 255, 0.35) !important;
        }
    </style>
</x-filament-panels::page>
