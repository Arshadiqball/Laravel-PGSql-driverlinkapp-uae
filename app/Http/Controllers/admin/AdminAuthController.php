<?php

namespace App\Http\Controllers\admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Helpers\EncryptionHelper;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends Controller
{
    public function showLoginForm()
    {
        return view('admin.pages.login');
    }


    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $encryptedEmail = EncryptionHelper::encrypt(strtolower($request->email));

        $user = User::where('email', $encryptedEmail)->first();

        if ($user && Hash::check($request->password, $user->password)) {
            if ($user->active && ($user->role_id == 1 || $user->role_id == 5)) {

                $roleName = optional($user->role)->name ?? 'Unknown';

                session([
                    'admin_logged_in' => true,
                    'admin_user_id' => $user->id,
                    'admin_name' => $user->name,
                    'admin_role_id' => $user->role_id,
                    'admin_role' => $roleName,
                ]);

                return redirect()->route('admin.dashboard');
            }

            return back()->with('error', 'Access denied. This user is not active or not an admin.');
        }

        return back()->with('error', 'Invalid email or password.');
    }

    public function logout()
    {
        session()->forget('admin_logged_in');
        return redirect()->route('admin.login')->with('success', 'Logged out successfully.');
    }
}
