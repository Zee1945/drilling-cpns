Pelajari pola soal TIU dari video tryout, lalu buat bank soal TIU baru dengan pola yang mirip.

DATA
- Video: docs/record/ALFZ - TIU - TRY OUT SKD CASN 2027 - PART 41.mp4
- Jumlah soal baru: 35
- Nama paket: pola_tryout_tiu
- Pembagian sub-materi: ikuti video. Sub-materi yang tidak ada di video tetap dapat minimal 2 soal.

ATURAN UTAMA
- Soal verbal dan numerik: ambil polanya saja. Cerita, kalimat, angka, dan pilihan jawaban harus baru. Mengganti nama atau satu angka saja tidak cukup.
- Soal figural: boleh sama dengan video atau buat sendiri. Semua gambar harus digambar ulang. Jangan memakai potongan gambar video, logo, atau watermark.
- Jangan mengarang isi video. Kalau tidak terbaca, tulis "tidak terbaca".
- Jangan ubah paket soal lama atau kode aplikasi.
- Jangan commit atau push. Jangan unggah video ke layanan luar.
- Kerjakan sendiri tanpa subagent.
- Balas dengan bahasa Indonesia yang singkat dan sederhana.

TAHAP 1: BACA VIDEO
1. Ambil gambar dari video memakai ffmpeg atau Chrome headless yang sudah ada. Kalau perlu memasang alat, tanya dulu.
2. Ambil gambar berkala dari awal sampai akhir, lalu ambil lagi di sekitar pergantian soal. Simpan di scratchpad.
3. Pastikan soal dan pilihan A-E terbaca utuh. Periksa lagi angka, pecahan, pangkat, akar, tanda minus, dan tanda < atau >.
4. Untuk figural, ambil gambar paling tajam. Catat bentuk, jumlah, arah, posisi, ukuran, dan warna di tiap kotak.
5. Catat waktu dan nomor soal. Tandai soal yang terlewat atau terpotong.
6. Catat kunci dan pembahasan jika terlihat. Hitung sendiri juga. Kalau hasilnya berbeda, tulis bedanya.

TAHAP 2: PELAJARI POLA
Untuk semua soal, catat:
- sub-materi dan bentuk soal
- kesulitan dan alasannya
- jumlah langkah untuk menjawab
- cara tercepat menjawab dan perkiraan waktunya
- cara pengecoh dibuat, misalnya salah tanda, salah langkah, atau berhenti sebelum selesai

Catat juga sesuai jenisnya:
- Silogisme: jumlah pernyataan, kata semua/sebagian/tidak ada, jika-maka, dan bentuk kesimpulan
- Penalaran induktif: cara menyimpulkan fakta, hubungan kata, atau pola kasus
- Analitis: urutan, posisi, jadwal, pengelompokan, serta jumlah tokoh dan syarat
- Berhitung: jenis bilangan, operasi, dan cara cepat
- Deret angka: aturan, jumlah larik, dan letak angka yang ditanya
- Perbandingan kuantitatif: yang dibandingkan dan bentuk pilihannya
- Soal cerita: topik, data, langkah, dan jebakannya
- Serial: perubahan bentuk dari gambar ke gambar
- Analogi gambar: hubungan gambar 1 ke 2 dan gambar 3 ke jawaban
- Matriks: ukuran kotak, aturan baris dan kolom, serta aturan gabungan

Simpulkan:
- jumlah soal per sub-materi, bentuk, dan kesulitan
- daftar pola bernomor (P1, P2, ...)
- pola yang sering muncul dan pola yang hanya sekali

Simpan ke docs/pola-soal-tiu.md. Isinya hanya pola, bukan salinan soal video.

TAHAP 3: CONTOH DULU
Tampilkan ringkasan pola, rencana pembagian soal, dan 6 contoh: 2 verbal, 2 numerik, 2 figural.
Buat gambar contoh figural dan simpan di scratchpad supaya bisa saya lihat.
Untuk tiap figural dalam rencana, tulis "sama dengan video" atau "buatan sendiri".
BERHENTI dan tunggu persetujuan saya.

TAHAP 4: BUAT BANK SOAL
Umum:
- Hanya ada satu jawaban benar. Pengecoh berasal dari kesalahan yang masuk akal.
- Sebar kunci A-E secara merata dan acak.
- Bandingkan dengan semua soal di database/soal. Jangan ada yang sama atau hanya beda tipis.
- Pembahasan singkat dan berurutan, plus cara cepat kalau ada. Jangan sebut huruf pilihan (A-E), karena urutan bisa diacak.

Verbal:
- Kesimpulan hanya boleh berasal dari pernyataan di soal.
- Untuk analitis, pastikan syaratnya cukup dan tidak bertentangan. Cek semua kemungkinan dengan skrip.
- Untuk silogisme, cari contoh yang bisa menggugurkan tiap pilihan.

