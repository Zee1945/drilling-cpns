# PRD: Aplikasi Drilling Soal CPNS

Versi 1.2 · 3 Desember 2026 · Status: draf, menunggu persetujuan

## 1. Ringkasan

Aplikasi web untuk latihan soal SKD CPNS 2026 (TWK, TIU, TKP). Pengguna memilih materi, mengerjakan soal, lalu melihat bagian mana yang masih lemah. Hasilnya bisa diunduh sebagai PDF untuk dianalisis AI.

Acuan materi dan skor: KepmenPANRB 674/2026, halaman 15–19 dan Lampiran II (PDF ada di folder ini).

**Aplikasi berhasil jika:**
- Latihan bisa dimulai dalam 4 klik atau kurang dari dashboard.
- Jawaban tidak hilang saat halaman dimuat ulang atau internet terputus sebentar.
- Laporan menunjukkan nilai, ketepatan, dan waktu untuk setiap sub-materi.
- AI bisa membaca isi PDF sebagai teks, bukan gambar.

**Tidak dibuat di versi 1:** aplikasi Android/iOS, pembayaran, ranking antar pengguna, materi SKB, dan AI di dalam aplikasi.

## 2. Pengguna

Dipakai grup kecil. Semua akun dibuat admin.

| Peran | Bisa melakukan |
|---|---|
| Peserta | Latihan, membaca materi, melihat progress, riwayat, dan laporan miliknya |
| Admin | Semua akses peserta, plus mengelola soal, materi, impor, dan pengguna |

## 3. Aturan dari kisi-kisi

| Tes | Soal | Skor per soal | Maksimal | Minimal (umum) |
|---|---|---|---|---|
| TWK | 30 | Benar 5, salah/kosong 0 | 150 | 65 |
| TIU | 35 | Benar 5, salah/kosong 0 | 175 | 80 |
| TKP | 45 | Tiap pilihan 1–5, kosong 0 | 225 | 166 |
| **Total** | **110** | | **550** | |

Waktu simulasi penuh: 100 menit.

| Tes | Sub-materi |
|---|---|
| TWK | Nasionalisme; integritas; bela negara; empat konsensus kebangsaan; Bahasa Indonesia |
| TIU verbal | Silogisme; penalaran induktif; analitis |
| TIU numerik | Berhitung; deret angka; perbandingan kuantitatif; soal cerita |
| TIU figural | Serial; analogi; penalaran matriks |
| TKP | Pelayanan publik; jejaring kerja; sosial budaya; adaptasi TIK; profesionalisme; anti radikalisme |

Kisi-kisi tidak mengatur jumlah soal per sub-materi. Simulasi membaginya serata mungkin dan admin bisa mengubahnya.

## 4. Fitur

Prioritas: **P0** wajib di rilis pertama, **P1** menyusul.

### 4.1 Login (P0)
- Login, logout, dan ubah password. Reset password lewat email butuh server email (P1).
- Tidak ada pendaftaran umum. Admin membuat, menonaktifkan, dan mengatur ulang password akun.
- Akun baru wajib mengganti password saat login pertama.
- Setelah 5 kali gagal dalam satu menit, login ditahan sementara.

### 4.2 Pilih latihan (P0)
Urutan: pilih tes → pilih satu atau beberapa sub-materi → atur latihan → mulai.

| Pengaturan | Pilihan |
|---|---|
| Jumlah soal | 5, 10, 20, 30, atau angka sendiri |
| Sumber soal | Acak, belum pernah dikerjakan, pernah salah, ditandai |
| Kesulitan | Campur, mudah, sedang, sulit |
| Timer | Mundur atau tanpa timer mundur |
| Pembahasan | Setelah tiap soal atau di akhir |

Jika soal kurang dari permintaan, aplikasi memberi tahu jumlah yang tersedia dan menawarkan lanjut dengan jumlah itu.

### 4.3 Waktu dan timer (P0)
- Setiap soal menampilkan **lama pengerjaan** dan **target waktu**. Kembali ke soal lama melanjutkan hitungannya.
- **Timer mundur:** total = jumlah soal × 100 menit ÷ 110. Rata-rata sekitar 54,5 detik per soal, dibulatkan ke atas ke detik. Contoh: 10 soal = 9 menit 6 detik; 110 soal = 100 menit.
- Pengguna boleh mengubah total waktu sebelum mulai.
- Pilihan **target strategi**: TWK 40 detik, TIU 85 detik, TKP 40 detik. Untuk 110 soal totalnya 99 menit 35 detik. Ini strategi aplikasi, bukan aturan resmi.
- Waktu habis: jawaban dikumpulkan otomatis. Server yang menentukan batas waktu, bukan jam perangkat.
- Tanpa timer mundur: waktu tidak dihitung saat tab disembunyikan. Dengan timer mundur: waktu terus berjalan.

