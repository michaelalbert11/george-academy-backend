<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseUnit extends Model
{
    use HasFactory;

    protected $table = 'courses__units';
    protected $fillable = ['course_token', 'token', 'unit_name', 'unit_description', 'unit_url', 'unit_hours', 'project_name', 'active'];
}
