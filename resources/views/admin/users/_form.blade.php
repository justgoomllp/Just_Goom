<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="fname">First Name <span class="req">*</span></label>
            <input type="text" name="fname" id="fname" value="{{ old('fname', $user->fname ?? '') }}" class="form-control @error('fname') is-invalid @enderror" placeholder="First name" required minlength="2" maxlength="{{ \App\Support\SafeText::PERSON_NAME_MAX }}" data-required-message="First name is required." data-min-message="First name must be at least 2 characters." pattern="{{ \App\Support\SafeText::PERSON_HTML }}" data-pattern-message="{{ \App\Support\SafeText::personMessage('First name') }}">
            @error('fname')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="lname">Last Name <span class="req">*</span></label>
            <input type="text" name="lname" id="lname" value="{{ old('lname', $user->lname ?? '') }}" class="form-control @error('lname') is-invalid @enderror" placeholder="Last name" required minlength="2" maxlength="{{ \App\Support\SafeText::PERSON_NAME_MAX }}" data-required-message="Last name is required." data-min-message="Last name must be at least 2 characters." pattern="{{ \App\Support\SafeText::PERSON_HTML }}" data-pattern-message="{{ \App\Support\SafeText::personMessage('Last name') }}">
            @error('lname')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="email">Email <span class="req">*</span></label>
            <input type="email" name="email" autocomplete="off" data-no-autofill id="email" value="{{ old('email', $user->email ?? '') }}" class="form-control @error('email') is-invalid @enderror" placeholder="Email address" maxlength="254" required data-required-message="Email is required." data-type-message="Enter a valid email address." data-unique-url="{{ route('admin.users.check-unique') }}" data-email-strict data-unique-param="email" data-unique-message="This email is already registered." @if (! empty($user)) data-unique-ignore="{{ $user->id }}" @endif>
            @if (! empty($user))
                <small class="form-text text-muted">After a change, this user signs in with the new email. Untick "Email verified" to make them verify it first.</small>
            @endif
            @error('email')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="password">Password @if (empty($user))<span class="req">*</span>@endif{{ empty($user) ? '' : ' (leave blank to keep current)' }}</label>
            <input type="password" name="password" autocomplete="new-password" data-no-autofill id="password" class="form-control @error('password') is-invalid @enderror" minlength="8" maxlength="{{ \App\Support\PasswordRules::MAX_LENGTH }}" @required(empty($user)) data-required-message="Password is required." data-min-message="Password must be at least 8 characters." pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}" data-pattern-message="{{ \App\Support\PasswordRules::hint() }}">
            <small class="form-text text-muted">{{ \App\Support\PasswordRules::hint() }}</small>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label for="type">Role <span class="req">*</span></label>
            <select name="type" id="type" class="form-control @error('type') is-invalid @enderror" required data-required-message="Please select a role.">
                @php $selectedType = old('type', $user->type ?? ''); @endphp
                <option value="" {{ $selectedType === '' ? 'selected' : '' }}>Select a role</option>
                <option value="user" {{ $selectedType === 'user' ? 'selected' : '' }}>User</option>
                <option value="agent" {{ $selectedType === 'agent' ? 'selected' : '' }}>Agent</option>
                <option value="admin" {{ $selectedType === 'admin' ? 'selected' : '' }}>Admin</option>
            </select>
            @error('type')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="status">Status</label>
            @php
                $isOwnAccount = ! empty($user) && auth()->id() === $user->id;
                $selectedStatus = (string) ($isOwnAccount ? $user->status : old('status', $user->status ?? ''));
            @endphp
            <select name="status" id="status" class="form-control @error('status') is-invalid @enderror" @disabled($isOwnAccount)>
                @if (empty($user) || $user->status === null)
                    <option value="" {{ $selectedStatus === '' ? 'selected' : '' }}>None</option>
                @endif
                <option value="1" {{ $selectedStatus === '1' ? 'selected' : '' }}>Active</option>
                <option value="0" {{ $selectedStatus === '0' ? 'selected' : '' }}>Inactive</option>
                <option value="2" {{ $selectedStatus === '2' ? 'selected' : '' }}>Blocked</option>
            </select>
            @if ($isOwnAccount)
                <small class="form-text text-muted">You cannot change your own status.</small>
            @elseif (empty($user) || $user->status === null)
                <small class="form-text text-muted">None becomes Active after the email is verified.</small>
            @endif
            @error('status')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="phone">Phone <span class="req">*</span></label>
            <input type="text" name="phone" id="phone" value="{{ old('phone', $user->phone ?? '') }}" class="form-control @error('phone') is-invalid @enderror" maxlength="10" placeholder="10-digit number" required data-digits="10" data-required-message="Phone number is required." data-digits-message="Phone number must be exactly 10 digits.">
            @error('phone')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <div class="form-check">
                <input type="checkbox" name="email_verified" id="email_verified" value="1" class="form-check-input" {{ old('email_verified', !empty($user) && $user->hasVerifiedEmail()) ? 'checked' : '' }}>
                <div>
                    <label class="form-check-label" for="email_verified">Email verified</label>
                    @if (!empty($user) && $user->email_verified_at)
                        <small class="text-muted d-block mt-1">Verified at {{ $user->email_verified_at->format('d M Y, h:i A') }}</small>
                    @else
                        <small class="text-muted d-block mt-1">Front users must verify email before login when unchecked.</small>
                    @endif
                    @error('email_verified')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row" id="adminLocationFields" data-api-base="{{ url('/api') }}">
    <div class="col-md-4">
        <div class="form-group">
            <label for="country">Country <span class="req">*</span></label>
            <select name="country" id="country" class="form-control @error('country') is-invalid @enderror" data-selected="{{ old('country', $user->country ?? '') }}" required data-required-message="Please select a country.">
                <option value="">Select country</option>
            </select>
            @error('country')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="state">State <span class="req">*</span></label>
            <select name="state" id="state" class="form-control @error('state') is-invalid @enderror" data-selected="{{ old('state', $user->state ?? '') }}" disabled required data-enable-on-submit data-required-message="Please select a state.">
                <option value="">Select state</option>
            </select>
            @error('state')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="city">City <span class="req">*</span></label>
            <select name="city" id="city" class="form-control @error('city') is-invalid @enderror" data-selected="{{ old('city', $user->city ?? '') }}" disabled required data-enable-on-submit data-required-message="Please select a city.">
                <option value="">Select city</option>
            </select>
            @error('city')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="category_id">Category</label>
            <select name="category_id" id="category_id" class="form-control @error('category_id') is-invalid @enderror">
                <option value="">Select category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" {{ (string) old('category_id', $user->category_id ?? '') === (string) $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            @error('category_id')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            @php
                $selectedSubCategoryIds = array_map('strval', (array) old(
                    'sub_category_id',
                    ! empty($user) ? $user->subCategoryIds() : []
                ));
                $subCategoryError = $errors->first('sub_category_id') ?: $errors->first('sub_category_id.*');
            @endphp
            <label for="subCategoryTrigger">Sub Category</label>
            <div class="admin-ms" id="subCategoryMs">
                <button type="button" id="subCategoryTrigger" class="form-control admin-ms-trigger {{ $subCategoryError ? 'is-invalid' : '' }}" aria-haspopup="listbox" aria-expanded="false">
                    <span class="admin-ms-text">None selected</span>
                    <span class="admin-ms-chevron" aria-hidden="true"></span>
                </button>
                <div class="admin-ms-dropdown" hidden>
                    <div class="admin-ms-list" role="listbox" aria-multiselectable="true"></div>
                </div>
                {{-- Source of truth that is submitted; the dropdown above drives it. --}}
                <select name="sub_category_id[]" id="sub_category_id" multiple class="d-none" tabindex="-1" aria-hidden="true">
                    @foreach ($subCategories as $subCategory)
                        <option value="{{ $subCategory->id }}" data-category="{{ $subCategory->category_id }}" {{ in_array((string) $subCategory->id, $selectedSubCategoryIds, true) ? 'selected' : '' }}>{{ $subCategory->name }}</option>
                    @endforeach
                </select>
            </div>
            @if ($subCategoryError)
                <div class="invalid-feedback d-block">{{ $subCategoryError }}</div>
            @endif
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="referral_code">Referral Code</label>
            <input type="text" name="referral_code" id="referral_code" value="{{ old('referral_code', $user->referral_code ?? '') }}" class="form-control @error('referral_code') is-invalid @enderror" placeholder="{{ empty($user) ? ($selectedType === 'agent' ? '8 characters, auto-generated if empty' : 'Only for agents') : '' }}" maxlength="8" minlength="8" autocomplete="off" pattern="[A-Za-z0-9]{8}" data-uppercase="1" data-min-message="Referral code must be exactly 8 characters." data-pattern-message="Referral code must be exactly 8 letters or numbers." data-unique-url="{{ route('admin.users.check-unique') }}" data-unique-param="referral_code" data-unique-message="This referral code is already in use." @disabled(! empty($user) || $selectedType !== 'agent')>
            @error('referral_code')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="profile">Profile Image</label>
            <input type="file" name="profile" id="profile" class="form-control @error('profile') is-invalid @enderror" accept="image/*" data-mimes="jpg,jpeg,png,webp" data-max-size="2097152" data-mime-message="Upload a JPG, PNG, or WEBP image." data-size-message="Image must be 2MB or smaller.">
            @error('profile')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            @if (!empty($user->profile))
                <div class="mt-3">
                    <img src="{{ asset($user->profile) }}" alt="{{ $user->fullName() }}" width="70" height="70" class="rounded border" style="object-fit: cover;">
                </div>
            @endif
        </div>
    </div>
