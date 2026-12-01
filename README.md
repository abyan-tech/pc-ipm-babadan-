# Portal Informasi dan Administrasi PC IPM Babadan

Portal Laravel untuk informasi dan administrasi PC Ikatan Pelajar Muhammadiyah Babadan. Registrasi peserta memerlukan verifikasi manual sebelum akses peserta diberikan.

## Kebutuhan lokal

- PHP 8.3 dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, dan `zip`.
- Composer 2.
- Node.js dan npm.
- MySQL dari Laragon.

## Setup pertama di Windows/Laragon

Jalankan perintah dari folder `C:\laragon\www\PC_IPM_Babadan`:

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

Jika Composer tidak tersedia di `PATH`, gunakan `C:\laragon\bin\composer\composer.bat`.

Buat database kosong pada MySQL Laragon:

```sql
CREATE DATABASE pc_ipm_babadan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env` dengan konfigurasi Laragon, lalu jalankan:

```powershell
php artisan migrate
php artisan db:seed
php artisan storage:link
npm run build
```

Seeder membuat preset izin dan meminta nama, email, username, serta password superadmin awal melalui terminal. Password dimasukkan tanpa ditampilkan dan wajib minimal 12 karakter. Alternatifnya, nilai dapat disetel melalui `INITIAL_SUPERADMIN_NAME`, `INITIAL_SUPERADMIN_EMAIL`, `INITIAL_SUPERADMIN_USERNAME`, dan `INITIAL_SUPERADMIN_PASSWORD` di `.env`. Jangan masukkan kredensial ke source code atau commit `.env`.

Untuk menjalankan aplikasi:

```powershell
php artisan serve
```

Buka alamat yang ditampilkan Artisan. Untuk virtual host Laragon, sesuaikan `APP_URL` di `.env` dengan domain lokal yang digunakan.

## Tahap fondasi saat ini

- Role backend: `superadmin`, `admin`, dan `participant`.
- Dashboard admin dan peserta dilindungi middleware role; dashboard peserta juga memerlukan status `approved`.
- Preset izin operator dapat dikombinasikan dengan override per akun. `votes.view_details` ditandai khusus superadmin dan ditolak oleh pemeriksaan izin admin/operator.
- Registrasi publik membuat akun peserta berstatus menunggu verifikasi; role dan status ditetapkan backend.
- Akun dibuat melalui seeder lokal; tidak ada kredensial default yang ditanamkan di aplikasi.

## Tahap 2: periode kepengurusan

- Periode baru disimpan sebagai `draft`.
- Hanya akun yang memiliki izin `periods.manage` dapat mengelola periode; superadmin selalu memiliki izin ini.
- Mengaktifkan draft baru mengarsipkan periode aktif sebelumnya dalam satu transaksi. Database juga membatasi hanya satu periode aktif.
- Periode aktif dapat dinonaktifkan ke arsip. Arsip dapat diaktifkan kembali; periode aktif sebelumnya otomatis menjadi arsip dan hanya satu periode dapat aktif.
- Periode arsip tidak dapat diedit sebelum diaktifkan kembali.
- Superadmin/operator berizin dapat menghapus periode apa pun. Penghapusan permanen mencakup bidang, anggota, program kerja, foto, dan dokumen terkait serta dicatat pada `activity_logs`.
- Setiap perubahan periode dicatat pada `activity_logs`.

## Tahap 3: profil dan konten organisasi

- Profil publik dikelola dari dashboard dan disimpan sebagai satu baris pengaturan website.
- Bidang, anggota, dan program kerja terhubung ke periode kepengurusan. Relasi database mencegah anggota atau program kerja tertaut ke bidang dari periode yang berbeda.
- Operator memerlukan izin backend yang sesuai: `organization.manage`, `members.manage`, `programs.manage`, atau `website.settings.manage`. Superadmin memiliki akses penuh; izin pengaturan profil website dapat diberikan per akun.
- Data periode draft tidak ditampilkan kepada publik. Data periode aktif ditampilkan secara default, dan periode arsip dapat dipilih sebagai dokumentasi.
- Konten dalam periode arsip tidak dapat dibuat, diubah, atau dihapus sampai periode diaktifkan kembali. Jika periode dihapus secara eksplisit, konten dan media terkait ikut terhapus permanen.
- Program kerja hanya ditampilkan kepada publik jika diterbitkan. Dokumen disimpan privat dan hanya dapat diunduh operator berizin atau pengunjung jika program telah dipublikasikan.
- Foto anggota dan peserta menerima JPG, PNG, atau WebP maksimal 20 MB. Foto peserta dan dokumentasi program kerja disimpan privat; foto peserta hanya dapat dilihat operator verifikasi.
- Jalankan `php artisan storage:link` agar foto anggota pada disk `public` dapat disajikan oleh web server.
- Halaman publik: `/`, `/profil`, `/struktur`, dan `/program-kerja`. Jika konten belum diisi, halaman menampilkan keterangan kosong dan tidak membuat data contoh.

