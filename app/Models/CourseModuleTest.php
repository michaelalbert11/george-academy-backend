<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseModuleTest extends Model
{
    use HasFactory;
    protected $table = 'courses__modules_tests';
    protected $fillable = ['module_test_token', 'questions', 'option_A', 'option_B', 'option_C', 'option_D', 'answer'];
}
