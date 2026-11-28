@extends('poa::layouts.master')
@section('title', $batch->reference)
@section('content')
<div class="poa-hero d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h2 class="mb-1">{{ $batch->applicant_name }}</h2>
        <p class="mb-0 opacity-75">{{ $batch->reference }} · choose what to print</p>
    </div>
    <a href="{{ route('poa.batches.create') }}" class="btn btn-light rounded-pill">New set</a>
</div>

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
<div class="alert alert-warning">{{ session('error') }}</div>
@endif

<form method="GET" action="{{ route('poa.batches.print', $batch->id) }}" id="printForm">
    <div class="poa-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:42px"><input type="checkbox" id="selectAll" title="Select all ready"></th>
                        <th>Country</th>
                        <th>POA type</th>
                        <th>Result</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($batch->items as $item)
                    <tr>
                        <td>
                            @if($item->document)
                            <input type="checkbox" class="doc-check" name="document_ids[]" value="{{ $item->document_id }}">
                            @endif
                        </td>
                        <td>{{ $item->country->country_name ?? '—' }}</td>
                        <td>
                            {{ $item->type->name_en ?? '—' }}
                            @if($item->type)<div class="small text-muted">{{ $item->type->name_ar }}</div>@endif
                        </td>
                        <td>
                            @if($item->document)
                                <a href="{{ route('poa.documents.show', $item->document->reference) }}">{{ $item->document->reference }}</a>
                                <span class="badge bg-success ms-1">Ready</span>
                            @else
                                <span class="text-warning">This country could not be prepared.</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mt-3">
        <button type="submit" class="btn btn-poa rounded-pill"><i class="bi bi-printer"></i> Print selected</button>
        <a href="{{ route('poa.batches.print', [$batch->id, 'all' => 1]) }}" class="btn btn-outline-secondary rounded-pill">Print all</a>
    </div>
</form>
@endsection
@section('scripts')
<script>
$(function () {
    $('#selectAll').on('change', function () {
        $('.doc-check').prop('checked', this.checked);
    });
    $('#printForm').on('submit', function (event) {
        if (!$('.doc-check:checked').length) {
            event.preventDefault();
            Swal.fire({ icon: 'info', title: 'Select a document', text: 'Tick the countries you want to print, or use Print all.' });
        }
    });
});
</script>
@endsection