## Tahap 4: registrasi dan verifikasi peserta

- Form registrasi meminta nama, email, password, WhatsApp, asal ranting/sekolah, serta foto opsional. NIA/nomor identitas organisasi bersifat opsional.
- Akun baru selalu dibuat sebagai `participant` dengan status `pending`; nilai role atau status dari request tidak dipercaya. Peserta belum dapat masuk ke area layanan sampai disetujui.
- Operator Verifikasi dengan izin `participants.view` dapat melihat data yang diperlukan untuk pemeriksaan. Izin `participants.verify` diperlukan untuk menyetujui atau menolak.
- Penolakan wajib menyertakan alasan. Peserta yang ditolak dapat memperbarui data dan mengirim ulang; status kembali `pending`, alasan dan riwayat sebelumnya tetap tercatat dalam riwayat verifikasi.
- Kata sandi tidak ditampilkan dalam dashboard. Identitas, WhatsApp, asal, foto profil, dan alasan penolakan disembunyikan dari serialisasi umum model pengguna.
- Dashboard peserta yang belum disetujui diarahkan ke halaman status. Peserta terverifikasi dapat masuk ke dashboard peserta; seluruh peserta terverifikasi menjadi pemilih otomatis saat pemilihan dibuka.

## Tahap 5: dokumen LPJ

- Dokumen LPJ terhubung ke periode kepengurusan dan disimpan privat. Berkas yang didukung adalah PDF maksimal 20 MB.
- Operator dengan izin `lpj.manage` dapat mengunggah, menerbitkan, mengubah, dan menghapus dokumen. Dokumen pada periode arsip bersifat read-only; mengaktifkan kembali periode membuka pengelolaan dokumennya.
- Operator dengan izin `lpj.review` dapat membaca dokumen administrasi dan menambahkan catatan pemeriksaan internal. Catatan tidak ditampilkan kepada peserta.
- Hanya dokumen berstatus terbit yang dapat dilihat dan diunduh peserta yang sudah terverifikasi. Peserta pending/ditolak dan pengunjung tanpa login tidak dapat mengakses berkas.
- Penghapusan periode juga menghapus berkas LPJ privat dan catatan pemeriksaannya; penghapusan dicatat pada `activity_logs`.

## Tahap 6: MUSYCAB dan pemilihan formatur

- Data MUSYCAB dan kandidat terhubung ke periode kepengurusan. Periode arsip read-only; periode tidak dapat diarsipkan, diaktifkan ulang, atau dihapus ketika ada pemilihan yang masih terbuka.
- Operator dengan izin `musycab.manage`, `candidates.manage`, dan `elections.manage` mengelola kegiatan, kandidat, konfigurasi, dan pembukaan/penutupan pemilihan.
- Semua peserta berstatus terverifikasi otomatis berhak memilih saat pemilihan terbuka. Tiap peserta dapat mengirim satu suara final; suara tidak dapat diubah.
- Batas pilihan per peserta dan jumlah kursi formatur diatur untuk tiap pemilihan. Sistem hanya menerima kandidat yang terdaftar pada pemilihan tersebut.
- Operator berizin dapat melihat rekap agregat setelah pemilihan ditutup dan memublikasikannya. Peserta hanya dapat melihat hasil setelah hasil dipublikasikan.
- Jika terjadi seri yang memengaruhi kursi terakhir, superadmin memilih kandidat terpilih dan wajib mencatat alasan sebelum hasil dapat dipublikasikan.
- Rincian pilihan setiap peserta hanya tersedia pada halaman khusus superadmin dengan izin `votes.view_details`; halaman maupun endpoint tersebut tidak dapat diakses admin/operator.

## Tahap 7: akun admin/operator

- Hanya superadmin yang dapat membuka menu dan endpoint pengelolaan akun admin/operator.
- Superadmin dapat membuat akun admin dengan preset awal, memperbarui nama, email, username, dan password, serta menambah atau mencabut preset kapan saja.
- Izin individual dapat disetel sebagai izinkan/tolak. Menghapus override membuat akses kembali mengikuti preset yang dimiliki akun.
- Superadmin dapat menghapus akun operator secara permanen. Riwayat aktivitas dipertahankan dengan relasi pemilik dikosongkan.
- `votes.view_details` tidak ditampilkan dalam pengaturan izin individual dan tetap ditolak backend, termasuk jika data izin/preset berubah secara tidak sengaja.
- Akun peserta tidak dapat dikelola melalui halaman ini; registrasi publik tetap hanya membuat akun peserta menunggu verifikasi.

## Pengujian

Tes menggunakan SQLite in-memory agar tidak mengubah database MySQL lokal:

```powershell
php artisan test
npm run build
```
