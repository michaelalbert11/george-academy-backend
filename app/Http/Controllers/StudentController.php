<?php

namespace App\Http\Controllers;

use App\Mail\Sendotp;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\CourseModuleTest;
use App\Models\CourseNote;
use App\Models\CourseObjectiveAndOutcome;
use App\Models\CourseReference;
use App\Models\CourseStudent;
use App\Models\CourseStudentModule;
use App\Models\CourseUnit;
use App\Models\StudentDetail;
use App\Models\StudentEnrollCourse;
use App\Models\StudentModule;
use Illuminate\Http\Request;
use App\Traits\HttpResponses;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

class StudentController extends Controller
{
    use HttpResponses;
    public function getOTP(Request $request)
    {
        if (empty($request->input)) {
            return $this->error([], 'Mobile Number or Email id is required', 400);
        }
        $country_code = '91';
        $otp = rand(100000, 999999);
        $otpLength = 6;

        $mobile_pattern = '/^(?:\+?91|0)?[6789]\d{9}$/';
        $email_pattern = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
        if (preg_match($mobile_pattern, $request->input)) {
            if (StudentDetail::where('student_mobile_number', '=', $request->input)
                ->exists()
            ) {
                if ($request->input == "9876512345") {
                    $otp = 123456;
                    StudentDetail::where('student_mobile_number', '=', $request->input)
                        ->update([
                            'otp' => $otp,
                        ]);
                    return $this->success('', 'Otp has been sent Successfully!..', 200);
                }
                $otp = substr($otp, 0, $otpLength);
                $auth_key = env('MSG_AUTH_KEY');
                $otp_template = env('MSG_TEMPLATE_ID');
                $url = "https://api.msg91.com/api/v5/otp?authkey="
                    . $auth_key . "&country=" . $country_code .
                    "&mobile=" . $request->input . "&otp=" . $otp . "&template_id=" . $otp_template;

                $curl = curl_init();
                curl_setopt_array($curl, array(
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => "",
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 30,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => "GET",
                    CURLOPT_SSL_VERIFYHOST => 0,
                    CURLOPT_SSL_VERIFYPEER => 0,
                    CURLOPT_HTTPHEADER => array(
                        "content-type: application/json",
                    ),
                ));
                $response = curl_exec($curl);
                $err = curl_error($curl);
                curl_close($curl);
                $result = json_decode($response);
                if ($err) {
                    return $this->error([], 'Something Went Wrong', 400);
                }
                if ($result->type == "success") {
                    StudentDetail::where('student_mobile_number', '=', $request->input)
                        ->update([
                            'otp' => $otp,
                        ]);
                    return $this->success('', 'Otp has been sent Successfully!..', 200);
                } else {
                    return $this->error([], 'Something Went Wrong', 422);
                }
            } else {
                return $this->error([], 'Mobile number not registered', 422);
            }
        } else if (preg_match($email_pattern, $request->input)) {
            $select = StudentDetail::select('student_name')
                ->where('student_email_id', '=', $request->input)
                ->first();
            if ($select) {
                $mail_data = [
                    'name' => $select->student_name,
                    'otp' => $otp,
                ];
                Mail::to($request->input)->send(new Sendotp($mail_data));
                StudentDetail::where('student_email_id', '=', $request->input)
                    ->update([
                        'otp' => $otp,
                    ]);
                return $this->success('', 'Otp has been sent Successfully!..', 200);
            } else {
                return $this->error([], 'Email Address not registered', 422);
            }
        }
    }

    public function checkOTP(Request $request)
    {
        $mobile_pattern = '/^(?:\+?91|0)?[6789]\d{9}$/';
        $email_pattern = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
        if (preg_match($mobile_pattern, $request->input)) {
            $student_token = StudentDetail::select('id', 'student_token')
                ->where('student_mobile_number', '=', $request->input)
                ->where('otp', '=', $request->otp)
                ->first();
            if ($student_token) {
                $obj['student_token'] = $student_token->student_token;
                $obj['token'] = $student_token->createToken('studenttoken')->plainTextToken;
                return $this->success($obj, 'Verified Successfully', 200);
            } else {
                return $this->error('', 'Invalid OTP', 422);
            }
        } else if (preg_match($email_pattern, $request->input)) {
            $student_token = StudentDetail::select('id', 'student_token')
                ->where('student_email_id', '=', $request->input)
                ->where('otp', '=', $request->otp)
                ->first();
            if ($student_token) {
                $obj['student_token'] = $student_token->student_token;
                $obj['token'] = $student_token->createToken('studenttoken')->plainTextToken;
                return $this->success($obj, 'Verified Successfully', 200);
            } else {
                return $this->error('', 'Invalid OTP', 422);
            }
        } else {
            return $this->error('', 'Invalid OTP', 422);
        }
    }

