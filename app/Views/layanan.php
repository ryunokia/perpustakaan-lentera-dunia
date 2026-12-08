<?= $this->extend('layouts/public') ?>

<?= $this->section('content') ?>
<main>
  <section class="view on" id="v-layanan">
    <!-- Hero Pendek -->
    <div class="hero short">
      <h1>Layanan &amp; Ketentuan Sirkulasi</h1>
      <p>Informasi tata cara pencarian koleksi, peminjaman, perpanjangan masa pinjam, serta aturan keanggotaan perpustakaan.</p>
    </div>

    <div class="body">
      <!-- 4 Kartu Jenis Layanan -->
      <div class="grid2">
        <div class="card svc keep">
          <div class="ico" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"></circle>
              <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
          </div>
          <div>
            <h3>Katalog Online (OPAC)</h3>
            <p>Pencarian buku terbuka untuk seluruh pengunjung berdasarkan judul, pengarang, kode buku, maupun kategori koleksi beserta status stok secara real-time.</p>
          </div>
        </div>

        <div class="card svc keep">
          <div class="ico" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
              <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
            </svg>
          </div>
          <div>
            <h3>Peminjaman Mandiri</h3>
            <p>Anggota masuk menggunakan ID Anggota (NIM) dan kata sandi untuk mengajukan peminjaman buku yang berstatus tersedia, kemudian diverifikasi oleh pustakawan.</p>
          </div>
        </div>

        <div class="card svc keep">
          <div class="ico" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="23 4 23 10 17 10"></polyline>
              <polyline points="1 20 1 14 7 14"></polyline>
              <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
            </svg>
          </div>
          <div>
            <h3>Perpanjangan Masa Pinjam</h3>
            <p>Perpanjangan dilakukan melalui Area Anggota maksimal <strong>1 kali</strong> (tambahan 7 hari) sebelum tanggal jatuh tempo dan selama tidak memiliki keterlambatan.</p>
          </div>
        </div>

        <div class="card svc keep">
          <div class="ico" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
          </div>
          <div>
            <h3>Keterlambatan &amp; Denda</h3>
            <p>Pengembalian yang melewati tanggal jatuh tempo dikenakan denda otomatis sebesar <strong>Rp1.000 per hari per eksemplar</strong> dan dicatat pada riwayat anggota.</p>
          </div>
        </div>
      </div>

      <!-- Alur Peminjaman 4 Langkah -->
      <div>
        <div class="row">
          <h2>Alur Peminjaman Buku</h2>
        </div>

        <div class="grid4">
          <div class="card step">
            <div class="n num">1</div>
            <div>
              <h3>Masuk Akun</h3>
              <p>Login menggunakan NIM dan kata sandi, atau daftar akun baru sebagai anggota.</p>
            </div>
          </div>

          <div class="card step">
            <div class="n num">2</div>
            <div>
              <h3>Cari di OPAC</h3>
              <p>Pilih koleksi buku yang diinginkan dan pastikan stok buku masih tersedia.</p>
            </div>
          </div>

          <div class="card step">
            <div class="n num">3</div>
            <div>
              <h3>Ajukan Pinjaman</h3>
              <p>Klik tombol Pinjam; pustakawan memverifikasi pengajuan dan stok berkurang otomatis.</p>
            </div>
          </div>

          <div class="card step">
            <div class="n num">4</div>
            <div>
              <h3>Kembalikan Tepat Waktu</h3>
              <p>Pantau jatuh tempo di Area Anggota atau lakukan perpanjangan sebelum terlambat.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Jenis Keanggotaan & Batas Peminjaman (Sesuai Tabel 1.2 Proposal) -->
      <div>
        <div class="row">
          <h2>Aturan Peminjaman Berdasarkan Jenis Keanggotaan</h2>
          <span class="small muted">Denda keterlambatan: Rp1.000 / hari / eksemplar</span>
        </div>

        <div class="tablebox">
          <div class="scroll">
            <table>
              <thead>
                <tr>
                  <th>Jenis Keanggotaan</th>
                  <th>Maksimal Pinjam</th>
                  <th>Masa Pinjam</th>
                  <th>Ketentuan Perpanjangan</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td><div class="t">S.1 (Reguler)</div></td>
                  <td class="num">4 eksemplar</td>
                  <td class="num">7 hari</td>
                  <td><span class="tag ok">1 kali (7 hari)</span></td>
                </tr>
                <tr>
                  <td><div class="t">S.1 (Skripsi)</div></td>
                  <td class="num">8 eksemplar</td>
                  <td class="num">21 hari</td>
                  <td><span class="tag soft">Tidak dapat diperpanjang</span></td>
                </tr>
                <tr>
                  <td><div class="t">S.2 (Reguler)</div></td>
                  <td class="num">6 eksemplar</td>
                  <td class="num">7 hari</td>
                  <td><span class="tag ok">1 kali (7 hari)</span></td>
                </tr>
                <tr>
                  <td><div class="t">S.2 (Tesis)</div></td>
                  <td class="num">10 eksemplar</td>
                  <td class="num">21 hari</td>
                  <td><span class="tag soft">Tidak dapat diperpanjang</span></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>
<?= $this->endSection() ?>