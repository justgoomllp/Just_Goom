@extends('admin.layouts.app')

@section('title', 'Report Center')
@section('page-title', 'Report Center')
@section('page-subtitle', 'Check assigned customers and profile filled vs pending by agent.')
@section('page-action')
    <a href="{{ route('admin.report-center.export.pdf', request()->query()) }}" class="btn btn-outline-danger mr-2">
        <i class="mdi mdi-file-pdf"></i> Export PDF
    </a>
    <a href="{{ route('admin.report-center.export.excel', request()->query()) }}" class="btn btn-outline-success">
        <i class="mdi mdi-file-excel"></i> Export Excel
    </a>
@endsection

@section('content')
    <div class="row mb-3">
        <div class="col-md-4 grid-margin stretch-card">
            <div class="card report-stat-card">
                <div class="card-body">
                    <p class="text-muted mb-1">Total assigned</p>
                    <h3 class="mb-0" id="statTotal">{{ $summary['total'] }}</h3>
                    <small class="text-muted">{{ $periodLabel }}</small>
                </div>
            </div>
        </div>
        <div class="col-md-4 grid-margin stretch-card">
            <div class="card report-stat-card is-success">
                <div class="card-body">
                    <p class="text-muted mb-1">Profile filled</p>
                    <h3 class="mb-0" id="statFilled">{{ $summary['filled'] }}</h3>
                    <small class="text-muted">Profile ≥ 80%</small>
                </div>
            </div>
        </div>
        <div class="col-md-4 grid-margin stretch-card">
            <div class="card report-stat-card is-warning">
                <div class="card-body">
                    <p class="text-muted mb-1">Profile pending</p>
                    <h3 class="mb-0" id="statPending">{{ $summary['pending'] }}</h3>
                    <small class="text-muted">Profile below 80%</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <form id="reportCenterPageFilters" method="GET" action="{{ route('admin.report-center.index') }}" class="mb-3">
                        <div class="row align-items-end">
                            <div class="col-md-2">
                                <label for="filter_period">Period</label>
                                <select name="period" id="filter_period" class="form-control">
                                    <option value="today" @selected($period === 'today')>Today</option>
                                    <option value="yesterday" @selected($period === 'yesterday')>Yesterday</option>
                                    <option value="month" @selected($period === 'month')>This month</option>
                                    <option value="year" @selected($period === 'year')>This year</option>
                                    <option value="all" @selected($period === 'all')>All time</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="filter_agent_id">Agent</label>
                                <select name="agent_id" id="filter_agent_id" class="form-control">
                                    <option value="">All agents</option>
                                    @foreach ($agents as $agent)
                                        <option value="{{ $agent['id'] }}" @selected((string) $agentId === (string) $agent['id'])>
                                            {{ $agent['name'] }} ({{ $agent['referral_code'] }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-auto">
                                <button type="submit" class="btn btn-primary">Apply</button>
                            </div>
                        </div>
                    </form>

                    <form class="admin-listing-filters d-none" id="reportCenterFilters">
                        <input type="hidden" name="period" value="{{ $period }}">
                        <input type="hidden" name="agent_id" value="{{ $agentId ?: '' }}">
                    </form>

                    <h5 class="mt-2 mb-3">Agent-wise summary</h5>
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered mb-0">
                            <thead>
                                <tr>
                                    <th>Agent</th>
                                    <th>Unique Code</th>
                                    <th>Assigned</th>
                                    <th>Filled</th>
                                    <th>Pending</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($agentSummary as $agent)
                                    <tr>
                                        <td>{{ $agent['agent_name'] }}</td>
                                        <td><code>{{ $agent['agent_code'] }}</code></td>
                                        <td>{{ $agent['total'] }}</td>
                                        <td><span class="badge badge-success">{{ $agent['filled'] }}</span></td>
                                        <td><span class="badge badge-warning">{{ $agent['pending'] }}</span></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-muted">No assignments for this period.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <h5 class="mb-3">Customer listing</h5>
                    <div class="table-responsive">
                        <table id="reportCenterTable" class="table admin-datatable" style="width:100%">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Customer</th>
                                    <th>Email</th>
                                    <th>Agent</th>
                                    <th>Assigned At</th>
                                    <th>Profile %</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
    .report-stat-card {
        border: 1px solid #e6edf5;
        border-radius: 10px;
        box-shadow: none;
    }
    .report-stat-card.is-success {
        border-color: #b7e0c4;
        background: #f3fbf6;
    }
    .report-stat-card.is-warning {
        border-color: #f0d9a8;
        background: #fffaf0;
    }
</style>
@endpush

@include('admin.partials.datatable-assets')
@include('admin.partials.agent-search-filter', ['formId' => 'reportCenterPageFilters'])

@push('scripts')
<script>
    (function () {
        var pageFilters = document.getElementById('reportCenterPageFilters');
        var exportPdf = document.querySelector('a[href*="export/pdf"]');
        var exportExcel = document.querySelector('a[href*="export/excel"]');

        function exportQuery() {
            var params = new URLSearchParams();
            var period = pageFilters.querySelector('[name="period"]').value || 'today';
            var agentId = pageFilters.querySelector('[name="agent_id"]').value || '';
            params.set('period', period);
            if (agentId) {
                params.set('agent_id', agentId);
            }
            return params.toString();
        }

        function syncExportLinks() {
            var qs = exportQuery();
            if (exportPdf) {
                exportPdf.href = @json(route('admin.report-center.export.pdf')) + '?' + qs;
            }
            if (exportExcel) {
                exportExcel.href = @json(route('admin.report-center.export.excel')) + '?' + qs;
            }
        }

        var table = initAdminDataTable('#reportCenterTable', {
            url: @json(route('admin.report-center.datatable')),
            filters: '#reportCenterFilters',
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false, width: '50px' },
                { data: 'customer', orderable: false },
                { data: 'email', orderable: false },
                { data: 'agent', orderable: false },
                { data: 'assigned_at', orderable: false },
                { data: 'profile', orderable: false, searchable: false, width: '90px' },
                { data: 'status', orderable: false, searchable: false, width: '100px' }
            ]
        });

        if (table) {
            table.on('xhr', function () {
                var json = table.ajax.json() || {};
                if (json.summary) {
                    document.getElementById('statTotal').textContent = json.summary.total;
                    document.getElementById('statFilled').textContent = json.summary.filled;
                    document.getElementById('statPending').textContent = json.summary.pending;
                }
            });
        }

        pageFilters.addEventListener('change', syncExportLinks);
        syncExportLinks();
    })();
</script>
@endpush
