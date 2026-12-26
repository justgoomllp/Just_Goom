@extends('admin.layouts.app')

@section('title', 'Contact Messages')
@section('page-title', 'Contact Messages')
@section('page-subtitle', 'Messages sent from the Contact page of the website.')

@section('content')
    <div class="row">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <form class="admin-listing-filters" id="contactMessagesFilters">
                        <div class="row align-items-end">
                            <div class="col-md-4">
                                <label for="filter_q">Search</label>
                                <input type="text" name="q" id="filter_q" class="form-control" maxlength="100" placeholder="Name, email, mobile or message" autocomplete="off">
                            </div>
                            <div class="col-md-3">
                                <label for="filter_subject">Subject</label>
                                <select name="subject" id="filter_subject" class="form-control">
                                    <option value="">All subjects</option>
                                    @foreach ($subjects as $subject)
                                        <option value="{{ $subject }}">{{ $subject }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @include('admin.partials.listing-filter-actions', ['col' => 'col-12 col-md-auto'])
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table id="contactMessagesTable" class="table admin-datatable" style="width:100%">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Date (IST)</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Mobile</th>
                                    <th>Subject</th>
                                    <th>Message</th>
                                    <th>Email Alert</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="contactMessageModal" tabindex="-1" role="dialog" aria-labelledby="contactMessageTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="contactMessageTitle" data-field="subject"></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" style="overflow-wrap: anywhere;">
                    <p class="mb-1"><strong data-field="name"></strong></p>
                    <p class="mb-1" data-field="email"></p>
                    <p class="mb-1">Mobile: <span data-field="phone"></span></p>
                    <p class="text-muted mb-3"><span data-field="date"></span> IST</p>
                    <p class="mb-0" data-field="message" style="white-space: pre-wrap;"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Close</button>
                    <a href="#" class="btn btn-primary" id="contactMessageReply">Reply by email</a>
                </div>
            </div>
        </div>
    </div>
@endsection

@include('admin.partials.datatable-assets')

@push('scripts')
    <script>
        (function ($) {
            var table = initAdminDataTable('#contactMessagesTable', {
                url: @json(route('admin.contact-messages.datatable')),
                filters: '#contactMessagesFilters',
                columns: [
                    { data: 'DT_RowIndex', orderable: false, searchable: false, width: '50px' },
                    { data: 'date' },
                    { data: 'name' },
                    { data: 'email' },
                    { data: 'phone', orderable: false },
                    { data: 'subject' },
                    { data: 'message', orderable: false },
                    { data: 'emailed', orderable: false, searchable: false },
                    { data: 'action', orderable: false, searchable: false }
                ]
            });

            $('#contactMessagesTable').on('click', '.js-view-message', function () {
                var message = table.row($(this).closest('tr')).data().full;

                $('#contactMessageModal [data-field]').each(function () {
                    $(this).text(message[this.getAttribute('data-field')]);
                });
                $('#contactMessageReply').attr('href', 'mailto:' + encodeURIComponent(message.email).replace('%40', '@') + '?subject=' + encodeURIComponent('Re: ' + message.subject));
                $('#contactMessageModal').modal('show');
            });
        })(jQuery);
    </script>
@endpush
