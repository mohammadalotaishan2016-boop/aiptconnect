{{-- Actions partial for applications table --}}
<div class="btn-group" role="group">
    {{-- View Button --}}
    {{-- <a href="{{ route('patent.applications.show', $item->id) }}" 
       class="btn btn-sm btn-info" 
       title="{{ __('View Application') }}">
        <i class="fas fa-eye"></i>
    </a> --}}

    {{-- Edit Button --}}
    <a href="{{ route('patent.applications.edit', $item->id) }}" 
       class="btn btn-sm btn-warning" 
       title="{{ __('Edit Application') }}">
        <i class="fas fa-edit"></i>
    </a>

    {{-- Country Details Button (if sub-applications exist) --}}
    @if($subApplications && $subApplications->count() > 0)
        <div class="btn-group" role="group">
            <button type="button" 
                    class="btn btn-sm btn-secondary dropdown-toggle" 
                    data-bs-toggle="dropdown" 
                    title="{{ __('Country Details') }}">
                <i class="fas fa-globe"></i>
            </button>
            <ul class="dropdown-menu">
                @foreach($subApplications as $subApp)
                    <li>
                        <a href="{{ route('patent.applications.country-details.edit', $subApp->sub_id) }}" 
                           class="dropdown-item">
                            <i class="fas fa-flag"></i> {{ $subApp->country_name }}
                            @if($subApp->filing_no)
                                <small class="text-muted">({{ $subApp->filing_no }})</small>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Delete Button --}}
    <button type="button" 
            class="btn btn-sm btn-danger" 
            onclick="deleteApplication({{ $item->id }})"
            title="{{ __('Delete Application') }}">
        <i class="fas fa-trash"></i>
    </button>
</div>

{{-- Delete Confirmation Modal --}}
<div class="modal fade" id="deleteModal{{ $item->id }}" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('Confirm Delete') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this application?</p>
                <strong>{{ $item->aipt_ref }}</strong>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                <form method="POST" action="{{ route('patent.applications.destroy', $item->id) }}" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">{{ __('Delete') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function deleteApplication(id) {
    const modal = new bootstrap.Modal(document.getElementById('deleteModal' + id));
    modal.show();
}
</script>
