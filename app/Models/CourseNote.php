<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseNote extends Model
{
    use HasFactory;

    protected $table = 'courses__notes';

    protected $fillable = ['course_token', 'course_notes_url', 'active'];
}
