@extends('patent::layouts.master')

@section('title', __('Staff Work Report - Patents'))

@section('content')
<div class="container mt-4">
    <h3 class="mb-4 fw-bold text-center text-primary">📊 Staff Work Report - Patents</h3>

    <!-- Live Search Input -->
    <div class="mb-3">
        <input type="text" id="staffSearch" class="form-control" placeholder="Search staff by name...">
    </div>

    <!-- Filter Today + PDF Export -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="filterToday" {{ $filterToday ? 'checked' : '' }}>
            <label class="form-check-label fw-semibold" for="filterToday">{{ __('Today only') }}</label>
        </div>

        <a href="{{ route('patent.staff.work.pdf') }}" target="_blank" class="btn btn-success shadow-sm">
            <i class="bi bi-file-earmark-pdf-fill"></i> {{ __('Export PDF') }}
        </a>
    </div>

    <!-- Staff Cards -->
    <div class="row g-3" id="staffCards">
        @forelse($staffStats as $staff)
            @php
                // جمع التذاكر + country_details
                $totalAdds = $staff->total_adds + $staff->cdt_total_adds;
                $totalUpdates = $staff->total_updates + $staff->cdt_total_updates;
                $addsToday = $staff->adds_today + $staff->cdt_adds_today;
                $updatesToday = $staff->updates_today + $staff->cdt_updates_today;
                $addsWeek = $staff->adds_week + $staff->cdt_adds_week;
                $updatesWeek = $staff->updates_week + $staff->cdt_updates_week;
                $addsMonth = $staff->adds_month + $staff->cdt_adds_month;
                $updatesMonth = $staff->updates_month + $staff->cdt_updates_month;
            @endphp

            <div class="col-sm-6 col-md-4 staff-card" data-name="{{ strtolower($staff->user_name) }}" data-today="{{ $addsToday + $updatesToday }}">
                <div class="card shadow-sm border-0 rounded-4 h-100 hover-shadow">
                    <div class="card-body d-flex flex-column justify-content-between">
                        <h5 class="fw-bold text-primary mb-3 text-center">{{ $staff->user_name }}</h5>

                        <div class="mb-3 text-center">
                            <p class="mb-1"><strong>Total Tickets:</strong> <span class="badge bg-info">{{ $staff->total_tickets }}</span></p>
                            <p class="mb-1"><strong>Total Adds:</strong> <span class="badge bg-success">{{ $totalAdds }}</span></p>
                            <p class="mb-0"><strong>Total Updates:</strong> <span class="badge bg-warning text-dark">{{ $totalUpdates }}</span></p>
                        </div>

                        <hr>

                        <div class="text-center">
                            <h6 class="text-secondary mb-1">{{ __('Today') }}</h6>
                            <p class="mb-1"><span class="badge bg-success">{{ $addsToday }} Adds</span> | <span class="badge bg-warning text-dark">{{ $updatesToday }} Updates</span></p>

                            <h6 class="text-secondary mb-1">{{ __('Week') }}</h6>
                            <p class="mb-1"><span class="badge bg-success">{{ $addsWeek }} Adds</span> | <span class="badge bg-warning text-dark">{{ $updatesWeek }} Updates</span></p>

                            <h6 class="text-secondary mb-1">{{ __('Month') }}</h6>
                            <p class="mb-0"><span class="badge bg-success">{{ $addsMonth }} Adds</span> | <span class="badge bg-warning text-dark">{{ $updatesMonth }} Updates</span></p>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center">
                <div class="alert alert-info shadow-sm">
                    <i class="bi bi-info-circle-fill"></i> No staff activity available.
                </div>
            </div>
        @endforelse
    </div>
</div>

<style>
.hover-shadow:hover {
    transform: translateY(-3px);
    transition: all 0.3s ease;
    box-shadow: 0 10px 20px rgba(0,0,0,0.15) !important;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('staffSearch');
    const todayCheckbox = document.getElementById('filterToday');
    const cards = document.querySelectorAll('.staff-card');

    function filterCards() {
        const searchText = searchInput.value.toLowerCase();
        const filterToday = todayCheckbox.checked;

        cards.forEach(card => {
            const name = card.getAttribute('data-name');
            const todayCount = parseInt(card.getAttribute('data-today'));

            let show = true;

            if (filterToday && todayCount === 0) {
                show = false;
            }

            if (!name.includes(searchText)) {
                show = false;
            }

            card.style.display = show ? '' : 'none';
        });
    }

    searchInput.addEventListener('keyup', filterCards);
    todayCheckbox.addEventListener('change', filterCards);
});
</script>
@endsection
