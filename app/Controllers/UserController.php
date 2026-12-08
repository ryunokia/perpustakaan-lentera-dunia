<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\LoanModel;

class UserController extends BaseController
{
    protected UserModel $userModel;
    protected LoanModel $loanModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->loanModel = new LoanModel();
    }

    public function index()
    {
        return view('users/index', [
            'title' => 'Manajemen Pengguna',
            'users' => $this->userModel->orderBy('id', 'DESC')->findAll(),
        ]);
    }

    public function create()
    {
        return view('users/create', ['title' => 'Tambah Pengguna']);
    }

    public function store()
    {
        $rules = [
            'nama'          => 'required|min_length[3]',
            'email'         => 'required|valid_email|is_unique[users.email]',
            'nim'           => 'required|is_unique[users.nim]',
            'kata_sandi'    => 'required|min_length[6]',
            'jenis_anggota' => 'required|in_list[s1,s1_skripsi,s2,s2_tesis]',
            'peran'         => 'required|in_list[anggota,admin]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $this->userModel->save([
            'nama'          => $this->request->getPost('nama'),
            'email'         => $this->request->getPost('email'),
            'nim'           => $this->request->getPost('nim'),
            'kata_sandi'    => password_hash($this->request->getPost('kata_sandi'), PASSWORD_DEFAULT),
            'jenis_anggota' => $this->request->getPost('jenis_anggota'),
            'peran'         => $this->request->getPost('peran'),
        ]);

        return redirect()->to('/users')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $user = $this->userModel->find($id);
        if (!$user) {
            return redirect()->to('/users')->with('error', 'Data pengguna tidak ditemukan.');
        }
        return view('users/edit', [
            'title' => 'Edit Pengguna',
            'user'  => $user,
        ]);
    }

    public function update($id)
    {
        if (!$this->userModel->find($id)) {
            return redirect()->to('/users')->with('error', 'Data pengguna tidak ditemukan.');
        }

        $rules = [
            'nama'          => 'required|min_length[3]',
            'email'         => "required|valid_email|is_unique[users.email,id,{$id}]",
            'nim'           => "required|is_unique[users.nim,id,{$id}]",
            'jenis_anggota' => 'required|in_list[s1,s1_skripsi,s2,s2_tesis]',
            'peran'         => 'required|in_list[anggota,admin]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        // Admin tidak boleh menurunkan perannya sendiri (mencegah sistem tanpa admin)
        if ((int) $id === (int) session()->get('user_id') && $this->request->getPost('peran') !== 'admin') {
            return redirect()->back()->withInput()
                ->with('error', 'Anda tidak dapat mengubah peran akun Anda sendiri menjadi Anggota.');
        }

        $data = [
            'nama'          => $this->request->getPost('nama'),
            'email'         => $this->request->getPost('email'),
            'nim'           => $this->request->getPost('nim'),
            'jenis_anggota' => $this->request->getPost('jenis_anggota'),
            'peran'         => $this->request->getPost('peran'),
        ];

        if ($this->request->getPost('kata_sandi')) {
            $data['kata_sandi'] = password_hash($this->request->getPost('kata_sandi'), PASSWORD_DEFAULT);
        }

        $this->userModel->update($id, $data);
        return redirect()->to('/users')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function delete($id)
    {
        // Tidak boleh menghapus akun yang sedang dipakai login
        if ((int) $id === (int) session()->get('user_id')) {
            return redirect()->to('/users')->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        // FK ON DELETE RESTRICT: pengguna yang punya riwayat peminjaman tidak boleh dihapus
        if ($this->loanModel->where('pengguna_id', $id)->countAllResults() > 0) {
            return redirect()->to('/users')
                ->with('error', 'Pengguna tidak dapat dihapus karena masih memiliki riwayat peminjaman.');
        }

        $this->userModel->delete($id);
        return redirect()->to('/users')->with('success', 'Pengguna berhasil dihapus.');
    }
}