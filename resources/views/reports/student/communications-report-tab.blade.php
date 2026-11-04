<!-- Student Communications Report Tab -->
<div class="container-fluid px-0">
    {{-- Summary KPI Cards --}}
    @php
        $totalComms = isset($communications) ? $communications->count() : 0;
        $absentAlertsCount = isset($communications) ? $communications->where('category', 'Absent Alert')->count() : 0;
        $notifsCount = isset($communications) ? $communications->whereIn('channel', ['Notification', 'Class Notification'])->where('category', '!=', 'Absent Alert')->count() : 0;
        $chatCount = isset($communications) ? $communications->where('channel', 'Chat Message')->count() : 0;
        $announcementsCount = isset($communications) ? $communications->where('channel', 'Announcement')->count() : 0;
        $diaryCount = isset($communications) ? $communications->where('channel', 'Diary')->count() : 0;
    @endphp

    <div class="row mb-4">
        <div class="col-md-2 col-sm-4 col-6 mb-3">
            <div class="card stat-card bg-theme-light border-0 shadow-sm text-center p-3">
                <i class="fa fa-envelope-open-o fa-2x text-theme mb-2"></i>
                <h3 class="mb-0 font-weight-bold text-dark">{{ $totalComms }}</h3>
                <small class="text-muted text-uppercase font-weight-bold">{{ __('Total Sent') }}</small>
            </div>
        </div>
        <div class="col-md-2 col-sm-4 col-6 mb-3">
            <div class="card stat-card bg-danger-light border-0 shadow-sm text-center p-3">
                <i class="fa fa-user-times fa-2x text-danger mb-2"></i>
                <h3 class="mb-0 font-weight-bold text-danger">{{ $absentAlertsCount }}</h3>
                <small class="text-muted text-uppercase font-weight-bold">{{ __('Absent Alerts') }}</small>
            </div>
        </div>
        <div class="col-md-2 col-sm-4 col-6 mb-3">
            <div class="card stat-card bg-primary-light border-0 shadow-sm text-center p-3">
                <i class="fa fa-bell-o fa-2x text-primary mb-2"></i>
                <h3 class="mb-0 font-weight-bold text-primary">{{ $notifsCount }}</h3>
                <small class="text-muted text-uppercase font-weight-bold">{{ __('Notifications') }}</small>
            </div>
        </div>
        <div class="col-md-2 col-sm-4 col-6 mb-3">
            <div class="card stat-card bg-success-light border-0 shadow-sm text-center p-3">
                <i class="fa fa-comments-o fa-2x text-success mb-2"></i>
                <h3 class="mb-0 font-weight-bold text-success">{{ $chatCount }}</h3>
                <small class="text-muted text-uppercase font-weight-bold">{{ __('Chat Messages') }}</small>
            </div>
        </div>
        <div class="col-md-2 col-sm-4 col-6 mb-3">
            <div class="card stat-card bg-info-light border-0 shadow-sm text-center p-3">
                <i class="fa fa-newspaper-o fa-2x text-info mb-2"></i>
                <h3 class="mb-0 font-weight-bold text-info">{{ $announcementsCount }}</h3>
                <small class="text-muted text-uppercase font-weight-bold">{{ __('Announcements') }}</small>
            </div>
        </div>
        <div class="col-md-2 col-sm-4 col-6 mb-3">
            <div class="card stat-card bg-warning-light border-0 shadow-sm text-center p-3">
                <i class="fa fa-pencil-square-o fa-2x text-warning mb-2"></i>
                <h3 class="mb-0 font-weight-bold text-warning">{{ $diaryCount }}</h3>
                <small class="text-muted text-uppercase font-weight-bold">{{ __('Diary Notes') }}</small>
            </div>
        </div>
    </div>

    {{-- Main Communications Card --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-gradient-light d-flex justify-content-between align-items-center flex-wrap py-3">
            <div>
                <h5 class="card-title mb-0 text-theme font-weight-bold">
                    <i class="fa fa-paper-plane mr-1"></i> {{ __('Messages, Notices & Notifications Sent from School') }}
                </h5>
                <small class="text-muted">{{ __('Complete log of all communications dispatched to this student and guardian') }}</small>
            </div>
            <div class="mt-2 mt-sm-0">
                <input type="text" id="commSearchInput" class="form-control form-control-sm" placeholder="{{ __('Search messages, titles, dates...') }}" style="width: 250px;">
            </div>
        </div>

        {{-- Filter Buttons --}}
        <div class="px-3 pt-3 pb-2 border-bottom bg-light d-flex flex-wrap align-items-center">
            <span class="mr-2 font-weight-bold text-muted"><i class="fa fa-filter mr-1"></i>{{ __('Filter By') }}:</span>
            <button type="button" class="btn btn-sm btn-theme comm-filter-btn mr-1 mb-1 active" data-filter="all">
                {{ __('All') }} <span class="badge badge-light ml-1">{{ $totalComms }}</span>
            </button>
            <button type="button" class="btn btn-sm btn-outline-danger comm-filter-btn mr-1 mb-1" data-filter="absent">
                <i class="fa fa-user-times mr-1"></i>{{ __('Absent Alerts') }} <span class="badge badge-danger ml-1">{{ $absentAlertsCount }}</span>
            </button>
            <button type="button" class="btn btn-sm btn-outline-primary comm-filter-btn mr-1 mb-1" data-filter="notification">
                <i class="fa fa-bell mr-1"></i>{{ __('Push Notifications') }} <span class="badge badge-primary ml-1">{{ $notifsCount }}</span>
            </button>
            <button type="button" class="btn btn-sm btn-outline-success comm-filter-btn mr-1 mb-1" data-filter="message">
                <i class="fa fa-comments mr-1"></i>{{ __('Chat Messages') }} <span class="badge badge-success ml-1">{{ $chatCount }}</span>
            </button>
            <button type="button" class="btn btn-sm btn-outline-info comm-filter-btn mr-1 mb-1" data-filter="announcement">
                <i class="fa fa-newspaper-o mr-1"></i>{{ __('Announcements') }} <span class="badge badge-info ml-1">{{ $announcementsCount }}</span>
            </button>
            <button type="button" class="btn btn-sm btn-outline-warning comm-filter-btn mr-1 mb-1 text-dark" data-filter="diary">
                <i class="fa fa-pencil mr-1"></i>{{ __('Diary Notes') }} <span class="badge badge-warning text-dark ml-1">{{ $diaryCount }}</span>
            </button>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped mb-0" id="commsTable">
                    <thead class="thead-light">
                        <tr>
                            <th style="width: 45px;">#</th>
                            <th style="width: 140px;">{{ __('Date & Time') }}</th>
                            <th style="width: 130px;">{{ __('Type') }}</th>
                            <th style="width: 200px;">{{ __('Title / Subject') }}</th>
                            <th>{{ __('Message / Content') }}</th>
                            <th style="width: 150px;">{{ __('Sent To') }}</th>
                            <th style="width: 130px;">{{ __('Sent By') }}</th>
                            <th style="width: 90px;">{{ __('Status') }}</th>
                            <th style="width: 80px;" class="text-center">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if(isset($communications) && $communications->count() > 0)
                            @foreach($communications as $index => $comm)
                                @php
                                    $sentAtCarbon = null;
                                    try {
                                        $sentAtCarbon = \Carbon\Carbon::parse($comm['sent_at']);
                                    } catch (\Throwable $e) {}
                                    $formattedDate = $sentAtCarbon ? $sentAtCarbon->format('d M Y, h:i A') : ($comm['sent_at'] ?? '-');
                                @endphp
                                <tr class="comm-row" data-type="{{ $comm['type'] }}" data-search="{{ strtolower(($comm['title'] ?? '') . ' ' . ($comm['message'] ?? '') . ' ' . ($comm['sent_by'] ?? '') . ' ' . ($comm['sent_to'] ?? '') . ' ' . $formattedDate) }}">
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <span class="font-weight-medium text-dark">{{ $formattedDate }}</span>
                                    </td>
                                    <td>
                                        <span class="badge badge-{{ $comm['badge_class'] }} px-2 py-1">
                                            <i class="fa {{ $comm['icon'] }} mr-1"></i> {{ $comm['category'] }}
                                        </span>
                                    </td>
                                    <td>
                                        <strong class="text-dark">{{ $comm['title'] }}</strong>
                                    </td>
                                    <td>
                                        <div class="comm-message-snippet text-muted">
                                            {{ \Illuminate\Support\Str::limit(strip_tags($comm['message']), 85) }}
                                        </div>
                                    </td>
                                    <td>
                                        <small class="font-weight-medium text-dark">{{ $comm['sent_to'] }}</small>
                                    </td>
                                    <td>
                                        <small class="text-muted"><i class="fa fa-user-circle-o mr-1"></i>{{ $comm['sent_by'] }}</small>
                                    </td>
                                    <td>
                                        <span class="badge badge-pill badge-{{ $comm['status_badge'] ?? 'secondary' }}">
                                            {{ $comm['status'] ?? 'Sent' }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-xs btn-outline-info view-comm-btn" 
                                            data-title="{{ htmlspecialchars($comm['title'], ENT_QUOTES) }}"
                                            data-category="{{ htmlspecialchars($comm['category'], ENT_QUOTES) }}"
                                            data-badge="{{ $comm['badge_class'] }}"
                                            data-icon="{{ $comm['icon'] }}"
                                            data-date="{{ $formattedDate }}"
                                            data-to="{{ htmlspecialchars($comm['sent_to'], ENT_QUOTES) }}"
                                            data-by="{{ htmlspecialchars($comm['sent_by'], ENT_QUOTES) }}"
                                            data-status="{{ $comm['status'] ?? 'Sent' }}"
                                            data-status-badge="{{ $comm['status_badge'] ?? 'secondary' }}"
                                            data-message="{{ htmlspecialchars($comm['message'] ?? '', ENT_QUOTES) }}"
                                            data-image="{{ $comm['image'] ?? '' }}">
                                            <i class="fa fa-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr id="noCommsRow">
                                <td colspan="9" class="text-center text-muted py-5">
                                    <i class="fa fa-envelope-open-o fa-3x text-muted mb-3 d-block"></i>
                                    <h5>{{ __('No communications recorded yet') }}</h5>
                                    <p class="mb-0 text-muted">{{ __('Notifications, absent alerts, announcements and chat messages will appear here once sent from the school side.') }}</p>
                                </td>
                            </tr>
                        @endif
                        <tr id="noSearchResultRow" style="display: none;">
                            <td colspan="9" class="text-center text-muted py-4">
                                <i class="fa fa-search fa-2x text-muted mb-2 d-block"></i>
                                <h6>{{ __('No matching communications found') }}</h6>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Detail Modal --}}
<div class="modal fade" id="commDetailModal" tabindex="-1" role="dialog" aria-labelledby="commDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content shadow">
            <div class="modal-header bg-gradient-light">
                <h5 class="modal-title font-weight-bold text-theme" id="commDetailModalLabel">
                    <i id="modalIcon" class="fa fa-envelope mr-1"></i> <span id="modalCategory">Communication Details</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap">
                    <h5 id="modalTitle" class="mb-1 text-dark font-weight-bold"></h5>
                    <span id="modalStatusBadge" class="badge badge-pill badge-primary"></span>
                </div>
                <div class="row mb-3 bg-light p-3 rounded mx-0">
                    <div class="col-md-4 mb-2 mb-md-0">
                        <small class="text-muted d-block font-weight-bold">{{ __('DATE & TIME') }}</small>
                        <span id="modalDate" class="text-dark font-weight-medium"></span>
                    </div>
                    <div class="col-md-4 mb-2 mb-md-0">
                        <small class="text-muted d-block font-weight-bold">{{ __('SENT BY') }}</small>
                        <span id="modalBy" class="text-dark font-weight-medium"></span>
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted d-block font-weight-bold">{{ __('SENT TO') }}</small>
                        <span id="modalTo" class="text-dark font-weight-medium"></span>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="font-weight-bold text-muted text-uppercase">{{ __('Message Content') }}</label>
                    <div id="modalMessage" class="p-3 bg-light rounded border" style="white-space: pre-wrap; font-size: 0.95rem; line-height: 1.6;"></div>
                </div>
                <div id="modalAttachmentSection" class="mt-3" style="display: none;">
                    <label class="font-weight-bold text-muted text-uppercase">{{ __('Attachment') }}</label>
                    <div class="p-2 border rounded text-center">
                        <img id="modalAttachmentImg" src="" alt="Attachment" class="img-fluid rounded" style="max-height: 320px; object-fit: contain;">
                        <div class="mt-2">
                            <a id="modalAttachmentLink" href="" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="fa fa-external-link mr-1"></i> {{ __('View Full Attachment') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof $ === 'undefined') return;

        // Filter button click
        $('.comm-filter-btn').on('click', function () {
            $('.comm-filter-btn').removeClass('active btn-theme').addClass('btn-outline-secondary');
            $(this).removeClass('btn-outline-secondary btn-outline-danger btn-outline-primary btn-outline-success btn-outline-info btn-outline-warning')
                   .addClass('active btn-theme');

            const filter = $(this).data('filter');
            applyFilters();
        });

        // Search input keyup
        $('#commSearchInput').on('keyup', function () {
            applyFilters();
        });

        function applyFilters() {
            const activeFilter = $('.comm-filter-btn.active').data('filter') || 'all';
            const query = ($('#commSearchInput').val() || '').toLowerCase().trim();
            let visibleCount = 0;

            $('.comm-row').each(function () {
                const rowType = $(this).data('type');
                const rowSearch = $(this).data('search');

                let matchFilter = (activeFilter === 'all') || (rowType === activeFilter);
                let matchQuery = !query || rowSearch.indexOf(query) !== -1;

                if (matchFilter && matchQuery) {
                    $(this).show();
                    visibleCount++;
                } else {
                    $(this).hide();
                }
            });

            if (visibleCount === 0 && $('.comm-row').length > 0) {
                $('#noSearchResultRow').show();
            } else {
                $('#noSearchResultRow').hide();
            }
        }

        // View detail modal click
        $(document).on('click', '.view-comm-btn', function () {
            const title = $(this).data('title');
            const category = $(this).data('category');
            const badge = $(this).data('badge');
            const icon = $(this).data('icon');
            const date = $(this).data('date');
            const to = $(this).data('to');
            const by = $(this).data('by');
            const status = $(this).data('status');
            const statusBadge = $(this).data('status-badge');
            const message = $(this).data('message');
            const image = $(this).data('image');

            $('#modalCategory').text(category);
            $('#modalIcon').attr('class', 'fa ' + icon + ' mr-1');
            $('#modalTitle').text(title);
            $('#modalDate').text(date);
            $('#modalTo').text(to);
            $('#modalBy').text(by);
            $('#modalStatusBadge').text(status)
                .attr('class', 'badge badge-pill badge-' + statusBadge);
            $('#modalMessage').text(message);

            if (image && image.trim() !== '') {
                $('#modalAttachmentImg').attr('src', image);
                $('#modalAttachmentLink').attr('href', image);
                $('#modalAttachmentSection').show();
            } else {
                $('#modalAttachmentSection').hide();
            }

            $('#commDetailModal').modal('show');
        });
    });
</script>

<style>
    .stat-card {
        border-radius: 10px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 4px 14px rgba(0,0,0,0.12) !important;
    }
    .bg-theme-light {
        background-color: rgba(94, 114, 228, 0.1);
    }
    .comm-filter-btn {
        border-radius: 20px;
        padding: 4px 12px;
        font-size: 0.8rem;
    }
    .comm-filter-btn.active {
        box-shadow: 0 2px 6px rgba(0,0,0,0.15);
    }
    .comm-message-snippet {
        font-size: 0.875rem;
        line-height: 1.4;
    }
    #commsTable td {
        vertical-align: middle;
        padding: 8px 10px;
    }
    #commsTable th {
        font-size: 0.82rem;
        padding: 10px;
    }
</style>

