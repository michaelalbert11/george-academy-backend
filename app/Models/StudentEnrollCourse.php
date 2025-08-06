<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentEnrollCourse extends Model
{
    use HasFactory;
    protected $table = 'students_enrolled_courses';
}
