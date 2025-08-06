<?php

use App\Http\Controllers\CourseController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CourseStudentController;
use App\Http\Controllers\InstitutionAuthController;
use App\Http\Controllers\InstitutionController;
use App\Http\Controllers\S3controller;
use App\Http\Controllers\StudentController;
use Aws\S3Control\S3ControlClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/


Route::post('/register', [AdminController::class, 'signup']);
Route::post('/login', [AdminController::class, 'login']);

Route::post('/user-login', [StudentController::class, 'getOTP']);
Route::post('/user-check-otp', [StudentController::class, 'checkOTP']);

Route::post('/institution-login', [InstitutionAuthController::class, 'login']);
Route::post('/institution-forgot-password', [InstitutionAuthController::class, 'forgotPassword']);
Route::post('/institution-verify-otp', [InstitutionAuthController::class, 'verifyOTP']);
Route::post('/institution-new-password', [InstitutionAuthController::class, 'newPassword']);


Route::get('/get-qr-certificate/{token}', [CertificateController::class, 'getCertificate']);

Route::get('/get-feedback', [CourseController::class, 'feedback']);

Route::middleware(['auth:sanctum'])->group(function () {

    #Admin Dashboard
    #Course
    Route::post('/logout', [AdminController::class, 'logout']);
    Route::get('/get-test-csv', [CourseController::class, 'getTestCsv']);
    Route::post('/create-course', [CourseController::class, 'createCourse']);
    Route::post('/create-course-module', [CourseController::class, 'createModule']);
    Route::get('/get-course-list', [CourseController::class, 'getCourseList']);
    Route::post('/get-course', [CourseController::class, 'getCourse']);
    Route::post('/update-course', [CourseController::class, 'updateCourse']);
    Route::post('/update-course-module', [CourseController::class, 'updateCourseModule']);
    Route::post('/delete-course', [CourseController::class, 'deleteCourse']);
    Route::post('/delete-course-module', [CourseController::class, 'deleteModule']);
    Route::post('/update-module-status', [CourseController::class, 'updateModuleStatus']);
    Route::post('/upload-notes', [CourseController::class, 'uploadNotes']);

    Route::post('/get-pre-signed-url', [S3controller::class, 'generateUrl']);


    #Institution
    Route::post('/institution-logout', [InstitutionAuthController::class, 'logout']);
    Route::post('/onboard-institution', [InstitutionController::class, 'onboard']);
    Route::post('/edit-institution', [InstitutionController::class, 'UpdateInstitution']);
    Route::post('/delete-institution', [InstitutionController::class, 'deleteInstitution']);
    Route::get('/get-institution-list', [InstitutionController::class, 'getInstitutionList']);
    Route::post('/get-institution', [InstitutionController::class, 'getIndividualInstitution']);
    Route::get('/get-course-options', [InstitutionController::class, 'getCoursedetails']);
    Route::post('/add-student', [InstitutionController::class, 'enrollStudent']);
    Route::post('/update-student', [InstitutionController::class, 'updateStudentDetails']);

    #User Dashboard
    Route::post('/user-logout', [StudentController::class, 'logout']);
    Route::post('/user-get-course-list', [StudentController::class, 'getStudentCourseList']);
    Route::post('/user-get-course', [StudentController::class, 'getStudentIndividualCourse']);
    Route::post('/user-get-module', [StudentController::class, 'getIndividualModule']);
    Route::post('/user-get-module-test', [StudentController::class, 'getIndividualModuleTest']);
    Route::post('/user-submit-module-test', [StudentController::class, 'submitIndividualModuleTest']);
    Route::post('/user-get-course-unit', [StudentController::class, 'getIndividualUnits']);
});