### 4.4 Mengerjakan soal (P0)
- Pilihan A–E, nomor soal, tanda ragu-ragu, sebelumnya, dan berikutnya.
- Pintasan: A–E menjawab, panah pindah soal, R menandai ragu.
- Jawaban tersimpan otomatis. Jika koneksi putus, jawaban disimpan di browser dan dikirim ulang.
- Latihan yang belum selesai bisa dilanjutkan.
- Kunci dan bobot jawaban tidak dikirim ke browser sebelum boleh dilihat.
- Mode pembahasan langsung mengunci jawaban setelah pembahasan dibuka.

### 4.5 Kertas coret-coret (P0)
- Tombol **Coret-coret** membagi layar 50:50: soal di kiri, canvas di kanan. Di HP: soal di atas, canvas di bawah.
- Alat: pena, warna, ketebalan, penghapus, undo, redo, hapus semua, zoom, dan kembali ke tengah.
- Geser kertas: **klik dua kali lalu tahan klik kedua dan seret**, atau **tahan dan seret dua jari**. Cubit untuk zoom.
- Titik dari klik pertama ditunda 250 ms supaya klik dua kali tidak meninggalkan coretan.
- Setiap soal punya kertas sendiri. Coretan disimpan di browser selama latihan dan dihapus setelah dikumpulkan.

### 4.6 Input soal (P0)
Semua cara memakai pemeriksaan yang sama: ada sub-materi, tepat 5 pilihan, satu kunci untuk TWK/TIU, dan skor 1–5 tanpa kembar untuk TKP. Aturan 5 pilihan dan skor tanpa kembar adalah keputusan aplikasi, karena tidak disebut di kisi-kisi.

**A. Form manual:** ada pratinjau. Gambar bisa dipilih, diseret, atau ditempel dengan Ctrl+V.

**B. Excel:**
1. Unduh template.
2. Unggah `.xlsx`, atau `.zip` jika ada gambar.
3. Lihat pratinjau dan daftar error per baris.
4. Simpan. Jika ada satu baris salah, tidak ada baris yang masuk.

Kolom: `kode, sub_materi, kesulitan, tanggal_soal, soal, gambar_soal, deskripsi_soal, opsi_a..opsi_e, gambar_a..gambar_e, kunci, skor_a..skor_e, pembahasan, gambar_pembahasan, sumber`. Kode yang sudah ada ditolak.

**C. Seeder:** satu paket soal adalah satu folder.

```text
database/soal/2026_12_03_001_tiu_figural/
├── soal.json
└── images/
```

Perintah `php artisan soal:seed`:
1. Membaca folder sesuai urutan nama.
2. Melewati paket yang sudah tercatat di tabel `question_seed_batches`.
3. Menyimpan soal dan catatan paket dalam satu transaksi. Jika gagal, keduanya dibatalkan.
4. Memberi peringatan jika isi paket lama berubah. Paket lama tidak dijalankan ulang; perubahan dibuat sebagai paket baru.

### 4.6a Tanggal soal

- Admin mengatur tanggal soal untuk TWK, TIU, dan TKP secara terpisah: semua tanggal, 1/3/6/12 bulan terakhir, sejak tanggal, atau rentang tanggal.
- Berlaku untuk latihan (acak dan belum pernah dikerjakan) dan simulasi baru. Soal lama tidak dipakai sebagai pengganti jika kurang.
- Tidak berlaku untuk riwayat, latihan berjalan, soal salah, ditandai, ulangan, dan contoh materi.
- Tanggal soal kosong: form dan Excel memakai hari ini (WIB), paket soal memakai tanggal di nama foldernya.

### 4.7 Soal bergambar (P0)

Gambar boleh ada di soal, tiap pilihan, dan pembahasan. File disimpan di storage, sedangkan database hanya mencatat lokasinya.

| Cara input | Cara memasukkan gambar |
|---|---|
| Form | Unggah, seret, atau tempel |
| Excel | ZIP berisi `soal.xlsx` dan folder `images/`; Excel menulis nama file |
| Seeder | Folder `images/`; JSON menulis nama file |

