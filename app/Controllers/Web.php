<?php

namespace App\Controllers;

class Web extends BaseController
{
    public function leads()
    {
        return view('leads');
    }

    public function import()
    {
        return view('import');
    }
}
