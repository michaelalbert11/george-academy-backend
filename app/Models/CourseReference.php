<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseReference extends Model
{
    use HasFactory;
    protected $table = 'courses__references';
    protected $fillable = ['course_token', 'reference_title', 'reference_link', 'active'];
}
