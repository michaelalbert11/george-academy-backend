<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Traits\HttpResponses;
use App\Models\Course;
use App\Models\CourseDuration;
use App\Models\CourseModule;
use App\Models\CourseModuleTest;
use App\Models\CourseNote;
use App\Models\CourseStudentModule;
use App\Models\StudentEnrollCourse;
use App\Models\StudentModule;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use League\Csv\Reader;
use stdClass;

class CourseController extends Controller
{
    use HttpResponses;
    public function uploadNotes(Request $request)
    {
        $validate = Validator::make(
            $request->all(),
            [
                'course_token' => 'required',
                'notes_file' => 'required|file',
            ],
            [
                'course_token.required' => 'Course Token is required',
                'notes_file.required' => 'Notes File is required',
                'notes_file.file' => 'File is required',
            ]
        );
        if ($validate->fails()) {
            $error = $validate->errors();
            if ($error->has('course_token')) {
                return $this->error('', 'Course Token is required', 422);
            }
            if ($error->has('notes_file')) {
                return $this->error('', $error->first('notes_file'), 422);
            }
        } else {
            $url = $this->uploadFile($request->file('notes_file'), 'course_notes');
            CourseNote::create([
                'course_token' => $request->course_token,
                'course_notes_url' => $url,
                'active' => '1',
                'created_at' => Carbon::now(),
            ]);
            return $this->success('', 'Notes Uploaded Successfully', 200);
        }
    }