- Format: PNG, JPG, WebP. Maksimal 2 MB per gambar dan 50 MB per ZIP. SVG ditolak demi keamanan.
- Gambar yang ditanam langsung di sel Excel tidak didukung karena posisinya mudah salah.
- Setiap gambar wajib punya teks deskripsi, supaya AI memahami soal di laporan. Di Excel dan JSON, tiap kolom gambar punya pasangan `deskripsi_*`.
- Gambar bisa diperbesar saat mengerjakan. Rumus LaTeX ditulis di antara `\(` dan `\)`.

### 4.8 Materi belajar (P0)
Setiap sub-materi punya: penjelasan dan poin inti, contoh soal, langkah menjawab, kata kunci, jebakan (jika ada), dan trik cepat. Ada tombol **Latih materi ini**. Admin mengisi materi lewat form.

**Daftar materi:**
- Satu tes ditampilkan dalam satu waktu (TWK, TIU, atau TKP). TIU dikelompokkan menjadi verbal, numerik, dan figural.
- Setiap baris berisi nomor, nama, penjelasan singkat, dan pemahaman saat ini.
- Pencarian berlaku untuk semua materi.

**Detail materi:**
- Isi disusun dalam bagian bernomor dengan daftar isi yang tetap terlihat saat digulir.
- Contoh soal bisa dijawab langsung. Pembahasan muncul setelah memilih, dan jawabannya tidak masuk riwayat atau dashboard.
- Ada tombol ke sub-materi sebelumnya dan berikutnya.

### 4.9 Laporan (P0)

**Di layar:**
- Nilai, jumlah benar/salah/kosong, total waktu, dan perbandingan dengan nilai minimal.
- Grafik hasil jawaban, pemahaman per sub-materi, dan waktu per soal.
- Daftar setiap soal: jawaban, kunci, skor, waktu, status ragu, dan pembahasan. Bisa difilter.

**Cara menghitung:**
- Pemahaman TWK/TIU = benar ÷ jumlah soal × 100%.
- Pemahaman TKP = skor didapat ÷ skor maksimal × 100%. TKP menampilkan skor 1–5, bukan benar/salah.
- Kurang dari 5 soal: diberi label **data masih sedikit**.
- Nilai minimal hanya dinyatakan lulus/tidak pada simulasi penuh. Latihan kecil hanya menampilkan persentase.

**Unduhan:** PDF berisi teks yang bisa dibaca AI: ringkasan, tabel sub-materi, rincian setiap soal, dan pembahasan. Grafik selalu disertai tabel angka. Tersedia juga JSON (P1).

### 4.10 Tampilan interaktif (P0)
Animasi ringan, tanda simpan, warna timer saat hampir habis, mode gelap, dan grafik yang bisa diklik. Semua fungsi utama bisa dipakai di HP dan dengan keyboard. Status tidak hanya dibedakan dengan warna.

### 4.11 Dashboard progress (P0)
Halaman pertama setelah login. Data hanya milik pengguna itu.

| Bagian | Isi |
|---|---|
| Ringkasan | Jumlah latihan selesai, soal dikerjakan, total waktu, hari latihan beruntun |
| Pemahaman | Pemahaman saat ini dan rata-rata keseluruhan untuk TWK, TIU, TKP, dan 21 sub-materi |
| Tren | Grafik rata-rata per hari atau minggu |
| Kecepatan | Rata-rata waktu per soal dibanding target |
| Kelemahan | 3 sub-materi dengan pemahaman saat ini terendah, dengan tombol **Latih sekarang** |
| Simulasi | Nilai simulasi penuh dibanding batas TWK 65, TIU 80, TKP 166 |
| Lanjutkan | Latihan yang belum selesai |

- Filter: 7 hari, 30 hari, atau semua; dan per tes.
- **Pemahaman saat ini** dihitung dari maksimal 20 soal berbeda terbaru per sub-materi. Urutannya mengikuti waktu soal pertama kali dikerjakan, dan hanya jawaban pertama yang dihitung. Mengulang soal tidak mengubah angka ini. Angka ini tidak terpengaruh filter periode.
- Pemahaman saat ini per tes = jumlah skor ÷ jumlah skor maksimal dari soal-soal terpilih di semua sub-materinya.
- **Rata-rata keseluruhan** dihitung dari gabungan semua jawaban pada periode yang dipilih, termasuk pengulangan, bukan rata-rata persentase tiap latihan.
- Kedua angka bisa naik atau turun. Menghapus riwayat menghitung ulang keduanya; jawaban berikutnya yang masih tersimpan dapat menjadi jawaban pertama.
- Soal pada latihan yang dikumpulkan dihitung, termasuk yang kosong. Latihan yang belum dikumpulkan atau dibatalkan tidak dihitung.
- Sub-materi dengan kurang dari 5 soal berbeda diberi label **data masih sedikit**. Daftar kelemahan mendahulukan yang datanya cukup; jika belum ada 3, sisanya diisi yang datanya masih sedikit dengan label itu.
- Hari latihan memakai zona waktu Asia/Jakarta.
- Jika belum ada data, tampilkan tombol mulai latihan pertama.

