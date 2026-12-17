@php
    $sameAddress = 'permanent_address_same_as_current';
    $sections = ['' => $heading];
    if (isset($addressFields[$sameAddress])) {
        $sections['permanent_'] = 'Permanent address';
    }
@endphp

@foreach ($sections as $prefix => $title)
    <div class="col-12">
        <section class="address-section" aria-labelledby="{{ $prefix }}address-heading">
            <div class="address-heading">
                <h2 id="{{ $prefix }}address-heading">
                    <i class="bi {{ $prefix ? 'bi-house-door' : 'bi-geo-alt' }}" aria-hidden="true"></i>
                    {{ $title }}
                </h2>
                @if ($prefix)
                    <input type="hidden" name="{{ $sameAddress }}" value="0">
                    <label class="address-same">
                        <input type="checkbox" class="form-check-input" id="{{ $sameAddress }}" name="{{ $sameAddress }}"
                               value="1" aria-controls="permanent_address-fields" @checked(old($sameAddress, $record->{$sameAddress}))>
                        Same as current address
                    </label>
                    @error($sameAddress)<div class="text-danger small" role="alert">{{ $message }}</div>@enderror
                @endif
            </div>
            <fieldset id="{{ $prefix }}address-fields" aria-labelledby="{{ $prefix }}address-heading">
                <div class="row g-3">
                    @foreach ($parts as $part)
                        @php $key = $prefix.$part; @endphp
                        @continue(! isset($addressFields[$key]))
                        @php
                            $value = old($key, $record->{$key} ?? $defaults[$key] ?? $addressFields[$key]['default'] ?? null);
                            $width = match ($part) {
                                'house_no' => 'col-sm-4 col-xl-3',
                                'street_name' => 'col-sm-8 col-xl-5',
                                'barangay' => 'col-sm-6 col-xl-4',
                                'city' => 'col-sm-6 col-xl-3',
                                default => 'col-sm-4 col-xl-3',
                            };
                        @endphp
                        <div class="{{ $width }}">
                            <label class="form-label" for="{{ $key }}">{{ $addressFields[$part]['label'] }}</label>
                            <input class="form-control @error($key) is-invalid @enderror" type="text" id="{{ $key }}"
                                   name="{{ $key }}" value="{{ $value }}" autocomplete="off"
                                   @error($key) aria-invalid="true" aria-describedby="{{ $key }}-error" @enderror>
                            @error($key)<div id="{{ $key }}-error" class="invalid-feedback" role="alert">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>
            </fieldset>
        </section>
    </div>
@endforeach

@if (isset($addressFields[$sameAddress]))
    @push('scripts')
        <script>
            (() => {
                const same = document.getElementById('permanent_address_same_as_current');
                const fields = document.getElementById('permanent_address-fields');
                function syncAddress() {
                    fields.disabled = same.checked;
                    fields.hidden = same.checked;
                }
                same.addEventListener('change', syncAddress);
                window.addEventListener('pageshow', syncAddress);
                syncAddress();
            })();
        </script>
    @endpush
@endif
