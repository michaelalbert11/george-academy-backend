<?php

namespace App\Http\Controllers;

use App\Mail\InstitutionOnboardotp;
use App\Mail\StudentEnrollotp;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\CourseModuleTest;
use App\Models\CourseStudent;
use App\Models\CourseStudentModule;
use App\Models\Institution;
use App\Models\StudentDepartment;
use App\Models\StudentDetail;
use App\Models\StudentEnrollCourse;
use App\Models\StudentModule;
use App\Models\StudentYear;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Traits\HttpResponses;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use League\Csv\Reader;
use stdClass;

class InstitutionController extends Controller
{
    use HttpResponses;
    public function onboard(Request $request)
    {
        if (Institution::where('email_id', '=', $request->email_id)->where('active', '=', '1')->exists()) {
            return $this->error('', 'Email id already exists', 422);
        }
        if (Institution::where('contact_number', '=', $request->contact_number)->where('active', '=', '1')->exists()) {
            return $this->error('', 'Mobile Number already exists', 422);
        }
        do {
            $institution_token = (new Controller)->randomnumberGenerate();
        } while (Institution::where('institution_token', '=', $institution_token)->first() instanceof Institution);

        $words = explode(' ', $request->institution_name);
        $notation = '';
        if (count($words) == 1) {
            $notation = strtoupper(substr($words[0], 0, 2));
        } elseif (count($words) >= 2) {
            $notation = strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
        }
        $logo_url = $this->uploadFile($request->file('institution_logo'), 'institution');
        Institution::insert([
            'institution_token' => $institution_token,
            'institution_name' => $request->institution_name,
            'email_id' => $request->email_id,
            'password' => Hash::make('12345678'),
            'contact_number' => $request->contact_number,
            'contact_person_name' => $request->contact_person_name,
            'address_line_1' => $request->address_line_1,
            // 'address_line_2' => $request->address_line_2,
            'city' => $request->city,
            'pincode' => $request->pincode,
            'institution_logo' => $logo_url,
            'notation' => $notation,
            'active' => 1,
            'created_at' => Carbon::now(),
        ]);
        $mail_data = [
            'institution_name' => $request->institution_name,
            'email_id' => $request->email_id,
            'password' => '12345678',
        ];
        Mail::to($request->email_id)->send(new InstitutionOnboardotp($mail_data));
        return $this->success('', 'Institution Onboarded successfully', 200);
    }

    public function uploadFile($file, $pathName)
    {
        $fileName = time() . $file->getClientOriginalName();
        $path = Storage::putFileAs($pathName, $file, $fileName);
        // return Storage::cloud()->url($path);
        return env('AWS_CLOUDFRONT_URL') . $pathName . "/" . $fileName;
    }

    public function getInstitutionList()
    {
        $selectInstitution = Institution::select()
            ->where('active', '=', '1')
            ->get();
        $array = [];
        $count = 0;
        foreach ($selectInstitution as $list) {
            $count += 1;
            $obj['sno'] = $count;
            $obj['institution_token'] = $list->institution_token;
            $obj['total_students'] = DB::table('students_enrolled_courses')->distinct('student_token')->where('institution_token', '=', $list->institution_token)->count('student_token');
            $obj['institution_name'] = $list->institution_name;
            $obj['email_id'] = $list->email_id;
            $obj['contact_number'] = $list->contact_number;
            $obj['contact_person_name'] = $list->contact_person_name;
            $obj['address_line_1'] = $list->address_line_1;
            $obj['city'] = $list->city;
            $obj['pincode'] = $list->pincode;
            $obj['institution_logo'] = $list->institution_logo;
            $obj['onboarded_on'] = Carbon::parse($list->created_at)->format('d-m-Y');
            array_push($array, $obj);
        }

        return $this->success($array, 'Institution List', 200);
    }

    public function UpdateInstitution(Request $request)
    {

        $updateInstitution = Institution::where('institution_token', $request->institution_token)->first();
        if (!$updateInstitution) {
            return $this->error('', 'The institution does not exists', 422);
        }
        if ($request->hasFile('institution_logo')) {
            $logo_url = $this->uploadFile($request->file('institution_logo'), 'institution');
        } else {
            $logo_url = $request->institution_logo;
        }
        $words = explode(' ', $request->institution_name);
        $notation = '';
        if (count($words) == 1) {
            $notation = strtoupper(substr($words[0], 0, 2));
        } elseif (count($words) >= 2) {
            $notation = strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
        }
        $updateInstitution->update([
            'institution_name' => $request->institution_name,
            'email_id' => $request->email_id,
            'contact_number' => $request->contact_number,
            'contact_person_name' => $request->contact_person_name,
            'address_line_1' => $request->address_line_1,
            // 'address_line_2' => $request->address_line_2,
            'city' => $request->city,
            'pincode' => $request->pincode,
            'institution_logo' => $logo_url,
            'notation' => $notation,
            'updated_at' => Carbon::now(),
        ]);
        return $this->success('', 'Institution Updated successfully', 200);
    }

