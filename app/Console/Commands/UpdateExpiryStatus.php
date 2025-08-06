<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class UpdateExpiryStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'update:expiry-status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'To Update the expiry status for the student';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $enroll_token = DB::table('students_enrolled_courses')
            ->where('course_expiry_date', '=', date('Y-m-d'))
            ->get('enrolled_token');
        foreach ($enroll_token as $item) {
            DB::table('students_modules')
                ->where('enrolled_token', '=', $item->enrolled_token)
                ->update([
                    'active' => 0,
                ]);
        }
        DB::table('students_enrolled_courses')
            ->where('course_expiry_date', '=', date('Y-m-d'))
            ->update([
                'course_status' => 'EXPIRED',
                'active' => 0,
            ]);
    }
}
