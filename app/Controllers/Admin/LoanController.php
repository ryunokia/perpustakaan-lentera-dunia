<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\LoanModel;

class LoanController extends BaseController
{
    protected LoanModel $loanModel;

    public function __construct()
    {
        $this->loanModel = new LoanModel();
    }

    public function index()
    {
        return view('admin/transaction', [
            'title' => 'Kelola Transaksi Peminjaman',
            'loans' => $this->loanModel->getLoansWithRelations(),
        ]);
    }
}