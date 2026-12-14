# Rancangan: Patungan

Aplikasi untuk membagi tagihan makan bareng dari foto struk. Dokumen ini adalah hasil sesi perencanaan dan menggantikan `Rancangan-Patungan.md` versi awal.

## 1. Tujuan

Orang yang menalangi makan bareng bisa memfoto struk, membagikan link, lalu tahu siapa harus bayar berapa dan siapa yang sudah lunas.

Proyek ini juga untuk portofolio dan sarana belajar: kodenya harus bersih, mudah dipahami, punya tes, dan bisa dicoba online.

**Berhasil kalau:**

- Dari upload sampai link siap dibagikan cukup beberapa menit.
- Teman bisa ikut lewat HP tanpa daftar.
- Jumlah tagihan semua orang sama persis dengan total struk, sampai rupiah terakhir.

**Gagal kalau:**

- Hasil baca AI dipakai tanpa bisa dikoreksi.
- Aplikasi tidak bisa dipakai saat AI sedang gagal.

## 2. Cakupan versi 1

**Dikerjakan:** upload struk, baca otomatis, input dan koreksi manual, link patungan, pilih item, menu dibagi beberapa orang, pajak/service/diskon proporsional, total per orang, kunci tagihan, status lunas, info cara bayar (teks bebas), host mengelola peserta, pembersihan data otomatis.

**Belum dikerjakan:** real-time, gabung beberapa struk, login, riwayat, QRIS, integrasi WhatsApp, payment gateway, mode gelap, multi-bahasa.

## 3. Tech stack

| Bagian            | Pilihan                                                            |
| ----------------- | ------------------------------------------------------------------ |
| Backend           | Laravel 13                                                         |
| Frontend          | Inertia 3 + React 19 + TypeScript                                  |
| Styling           | Tailwind 4 + shadcn/ui (dari starter kit resmi)                    |
| Route di frontend | Wayfinder (bawaan starter kit)                                     |
| Database          | SQLite di laptop, MySQL di Laravel Cloud                           |
| Antrian           | Laravel Queue: driver `database` di laptop, managed queue di Cloud |
| Penyimpanan foto  | Disk lokal di laptop, object storage privat di Laravel Cloud       |
| AI                | Gemini Flash (kuota gratis), dibungkus interface `ReceiptReader`   |
| Tes               | Pest                                                               |
| CI                | GitHub Actions: tes di SQLite **dan** MySQL                        |
| Deploy            | Laravel Cloud (tanpa Docker, tanpa VPS)                            |

Login dari starter kit (Fortify, halaman auth, dashboard, settings) dibuang.

## 4. Peran dan identitas

- **Host** (yang menalangi) mengelola tagihan lewat **link rahasia**. Link ini ditampilkan sekali setelah tagihan dibuat, disertai peringatan "Simpan link ini" dan tombol salin, lalu juga disimpan di cookie browser host. Cookie yang sama membuat host dikenali sebagai peserta di halaman patungan. Tidak ada cara pemulihan lain.
- **Peserta** masuk lewat link patungan. Kolom nama sudah terisi saran "Tamu N" dan bisa diganti. Nama kembar otomatis diberi angka ("Budi 2"). Peserta dikenali **hanya lewat cookie**. Kalau cookie hilang, host yang membereskan dari halaman Kelola.
- **Host juga peserta.** Host otomatis terdaftar dengan nama yang diisi di Beranda, dan memilih itemnya lewat halaman Patungan yang sama.

## 5. Halaman

Semua halaman dirancang untuk HP dulu (lebar sekitar 375px). Di desktop cukup dibuat lebih lebar.

