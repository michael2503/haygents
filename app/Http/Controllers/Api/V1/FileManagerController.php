<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Classes\FileUpload;
use App\Classes\UploadFile;
use App\Traits\ApiResponse;

class FileManagerController extends Controller
{
    use ApiResponse;

    public function __construct(){

    }

    public function uploadProcess(Request $request, $folder){
        $file = $request->file('file');

        $load = UploadFile::uploadImg($file, 100, $folder);

        return $this->successResponse($load);
    }

}
