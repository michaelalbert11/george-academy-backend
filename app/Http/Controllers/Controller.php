<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    public function randomnumberGenerate()
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < 5; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        $pin = mt_rand(1000000, 9999999) . $randomString;
        $string = str_shuffle($pin);
        return $string;
    }

    public function randompasswordGenerate()
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ@!#$*';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < 6; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        $pin = mt_rand(10000, 99999) . $randomString;
        $string = str_shuffle($pin);
        return $string;
    }
}