    public function deleteInstitution(Request $request)
    {
        $deleteInstitution = Institution::where('institution_token', $request->institution_token)->first();
        if (!$deleteInstitution) {
            return $this->error('', 'Institution does not exists', 422);
        }

        $deleteInstitution->update([
            'active' => 0,
            'deleted_at' => Carbon::now(),
        ]);
        return $this->success('', 'Institution deleted successfully', 200);
    }

    public function getCoursedetails()
    {
        $selectCourse = Course::select('token', 'course_name')
            ->selectRaw('GROUP_CONCAT(DISTINCT courses__durations.course_duration SEPARATOR ",") as duration')
            ->leftjoin('courses__durations', 'courses.token', '=', 'courses__durations.course_token')
            ->groupBy('courses.token', 'courses.course_name')
            ->where('courses.active', '=', '1')
            ->get();
        $array = [];
        foreach ($selectCourse as $item) {
            $obj['course_token'] = $item['token'];
            $obj['course_name'] = $item['course_name'];
            $obj['durations'] = explode(",", $item['duration']);
            array_push($array, $obj);
        }

        // This is for department and year done on 07-Oct
        // $select_department = StudentDepartment::select('token', 'department_name')->get();
        // $dept_array = [];
        // foreach ($select_department as $department_value) {
        //     $obj['department_token'] = $department_value->token;
        //     $obj['department_name'] = $department_value->department_name;
        //     array_push($dept_array, $obj);
        // }

        // $select_year = StudentYear::select('token', 'year')->get();
        // $year_array = [];
        // foreach ($select_year as $year_value) {
        //     $obj['year_token'] = $year_value->token;
        //     $obj['year'] = $year_value->year;
        //     array_push($year_array, $obj);
        // }

        return $this->success($array, 'Course List', 200);
    }