</div>

<div class="d-flex">
    <button type="submit" class="btn btn-primary me-2" @if (!empty($user)) disabled title="Change a field to enable Update" @endif>{{ $buttonText }}</button>
    <a href="{{ route('admin.users.index') }}" class="btn btn-light">Cancel</a>
</div>

@push('styles')
    <style>
        .admin-ms { position: relative; }
        .admin-ms-trigger { display: flex; align-items: center; justify-content: space-between; gap: 8px; text-align: left; cursor: pointer; }
        .admin-ms-trigger:disabled { cursor: not-allowed; background-color: #e9ecef; }
        .admin-ms-text { flex: 1; min-width: 0; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; color: #6c757d; }
        .admin-ms.has-value .admin-ms-text { color: inherit; font-weight: 500; }
        .admin-ms-chevron { flex-shrink: 0; width: 9px; height: 9px; border-right: 1.5px solid #6c757d; border-bottom: 1.5px solid #6c757d; transform: rotate(45deg) translateY(-2px); transition: transform .2s ease; }
        .admin-ms.is-open .admin-ms-chevron { transform: rotate(225deg) translateY(-1px); }
        .admin-ms-dropdown { position: absolute; z-index: 1050; top: calc(100% + 4px); left: 0; right: 0; background: #fff; border: 1px solid #dee2e6; border-radius: 6px; box-shadow: 0 8px 24px rgba(15, 23, 42, .12); }
        .admin-ms-dropdown[hidden] { display: none; }
        .admin-ms-list { max-height: 260px; overflow-y: auto; padding: 6px 0; }
        .admin-ms-option { display: flex; align-items: center; gap: 10px; margin: 0; padding: 10px 16px; font-size: 0.875rem; line-height: 1.4; color: #343a40; cursor: pointer; user-select: none; }
        .admin-ms-option:hover { background: #f4f6fa; }
        .admin-ms-option input { width: 16px; height: 16px; margin: 0; flex-shrink: 0; cursor: pointer; }
        .admin-ms-option-all { font-weight: 600; border-bottom: 1px solid #eef0f4; }
        .admin-ms-empty { padding: 12px 16px; font-size: 0.875rem; color: #6c757d; text-align: center; }
    </style>
@endpush

@push('scripts')
    @if (empty($user))
        <script>
            // Only agents have a referral code: keep the field disabled for User / Admin.
            (function () {
                var role = document.getElementById('type');
                var code = document.getElementById('referral_code');

                function syncReferralCode() {
                    var isAgent = role.value === 'agent';
                    code.disabled = !isAgent;
                    code.placeholder = isAgent ? '8 characters, auto-generated if empty' : 'Only for agents';

                    if (!isAgent) {
                        code.value = '';
                        code.classList.remove('is-invalid');
                        code.parentNode.querySelectorAll('.invalid-feedback').forEach(function (error) {
                            error.remove();
                        });
                    }
                }

                role.addEventListener('change', syncReferralCode);
                syncReferralCode();
            })();
        </script>
    @endif
    <script>
        (function () {
            var categorySelect = document.getElementById('category_id');
            var subCategorySelect = document.getElementById('sub_category_id');
            var countrySelect = document.getElementById('country');
            var stateSelect = document.getElementById('state');
            var citySelect = document.getElementById('city');
            var locationWrap = document.getElementById('adminLocationFields');
            var apiBase = locationWrap ? (locationWrap.getAttribute('data-api-base') || '/api') : '/api';

            function notifyHydrated() {
                var form = (countrySelect && countrySelect.form) || (categorySelect && categorySelect.form);
                if (form) {
                    form.dispatchEvent(new CustomEvent('admin:form-hydrated', { bubbles: true }));
                }
            }

            if (categorySelect && subCategorySelect) {
                // Checkbox dropdown (same behaviour as the front-end register form) driving the
                // hidden <select multiple>, which is what gets submitted.
                var msWrap = document.getElementById('subCategoryMs');
                var msTrigger = document.getElementById('subCategoryTrigger');
                var msText = msWrap.querySelector('.admin-ms-text');
                var msDropdown = msWrap.querySelector('.admin-ms-dropdown');
                var msList = msWrap.querySelector('.admin-ms-list');

                function notifyChange() {
                    subCategorySelect.dispatchEvent(new Event('change', { bubbles: true }));
                }

                function visibleOptions() {
                    var categoryId = categorySelect.value;
                    return Array.prototype.filter.call(subCategorySelect.options, function (option) {
                        return !!categoryId && option.dataset.category === categoryId;
                    });
                }

                function closeDropdown() {
                    msWrap.classList.remove('is-open');
                    msDropdown.hidden = true;
                    msTrigger.setAttribute('aria-expanded', 'false');
                }

                function syncTriggerText() {
                    var selected = visibleOptions().filter(function (option) { return option.selected; });
                    msWrap.classList.toggle('has-value', selected.length > 0);

                    if (!categorySelect.value) {
                        msText.textContent = 'Select category first';
                    } else if (selected.length === 0) {
                        msText.textContent = 'None selected';
                    } else if (selected.length === 1) {
                        msText.textContent = selected[0].text;
                    } else {
                        msText.textContent = selected[0].text + ' +' + (selected.length - 1);
                    }
                }

                function syncSelectAll() {
                    var all = msList.querySelector('.admin-ms-option-all input');
                    if (!all) return;
                    var options = visibleOptions();
                    var checked = options.filter(function (option) { return option.selected; }).length;
                    all.checked = options.length > 0 && checked === options.length;
                    all.indeterminate = checked > 0 && checked < options.length;
                }

                function makeOption(text, className, checked, onChange) {
                    var label = document.createElement('label');
                    label.className = 'admin-ms-option ' + className;
                    var checkbox = document.createElement('input');
                    checkbox.type = 'checkbox';
                    checkbox.checked = checked;
                    // No name: these boxes are UI only and must not be submitted or tracked.
                    checkbox.addEventListener('change', function (event) {
                        event.stopPropagation();
                        onChange(checkbox.checked);
                    });
                    var span = document.createElement('span');
                    span.textContent = text;
                    label.appendChild(checkbox);
                    label.appendChild(span);
                    return label;
                }

                function renderList() {
                    var categoryId = categorySelect.value;

                    // Drop selections that don't belong to the chosen category.
                    Array.prototype.forEach.call(subCategorySelect.options, function (option) {
                        if (option.selected && option.dataset.category !== categoryId) {
                            option.selected = false;
                        }
                    });

                    msList.innerHTML = '';
                    msTrigger.disabled = !categoryId;
                    if (!categoryId) closeDropdown();

                    var options = visibleOptions();
                    if (categoryId && options.length === 0) {
                        var empty = document.createElement('div');
                        empty.className = 'admin-ms-empty';
                        empty.textContent = 'No sub categories found';
                        msList.appendChild(empty);
                    } else if (options.length) {
                        msList.appendChild(makeOption('Select all', 'admin-ms-option-all', false, function (checked) {
                            options.forEach(function (option) { option.selected = checked; });
                            msList.querySelectorAll('.admin-ms-option-item input').forEach(function (cb) { cb.checked = checked; });
                            syncTriggerText();
                            syncSelectAll();
                            notifyChange();
                        }));

                        options.forEach(function (option) {
                            msList.appendChild(makeOption(option.text, 'admin-ms-option-item', option.selected, function (checked) {
                                option.selected = checked;
                                syncTriggerText();
                                syncSelectAll();
                                notifyChange();
                            }));
                        });
                    }

                    syncTriggerText();
                    syncSelectAll();
                }

                msTrigger.addEventListener('click', function () {
                    if (msTrigger.disabled) return;
                    var open = msDropdown.hidden;
                    msWrap.classList.toggle('is-open', open);
                    msDropdown.hidden = !open;
                    msTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
                document.addEventListener('click', function (event) {
                    if (!msWrap.contains(event.target)) closeDropdown();
                });
                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') closeDropdown();
                });

                categorySelect.addEventListener('change', function () {
                    renderList();
                    notifyChange();
                });
                renderList();
                notifyHydrated();
            }

            if (!countrySelect || !stateSelect || !citySelect) {
                return;
            }

            function fetchJSON(url, callback) {
                fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (response) { return response.json(); })
                    .then(callback)
                    .catch(function () { callback([]); });
            }

            function selectedDataId(select) {
                var option = select.options[select.selectedIndex];
                return option ? option.getAttribute('data-id') : '';
            }

            function fillSelect(select, items, placeholder, selectedName) {
                select.innerHTML = '<option value="">' + placeholder + '</option>';
                var matched = false;

                (items || []).forEach(function (item) {
                    var option = document.createElement('option');
                    option.value = item.name;
                    option.textContent = item.name;
                    if (item.id) {
                        option.setAttribute('data-id', item.id);
                    }
                    if (selectedName && item.name === selectedName) {
                        option.selected = true;
                        matched = true;
                    }
                    select.appendChild(option);
                });

                select.disabled = false;
                if (selectedName && !matched) {
                    select.value = '';
                }
            }

            function resetSelect(select, placeholder) {
                select.innerHTML = '<option value="">' + placeholder + '</option>';
                select.disabled = true;
            }

            function loadStates(countryId, selectedState, selectedCity) {
                resetSelect(stateSelect, 'Select state');
                resetSelect(citySelect, 'Select city');
                if (!countryId) {
                    notifyHydrated();
                    return;
                }

                fetchJSON(apiBase + '/states/' + countryId, function (states) {
                    fillSelect(stateSelect, states, 'Select state', selectedState || '');
                    var stateId = selectedDataId(stateSelect);
                    if (stateId) {
                        loadCities(stateId, selectedCity);
                    } else {
                        notifyHydrated();
                    }
                });
            }

            function loadCities(stateId, selectedCity) {
                resetSelect(citySelect, 'Select city');
                if (!stateId) {
                    notifyHydrated();
                    return;
                }

                fetchJSON(apiBase + '/cities/' + stateId, function (cities) {
                    fillSelect(citySelect, cities, 'Select city', selectedCity || '');
                    notifyHydrated();
                });
            }

            countrySelect.addEventListener('change', function () {
                loadStates(selectedDataId(countrySelect), '', '');
            });

            stateSelect.addEventListener('change', function () {
                loadCities(selectedDataId(stateSelect), '');
            });

            fetchJSON(apiBase + '/countries', function (countries) {
                fillSelect(countrySelect, countries, 'Select country', countrySelect.getAttribute('data-selected') || '');
                var countryId = selectedDataId(countrySelect);
                if (countryId) {
                    loadStates(
                        countryId,
                        stateSelect.getAttribute('data-selected') || '',
                        citySelect.getAttribute('data-selected') || ''
                    );
                } else {
                    notifyHydrated();
                }
            });
        })();
    </script>
@endpush
