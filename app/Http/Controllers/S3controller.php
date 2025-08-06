<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Aws\S3\S3Client;
use App\Traits;
use App\Traits\HttpResponses;

class S3controller extends Controller
{
    use HttpResponses;
    public function generateUrl(Request $request)
    {
        $file_name = 'module_attachment/' . time() . $request->filename;
        $s3Client = new S3Client([
            'version' => 'latest',
            'region' => env('AWS_DEFAULT_REGION'),
            'credentials' => [
                'key' => env('AWS_ACCESS_KEY_ID'),
                'secret' => env('AWS_SECRET_ACCESS_KEY'),
            ],
        ]);

        $command = $s3Client->getCommand('PutObject', [
            'Bucket' => env('AWS_BUCKET'),
            'Key' => $file_name,
        ]);
        $presignedUrl = (string)$s3Client->createPresignedRequest($command, '+10 minutes')->getUri();
        $obj['pre_signed_url'] = $presignedUrl;
        $obj['file_path'] = $file_name;
        return $this->success('', 'URL Generated', 200);
        // return $presignedUrl;
    }
}
