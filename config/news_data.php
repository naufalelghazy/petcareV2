<?php
/**
 * Data artikel berita dan tips perawatan hewan peliharaan untuk halaman publik PetCare.
 */

function getNewsCategories(): array
{
    return [
        'tips' => 'Tips & Inspirasi',
        'berita' => 'Berita',
        'event' => 'Event',
    ];
}

function getAllNews(): array
{
    return [
        [
            'slug' => 'memilih-pakan-dan-pasir-kucing-agar-rumah-bersih',
            'title' => 'Cara Memilih Pakan dan Pasir Kucing agar Rumah Tetap Bersih',
            'category' => 'tips',
            'date' => '2026-12-07',
            'read_time' => '5 mnt baca',
            'image' => 'assets/images/news/news_cat_nutrition.jpg?v=2',
            'image_alt' => 'Kucing makan dari mangkuk keramik putih di atas alas jendela',
            'excerpt' => 'Panduan memilih kombinasi pakan bernutrisi dan pasir kucing minim debu agar area makan dan litter box tetap higienis.',
            'intro' => [
                'Menjaga rumah tetap wangi dan bersih saat memelihara kucing sering menjadi tantangan tersendiri, terutama di hunian tertutup atau apartemen dengan sirkulasi udara terbatas. Banyak pemilik mengira bau kurang sedap hanya muncul karena jadwal bersih-bersih yang terlambat, padahal kualitas pakan dan jenis pasir yang dipakai justru memegang peran paling besar.',
                'Komposisi nutrisi dalam pakan menentukan tekstur serta bau kotoran, sementara daya serap pasir memengaruhi seberapa cepat kelembapan terkunci di dalam litter box. Berikut langkah praktis untuk menata keduanya agar kucing merasa nyaman sekaligus rumah tetap segar sepanjang hari.',
            ],
            'sections' => [
                [
                    'heading' => 'Pilih pasir yang menggumpal rapat dan rendah debu',
                    'paragraphs' => [
                        'Pasir bentonite halus atau pasir berbahan tahu (tofu litter) membantu menyerap cairan lebih cepat sehingga bau amonia tidak menyebar ke ruangan lain. Gumpalan yang padat juga mempermudah proses pembersihan tanpa membuang terlalu banyak pasir bersih di sekitarnya.',
                        'Hindari pasir beraroma parfum menyengat karena penciuman kucing jauh lebih peka dibanding manusia. Aroma buatan yang terlalu kuat justru dapat membuat kucing stres dan enggan menggunakan litter box.',
                    ],
                ],
                [
                    'heading' => 'Pisahkan area makan dari kotak pasir',
                    'paragraphs' => [
                        'Secara naluriah, kucing tidak menyukai makan atau minum terlalu dekat dengan tempat buang air. Jika memungkinkan, beri jarak minimal dua meter antara mangkuk makan dan litter box, atau letakkan di sudut ruangan yang berbeda dengan ventilasi baik.',
                        'Tambahkan alas silikon atau keset karet tahan air di bawah kedua area. Serpihan kibble maupun butiran pasir yang terbawa telapak kaki akan tertahan di satu titik dan jauh lebih mudah dibersihkan setiap sore.',
                    ],
                ],
                [
                    'heading' => 'Perhatikan komposisi pakan harian',
                    'paragraphs' => [
                        'Pakan dengan protein hewani yang mudah dicerna membantu saluran pencernaan bekerja efisien dan mengurangi bau kotoran secara alami. Sebaliknya, terlalu banyak bahan pengisi atau pergantian merek secara mendadak bisa memicu feses lembek dan perut kembung.',
                        'Pastikan air minum segar selalu tersedia di mangkuk terpisah agar hidrasi kucing terjaga dan risiko gangguan saluran kemih dapat ditekan.',
                    ],
                    'bullets' => [
                        'Bersihkan gumpalan kotoran dari litter box minimal dua kali sehari.',
                        'Cuci mangkuk makan dan minum dengan sabun lembut serta air bersih setiap hari.',
                        'Kuras dan cuci kotak pasir secara menyeluruh setiap dua hingga tiga minggu.',
                        'Catat reaksi alergi makanan di profil anabul sebelum mencoba merek pakan baru.',
                    ],
                ],
                [
                    'heading' => 'Transisi bertahap saat mengganti merek',
                    'paragraphs' => [
                        'Bila ingin beralih ke pakan atau pasir baru, lakukan secara bertahap selama tujuh hari dengan mencampur porsi lama dan baru. Cara ini membantu sistem pencernaan serta kebiasaan anabul beradaptasi tanpa penolakan.',
                    ],
                ],
            ],
        ],
        [
            'slug' => 'aktivitas-dan-mainan-aman-libur-panjang',
            'title' => 'Aktivitas dan Mainan Aman untuk Kucing dan Anjing saat Libur Panjang',
            'category' => 'berita',
            'date' => '2026-12-02',
            'read_time' => '4 mnt baca',
            'image' => 'assets/images/news/news_pet_toys.jpg?v=2',
            'image_alt' => 'Anjing border collie menangkap bola tenis saat bermain aktif',
            'excerpt' => 'Pilihan mainan interaktif yang melatih insting berburu sekaligus mencegah stres ketika jadwal rumah berubah selama masa liburan.',
            'intro' => [
                'Musim liburan panjang biasanya membawa perubahan besar di rumah, mulai dari jadwal makan yang bergeser, kehadiran tamu baru, hingga pemilik yang lebih sering bepergian. Bagi kucing maupun anjing, perubahan rutinitas ini mudah memicu kebosanan atau bahkan perilaku cemas seperti menggigit perabotan.',
                'Memberikan stimulasi fisik dan mental yang tepat membantu menyalurkan energi anabul secara positif. Sebelum memilih permainan baru untuk menemani liburan di rumah, simak panduan keamanan dan ide aktivitas berikut.',
            ],
            'sections' => [
                [
                    'heading' => 'Jaga rutinitas bermain setiap hari',
                    'paragraphs' => [
                        'Sesi bermain yang konsisten memberi rasa aman di tengah kesibukan liburan. Dua sesi singkat berdurasi 10 hingga 15 menit pada pagi dan sore hari sudah cukup membantu anabul melepas energi berlebih sekaligus menjaga berat badan ideal.',
                        'Akhiri setiap sesi bermain dengan camilan kecil atau makan malam agar anabul merasakan ritme alami antara beraktivitas dan beristirahat.',
                    ],
                ],
                [
                    'heading' => 'Pilih mainan sesuai ukuran mulut',
                    'paragraphs' => [
                        'Tidak semua mainan yang terlihat lucu aman dipakai tanpa pengawasan. Bagian kecil seperti kancing mata boneka, pita tipis, atau busa rapuh berisiko tertelan dan menyumbat saluran pencernaan.',
                        'Periksa jahitan serta permukaan karet mainan setiap minggu. Segera ganti mainan yang sudah mulai sobek atau pecah sebelum sempat digigit habis.',
                    ],
                    'bullets' => [
                        'Anjing aktif: bola karet padat sesuai rahang, tali kepang katun, dan puzzle feeder.',
                        'Kucing rumahan: tongkat bulu (feather teaser) dengan pengawasan, terowongan lipat, dan papan garuk.',
                        'Simpan mainan bertali tipis di laci tertutup setelah sesi bermain selesai.',
                    ],
                ],
                [
                    'heading' => 'Variasikan tantangan sederhana di dalam rumah',
                    'paragraphs' => [
                        'Permainan penciuman seperti menyembunyikan beberapa butir kibble di dalam handuk tergulung sangat efektif melatih fokus anjing dan kucing tanpa membutuhkan ruang luas. Latihan sederhana selama lima menit dapat memberikan efek lelah mental yang setara dengan jalan santai singkat.',
                    ],
                ],
            ],
        ],
        [
            'slug' => 'masalah-kulit-kucing-yang-perlu-diwaspadai',
            'title' => '7 Masalah Kulit Kucing yang Perlu Diwaspadai Pemilik',
            'category' => 'tips',
            'date' => '2026-11-26',
            'read_time' => '6 mnt baca',
            'image' => 'assets/images/news/news_vet_skin.jpg?v=2',
            'image_alt' => 'Dua dokter hewan memeriksa kucing di meja ruang pemeriksaan klinik',
            'excerpt' => 'Kenali gejala awal jamur, kutu, alergi pakan, dan iritasi shampo pada kulit kucing sebelum berkembang menjadi infeksi.',
            'intro' => [
                'Bulu yang lebat sering kali menyembunyikan gangguan kulit hingga kondisinya telanjur meluas. Tidak sedikit pemilik baru menyadari adanya masalah ketika kucing mulai menggaruk tanpa henti, muncul area botak kecil, atau kulit terasa kasar saat dielus.',
                'Memeriksa permukaan kulit secara singkat sambil menyisir bulu setiap minggu dapat membantu mendeteksi gejala sejak dini. Kenali tujuh kondisi kulit yang paling sering ditangani dokter hewan berikut agar Anda dapat mengambil langkah penanganan yang tepat.',
            ],
            'sections' => [
                [
                    'heading' => 'Gejala awal yang mudah terlihat di rumah',
                    'paragraphs' => [
                        'Perhatikan perubahan perilaku sehari-hari seperti menjilati satu area tubuh berulang kali, sering menggelengkan kepala, atau muncul bintik hitam mirip bubuk kopi di sela bulu. Tanda-tanda kecil ini merupakan sinyal awal iritasi kulit atau parasit.',
                    ],
                ],
                [
                    'heading' => 'Kondisi kulit yang paling sering ditemui di klinik',
                    'paragraphs' => [
                        'Setiap gangguan kulit memerlukan terapi yang berbeda. Penggunaan salep bebas atau shampo antijamur tanpa diagnosis justru dapat memperparah radang jika penyebab sebenarnya adalah alergi makanan atau infeksi bakteri.',
                    ],
                    'bullets' => [
                        'Ringworm (jamur dermatofita) dengan pola bulu rontok melingkar dan kulit bersisik.',
                        'Dermatitis alergi gigitan kutu di area pangkal ekor, punggung bawah, dan leher.',
                        'Alergi makanan yang memicu gatal kronis di sekitar wajah, dagu, dan telinga.',
                        'Tungau telinga (ear mites) dengan kotoran cokelat gelap kering dan bau menyengat.',
                        'Acne dagu kucing akibat penumpukan minyak dari mangkuk makan berbahan plastik.',
                        'Infeksi bakteri sekunder yang muncul dari luka garukan berulang.',
                        'Kulit kering atau iritasi ringan karena penggunaan shampo berpewangi kuat.',
                    ],
                ],
                [
                    'heading' => 'Kapan perlu segera ke dokter hewan',
                    'paragraphs' => [
                        'Segera jadwalkan konsultasi apabila luka tampak basah, bernanah, berbau tajam, menyebar cepat dalam hitungan hari, atau disertai penurunan nafsu makan. Pemeriksaan dini juga mencegah penularan jamur maupun kutu ke anabul lain di rumah.',
                    ],
                ],
            ],
        ],
        [
            'slug' => 'area-main-vertikal-kucing-rumahan',
            'title' => 'Membuat Area Main Vertikal yang Nyaman untuk Kucing Rumahan',
            'category' => 'tips',
            'date' => '2026-11-18',
            'read_time' => '4 mnt baca',
            'image' => 'assets/images/news/news_cat_shelf.jpg?v=2',
            'image_alt' => 'Kucing putih bersantai di menara tinggi dekat jendela sambil bermain bulu',
            'excerpt' => 'Rak dinding kayu dan ruang observasi dekat jendela membantu kucing indoor tetap aktif, tenang, dan merasa memiliki teritori aman.',
            'intro' => [
                'Kucing yang tinggal sepenuhnya di dalam rumah cenderung menghabiskan sebagian besar waktunya di ruangan yang sama setiap hari. Tanpa ruang eksplorasi tambahan, mereka mudah merasa bosan, kurang bergerak, atau menjadi terlalu sensitif ketika ada tamu datang.',
                'Memanfaatkan tinggi dinding sebagai area main vertikal adalah solusi praktis yang tidak memakan banyak luas lantai. Dengan rancangan sederhana dan aman, kucing dapat memanjat, mengawasi sekitar dari ketinggian, sekaligus beristirahat lebih tenang.',
            ],
            'sections' => [
                [
                    'heading' => 'Mengapa ruang vertikal penting bagi kucing',
                    'paragraphs' => [
                        'Secara alami, posisi tinggi memberi kucing rasa aman karena mereka dapat memantau pergerakan di ruangan tanpa merasa terancam. Di rumah dengan dua ekor kucing atau lebih, jalur vertikal juga membantu mengurangi persaingan wilayah saat beristirahat.',
                    ],
                ],
                [
                    'heading' => 'Prinsip pemasangan yang aman',
                    'paragraphs' => [
                        'Pilih kayu solid yang kokoh dan pasang bracket logam langsung ke rangka dinding atau dinding bata agar sanggup menahan hentakan lompatan kucing dewasa. Susun jarak antarpapan seperti anak tangga supaya kucing senior maupun anak kucing dapat turun dengan mulus.',
                    ],
                    'bullets' => [
                        'Lapisi permukaan papan dengan karpet tipis antiselip agar cakar punya pijakan kuat.',
                        'Pasang kawat atau jaring pengaman rapat pada jendela yang berdekatan dengan rak.',
                        'Jauhkan tanaman hias yang beracun bagi kucing seperti lily, dieffenbachia, dan lidah buaya.',
                    ],
                ],
                [
                    'heading' => 'Sesuaikan dengan sudut cahaya alami',
                    'paragraphs' => [
                        'Menempatkan satu dudukan atau menara dekat jendela yang terkena sinar matahari pagi akan cepat menjadi titik favorit anabul. Pantau pergerakan di luar ruangan memberi hiburan visual alami sepanjang hari.',
                    ],
                ],
            ],
        ],
        [
            'slug' => 'seberapa-sering-kucing-dan-anjing-grooming',
            'title' => 'Seberapa Sering Kucing dan Anjing Sebaiknya Grooming?',
            'category' => 'tips',
            'date' => '2026-11-05',
            'read_time' => '4 mnt baca',
            'image' => 'assets/images/news/news_grooming.jpg?v=2',
            'image_alt' => 'Anjing kecil dibilas dengan air hangat saat sesi mandi grooming',
            'excerpt' => 'Frekuensi mandi, potong kuku, dan pembersihan telinga disesuaikan dengan panjang bulu, jenis kulit, dan aktivitas harian anabul.',
            'intro' => [
                'Pertanyaan yang paling sering ditanyakan pemilik anabul saat berkunjung ke salon adalah seberapa sering sebenarnya hewan perlu dimandikan. Jadwal yang tepat tidak bisa disamakan untuk semua ras karena jenis bulu, kadar minyak kulit, dan gaya hidup setiap hewan berbeda.',
                'Mandi terlalu sering dapat menghilangkan lapisan pelindung alami kulit sehingga bulu tampak kusam, sedangkan jeda terlalu lama memudahkan terbentuknya gimbal dan sarang kotoran. Gunakan panduan praktis berikut sebagai patokan awal di rumah.',
            ],
            'sections' => [
                [
                    'heading' => 'Panduan umum berdasarkan jenis bulu',
                    'paragraphs' => [
                        'Selain mandi penuh, perawatan harian seperti menyisir bulu serta memeriksa telinga memiliki pengaruh besar terhadap kenyamanan anabul di antara sesi salon.',
                    ],
                    'bullets' => [
                        'Kucing berbulu pendek indoor: mandi tiap 6 sampai 8 minggu.',
                        'Kucing berbulu panjang (Persia, Maine Coon): mandi tiap 4 minggu disertai sisir harian.',
                        'Anjing aktif atau berbulu tebal: mandi tiap 3 sampai 4 minggu.',
                        'Potong kuku dan bersih telinga: periksa setiap 2 sampai 4 minggu.',
                    ],
                ],
                [
                    'heading' => 'Gunakan shampo khusus sesuai kondisi kulit',
                    'paragraphs' => [
                        'Kulit kucing dan anjing memiliki tingkat keasaman berbeda dari kulit manusia, sehingga pemakaian sabun rumah tangga berisiko memicu gatal dan ketombe. Selalu sampaikan riwayat alergi shampo atau kulit sensitif kepada groomer sebelum sesi dimulai agar formula hypoallergenic atau medicated yang sesuai dapat disiapkan.',
                    ],
                ],
                [
                    'heading' => 'Persiapan ringan sebelum datang ke salon',
                    'paragraphs' => [
                        'Pastikan kondisi tubuh anabul fit, tidak sedang demam atau diare, dan beri jeda makan sekitar satu jam sebelum mandi agar mereka lebih rileks selama proses pengeringan.',
                    ],
                ],
            ],
        ],
        [
            'slug' => 'checklist-sebelum-menitipkan-anabul-di-pet-hotel',
            'title' => 'Checklist Persiapan Sebelum Menitipkan Anabul di Pet Hotel',
            'category' => 'berita',
            'date' => '2026-10-24',
            'read_time' => '5 mnt baca',
            'image' => 'assets/images/news/news_pet_hotel.jpg?v=2',
            'image_alt' => 'Kucing beristirahat tenang di tempat tidur sofa di dalam kamar penitipan',
            'excerpt' => 'Hal penting yang perlu disiapkan pemilik sebelum check-in agar anabul cepat beradaptasi di kamar inap.',
            'intro' => [
                'Bepergian keluar kota atau menghadapi jadwal kerja padat sering membuat pemilik merasa khawatir ketika harus meninggalkan anabul sendirian di rumah. Menitipkan mereka di pet hotel ber-AC menjadi pilihan aman selama tempat inap memiliki pengawasan rutin serta standar kebersihan yang baik.',
                'Agar masa menginap berjalan mulus tanpa stres berlebih pada hari pertama, ada beberapa persiapan sederhana yang sebaiknya dilengkapi sejak beberapa hari sebelum tanggal check-in.',
            ],
            'sections' => [
                [
                    'heading' => 'Pastikan kondisi kesehatan dan vaksinasi mutakhir',
                    'paragraphs' => [
                        'Kelengkapan vaksinasi inti serta status bebas kutu dan jamur melindungi bukan hanya anabul Anda, tetapi juga seluruh tamu kamar di sekitarnya. Bila ada riwayat penyakit kronis atau jadwal obat harian, sampaikan dosis dan jam pemberian secara tertulis kepada petugas.',
                    ],
                ],
                [
                    'heading' => 'Barang yang disarankan untuk dibawa',
                    'paragraphs' => [
                        'Aroma familier dari rumah membantu menurunkan rasa asing di lingkungan baru, terutama bagi kucing yang biasanya cukup pemalu pada malam pertama.',
                    ],
                    'bullets' => [
                        'Pakan harian sesuai takaran normal untuk mencegah gangguan pencernaan akibat ganti merek.',
                        'Selimut kecil atau mainan favorit yang masih menyimpan aroma rumah.',
                        'Catatan daftar alergi makanan dan sensitivitas terhadap shampo atau alas tidur.',
                        'Nomor kontak darurat pemilik yang mudah dihubungi selama masa penitipan.',
                    ],
                ],
                [
                    'heading' => 'Atur waktu pengantaran lebih awal',
                    'paragraphs' => [
                        'Mengantar anabul pada pagi atau siang hari memberi mereka waktu lebih panjang untuk mengenali kamar sebelum lampu malam diredupkan. Pastikan profil anabul di portal pelanggan sudah diperbarui agar staf dapat langsung meninjau catatan khusus saat check-in.',
                    ],
                ],
            ],
        ],
        [
            'slug' => 'jadwal-pemeriksaan-gigi-dan-vaksinasi-akhir-tahun',
            'title' => 'Jadwal Pemeriksaan Gigi dan Vaksinasi Rutin Akhir Tahun',
            'category' => 'event',
            'date' => '2026-10-12',
            'read_time' => '4 mnt baca',
            'image' => 'assets/images/news/news_vet_checkup.jpg?v=2',
            'image_alt' => 'Dokter hewan memeriksa anjing Maltese menggunakan stetoskop di klinik',
            'excerpt' => 'Manfaatkan akhir tahun untuk mengecek ulang jadwal vaksin booster dan kebersihan gigi anabul sebelum musim libur tiba.',
            'intro' => [
                'Menjelang pergantian tahun, banyak pemilik hewan fokus merencanakan perjalanan atau agenda keluarga hingga lupa memeriksa kalender vaksinasi dan jadwal check-up anabul. Padahal, akhir tahun merupakan waktu yang tepat untuk melakukan evaluasi kesehatan menyeluruh sebelum memasuki periode liburan yang padat.',
                'Pemeriksaan rutin saat kondisi hewan tampak sehat justru menjadi kunci mencegah penyakit serius di kemudian hari. Berikut beberapa bagian penting yang perlu dicek bersama dokter hewan pada kunjungan berkala.',
            ],
            'sections' => [
                [
                    'heading' => 'Pemeriksaan berkala mencegah biaya perawatan besar',
                    'paragraphs' => [
                        'Penumpukan karang gigi, radang gusi, serta penurunan daya tahan akibat keterlambatan vaksin booster sering berkembang diam-diam. Banyak pemilik baru menyadarinya saat hewan berhenti makan, mengeluarkan air liur berlebih, atau tampak lesu.',
                    ],
                ],
                [
                    'heading' => 'Layanan yang termasuk dalam sesi check-up',
                    'paragraphs' => [
                        'Pemesanan jadwal konsultasi dapat dilakukan langsung melalui portal pelanggan agar riwayat kunjungan, berat badan, dan catatan medis tersimpan rapi di profil masing-masing anabul.',
                    ],
                    'bullets' => [
                        'Penimbangan berat badan serta pemeriksaan suhu tubuh dan detak jantung.',
                        'Evaluasi kesehatan gigi, gusi, mata, dan kebersihan liang telinga.',
                        'Verifikasi tanggal vaksin tahunan, booster, serta jadwal obat cacing berkala.',
                    ],
                ],
                [
                    'heading' => 'Bawa catatan perubahan kebiasaan di rumah',
                    'paragraphs' => [
                        'Jika Anda melihat perubahan pola minum, berat badan naik atau turun perlahan, maupun suara batuk ringan dalam sebulan terakhir, catat waktunya agar dokter dapat melakukan pemeriksaan lebih terarah.',
                    ],
                ],
            ],
        ],
        [
            'slug' => 'persiapan-adopsi-anabul-pertama-kali',
            'title' => 'Persiapan Adopsi Anabul Pertama Kali untuk Rumah Ramah Hewan',
            'category' => 'event',
            'date' => '2026-10-03',
            'read_time' => '5 mnt baca',
            'image' => 'assets/images/news/news_adoption.jpg?v=2',
            'image_alt' => 'Kucing tabby tertidur nyaman dalam pelukan pemilik barunya',
            'excerpt' => 'Langkah praktis menyiapkan sudut aman, perlengkapan dasar, dan pemeriksaan dokter awal bagi anabul baru di rumah.',
            'intro' => [
                'Membawa pulang kucing atau anjing adopsi untuk pertama kalinya adalah momen yang menyenangkan sekaligus penuh tanggung jawab. Lingkungan baru, aroma asing, dan wajah manusia yang belum dikenal dapat membuat anabul merasa tegang selama beberapa hari awal.',
                'Kunci keberhasilan adaptasi terletak pada kesabaran dan kesiapan rumah sebelum hari penjemputan tiba. Panduan berikut membantu Anda menciptakan transisi yang tenang sejak jam pertama anabul menginjakkan kaki di rumah.',
            ],
            'sections' => [
                [
                    'heading' => 'Siapkan satu ruangan tenang untuk adaptasi',
                    'paragraphs' => [
                        'Pada tiga hari pertama, biarkan anabul mengenali satu ruangan kecil yang tenang terlebih dahulu sebelum membuka akses ke seluruh rumah. Sediakan alas tidur bersih, mangkuk air, pakan, serta area buang air di sudut yang tidak banyak dilalui orang.',
                        'Biarkan mereka keluar dari kotak pembawa sesuai keinginannya sendiri. Pendekatan perlahan sambil berbicara dengan nada rendah jauh lebih efektif membangun rasa percaya dibanding memaksa digendong.',
                    ],
                ],
                [
                    'heading' => 'Langkah awal setelah tiba di rumah',
                    'paragraphs' => [
                        'Tunda memandikan anabul baru jika tubuhnya tidak benar-benar kotor atau darurat medis. Suara pengering dan air mengalir pada hari pertama dapat memicu stres berat serta memperpanjang masa adaptasi.',
                    ],
                    'bullets' => [
                        'Tutup kabel listrik terbuka dan simpan cairan pembersih maupun obat di lemari terkunci.',
                        'Jadwalkan pemeriksaan kesehatan awal ke dokter hewan dalam minggu pertama.',
                        'Simpan data ras, perkiraan usia, berat badan, dan catatan alergi di akun portal PetCare.',
                    ],
                ],
                [
                    'heading' => 'Bangun rutinitas makan dan istirahat konsisten',
                    'paragraphs' => [
                        'Jam makan yang teratur serta suasana malam yang tenang memberi sinyal bahwa rumah baru adalah tempat yang aman. Dalam beberapa minggu, anabul akan mulai menunjukkan karakter aslinya dan lebih nyaman berinteraksi dengan seluruh anggota keluarga.',
                    ],
                ],
            ],
        ],
    ];
}

function getNewsBySlug(string $slug): ?array
{
    foreach (getAllNews() as $item) {
        if ($item['slug'] === $slug) {
            return $item;
        }
    }
    return null;
}

function formatNewsDate(string $isoDate): string
{
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $ts = strtotime($isoDate);
    if ($ts === false) {
        return $isoDate;
    }
    return date('d', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}
