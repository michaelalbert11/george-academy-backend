<?php

namespace App\Http\Controllers;

use App\Models\AdminUser;
use Illuminate\Http\Request;
use App\Traits\HttpResponses;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    use HttpResponses;

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email_id' => 'required|email:rfc|exists:admin_users,email_id',
            'password' => 'required'
        ], [
            'email_id.required' => 'The email address is required.',
            'email_id.email' => 'The email address must be in a valid format.',
            'email_id.exists' => 'The provided email address does not exist.'
        ]);
        if ($validator->fails()) {
            $errors = $validator->errors();
            if ($errors->has('email_id')) {
                return $this->error('', $errors->first('email_id'), 422);
            }
            if ($errors->has('password')) {
                return $this->error('', 'Password must be required.', 422);
            }
        } else {
            $admin = AdminUser::where('email_id', $request->email_id)
                ->where('active', '=', '1')
                ->first();
            // print_r($admin);
            if (!$admin || !Hash::check($request->password, $admin->password)) {
                return $this->error('', 'Invalid Password or Email id', 422);
            } else {
                $obj['token'] = $admin->createToken('adminusertoken')->plainTextToken;
                return $this->success($obj, 'Log in successful!', 200);
            }
        }
    }

    public function logout()
    {
        // auth()->user()->tokens()->delete();
        // $deleted = auth()->user()->tokens->each(function ($token, $key) {
        //     $token->delete();
        // });
        $deleted = auth()->user()->currentAccessToken()->delete();
        if ($deleted) {
            return $this->success('', "Logged out successfully", 200);
        } else {
            return $this->error('', 'No Token Found', 404);
        }
    }

    public function signup(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email_id' => 'required|email:rfc',
            'password' => 'required'
        ], [
            'email_id.required' => 'The email address is required.',
            'email_id.email' => 'The email address must be in a valid format.',
        ]);
        if ($validator->fails()) {
            $errors = $validator->errors();
            if ($errors->has('email_id')) {
                return $this->error('', $errors->first('email_id'), 422);
            }
            if ($errors->has('password')) {
                return $this->error('', 'Password must be required.', 422);
            }
        } else {
            AdminUser::insert([
                'email_id' => $request->email_id,
                'password' => Hash::make($request->password),
                'active' => 1,
                'created_at' => Carbon::now(),
            ]);
            return $this->success('', 'Admin account created successfully', 200);
        }
    }
}
