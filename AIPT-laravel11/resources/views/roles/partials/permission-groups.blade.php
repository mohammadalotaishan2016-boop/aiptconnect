@php
    use App\Support\PermissionGrouper;
    $permissionSections = PermissionGrouper::groupedSections($permissions ?? collect());
    $selectedIds = $selectedPermissionIds ?? [];
@endphp

@foreach($permissionSections as $section)
    <div class="permission-group" data-module="{{ $section['key'] }}">
        <div class="permission-group-header">
            <span>
                <i class="fas {{ $section['icon'] }} module-icon"></i>
                {{ $section['label'] }}
                <span class="permission-badge bg-info text-white">{{ $section['permissions']->count() }} permissions</span>
            </span>
            <div>
                <button type="button" class="btn btn-sm btn-primary group-toggle-btn select-group" data-module="{{ $section['key'] }}">
                    <i class="fas fa-check"></i> Select All
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary group-toggle-btn deselect-group" data-module="{{ $section['key'] }}">
                    <i class="fas fa-times"></i> Deselect All
                </button>
            </div>
        </div>

        <div class="row">
            @foreach($section['permissions'] as $perm)
                @php $page = ($permissionPages ?? [])[$perm->name] ?? null; @endphp
                <div class="{{ $page ? 'col-md-6' : 'col-md-6 col-lg-4' }}">
                    <div class="permission-item" data-permission="{{ $perm->name }}" data-page="{{ $page['path'] ?? '' }}">
                        <label>
                            @if($readOnly ?? false)
                                <input type="checkbox" disabled checked class="permission-checkbox">
                            @else
                                <input type="checkbox"
                                       name="permission[]"
                                       value="{{ $perm->id }}"
                                       class="permission-checkbox"
                                       {{ in_array($perm->id, $selectedIds) ? 'checked' : '' }}>
                            @endif
                            <span title="{{ $perm->name }}">{{ $perm->name }}</span>
                        </label>
                        @if($page)
                            <div class="permission-page">
                                <a href="{{ $page['url'] }}" target="_blank" rel="noopener">{{ $page['path'] }}</a>
                                @if($page['image'])
                                    <a href="{{ $page['url'] }}" target="_blank" rel="noopener">
                                        <img src="{{ $page['image'] }}" alt="Screenshot of {{ $page['path'] }}" class="permission-page-shot" loading="lazy" width="640" height="400">
                                    </a>
                                @endif
                            </div>
                        @elseif(isset($permissionPages))
                            <div class="permission-page text-muted">No separate screen. This permission is used inside another page.</div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endforeach