1. **Beranda:** judul aplikasi dan satu kalimat penjelasan, kolom "Judul acara" dan "Namamu", satu kotak besar **Foto / pilih struk** (di HP bisa langsung membuka kamera), tautan kecil "atau isi manual", dan catatan kecil bahwa foto diproses oleh Gemini.
2. **Menunggu:** foto struk dan animasi loading sederhana. Halaman mengecek ke server setiap 2 detik, lalu pindah ke Koreksi kalau sudah selesai. Kalau gagal atau lebih dari sekitar 60 detik, muncul pesan dan tombol "Isi manual saja".
3. **Koreksi struk:** foto struk kecil yang membesar saat diketuk; daftar item (nama, jumlah, harga, tombol hapus, "+ Tambah item"); kolom Service, Pajak, Diskon, Pembulatan, dan Total struk. Kotak ringkasan berwarna hijau kalau angkanya cocok dan kuning kalau tidak, dengan pesan spesifik seperti "kurang Rp2.000". Tombol "Buat link patungan" baru aktif kalau angkanya cocok.
4. **Patungan:** isi nama kalau belum gabung. Setiap item tampil sebagai kartu yang diketuk untuk memilih. Kartu yang dipilih diberi pinggiran indigo dan centang, dengan inisial siapa saja yang juga memilihnya dan keterangan seperti "÷3 = Rp6.667". Di bawah layar ada bilah tetap "Tagihanmu: Rp…" yang berubah langsung setiap ketukan, dan semua pilihan disimpan sekaligus dengan tombol **Simpan**. Setelah tagihan dikunci, info cara bayar ditampilkan. Perubahan orang lain baru terlihat setelah halaman dimuat ulang.
5. **Kelola (host):** dari atas ke bawah:
    - Judul, status tagihan, dan total struk.
    - Tombol **Bagikan link**, yang membuka menu bagikan bawaan HP. Kalau browser tidak mendukung, tombolnya menyalin link.
    - Tombol **Pilih itemku**.
    - Bagian **Belum diambil**, yang disembunyikan kalau sudah kosong.
    - Daftar peserta: nama, total, dan centang Lunas, dengan menu ⋯ berisi "Pilih item untuknya" dan "Hapus". Host juga bisa menambah peserta.
    - Kolom info cara bayar.
    - Tombol tetap di bawah layar: **Kunci tagihan** atau **Buka kunci**.

## 6. Gaya visual

- Satu warna utama **indigo**, hanya untuk tombol utama dan nominal penting. Hijau dipakai untuk "Lunas" dan cocok, kuning untuk peringatan.
- Latar abu-abu muda, kartu putih dengan sudut membulat, bayangan tipis atau tanpa bayangan, dan banyak ruang kosong.
- Font **Poppins**, dengan angka yang lebarnya sama (_tabular numbers_) untuk rupiah. Angka rupiah dibuat paling besar dan tebal.
- Tidak ada menu navigasi di bawah layar, sapaan, gradien, efek kaca, ikon emoji, hiasan, atau ilustrasi.
- Bahasa Indonesia dengan format `Rp46.000`. Teks ditulis langsung di komponen (multi-bahasa di luar versi 1). Pesan validasi Laravel memakai `lang/id/validation.php`.

## 7. Database

Semua nilai uang disimpan sebagai **bilangan bulat rupiah**.

- `bills`: slug publik (acak), hash token host, judul, nama file foto (bisa kosong), status (`processing`, `review`, `open`, `locked`), service, tax, discount, rounding, total, payment_info, last_activity_at
- `items`: bill_id, nama, harga
- `participants`: bill_id, nama, token (hash), is_host, paid_at
- `item_participant`: item_id, participant_id

## 8. Aturan hitung (`BillCalculator`)

Aturan ini ditaruh di satu class terpisah yang tidak bergantung pada database, supaya mudah dites.

1. Harga item dibagi rata ke orang yang memilihnya. Sisa rupiah dibagikan Rp1 per orang, berurutan dari yang gabung lebih dulu.
2. Subtotal orang = jumlah bagian itemnya.
3. Biaya tambahan = service + pajak − diskon + pembulatan.
4. Biaya tambahan dibagi sebanding dengan subtotal. Bulatkan ke bawah, lalu sisa rupiah diberikan ke pecahan terbesar (kalau sama, ke yang gabung lebih dulu). Aturan ini berlaku juga saat nilainya negatif.
5. Jumlah semua tagihan harus sama dengan total struk.

**Contoh untuk tes:** Nasi goreng 30.000 (Ani), ayam bakar 50.000 (Budi), kentang 20.000 (Ani dan Budi), service + pajak 15.000.
Hasil: **Ani 46.000**, **Budi 69.000**, total 115.000.

## 9. Aturan alur

