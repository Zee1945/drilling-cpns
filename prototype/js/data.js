/* Data contoh. Semua soal dan materi di sini hanya untuk prototipe. */
'use strict';
const SUBJECTS = {
  TWK: { name: 'Tes Wawasan Kebangsaan', n: 30, max: 150, min: 65, target: 40 },
  TIU: { name: 'Tes Intelegensia Umum', n: 35, max: 175, min: 80, target: 85 },
  TKP: { name: 'Tes Karakteristik Pribadi', n: 45, max: 225, min: 166, target: 40 },
};
// id, tes, kelompok, nama, [penjelasan, langkah, kata kunci, jebakan, trik]
const TOPICS = [
  ['nas','TWK','','Nasionalisme',['Cinta tanah air, menghargai keberagaman, dan menjaga persatuan bangsa.','Cari nilai yang diuji|Coret pilihan yang hanya menguntungkan satu kelompok|Pilih tindakan yang menjaga persatuan','persatuan, kepentingan bersama, keberagaman, identitas nasional','Menghargai budaya lain tidak berarti meninggalkan budaya sendiri.','Dahulukan kepentingan bangsa, lalu kelompok, lalu pribadi.']],
  ['int','TWK','','Integritas',['Pikiran, ucapan, dan tindakan selaras dengan kejujuran dan tanggung jawab.','Kenali pelanggaran atau godaannya|Cari tindakan yang jujur|Periksa apakah tindakannya juga bertanggung jawab','jujur, konsisten, tanggung jawab, konflik kepentingan','Diam saat melihat kecurangan terlihat aman, tetapi bukan integritas.','Tanya: apakah tindakan ini tetap benar saat tidak ada yang melihat?']],
  ['bel','TWK','','Bela Negara',['Kesediaan menjaga negara sesuai peran masing-masing. Bentuknya tidak hanya militer.','Kenali nilai bela negara|Sesuaikan dengan peran tokoh|Pilih tindakan yang nyata dan sah','cinta tanah air, sadar bernegara, setia pada Pancasila, rela berkorban','Jangan memilih tindakan yang melanggar hukum walaupun niatnya baik.','Tindakan nyata sesuai profesi biasanya lebih kuat daripada slogan.']],
  ['kon','TWK','','Empat Konsensus Kebangsaan',['Pancasila, UUD NRI 1945, NKRI, dan Bhinneka Tunggal Ika.','Tentukan konsensus yang dibahas|Ingat fungsinya|Cocokkan dengan kasus','dasar negara, hukum dasar, bentuk negara, semboyan','Dasar negara adalah Pancasila. UUD 1945 adalah hukum dasar tertulis.','Hafalkan pasangan: Pancasila-dasar, UUD-hukum, NKRI-bentuk, Bhinneka-semboyan.']],
  ['bin','TWK','','Bahasa Indonesia',['Memahami bacaan serta memakai kata dan kalimat dengan baik dan benar.','Baca pertanyaan dulu|Cari kalimat penting|Periksa ejaan dan makna','ide pokok, simpulan, kata baku, kalimat efektif','Pilihan bisa benar menurut pengetahuan umum, tetapi tidak ada di bacaan.','Untuk ide pokok, cek kalimat pertama dan terakhir.']],
  ['sil','TIU','Verbal','Silogisme',['Menarik kesimpulan yang pasti benar dari beberapa pernyataan.','Tulis pernyataan dengan simbol|Hubungkan bagian yang sama|Ambil kesimpulan yang pasti','semua, sebagian, jika-maka, tidak','“Semua A adalah B” tidak berarti “semua B adalah A”.','Semua + sebagian menghasilkan sebagian. Jika P maka Q; bukan Q, maka bukan P.']],
  ['ind','TIU','Verbal','Penalaran Induktif',['Mencari kesimpulan yang paling mungkin dari beberapa fakta.','Kumpulkan pola yang sama|Batasi kesimpulan pada data|Pilih yang paling didukung','cenderung, kemungkinan, pola, umumnya','Hindari kata selalu atau pasti jika datanya terbatas.','Pilihan yang hati-hati biasanya lebih tepat.']],
  ['ana','TIU','Verbal','Analitis',['Menyusun posisi atau jadwal berdasarkan beberapa syarat.','Buat kotak urutan|Isi syarat yang pasti|Gabungkan syarat yang berpasangan','tepat setelah, sebelum, antara, terakhir','“Setelah” tidak selalu berarti “tepat setelah”.','Mulai dari syarat yang paling mengikat.']],
  ['hit','TIU','Numerik','Berhitung',['Operasi bilangan, pecahan, persen, dan desimal.','Ubah ke bentuk termudah|Kerjakan kali dan bagi dulu|Periksa perkiraan hasil','persen, pecahan, desimal, urutan operasi','Jangan menjumlahkan sebelum mengali atau membagi.','Hafalkan 0,125 = 1/8; 0,375 = 3/8; 0,625 = 5/8.']],
  ['der','TIU','Numerik','Deret Angka',['Mencari pola untuk menentukan angka berikutnya.','Hitung selisih|Jika belum terlihat, cek perkalian|Cek pola selang-seling','selisih, rasio, loncat, kuadrat','Satu deret bisa berisi dua pola yang berselang-seling.','Selisih yang membesar dua kali lipat berarti ada perkalian 2.']],
  ['per','TIU','Numerik','Perbandingan Kuantitatif',['Membandingkan dua nilai atau lebih.','Hitung x|Hitung y|Bandingkan','lebih besar, sama, tidak dapat ditentukan','Nilai variabel yang tidak diketahui bisa positif atau negatif.','a% dari b selalu sama dengan b% dari a.']],
  ['cer','TIU','Numerik','Soal Cerita',['Mengubah cerita menjadi hitungan.','Tulis yang diketahui|Tulis yang ditanya|Buat persamaan','kecepatan, diskon, rata-rata, pekerja','Diskon 20% lalu 10% tidak sama dengan diskon 30%.','Pekerja × hari bernilai tetap jika pekerjaannya sama.']],
  ['ser','TIU','Figural','Serial',['Mencari gambar berikutnya dari perubahan yang berurutan.','Amati satu unsur|Catat perubahannya|Lanjutkan pola','putar, geser, tambah, berkurang','Bentuk yang mirip bisa berbeda arah.','Cek arah, jumlah, ukuran, lalu warna.']],
  ['alg','TIU','Figural','Analogi',['Menemukan hubungan dua gambar lalu menerapkannya pada gambar lain.','Bandingkan gambar 1 dan 2|Sebutkan perubahannya|Terapkan ke gambar 3','A banding B seperti C banding D','Perubahan bisa lebih dari satu.','Ucapkan hubungan dengan satu kalimat pendek.']],
  ['mat','TIU','Figural','Penalaran Matriks',['Mencari gambar yang hilang dari susunan baris dan kolom.','Cek pola baris|Cek pola kolom|Pilih yang cocok dengan keduanya','baris, kolom, jumlah, rotasi','Jangan berhenti setelah satu baris cocok.','Hitung unsur dulu sebelum melihat bentuk.']],
  ['pel','TKP','','Pelayanan Publik',['Melayani dengan ramah, cepat, adil, dan terus memperbaiki mutu.','Kenali kebutuhan warga|Pilih tindakan yang membantu langsung|Tetap ikuti aturan','ramah, cepat, adil, solusi','Melanggar prosedur demi cepat bukan pelayanan terbaik.','Pilih tindakan aktif yang menyelesaikan masalah.']],
  ['jej','TKP','','Jejaring Kerja',['Membangun dan menjaga kerja sama untuk mencapai tujuan.','Kenali tujuan bersama|Ajak pihak terkait|Pilih komunikasi yang saling menguntungkan','kolaborasi, koordinasi, peran, tujuan','Mengambil alih semua tugas bukan kerja sama.','Cari pilihan yang membuat semua pihak berperan.']],
  ['sos','TKP','','Sosial Budaya',['Menghargai perbedaan dan menjaga hubungan yang harmonis.','Pahami perbedaan|Hormati tanpa menghakimi|Cari cara agar semua terlibat','toleransi, adaptasi, setara, harmonis','Menghindar bukan bentuk toleransi yang aktif.','Pilih tindakan yang belajar dan merangkul.']],
  ['tik','TKP','','Adaptasi TIK',['Mau belajar teknologi dan memakainya secara bijak.','Terima perubahan|Pelajari alatnya|Gunakan dengan aman dan bantu rekan','digital, belajar, keamanan data, efisien','Cepat memakai alat baru tanpa cek keamanan bisa berbahaya.','Pilih yang belajar sendiri lalu berbagi.']],
  ['pro','TKP','','Profesionalisme',['Bekerja ahli, bertanggung jawab, dan berkomitmen.','Tentukan tugas utama|Akui masalah|Pilih solusi yang tuntas','akuntabel, prioritas, mutu, komitmen','Menunda dengan alasan sopan tetap menunda.','Pilih yang bertanggung jawab dan mencegah masalah berulang.']],
  ['rad','TKP','','Anti Radikalisme',['Menolak kekerasan dan pemaksaan serta menghargai perbedaan.','Kenali tanda bahaya|Jangan ikut menyebarkan|Cek fakta dan lapor lewat jalur benar','toleran, verifikasi, dialog, lapor','Menghadapi dengan emosi bisa memperburuk keadaan.','Pilih yang tenang, berdasar fakta, dan sesuai prosedur.']],
].map(([id, subject, group, name, l]) => ({ id, subject, group, name,
  lesson: { penjelasan: l[0], langkah: l[1].split('|'), kata: l[2], jebakan: l[3], trik: l[4] } }));

