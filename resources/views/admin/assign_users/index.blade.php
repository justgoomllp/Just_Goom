@extends('admin.layouts.app')

@section('title', 'Assign Agent')
@section('page-title', 'Assign Agent')
@section('page-subtitle', 'List customers and assign them to agents. Assignment locks at 80%+ profile fill.')
@section('content')
    <div class="row">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div id="assignUsersPageAlert" class="alert d-none" role="alert"></div>
                    <p class="text-muted small mb-3">Assign is available only when customer profile fill is below <strong>80%</strong>. At 80% or more, the button is disabled.</p>

                    <form class="admin-listing-filters" id="assignUsersFilters">
                        <div class="row align-items-end">
                            <div class="col-md-2">
                                <label for="filter_status">Status</label>
                                <select name="status" id="filter_status" class="form-control">
                                    <option value="">All Status</option>
                                    <option value="none">None</option>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                    <option value="2">Blocked</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="filter_assignment">Assignment</label>
                                <select name="assignment" id="filter_assignment" class="form-control">
                                    <option value="">All</option>
                                    <option value="unassigned">Unassigned</option>
                                    <option value="assigned">Assigned</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="filter_agent_id">Agent</label>
                                <select name="agent_id" id="filter_agent_id" class="form-control">
                                    <option value="">All agents</option>
                                    @foreach ($agents as $agent)
                                        <option value="{{ $agent->id }}">{{ $agent->fullName() }} ({{ $agent->referral_code }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label for="filter_category_id">Category</label>
                                <select name="category_id" id="filter_category_id" class="form-control">
                                    <option value="">All categories</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @include('admin.partials.listing-filter-actions', ['col' => 'col-12 col-md-auto'])
                        </div>
                    </form>

                    <div class="assign-users-bulk-bar" id="assignUsersBulkBar">
                        <div class="assign-users-bulk-bar__info">
                            <strong id="assignUsersSelectionCount">0</strong>
                            <span id="assignUsersSelectionHint">customers selected — assign them all to one agent</span>
                        </div>
                        <div class="assign-users-bulk-bar__actions">
                            <button type="button" class="btn btn-light btn-sm" id="clearCustomerSelectionBtn" disabled>Clear</button>
                            <button type="button" class="btn btn-info btn-sm" id="bulkAssignAgentBtn" disabled>
                                <i class="mdi mdi-account-multiple-plus"></i>
                                Assign Selected to Agent
                            </button>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="assignUsersTable" class="table admin-datatable" style="width:100%">
                            <thead>
                                <tr>
                                    <th>
                                        <input type="checkbox" id="customersSelectAll" aria-label="Select all customers on this page" title="Select all on page">
                                    </th>
                                    <th>#</th>
                                    <th>Customer Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Category</th>
                                    <th>Profile</th>
                                    <th>Assigned Agent</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="assignAgentModal" tabindex="-1" role="dialog" aria-labelledby="assignAgentTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="assignAgentTitle">Assign New Agent</h5>
                    <button type="button" class="close js-assign-modal-close" data-bs-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="assignAgentForm">
                    @csrf
                    <div class="modal-body">
                        <p class="text-muted mb-3" id="assignAgentSubtitle">Select an agent to assign.</p>
                        <div id="assignAgentAlert" class="alert d-none" role="alert"></div>
                        <div class="form-group mb-3">
                            <label for="assignAgentSearch">Search agents</label>
                            <input type="search" id="assignAgentSearch" class="form-control" placeholder="Filter by name or unique code" autocomplete="off">
                        </div>
                        <div class="table-responsive assign-agent-list-wrap">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:40px;"></th>
                                        <th>Agent Name</th>
                                        <th>Unique Code</th>
                                    </tr>
                                </thead>
                                <tbody id="assignAgentBody">
                                    <tr><td colspan="3" class="text-muted">Loading…</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light js-assign-modal-close" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="assignAgentConfirm" disabled>Confirm Assignment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('assets/vendors/select2/select2.min.css') }}">
<style>
    /* Agent filter (Select2): reset the theme's padding and match the other filter boxes. */
    #assignUsersFilters .select2-container .select2-selection--single {
        height: 38px;
        padding: 0;
        border: 1px solid #e9ebec;
        border-radius: 4px;
    }
    #assignUsersFilters .select2-container .select2-selection--single .select2-selection__rendered {
        position: relative;
        padding: 0 2rem 0 0.8rem;
        line-height: 36px;
        font-size: 13px;
        color: #212529;
    }
    #assignUsersFilters .select2-container .select2-selection--single .select2-selection__rendered:has(.select2-selection__clear) {
        padding-right: 3.1rem;
    }
    #assignUsersFilters .select2-container .select2-selection--single .select2-selection__clear {
        position: absolute;
        top: 0;
        right: 2rem;
        float: none;
        font-size: 1rem;
        color: #6c757d;
    }
    #assignUsersFilters .select2-container .select2-selection--single .select2-selection__placeholder {
        color: #212529;
    }
    #assignUsersFilters .select2-container .select2-selection--single .select2-selection__arrow {
        top: 0;
        right: 8px;
        height: 36px;
    }
    #assignUsersFilters .select2-container .select2-selection--single .select2-selection__arrow b {
        width: 6px;
        height: 6px;
        margin: -5px 0 0 -3px;
        border: solid #6c757d;
        border-width: 0 1px 1px 0;
        transform: rotate(45deg);
    }
    #assignUsersFilters .select2-container--open .select2-selection--single .select2-selection__arrow b {
        margin-top: -1px;
        transform: rotate(225deg);
    }
    #assignUsersFilters .select2-dropdown {
        border: 1px solid #e9ebec;
        font-size: 13px;
        box-shadow: 0 6px 18px rgba(33, 37, 41, 0.12);
    }
    #assignUsersFilters .select2-search--dropdown {
        padding: 8px;
    }
    #assignUsersFilters .select2-search--dropdown .select2-search__field {
        height: 34px;
        padding: 0 10px;
        border: 1px solid #ced4da;
        border-radius: 4px;
        font-size: 13px;
        outline: 0;
    }
    #assignUsersFilters .select2-results__option {
        padding: 8px 12px;
        font-size: 13px;
    }
    #assignUsersFilters .select2-results__message {
        color: #6c757d;
    }
    #assignUsersPageAlert,
    #assignAgentAlert {
        white-space: pre-line;
        overflow-wrap: anywhere;
    }
    #assignUsersTable td .assign-agent-cell {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 6px;
        line-height: 1.4;
        padding: 4px 0;
    }
    #assignUsersTable td .assign-agent-cell__name {
        display: block;
        max-width: 160px;
        overflow-wrap: break-word;
        font-weight: 500;
        color: #2c3e50;
        line-height: 1.4;
    }
    #assignUsersTable td .assign-agent-cell__code {
        display: block;
        margin-top: 0;
        font-size: 0.8125rem;
        line-height: 1.4;
        color: #6c757d;
    }
    .assign-users-bulk-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        margin: 0 0 1rem;
        padding: 0.85rem 1rem;
        border: 1px solid #d9e6f2;
        border-radius: 8px;
        background: #f4f8fc;
    }
    .assign-users-bulk-bar.is-active {
        border-color: #7eb6e0;
        background: #e8f4fc;
    }
    .assign-users-bulk-bar__info {
        color: #4b5c6b;
        font-size: 0.925rem;
    }
    .assign-users-bulk-bar__info strong {
        color: #1f6feb;
        margin-right: 0.25rem;
    }
    .assign-users-bulk-bar__actions {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    #assignAgentModal .modal-content {
        border: 0;
        border-radius: 12px;
        box-shadow: 0 16px 48px rgba(33, 37, 41, 0.18);
    }
    #assignAgentModal .assign-agent-list-wrap {
        max-height: 320px;
        overflow: auto;
        border: 1px solid #e9ecef;
        border-radius: 8px;
    }
    #assignAgentModal .assign-agent-list-wrap .table thead th {
        position: sticky;
        top: 0;
        background: #f8f9fa;
        z-index: 1;
    }
    #assignAgentModal .js-agent-row {
        cursor: pointer;
    }
    #assignAgentModal .js-agent-row.is-selected {
        background: rgba(0, 123, 255, 0.08);
    }
    #assignUsersTable .js-customer-select,
    #customersSelectAll {
        width: 16px;
        height: 16px;
        cursor: pointer;
    }
