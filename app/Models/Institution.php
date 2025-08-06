<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Institution extends Authenticatable
{
    use HasFactory, HasApiTokens, Notifiable;
    protected $table = 'courses__institutions';
    protected $fillable = ['institution_token', 'institution_name', 'email_id', 'contact_number', 'contact_person_name', 'address_line_1', 'address_line_2', 'city', 'pincode', 'institution_logo', 'active'];
}
