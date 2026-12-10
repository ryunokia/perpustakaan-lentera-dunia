<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminAuth implements FilterInterface
{
   public function before(RequestInterface $request, $arguments = null)
{
    if (!session()->get('logged_in') || session()->get('peran') !== 'admin') {
        return redirect()->to('/login')->with('message', 'Akses ditolak khusus admin!');
    }
}

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do nothing
    }
}