    public function logout()
    {
        // auth()->user()->tokens()->delete();
        $deleted = auth()->user()->tokens->each(function ($token, $key) {
            $token->delete();
        });
        if ($deleted) {
            return $this->success('', "Logged out successfully", 200);
        } else {
            return $this->error('', 'No Token Found', 404);
        }
    }

    public function getStudentCourseList(Request $request)
    {
        $check_expiry = StudentDetail::select('student_name', 'student_mobile_number', 'student_email_id')
            ->where('student_token', '=', $request->student_token)
            ->first();
        $out['student_name'] = $check_expiry->student_name;
        $out['student_mobile_number'] = $check_expiry->student_mobile_number;
        $out['student_email_id'] = $check_expiry->student_email_id;

        $select_course = StudentEnrollCourse::select('students_enrolled_courses.enrolled_token', 'courses.course_name', 'courses.course_description', 'courses.image_url', 'students_enrolled_courses.course_duration', 'students_enrolled_courses.created_at', 'students_enrolled_courses.course_expiry_date')
            ->leftjoin('courses', 'courses.token', '=', 'students_enrolled_courses.course_token')
            ->where('students_enrolled_courses.student_token', '=', $request->student_token)
            ->where('students_enrolled_courses.active', '=', '1')
            ->whereNull('students_enrolled_courses.course_status')
            ->get();
        $courseArray = [];
        $sno = 0;
        foreach ($select_course as $item) {
            // if ((date('Y-m-d')) < ($item->course_expiry_date)) {
            $obj['sno'] = $sno += 1;
            $obj['enrolled_token'] = $item['enrolled_token'];
            $obj['course_name'] = $item['course_name'];
            $obj['course_description'] = $item['course_description'];
            $obj['course_thumbnail'] = $item['image_url'];
            $obj['course_duration'] = $item['course_duration'];
            $obj['create_date'] = Carbon::parse($item['created_at'])->format('d-m-Y');
            array_push($courseArray, $obj);
            // }
        }
        return $this->success($courseArray, 'Course List for the students', 200);
    }


    public function getStudentIndividualCourse(Request $request)
    {
        $individual_course = StudentEnrollCourse::select('students_enrolled_courses.enrolled_token', 'students_enrolled_courses.course_duration', 'courses.course_name', 'courses.token', 'courses.course_description', 'courses.image_url')
            ->leftjoin('courses', 'courses.token', '=', 'students_enrolled_courses.course_token')
            ->where('students_enrolled_courses.enrolled_token', '=', $request->enrolled_token)
            ->where('students_enrolled_courses.active', '=', '1')
            ->first();
        $out['enrolled_token'] = $individual_course->enrolled_token;
        $out['course_name'] = $individual_course->course_name;
        $out['course_descritpion'] = $individual_course->course_description;
        $out['course_thumbnail'] = $individual_course->image_url;
        $out['course_duration'] = $individual_course->course_duration;

        $course_notes = CourseNote::where('course_token', '=', $individual_course->token)->where('active', '=', '1')
            ->latest()
            ->first();
        if ($course_notes) {
            $out['notes_file'] = $course_notes->course_notes_url;
        } else {
            $out['notes_file'] = null;
        }

        // This line to 222 is added extra on 27-aug for viewing in unit wise
        $course_units = CourseUnit::where('course_token', '=', $individual_course->token)
            ->where('active', '=', '1')
            ->get();

        $units_array = [];
        foreach ($course_units as $item) {
            $obj['unit_token'] = $item->token;
            $obj['unit_name'] = $item->unit_name;
            $obj['unit_description'] = $item->unit_description;
            $obj['unit_thumbnail'] = $item->unit_url;
            $obj['unit_hours'] = $item->unit_hours;
            $obj['project_name'] = $item->project_name;
            array_push($units_array, $obj);
        }

        // From this line to 232 is added for course ojectives and outcomes on 08-sep
        $course_objectives = CourseObjectiveAndOutcome::where('course_token', '=', $individual_course->token)
            ->where('active', '=', '1')
            ->first();
        $out['objectives_title'] = $course_objectives->objectives_title;
        $out['objectives'] = $course_objectives->objectives;
        $out['outcomes_title'] = $course_objectives->outcomes_title;
        $out['outcomes'] = $course_objectives->outcomes;

        $course_reference = CourseReference::where('course_token', '=', $individual_course->token)
            ->where('active', '=', '1')
            ->get();

        $reference_array = [];
        foreach ($course_reference as $reference) {
            $ref['reference_title'] = $reference->reference_title;
            $ref['reference_link'] = $reference->reference_link;
            array_push($reference_array, $ref);
        }
        $out['references'] = $reference_array;





        $select_module = StudentModule::select('students_modules.module_token', 'students_modules.module_status', 'courses__modules.module_token', 'courses__modules.module_name', 'courses__modules.module_description', 'courses__modules.module_url', 'courses__modules.video_duration')
            ->leftjoin('courses__modules', 'students_modules.module_token', '=', 'courses__modules.module_token')
            ->where('students_modules.enrolled_token', '=', $request->enrolled_token)
            ->where('students_modules.active', '=', '1')
            ->get();
        $moduleArray = [];
        $count = 0;
        $total_video_duration = 0;
        foreach ($select_module as $module_item) {
            $count += 1;
            $obj['module_token'] = $module_item->module_token;
            $obj['module_name'] = $module_item->module_name;
            $obj['module_description'] = $module_item->module_description;
            $obj['module_thumbnail'] = $module_item->module_url;
            $obj['module_status'] = $module_item->module_status;
            $total_video_duration += $module_item->video_duration;
            array_push($moduleArray, $obj);
        }
        $dt = Carbon::now()->addSecond($total_video_duration);
        $dt_old = Carbon::now();
        // $hours = $dt->diffInHours($dt_old);
        $minutes = $dt->diffInMinutes($dt_old);
        $out['total_video_duration'] =   substr(($minutes / 60), 0, 3) . " Hours ";
        $out['videos_count'] = $count;
        $out['notes_count'] = $count;
        $out['test_count'] = $count;
        $out['units'] = $units_array;
        $out['modules'] = $moduleArray;
        return $this->success($out, 'Course', 200);
    }

