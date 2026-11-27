@extends('layouts.master')

@section('title')
    {{ __('Morning Routine Protocol & Inspection Checklist') }}
@endsection

@section('content')
    <div class="content-wrapper">
        <div class="page-header">
            <h3 class="page-title">
                <i class="fa fa-clipboard-check text-primary mr-2"></i> {{ __('Morning Routine Protocol & Inspection Checklist — Duty In-Charge') }}
            </h3>
            <nav aria-label="breadcrumb">
                @can('morning-routine-checklist-create')
                    <a href="{{ route('morning-routine-checklist.create') }}" class="btn btn-theme btn-sm">
                        <i class="fa fa-plus"></i> {{ __('New Day Log (Duty In-Charge)') }}
                    </a>
                @endcan
            </nav>
        </div>

        <div class="row">
            {{-- Filter Row --}}
            <div class="col-12 grid-margin">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">{{ __('Filter Day Logs') }}</h4>
                        <div class="row">
                            <div class="col-md-3">
                                <label for="filter_date">{{ __('Date') }}</label>
                                <input type="date" id="filter_date" class="form-control" />
                            </div>
                            <div class="col-md-3">
                                <label for="filter_duty_in_charge">{{ __('Duty In-Charge') }}</label>
                                <select id="filter_duty_in_charge" class="form-control">
                                    <option value="">{{ __('All Staff') }}</option>
                                    @foreach($staffUsers ?? [] as $user)
                                        <option value="{{ $user->id }}">{{ $user->full_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="filter_status">{{ __('Status') }}</label>
                                <select id="filter_status" class="form-control">
                                    <option value="">{{ __('All Statuses') }}</option>
                                    <option value="submitted">{{ __('Submitted / Pending Review') }}</option>
                                    <option value="approved">{{ __('Approved') }}</option>
                                    <option value="rejected">{{ __('Rejected') }}</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="button" class="btn btn-theme btn-block" id="apply_filters">
                                    <i class="fa fa-filter"></i> {{ __('Apply Filters') }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Table List --}}
            <div class="col-12 grid-margin">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">{{ __('Morning Routine Inspection Day Logs') }}</h4>
                        <div class="row">
                            <div class="col-12">
                                <table aria-describedby="mydesc" class="table table-striped" id="table_list"
                                       data-toggle="table"
                                       data-url="{{ route('morning-routine-checklist.index') }}"
                                       data-click-to-select="true"
                                       data-side-pagination="server"
                                       data-pagination="true"
                                       data-page-list="[5, 10, 20, 50, 100, 200]"
                                       data-search="true"
                                       data-toolbar="#toolbar"
                                       data-show-columns="true"
                                       data-show-refresh="true"
                                       data-fixed-columns="true"
                                       data-fixed-number="2"
                                       data-fixed-right-number="1"
                                       data-trim-on-search="false"
                                       data-mobile-responsive="true"
                                       data-sort-name="date"
                                       data-sort-order="desc"
                                       data-query-params="morningRoutineQueryParams">
                                    <thead>
                                    <tr>
                                        <th scope="col" data-field="no">{{ __('#') }}</th>
                                        <th scope="col" data-field="date_formatted" data-sortable="true">{{ __('Date') }}</th>
                                        <th scope="col" data-field="day" data-sortable="true">{{ __('Day') }}</th>
                                        <th scope="col" data-field="duty_in_charge_name">{{ __('Duty In-Charge (7:00 AM)') }}</th>
                                        <th scope="col" data-field="shift_start_formatted">{{ __('Shift Start') }}</th>
                                        <th scope="col" data-field="status_badge">{{ __('Status') }}</th>
                                        <th scope="col" data-field="reviewer_name">{{ __('Reviewed By (Principal)') }}</th>
                                        <th scope="col" data-field="reviewed_at_formatted">{{ __('Reviewed At') }}</th>
                                        <th scope="col" data-field="operate" data-escape="false">{{ __('Action') }}</th>
                                    </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        function morningRoutineQueryParams(p) {
            return {
                limit: p.limit,
                sort: p.sort,
                order: p.order,
                offset: p.offset,
                search: p.search,
                date: $('#filter_date').val(),
                duty_in_charge_id: $('#filter_duty_in_charge').val(),
                status: $('#filter_status').val(),
            };
        }

        $('#apply_filters').on('click', function () {
            $('#table_list').bootstrapTable('refresh');
        });
    </script>
@endsection
