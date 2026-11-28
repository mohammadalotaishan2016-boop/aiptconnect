<?php

namespace Modules\TaskOps\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class TaskOpsEmployeeDirectoryController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:taskops-responsibility-manage', ['only' => ['index']]);
    }

    private function requireManage(): void
    {
        $u = Auth::user();
        abort_unless($u, 403);
        abort_unless(method_exists($u, 'canTransaction') ? $u->canTransaction('taskops-responsibility-manage') : $u->can('taskops-responsibility-manage'), 403);
    }

    public function index(Request $request)
    {
        $this->requireManage();

        $q = trim((string) $request->get('q', ''));

        $users = User::query()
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

        return view('taskops::employees.index', [
            'users' => $users,
            'q' => $q,
        ]);
    }
}