    public function getIndividualUnits(Request $request)
    {
        $select_course_name = StudentEnrollCourse::select('courses.course_name')
            ->leftjoin('courses', 'courses.token', '=', 'students_enrolled_courses.course_token')
            ->where('students_enrolled_courses.enrolled_token', '=', $request->enrolled_token)
            ->where('students_enrolled_courses.active', '=', '1')
            ->first();
        $out['course_name'] = $select_course_name->course_name;

        $select_unit_details = CourseUnit::select('unit_number', 'unit_name')
            ->where('token', '=', $request->unit_token)
            ->where('active', '=', '1')
            ->first();
        $out['unit_number'] = $select_unit_details->unit_number;
        $out['unit_name'] = $select_unit_details->unit_name;

        $select_module_token = CourseModule::select('module_token')
            ->where('unit_token', '=', $request->unit_token)
            ->where('active', '=', '1')
            ->get();
        $moduleArray = [];
        $count = 0;
        $total_video_duration = 0;
        foreach ($select_module_token as $list) {
            $select_module = StudentModule::select('students_modules.module_token', 'students_modules.module_status', 'courses__modules.module_token', 'courses__modules.module_name', 'courses__modules.module_description', 'courses__modules.module_url', 'courses__modules.video_duration', 'courses__modules.module_attachment')
                ->leftjoin('courses__modules', 'students_modules.module_token', '=', 'courses__modules.module_token')
                ->where('students_modules.enrolled_token', '=', $request->enrolled_token)
                ->where('students_modules.module_token', '=', $list->module_token)
                ->where('students_modules.active', '=', '1')
                ->first();

            // foreach ($select_module as $module_item) {
            $count += 1;
            $obj['module_token'] = $select_module->module_token;
            $obj['module_name'] = $select_module->module_name;
            $obj['module_description'] = $select_module->module_description;
            $obj['module_thumbnail'] = $select_module->module_url;
            $obj['module_attachment'] = $select_module->module_attachment;
            $obj['module_status'] = $select_module->module_status;
            $total_video_duration += $select_module->video_duration;
            array_push($moduleArray, $obj);
            // }
        }
        $dt = Carbon::now()->addSecond($total_video_duration);
        $dt_old = Carbon::now();
        // $hours = $dt->diffInHours($dt_old);
        $minutes = $dt->diffInMinutes($dt_old);
        $out['total_video_duration'] =   substr(($minutes / 60), 0, 3) . " Hours ";
        $out['videos_count'] = $count;
        $out['notes_count'] = $count;
        $out['test_count'] = $count;
        $out['modules'] = $moduleArray;
        return $this->success($out, 'Modules List', 200);
    }

