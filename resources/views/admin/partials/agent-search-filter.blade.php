{{-- Turns #filter_agent_id inside the form $formId into a type-to-search agent box. --}}
@push('styles')
<link rel="stylesheet" href="{{ asset('assets/vendors/select2/select2.min.css') }}">
<style>
    /* Agent filter (Select2): reset the theme's padding and match the other filter boxes. */
    #{{ $formId }} .select2-container .select2-selection--single {
        height: 38px;
        padding: 0;
        border: 1px solid #e9ebec;
        border-radius: 4px;
    }
    #{{ $formId }} .select2-container .select2-selection--single .select2-selection__rendered {
        position: relative;
        padding: 0 2rem 0 0.8rem;
        line-height: 36px;
        font-size: 13px;
        color: #212529;
    }
    #{{ $formId }} .select2-container .select2-selection--single .select2-selection__rendered:has(.select2-selection__clear) {
        padding-right: 3.1rem;
    }
    #{{ $formId }} .select2-container .select2-selection--single .select2-selection__clear {
        position: absolute;
        top: 0;
        right: 2rem;
        float: none;
        font-size: 1rem;
        color: #6c757d;
    }
    #{{ $formId }} .select2-container .select2-selection--single .select2-selection__placeholder {
        color: #212529;
    }
    #{{ $formId }} .select2-container .select2-selection--single .select2-selection__arrow {
        top: 0;
        right: 8px;
        height: 36px;
    }
    #{{ $formId }} .select2-container .select2-selection--single .select2-selection__arrow b {
        width: 6px;
        height: 6px;
        margin: -5px 0 0 -3px;
        border: solid #6c757d;
        border-width: 0 1px 1px 0;
        transform: rotate(45deg);
    }
    #{{ $formId }} .select2-container--open .select2-selection--single .select2-selection__arrow b {
        margin-top: -1px;
        transform: rotate(225deg);
    }
    #{{ $formId }} .select2-dropdown {
        border: 1px solid #e9ebec;
        font-size: 13px;
        box-shadow: 0 6px 18px rgba(33, 37, 41, 0.12);
    }
    #{{ $formId }} .select2-search--dropdown {
        padding: 8px;
    }
    #{{ $formId }} .select2-search--dropdown .select2-search__field {
        height: 34px;
        padding: 0 10px;
        border: 1px solid #ced4da;
        border-radius: 4px;
        font-size: 13px;
        outline: 0;
    }
    #{{ $formId }} .select2-results__option {
        padding: 8px 12px;
        font-size: 13px;
    }
    #{{ $formId }} .select2-results__message {
        color: #6c757d;
    }
</style>
@endpush

@push('vendor-scripts')
    <script src="{{ asset('assets/vendors/select2/select2.min.js') }}"></script>
@endpush

@push('scripts')
    <script>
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
                var input = document.querySelector('#{{ $formId }} .select2-search__field');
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

            document.getElementById('{{ $formId }}').addEventListener('reset', function () {
                window.setTimeout(function () {
                    $agent.trigger('change.select2');
                }, 0);
            });
        })(jQuery);
    </script>
@endpush
