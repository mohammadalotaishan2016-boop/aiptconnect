<?php

namespace Modules\ClientPortal\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Modules\ClientPortal\Entities\PortalActivityLog;
use Modules\ClientPortal\Support\WorldLanguages;

class ProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:client');
    }

    /**
     * Show profile page
     */
    public function index()
    {
        $client = Auth::guard('client')->user();
        
        // Log activity
        PortalActivityLog::logActivity($client->id, 'view_profile', 'Viewed profile');

        return view('clientportal::profile.index', ['client' => $client]);
    }

    /**
     * Update profile
     */
    public function update(Request $request)
    {
        $client = Auth::guard('client')->user();

        $firstTime = ! $client->hasPoaProfile();

        $validator = Validator::make($request->all(), [
            'company_name' => 'nullable|string|max:255',
            'contact_person' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'applicant_name' => 'required|string|max:500',
            'applicant_address' => 'required|string|max:2000',
            'representative_name' => 'required|string|max:255',
            'representative_title' => 'required|string|max:255',
            'country' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'language' => ['nullable', 'string', Rule::in(array_keys(WorldLanguages::all()))],
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $client->update($request->only([
            'company_name',
            'contact_person',
            'phone',
            'address',
            'applicant_name',
            'applicant_address',
            'representative_name',
            'representative_title',
            'country',
            'city',
            'language',
        ]));

        if ($request->filled('language')) {
            $request->session()->put('client_locale', $request->input('language'));
        }

        PortalActivityLog::logActivity($client->id, 'update_profile', 'Updated profile information');

        if ($firstTime) {
            return redirect()
                ->route('client.dashboard')
                ->with('success', __('clientportal::portal.profile_saved_first'));
        }

        return redirect()->back()->with('success', __('clientportal::portal.profile_updated'));
    }

    /**
     * Update company logo
     */
    public function updateLogo(Request $request)
    {
        $client = Auth::guard('client')->user();

        $validator = Validator::make($request->all(), [
            'logo' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator);
        }

        if ($request->hasFile('logo')) {
            // Delete old logo if exists
            if ($client->company_logo && \Storage::disk('public')->exists($client->company_logo)) {
                \Storage::disk('public')->delete($client->company_logo);
            }

            $path = $request->file('logo')->store('client_portal/logos', 'public');
            $client->company_logo = $path;
            $client->save();

            // Log activity
            PortalActivityLog::logActivity($client->id, 'update_logo', 'Updated company logo');

            return redirect()->back()->with('success', __('clientportal::portal.logo_updated'));
        }

        return redirect()->back()->with('error', __('clientportal::portal.logo_failed'));
    }

    /**
     * Change password
     */
    public function changePassword(Request $request)
    {
        $client = Auth::guard('client')->user();

        $validator = Validator::make($request->all(), [
            'current_password' => 'required',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator);
        }

        // Verify current password
        if (!Hash::check($request->current_password, $client->password)) {
            return redirect()->back()
                ->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $client->password = Hash::make($request->new_password);
        $client->save();

        // Log activity
        PortalActivityLog::logActivity($client->id, 'change_password', 'Changed password');

        return redirect()->back()->with('success', __('clientportal::portal.password_changed'));
    }
}

