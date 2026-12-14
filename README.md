# Patungan

Aplikasi web untuk membagi tagihan makan bersama dari foto struk. Host memotret struk, AI membaca itemnya, host mengecek angkanya, lalu membagikan satu link. Tiap teman memilih apa yang dia makan, dan Patungan menghitung bagian masing-masing, termasuk pajak, service, dan diskon secara proporsional.

Tanpa akun dan tanpa login: host dikenali dari link rahasianya, teman dari cookie di HP-nya.

## Fitur

- Foto struk dibaca otomatis oleh Gemini, atau isi item secara manual.
- Koreksi struk: angkanya harus cocok dengan total sebelum link bisa dibuat.
- Satu menu bisa dibagi beberapa orang.
- Tagihan bisa dikunci, lalu host menandai siapa yang sudah lunas.
- Info cara bayar ditulis bebas oleh host.
- Foto struk dihapus begitu link dibuat, dan tagihan dihapus otomatis setelah 30 hari tanpa perubahan.

## Stack

Laravel 13, Inertia 3, React 19, TypeScript, Tailwind 4, shadcn/ui, Pest. Di laptop memakai SQLite; di [Laravel Cloud](https://cloud.laravel.com) memakai MySQL, bucket privat, dan managed queue.

## Menjalankan di laptop

Butuh PHP 8.3+, Composer, dan Node 22.

```
composer setup
composer dev
```

`composer setup` menyiapkan `.env`, database SQLite, dan aset frontend. `composer dev` menjalankan server, queue worker, log, dan Vite sekaligus.

Untuk membaca foto struk, isi `GEMINI_API_KEY` di `.env` dengan key dari [Google AI Studio](https://aistudio.google.com/apikey). Tanpa key, foto tetap bisa diunggah, tetapi itemnya diisi manual.

## Tes

```
composer ci:check
```

Perintah ini menjalankan lint dan format frontend, cek tipe TypeScript, Pint, PHPStan, dan semua tes Pest. Tes tidak pernah memanggil Gemini sungguhan. GitHub Actions menjalankan hal yang sama di SQLite dan MySQL.

## Dokumen

- [docs/rancangan.md](docs/rancangan.md): rancangan lengkap, mulai dari aturan hitung, alur, sampai keamanan.
- [docs/deploy.md](docs/deploy.md): checklist deploy ke Laravel Cloud.
