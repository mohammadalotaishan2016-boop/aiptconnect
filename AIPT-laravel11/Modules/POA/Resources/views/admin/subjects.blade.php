@extends('poa::layouts.master')
@section('title', 'Subject Matters')
@section('content')
<div class="poa-hero"><h2 class="mb-0"><i class="bi bi-tags"></i> Subject Matters</h2></div>
<div class="poa-card p-0"><table class="table mb-0"><thead><tr><th>Code</th><th>English</th><th>Arabic</th><th>Actions</th><th></th></tr></thead>
<tbody>@foreach($subjects as $s)
<tr>
    <td><code>{{ $s->code }}</code></td>
    <td>{{ $s->label_en }}</td>
    <td>{{ $s->label_ar }}</td>
    <td><span class="badge bg-info">{{ $s->actions_count }} linked</span></td>
    <td>@canany(['poa-subject-edit', 'poa-admin-manage'])<a href="{{ route('poa.admin.subjects.edit', $s->id) }}" class="btn btn-sm btn-outline-primary rounded-pill">Edit links</a>@endcanany</td>
</tr>
@endforeach</tbody></table>
<div class="p-3">{{ $subjects->links() }}</div></div>
@endsection