Numerik:
- Hitung ulang jawaban dan semua pengecoh dengan skrip.
- Angka harus bisa dikerjakan tanpa kalkulator.
- Pakai penulisan Indonesia: 1.000 dan 0,5.
- Deret harus punya aturan yang jelas. Hindari deret dengan jawaban lain yang sama wajarnya.
- Tulis rumus sebagai teks biasa yang jelas, seperti (2/3) × 1/4, 5², √49. Jangan pakai LaTeX.

Figural:
- Buat gambar dengan skrip agar bentuk dan ukurannya tepat. Simpan skrip di scratchpad.
- Pakai PNG, latar putih, garis tebal, dan tetap jelas di HP.
- Acuan ukuran dari paket lama: serial 848×176, analogi 680×176, matriks 512×512, pilihan 160×160. Boleh lebih besar, tetapi maksimal 2 MB per file.
- Gaya gambar mengikuti paket figural lama di database/soal.
- Pertanyaan dan kelima pilihan masing-masing punya file gambar sendiri.
- Jangan menulis huruf A-E di dalam gambar pilihan.
- Pengecoh hanya salah di satu atau dua ciri, dan tidak boleh ada gambar pilihan yang kembar.
- Deskripsi menjelaskan yang terlihat, tanpa menyebut aturan atau jawabannya.
- Cek apakah aturan lain yang wajar menghasilkan jawaban berbeda. Kalau ada, ubah soalnya.

TAHAP 5: FORMAT SEEDER
Baca dulu app/Questions/QuestionDraft.php, app/Questions/QuestionImporter.php, app/Console/Commands/SeedQuestions.php, dan satu paket di database/soal. Kalau berbeda dengan prompt ini, ikuti kode.

Folder: database/soal/YYYY_MM_DD_NNN_<nama paket>/
- soal.json
- images/ (semua gambar langsung di sini, tanpa subfolder)
(YYYY_MM_DD = hari ini, NNN = nomor setelah paket terakhir)

Contoh isi soal.json, satu soal teks dan satu soal gambar:

[
  {
    "kode": "TRY-TIU-DER-001",
    "sub_materi": "deret-angka",
    "kesulitan": "sedang",
    "soal": "...",
    "opsi_a": "...",
    "opsi_b": "...",
    "opsi_c": "...",
    "opsi_d": "...",
    "opsi_e": "...",
    "kunci": "C",
    "pembahasan": "...",
    "sumber": "Soal buatan sendiri, pola tryout TIU"
  },
  {
    "kode": "TRY-TIU-SER-001",
    "sub_materi": "serial",
    "kesulitan": "sedang",
    "soal": "Gambar yang tepat untuk menggantikan tanda tanya adalah …",
    "gambar_soal": "try-ser-001-soal.png",
    "deskripsi_soal": "...",
    "gambar_a": "try-ser-001-a.png",
    "deskripsi_a": "...",
    "gambar_b": "try-ser-001-b.png",
    "deskripsi_b": "...",
    "gambar_c": "try-ser-001-c.png",
    "deskripsi_c": "...",
    "gambar_d": "try-ser-001-d.png",
    "deskripsi_d": "...",
    "gambar_e": "try-ser-001-e.png",
    "deskripsi_e": "...",
    "kunci": "B",
    "pembahasan": "...",
    "sumber": "Soal buatan sendiri, pola tryout TIU"
  }
]

- sub_materi hanya: silogisme, penalaran-induktif, analitis, berhitung, deret-angka, perbandingan-kuantitatif, soal-cerita, serial, analogi, penalaran-matriks
- analogi berarti analogi gambar. Kalau video berisi analogi kata, masukkan ke penalaran-induktif.
- kesulitan hanya: mudah, sedang, sulit
- kode harus unik di semua paket
- TIU tidak memakai skor_a sampai skor_e, cukup kunci
- tanggal_soal tidak perlu diisi, otomatis dari nama folder
- sumber figural yang sama dengan video: "Digambar ulang dari referensi tryout TIU"
- jangan tambah kolom lain
- soal teks boleh memakai gambar kalau perlu grafik atau tabel
- pembahasan figural boleh memakai gambar_pembahasan dan deskripsi_pembahasan

TAHAP 6: PERIKSA
1. Pastikan JSON valid, kode unik, jumlah soal benar, kunci tersebar, dan semua gambar ada.
2. Kerjakan ulang tiap soal tanpa melihat kunci. Kalau jawabannya berbeda atau ada dua jawaban benar, perbaiki.
3. Buka semua gambar dan lihat satu per satu. Pastikan tidak terpotong, buram, kembar, atau salah kunci.
4. Uji soal:seed hanya di database drilling_cpns_test dan gunakan folder penyimpanan gambar sementara. Pastikan nama database dan foldernya benar sebelum menjalankan. Jalankan dua kali; yang kedua tidak boleh menambah soal.
5. Jangan menjalankan soal:fresh, dan jangan isi database utama sebelum saya minta.
6. Laporkan jumlah soal per sub-materi, kesulitan, pola, dan kunci, serta hal yang masih ragu.
