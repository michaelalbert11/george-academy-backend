<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $currentTime = Carbon::now();
        $departments = array(
            array("token" => "6C2738Y7XA8P", "department_name" => "Mech", "created_at" => $currentTime),
            array("token" => "VU7ER815Z093", "department_name" => "IT", "created_at" => $currentTime),
            array("token" => "6LHHI8J86388", "department_name" => "CSE", "created_at" => $currentTime),
            array("token" => "Z3L0E03PT848", "department_name" => "ECE", "created_at" => $currentTime),
            array("token" => "M587I8YTH578", "department_name" => "EEE", "created_at" => $currentTime),
            array("token" => "49G5I22REA57", "department_name" => "AIDS", "created_at" => $currentTime),
            array("token" => "34A971JSG90Z", "department_name" => "AIML", "created_at" => $currentTime),
            array("token" => "FO8F9L5Y9485", "department_name" => "BME", "created_at" => $currentTime),
            array("token" => "LX2R33W63N23", "department_name" => "Civil", "created_at" => $currentTime),
            array("token" => "42PV99RN72Q1", "department_name" => "Auto", "created_at" => $currentTime),
            array("token" => "9Y40YV30S41Q", "department_name" => "Others", "created_at" => $currentTime),
        );

        DB::connection('mysql')->table('students_departments')->insertorignore($departments);
    }
}