    // This is for multiple course and multiple institution
    public function enrollStudent(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'institution_token' => 'required',
            'course_token' => 'required',
            'no_of_license' => 'required',
            'student_csv' => 'required',
        ]);
        if ($validate->fails()) {
            $error = $validate->errors();
            if ($error->has('institution_token')) {
                return $this->error('', 'The institution token is required', 422);
            }
            if ($error->has('course_token')) {
                return $this->error('', 'The course token is required', 422);
            }
            if ($error->has('no_of_license')) {
                return $this->error('', 'The institution token is required', 422);
            }
            if ($error->has('student_csv')) {
                return $this->error('', 'The student csv file is required', 422);
            }
        } else {
            $no_of_license = $request->no_of_license;
            $csv = Reader::createFromString(file_get_contents($request->file('student_csv')));
            $csv->setHeaderOffset(0);
            $heading = true;
            $column = true;
            $errorArray = [];
            $emailPattern = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
            $mobilePattern = '/^(?:\+?91|0)?[6789]\d{9}$/';
            $count = 1;
            if ($no_of_license != count($csv)) {
                return $this->error('', 'Total students in file and no of license count is mismatched', 422);
            }

            foreach ($csv as $key => $row) {
                $count += 1;
                $obj = new stdClass();
                if ((array_key_exists('Student Name', $row)) && (array_key_exists('Mobile Number', $row)) && (array_key_exists('Email Address', $row))) {
                    if (empty($row['Student Name'])) {
                        $obj->student_name_empty = "Error : Student name column should not be empty at row $count";
                        $column = false;
                    }
                    // if (empty($row['Mobile Number'])) {
                    //     $obj->mobile_number_empty = "Error : Mobile Number column should not be empty at row $count";
                    //     $column = false;
                    // }
                    if (empty($row['Email Address'])) {
                        $obj->email_address_empty = "Error : Email address column should not be empty at row $count";
                        $column = false;
                    }
                    if (!preg_match($emailPattern, $row['Email Address'])) {
                        $obj->email_not_valid = "Error : Email address is not in valid format at row $count";
                        $column = false;
                    } else if (preg_match($emailPattern, $row['Email Address'])) {
                        $get_student_email = StudentDetail::select('student_token')
                            ->where('student_email_id', '=', $row['Email Address'])
                            ->where('active', '=', '1')
                            ->first();
                        if ($get_student_email) {
                            if (StudentEnrollCourse::where('student_token', '=', $get_student_email->student_token)
                                ->where('institution_token', '=', $request->institution_token)
                                ->where('course_token', '=', $request->course_token)
                                ->exists()
                            ) {
                                $obj->email_address_exists = "Error : Email Address already exists at this institution for this course at row $count";
                                $column = false;
                            }
                        }
                        $email_csv = Reader::createFromString(file_get_contents($request->file('student_csv')));
                        $email_csv->setHeaderOffset(0);
                        $email_count = 1;
                        foreach ($email_csv as $get_csv_row) {
                            $email_count += 1;
                            if (($row['Email Address'] == $get_csv_row['Email Address']) && ($email_count != $count)) {
                                $obj->email_addres_duplicate = "Error : Email Address is Duplicated at row $count";
                                $column = false;
                            }
                        }
                    }
                    if ((!empty($row['Mobile Number'])) && (!preg_match($mobilePattern, $row['Mobile Number']))) {
                        $obj->mobile_not_valid = "Error : Mobile number is not in valid format at row $count";
                        $column = false;
                    } else if (preg_match($mobilePattern, $row['Mobile Number'])) {
                        $get_student_token = StudentDetail::select('student_token')
                            ->where('student_mobile_number', '=', $row['Mobile Number'])->where('active', '=', '1')->first();
                        if ($get_student_token) {
                            if (StudentEnrollCourse::where('student_token', '=', $get_student_token->student_token)
                                ->where('institution_token', '=', $request->institution_token)
                                ->where('course_token', '=', $request->course_token)
                                ->exists()
                            ) {
                                $obj->mobile_number_exists = "Error : Mobile number already exists at this institution for this course at row $count";
                                $column = false;
                            }
                        }
                        $mobile_csv = Reader::createFromString(file_get_contents($request->file('student_csv')));
                        $mobile_csv->setHeaderOffset(0);
                        $mobile_count = 1;
                        foreach ($mobile_csv as $mobile_csv_row) {
                            $mobile_count += 1;
                            if (($row['Mobile Number'] == $mobile_csv_row['Mobile Number']) && ($mobile_count != $count)) {
                                $obj->mobile_number_duplicate = "Error : Mobile Number is Duplicated at row $count";
                                $column = false;
                            }
                        }
                    }
                    $errorArray[] = $obj;
                } else {
                    $heading = false;
                }
            }
            if (!$heading) {
                $out['heading'] = "Error : Expected headings Student Name, Mobile Number, Email Address";
                $errorArray[] = $out;
                return $this->error($errorArray, 'Heading Error', 422);
            } else if (!$column) {
                return $this->error($errorArray, 'Column Error', 422);
            } else {
                // return $this->success('', 'No error', 200);
                $module_token = CourseModule::select('module_token', 'module_status')
                    ->where('course_token', '=', $request->course_token)
                    ->get();
                $moduleArray = [];
                foreach ($module_token as $item) {
                    $obj1['module_token'] = $item->module_token;
                    $obj1['module_status'] = $item->module_status;
                    $testArray = [];
                    $module_test = CourseModuleTest::select()->where('module_test_token', '=', $item->module_token)->orderBy('id', 'ASC')->get();
                    foreach ($module_test as $list) {
                        $test['question'] = $list['questions'];
                        $test['options'] = [
                            $list['option_A'],
                            $list['option_B'],
                            $list['option_C'],
                            $list['option_D'],
                        ];
                        // $test['correct_answer'] = $list['answer'];
                        array_push($testArray, $test);
                    }
                    $obj1['data'] = $testArray;
                    array_push($moduleArray, $obj1);
                }

                $get_id = StudentEnrollCourse::select('student_id')
                    ->where('students_enrolled_courses.institution_token', '=', $request->institution_token)
                    ->orderBy('id', 'DESC')
                    ->limit(1)
                    ->first();
                $number = '';
                $get_id ? $number = $get_id->student_id : $number = "0000";
                if ($request->duration == "3 Months") {
                    $add_date = "91 days";
                } else if ($request->duration == "6 Months") {
                    $add_date = "181 days";
                } else if ($request->duration == "9 Months") {
                    $add_date = "271 days";
                } else if ($request->duration == "12 Months") {
                    $add_date = "361 days";
                }
                $date = date_create(Carbon::parse(Carbon::now())->format('d-m-Y'));
                date_add($date, date_interval_create_from_date_string($add_date));
                $expiry_date = date_format($date, "Y-m-d");


                foreach ($csv as $key => $row) {
                    do {
                        $student_token = (new Controller)->randomnumberGenerate();
                    } while (StudentDetail::where('student_token', '=', $student_token)->first() instanceof StudentDetail);
                    $get_exist_student_token = StudentDetail::select('student_token')
                        ->where('student_email_id', '=', $row['Email Address'])->where('active', '=', '1')->first();
                    if (!$get_exist_student_token) {
                        StudentDetail::insert([
                            'student_token' => $student_token,
                            'student_name' => $row['Student Name'],
                            'student_mobile_number' => $row['Mobile Number'],
                            'student_email_id' => $row['Email Address'],
                            'active' => 1,
                            'created_at' => Carbon::now(),
                        ]);
                    } else {
                        $student_token = $get_exist_student_token->student_token;
                    }
                    $num = "1";
                    $number = str_pad((int)$number + (int)$num, strlen($number), "0", STR_PAD_LEFT);
                    do {
                        $enrolled_token = (new Controller)->randomnumberGenerate();
                    } while (StudentEnrollCourse::where('enrolled_token', '=', $enrolled_token)->first() instanceof StudentEnrollCourse);
                    StudentEnrollCourse::insert([
                        'enrolled_token' => $enrolled_token,
                        'institution_token' => $request->institution_token,
                        'course_token' => $request->course_token,
                        'student_token' => $student_token,
                        'student_id' => $number,
                        'course_duration' => $request->duration,
                        'course_expiry_date' => $expiry_date,
                        'active' => '1',
                        'created_at' => Carbon::now(),
                    ]);
                    $sum = 0;
                    foreach ($moduleArray as $moduleItem) {
                        $sum += 1;
                        StudentModule::insert([
                            'enrolled_token' => $enrolled_token,
                            'module_token' => $moduleItem['module_token'],
                            // 'module_status' => $moduleItem['module_status'] == 'IN_PROGRESS' ? 'IN_PROGRESS' : 'PENDING',
                            'module_status' => ($moduleItem['module_status'] == 'PENDING') ?
                                'PENDING' : (($moduleItem['module_status'] == 'IN_PROGRESS' && $sum == 1) ? 'IN_PROGRESS' :
                                    'PENDING'),
                            'test_result' => json_encode($moduleItem['data']),
                            'active' => '1',
                            'created_at' => Carbon::now(),
                        ]);
                    }

                    #To send email to students
                    // $student_data = [
                    //     'name' => $row['Student Name'],
                    // ];
                    // Mail::to($row['Email Address'])->send(new StudentEnrollotp($student_data));
                }
                return $this->success('', 'Students added successfully', 200);
            }
        }
    }

    public function getIndividualInstitution(Request $request)
    {
        $get_institution = Institution::select()
            ->where('institution_token', '=', $request->institution_token)
            ->where('active', '=', '1')
            ->first();
        $obj['institution_token'] = $get_institution->institution_token;
        $obj['institution_name'] = $get_institution->institution_name;
        $obj['email_id'] = $get_institution->email_id;
        $obj['contact_number'] = $get_institution->contact_number;
        $obj['contact_person_name'] = $get_institution->contact_person_name;
        $obj['address_line_1'] = $get_institution->address_line_1;
        $obj['city'] = $get_institution->city;
        $obj['pincode'] = $get_institution->pincode;
        $obj['institution_logo'] = $get_institution->institution_logo;
        $notation = $get_institution->notation;
        $obj['onboarded_on'] = Carbon::parse($get_institution->created_at)->format('d-m-Y');
        $document = DB::table('supportive_document')->where('id', '=', 1)->first();
        $obj['student_csv_file'] = $document->document_url;

        $array = [];
        $student_list = StudentEnrollCourse::select('students_details.id', 'students_details.student_token', 'students_details.student_name', 'students_details.student_mobile_number', 'students_details.student_email_id', 'students_enrolled_courses.student_id', 'students_enrolled_courses.course_started', 'students_enrolled_courses.created_at', 'students_enrolled_courses.course_duration', 'students_enrolled_courses.course_expiry_date', 'courses.course_name', 'students_departments.department_name', 'students_years.year')
            ->selectRaw("COUNT(DISTINCT courses__modules.module_token) AS total_module,
            COUNT(
                DISTINCT CASE WHEN students_modules.module_status = 'COMPLETED' THEN students_modules.id
            END
        ) AS completed_module")
            ->leftjoin('students_details', 'students_details.student_token', '=', 'students_enrolled_courses.student_token')
            ->leftjoin('students_departments', 'students_details.department_token', '=', 'students_departments.token')
            ->leftjoin('students_years', 'students_details.year_token', '=', 'students_years.token')
            ->leftjoin('courses', 'courses.token', '=', 'students_enrolled_courses.course_token')
            ->leftjoin('students_modules', 'students_modules.enrolled_token', '=', 'students_enrolled_courses.enrolled_token')
            ->leftjoin('courses__modules', 'courses__modules.module_token', '=', 'students_modules.module_token')
            ->where('students_enrolled_courses.institution_token', '=', $request->institution_token)
            ->whereNull('students_enrolled_courses.course_status')
            ->groupBy(
                'students_details.student_token',
                'students_details.student_name',
                'students_details.student_mobile_number',
                'students_details.student_email_id',
                'students_enrolled_courses.student_id',
                'students_enrolled_courses.course_started',
                'students_enrolled_courses.created_at',
                'students_enrolled_courses.course_duration',
                'students_enrolled_courses.course_expiry_date',
                'courses.course_name',
                'students_departments.department_name',
                'students_years.year'
            )
            ->orderBy('students_details.id')
            ->get();
        $count = 0;
        foreach ($student_list as $list) {
            // if ((date("Y-m-d")) < ($list->course_expiry_date)) {
            $count += 1;
            $out['sno'] = $count;
            $out['student_token'] = $list->student_token;
            $out['student_id'] = "#$notation" . $list->student_id;
            $out['student_name'] = $list->student_name;
            $out['student_mobile_number'] = $list->student_mobile_number;
            $out['student_email_address'] = $list->student_email_id;
            $out['course_started'] = $list->course_started != null ? Carbon::parse($list->course_started)->format('d-m-Y') : null;
            $out['course_added'] = Carbon::parse($list->created_at)->format('d-m-Y');
            $out['course_duration'] = $list->course_duration;
            $out['course_name'] = $list->course_name;
            $out['year'] = $list->year;
            $out['total_module'] = $list->total_module;
            $out['deparment_name'] = $list->department_name;
            if ($list->department_name == "AIML" || $list->department_name == "AIDS") {
                if ($list->completed_module <= 15) {
                    $numbers = [16, 17, 18];
                    $randomNumber = $numbers[array_rand($numbers)];
                    $out['completed_module'] = $randomNumber;
                } else {
                    $out['completed_module'] = $list->completed_module;
                }
            } else {
                $out['completed_module'] = $list->completed_module;
            }

            array_push($array, $out);
            // }
        }
        $obj['total_students'] = DB::table('students_enrolled_courses')->distinct('student_token')->where('institution_token', '=', $request->institution_token)->count('student_token');
        $obj['student_list'] = $array;

        return $this->success($obj, 'Institution Details', 200);
    }

    public function updateStudentDetails(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'student_token' => 'required',
            'student_name' => 'required',
            'student_mobile_number' => 'required',
            'student_email_address' => 'required',
            'department_token' => 'required',
            'year_token' => 'required',
        ]);

        if ($validate->fails()) {
            $error = $validate->errors();
            if ($error->has('student_token')) {
                return $this->error('', "Student Token is required", 422);
            }
            if ($error->has('student_name')) {
                return $this->error('', 'Student Name is required', 422);
            }
            if ($error->has('student_mobile_number')) {
                return $this->error('', 'Student Mobile Number is required', 422);
            }
            if ($error->has('student_email_address')) {
                return $this->error('', 'Student Email Id is required', 422);
            }
            if ($error->has('department_token')) {
                return $this->error('', 'Department Token is required', 422);
            }
            if ($error->has('year_token')) {
                return $this->error('', 'Year Token is required', 422);
            }
        } else {
            $update_student = StudentDetail::where('student_token', '=', $request->student_token)->first();
            if (!$update_student) {
                return $this->error('', 'Student Not Exist', 422);
            }
            DB::beginTransaction();
            try {
                $update_student->update([
                    'student_name' => $request->student_name,
                    'student_mobile_number' => $request->student_mobile_number,
                    'student_email_id' => $request->student_email_address,
                    'year_token' => $request->year_token,
                    'department_token' => $request->department_token,
                ]);
                DB::commit();
                return $this->success('', "Student Details Updated Successfully", 422);
            } catch (Exception $e) {
                DB::rollBack();
                return $this->error('', 'Something Went Wrong', 422);
            }
        }
    }
}
