<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use App\Traits\APIResponse;
use App\Traits\FileUploadTrait;

class ApiController extends Controller
{
    use AuthorizesRequests, ValidatesRequests, APIResponse, FileUploadTrait;
}