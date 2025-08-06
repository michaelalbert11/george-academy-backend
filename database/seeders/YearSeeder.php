<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class YearSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $currentTime = Carbon::now();
        $year = array(
            array("token" => "13JC9495PQ9Z", "year" => "First", "created_at" => $currentTime),
            array("token" => "6LA6VY95C638", "year" => "Second", "created_at" => $currentTime),
            array("token" => "HU643G62UE86", "year" => "Third", "created_at" => $currentTime),
            array("token" => "72W582P29RNI", "year" => "Fourth", "created_at" => $currentTime),
            array("token" => "G8L6613GFS64", "year" => "Others", "created_at" => $currentTime),
        );

        DB::connection('mysql')->table('students_years')->insertorignore($year);
    }
}
