<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseObjectiveAndOutcome extends Model
{
    use HasFactory;
    protected $table = 'courses__objectives_outcomes';
    protected $fillable = ['course_token', 'objectives_title', 'objectives', 'outcomes_title', 'outcomes', 'active'];
}