</style>
@endpush

@include('admin.partials.datatable-assets')

@push('vendor-scripts')
    <script src="{{ asset('assets/vendors/select2/select2.min.js') }}"></script>
@endpush

@push('scripts')
    <script>
        var assignUsersTable = initAdminDataTable('#assignUsersTable', {
            url: @json(route('admin.assign-users.datatable')),
            filters: '#assignUsersFilters',
            columns: [
                { data: 'select', orderable: false, searchable: false, width: '36px', className: 'text-center' },
                { data: 'DT_RowIndex', orderable: false, searchable: false, width: '50px' },
                { data: 'name' },
                { data: 'email' },
                { data: 'phone' },
                { data: 'category', orderable: false },
                { data: 'profile', orderable: false, searchable: false, width: '80px' },
                { data: 'assigned_agent', orderable: false },
                { data: 'status', orderable: false, searchable: false, width: '100px' },
                { data: 'action', orderable: false, searchable: false }
            ]
        });

        // Agent filter: searchable dropdown. Agents are listed only after typing a name or unique code.
        (function ($) {
            var $agent = $('#filter_agent_id');
            if (!$.fn.select2) {
                return;
            }

            $agent.select2({
                width: '100%',
                dropdownParent: $agent.parent(),
                placeholder: 'Search agent',
                allowClear: true,
                minimumInputLength: 1,
                language: {
                    inputTooShort: function () { return 'Type to see agents'; },
                    noResults: function () { return 'No agents found'; }
                }
            });

            $agent.on('select2:open', function () {
                var input = document.querySelector('#assignUsersFilters .select2-search__field');
                if (input) {
                    input.setAttribute('aria-label', 'Search agent');
                    input.placeholder = 'Type name or code';
                    input.focus();
                }
            });

            // Select2 only fires jQuery events; the filter form listens for native ones.
            // Deferred because on clear (x) the value is emptied only after the event.
            $agent.on('select2:select select2:unselect', function () {
                var select = this;
                window.setTimeout(function () {
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                }, 0);
            });

            document.getElementById('assignUsersFilters').addEventListener('reset', function () {
                window.setTimeout(function () {
                    $agent.trigger('change.select2');
                }, 0);
            });
        })(jQuery);

        (function () {
            var modalEl = document.getElementById('assignAgentModal');
            var form = document.getElementById('assignAgentForm');
            var body = document.getElementById('assignAgentBody');
            var title = document.getElementById('assignAgentTitle');
            var subtitle = document.getElementById('assignAgentSubtitle');
            var alertBox = document.getElementById('assignAgentAlert');
            var pageAlert = document.getElementById('assignUsersPageAlert');
            var confirmBtn = document.getElementById('assignAgentConfirm');
            var searchInput = document.getElementById('assignAgentSearch');
            var bulkBtn = document.getElementById('bulkAssignAgentBtn');
            var clearBtn = document.getElementById('clearCustomerSelectionBtn');
            var selectAll = document.getElementById('customersSelectAll');
            var selectionHint = document.getElementById('assignUsersSelectionHint');
            var selectionCount = document.getElementById('assignUsersSelectionCount');
            var bulkBar = document.getElementById('assignUsersBulkBar');
            var agentsUrl = @json(route('admin.assign-users.agents'));
            var bulkAssignUrl = @json(route('admin.assign-users.bulk-assign'));
            var tokenMeta = document.querySelector('meta[name="csrf-token"]');
            var token = tokenMeta ? tokenMeta.getAttribute('content') : '';

            var mode = 'single';
            var assignUrl = '';
            var selectedIds = {};
            var agentsCache = null;
            var selectedAgentId = null;
            var currentAgentId = 0;

            function showAlert(target, message, ok) {
                target.textContent = message;
                target.classList.remove('d-none', 'alert-success', 'alert-danger');
                target.classList.add(ok ? 'alert-success' : 'alert-danger');
            }

            function hideAlert(target) {
                target.classList.add('d-none');
                target.textContent = '';
            }

            function modalInstance() {
                if (window.bootstrap && window.bootstrap.Modal) {
                    return window.bootstrap.Modal.getOrCreateInstance(modalEl);
                }
                return null;
            }

            function showModal() {
                var instance = modalInstance();
                if (instance) {
                    instance.show();
                    return;
                }
                modalEl.classList.add('show');
                modalEl.style.display = 'block';
                modalEl.removeAttribute('aria-hidden');
                document.body.classList.add('modal-open');
            }

            function hideModal() {
                var instance = modalInstance();
                if (instance) {
                    instance.hide();
                    return;
                }
                modalEl.classList.remove('show');
                modalEl.style.display = 'none';
                modalEl.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('modal-open');
            }

            function selectedCustomerIds() {
                return Object.keys(selectedIds).map(function (id) { return parseInt(id, 10); }).filter(function (id) { return id > 0; });
            }

            function rememberCustomer(box) {
                selectedIds[String(box.value)] = {
                    email: box.getAttribute('data-email') || '',
                    assigned: box.getAttribute('data-assigned') === '1'
                };
            }

            // Same wording as AssignUserService::alreadyAssignedMessage().
            function alreadyAssignedMessage() {
                var emails = Object.keys(selectedIds).filter(function (id) {
                    return selectedIds[id].assigned;
                }).map(function (id) {
                    return selectedIds[id].email;
                });
                if (!emails.length) {
                    return '';
                }

                var lines = emails.slice(0, 10).map(function (email) {
                    return 'Agent is already assigned for this "' + email + '" email ID.';
                });
                if (emails.length > 10) {
                    lines.push('And ' + (emails.length - 10) + ' more.');
                }
                lines.push('Untick ' + (emails.length === 1 ? 'this customer' : 'these customers') + ' to continue, or use the Reassign Agent button.');

                return lines.join('\n');
            }

            // An old error no longer applies once the selection changes.
            function hidePageError() {
                if (pageAlert.classList.contains('alert-danger')) {
                    hideAlert(pageAlert);
                }
            }

            function clearSelection() {
                selectedIds = {};
                hidePageError();
                document.querySelectorAll('#assignUsersTable .js-customer-select').forEach(function (box) {
                    box.checked = false;
                });
                syncSelectionUi();
            }

            function syncSelectionUi() {
                var ids = selectedCustomerIds();
                var count = ids.length;
                bulkBtn.disabled = count === 0;
                clearBtn.disabled = count === 0;
                selectionCount.textContent = String(count);
                selectionHint.textContent = count === 0
                    ? 'customers selected — tick checkboxes, then assign them all to one agent'
                    : (count === 1
                        ? 'customer selected — assign to one agent'
                        : 'customers selected — assign them all to one agent');
                bulkBar.classList.toggle('is-active', count > 0);

                var boxes = Array.prototype.slice.call(document.querySelectorAll('#assignUsersTable .js-customer-select'));
                var selectable = boxes.filter(function (box) { return !box.disabled; });

                if (!selectable.length) {
                    selectAll.checked = false;
                    selectAll.indeterminate = false;
                    selectAll.disabled = boxes.length > 0;
                    return;
                }

                selectAll.disabled = false;

                boxes.forEach(function (box) {
                    if (box.disabled) {
                        box.checked = false;
                        return;
                    }
                    box.checked = !!selectedIds[box.value];
                });

                var checked = selectable.filter(function (box) { return box.checked; }).length;
                selectAll.checked = checked > 0 && checked === selectable.length;
                selectAll.indeterminate = checked > 0 && checked < selectable.length;
            }

            function reloadTable() {
                selectedIds = {};
                if (assignUsersTable) {
                    assignUsersTable.ajax.reload(null, false);
                }
                syncSelectionUi();
            }

            function escapeHtml(value) {
                return String(value == null ? '' : value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function renderAgents(agents, filter) {
                var q = (filter || '').trim().toLowerCase();
                var filtered = !q ? agents : agents.filter(function (agent) {
                    return String(agent.name || '').toLowerCase().indexOf(q) !== -1
                        || String(agent.referral_code || '').toLowerCase().indexOf(q) !== -1;
                });

                if (!filtered.length) {
                    body.innerHTML = '<tr><td colspan="3" class="text-muted">No agents found.</td></tr>';
                    confirmBtn.disabled = true;
                    return;
                }

                body.innerHTML = filtered.map(function (agent) {
                    var checked = selectedAgentId === agent.id ? ' checked' : '';
                    var selectedClass = selectedAgentId === agent.id ? ' is-selected' : '';
                    return '<tr class="js-agent-row' + selectedClass + '" data-agent-id="' + agent.id + '">'
                        + '<td><input type="radio" name="agent_id" class="js-agent-radio" value="' + agent.id + '"' + checked + '></td>'
                        + '<td>' + escapeHtml(agent.name) + '</td>'
                        + '<td><code>' + escapeHtml(agent.referral_code || '-') + '</code></td>'
                        + '</tr>';
                }).join('');

                confirmBtn.disabled = !selectedAgentId;
            }

            function loadAgentsThenRender() {
                body.innerHTML = '<tr><td colspan="3" class="text-muted">Loading…</td></tr>';
                confirmBtn.disabled = true;

                var paint = function (agents) {
                    if (currentAgentId && !selectedAgentId) {
                        selectedAgentId = currentAgentId;
                    }
                    renderAgents(agents, searchInput.value);
                };

                if (agentsCache) {
                    paint(agentsCache);
                    return;
                }

                fetch(agentsUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                }).then(function (res) { return res.json(); }).then(function (data) {
                    agentsCache = data.agents || [];
                    paint(agentsCache);
                }).catch(function () {
                    body.innerHTML = '<tr><td colspan="3" class="text-danger">Could not load agents.</td></tr>';
                });
            }

            function openAssignModal(options) {
                mode = options.mode || 'single';
                assignUrl = options.assignUrl || '';
                currentAgentId = options.currentAgentId || 0;
                selectedAgentId = null;
                searchInput.value = '';
                hideAlert(alertBox);

                var bulkIds = options.customerIds || selectedCustomerIds();

                if (mode === 'bulk') {
                    title.textContent = 'Assign Selected to Agent';
                    subtitle.textContent = 'Assign ' + bulkIds.length + ' selected customer'
                        + (bulkIds.length === 1 ? '' : 's') + ' to one agent.';
                    confirmBtn.textContent = 'Assign ' + bulkIds.length + ' Customer' + (bulkIds.length === 1 ? '' : 's');
                } else {
                    title.textContent = 'Assign New Agent';
                    subtitle.textContent = 'Assign agent for ' + (options.userName || 'customer') + '.';
                    confirmBtn.textContent = 'Confirm Assignment';
                }

                form.setAttribute('data-bulk-ids', JSON.stringify(bulkIds));
                showModal();
                loadAgentsThenRender();
            }

            modalEl.addEventListener('click', function (event) {
                if (event.target.closest('.js-assign-modal-close')) {
                    event.preventDefault();
                    hideModal();
                    return;
                }
                if (event.target === modalEl) {
                    hideModal();
                }
            });

            body.addEventListener('click', function (event) {
                var row = event.target.closest('.js-agent-row');
                if (!row) {
                    return;
                }
                selectedAgentId = parseInt(row.getAttribute('data-agent-id'), 10) || null;
                renderAgents(agentsCache || [], searchInput.value);
            });

            searchInput.addEventListener('input', function () {
                renderAgents(agentsCache || [], searchInput.value);
            });

            document.getElementById('assignUsersTable').addEventListener('change', function (event) {
                if (!event.target.classList.contains('js-customer-select')) {
                    return;
                }
                var id = String(event.target.value);
                hidePageError();
                if (event.target.checked) {
                    rememberCustomer(event.target);
                } else {
                    delete selectedIds[id];
                }
                syncSelectionUi();
            });

            document.getElementById('assignUsersTable').addEventListener('click', function (event) {
                var btn = event.target.closest('.js-assign-agent');
                if (!btn) {
                    return;
                }
                openAssignModal({
                    mode: 'single',
                    assignUrl: btn.getAttribute('data-assign-url'),
                    userName: btn.getAttribute('data-user-name') || 'customer',
                    currentAgentId: parseInt(btn.getAttribute('data-current-agent-id') || '0', 10) || 0
                });
            });

            selectAll.addEventListener('change', function () {
                hidePageError();
                document.querySelectorAll('#assignUsersTable .js-customer-select').forEach(function (box) {
                    if (box.disabled) {
                        box.checked = false;
                        delete selectedIds[String(box.value)];
                        return;
                    }
                    var id = String(box.value);
                    box.checked = selectAll.checked;
                    if (selectAll.checked) {
                        rememberCustomer(box);
                    } else {
                        delete selectedIds[id];
                    }
                });
                syncSelectionUi();
            });

            clearBtn.addEventListener('click', function () {
                clearSelection();
            });

            if (assignUsersTable) {
                assignUsersTable.on('draw', function () {
                    syncSelectionUi();
                });
            }

            bulkBtn.addEventListener('click', function () {
                var ids = selectedCustomerIds();
                if (!ids.length) {
                    showAlert(pageAlert, 'Select at least one customer first.', false);
                    return;
                }
                var assignedError = alreadyAssignedMessage();
                if (assignedError) {
                    showAlert(pageAlert, assignedError, false);
                    pageAlert.scrollIntoView({ block: 'center' });
                    return;
                }
                hideAlert(pageAlert);
                openAssignModal({
                    mode: 'bulk',
                    customerIds: ids
                });
            });

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                hideAlert(alertBox);

                if (!selectedAgentId) {
                    showAlert(alertBox, 'Please select an agent.', false);
                    return;
                }

                var bulkIds = [];
                try {
                    bulkIds = JSON.parse(form.getAttribute('data-bulk-ids') || '[]');
                } catch (e) {
                    bulkIds = selectedCustomerIds();
                }

                var url = mode === 'bulk' ? bulkAssignUrl : assignUrl;
                var payload = mode === 'bulk'
                    ? { agent_id: selectedAgentId, customer_ids: bulkIds }
                    : { agent_id: selectedAgentId };

                confirmBtn.disabled = true;
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify(payload)
                }).then(function (res) {
                    return res.json().then(function (data) {
                        return { ok: res.ok, data: data };
                    });
                }).then(function (result) {
                    if (result.ok) {
                        showAlert(alertBox, result.data.message || 'Assigned successfully.', true);
                        showAlert(pageAlert, result.data.message || 'Assigned successfully.', true);
                        setTimeout(function () {
                            hideModal();
                            reloadTable();
                        }, 700);
                    } else {
                        var msg = result.data.message || 'Could not assign agent.';
                        if (result.data.errors) {
                            msg = Object.values(result.data.errors).flat().join(' ');
                        }
                        showAlert(alertBox, msg, false);
                        confirmBtn.disabled = false;
                    }
                }).catch(function () {
                    showAlert(alertBox, 'Could not assign agent.', false);
                    confirmBtn.disabled = false;
                });
            });

            syncSelectionUi();
        })();
    </script>
@endpush
