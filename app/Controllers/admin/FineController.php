<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\FineModel;

class FineController extends BaseController
{
    public function index()
    {
        return view('admin/fines', [
            'title' => 'Manajemen Denda & Keterlambatan',
            'fines' => (new FineModel())->getFinesDetail(),
        ]);
    }
}