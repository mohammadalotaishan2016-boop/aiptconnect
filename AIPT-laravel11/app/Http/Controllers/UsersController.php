<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Events\ActiveUserEvent;
use Illuminate\Support\Str;

use App\Models\Message;
use Auth;
use Pusher\Pusher;

use Spatie\Permission\Models\Role;
use Illuminate\Validation\ValidationException;

//use Notification;
use Illuminate\Support\Facades\Notification;
use App\Notifications\ActiveUserNotification;

class UsersController extends Controller
{

    
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:user-edit', ['only' => ['active', 'unactive']]);

        $this->middleware('auth');
        $this->middleware('permission:user-list|user-create|user-edit|user-delete', ['only' => ['index','show']]);
        $this->middleware('permission:user-create', ['only' => ['create','store']]);
        $this->middleware('permission:user-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:user-delete', ['only' => ['destroy']]);

    }

    public function index()
    {
        try {
        
            $userschunk =  User::join('departments', 'users.department_id', '=', 'departments.id')
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->select('users.id','users.username','users.status','users.manger_id','departments.department_name','roles.name')->get();
            return view('users.index', compact('userschunk'));
        }catch (\Exception $e) { 
             Log::error('An error occurred: ' . $e->getMessage());
           return redirect()->back()->withErrors(['msg' => 'An error occurred']);
       //  return toastr()->error('An error occurred');            
        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {   $users = DB::select("SELECT users.id , users.name 
        FROM users where users.status = 1 ;");
        $departments =  DB::select("SELECT departments.id , departments.department_name 
        FROM departments ;");
        return view('users.add', compact('users','departments'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
       
             $request->validate([
             'fname'=>   'required',
             'lname'=>   'required',
             'image' => 'required|image|mimes:jpg,png,jpeg|max:2048',
             'email' => 'required|email|unique:users,email',
             'gender' => 'required|in:male,female',
             'departments'=> 'required|exists:departments,id',
             'manger'=> 'required|exists:users,id',
           ]);
           $department = (int)$request->departments;
           $username = uniqid().'_'.'AIPT_'.strtoupper($request->fname) . strtoupper($request->lname).$department;
           if (Role::query()->where('name', $username)->where('guard_name', 'web')->exists()) {
               throw ValidationException::withMessages([
                   'fname' => 'A role named '.$username.' already exists, so this user was not created.',
               ]);
           }
           $profileImage = uniqid().date('YmdHis') . "." . Str::slug($username) . '.'. $request->file('image')->extension();

           try {
               $user = DB::transaction(function () use ($request, $department, $username, $profileImage) {
                   $role = Role::create([
                       'name' => $username,
                       'guard_name' => 'web',
                   ]);

                   $userId = DB::table('users')->insertGetId([
                       'name'=>   $request->fname . '  ' . $request->lname,
                       'username' => $username,
                       'gender' => $request->gender,
                       'email' => $request->fname.'_'.$request->lname.'@aipt.com',
                       'password' => Hash::make('password'),
                       'department_id'=> (int)$department,
                       'manger_id'=> (int)$request->manger,
                       'role_id'=> (int)$role->id,
                       'img_path'=> $profileImage,
                       'status'=>0,
                       'login_status'=>0,
                   ]);

                   DB::table('model_has_roles')->insert([
                       'role_id' => $role->id,
                       'model_type' => User::class,
                       'model_id' => $userId,
                   ]);

                   return $userId;
               });
           } catch (\Illuminate\Database\QueryException $e) {
               if (($e->errorInfo[0] ?? null) !== '23000') {
                   throw $e;
               }
               throw ValidationException::withMessages([
                   'fname' => 'This user was not created because that personal role name is already taken.',
               ]);
           }

            if ($user) {
              $request->image->move('public/images', $profileImage);
              $notifiedUser =  User::where('department_id', '=', 8)
              ->get();
              Notification::send($notifiedUser,new ActiveUserNotification($user));
            }
             return redirect()->route('users.index')->with('success','User created successfully Verifiy it ');
           
    }   

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $user = User::find($id);
        $roles = Role::all();
        $users = User::where('status',1)->get();
        $departments =  DB::select("SELECT departments.id , departments.department_name FROM departments ;");
      //  dd($user);
        return view('users.show' , compact('users','departments','user','roles'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response               
     */
    public function edit( $id) 
    {
        $user = User::find($id);
        $roles = Role::all();
        $users = User::where('status',1)->get();
        $departments =  DB::select("SELECT departments.id , departments.department_name FROM departments ;");
           return view('users.edit' , compact('users','departments','user','roles'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name'=>   'required',
            'username'=>   'required',
            'image' => 'image|mimes:jpg,png,jpeg|max:2048',
            'gender' => 'required|in:male,female',
            'departments'=> 'required|exists:departments,id',
            'manger'=> 'exists:users,id',
        ]);

        $existing = DB::table('users')->where('id', $id)->whereNull('deleted_at')->first();
        if (! $existing) {
            abort(404);
        }

        $newUsername = (string) $request->username;
        $personalRole = Role::query()
            ->where('name', $existing->username)
            ->where('guard_name', 'web')
            ->first();

        if ($newUsername !== $existing->username) {
            $conflict = Role::query()
                ->where('name', $newUsername)
                ->where('guard_name', 'web')
                ->when($personalRole, fn ($query) => $query->where('id', '!=', $personalRole->id))
                ->exists();

            if ($conflict) {
                return redirect()->back()->withInput()->withErrors([
                    'username' => 'Another role already uses this username. The username and role name were not changed.',
                ]);
            }
        }

        $profileImage = $existing->img_path;
        if ($request->file('image')) {
            $profileImage = uniqid().date('YmdHis') . "." . Str::slug($existing->username) . '.'. $request->file('image')->extension();
            $request->image->move('public/images', $profileImage);
        }

        DB::transaction(function () use ($request, $id, $existing, $newUsername, $personalRole, $profileImage) {
            DB::table('users')->where('id', $id)->update([
                'name'=>   $request->name ,
                'username' =>  $newUsername ,
                'gender' => $request->gender,
                'email' => $request->email,
                'department_id'=> $request->departments,
                'manger_id'=> $request->manger,
                'role_id'=> $existing->role_id,
                'img_path'=> $profileImage,
                'status'=>$request->status,
            ]);

            if ($personalRole && $newUsername !== $existing->username) {
                $personalRole->name = $newUsername;
                $personalRole->save();
            }
        });

        return redirect()->route('users.index')->with('success','User updated successfully ');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
       // dd($id);
       DB::table('users')->where('id', $id)->delete();
       DB::table('model_has_roles')->where('model_id',$id)->delete();
       DB::table('model_has_permissions')->where('model_id',$id)->delete();
        return redirect()->route('users.index')->with('success','User deleted successfully Verifiy it ');

    }

    public function restoreUser($id)
    {
    //$post = Post::withTrashed()->find($id);
    //$post->restore(); // This restores the soft-deleted post
    //return redirect()->route('users.index')->with('success','User created successfully Verifiy it ');

    }

    public function deletePostForever($id)
    {
        $user = User::find($id);
        $user->forceDelete(); // This permanently deletes the post for ever!

        // Additional logic...
    }

    public function active($id)
    {
        DB::table('users')
        ->where('id', $id)
        ->update([
            'status' => 1,
        ]);
        return redirect()->route('users.index')->with('success','User activated successfully ');
        
        // $getId = DB::table('notifications')->where('data->userId',$id)->get();
        
        // if (count($getId)==0) {
        //     DB::table('users')
        //     ->where('id', $id)
        //     ->update([
        //         'status' => 1,
        //     ]);
        //   //  return redirect()->route('users.index')->with('success','User activated successfully ');
        // } else {

        // }
          
    }

    public function unactive($id)
    {
        DB::table('users')
        ->where('id', $id)
        ->update([
            'status' => 0,
        ]);
        return redirect()->route('users.index')->with('success','User unactivated successfully ');
    }

    public function notification() {     
        $notifications = DB::select("SELECT users.id, users.fname, users.lname, users.email, COUNT(is_read) AS unread FROM users LEFT JOIN messages ON users.id = messages.from AND messages.is_read = 0 WHERE users.id = ".Auth::id()." GROUP BY users.id, users.fname, users.lname, users.email"); 
        return view('layouts.navbar', compact('notifications', $notifications));
    }
    function mark_read($id) {
            $notificationId = $id;

            $userUnreadNotification = auth()->user()->unreadNotifications()->where('id', $notificationId)->first();
            if ($userUnreadNotification) {
                $userUnreadNotification->markAsRead();
                \Illuminate\Support\Facades\Cache::forget('nav.unread_count.'.auth()->id());
            }
            return redirect()->back()->with('success', 'notification marked as read');
    }

    /**
     * Unread Laravel database notifications count (for navbar polling).
     *
     * Cached briefly per-user to keep the polling endpoint cheap when many tabs
     * across the company hit it every poll interval.
     */
    public function unreadNotificationsCount()
    {
        $count = (int) \Illuminate\Support\Facades\Cache::remember(
            'nav.unread_count.'.auth()->id(),
            5,
            fn () => auth()->user()->unreadNotifications()->count()
        );

        return response()->json(['count' => $count]);
    }
}
                                                                                                                                                              