<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Filter RBAC (Role-Based Access Control).
 *
 * Pemakaian pada route:
 *   ['filter' => 'role:admin']
 *   ['filter' => 'role:admin,anggota']
 *
 * Jika tidak ada peran yang disebutkan, akses ditolak (fail closed).
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (!$session->get('logged_in')) {
            return redirect()->to('/login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $allowedRoles = $arguments ?? [];

        if (!in_array($session->get('peran'), $allowedRoles, true)) {
            return redirect()->to(rtrim(base_url(), '/') . '/#anggota')
                             ->with('error', 'Anda tidak memiliki hak akses untuk membuka halaman tersebut.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Tidak ada aksi setelah request
    }
}