### 4.12 Riwayat latihan (P0)
Semua latihan disimpan otomatis tanpa batas waktu.

- Daftar berisi tanggal, jenis latihan, sub-materi, jumlah soal, nilai, pemahaman, lama pengerjaan, dan status (selesai, belum selesai, dibatalkan).
- Filter berdasarkan tanggal, tes, sub-materi, dan status. Urutan awal: terbaru.
- Dari riwayat bisa: buka laporan, unduh PDF, lanjutkan latihan, ulangi soal yang sama, atau latih soal yang salah saja (untuk TKP: skor di bawah 5).
- Mengulang membuat riwayat baru. Nilai lama tidak berubah.
- Latihan bertimer yang waktunya habis dikumpulkan otomatis, termasuk jika browser sudah ditutup.
- Pengguna bisa menghapus riwayatnya dengan konfirmasi. Angka dashboard ikut dihitung ulang dan data tidak bisa dikembalikan.
- Coretan canvas tidak disimpan di riwayat.

### 4.13 Tambahan inisiatif

| Ide | Manfaat | Prioritas |
|---|---|---|
| Simulasi 110 soal | Berlatih seperti ujian asli | P0 |
| Bank soal salah | Mengulang kelemahan sendiri | P0 |
| Penyebab salah: konsep, teliti, waktu, menebak | Analisis AI lebih tepat | P1 |
| Pengulangan berkala (1, 3, 7, 14 hari) | Membantu ingatan | P1 |
| Laporan gabungan beberapa latihan | AI melihat tren, bukan satu sesi | P1 |
| Target harian dan hitung mundur ujian | Menjaga konsistensi; tanggal diisi sendiri | P1 |
| Lapor soal bermasalah | Kunci yang salah cepat diperbaiki | P1 |

## 5. Stack

| Bagian | Pilihan | Alasan |
|---|---|---|
| Backend | Laravel 13, PHP 8.5 | PHP sudah terpasang; login, validasi, dan storage tersedia |
| Frontend | Vue 3, TypeScript, Inertia | Interaktif tanpa membuat API terpisah |
| Tampilan | Tailwind CSS | Mudah membuat tampilan khusus; split 50:50 setara `col-md-6` |
| Database | MySQL 8 | Sudah tersedia di Laragon |
| Grafik | Apache ECharts | Interaktif |
| Canvas | Canvas API, Pointer Events | Mendukung mouse, stylus, dan jari |
| Excel | PhpSpreadsheet | Impor dan template; dipakai langsung tanpa Laravel Excel |
| PDF | mPDF | Hasil berupa teks |
| Rumus | KaTeX | Cepat |
| Tes | Pest, Playwright | Menguji aturan dan alur di browser |

Sebelum mulai, pasang Composer. Versi dan kecocokan paket dengan PHP 8.5 dicek pada fase 0.

## 6. Arsitektur

Satu aplikasi Laravel (monolit modular), tanpa microservice.

```mermaid
flowchart LR
    U[Browser: Vue] -->|Inertia dan simpan jawaban| L[Laravel]
    U --- B[(Penyimpanan browser: antrean jawaban dan coretan)]
    L --> M[(MySQL)]
    L --> S[(Storage gambar)]
    A[Form, Excel, Seeder] --> I[QuestionImporter]
    I --> M
    I --> S
    L --> P[Laporan PDF]
```

| Modul | Tugas |
|---|---|
| Auth | Login dan peran |
| QuestionBank | Soal, gambar, dan ketiga cara input |
| Practice | Pilih soal, timer, jawaban, pengumpulan |
| Scoring | Skor dan pemahaman |
| Learning | Materi |
| Reporting | Grafik, PDF, dashboard progress, riwayat |

Form, Excel, dan seeder memakai layanan `QuestionImporter` yang sama supaya aturannya tidak berbeda.

### Tabel utama

