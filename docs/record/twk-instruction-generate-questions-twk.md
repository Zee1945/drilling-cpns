Pelajari pola soal TWK dari video tryout, lalu buat bank soal TWK baru dengan pola yang mirip.

DATA
- Video: docs/record/ALFZ - TWK - TRY OUT SKD CASN 2027 - PART 41.mp4
- Jumlah soal baru: 30
- Nama paket: pola_tryout_twk
- Pembagian sub-materi: ikuti video. Sub-materi yang tidak ada di video tetap dapat minimal 2 soal.

ATURAN UTAMA
- Video hanya referensi pola. Jangan menyalin soal, cerita, nama, angka, atau pilihan jawabannya. Mengganti beberapa kata saja juga tidak boleh.
- Jangan mengarang isi video. Kalau tidak terbaca, tulis "tidak terbaca".
- Jangan ubah paket soal lama. Jangan ubah kode aplikasi.
- Jangan commit atau push. Jangan unggah video ke layanan luar.
- Kerjakan sendiri tanpa subagent.
- Balas dengan bahasa Indonesia yang singkat dan sederhana.

TAHAP 1: BACA VIDEO
1. Ambil gambar dari video. Pakai ffmpeg atau Chrome headless yang sudah ada. Kalau perlu memasang alat, tanya dulu.
2. Ambil gambar berkala dari awal sampai akhir, lalu ambil lagi di sekitar pergantian soal. Simpan di scratchpad, bukan di proyek.
3. Baca gambarnya. Pastikan teks soal dan pilihan A-E terbaca utuh.
4. Catat waktu di video dan nomor soal. Tandai soal yang terlewat atau terpotong.
5. Catat kunci dan pembahasan hanya jika terlihat. Kalau hanya diucapkan dan suaranya tidak bisa dibaca, katakan begitu. Kalau kamu menebak kunci, tandai sebagai tebakan.

TAHAP 2: PELAJARI POLA
Untuk tiap soal di video, catat:
- sub-materi dan topik kecilnya
- tingkat kesulitan beserta alasannya
- bentuk soal: hafalan, kasus, kutipan, isi pasal, sejarah, kalimat negatif (kecuali/bukan), atau lainnya
- panjang cerita dan susunannya, misalnya situasi -> masalah -> pertanyaan
- kalimat tanya yang dipakai
- cara menjawab: mengingat, memahami, menerapkan, atau membandingkan
- panjang dan gaya pilihan jawaban
- cara pengecoh dibuat, misalnya benar tetapi tidak menjawab, terlalu umum, tertukar istilah, atau tindakan baik tetapi bukan yang paling tepat
- hal yang membuat satu jawaban paling tepat

Lalu simpulkan:
- jumlah soal per sub-materi, bentuk, dan kesulitan
- daftar pola bernomor (P1, P2, ...) dengan ciri dan jumlahnya
- topik yang sering muncul
- pola yang hanya muncul sekali, jangan dianggap pola umum

Simpan ke docs/pola-soal-twk.md. Isinya hanya pola, bukan salinan soal video.

TAHAP 3: CONTOH DULU
Tampilkan ringkasan pola, rencana pembagian soal, dan 5 soal contoh dengan pola berbeda.
BERHENTI dan tunggu persetujuan saya. Jangan lanjut ke tahap 4 sebelum saya setuju.

TAHAP 4: BUAT BANK SOAL
- Buat soal baru sesuai jumlah dan pembagian yang disetujui.
- Pola dan kesulitannya mirip video, tetapi kasus dan isinya baru.
- Satu soal hanya punya satu jawaban paling tepat. Pengecoh harus masuk akal.
- Panjang kelima pilihan seimbang. Jawaban benar jangan selalu paling panjang.
- Sebar kunci A-E secara merata dan acak.
- Pembahasan menjelaskan kenapa kunci benar dan kenapa pengecoh terkuat salah. Jangan sebut huruf pilihan (A-E), karena urutan bisa diacak.
- Cek pasal, undang-undang, tahun, dan tokoh ke sumber resmi yang berlaku. Kalau tidak bisa dipastikan, jangan dipakai.
- Soal Bahasa Indonesia mengikuti KBBI dan EYD yang berlaku.
- Bandingkan dengan semua soal di database/soal. Jangan ada soal yang sama atau hanya beda tipis.

TAHAP 5: FORMAT SEEDER
Baca dulu app/Questions/QuestionDraft.php, app/Questions/QuestionImporter.php, app/Console/Commands/SeedQuestions.php, dan satu paket di database/soal. Kalau berbeda dengan prompt ini, ikuti kode.

Folder: database/soal/YYYY_MM_DD_NNN_<nama paket>/soal.json
(YYYY_MM_DD = hari ini, NNN = nomor setelah paket terakhir)
Isi file adalah daftar JSON. Contoh satu soal:

[
  {
    "kode": "TRY-TWK-NAS-001",
    "sub_materi": "nasionalisme",
    "kesulitan": "sedang",
    "soal": "...",
    "opsi_a": "...",
    "opsi_b": "...",
    "opsi_c": "...",
    "opsi_d": "...",
    "opsi_e": "...",
    "kunci": "C",
    "pembahasan": "...",
    "sumber": "Soal buatan sendiri, pola tryout TWK"
  }
]

- sub_materi hanya: nasionalisme, integritas, bela-negara, empat-konsensus, bahasa-indonesia
- kesulitan hanya: mudah, sedang, sulit
- kode harus unik di semua paket
- TWK tidak memakai skor_a sampai skor_e, cukup kunci
- tanggal_soal tidak perlu diisi, otomatis dari nama folder
- jangan tambah kolom lain
- kalau soal perlu gambar, taruh di folder images dan isi gambar_soal serta deskripsi_soal

TAHAP 6: PERIKSA
1. Pastikan JSON valid, kode unik, jumlah soal benar, dan kunci tersebar.
2. Kerjakan ulang tiap soal tanpa melihat kunci. Kalau jawabannya berbeda atau ada dua jawaban benar, perbaiki.
3. Uji soal:seed hanya di database drilling_cpns_test. Pastikan nama databasenya benar sebelum menjalankan. Jalankan dua kali; yang kedua tidak boleh menambah soal.
4. Jangan menjalankan soal:fresh, dan jangan isi database utama sebelum saya minta.
5. Laporkan jumlah soal per sub-materi, kesulitan, pola, dan kunci, serta hal yang masih ragu.