- Link patungan baru bisa dibuat kalau jumlah item + biaya tambahan = total.
- Kolom "Harga total" di Koreksi berarti harga seluruh baris di struk. Item dengan jumlah lebih dari 1 dipecah jadi satu baris per porsi. Kalau harganya tidak habis dibagi, sisa rupiah dibagikan Rp1 per baris dari baris awal (sama seperti aturan hitung 1).
- Selama status `open`, host boleh kembali ke Koreksi. Item dikenali dari ID-nya: pilihan peserta tetap tersimpan walaupun nama atau harga item diubah. Hanya pilihan pada item yang dihapus yang ikut hilang.
- Selama tagihan belum diambil semua, biaya tambahan dibagi sebanding dengan total semua item. Item yang belum diambil ikut menanggung bagiannya dan tampil sebagai "Belum diambil".
- Bilah "Tagihanmu" di halaman Patungan menampilkan perkiraan yang dihitung browser. Angka pastinya dihitung server setelah **Simpan**.
- Halaman Patungan menampilkan ringkasan total semua peserta dan jumlah yang belum diambil, terlihat oleh semua orang di link itu.
- Tagihan tidak bisa dikunci selama masih ada item yang belum diambil.
- Status lunas hanya bisa ditandai host setelah tagihan dikunci. Host otomatis lunas.
- Kunci tidak bisa dibuka selama ada peserta (selain host) yang sudah ditandai lunas.
- Kalau AI gagal membaca, host diarahkan ke input manual dengan pesan yang jelas.

## 10. Keamanan dan data

- Upload hanya JPG/PNG, maksimal 5 MB, disimpan di storage privat.
- Batas upload per IP: 5 per jam dan 20 per hari. Kalau tercapai, muncul pesan "Coba lagi nanti atau isi manual".
- API key hanya di `.env`, tidak pernah masuk Git.
- Token host, token peserta, dan slug harus acak dan sulit ditebak. Token disimpan sebagai hash, sedangkan cookie menyimpan token aslinya selama 30 hari.
- URL: `/p/{slug}` untuk peserta, `/kelola/{token}` untuk host. Halaman memakai `<meta name="referrer" content="same-origin">` supaya URL host tidak terkirim ke server lain.
- Foto struk dihapus setelah status pindah dari `review` ke `open`.
- Tagihan dihapus otomatis setelah 30 hari tanpa aktivitas, lewat scheduler Laravel (`model:prune` setiap jam 03.00). Aktivitas berarti tagihan diubah oleh host atau teman; sekadar membuka link tidak dihitung. Fotonya ikut dihapus.

## 11. Gaya kode

- **Bersih dan mudah dipahami** lebih penting daripada pintar.
- Nama di kode memakai bahasa Inggris, sedangkan teks tampilan memakai Bahasa Indonesia.
- Controller dibuat tipis. Validasi ditaruh di _Form Request_, dan logika bisnis di class kecil dengan satu tugas (Action) atau di `BillCalculator`.
- Komponen React dibuat kecil, dan tipe data dari server didefinisikan di TypeScript.
- Setiap aturan di bagian 8 dan 9 punya tes.

## 12. Urutan pengerjaan

1. Membersihkan starter kit: buang Fortify, halaman auth, dashboard, dan settings. Pasang Poppins dan warna indigo. Siapkan GitHub Actions dengan SQLite dan MySQL.
2. `BillCalculator` beserta tesnya, dengan metode tes ditulis dulu.
3. Input manual, halaman Koreksi, link patungan, pilih item, dan total per orang. Dipecah dua dengan review di antaranya:
    - **3a:** database, Beranda, Koreksi, halaman host sederhana, dan halaman Patungan yang masih hanya-baca.
    - **3b:** gabung sebagai peserta, pilih item, dan ringkasan total.
4. Halaman Kelola, kunci tagihan, status lunas, info cara bayar, dan fitur host mengelola peserta.
5. Baca struk dengan Gemini (tes memakai reader palsu), layar menunggu, dan batas upload.
6. Pembersihan otomatis, lalu deploy ke Laravel Cloud.

## 13. Cara kerja dengan Claude Code

- Buat rencana implementasi per tahap dulu, lalu tunggu persetujuan.
- Kerjakan satu tahap, jalankan tes, lalu berhenti untuk direview.
- **Commit selalu dilakukan pemilik proyek sendiri.** Claude tidak pernah commit.
- Di setiap tahap, jelaskan struktur kerjanya dengan bahasa sederhana: file apa saja yang dibuat, kenapa ditaruh di situ, dan bagaimana alur request dari browser sampai ke database lalu kembali lagi.
- Jangan menambah fitur di luar versi 1.
