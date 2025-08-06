<?php
namespace App\Http\Controllers;

use App\Traits\HttpResponses;
use Exception;

class CertificateController extends Controller
{
    use HttpResponses;
    public function getCertificate($token)
    {

        try {

            $result = env('AWS_CLOUDFRONT_URL') . 'certificate' . '/' . $token . '.jpg';
            return $this->success($result, 'Certificate');
        } catch (Exception $ex) {
            return $this->error([],$ex->getMessage(),400);
        }
    }
}
