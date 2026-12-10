<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\LoanModel;
use App\Models\UserModel;

class UserController extends BaseController
{
    protected UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function index()
    {
        return view('admin/users', [
            'title' => 'Kelola Pengguna & Hak Akses',
            'users' => $this->userModel->orderBy('id', 'DESC')->paginate(10),
            'pager' => $this->userModel->pager,
        ]);
    }

    public function create()
    {
        return view('admin/user_form', ['title' => 'Tambah Pengguna']);
    }

    public function store()
    {
        if (!$this->validate([
            'nama' => 'required|min_length[3]|max_length[100]',
            'email' => 'required|valid_email|max_length[100]|is_unique[users.email]',
            'nim' => 'required|max_length[20]|is_unique[users.nim]',
            'kata_sandi' => 'required|min_length[6]',
            'jenis_anggota' => 'required|in_list[s1,s1_skripsi,s2,s2_tesis]',
            'peran' => 'required|in_list[anggota,admin]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = $this->userData();
        $data['kata_sandi'] = password_hash((string) $this->request->getPost('kata_sandi'), PASSWORD_DEFAULT);

        if (!$this->userModel->save($data)) {
            log_message('error', 'Gagal menambahkan pengguna: ' . json_encode($this->userModel->errors()));
            return redirect()->back()->withInput()->with('error', 'Pengguna gagal disimpan.');
        }

        return redirect()->to('/admin/users')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $user = $this->userModel->find($id);
        if (!$user) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        return view('admin/user_form', [
            'title' => 'Edit Pengguna',
            'user' => $user,
        ]);
    }

    public function update(int $id)
    {
        if (!$this->userModel->find($id)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pengguna tidak ditemukan.');
        }

        if (!$this->validate([
            'nama' => 'required|min_length[3]|max_length[100]',
            'email' => "required|valid_email|max_length[100]|is_unique[users.email,id,{$id}]",
            'nim' => "required|max_length[20]|is_unique[users.nim,id,{$id}]",
            'kata_sandi' => 'permit_empty|min_length[6]',
            'jenis_anggota' => 'required|in_list[s1,s1_skripsi,s2,s2_tesis]',
            'peran' => 'required|in_list[anggota,admin]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ((int) $id === (int) session()->get('user_id') && $this->request->getPost('peran') !== 'admin') {
            return redirect()->back()->withInput()->with('error', 'Anda tidak dapat menurunkan peran akun sendiri.');
        }

        $data = $this->userData();
        $password = (string) $this->request->getPost('kata_sandi');
        if ($password !== '') {
            $data['kata_sandi'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if (!$this->userModel->update($id, $data)) {
            log_message('error', 'Gagal memperbarui pengguna ' . $id . ': ' . json_encode($this->userModel->errors()));
            return redirect()->back()->withInput()->with('error', 'Perubahan pengguna gagal disimpan.');
        }

        return redirect()->to('/admin/users')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        if (!$this->userModel->find($id)) {
            return redirect()->to('/admin/users')->with('error', 'Pengguna tidak ditemukan.');
        }

        if ((int) $id === (int) session()->get('user_id')) {
            return redirect()->to('/admin/users')->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        if ((new LoanModel())->where('pengguna_id', $id)->countAllResults() > 0) {
            return redirect()->to('/admin/users')->with('error', 'Pengguna tidak dapat dihapus karena memiliki riwayat peminjaman.');
        }

        if (!$this->userModel->delete($id)) {
            log_message('error', 'Gagal menghapus pengguna ' . $id . ': ' . json_encode($this->userModel->errors()));
            return redirect()->to('/admin/users')->with('error', 'Pengguna gagal dihapus.');
        }

        return redirect()->to('/admin/users')->with('success', 'Pengguna berhasil dihapus.');
    }

    private function userData(): array
    {
        return [
            'nama' => trim((string) $this->request->getPost('nama')),
            'email' => trim((string) $this->request->getPost('email')),
            'nim' => trim((string) $this->request->getPost('nim')),
            'jenis_anggota' => (string) $this->request->getPost('jenis_anggota'),
            'peran' => (string) $this->request->getPost('peran'),
        ];
    }
}
