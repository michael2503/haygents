<?php

namespace App\Classes;

use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class UploadFile
{

	/**
	 * Build success response
	 * @param string/array $data
	 * @param int  $code
	 * @return Illuminate\Http\JsonResponse
	*/


    public static function isLive()
    {
        return true;
    }

    public static function uploadImg($file, $userID, $folder, $local='yes')
    {
        $config = "localserver";

        if($config == 'localserver' || $local == 'yes'){
            $fileName = str::random(7).$userID.str::random(7).'.'.$file->extension();
            // $fileName = str::random(5).$userID.'-'.str_replace(' ', '', $file->getClientOriginalName());
            if(self::isLive()){
                $file->move($folder, $fileName);
            } else {
                $file->move(public_path($folder), $fileName);
            }
            return $folder.'/'.$fileName;
        } else {
            $upload = cloudinary()->uploadFile(
                $file->getRealPath(),
                array(
                    "folder" => 'propertypay/'.$folder,
                    "overwrite" => TRUE,
                    "resource_type" => "image"
                )
            )->getSecurePath();
            return $upload;
        }
    }

    public static function uploadCourseVid($file, $userID, $folder)
    {
        $fileName = str::random(5).$userID.'-'.str_replace(' ', '', $file->getClientOriginalName());
        if(Config::isLive()){
            $file->move($folder, $fileName);
        } else {
            $file->move(public_path($folder), $fileName);
        }
        return url('').'/'.$folder.'/'.$fileName;
    }

}