// Poin inti setiap sub-materi.
const INTI = {
  nas: 'Mengutamakan kepentingan bangsa|Menghargai suku, agama, dan budaya lain|Terbuka pada dunia tanpa kehilangan jati diri',
  int: 'Jujur walaupun tidak diawasi|Ucapan sama dengan tindakan|Berani menolak dan melaporkan kecurangan',
  bel: 'Dilakukan sesuai profesi dan kemampuan|Taat pada hukum|Melindungi persatuan dari ancaman',
  kon: 'Pancasila: dasar dan ideologi negara|UUD NRI 1945: hukum dasar tertulis|NKRI: bentuk negara|Bhinneka Tunggal Ika: semboyan negara',
  bin: 'Memahami isi dan simpulan bacaan|Memakai ejaan dan kata baku|Menyusun kalimat yang singkat dan jelas',
  sil: 'Semua A adalah B + sebagian C adalah A = sebagian C adalah B|Jika P maka Q + P = Q|Jika P maka Q + bukan Q = bukan P',
  ind: 'Bergerak dari contoh menuju pola umum|Kesimpulan bersifat mungkin, bukan pasti|Data yang lebih banyak membuat kesimpulan lebih kuat',
  ana: 'Syarat pasti diisi lebih dulu|Syarat berpasangan digabung menjadi satu blok|Kemungkinan yang melanggar syarat dicoret',
  hit: 'Kali dan bagi dikerjakan sebelum tambah dan kurang|Persen dapat diubah menjadi pecahan|Bilangan dibulatkan dulu untuk memperkirakan jawaban',
  der: 'Pola tambah atau kurang|Pola kali atau bagi|Pola bertingkat|Pola selang-seling',
  per: 'Hitung kedua nilai dengan cara yang sama|Samakan satuan sebelum membandingkan|Uji angka positif, negatif, dan nol jika ada variabel',
  cer: 'Kecepatan = jarak : waktu|Rata-rata = jumlah nilai : banyak data|Harga setelah diskon = harga × (100% − diskon)',
  ser: 'Perubahan arah|Perubahan jumlah|Perubahan ukuran atau posisi|Perubahan warna atau isi',
  alg: 'Temukan perubahan gambar 1 ke gambar 2|Terapkan perubahan yang sama pada gambar 3|Unsur yang tidak berubah harus tetap sama',
  mat: 'Pola bisa berjalan per baris|Pola bisa berjalan per kolom|Jawaban harus cocok untuk keduanya',
  pel: 'Ramah dan tidak membeda-bedakan|Cepat memberi solusi sesuai aturan|Memperbaiki layanan secara terus-menerus',
  jej: 'Berkomunikasi lebih dulu|Berbagi peran dan informasi|Mencari hasil yang membantu semua pihak',
  sos: 'Menghormati perbedaan|Mau belajar kebiasaan setempat|Melibatkan semua orang secara setara',
  tik: 'Terbuka pada alat baru|Menjaga keamanan data|Membantu rekan ikut beradaptasi',
  pro: 'Menyelesaikan tugas dengan mutu baik|Mengakui dan memperbaiki kesalahan|Mendahulukan tugas yang paling berdampak',
  rad: 'Menolak kekerasan dan pemaksaan|Memeriksa informasi sebelum percaya|Berdialog dan melapor lewat jalur resmi',
};
TOPICS.forEach(t => { t.lesson.inti = INTI[t.id].split('|'); });

