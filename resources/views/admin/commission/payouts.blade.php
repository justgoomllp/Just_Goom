@extends('admin.layouts.app')

@section('title', 'Commission Payouts')
@section('page-title', 'Commission Payouts')

@section('content')
    <div class="row">
        <div class="col-md-4 grid-margin stretch-card">
            <div class="card"><div class="card-body">
                <p class="text-muted mb-1">Pending approval</p>
                <h4 class="mb-0 js-summary-pending">{{ $summary['pending'] }}</h4>
            </div></div>
        </div>
        <div class="col-md-4 grid-margin stretch-card">
            <div class="card"><div class="card-body">
                <p class="text-muted mb-1">Approved — to pay</p>
                <h4 class="mb-0 js-summary-approved">{{ $summary['approved'] }}</h4>
            </div></div>
        </div>
        <div class="col-md-4 grid-margin stretch-card">
            <div class="card"><div class="card-body">
                <p class="text-muted mb-1">Paid</p>
                <h4 class="mb-0 js-summary-paid">{{ $summary['paid'] }}</h4>
            </div></div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <p class="text-muted mb-3">
                        Commission always goes to the agent assigned to the customer. Registration commission is created once, on the customer's first payment (approved). Profile commission is created once when the profile is complete and stays <strong>Pending approval</strong> until you verify the profile and approve it. Mark approved commissions as <strong>Paid</strong> after you transfer the money.
                    </p>

                    <form class="admin-listing-filters" id="payoutFilters">
                        <div class="row align-items-end">
                            <div class="col-md-3">
                                <label for="filter_payout_status">Status</label>
                                <select name="status" id="filter_payout_status" class="form-control">
                                    <option value="">All Status</option>
                                    <option value="pending">Pending approval</option>
                                    <option value="approved">Approved</option>
                                    <option value="paid">Paid</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="filter_payout_type">Type</label>
                                <select name="type" id="filter_payout_type" class="form-control">
                                    <option value="">All Types</option>
                                    <option value="registration">Registration</option>
                                    <option value="profile">Profile</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="filter_payout_agent">Agent</label>
                                <select name="agent_id" id="filter_payout_agent" class="form-control">
                                    <option value="">All Agents</option>
                                    @foreach ($agents as $agent)
                                        <option value="{{ $agent['id'] }}">{{ $agent['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @include('admin.partials.listing-filter-actions')
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table id="payoutTable" class="table admin-datatable" style="width:100%">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date</th>
                                    <th>Commission agent</th>
                                    <th>Customer</th>
                                    <th>Registered by</th>
                                    <th>Plan</th>
                                    <th>Type</th>
                                    <th>Amount</th>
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
@endsection

@include('admin.partials.datatable-assets')

@push('scripts')
    <script>
        (function () {
            var table = initAdminDataTable('#payoutTable', {
                url: @json(route('admin.commission.payouts.datatable')),
                filters: '#payoutFilters',
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false, width: '50px' },
                    { data: 'date' },
                    { data: 'agent', orderable: false },
                    { data: 'customer', orderable: false },
                    { data: 'registered_by', orderable: false },
                    { data: 'plan', orderable: false },
                    { data: 'type', orderable: false },
                    { data: 'amount' },
                    { data: 'status' },
                    { data: 'action', orderable: false, searchable: false }
                ]
            });

            var token = document.querySelector('meta[name="csrf-token"]');
            token = token ? token.getAttribute('content') : '';

            function notify(message, ok) {
                if (window.swal) {
                    swal({ title: ok ? 'Done' : 'Not saved', text: message, icon: ok ? 'success' : 'error', timer: ok ? 1600 : undefined });
                } else {
                    window.alert(message);
                }
            }

            function reloadTable() {
                if (table && table.ajax) {
                    table.ajax.reload(null, false);
                } else if (window.jQuery && jQuery.fn.dataTable) {
                    jQuery('#payoutTable').DataTable().ajax.reload(null, false);
                }
            }

            function send(url, body) {
                return fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify(body || {})
                }).then(function (res) {
                    return res.json().then(function (data) { return { ok: res.ok, data: data }; });
                }).then(function (result) {
                    var data = result.data || {};
                    var message = data.message || (result.ok ? 'Saved.' : 'Could not save.');
                    if (!result.ok && data.errors) {
                        message = Object.values(data.errors).flat().join(' ');
                    }
                    if (result.ok && data.summary) {
                        ['pending', 'approved', 'paid'].forEach(function (key) {
                            var el = document.querySelector('.js-summary-' + key);
                            if (el && data.summary[key]) el.textContent = data.summary[key];
                        });
                    }
                    notify(message, result.ok);
                    reloadTable();
                }).catch(function () {
                    notify('Could not save. Please try again.', false);
                });
            }

            document.addEventListener('click', function (event) {
                var approveBtn = event.target.closest('.js-payout-approve');
                if (approveBtn) {
                    var approve = function () { send(approveBtn.getAttribute('data-url')); };
                    if (!window.swal) {
                        if (window.confirm('Approve this profile commission?')) approve();
                        return;
                    }
                    swal({
                        title: 'Approve profile commission?',
                        text: 'Confirm you have verified this customer profile. The commission becomes ready to pay.',
                        icon: 'info',
                        buttons: ['Cancel', 'Approve']
                    }).then(function (ok) { if (ok) approve(); });
                    return;
                }

                var payBtn = event.target.closest('.js-payout-pay');
                if (payBtn) {
                    var label = payBtn.getAttribute('data-amount') + ' to ' + payBtn.getAttribute('data-agent');
                    if (!window.swal) {
                        var ref = window.prompt('Mark ' + label + ' as paid. Payment reference (optional):', '');
                        if (ref !== null) send(payBtn.getAttribute('data-url'), { reference: ref });
                        return;
                    }
                    swal({
                        title: 'Mark as paid?',
                        text: 'Mark ' + label + ' as paid. Enter a payment reference (UPI / bank transaction ID), optional.',
                        content: { element: 'input', attributes: { placeholder: 'Payment reference', maxlength: 191 } },
                        buttons: ['Cancel', 'Mark paid']
                    }).then(function (value) {
                        if (value === null || value === false) return;
                        send(payBtn.getAttribute('data-url'), { reference: value === true ? '' : value });
                    });
                }
            });
        })();
    </script>
@endpush
