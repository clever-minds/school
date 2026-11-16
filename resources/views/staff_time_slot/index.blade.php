@extends('layouts.master')

@section('title')
    {{ __('Staff Time Slots') }}
@endsection

@section('content')
    <div class="content-wrapper">
        <div class="page-header">
            <h3 class="page-title">
                {{ __('Manage Staff Time Slots') }}
            </h3>
        </div>
        <div class="row">
            @can('staff-time-slot-create')
            <div class="col-12 col-sm-12 col-md-5 grid-margin">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">
                            {{ __('Create New Staff Time Slot') }}
                        </h4>
                        <form class="pt-3 create-form" id="create-form" action="{{ route('staff-time-slot.store') }}" method="POST" novalidate="novalidate">
                            @csrf
                            <div class="form-group">
                                <label for="name">{{ __('Slot / Category Name') }} <span class="text-danger">*</span></label>
                                <input name="name" id="name" type="text" placeholder="e.g. Pre-Primary Teachers" class="form-control" required/>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label for="start_time">{{ __('Start Time') }} <span class="text-danger">*</span></label>
                                    <input name="start_time" id="start_time" type="time" class="form-control" required/>
                                </div>
                                <div class="form-group col-sm-6">
                                    <label for="end_time">{{ __('End Time (Mon-Thu)') }} <span class="text-danger">*</span></label>
                                    <input name="end_time" id="end_time" type="time" class="form-control" required/>
                                </div>
                            </div>
                            <div class="row">
                                <div class="form-group col-sm-6">
                                    <label for="grace_time_minutes">{{ __('Grace Period (Mins)') }}</label>
                                    <input name="grace_time_minutes" id="grace_time_minutes" type="number" min="0" value="10" placeholder="10" class="form-control"/>
                                    <small class="text-muted">Allowed minutes before Late mark</small>
                                </div>
                                <div class="form-group col-sm-6">
                                    <label for="friday_end_time">{{ __('Friday End Time') }}</label>
                                    <input name="friday_end_time" id="friday_end_time" type="time" value="13:00" class="form-control"/>
                                    <small class="text-muted">Early dispersal on Friday</small>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="status">{{ __('Status') }}</label>
                                <select name="status" id="status" class="form-control">
                                    <option value="1">{{ __('Active') }}</option>
                                    <option value="0">{{ __('Inactive') }}</option>
                                </select>
                            </div>
                            <button class="btn btn-theme float-right ml-3" id="create-btn" type="submit">{{ __('Submit') }}</button>
                            <input class="btn btn-secondary float-right" type="reset" value="{{ __('Reset') }}">
                        </form>
                    </div>
                </div>
            </div>
            @endcan

            <div class="col-12 col-sm-12 {{ Auth::user()->can('staff-time-slot-create') ? 'col-md-7' : 'col-md-12' }} grid-margin">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">
                            {{ __('Staff Time Slots List') }}
                        </h4>
                        <div class="col-12 text-right">
                            <b><a href="#" class="table-list-type active mr-2" data-id="0">{{ __('All') }}</a></b> | 
                            <a href="#" class="ml-2 table-list-type" data-id="1">{{ __('Trashed') }}</a>
                        </div>
                        <table aria-describedby="mydesc" class='table' id='table_list'
                               data-toggle="table" data-url="{{ route('staff-time-slot.show', [1]) }}" data-click-to-select="true" data-side-pagination="server"
                               data-pagination="true" data-page-list="[5, 10, 20, 50, 100]" data-search="true"
                               data-toolbar="#toolbar" data-show-columns="true" data-show-refresh="true"
                               data-trim-on-search="false" data-mobile-responsive="true" data-sort-name="id"
                               data-sort-order="desc" data-maintain-selected="true" data-query-params="timeSlotQueryParams"
                               data-escape="false">
                            <thead>
                            <tr>
                                <th scope="col" data-field="id" data-sortable="true" data-visible="false">{{ __('id') }}</th>
                                <th scope="col" data-field="no" data-sortable="false">{{ __('no.') }}</th>
                                <th scope="col" data-field="name" data-sortable="true">{{ __('Name') }}</th>
                                <th scope="col" data-field="start_time_formatted" data-sortable="false">{{ __('Start Time') }}</th>
                                <th scope="col" data-field="end_time_formatted" data-sortable="false">{{ __('End Time') }}</th>
                                <th scope="col" data-field="friday_end_time_formatted" data-sortable="false">{{ __('Friday Dispersal') }}</th>
                                <th scope="col" data-field="total_hours_display" data-sortable="false">{{ __('Working Hours') }}</th>
                                <th scope="col" data-field="status_badge" data-sortable="false">{{ __('Status') }}</th>
                                <th scope="col" data-field="operate" data-sortable="false" data-events="timeSlotEvents">{{ __('Action') }}</th>
                            </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>

            @can('staff-time-slot-edit')
            <!-- Edit Modal -->
            <div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editModalLabel">{{ __('Edit Staff Time Slot') }}</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <form class="pt-3 edit-form" id="edit-form" action="" method="POST" novalidate="novalidate">
                            @csrf
                            <input type="hidden" name="edit_id" id="edit_id" value=""/>
                            <div class="modal-body">
                                <div class="form-group">
                                    <label for="edit_name">{{ __('Slot / Category Name') }} <span class="text-danger">*</span></label>
                                    <input name="name" id="edit_name" type="text" class="form-control" required/>
                                </div>
                                <div class="row">
                                    <div class="form-group col-sm-6">
                                        <label for="edit_start_time">{{ __('Start Time') }} <span class="text-danger">*</span></label>
                                        <input name="start_time" id="edit_start_time" type="time" class="form-control" required/>
                                    </div>
                                    <div class="form-group col-sm-6">
                                        <label for="edit_end_time">{{ __('End Time (Mon-Thu)') }} <span class="text-danger">*</span></label>
                                        <input name="end_time" id="edit_end_time" type="time" class="form-control" required/>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="form-group col-sm-6">
                                        <label for="edit_grace_time_minutes">{{ __('Grace Period (Mins)') }}</label>
                                        <input name="grace_time_minutes" id="edit_grace_time_minutes" type="number" min="0" class="form-control"/>
                                    </div>
                                    <div class="form-group col-sm-6">
                                        <label for="edit_friday_end_time">{{ __('Friday End Time') }}</label>
                                        <input name="friday_end_time" id="edit_friday_end_time" type="time" class="form-control"/>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="edit_status">{{ __('Status') }}</label>
                                    <select name="status" id="edit_status" class="form-control">
                                        <option value="1">{{ __('Active') }}</option>
                                        <option value="0">{{ __('Inactive') }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('Close') }}</button>
                                <button type="submit" class="btn btn-theme">{{ __('Save Changes') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @endcan
        </div>
    </div>
@endsection

@section('js')
<script>
    function timeSlotQueryParams(p) {
        return {
            limit: p.limit,
            sort: p.sort,
            order: p.order,
            offset: p.offset,
            search: p.search,
            show_deleted: $('.table-list-type.active').data('id')
        };
    }

    window.timeSlotEvents = {
        'click .edit-data': function (e, value, row, index) {
            $('#edit_id').val(row.id);
            $('#edit_name').val(row.name);
            $('#edit_start_time').val(row.start_time);
            $('#edit_end_time').val(row.end_time);
            $('#edit_grace_time_minutes').val(row.grace_time_minutes || 10);
            $('#edit_friday_end_time').val(row.friday_end_time || '13:00:00');
            $('#edit_status').val(row.status);
            $('#edit-form').attr('action', "{{ url('staff-time-slot') }}/" + row.id);
        }
    };
</script>
@endsection
