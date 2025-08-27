<?php
namespace App\Http\Controllers;
use Exception;

class SampleController extends Controller
{
    public function index()
    {
        return response()->json([
            'message' => 'Welcome to the TestLog API',
        ]);
    }
}
