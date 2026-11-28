<?php

namespace Modules\POA\Policies;

use App\Models\User;
use Modules\POA\Entities\POADocument;

class POADocumentPolicy
{
    /**
     * Any of these opens the POA menu, dashboard, and document list.
     * The list stays limited to the user's own documents unless they have list-all or view-all.
     *
     * @var array<int, string>
     */
    public const ENTRY_PERMISSIONS = [
        'poa-document-list',
        'poa-document-list-all',
        'poa-document-view',
        'poa-document-view-all',
        'poa-document-create',
        'poa-report-view',
    ];

    public function viewAny(User $user): bool
    {
        foreach (self::ENTRY_PERMISSIONS as $permission) {
            if ($user->can($permission)) {
                return true;
            }
        }

        return false;
    }

    public function view(User $user, POADocument $document): bool
    {
        if ($user->can('poa-document-view-all')) {
            return true;
        }

        return $user->can('poa-document-view')
            && (int) $document->created_by === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $user->can('poa-document-create');
    }

    public function sign(User $user, POADocument $document): bool
    {
        if ($document->isSigned() || ! $this->view($user, $document)) {
            return false;
        }

        if ($user->can('poa-document-sign')) {
            return true;
        }

        return $user->can('poa-document-create')
            && (int) $document->created_by === (int) $user->id;
    }

    public function update(User $user, POADocument $document): bool
    {
        if ($document->isSigned()) {
            return $user->can('poa-admin-manage')
                || $user->can('poa-document-view-all')
                || $user->can('poa-document-edit');
        }

        return $this->view($user, $document)
            && ($user->can('poa-document-create')
                || $user->can('poa-document-edit')
                || $user->can('poa-document-view-all'));
    }

    public function delete(User $user, POADocument $document): bool
    {
        if ($user->can('poa-admin-manage')
            || $user->can('poa-document-view-all')
            || $user->can('poa-document-list-all')
            || $user->can('poa-document-edit')) {
            return true;
        }

        return (int) $document->created_by === (int) $user->id
            && ($user->can('poa-document-create') || $user->can('poa-document-view'));
    }

    public function download(User $user, POADocument $document): bool
    {
        if ($this->view($user, $document)) {
            return true;
        }

        return $user->can('poa-document-download')
            && ((int) $document->created_by === (int) $user->id || $user->can('poa-document-view-all'));
    }

    public function viewReports(User $user): bool
    {
        return $user->can('poa-report-view')
            || $this->viewAny($user);
    }

    public function exportReports(User $user): bool
    {
        return $user->can('poa-report-export');
    }

    public function admin(User $user): bool
    {
        return $user->can('poa-admin-manage');
    }
}
