# Deploy ke Laravel Cloud

Checklist untuk memasang Patungan di [Laravel Cloud](https://cloud.laravel.com). Semua langkah di dashboard dikerjakan pemilik proyek sendiri, karena menyangkut akun, pembayaran, dan push.

Nama menu di dashboard bisa sedikit berbeda dari yang tertulis di sini. Yang penting adalah bagian yang dipasang.

## Yang sudah diurus kode

Saat aplikasi berjalan di Laravel Cloud, Laravel (`Illuminate\Foundation\CloudBootstrapper`) otomatis:

- memakai **bucket** yang dipasang sebagai disk penyimpanan, sehingga `Storage::` menyimpan foto struk ke sana. Paket `league/flysystem-aws-s3-v3` dibutuhkan karena bucket Cloud berbicara dengan bahasa S3. Ini bukan layanan Amazon.
- menyambungkan **managed queue** (`QUEUE_CONNECTION=cloud`), lewat paket `aws/aws-sdk-php`.
- mempercayai **proxy** Cloud, sehingga batas 5 foto per jam dihitung per pengunjung, bukan untuk semua orang sekaligus (lihat `tests/Feature/BehindProxyTest.php`).

Di laptop semuanya tetap seperti biasa: SQLite, antrian `database`, dan foto di `storage/app/private`.

## 1. Sebelum mulai

- [ ] `composer ci:check` lulus.
- [ ] Semua perubahan sudah di-commit.
- [ ] `.env` tidak ikut Git (`git check-ignore .env` menampilkan `.env`). API key hanya ada di `.env` dan di pengaturan Cloud.

## 2. GitHub

- [ ] Buat repository baru di GitHub.
- [ ] Hubungkan dan push:

    ```
    git remote add origin https://github.com/<nama-kamu>/<nama-repo>.git
    git push -u origin main
    ```

- [ ] Di tab **Actions**, workflow `tests` lulus untuk SQLite dan MySQL.

## 3. Akun dan aplikasi di Laravel Cloud

- [ ] Buat akun dan pilih paket. Cek harga terbaru di [halaman harga](https://cloud.laravel.com/docs/pricing) sebelum memasukkan data pembayaran.
- [ ] Hubungkan akun GitHub, lalu buat aplikasi baru dari repository tadi, branch `main`.
- [ ] Pilih region yang paling dekat dengan Indonesia.

## 4. Pasang bagian-bagiannya di environment

- [ ] **Database:** Laravel MySQL, ukuran terkecil yang bisa tidur saat sepi (hibernate/scale to zero).
- [ ] **Bucket:** visibility **private**, dan jadikan disk bawaan. Foto struk tidak boleh bisa dibuka publik.
- [ ] **Queue:** tambahkan managed queue.
- [ ] **Scheduler:** nyalakan di pengaturan compute aplikasi. Tanpa ini, tagihan lama tidak pernah dihapus (`model:prune` setiap jam 03.00 WIB, lihat `routes/console.php`).

## 5. Environment variables

- [ ] `GEMINI_API_KEY`: salin dari `.env` di laptop. Jangan pernah menaruhnya di file yang ikut Git.
- [ ] `GEMINI_MODEL`: opsional. Bawaannya `gemini-3.5-flash-lite` (lihat `config/services.php`).
- [ ] Pastikan `APP_ENV=production` dan `APP_DEBUG=false`.

Variabel untuk database, bucket, dan queue diisi otomatis oleh Cloud. Setelah mengubah variabel, deploy ulang supaya berlaku.

## 6. Build dan deploy

- [ ] **Build commands** berisi `composer install --no-dev` serta `npm ci` dan `npm run build`. File route Wayfinder (`resources/js/wayfinder`) tidak ikut Git; file itu dibuat saat `npm run build` dan butuh PHP. Cek di log build bahwa langkah ini lulus.
- [ ] **Deploy commands** berisi `php artisan migrate --force`.
- [ ] Tekan **Deploy**, lalu tunggu sampai selesai.

## 7. Cek setelah live

- [ ] Buat tagihan manual sampai link patungan jadi, lalu buka link itu dari HP lain dan pilih item.
- [ ] Foto struk asli dari HP. Fotonya terbaca Gemini dan sampai di halaman Koreksi.
    - Kalau muncul "Foto struk gagal diunggah", batas ukuran upload di Cloud lebih kecil dari foto. Biasanya foto sudah diperkecil browser jadi sekitar 300 KB.
    - Kalau muncul "Struk tidak terbaca otomatis", cari `A receipt photo could not be read` di log Cloud. Alasannya tertulis di sana, misalnya API key salah atau kuota habis.
- [ ] Setelah link patungan dibuat, foto struk tidak bisa dibuka lagi (dihapus dari bucket).
- [ ] **Batas per pengunjung:** unggah 6 foto lewat Wi-Fi sampai muncul "Batas baca struk tercapai", lalu coba dari data seluler. Dari data seluler harus tetap bisa. Kalau ikut terblokir, proxy belum terbaca dengan benar.
- [ ] Keesokan harinya, cek log scheduler: `model:prune` jalan jam 03.00 WIB.

Tagihan uji coba tidak perlu dihapus manual; semuanya terhapus sendiri setelah 30 hari tanpa perubahan.