| Tabel | Isi penting |
|---|---|
| `users` | nama, email, password, peran |
| `subjects`, `topics` | tes, kelompok, sub-materi |
| `questions` | kode unik, sub-materi, isi, kesulitan, pembahasan, status |
| `question_options` | label, isi, skor (TWK/TIU: 5 atau 0; TKP: 1–5) |
| `media` | pemilik, lokasi, deskripsi |
| `question_seed_batches` | nama paket unik, checksum, waktu jalan |
| `import_logs` | file, pengguna, jumlah, hasil |
| `lessons` | isi materi per bagian, termasuk poin inti |
| `practice_sessions` | pengguna, jenis, pengaturan, status, mulai, batas waktu, selesai, nilai, sesi asal (jika mengulang) |
| `session_questions` | sesi, urutan, salinan soal, jawaban, skor, detik, ragu |
| `bookmarks` | pengguna, soal |

Salinan soal disimpan di sesi. Mengedit soal tidak mengubah laporan lama.

### Alur satu latihan
1. Server memilih soal, menyalinnya, dan mencatat batas waktu.
2. Browser menyimpan jawaban dan waktu per soal.
3. Server menolak jawaban setelah batas waktu.
4. Saat dikumpulkan, server menghitung skor satu kali.
5. Laporan, riwayat, dan dashboard dibuat dari hasil tersimpan.

Dashboard dihitung langsung dari `practice_sessions` dan `session_questions`, tanpa tabel statistik terpisah. Ini cukup untuk grup kecil.

## 7. Keamanan dan kualitas
- Peserta hanya bisa membuka sesi dan laporan miliknya. Menu admin diperiksa di server.
- Isi soal dibersihkan dari kode berbahaya. Isi ZIP dan tipe file asli diperiksa.
- Target: halaman latihan, dashboard, dan riwayat terbuka di bawah 2 detik di jaringan lokal; PDF 110 soal tanpa gambar besar selesai di bawah 15 detik.
- Database dan gambar dicadangkan sebelum pembaruan.

## 8. Urutan pengerjaan

| Fase | Hasil |
|---|---|
| 0 | Proyek, database, login, data kisi-kisi |
| 1 | Form soal, gambar, Excel, seeder |
| 2 | Latihan, timer, simpan otomatis, skor |
| 3 | Canvas |
| 4 | Laporan, PDF, dan riwayat latihan |
| 5 | Dashboard progress, materi, bank soal salah, simulasi |
| 6 | Fitur P1 |

## 9. Tes penerimaan utama
- [ ] Akun tanpa login tidak bisa membuka latihan, dan peserta tidak bisa membuka laporan orang lain.
- [ ] Timer 10 soal = 546 detik dan 110 soal = 6.000 detik.
- [ ] Muat ulang halaman tidak menghapus jawaban atau mengulang timer.
- [ ] Seeder dijalankan dua kali hanya menambah soal satu kali; paket gagal tidak tercatat.
- [ ] Excel dengan satu baris salah tidak menyimpan apa pun.
- [ ] ZIP menampilkan gambar di soal dan pilihan yang benar.
- [ ] Canvas bisa digeser dengan klik dua kali-tahan dan dua jari.
- [ ] Skor TKP memakai 1–5 dan kosong bernilai 0.
- [ ] Akun baru hanya bisa dibuat admin dan wajib ganti password saat login pertama.
- [ ] Rata-rata dashboard sama dengan gabungan latihan yang dikumpulkan; latihan yang dibatalkan tidak dihitung.
- [ ] Mengulang soal tidak mengubah pemahaman saat ini; jawaban soal baru mengubahnya.
- [ ] Jawaban pada contoh soal materi tidak masuk riwayat.
- [ ] Riwayat dan dashboard hanya menampilkan data pengguna itu sendiri.
- [ ] Mengulang latihan membuat riwayat baru tanpa mengubah yang lama.
- [ ] Menghapus satu riwayat memperbarui angka dashboard.
- [ ] Teks PDF bisa disalin dan semua soal tercantum.

## 10. Risiko

| Risiko | Penanganan |
|---|---|
| Soal salah atau berhak cipta | Catat sumber, periksa admin, pakai soal buatan sendiri atau berizin |
| Bank soal kosong | Siapkan minimal 10 soal per sub-materi (210 soal) sebelum dipakai |
| Aturan berubah | Skor, durasi, dan nilai minimal disimpan di konfigurasi |

## 11. Keputusan

| Hal | Keputusan |
|---|---|
| Pemakai | Grup kecil, akun dibuat admin |
| Tempat berjalan | Laragon dulu, hosting kemudian |
| Nilai minimal | Pelamar umum: TWK 65, TIU 80, TKP 166 |
| Dashboard progress | Masuk rilis pertama |
| Pemahaman | Dua angka: saat ini dan rata-rata keseluruhan |
| Riwayat latihan | Disimpan otomatis tanpa batas waktu (usulan, menunggu konfirmasi) |