// topik, soal, pilihan (pertama = kunci; TKP urut skor 5..1), pembahasan, kesulitan, gambar, deskripsi
const RAW = [
['nas','Budaya asing masuk dengan cepat lewat media sosial. Sikap yang paling mencerminkan nasionalisme adalah …',['Menyaring budaya asing dan memperkenalkan budaya daerah','Menolak semua budaya asing','Mengikuti budaya asing agar dianggap modern','Melarang teman memakai media sosial','Membiarkan karena itu urusan pribadi'],'Nasionalisme tetap terbuka, tetapi menyaring pengaruh luar dan menjaga identitas bangsa.','mudah'],
['nas','Sebuah tim terdiri dari beragam suku dan sering berbeda pendapat. Tindakan yang menjaga persatuan adalah …',['Mencari tujuan bersama melalui musyawarah','Mengikuti pendapat suku terbanyak','Memisahkan tim berdasarkan daerah','Menghindari pembahasan apa pun','Menyerahkan semua keputusan kepada satu orang'],'Musyawarah menghargai perbedaan dan mengarah pada tujuan bersama.','sedang'],
['int','Rekan meminta Anda mengisi daftar hadirnya padahal ia belum datang. Anda sebaiknya …',['Menolak dan memintanya mengisi sendiri saat hadir','Mengisi karena hanya sekali','Mengisi asal ia menggantikan Anda nanti','Pura-pura tidak membaca pesannya','Meminta orang lain mengisinya'],'Mengisi kehadiran orang lain adalah data tidak jujur.','mudah'],
['int','Anda ikut menilai lelang dan salah satu pesertanya saudara Anda. Langkah yang tepat adalah …',['Melaporkan konflik kepentingan dan mundur dari penilaian','Memberi nilai rendah agar terlihat adil','Tetap menilai dan diam','Memberi tahu saudara isi kriteria rahasia','Meminta saudara mengganti nama perusahaan'],'Konflik kepentingan harus dilaporkan supaya penilaian tetap adil.','sedang'],
['bel','Contoh bela negara oleh seorang guru adalah …',['Mengajar dengan sungguh-sungguh dan menanamkan nilai Pancasila','Memaksa siswa ikut latihan militer','Menyebarkan kabar ancaman yang belum jelas','Mengabaikan aturan sekolah demi ide sendiri','Hanya mengikuti upacara setahun sekali'],'Bela negara dilakukan sesuai peran dan profesi.','mudah'],
['bel','Anda menerima pesan yang dapat memecah belah warga, tetapi sumbernya tidak jelas. Tindakan bela negara adalah …',['Memeriksa fakta dan tidak menyebarkannya','Membagikan agar orang waspada','Membalas dengan hinaan','Mengubah isi pesan lalu menyebarkan','Menyalahkan kelompok yang disebut'],'Memeriksa fakta menjaga persatuan dan keselamatan bangsa.','sedang'],
['kon','Hukum dasar tertulis negara Indonesia adalah …',['UUD NRI Tahun 1945','Pancasila','Bhinneka Tunggal Ika','Peraturan Presiden','Ketetapan adat'],'UUD NRI Tahun 1945 adalah hukum dasar tertulis. Pancasila adalah dasar dan ideologi negara.','mudah'],
['kon','Semboyan yang menegaskan persatuan dalam keberagaman adalah …',['Bhinneka Tunggal Ika','Tut Wuri Handayani','Jalesveva Jayamahe','Swa Bhuwana Paksa','Kartika Eka Paksi'],'Bhinneka Tunggal Ika berarti berbeda-beda tetapi tetap satu.','mudah'],
['bin','Penulisan kata yang seluruhnya baku adalah …',['apotek, izin, risiko','apotik, izin, resiko','apotek, ijin, risiko','apotik, ijin, risiko','apotek, ijin, resiko'],'Bentuk bakunya adalah apotek, izin, dan risiko.','mudah'],
['bin','Kalimat yang paling efektif adalah …',['Para peserta memasuki ruangan.','Para peserta-peserta memasuki ke dalam ruangan.','Semua para peserta masuk ke dalam ruangan.','Peserta-peserta semua memasuki ke ruangan.','Para peserta semuanya masuk ke dalam ruang dalam.'],'“Para” sudah bermakna jamak dan “memasuki” tidak memerlukan “ke dalam”.','sedang'],
['sil','Semua analis teliti. Sebagian pegawai adalah analis. Kesimpulan yang pasti benar adalah …',['Sebagian pegawai teliti','Semua pegawai teliti','Semua yang teliti adalah analis','Tidak ada pegawai yang teliti','Semua analis adalah pegawai'],'Pegawai yang menjadi analis pasti teliti, jadi sebagian pegawai teliti.','mudah'],
['sil','Jika hujan, rapat diadakan daring. Rapat tidak diadakan daring. Jadi …',['Tidak hujan','Hujan','Rapat dibatalkan','Mungkin hujan','Rapat ditunda'],'Jika P maka Q. Bukan Q, maka bukan P.','sedang'],
['ind','Besi, tembaga, dan aluminium memuai saat dipanaskan. Kesimpulan yang paling mungkin adalah …',['Logam cenderung memuai saat dipanaskan','Semua benda pasti memuai','Hanya besi yang memuai','Logam tidak bisa menyusut','Panas mengubah logam menjadi cair'],'Ketiga contoh adalah logam, jadi kesimpulan dibatasi pada logam.','mudah'],
['ind','Tiga desa mendapat internet cepat. Setahun kemudian penjualan daring di ketiganya naik. Kesimpulan yang paling didukung adalah …',['Internet cepat mungkin membantu penjualan daring','Internet adalah satu-satunya penyebab','Semua desa pasti menjadi kaya','Penjualan langsung pasti turun','Internet tidak berpengaruh'],'Data menunjukkan hubungan yang mungkin, bukan satu-satunya sebab.','sedang'],
['ana','A, B, C, D, dan E antre. D paling belakang. B tepat setelah A. E tepat setelah C. C di depan A. Siapa di posisi ketiga?',['A','B','C','D','E'],'Pasangan CE berada di depan AB dan D terakhir: C, E, A, B, D.','sedang'],
['ana','Lima orang piket Senin–Jumat, satu orang per hari. Rini hari Rabu. Budi sehari sebelum Rini. Sari setelah Rini tetapi bukan Jumat. Tono bukan Senin. Orang kelima adalah Umi. Siapa piket Senin?',['Umi','Budi','Sari','Tono','Rini'],'Budi Selasa, Rini Rabu, Sari Kamis. Tono bukan Senin, jadi Tono Jumat dan Umi Senin.','sulit'],
['hit','25% × 480 + 3/4 × 160 = …',['240','220','200','260','280'],'25% × 480 = 120 dan 3/4 × 160 = 120. Jumlahnya 240.','mudah'],
['hit','0,375 × 64 + 18 : 0,6 = …',['54','70','34,8','42','60'],'3/8 × 64 = 24 dan 18 : 0,6 = 30. Jumlahnya 54.','sedang'],
['der','3, 7, 15, 31, 63, …',['127','125','126','129','95'],'Setiap angka dikali 2 lalu ditambah 1.','mudah'],
['der','5, 8, 13, 20, 29, …',['40','38','39','41','42'],'Selisihnya 3, 5, 7, 9, lalu 11. Jadi 29 + 11 = 40.','mudah'],
['per','x = 40% dari 75 dan y = 75% dari 40. Hubungan yang benar adalah …',['x = y','x > y','x < y','x = 2y','Tidak dapat ditentukan'],'Keduanya bernilai 30.','mudah'],
['per','x = 2⁵ dan y = 5². Hubungan yang benar adalah …',['x > y','x < y','x = y','x = 2y','Tidak dapat ditentukan'],'x = 32 dan y = 25.','mudah'],
['cer','Enam pekerja menyelesaikan pekerjaan dalam 15 hari. Dengan kecepatan sama, 10 pekerja butuh …',['9 hari','8 hari','10 hari','12 hari','25 hari'],'6 × 15 = 90. Lalu 90 : 10 = 9 hari.','mudah'],
['cer','Harga tas Rp250.000 didiskon 20%, lalu didiskon lagi 10%. Harga akhirnya …',['Rp180.000','Rp175.000','Rp185.000','Rp170.000','Rp200.000'],'250.000 × 0,8 = 200.000. Lalu × 0,9 = 180.000.','sedang'],
['ser','Gambar berikutnya adalah …',['@arrow:180','@arrow:0','@arrow:90','@arrow:225','@arrow:270'],'Panah berputar 45 derajat searah jarum jam setiap langkah.','mudah','row|arrow:0|arrow:45|arrow:90|arrow:135|?','Empat panah berurutan: atas, kanan atas, kanan, kanan bawah, lalu tanda tanya.'],
['ser','Gambar berikutnya adalah …',['@poly:7','@poly:6','@poly:5','@poly:3','@poly:8'],'Jumlah sisi bertambah satu: 3, 4, 5, 6, lalu 7.','mudah','row|poly:3|poly:4|poly:5|poly:6|?','Segitiga, segi empat, segi lima, segi enam, lalu tanda tanya.'],
['alg','Gambar 1 banding gambar 2 seperti gambar 3 banding …',['@fill:5','@poly:5','@fill:4','@fill:6','@poly:4'],'Bentuk tetap sama, tetapi bagian dalamnya diisi.','mudah','row|poly:4|fill:4|poly:5|?','Segi empat kosong, segi empat terisi, segi lima kosong, lalu tanda tanya.'],
['alg','Gambar 1 banding gambar 2 seperti gambar 3 banding …',['@arrow:270','@arrow:90','@arrow:0','@arrow:180','@arrow:45'],'Arah panah berbalik 180 derajat.','sedang','row|arrow:0|arrow:180|arrow:90|?','Panah atas, panah bawah, panah kanan, lalu tanda tanya.'],
['mat','Pilih gambar yang melengkapi matriks.',['@dots:5','@dots:4','@dots:6','@dots:3','@dots:2'],'Setiap baris dan kolom bertambah satu titik.','mudah','grid|dots:1|dots:2|dots:3|dots:2|dots:3|dots:4|dots:3|dots:4|?','Matriks 3 kali 3. Jumlah titik: baris satu 1, 2, 3; baris dua 2, 3, 4; baris tiga 3, 4, tanda tanya.'],
['mat','Pilih gambar yang melengkapi matriks.',['@arrow:0','@arrow:90','@arrow:180','@arrow:270','@arrow:45'],'Panah berputar 90 derajat ke kanan dari satu kolom ke kolom berikutnya.','sedang','grid|arrow:0|arrow:90|arrow:180|arrow:90|arrow:180|arrow:270|arrow:180|arrow:270|?','Matriks panah. Baris satu: atas, kanan, bawah. Baris dua: kanan, bawah, kiri. Baris tiga: bawah, kiri, tanda tanya.'],
['pel','Seorang lansia bingung mengisi formulir saat antrean panjang. Anda …',['Membantunya sambil meminta rekan melayani antrean','Menjelaskan langkahnya sampai ia paham','Memberi contoh formulir yang sudah terisi','Memintanya bertanya kepada pengunjung lain','Memintanya datang lagi saat sepi'],'Pilihan terbaik membantu lansia tanpa mengorbankan antrean.','mudah'],
['pel','Warga mengeluh layanan lambat dengan nada marah. Anda …',['Mendengarkan, meminta maaf, memberi solusi, dan mencatat perbaikan','Mendengarkan dan memberi solusi','Menjelaskan penyebab keterlambatan','Mengarahkan ke kotak saran','Memintanya tenang sebelum mau melayani'],'Tanggapan terbaik menyelesaikan keluhan dan mencegah terulang.','sedang'],
['jej','Proyek Anda membutuhkan data dari unit lain yang sulit dihubungi. Anda …',['Menemui unit itu dan menyepakati jadwal yang membantu kedua pihak','Menghubungi penanggung jawab lewat jalur resmi','Meminta atasan menghubungkan','Menunggu sampai mereka membalas','Memakai data lama tanpa memberi tahu'],'Kolaborasi aktif dan kesepakatan bersama paling tepat.','sedang'],
['jej','Anggota baru tim belum mengenal siapa pun. Anda …',['Mengenalkannya dan melibatkannya dalam diskusi','Mengajaknya berkenalan','Memberi daftar kontak tim','Menunggu ia bertanya','Membiarkannya menyesuaikan diri sendiri'],'Melibatkan anggota baru membangun jejaring yang nyata.','mudah'],
['sos','Anda pindah ke daerah dengan kebiasaan yang berbeda. Anda …',['Mempelajari kebiasaan setempat dan ikut kegiatan warga','Bertanya kepada rekan tentang kebiasaan setempat','Mengamati lebih dulu','Bergaul dengan orang sedaerah saja','Meminta warga memahami kebiasaan Anda'],'Belajar dan terlibat membangun hubungan yang harmonis.','mudah'],
['sos','Rekan diejek karena logat daerahnya. Anda …',['Menegur dengan sopan dan mengajak tim saling menghargai','Menegur pelaku secara pribadi','Menghibur rekan yang diejek','Mengalihkan pembicaraan','Ikut tertawa agar suasana cair'],'Tindakan terbaik menghentikan ejekan dan membangun saling menghargai.','sedang'],
['tik','Kantor mengganti arsip kertas menjadi aplikasi. Anda …',['Mempelajarinya lalu membantu rekan memakai dengan aman','Mengikuti pelatihan dengan sungguh-sungguh','Mencoba fitur yang diperlukan','Menunggu rekan mengajari','Tetap memakai kertas selama bisa'],'Belajar aktif dan berbagi adalah adaptasi terbaik.','mudah'],
['tik','Anda menerima tautan mencurigakan yang mengatasnamakan kantor. Anda …',['Tidak membuka, melapor ke tim TI, dan mengingatkan rekan','Melapor ke tim TI','Menghapus pesan','Bertanya kepada rekan apakah sudah membuka','Membuka untuk memastikan isinya'],'Tindakan terbaik mengamankan diri dan organisasi.','mudah'],
['pro','Anda menemukan kesalahan pada laporan yang sudah dikirim. Anda …',['Melapor, memperbaiki, dan mencegahnya terulang','Segera mengirim perbaikan','Memberi tahu atasan dan menunggu arahan','Memperbaiki pada laporan berikutnya','Diam selama tidak ada yang tahu'],'Akui kesalahan, perbaiki, dan cegah terulang.','mudah'],
['pro','Dua tugas mendesak datang bersamaan. Anda …',['Menilai dampak, menyusun prioritas, dan memberi kabar kepada pihak terkait','Mengerjakan yang paling mendesak dulu','Meminta atasan menentukan urutan','Mengerjakan yang paling mudah dulu','Menunda keduanya sampai ada waktu luang'],'Prioritas berdasarkan dampak dan komunikasi menunjukkan profesionalisme.','sedang'],
['rad','Grup keluarga menyebarkan ajakan membenci kelompok lain. Anda …',['Menjelaskan fakta dengan santun dan mengajak berhenti menyebarkan','Mengirim sumber yang benar','Menegur pengirim secara pribadi','Mengabaikan pesan','Keluar dari grup sambil marah'],'Tanggapan terbaik santun, berdasar fakta, dan menghentikan penyebaran.','sedang'],
['rad','Teman mulai mendukung kekerasan atas nama keyakinan. Anda …',['Mengajaknya berdialog dan mencari bantuan pihak berwenang bila perlu','Mengajaknya berdiskusi dengan tokoh yang dipercaya','Menasihatinya sekali','Menjauhinya','Mempermalukannya di media sosial'],'Dialog dan jalur yang benar mencegah bahaya tanpa kekerasan.','sedang'],
];
function figAlt(d) {
  const [k, v] = d.split(':');
  return k === 'arrow' ? 'Panah putar ' + v + ' derajat' : k === 'poly' ? 'Segi ' + v + ' kosong' : k === 'fill' ? 'Segi ' + v + ' terisi' : v + ' titik';
}
function buildQuestion(r, i) {
  const [topic, text, opts, why, level, img, alt] = r;
  const tkp = TOPICS.find(t => t.id === topic).subject === 'TKP';
  const list = opts.map((t, k) => ({ text: t[0] === '@' ? '' : t, fig: t[0] === '@' ? t.slice(1) : '', alt: t[0] === '@' ? figAlt(t.slice(1)) : '', img: '', score: tkp ? 5 - k : (k ? 0 : 5) }));
  // Acak dengan urutan tetap, supaya kunci tidak selalu di A.
  let s = i * 7919 + 17;
  for (let k = 4; k > 0; k--) { s = (s * 1103 + 12345) % 65537; const j = s % (k + 1); [list[k], list[j]] = [list[j], list[k]]; }
  return { id: 'q' + i, code: topic.toUpperCase() + '-' + String(i + 1).padStart(3, '0'), topic, text, level, why, fig: img || '', img: '', alt: alt || '', whyImg: '', whyAlt: '', source: 'Contoh prototipe', options: list };
}
const BASE_QUESTIONS = RAW.map(buildQuestion);
const SEED_BATCHES = [
  { name: '2026_12_01_001_soal_dasar', note: '42 soal contoh', done: true },
  { name: '2026_12_02_001_deret', note: 'Isi berubah setelah dijalankan', done: true, changed: true },
  { name: '2026_12_03_001_tambahan', note: '2 soal baru', done: false, rows: [
    ['der','2, 6, 18, 54, …',['162','108','148','160','216'],'Setiap angka dikali 3.','mudah'],
    ['hit','15% × 200 + 45 = …',['75','65','70','80','85'],'15% × 200 = 30. Lalu 30 + 45 = 75.','mudah']] },
];