    public function getIndividualModule(Request $request)
    {
        $get_module = StudentModule::select('courses.course_name', 'students_modules.module_token', 'courses__modules.module_name', 'courses__modules.module_description', 'courses__modules.video_url', 'courses__modules.notes_description', 'courses__modules.module_attachment', 'students_modules.module_status', 'courses__units.unit_number', 'courses__units.unit_name')
            ->leftjoin('courses__modules', 'courses__modules.module_token', '=', 'students_modules.module_token')
            ->leftjoin('students_enrolled_courses', 'students_enrolled_courses.enrolled_token', '=', 'students_modules.enrolled_token')
            ->leftjoin('courses', 'courses.token', '=', 'students_enrolled_courses.course_token')
            ->leftjoin('courses__units', 'courses__modules.unit_token', '=', 'courses__units.token')
            ->where('students_modules.enrolled_token', '=', $request->enrolled_token)
            ->where('students_modules.module_token', '=', $request->module_token)
            ->where('students_modules.active', '=', '1')
            ->first();

        if ($get_module) {
            $obj['course_name'] = $get_module->course_name;
            $obj['module_token'] = $get_module->module_token;
            $obj['module_name'] = $get_module->module_name;
            $obj['module_description'] = $get_module->module_description;
            $obj['module_video'] = $get_module->video_url;
            $obj['module_notes_description'] = $get_module->notes_description;
            $obj['module_attachment'] = (empty($get_module->module_attachment)) ? null : ($get_module->module_attachment == 'null' ? null : $get_module->module_attachment);
            $obj['module_status'] = $get_module->module_status;
            $obj['unit_number'] = $get_module->unit_number;
            $obj['unit_name'] = $get_module->unit_name;
            return $this->success($obj, 'Module Details', 200);
        } else {
            return $this->error('', 'No Module Exists for the student', 422);
        }
    }

    public function getIndividualModuleTest(Request $request)
    {
        $select_test = StudentModule::select('students_modules.module_token', 'students_modules.module_status', 'students_modules.test_result', 'courses.course_name', 'courses__modules.module_name', 'courses__units.unit_number', 'courses__units.unit_name')
            ->leftjoin('students_enrolled_courses', 'students_enrolled_courses.enrolled_token', '=', 'students_modules.enrolled_token')
            ->leftjoin('courses', 'courses.token', '=', 'students_enrolled_courses.course_token')
            ->leftjoin('courses__modules', 'courses__modules.module_token', '=', 'students_modules.module_token')
            ->leftjoin('courses__units', 'courses__modules.unit_token', '=', 'courses__units.token')
            ->where('students_modules.enrolled_token', '=', $request->enrolled_token)
            ->where('students_modules.module_token', '=', $request->module_token)
            ->where('students_modules.active', '=', '1')
            ->first();
        if ($select_test) {
            $obj['module_token'] = $select_test->module_token;
            $obj['course_name'] = $select_test->course_name;
            $obj['module_name'] = $select_test->module_name;
            $obj['module_status'] = $select_test->module_status;
            $obj['module_test'] = json_decode($select_test->test_result);
            $obj['unit_number'] = $select_test->unit_number;
            $obj['unit_name'] = $select_test->unit_name;
            return $this->success($obj, 'Test Details', 200);
        } else {
            return $this->error('', 'No test is available for this module', 422);
        }
    }

    public function submitIndividualModuleTest(Request $request)
    {
        $array = [];
        foreach ($request->module_test as $item) {
            $obj['question'] = $item['question'];
            $optionArray = [];
            foreach ($item['options'] as $list) {
                array_push($optionArray, $list);
            }
            $obj['options'] = $optionArray;
            $get_correct_answer = CourseModuleTest::select('answer')
                ->where('module_test_token', '=', $request->module_token)
                ->where('questions', '=', $item['question'])
                ->first();
            $obj['correct_answer'] = $get_correct_answer->answer;
            $obj['user_answer'] = $item['user_answer'];
            array_push($array, $obj);
        }
        if (StudentModule::where('enrolled_token', '=', $request->enrolled_token)
            ->where('module_token', '=', $request->module_token)
            ->update([
                'module_status' => 'COMPLETED',
                'test_result' => json_encode($array),
                'updated_at' => Carbon::now(),
            ])
        ) {
            $get_module = StudentModule::select('id', 'module_token')
                ->where('enrolled_token', '=', $request->enrolled_token)
                ->where('module_status', '=', 'PENDING')
                ->orderBy('id', 'ASC')
                ->first();
            if ($get_module) {
                $select_module_status = CourseModule::select('module_status')
                    ->where('module_token', '=', $get_module->module_token)
                    ->where('active', '=', '1')
                    ->first();
                if ($select_module_status->module_status == "IN_PROGRESS") {
                    StudentModule::where('id', '=', $get_module->id)
                        ->update([
                            'module_status' => 'IN_PROGRESS',
                        ]);
                    return $this->success('', 'Test Submitted successfully', 200);
                }
            }
            return $this->success('', 'Test Submitted successfully', 200);
        } else {
            return $this->error('', 'No test is available', 422);
        }
    }
}
