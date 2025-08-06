<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseModule extends Model
{
    use HasFactory;
    protected $table = 'courses__modules';
    protected $fillable = ['course_token', 'unit_token', 'module_token', 'module_name', 'module_description', 'module_url', 'video_url', 'video_duration', 'notes_description', 'notes_url', 'test_url', 'module_attachment'];
}
