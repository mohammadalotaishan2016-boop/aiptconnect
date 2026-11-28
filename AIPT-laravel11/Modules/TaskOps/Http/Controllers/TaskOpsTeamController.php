<?php

namespace Modules\TaskOps\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class TaskOpsTeamController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:taskops-responsibility-manage', ['only' => ['index']]);
    }

    private function hasPermission(string $permission): bool
    {
        $u = Auth::user();
        if (! $u) {
            return false;
        }

        return method_exists($u, 'canTransaction') ? $u->canTransaction($permission) : $u->can($permission);
    }

    public function index(Request $request)
    {
        $me = Auth::user();
        abort_unless($me, 403);

        $q = trim((string) $request->get('q', ''));

        $isAdmin = $this->hasPermission('taskops-responsibility-manage');
        $canEvaluate = $this->hasPermission('taskops-responsibility-evaluate');

        abort_unless($isAdmin || $canEvaluate, 403);

        $users = User::query()
            ->when(! $isAdmin, fn ($qq) => $qq->where('manger_id', $me->id))
            ->when($q !== '', function ($qq) use ($q) {
                $qq->where(function ($w) use ($q) {
                    $w->where('name', 'like', '%'.$q.'%')
                        ->orWhere('email', 'like', '%'.$q.'%')
                        ->orWhere('username', 'like', '%'.$q.'%');
                });
            })
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('taskops::team.index', [
            'users' => $users,
            'q' => $q,
            'isAdmin' => $isAdmin,
        ]);
    }
}

