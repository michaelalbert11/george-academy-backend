<?php

namespace App\Http\Controllers;

use App\Mail\InstitutionLoginotp;
use App\Models\Institution;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Traits\HttpResponses;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PDO;

class InstitutionAuthController extends Controller
{
    use HttpResponses;
    public function login(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'email' => 'required|exists:courses__institutions,email_id',
            'password' => 'required',
        ], [
            'email.required' => 'Email id is required',
            'email.exists' => 'Email id does not exists',
        ]);
        if ($validate->fails()) {
            $errors = $validate->errors();
            if ($errors->has('username')) {
                return $this->error('', $errors->first('email'), 422);
            }
            if ($errors->has('password')) {
                return $this->error('', 'Password is required', 422);
            }
        } else {
            $institution = Institution::select('id', 'institution_token', 'email_id', 'password')
                ->where('email_id', '=', $request->email)
                ->where('active', '=', '1')
                ->first();
            if (!$institution || !Hash::check($request->password, $institution->password)) {
                return $this->error('', 'Invalid Username or Password', 422);
            } else {
                $obj['token'] = $institution->createToken('institutiontoken')->plainTextToken;
                $obj['institution_token'] = $institution->institution_token;
                return $this->success($obj, 'Logged in successfully', 200);
            }
        }
    }

    public function logout()
    {
        // $deleted = auth()->user()->tokens->each(function ($token, $key) {
        // $token->delete($token->id);
        $deleted = auth()->user()->currentAccessToken()->delete();
        // });
        if ($deleted) {
            return $this->success('', 'Logged out Successfully', 200);
        } else {
            return $this->error('', 'Token not found', 422);
        }
    }

    public function forgotPassword(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'email' => 'required',
        ]);
        if ($validate->fails()) {
            $error = $validate->errors();
            if ($error->has('email')) {
                return $this->error('', 'Email is required', 200);
            }
        } else {
            $updateInstitution = Institution::where('email_id', '=', $request->email)
                ->where('active', '=', '1')
                ->first();
            if (!$updateInstitution) {
                return $this->error('', 'The email id does not exist', 200);
            }
            $otp = rand(100000, 999999);
            $mail_data = [
                'otp' => $otp,
            ];
            Mail::to($request->email)->send(new InstitutionLoginotp($mail_data));
            Institution::where('email_id', '=', $request->email)
                ->where('active', '=', '1')
                ->update([
                    'otp' => $otp,
                ]);
            return $this->success('', 'OTP sent successfully', 200);
        }
    }

    public function verifyOTP(Request $request)
    {
        if (Institution::where('email_id', '=', $request->email)
            ->where('otp', '=', $request->otp)
            ->where('active', '=', '1')
            ->exists()
        ) {
            return $this->success('', 'OTP Verified Successfully', 200);
        } else {
            return $this->error('', 'Invalid OTP', 422);
        }
    }
    public function newPassword(Request $request)
    {
        $updatePassword = Institution::where('email_id', '=', $request->email)
            ->where('active', '=', '1')
            ->first();
        if (!$updatePassword) {
            return $this->error('', 'The email id does not exist', 200);
        }
        Institution::where('email_id', '=', $request->email)
            ->where('active', '=', '1')
            ->update([
                'password' => Hash::make($request->new_password),
            ]);
        return $this->success('', 'Password Updated Successfully', 200);
    }
}
