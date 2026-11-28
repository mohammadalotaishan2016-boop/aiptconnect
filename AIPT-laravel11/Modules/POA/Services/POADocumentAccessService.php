<?php

namespace Modules\POA\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Modules\POA\Entities\POADocument;

class POADocumentAccessService
{
    public function scopeForUser(Builder $query, ?User $user = null): Builder
    {
        $user = $user ?? auth()->user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->can('poa-document-list-all') || $user->can('poa-document-view-all')) {
            return $query;
        }

        return $query->where('created_by', $user->id);
    }

    public function findByReference(string $reference, array $with = []): POADocument
    {
        return POADocument::with($with)
            ->where('reference', $reference)
            ->firstOrFail();
    }

    public function findAccessibleByReference(string $reference, array $with = [], ?User $user = null): POADocument
    {
        $user = $user ?? auth()->user();
        $document = $this->findByReference($reference, $with);

        if (! $user || ! Gate::forUser($user)->allows('view', $document)) {
            abort(403, 'You are not allowed to access this POA document.');
        }

        return $document;
    }
}
