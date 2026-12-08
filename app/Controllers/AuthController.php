<?php

namespace App\Controllers;

use App\Models\UserModel;

class AuthController extends BaseController
{
    // Batas percobaan login: 5 kali per 60 detik untuk setiap kombinasi IP + ID login
    private const LOGIN_MAX_ATTEMPTS = 5;
    private const LOGIN_WINDOW       = 60;

    public function login()
    {
        if (session()->get('logged_in')) {
            if (session()->get('peran') === 'admin') {
                return redirect()->to('/admin/dashboard');
            }
            return redirect()->to('/dashboard');
        }
        return view('auth/login');
    }

    public function attemptLogin()
    {
        if (session()->get('logged_in')) {
            if (session()->get('peran') === 'admin') {
                return redirect()->to('/admin/dashboard');
            }
            return redirect()->to('/dashboard');
        }

        $rules = [
            'login_id'   => 'required|max_length[100]',
            'kata_sandi' => 'required',
        ];
        $messages = [
            'login_id'   => ['required' => 'ID anggota (NIM) wajib diisi.'],
            'kata_sandi' => ['required' => 'Kata sandi wajib diisi.'],
        ];

        if (!$this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $loginId  = trim((string) $this->request->getPost('login_id')); 
        $password = (string) $this->request->getPost('kata_sandi');

        // Pembatasan percobaan login (anti brute-force)
        $throttleKey = 'login_' . md5($this->request->getIPAddress() . '|' . strtolower($loginId));
        if (!service('throttler')->check($throttleKey, self::LOGIN_MAX_ATTEMPTS, self::LOGIN_WINDOW)) {
            return redirect()->back()->withInput()
                ->with('error', 'Terlalu banyak percobaan login. Silakan coba lagi dalam 1 menit.');
        }

        // Pengecekan login hardcode admin
        if ($loginId === 'admin' && $password === 'admin01') {
            session()->regenerate(true);
            session()->set([
                'logged_in' => true,
                'peran'     => 'admin', // Diubah dari 'role' menjadi 'peran' agar sinkron dengan filter
                'nama'      => 'Administrator Perpustakaan',
                'message'   => 'Anda masuk sebagai admin'
            ]);
            return redirect()->to('/admin/dashboard');
        }

        $userModel = new UserModel();
        $user = $userModel->groupStart()
                            ->where('email', $loginId)
                            ->orWhere('nim', $loginId)
                            ->groupEnd()
                            ->first();

        $hash  = $user['kata_sandi'] ?? '$2y$10$ke/Y9yB62GqigIXYyL.CduQ2HYQKZWVaT52P8gb6RZNR5wCuVcpTe';
        $valid = password_verify($password, $hash);

        if ($user && $valid) {
            session()->regenerate(true);

            session()->set([
                'user_id'       => $user['id'],
                'nama'          => $user['nama'],
                'email'         => $user['email'],
                'nim'           => $user['nim'],
                'jenis_anggota' => $user['jenis_anggota'],
                'peran'         => $user['peran'], // Menyimpan peran dari database (misal: 'admin' atau 'anggota')
                'logged_in'     => true,
            ]);

            if (password_needs_rehash($user['kata_sandi'], PASSWORD_DEFAULT)) {
                $userModel->update($user['id'], ['kata_sandi' => password_hash($password, PASSWORD_DEFAULT)]);
            }

            // Arahkan otomatis berdasarkan peran user
            if ($user['peran'] === 'admin') {
                return redirect()->to('/admin/dashboard');
            }

            return redirect()->to('/dashboard');
        }

        return redirect()->back()->with('error', 'NIM/Email atau Kata Sandi salah.');
    }

    public function register()
    {
        if (session()->get('logged_in')) {
            return redirect()->to('/dashboard');
        }
        return view('auth/register');
    }

    public function attemptRegister()
    {
        if (session()->get('logged_in')) {
            return redirect()->to('/dashboard');
        }

        $rules = [
            'nama'          => 'required|min_length[3]|max_length[100]',
            'email'         => 'required|valid_email|is_unique[users.email]',
            'nim'           => 'required|is_unique[users.nim]',
            'jenis_anggota' => 'required|in_list[s1,s1_skripsi,s2,s2_tesis]',
            'kata_sandi'    => 'required|min_length[6]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userModel = new UserModel();
        $userModel->save([
            'nama'          => $this->request->getPost('nama'),
            'email'         => $this->request->getPost('email'),
            'nim'           => $this->request->getPost('nim'),
            'jenis_anggota' => $this->request->getPost('jenis_anggota'),
            'kata_sandi'    => password_hash($this->request->getPost('kata_sandi'), PASSWORD_DEFAULT),
            'peran'         => 'anggota',
        ]);

        return redirect()->to('/login')->with('success', 'Registrasi berhasil! Silakan login.');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login');
    }
}