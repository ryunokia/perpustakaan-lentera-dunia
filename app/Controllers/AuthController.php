<?php

namespace App\Controllers;

use App\Models\UserModel;

class AuthController extends BaseController
{
    // Batas percobaan login: 5 kali per 60 detik untuk setiap kombinasi IP + ID login
    private const LOGIN_MAX_ATTEMPTS = 5;
    private const LOGIN_WINDOW       = 60;

    // Tujuan setelah login: admin ke panel, anggota ke beranda (landing page)
    private function homeFor(?string $peran): string
    {
        return $peran === 'admin' ? '/admin/dashboard' : '/';
    }

    public function login()
    {
        if (session()->get('logged_in')) {
            return redirect()->to($this->homeFor(session()->get('peran')));
        }
        return view('auth/login');
    }

    public function loginAdmin()
    {
        if (session()->get('logged_in')) {
            return redirect()->to($this->homeFor(session()->get('peran')));
        }
        return view('auth/login_admin');
    }

    public function attemptLogin()
    {
        if (session()->get('logged_in')) {
            return redirect()->to($this->homeFor(session()->get('peran')));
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
        $asAdmin  = $this->request->getPost('as_admin') === '1';

        // Pembatasan percobaan login (anti brute-force)
        $throttleKey = 'login_' . md5($this->request->getIPAddress() . '|' . strtolower($loginId));
        if (!service('throttler')->check($throttleKey, self::LOGIN_MAX_ATTEMPTS, self::LOGIN_WINDOW)) {
            return redirect()->back()->withInput()
                ->with('error', 'Terlalu banyak percobaan login. Silakan coba lagi dalam 1 menit.');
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
            // Halaman Login Admin hanya boleh dipakai akun berperan admin
            if ($asAdmin && $user['peran'] !== 'admin') {
                return redirect()->back()
                    ->with('error', 'Akun ini bukan akun Admin. Silakan gunakan Login Anggota.');
            }

            session()->regenerate(true);

            session()->set([
                'user_id'       => $user['id'],
                'nama'          => $user['nama'],
                'email'         => $user['email'],
                'nim'           => $user['nim'],
                'jenis_anggota' => $user['jenis_anggota'],
                'peran'         => $user['peran'],
                'logged_in'     => true,
            ]);

            if (password_needs_rehash($user['kata_sandi'], PASSWORD_DEFAULT)) {
                $userModel->update($user['id'], ['kata_sandi' => password_hash($password, PASSWORD_DEFAULT)]);
            }

            if ($user['peran'] === 'admin') {
                return redirect()->to('/admin/dashboard');
            }

            // Anggota: login pertama langsung ke beranda
            return redirect()->to('/')->with('success', 'Selamat datang, ' . $user['nama'] . '.');
        }

        return redirect()->back()->with('error', 'NIM/Email atau Kata Sandi salah.');
    }

    public function register()
    {
        if (session()->get('logged_in')) {
            return redirect()->to($this->homeFor(session()->get('peran')));
        }
        return view('auth/register');
    }

    public function attemptRegister()
    {
        if (session()->get('logged_in')) {
            return redirect()->to($this->homeFor(session()->get('peran')));
        }

        $pesanSandi = 'Kata sandi minimal 6 karakter dan harus mengandung kombinasi huruf serta angka.';

        $rules = [
            'nama'          => 'required|min_length[3]|max_length[100]',
            'email'         => 'required|valid_email|is_unique[users.email]',
            'nim'           => 'required|is_unique[users.nim]',
            'jenis_anggota' => 'required|in_list[s1,s1_skripsi,s2,s2_tesis]',
            'kata_sandi'    => [
                'rules'  => 'required|min_length[6]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]',
                'errors' => [
                    'required'    => 'Kata sandi wajib diisi.',
                    'min_length'  => $pesanSandi,
                    'regex_match' => $pesanSandi,
                ],
            ],
            'konfirmasi_kata_sandi' => [
                'rules'  => 'required|matches[kata_sandi]',
                'errors' => [
                    'required' => 'Konfirmasi kata sandi wajib diisi.',
                    'matches'  => 'Konfirmasi kata sandi tidak cocok.',
                ],
            ],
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

    public function ubahSandi()
    {
        return view('auth/ubah_sandi');
    }

    public function updatePassword()
    {
        $pesanSandi = 'Kata sandi minimal 6 karakter dan harus mengandung kombinasi huruf serta angka.';
        $rules = [
            'kata_sandi_lama' => [
                'rules'  => 'required',
                'errors' => ['required' => 'Kata sandi lama wajib diisi.'],
            ],
            'kata_sandi_baru' => [
                'rules'  => 'required|min_length[6]|regex_match[/^(?=.*[A-Za-z])(?=.*\d).+$/]',
                'errors' => [
                    'required'    => 'Kata sandi baru wajib diisi.',
                    'min_length'  => $pesanSandi,
                    'regex_match' => $pesanSandi,
                ],
            ],
            'konfirmasi_kata_sandi' => [
                'rules'  => 'required|matches[kata_sandi_baru]',
                'errors' => [
                    'required' => 'Konfirmasi kata sandi baru wajib diisi.',
                    'matches'  => 'Konfirmasi kata sandi tidak cocok.',
                ],
            ],
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $userModel = new UserModel();
        $userId = (int) session()->get('user_id');
        $user = $userModel->find($userId);

        if (!$user) {
            session()->destroy();
            return redirect()->to('/login')->with('error', 'Sesi pengguna tidak ditemukan. Silakan login kembali.');
        }

        $kataSandiLama = (string) $this->request->getPost('kata_sandi_lama');
        $kataSandiBaru = (string) $this->request->getPost('kata_sandi_baru');

        if (!password_verify($kataSandiLama, $user['kata_sandi'])) {
            return redirect()->back()->with('error', 'Kata sandi lama tidak sesuai.');
        }

        if ($kataSandiLama === $kataSandiBaru) {
            return redirect()->back()->with('error', 'Kata sandi baru harus berbeda dari kata sandi lama.');
        }

        $userModel->update($userId, [
            'kata_sandi' => password_hash($kataSandiBaru, PASSWORD_DEFAULT),
        ]);

        return redirect()->to('/password')->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/');
    }
}