    public function createCourse(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'course_name' => 'required',
            'course_duration' => 'required',
            'course_description' => 'required',
            'course_thumbnail' => 'required|file|mimes:jpeg,jpg,png,svg,gif|max:2048',
        ], [
            'course_name.required' => 'The course name is required.',
            'course_name.unique' => 'The provided course name is already exist.',
            'course_thumbnail.required' => 'The Course thumbnail is required',
            'course_thumbnail.mimes' => 'The Course thumbnail must be an image of type: jpeg,jpg,png,gif or svg',
            'course_thumbnail.max' => 'The Course thumbnail size should be less than 2 MB',
        ]);

        if ($validate->fails()) {
            $error = $validate->errors();
            if ($error->has('course_name')) {
                return $this->error('', 'The course name is required', 422);
            }
            if ($error->has('course_duration')) {
                return $this->error('', 'The course duration is required', 422);
            }
            if ($error->has('course_description')) {
                return $this->error('', 'The course description is required', 422);
            }
            if ($error->has('course_thumbnail')) {
                return $this->error('', $error->first('course_thumbnail'), 422);
            }
        } else {
            do {
                $course_token = (new Controller)->randomnumberGenerate();
            } while (Course::where('token', '=', $course_token)->first() instanceof Course);
            $currentDateTime = Carbon::now();
            $url = $this->uploadFile($request->file('course_thumbnail'), 'course');

            DB::beginTransaction();
            try {
                Course::insert([
                    'token' => $course_token,
                    'course_name' => $request->course_name,
                    'course_description' => $request->course_description,
                    'image_url' => $url,
                    'active' => 1,
                    'created_at' => $currentDateTime,
                ]);
                $duration = json_decode($request->course_duration, true);
                foreach ($duration as $item) {
                    CourseDuration::insert([
                        'course_token' => $course_token,
                        'course_duration' => $item,
                    ]);
                }
                DB::commit();
                return $this->success(['course_token' => $course_token], 'Course added successfuly', 200);
            } catch (Exception $e) {
                DB::rollBack();
                return $this->error('', 'Something Went Wrong', 400);
            }
        }
    }
    public function uploadFile($file, $pathName)
    {
        $fileName = time() . $file->getClientOriginalName();
        $path = Storage::putFileAs($pathName, $file, $fileName);
        // return Storage::cloud()->url($path);
        return env('AWS_CLOUDFRONT_URL') . $pathName . "/" . $fileName;
    }

    public function createModule(Request $request)
    {
        $validate = Validator::make($request->all(), [
            'course_token' => 'required',
            'module_name' => 'required',
            'module_description' => 'required',
            'module_thumbnail' => 'required|file',
            'module_video' => 'required|file',
            'module_notes_description' => 'required',
            'module_test' => 'required|file|mimes:csv',
        ], [
            'module_test.required' => 'The test file is required',
            'module_test.mimes' => 'The test file should be as csv',

        ]);

        if ($validate->fails()) {
            $error = $validate->errors();
            if ($error->has('course_token')) {
                return $this->error('', 'Course Token is required', 422);
            }
            if ($error->has('module_name')) {
                return $this->error('', 'Module name is required', 422);
            }
            if ($error->has('module_description')) {
                return $this->error('', 'Module description is required', 422);
            }
            if ($error->has('module_thumbnail')) {
                return $this->error('', 'Module Thumbnail is required', 422);
            }
            if ($error->has('module_video')) {
                return $this->error('', 'Module video is required', 422);
            }
            if ($error->has('module_notes_description')) {
                return $this->error('', 'Module notes description is required', 422);
            }
            if ($error->has('module_test')) {
                return $this->error('', $error->first('module_test'), 422);
            }
        } else {
            $heading = true;
            $column = true;

            $csv = Reader::createFromString(file_get_contents($request->file('module_test')));
            $csv->setHeaderOffset(0);

            foreach ($csv as $key => $row) {
                $obj = new stdClass();
                if ((array_key_exists("Questions", $row)) && (array_key_exists("Option A", $row)) && (array_key_exists("Option B", $row)) && (array_key_exists("Option C", $row)) && (array_key_exists("Option D", $row)) && (array_key_exists("Correct Answer", $row))) {

                    if (empty($row['Questions']) || empty($row['Option A']) || empty($row['Option B']) || empty($row['Option C']) || empty($row['Option D'] || empty($row['Correct Answer']))) {
                        if (empty($row['Questions'])) {
                            $obj->question = "Error: Question columns should not be empty at row $key";
                            $column = false;
                        }
                        if (empty($row['Option A'])) {
                            $obj->option = "Error: Option A columns should not be empty at row $key";
                            $column = false;
                        }
                        if (empty($row['Option B'])) {
                            $obj->option = "Error: Option B columns should not be empty at row $key";
                            $column = false;
                        }
                        if (empty($row['Option C'])) {
                            $obj->option = "Error: option C columns should not be empty at row $key";
                            $column = false;
                        }
                        if (empty($row['Option D'])) {
                            $obj->option = "Error: option D columns should not be empty at row $key";
                            $column = false;
                        }
                        if (empty($row['Correct Answer'])) {
                            $obj->correct_answer = "Error: correct answer columns should not be empty at row $key";
                            $column = false;
                        }
                        $errorArray[] = $obj;
                    }
                } else {
                    $heading = false;
                }
            }
            if (!$heading) {
                $out['heading'] = "Error: Expected headings Questions, Option A,Option B,Option C,Option D,Correct Answer";
                $errorArray[] = $out;
                return $this->error($errorArray, "Heading Error", 422);
            } else if (!$column) {
                return $this->error($errorArray, "Column Error", 422);
            } else {
                do {
                    $module_token = (new Controller)->randomnumberGenerate();
                } while (CourseModule::where('module_token', '=', $module_token)->first() instanceof CourseModule);
                $currentDateTime = Carbon::now();

                $getID3 = new \getID3;
                $file = $getID3->analyze($request->file('module_video'));
                $playtime_seconds = $file['playtime_seconds'];
                $video_duration = date('s', $playtime_seconds);

                $module_url = $this->uploadFile($request->file('module_thumbnail'), 'moduleThumbnail');
                $video_url = $this->uploadFile($request->file('module_video'), 'moduleVideo');
                $test_url = $this->uploadFile($request->file('module_test'), 'moduleTest');
                if (!empty($request->module_attachment)) {
                    $module_attachment_url = $this->uploadFile($request->file('module_attachment'), 'module_attachment');
                } else {
                    $module_attachment_url = null;
                }
                DB::beginTransaction();
                try {
                    CourseModule::insert([
                        'course_token' => $request->course_token,
                        'module_token' => $module_token,
                        'module_name' => $request->module_name,
                        'module_description' => $request->module_description,
                        'module_url' => $module_url,
                        'video_url' => $video_url,
                        'video_duration' => $video_duration,
                        'notes_description' => $request->module_notes_description,
                        'test_url' => $test_url,
                        'module_attachment' => $module_attachment_url,
                        'active' => 1,
                        'module_status' => 'PENDING',
                        'created_at' => $currentDateTime,
                    ]);
                    $module_array = [];
                    foreach ($csv as $key => $row) {
                        $test['question'] = $row['Questions'];
                        $test['options'] = [
                            $row['Option A'],
                            $row['Option B'],
                            $row['Option C'],
                            $row['Option D'],
                        ];
                        // $test['correct_answer'] = $row['Correct Answer'];
                        CourseModuleTest::insert([
                            'module_test_token' => $module_token,
                            'questions' => $row['Questions'],
                            'option_A' => $row['Option A'],
                            'option_B' => $row['Option B'],
                            'option_C' => $row['Option C'],
                            'option_D' => $row['Option D'],
                            'answer' => $row['Correct Answer'],
                        ]);
                        array_push($module_array, $test);
                    }
                    $selectCourseToken = StudentEnrollCourse::select('enrolled_token')
                        ->where('course_token', '=', $request->course_token)
                        ->get();
                    if ($selectCourseToken) {
                        foreach ($selectCourseToken as $token) {
                            $select_status = StudentModule::select('module_status')
                                ->where('enrolled_token', '=', $token->enrolled_token)
                                ->orderBy('id', 'DESC')
                                ->first();
                            if ($select_status) {
                                StudentModule::insert([
                                    'enrolled_token' => $token->enrolled_token,
                                    'module_token' => $module_token,
                                    // 'module_status' => $select_status->module_status == "COMPLETED" ? 'IN_PROGRESS' : 'PENDING',
                                    'module_status' => 'PENDING',
                                    'test_result' => json_encode($module_array),
                                    'active' => '1',
                                    'created_at' => Carbon::now(),
                                ]);
                            }
                        }
                    }
                    DB::commit();
                    return $this->success([], "Module added successfully", 200);
                } catch (Exception $e) {
                    DB::rollBack();
                    return $this->error('', 'Something Went Wrong', 400);
                }
            }
        }
    }

    public function getCourseList()
    {
        $selectCourse = Course::select('token', 'course_name', 'courses.created_at')
            ->selectRaw('GROUP_CONCAT(DISTINCT courses__durations.course_duration SEPARATOR ",") as duration')
            ->leftjoin('courses__durations', 'courses.token', '=', 'courses__durations.course_token')
            ->groupBy('courses.token', 'courses.course_name', 'courses.created_at')
            ->where('courses.active', '=', '1')
            ->get();
        $array = [];
        $count = 0;
        foreach ($selectCourse as $data) {
            $count += 1;
            $obj['sno'] = $count;
            $obj['course_token'] = $data->token;
            $obj['course_name'] = $data->course_name;
            $obj['created_at'] = Carbon::parse($data->created_at)->format('d-m-Y');
            $obj['duration'] = explode(",", $data->duration);
            array_push($array, $obj);
        }
        return $this->success($array, "Course List", 200);
    }

    public function getCourse(Request $request)
    {
        $selectCourse = Course::select('token', 'course_name', 'course_description', 'image_url', 'courses.created_at as course_created')
            ->selectRaw('GROUP_CONCAT(DISTINCT courses__durations.course_duration SEPARATOR ",") as duration')
            ->leftjoin('courses__durations', 'courses.token', '=', 'courses__durations.course_token')
            ->groupBy('courses.token', 'courses.course_name', 'courses.course_description', 'courses.image_url', 'courses.created_at')
            ->where('courses.active', '=', '1')
            ->where('courses.token', '=', $request->course_token)
            ->get();
        $array = [];
        foreach ($selectCourse as $item) {
            $obj['course_token'] = $item->token;
            $obj['course_name'] = $item->course_name;
            $obj['course_description'] = $item->course_description;
            $obj['course_thumbnail'] = $item->image_url;
            $obj['created_at'] = Carbon::parse($item->course_created)->format('d-m-Y');
            $obj['course_duration'] = explode(",", $item->duration);

            $course_notes = CourseNote::where('course_token', '=', $item->token)->where('active', '=', '1')->first();
            if ($course_notes) {
                $obj['notes_file'] = $course_notes->course_notes_url;
            } else {
                $obj['notes_file'] = null;
            }

            $moduleArray = [];
            $count = 0;
            $total_video_duration = 0;
            $modules = CourseModule::where('course_token', $item->token)->where('active', 1)->get();
            foreach ($modules as $item) {
                $count += 1;
                $out['module_token'] = $item['module_token'];
                $out['module_name'] = $item['module_name'];
                $out['module_description'] = $item['module_description'];
                $out['module_thumbnail'] = $item['module_url'];
                $out['module_video'] = $item['video_url'];
                $total_video_duration += $item['video_duration'];
                $out['module_notes_description'] = $item['notes_description'];
                $out['module_test'] = $item['test_url'];
                $out['module_attachment'] = (empty($item['module_attachment'])) ? null : ($item['module_attachment'] == 'null' ? null : $item['module_attachment']);
                $out['module_status'] = $item['module_status'];
                $testArray = [];
                $module_test = CourseModuleTest::select()->where('module_test_token', '=', $item['module_token'])->get();
                foreach ($module_test as $list) {
                    $test['question'] = $list['questions'];
                    $test['options'] = [
                        $list['option_A'],
                        $list['option_B'],
                        $list['option_C'],
                        $list['option_D'],
                    ];
                    $test['correct_answer'] = $list['answer'];
                    array_push($testArray, $test);
                }
                $out['quiz'] = $testArray;
                array_push($moduleArray, $out);
            }
            $obj['modules'] = $moduleArray;
            $dt = Carbon::now()->addSecond($total_video_duration);
            $dt_old = Carbon::now();
            $hours = $dt->diffInHours($dt_old);
            $minutes = $dt->diffInMinutes($dt_old);

            $obj['total_video_duration'] = $hours . " Hours " . $minutes . " Mins";
            $obj['videos_count'] = $count;
            $obj['notes_count'] = $count;
            $obj['test_count'] = $count;
            array_push($array, $obj);
        }
        return $this->success($obj, "Course", 200);
    }

    public function updateCourse(Request $request)
    {

        $updateCourse = Course::where('token', $request->course_token)->first();
        if (!$updateCourse) {
            return $this->error('', 'The course does not exists', 422);
        }

        if ($request->hasFile('course_thumbnail')) {
            $url = $this->uploadFile($request->file('course_thumbnail'), 'course');
        } else {
            $url = $request->course_thumbnail;
        }
        DB::beginTransaction();
        try {
            $updateCourse->update([
                'course_name' => $request->course_name,
                'course_description' => $request->course_description,
                'image_url' => $url,
                'updated_at' => Carbon::now(),
            ]);
            $duration = json_decode($request->course_duration, true);
            CourseDuration::where('course_token', $request->course_token)->delete();
            foreach ($duration as $item) {
                CourseDuration::insert([
                    'course_token' => $request->course_token,
                    'course_duration' => $item,
                ]);
            }
            DB::commit();
            return $this->success('', "Course Updated successfully", 200);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->error('', 'Something Went Wrong', 400);
        }
    }

    public function updateCourseModule(Request $request)
    {
        $updateModule = CourseModule::where('module_token', $request->module_token)->first();
        $csvFile = false;
        if (!$updateModule) {
            return $this->error('', 'Module does not exists', 422);
        }

        if ($request->hasFile('module_thumbnail')) {
            $module_url = $this->uploadFile($request->file('module_thumbnail'), 'moduleThumbnail');
        } else {
            $module_url = $request->module_thumbnail;
        }
        if ($request->hasFile('module_video')) {
            $video_url = $this->uploadFile($request->file('module_video'), 'moduleVideo');
            $getID3 = new \getID3;
            $file = $getID3->analyze($request->file('module_video'));
            $playtime_seconds = $file['playtime_seconds'];
            $video_duration = date('s', $playtime_seconds);
        } else {
            $video_url = $request->module_video;
        }
        if ($request->hasFile('module_attachment')) {
            $module_attachment_url = $this->uploadFile($request->file('module_attachment'), 'module_attachment');
        } else if (!empty($request->module_attachment)) {
            $module_attachment_url = $request->module_attachment;
        } else {
            $module_attachment_url = null;
        }
        if ($request->hasFile('module_test')) {
            $heading = true;
            $column = true;
            $csvFile = true;
            $csv = Reader::createFromString(file_get_contents($request->file('module_test')));
            $csv->setHeaderOffset(0);

            foreach ($csv as $key => $row) {
                $obj = new stdClass();
                if ((array_key_exists("Questions", $row)) && (array_key_exists("Option A", $row)) && (array_key_exists("Option B", $row)) && (array_key_exists("Option C", $row)) && (array_key_exists("Option D", $row)) && (array_key_exists("Correct Answer", $row))) {

                    if (empty($row['Questions']) || empty($row['Option A']) || empty($row['Option B']) || empty($row['Option C']) || empty($row['Option D'] || empty($row['Correct Answer']))) {
                        if (empty($row['Questions'])) {
                            $obj->question = "Error: Question column should not be empty at row $key";
                            $column = false;
                        }
                        if (empty($row['Option A'])) {
                            $obj->option = "Error: Option A column should not be empty at row $key";
                            $column = false;
                        }
                        if (empty($row['Option B'])) {
                            $obj->option = "Error: Option B column should not be empty at row $key";
                            $column = false;
                        }
                        if (empty($row['Option C'])) {
                            $obj->option = "Error: option C column should not be empty at row $key";
                            $column = false;
                        }
                        if (empty($row['Option D'])) {
                            $obj->option = "Error: option D column should not be empty at row $key";
                            $column = false;
                        }
                        if (empty($row['Correct Answer'])) {
                            $obj->correct_answer = "Error: correct answer columns should not be empty at row $key";
                            $column = false;
                        }
                        $errorArray[] = $obj;
                    }
                } else {
                    $heading = false;
                }
            }
            if (!$heading) {
                $out['heading'] = "Error: Expected headings Questions, Option A,Option B,Option C,Option D,Correct Answer";
                $errorArray[] = $out;
                return $this->error($errorArray, "Heading Error", 422);
            } else if (!$column) {
                return $this->error($errorArray, "Column Error", 422);
            } else {
                $test_url = $this->uploadFile($request->file('module_test'), 'moduleTest');
                CourseModuleTest::where('module_test_token', $request->module_token)->delete();
            }
        } else {
            $test_url = $request->module_test;
        }
        DB::beginTransaction();
        try {
            if (!empty($video_duration)) {
                $updateModule->update([
                    'module_name' => $request->module_name,
                    'module_description' => $request->module_description,
                    'module_url' => $module_url,
                    'video_url' => $video_url,
                    'video_duration' => $video_duration,
                    'notes_description' => $request->module_notes_description,
                    'test_url' => $test_url,
                    'module_attachment' => $module_attachment_url,
                    'updated_at' => Carbon::now(),
                ]);
            } else {
                $updateModule->update([
                    'module_name' => $request->module_name,
                    'module_description' => $request->module_description,
                    'module_url' => $module_url,
                    'video_url' => $video_url,
                    'notes_description' => $request->module_notes_description,
                    'test_url' => $test_url,
                    'module_attachment' => $module_attachment_url,
                    'updated_at' => Carbon::now(),
                ]);
            }
            if ($csvFile) {
                $module_array = [];
                foreach ($csv as $key => $row) {
                    $test['question'] = $row['Questions'];
                    $test['options'] = [
                        $row['Option A'],
                        $row['Option B'],
                        $row['Option C'],
                        $row['Option D'],
                    ];
                    // $test['correct_answer'] = $row['Correct Answer'];
                    CourseModuleTest::insert([
                        'module_test_token' => $request->module_token,
                        'questions' => $row['Questions'],
                        'option_A' => $row['Option A'],
                        'option_B' => $row['Option B'],
                        'option_C' => $row['Option C'],
                        'option_D' => $row['Option D'],
                        'answer' => $row['Correct Answer'],
                    ]);
                    array_push($module_array, $test);
                }
                StudentModule::where('module_token', '=', $request->module_token)
                    ->where('module_status', '!=', 'COMPLETED')
                    ->update([
                        'test_result' => json_encode($module_array),
                    ]);
            }
            DB::commit();
            return $this->success('', 'Module Updated successfully', 200);
        } catch (Exception $e) {
            DB::rollBack();
            return $this->error('', 'Something Went Wrong', 400);
        }
    }

    public function deleteCourse(Request $request)
    {
        Course::where('token', $request->course_token)
            ->update([
                'active' => 0,
                'deleted_at' => Carbon::now(),
            ]);
        CourseModule::where('course_token', $request->course_token)
            ->update([
                'active' => 0,
                'deleted_at' => Carbon::now(),
            ]);
        StudentEnrollCourse::where('course_token', '=', $request->course_token)->delete();
        return $this->success('', 'Course deleted successfully', 200);
    }


    public function deleteModule(Request $request)
    {
        $deleteModule = CourseModule::where('module_token', $request->module_token)
            ->update([
                'active' => 0,
                'deleted_at' => Carbon::now(),
            ]);

        if ($deleteModule) {
            // CourseStudentModule::where('module_token', $request->module_token)->delete();
            StudentModule::where('module_token', $request->module_token)->delete();
            return $this->success('', 'Module deleted successfully', 200);
        } else {
            return $this->error('', 'The Module does not exists', 422);
        }
    }

    public function updateModuleStatus(Request $request)
    {

        $select_course_token = CourseModule::select('course_token')
            ->where('module_token', '=', $request->module_token)
            ->where('active', '=', '1')
            ->first();
        $select_module_token = CourseModule::select('module_token')
            ->where('course_token', '=', $select_course_token->course_token)
            ->where('module_status', '=', 'IN_PROGRESS')
            ->where('active', '=', '1')
            ->orderBy('id', 'desc')
            ->limit(1)
            ->first();
        if (!$select_module_token) {
            CourseModule::where('module_token', '=', $request->module_token)
                ->update([
                    'module_status' => 'IN_PROGRESS',
                ]);
            StudentModule::where('module_token', '=', $request->module_token)
                ->update([
                    'module_status' => 'IN_PROGRESS',
                ]);
            return $this->success('', 'Module Published Successfully', 200);
        } else {
            CourseModule::where('module_token', '=', $request->module_token)
                ->update([
                    'module_status' => 'IN_PROGRESS',
                ]);
            $enrolled_list = StudentModule::select('enrolled_token', 'module_token', 'module_status')
                ->where('module_token', '=', $select_module_token->module_token)
                ->where('module_status', '=', 'COMPLETED')
                ->where('active', '=', '1')
                ->get();
            if ($enrolled_list) {
                foreach ($enrolled_list as $item) {
                    $result = StudentModule::where('enrolled_token', '=', $item->enrolled_token)
                        ->where('module_token', '=', $request->module_token)
                        ->where('active', '=', '1')
                        ->first();
                    if ($result) {
                        $result->update([
                            'module_status' => 'IN_PROGRESS',
                        ]);
                    }
                }
                return $this->success('', 'Module Published Successfully', 200);
            } else {
                return $this->success('', 'Module Published Successfully', 200);
            }
        }
    }
    public function getTestCsv()
    {
        $test_csv = DB::table('supportive_document')->where('id', '=', 2)->first();
        $obj['test_csv_file'] = $test_csv->document_url;
        return $this->success($obj, 'Test Csv file', 200);
    }

    public function feedback()
    {
        $obj['feedback'] = "https://dnwiffr5a9j23.cloudfront.net/feedback/George_Academy_TNAU.mp4";
        $obj['brochure'] = "https://dnwiffr5a9j23.cloudfront.net/feedback/George_Academy_brochure.pdf";
        return $this->success($obj, 'Url Fetched Successfully', 200);
    }
}
