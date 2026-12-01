<?php
/**
 * Automated Turkish Data Seeder
 *
 * Populates courts/halls (`salon`), trainers (`antrenor`), PT packages (`pt_paket`),
 * membership plans catalog, required WordPress pages, and a demo member account once.
 *
 * @package LegendarySports
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return the structured Membership Plans catalog (Aylık / 3 Aylık / Yıllık).
 *
 * @return array
 */
function ls_get_membership_plans_catalog() {
    if ( function_exists( 'ls_get_membership_plans_config' ) && function_exists( 'ls_calculate_membership_plan_price' ) ) {
        $config   = ls_get_membership_plans_config();
        $catalog  = array();
        $map_durs = array(
            'standart' => 1,
            'pro'      => 3,
            'vip'      => 12,
        );
        foreach ( $config as $key => $plan ) {
            $dur       = $map_durs[ $key ] ?? 1;
            $calc      = ls_calculate_membership_plan_price( $plan, $dur );
            $catalog[] = array(
                'id'              => $key,
                'plan_name'       => $plan['name'],
                'duration_months' => $dur,
                'price'           => $calc['total'],
                'monthly_price'   => (int) $plan['monthly_price'],
                'discount_3m'     => (int) $plan['discount_3m'],
                'discount_12m'    => (int) $plan['discount_12m'],
                'badge'           => $plan['badge'],
                'description'     => $plan['description'],
                'features'        => $plan['features'],
            );
        }
        if ( ! empty( $catalog ) ) {
            return $catalog;
        }
    }

    $saved = get_option( 'ls_membership_plans' );
    if ( is_array( $saved ) && ! empty( $saved ) ) {
        return $saved;
    }

    return array(
        array(
            'id'              => 'aylik_standart',
            'plan_name'       => 'Aylık Esnek Branş Üyeliği',
            'duration_months' => 1,
            'price'           => 3250,
            'badge'           => 'Esnek Başlangıç',
            'description'     => 'Seçtiğiniz ana spor branşında sınırsız tesis kullanımı, soyunma odası, duş ve otopark erişimi.',
            'features'        => array(
                'Seçili Branş Sahalarına & Fitness Alanına Erişim',
                'VIP Soyunma Odası & Akıllı Dolap Kullanımı',
                'Yağmur Duş & Dinlenme Alanı Erişimi',
                'Ücretsiz 250 Araçlık Akıllı Otopark',
                'Dijital QR Üye Kartı ile Hızlı Turnike Geçişi',
            ),
        ),
        array(
            'id'              => 'uc_aylik_pro',
            'plan_name'       => '3 Aylık Performans Üyeliği',
            'duration_months' => 3,
            'price'           => 8400,
            'badge'           => 'En Çok Tercih Edilen',
            'description'     => 'Üç ay boyunca tüm açık ve kapalı tesis olanaklarına tam erişim ve ayda 2 ücretsiz PT vücut analizi.',
            'features'        => array(
                'Tüm Açık Alan ve 1./2. Kat Salonlarına Erişim',
                'Her Ay 1 Saatlik Ücretsiz Saha / Kort Kiralama Hakkı',
                'Uzman Antrenör ile Aylık InBody Vücut Analizi',
                'VIP Soyunma Odası, Sauna & Yağmur Duş',
                'Legendary Kafe & Vitamin Bar’da %15 Üye İndirimi',
            ),
        ),
        array(
            'id'              => 'yillik_legendary_vip',
            'plan_name'       => 'Yıllık Legendary VIP Tüm Tesisler',
            'duration_months' => 12,
            'price'           => 27900,
            'badge'           => '%28 Avantajlı VIP',
            'description'     => '8 spor branşının tamamında 365 gün sınırsız kullanım, özel PT seans hediyesi ve öncelikli saha rezervasyonu.',
            'features'        => array(
                '8 Olimpik Spor Branşının Tamamında Sınırsız Erişim',
                '4 Seans Bireysel PT Özel Antrenman Hediyesi',
                'Ayda 2 Saat Ücretsiz Açık/Kapalı Saha Kiralama',
                '7 Gün Önceden Öncelikli Online Rezervasyon Hakkı',
                'İsme Özel 3B Holografik Dijital QR Üyelik Kartı & Misafir Hakkı',
            ),
        ),
    );
}

/**
 * Seed all required Turkish data once on first activation.
 */
function ls_maybe_seed_demo_data() {
    if ( get_option( 'ls_seeded' ) ) {
        return;
    }

    // Lock early to avoid concurrent duplicate seeding.
    update_option( 'ls_seeded', '1' );

    // Save membership catalog option.
    update_option( 'ls_membership_plans', ls_get_membership_plans_catalog() );

    // -------------------------------------------------------------------------
    // 1. CREATE REQUIRED TURKISH WORDPRESS PAGES
    // -------------------------------------------------------------------------
    $required_pages = array(
        'giris-yap'            => array(
            'title'    => 'Giriş Yap',
            'template' => 'page-giris.php',
            'content'  => 'Legendary Sports üye giriş ekranı.',
        ),
        'kayit-ol'             => array(
            'title'    => 'Kayıt Ol',
            'template' => 'page-kayit.php',
            'content'  => 'Legendary Sports yeni üyelik kayıt ekranı.',
        ),
        'uye-paneli'           => array(
            'title'    => 'Üye Paneli',
            'template' => 'page-uye-paneli.php',
            'content'  => 'Üye kontrol paneli, randevularım ve 3B dijital QR üyelik kartım.',
        ),
        'antrenorler'          => array(
            'title'    => 'Antrenörler',
            'template' => 'page-antrenorler.php',
            'content'  => 'Alanında uzman, uluslararası sertifikalı Legendary Sports antrenör kadrosu.',
        ),
        'pt-paketler'          => array(
            'title'    => 'PT & Paketler',
            'template' => 'page-pt-paketler.php',
            'content'  => 'Bireysel ve grupsal özel antrenman (Personal Training) paketleri ve seans ücretleri.',
        ),
        'salonlar-ve-kiralama' => array(
            'title'    => 'Salonlar & Kiralama',
            'template' => 'page-salonlar.php',
            'content'  => 'Açık alan sahaları, 1. kat kapalı spor salonları ve 2. kat fitness & kulüp alanları kiralama sistemi.',
        ),
        'uyelik-planlari'      => array(
            'title'    => 'Üyelik Planları',
            'template' => 'page-uyelik-planlari.php',
            'content'  => 'Aylık, 3 aylık ve yıllık spor branşı üyelik planları.',
        ),
    );

    foreach ( $required_pages as $slug => $page_data ) {
        $existing = get_page_by_path( $slug );
        if ( ! ( $existing instanceof WP_Post ) ) {
            $page_id = wp_insert_post(
                array(
                    'post_title'   => $page_data['title'],
                    'post_name'    => $slug,
                    'post_content' => $page_data['content'],
                    'post_status'  => 'publish',
                    'post_type'    => 'page',
                )
            );
            if ( $page_id && ! is_wp_error( $page_id ) ) {
                update_post_meta( $page_id, '_wp_page_template', $page_data['template'] );
            }
        } else {
            update_post_meta( $existing->ID, '_wp_page_template', $page_data['template'] );
        }
    }

    // -------------------------------------------------------------------------
    // 2. SEED 12 COURTS & HALLS (`salon` CPT) ACROSS OUTDOOR, FLOOR 1, FLOOR 2
    // -------------------------------------------------------------------------
    $courts = array(
        // OUTDOOR AREA (AÇIK ALAN)
        array(
            'title'         => 'Açık Futbol Sahası (Pro Hibrit Çim)',
            'excerpt'       => 'FIFA Quality Pro sertifikalı doğal-hibrit çim zemine ve gece maçları için LED stadyum aydınlatmasına sahip açık futbol sahası.',
            'content'       => 'Açık kampüsümüzün merkezinde yer alan Açık Futbol Sahası, şok emici hibrit çim teknolojisi, drenaj sistemi, elektronik skorboard ve 14 kişilik (7v7) maç kapasitesiyle hem bireysel futbol PT antrenmanları hem de takım kiralamaları için tasarlanmıştır.',
            'konum_tipi'    => 'acik',
            'spor_dali'     => 'futbol',
            'saatlik_ucret' => 2800,
            'kapasite'      => '14 Oyuncu (7v7)',
            'zemin_tipi'    => 'FIFA Quality Pro Hibrit Çim',
            'ozellikler'    => "Gece Görüşlü 1200 Lümen LED Projektör\nElektronik Dijital Skorboard\nYedek Kulübesi & Taktik Tahtası\nVIP Soyunma Odası Bağlantısı",
        ),
        array(
            'title'         => 'Açık Tenis Kortu (Grand Slam Akrilik)',
            'excerpt'       => 'ITF standartlarında çok katmanlı cushion akrilik zemine sahip, rüzgar kesici panellerle çevrili açık hava tenis kortu.',
            'content'       => 'Uluslararası turnuva hızında top sekme kalitesi sunan Açık Tenis Kortumuz, eklem dostu 6 katmanlı akrilik cushion zemin ve gölgesiz gece aydınlatması ile bireysel tenis dersleri ve çiftler maçları için idealdir.',
            'konum_tipi'    => 'acik',
            'spor_dali'     => 'tenis',
            'saatlik_ucret' => 1150,
            'kapasite'      => '2 - 4 Oyuncu (Tekler / Çiftler)',
            'zemin_tipi'    => 'ITF Cushion Akrilik Hard Court',
            'ozellikler'    => "ITF Onaylı Akrilik Zemin\nOtomatik Top Fırlatma Makinesi Desteği\nRüzgar Kesici Akustik Paneller\nGece Aydınlatması",
        ),
        array(
            'title'         => 'Açık Voleybol Sahası (Olimpik Sentetik & Kum)',
            'excerpt'       => 'Esnek darbe emici poliüretan açık hava zemini ve ayarlanabilir profesyonel file sistemiyle açık voleybol sahası.',
            'content'       => 'Açık havada takım maçları ve sıçrama/kondisyon antrenmanları için kurgulanan Açık Voleybol Sahası, kaymaz poliüretan dış mekan kaplaması ve FIVB standartlarındaki ekipmanlarıyla dört mevsim yüksek performans sunar.',
            'konum_tipi'    => 'acik',
            'spor_dali'     => 'voleybol',
            'saatlik_ucret' => 1400,
            'kapasite'      => '12 Oyuncu (6v6)',
            'zemin_tipi'    => 'FIVB Dış Mekan Poliüretan Tartan',
            'ozellikler'    => "FIVB Standart Karbon File Sistemi\nHakem Kulesi & Dijital Skor Tabelası\nEklem Koruyucu Darbe Emici Alt Katman\nGece Maçı Aydınlatması",
        ),
        array(
            'title'         => 'Açık Olimpik Yüzme Havuzu (Isıtmalı 50m)',
            'excerpt'       => '8 kulvarlı, mevsimsel ısı kontrollü ve ozon dezenfeksiyon sistemli 50 metre açık olimpik yüzme havuzu.',
            'content'       => 'Doğal gün ışığında yüzme antrenmanı yapmak isteyen sporcular için 27°C sabit su sıcaklığına sahip 50 metrelik Açık Olimpik Yüzme Havuzumuz, dalga kırıcı FINA kulvar ipleri ve su altı performans kameralarıyla donatılmıştır.',
            'konum_tipi'    => 'acik',
            'spor_dali'     => 'yuzme',
            'saatlik_ucret' => 950,
            'kapasite'      => '8 Olimpik Kulvar (Kulvar Başına 4 Sporcu)',
            'zemin_tipi'    => 'FINA Standart Kaymaz Seramik & Ozonlu Su',
            'ozellikler'    => "50 Metre 8 Kulvar Olimpik Boyut\nOzon & UV Destekli Düşük Klorlu Filtrasyon\n27.5°C Sabit Su Sıcaklığı\nHavuz Kenarı Duş & Şezlong Terası",
        ),

        // MAIN 2-STORY BUILDING - FLOOR 1 (KAPALI SALONLAR - 1. KAT)
        array(
            'title'         => 'Kapalı Futbol Sahası (1. Kat İklimlendirmeli Arena)',
            'excerpt'       => 'Ana binanın 1. katında yer alan, dört mevsim sabit iklimlendirmeli ve akustik yalıtımlı kapalı halı/hibrit futbol arenası.',
            'content'       => 'Kış ve yaz aylarında hava koşullarından etkilenmeden yüksek tempolu maçlar yapabilmeniz için 1. katta konumlandırılan Kapalı Futbol Sahası, 12 metre tavan yüksekliği, taze hava santrali ve profesyonel kamera kayıt sistemi içerir.',
            'konum_tipi'    => 'kat_1',
            'spor_dali'     => 'futbol',
            'saatlik_ucret' => 3200,
            'kapasite'      => '12 - 14 Oyuncu (6v6 / 7v7)',
            'zemin_tipi'    => 'Pro-Turf Monofilament Granülsüz Çim',
            'ozellikler'    => "Akıllı İklimlendirme & Taze Hava Sistemi\nMaç Özeti Kaydeden HD Kamera Sistemi\n12 Metre Tavan Yüksekliği\n1. Kat VIP Soyunma Odası Doğrudan Geçiş",
        ),
        array(
            'title'         => 'Kapalı Basketbol Sahası A (FIBA Ana Parke)',
            'excerpt'       => '1. Katta yer alan, FIBA Level 1 akçaağaç parke zeminli, 24 saniye şut saati ve tribünlü ana basketbol salonu.',
            'content'       => 'Profesyonel kulüp antrenmanları, bireysel şut mekaniği PT dersleri ve tam saha maçlar için FIBA onaylı Kuzey Amerika akçaağaç parke ile döşenmiş Ana Basketbol Salonumuz, hidrolik potalar ve 120 kişilik seyirci locasına sahiptir.',
            'konum_tipi'    => 'kat_1',
            'spor_dali'     => 'basketbol',
            'saatlik_ucret' => 2400,
            'kapasite'      => '10 Oyuncu (5v5 Tam Saha) + 120 Seyirci',
            'zemin_tipi'    => 'FIBA Level 1 Kanada Akçaağaç Parke',
            'ozellikler'    => "FIBA Onaylı Hidrolik Cam Potalar\n24 Saniye Şut Saati & LED Skorboard\nDr. Dish Otomatik Şut Antrenman Makinesi\n120 Kişilik Akustik Seyirci Locası",
        ),
        array(
            'title'         => 'Kapalı Basketbol Sahası B (Performans & 3x3 Parkesi)',
            'excerpt'       => '1. Katta konumlanan, bireysel dripling/şut PT seansları ve hızlı 5v5 / 3x3 maçlar için ikinci kapalı basketbol kortu.',
            'content'       => 'Aynı anda birden fazla basketbol rezervasyonuna ve bireysel akademi çalışmalarına olanak tanıyan Kapalı Basketbol Sahası B, darbe emici süspansiyonlu parke zemini ve yüksek hızlı video analiz kameralarıyla sporcuların gelişimini hızlandırır.',
            'konum_tipi'    => 'kat_1',
            'spor_dali'     => 'basketbol',
            'saatlik_ucret' => 2100,
            'kapasite'      => '10 Oyuncu (Tam Saha veya 2x Yarı Saha)',
            'zemin_tipi'    => 'FIBA Süspansiyonlu Spor Parkesi',
            'ozellikler'    => "Çift Yarı Saha Bölünebilir Perde Sistemi\nBireysel PT & Şut Analiz Ekranı\nAyarlanabilir Pota Yüksekliği\nKaymaz Cilalı Parke Yüzey",
        ),
        array(
            'title'         => 'Kapalı Tenis Kortu (1. Kat Akustik Kort)',
            'excerpt'       => '1. Katta yer alan, yansımasız indirekt tavan aydınlatmalı ve iklim kontrollü profesyonel kapalı tenis kortu.',
            'content'       => 'Yağmur veya rüzgar olmadan yılın 365 günü kusursuz tenis deneyimi sunan 1. Kat Kapalı Tenis Kortumuz, ses yankısını önleyen akustik duvar panelleri ve Hawk-Eye çizgi takip kameralarıyla donatılmıştır.',
            'konum_tipi'    => 'kat_1',
            'spor_dali'     => 'tenis',
            'saatlik_ucret' => 1450,
            'kapasite'      => '2 - 4 Oyuncu',
            'zemin_tipi'    => 'ITF Category 4 Kapalı Akrilik Kort',
            'ozellikler'    => "Göz Yormayan İndirekt LED Kort Aydınlatması\nDijital Çizgi & Servis Hızı Ölçüm Sensörü\nAkustik Yankı Önleyici Duvarlar\nÖzel Dinlenme & Raket Kordaj Köşesi",
        ),
        array(
            'title'         => 'Profesyonel Boks Ringi & Dövüş Sanatları Stüdyosu',
            'excerpt'       => '1. Katta olimpik ölçülerde (6.10m x 6.10m) yükseltilmiş boks ringi, 12 adet deri kum torbası ve refleks istasyonu.',
            'content'       => 'Bireysel boks PT seansları, sparring antrenmanları ve grupsal boks kondisyon dersleri için tasarlanan 1. Kat Boks Stüdyomuz; AIBA standartlarında halatlı ring, su dolgulu darbe torbaları, hız topları ve tatami ısınma alanından oluşur.',
            'konum_tipi'    => 'kat_1',
            'spor_dali'     => 'boks',
            'saatlik_ucret' => 1100,
            'kapasite'      => 'Ring: 2-4 Sporcu / Stüdyo: 12 Sporcu',
            'zemin_tipi'    => 'AIBA Olimpik Ring Kanvası & 40mm Tatami',
            'ozellikler'    => "6.10m x 6.10m Olimpik Yükseltilmiş Boks Ringi\n12 Adet Profesyonel Deri & Su Dolgulu Kum Torbası\nDijital Raund Zamanlayıcı & Nabız Ekranı\nSterilize Eldiven & Koruyucu Ekipman İstasyonu",
        ),
        array(
            'title'         => 'Kapalı Yarı Olimpik Yüzme Havuzu (1. Kat Termal Konfor)',
            'excerpt'       => '1. Katta yer alan 25 metre 6 kulvarlı, yerden ısıtmalı dinlenme terasına sahip kapalı yarı olimpik yüzme havuzu.',
            'content'       => 'Bireysel yüzme dersleri, su içi rehabilitasyon ve kış sezonu yüzme antrenmanları için 28°C su sıcaklığı ve nem dengeleyici havalandırma teknolojisiyle çalışan 1. Kat Kapalı Yüzme Havuzumuz, her seviyeden sporcuya açıktır.',
            'konum_tipi'    => 'kat_1',
            'spor_dali'     => 'yuzme',
            'saatlik_ucret' => 1050,
            'kapasite'      => '6 Kulvar (25 Metre Yarı Olimpik)',
            'zemin_tipi'    => 'Antibakteriyel Porselen & Nem Kontrollü Atmosfer',
            'ozellikler'    => "25 Metre 6 Kulvar Yarı Olimpik Havuz\nYerden Isıtmalı Havuz Çevresi\nBireysel Yüzme PT Analiz Aynaları\nSoyunma Odası & Buhar Odasına Doğrudan Bağlantı",
        ),

        // MAIN 2-STORY BUILDING - FLOOR 2 (FITNESS & KULÜP - 2. KAT)
        array(
            'title'         => 'Panoramik Fitness & Gym Salonu (2. Kat VIP Performans)',
            'excerpt'       => 'Ana binanın 2. katında tüm açık sahalara yukarıdan bakan, Technogym Artis & Eleiko serbest ağırlık donanımlı 950 m² fitness merkezi.',
            'content'       => 'Panoramik cam cephesiyle açık kampüs manzarasına hakim olan 2. Kat Fitness & Gym Salonu; olimpik lifting platformları, biyomekanik direnç makineleri, 25 metrelik sprint kızak pisti ve 3B InBody vücut analiz odasıyla üst düzey antrenman ortamı sunar.',
            'konum_tipi'    => 'kat_2',
            'spor_dali'     => 'fitness',
            'saatlik_ucret' => 750,
            'kapasite'      => '80 Sporcu / Özel PT Alanı',
            'zemin_tipi'    => '18mm EPDM Akustik Kauçuk & Sprint Çim Pist',
            'ozellikler'    => "Technogym Artis & Eleiko Olimpik Ağırlık Serisi\n25 Metre Fonksiyonel Kızak (Sled) & Sprint Pisti\nInBody 970 Vücut Kompozisyon Analiz Odası\n2. Kat Legendary Vitamin Bar & Kafe Bağlantısı",
        ),
        array(
            'title'         => 'Turnuva Masa Tenisi Alanı (2. Kat Kulüp Salonu)',
            'excerpt'       => '2. Katta 6 adet ITTF onaylı Butterfly Centrefold 25 masası, robot servis makinesi ve kırmızı Gerflor zeminli masa tenisi salonu.',
            'content'       => 'Refleks, hız ve odaklanma arayan üyelerimiz için 2. katta özel ışıklandırmalı bölmeler halinde kurgulanan Turnuva Masa Tenisi Alanı; profesyonel maç masaları, top toplama bariyerleri ve bireysel antrenman robotuyla hizmet vermektedir.',
            'konum_tipi'    => 'kat_2',
            'spor_dali'     => 'masa_tenisi',
            'saatlik_ucret' => 550,
            'kapasite'      => '6 Profesyonel Masa (12 - 24 Oyuncu)',
            'zemin_tipi'    => 'ITTF Onaylı Gerflor Taraflex Kaymaz Zemin',
            'ozellikler'    => "6 Adet ITTF Onaylı Butterfly Turnuva Masası\nAmicus Prime Otomatik Top Atma Robotu\nGölgesiz 1000 Lux Turnuva Aydınlatması\n2. Kat Kulüp Lounge & Kafe Yanı Konum",
        ),
    );

    foreach ( $courts as $court ) {
        $post_id = wp_insert_post(
            array(
                'post_title'   => $court['title'],
                'post_excerpt' => $court['excerpt'],
                'post_content' => $court['content'],
                'post_status'  => 'publish',
                'post_type'    => 'salon',
            )
        );

        if ( $post_id && ! is_wp_error( $post_id ) ) {
            update_post_meta( $post_id, 'konum_tipi', $court['konum_tipi'] );
            update_post_meta( $post_id, 'spor_dali', $court['spor_dali'] );
            update_post_meta( $post_id, 'saatlik_ucret', $court['saatlik_ucret'] );
            update_post_meta( $post_id, 'kapasite', $court['kapasite'] );
            update_post_meta( $post_id, 'zemin_tipi', $court['zemin_tipi'] );
            update_post_meta( $post_id, 'ozellikler', $court['ozellikler'] );
        }
    }

    // -------------------------------------------------------------------------
    // 3. SEED 8 TURKISH TRAINERS (`antrenor` CPT - 1 PER SPORT BRANCH)
    // -------------------------------------------------------------------------
    $trainers = array(
        array(
            'title'         => 'Burak Demirtaş',
            'spor_dali'     => 'futbol',
            'uzmanlik'      => 'UEFA A Lisanslı Futbol Teknik, Taktik & Patlayıcı Hız Antrenörü',
            'deneyim_yili'  => 12,
            'ozgecmis'      => 'Marmara Üniversitesi Spor Bilimleri Fakültesi Antrenörlük Eğitimi bölümünden onur derecesiyle mezun olan Burak Demirtaş, Süper Lig altyapı akademilerinde 12 yıl boyunca atletik performans ve bireysel pozisyon koçluğu yapmıştır. Futbolcularda ilk adım çabukluğu, şut biyomekaniği ve oyun görüşü geliştirme konularında uzmanlaşmıştır.',
            'sertifikalar'  => "UEFA A Lisansı (Türkiye Futbol Federasyonu)\nTFF Atletik Performans ve Sakatlık Önleme Uzmanlığı\nEXOS Football Speed & Agility Sertifikası\nSporcu Beslenmesi ve Toparlanma Diploması",
            'musait_gunler' => 'Pazartesi, Çarşamba, Cuma, Cumartesi (09:00 - 20:00)',
        ),
        array(
            'title'         => 'Kerem Soylu',
            'spor_dali'     => 'basketbol',
            'uzmanlik'      => 'TBF A Kategorisi Basketbol Şut Mekaniği & Bireysel Yetenek Koçu',
            'deneyim_yili'  => 10,
            'ozgecmis'      => 'Eski profesyonel basketbolcu olan Kerem Soylu, 10 yılı aşkın süredir bireysel oyuncu gelişimi (Player Development), şut yüzdesi artırma, top hakimiyeti (ball-handling) ve dikey sıçrama antrenmanları yönetmektedir. Genç ve yetişkin sporculara FIBA standartlarında birebir ve grup koçluğu sunmaktadır.',
            'sertifikalar'  => "Türkiye Basketbol Federasyonu (TBF) A Kategorisi Antrenör Lisansı\nFIBA Europe Coaching Certificate (FECC)\nUSA Basketball Gold Coach Lisansı\nKuvvet ve Dikey Sıçrama Biyomekaniği Sertifikası",
            'musait_gunler' => 'Salı, Perşembe, Cumartesi, Pazar (10:00 - 21:00)',
        ),
        array(
            'title'         => 'Selin Arslan',
            'spor_dali'     => 'tenis',
            'uzmanlik'      => 'ITF Level 3 Profesyonel Tenis & Kort Strateji Antrenörü',
            'deneyim_yili'  => 9,
            'ozgecmis'      => 'Ulusal turnuva şampiyonlukları bulunan Selin Arslan, uluslararası ITF Level 3 sertifikasına sahip olup servis hızı optimizasyonu, backhand tekniği, ayak oyunları (footwork) ve maç içi mental dayanıklılık üzerine hem başlangıç hem de turnuva seviyesindeki sporcularla çalışmaktadır.',
            'sertifikalar'  => "ITF (Uluslararası Tenis Federasyonu) Level 3 Koçluk Sertifikası\nTTF 3. Kademe Kıdemli Tenis Antrenörlüğü Belgesi\nPTR (Professional Tennis Registry) Performance Uzmanlığı\nTenis Sporcularında Omuz ve Core Stabilizasyonu Sertifikası",
            'musait_gunler' => 'Pazartesi, Salı, Perşembe, Cumartesi (08:00 - 19:00)',
        ),
        array(
            'title'         => 'Zeynep Karahan',
            'spor_dali'     => 'voleybol',
            'uzmanlik'      => 'TVF Kıdemli Voleybol, Smaç Tekniği & Çeviklik Antrenörü',
            'deneyim_yili'  => 11,
            'ozgecmis'      => 'Sultanlar Ligi seviyesinde yardımcı antrenörlük ve kondisyonerlik tecrübesine sahip olan Zeynep Karahan; voleybolda smaç adımlaması, blok zamanlaması, manşet istikrarı ve takım savunma organizasyonu üzerine bireysel ve grupsal akademi programları yürütmektedir.',
            'sertifikalar'  => "Türkiye Voleybol Federasyonu (TVF) 3. Kademe Antrenör Lisansı\nFIVB Coaches Course Level II Uluslararası Belgesi\nPliometrik Sıçrama ve Diz Sağlığı Uzmanlık Sertifikası\nTakım Sporlarında Performans Analizi Belgesi",
            'musait_gunler' => 'Çarşamba, Cuma, Cumartesi, Pazar (10:00 - 20:00)',
        ),
        array(
            'title'         => 'Mert Aksoy',
            'spor_dali'     => 'yuzme',
            'uzmanlik'      => 'TYF 3. Kademe Olimpik Yüzme Teknikleri & Triatlon Dayanıklılık Koçu',
            'deneyim_yili'  => 14,
            'ozgecmis'      => 'Ege Üniversitesi Spor Bilimleri mezunu ve eski milli yüzücü Mert Aksoy, yetişkinlerde su korkusu yenme eğitimlerinden dört stil (serbest, sırtüstü, kurbağalama, kelebek) su altı kamera analizli teknik düzeltmeye ve açık su yüzme yarış hazırlığına kadar kapsamlı PT dersleri vermektedir.',
            'sertifikalar'  => "Türkiye Yüzme Federasyonu 3. Kademe Kıdemli Antrenör Lisansı\nASCA (American Swimming Coaches Association) Level 3 Sertifikası\nTSSF Gümüş Cankurtaran ve Su İçi İlkyardım Brövesi\nSu İçi Rehabilitasyon ve Hidroterapi Uzmanlığı",
            'musait_gunler' => 'Pazartesi, Çarşamba, Perşembe, Cuma, Pazar (07:00 - 18:00)',
        ),
        array(
            'title'         => 'Kaan Yıldırım',
            'spor_dali'     => 'boks',
            'uzmanlik'      => 'Milli Boks Antrenörü, Savunma Refleksi & Yüksek Yoğunluklu Kondisyon Uzmanı',
            'deneyim_yili'  => 13,
            'ozgecmis'      => 'Türkiye Şampiyonu eski milli boksör Kaan Yıldırım; olimpik boks tekniği, lapa (pad work) kombinasyonları, ayak hakimiyeti, savunma refleksleri ve yüksek kalori yakımlı boks kondisyon antrenmanlarında her seviyeden üyeye güvenli ve disiplinli eğitim sunmaktadır.',
            'sertifikalar'  => "Türkiye Boks Federasyonu 3. Kademe Milli Antrenörlük Belgesi\nAIBA 2-Star Uluslararası Boks Koçluk Sertifikası\nFonksiyonel Dövüş Kondisyonu ve Kettlebell Uzmanlığı\nSporcu Kardiyovasküler Dayanıklılık Sertifikası",
            'musait_gunler' => 'Pazartesi, Salı, Çarşamba, Cuma, Cumartesi (11:00 - 22:00)',
        ),
        array(
            'title'         => 'Elif Çelik',
            'spor_dali'     => 'fitness',
            'uzmanlik'      => 'NSCA-CSCS Kuvvet, Hipertrofi, Postür Düzeltme & Vücut Dönüşüm Uzmanı',
            'deneyim_yili'  => 9,
            'ozgecmis'      => 'Hacettepe Üniversitesi Egzersiz ve Spor Bilimleri mezunu Elif Çelik; bilimsel hipertrofi, yağ yakımı, postür analizi, fonksiyonel mobilite ve omurga sağlığı odaklı kişisel antrenman programlarıyla 400’den fazla üyenin sağlıklı vücut dönüşümüne rehberlik etmiştir.',
            'sertifikalar'  => "NSCA-CSCS (Certified Strength and Conditioning Specialist)\nNASM-CES (Düzeltici Egzersiz ve Postür Uzmanlığı)\nFMS (Functional Movement Screen) Level 2 Sertifikası\nHassas Sporcu Beslenmesi ve Makro Planlama Sertifikası",
            'musait_gunler' => 'Pazartesi, Salı, Çarşamba, Perşembe, Cuma, Cumartesi (08:00 - 21:00)',
        ),
        array(
            'title'         => 'Emre Koçak',
            'spor_dali'     => 'masa_tenisi',
            'uzmanlik'      => 'ITTF Sertifikalı Masa Tenisi Spin Tekniği & El-Göz Koordinasyon Koçu',
            'deneyim_yili'  => 8,
            'ozgecmis'      => 'Süper Lig masa tenisi kulüplerinde oyunculuk ve antrenörlük yapan Emre Koçak; forehand/backhand topspin mekaniği, servis falsoları okuma, çoklu top (multiball) refleks drilleri ve turnuva stratejisi üzerine bireysel ve ikili grup dersleri vermektedir.',
            'sertifikalar'  => "ITTF (Uluslararası Masa Tenisi Federasyonu) Level 2 Koçluk Belgesi\nTMTF 3. Kademe Masa Tenisi Antrenör Lisansı\nNöro-Atletik Refleks ve Görsel Koordinasyon Sertifikası\nGenç ve Yetişkin Turnuva Hazırlık Uzmanlığı",
            'musait_gunler' => 'Salı, Perşembe, Cuma, Cumartesi, Pazar (10:00 - 20:00)',
        ),
    );

    $seeded_trainer_ids = array();

    foreach ( $trainers as $trainer ) {
        $post_id = wp_insert_post(
            array(
                'post_title'   => $trainer['title'],
                'post_excerpt' => $trainer['uzmanlik'],
                'post_content' => $trainer['ozgecmis'],
                'post_status'  => 'publish',
                'post_type'    => 'antrenor',
            )
        );

        if ( $post_id && ! is_wp_error( $post_id ) ) {
            update_post_meta( $post_id, 'spor_dali', $trainer['spor_dali'] );
            update_post_meta( $post_id, 'uzmanlik', $trainer['uzmanlik'] );
            update_post_meta( $post_id, 'deneyim_yili', $trainer['deneyim_yili'] );
            update_post_meta( $post_id, 'ozgecmis', $trainer['ozgecmis'] );
            update_post_meta( $post_id, 'sertifikalar', $trainer['sertifikalar'] );
            update_post_meta( $post_id, 'musait_gunler', $trainer['musait_gunler'] );
            $seeded_trainer_ids[ $trainer['spor_dali'] ] = $post_id;
        }
    }

    // -------------------------------------------------------------------------
    // 4. SEED 6 PT PACKAGES (`pt_paket` CPT - 3 BİREYSEL, 3 GRUPSAL)
    // -------------------------------------------------------------------------
    $pt_packages = array(
        // BİREYSEL ANTRENMAN PAKETLERİ
        array(
            'title'          => 'Bireysel PT Başlangıç & Teknik Paketi',
            'excerpt'        => 'Seçtiğiniz spor branşında uzman antrenör eşliğinde 1-e-1 temel teknik, postür analizi ve kondisyon geliştirme programı.',
            'content'        => 'Spora güvenli ve bilimsel bir başlangıç yapmak veya seçtiği branşta temel tekniğini kusursuzlaştırmak isteyen üyelerimiz için hazırlanan 8 seanslık birebir özel ders paketidir.',
            'antrenman_tipi' => 'bireysel',
            'spor_dali'      => 'tum_branslar',
            'fiyat'          => 9600,
            'seans_sayisi'   => 8,
            'seans_suresi'   => '60 Dakika',
            'gunler'         => 'Haftada 2 Gün (Pazartesi & Perşembe veya Salı & Cuma)',
            'kapsam_icerik'  => "InBody 970 Vücut Kompozisyonu ve Postür Analizi\nSeçilen Branşta 8 Saat Birebir (1-on-1) Özel Antrenman\nKişiye Özel Isınma, Mobilite ve Sakatlık Önleme Protokolü\nDijital Üye Panelinden Esnek Saat ve Antrenör Seçimi\nSeans Sonu Performans Gelişim Raporu",
        ),
        array(
            'title'          => 'Pro Performans Bireysel PT Paketi',
            'excerpt'        => 'Patlayıcı kuvvet, branş içi ileri seviye taktik beceri ve vücut kompozisyonu dönüşümü hedefleyen 16 seanslık yoğun bireysel program.',
            'content'        => 'Hem fiziksel kapasitesini üst seviyeye taşımak hem de futbol, basketbol, tenis, yüzme, boks veya fitness branşında profesyonel düzeyde ustalaşmak isteyen sporcular için en popüler bireysel PT paketimizdir.',
            'antrenman_tipi' => 'bireysel',
            'spor_dali'      => 'tum_branslar',
            'fiyat'          => 17200,
            'seans_sayisi'   => 16,
            'seans_suresi'   => '60 Dakika',
            'gunler'         => 'Haftada 3 Gün (Pazartesi - Çarşamba - Cuma)',
            'kapsam_icerik'  => "16 Seans Birebir Uzman Antrenör Eşliğinde Özel Ders\nBranşa Özgü Video Hareket ve Biyomekanik Teknik Analizi\nKişiselleştirilmiş Makro Beslenme ve Toparlanma Rehberi\n2. Kat VIP Fitness & Fonksiyonel Performans Alanı Kullanımı\nİki Haftada Bir Ölçüm ve Program Revizyonu",
        ),
        array(
            'title'          => 'Legendary VIP Şampiyon Bireysel PT Paketi',
            'excerpt'        => 'Tam kapsamlı atletik dönüşüm, turnuva/maç hazırlığı, özel saha tahsisi ve 7/24 antrenör danışmanlığı içeren 24 seanslık elit paket.',
            'content'        => 'Maksimum sonuç ve ayrıcalıklı hizmet arayan üyelerimiz için oluşturulan VIP paketimiz; seçilen branş sahasının seans süresince özel tahsisini, kuvvet-kondisyon entegrasyonunu ve birebir beslenme takibini kapsar.',
            'antrenman_tipi' => 'bireysel',
            'spor_dali'      => 'tum_branslar',
            'fiyat'          => 23500,
            'seans_sayisi'   => 24,
            'seans_suresi'   => '75 Dakika',
            'gunler'         => 'Haftada 3 veya 4 Gün (Üye Takvimine Göre Esnek)',
            'kapsam_icerik'  => "24 Seans (75 Dakika) Kıdemli Baş Antrenör ile 1-e-1 Eğitim\nAntrenman Süresince İlgili Kort / Sahanın Özel Tahsisi\nHaftalık InBody Analizi & Bireysel Sporcu Beslenme Planı\nSu İçi Toparlanma ve Mobilite Seansları\nLegendary Vitamin Bar’da Her Seans Sonrası Protein Shake İkramı",
        ),

        // GRUPSAL ANTRENMAN PAKETLERİ
        array(
            'title'          => 'Dinamik Küçük Grup PT Paketi (2-4 Kişilik)',
            'excerpt'        => 'Arkadaşlarınızla veya seviyenize uygun 3-4 kişilik butik gruplarla motivasyonu yüksek, ekonomik özel antrenör deneyimi.',
            'content'        => 'Bireysel PT kalitesini grup enerjisiyle birleştiren bu pakette, maksimum 4 kişilik homojen gruplar halinde antrenörümüz her sporcunun formunu yakından takip eder.',
            'antrenman_tipi' => 'grupsal',
            'spor_dali'      => 'tum_branslar',
            'fiyat'          => 5400,
            'seans_sayisi'   => 8,
            'seans_suresi'   => '60 Dakika',
            'gunler'         => 'Haftada 2 Gün (Salı & Perşembe 19:00 veya Cumartesi & Pazar 11:00)',
            'kapsam_icerik'  => "Maksimum 4 Kişilik Butik Grupta 8 Seans Antrenörlü Eğitim\nBireysel Seviye Tespitine Göre Grup Eşleştirmesi\nFonksiyonel Kuvvet, Kardiyo ve Branş Drilleri\nTüm Saha ve Antrenman Ekipmanlarının Ücretsiz Kullanımı\nKişi Başı %45’e Varan Ücret Avantajı",
        ),
        array(
            'title'          => 'Branş Akademisi Grupsal Gelişim Paketi',
            'excerpt'        => 'Tenis, basketbol, voleybol, boks veya yüzme branşlarında teknik-taktik maç pratiği sunan 12 seanslık grup akademisi.',
            'content'        => 'Oyun içinde gerçek rakiplerle pratik yaparak gelişmek isteyen sporcular için tasarlanmıştır. Antrenör gözetiminde hem teknik driller hem de kontrollü maç simülasyonları uygulanır.',
            'antrenman_tipi' => 'grupsal',
            'spor_dali'      => 'tum_branslar',
            'fiyat'          => 7500,
            'seans_sayisi'   => 12,
            'seans_suresi'   => '75 Dakika',
            'gunler'         => 'Haftada 3 Gün (Pazartesi - Çarşamba - Cumartesi)',
            'kapsam_icerik'  => "4 - 6 Kişilik Branş Akademi Grubunda 12 Seans Eğitim\nTeknik Driller + Taktiksel Maç ve Sparring Uygulamaları\nDönem Başı ve Sonu Atletik Performans karnesi\nAçık ve 1. Kat Kapalı Salonlarda Dönüşümlü Antrenman\nAkademi Turnuvalarına Ücretsiz Katılım Hakkı",
        ),
        array(
            'title'          => 'Takım Kondisyon & Taktik Kamp Paketi',
            'excerpt'        => 'Futbol, basketbol ve voleybol takımları için saha tahsisi ve uzman antrenör yönetiminde 16 seanslık takım hazırlık programı.',
            'content'        => 'Kurumsal takımlar, arkadaş grupları veya amatör kulüpler için özel olarak hazırlanan bu paket; saha kiralamasını, taktik tahtası analizini ve takım kondisyonerliğini tek pakette birleştirir.',
            'antrenman_tipi' => 'grupsal',
            'spor_dali'      => 'tum_branslar',
            'fiyat'          => 9800,
            'seans_sayisi'   => 16,
            'seans_suresi'   => '90 Dakika',
            'gunler'         => 'Haftada 2 veya 3 Gün (Akşam 20:00 - 21:30 ve Hafta Sonu)',
            'kapsam_icerik'  => "16 Seans (90 Dakika) Saha Tahsisli Takım Antrenmanı\nUzman Branş Antrenörü ile Set Oyunları ve Taktik Kurgusu\nDayanıklılık, Çeviklik ve Sakatlık Önleyici Takım Kondisyonu\nHD Kamera ile Maç Kaydı ve Takım Video Analizi\nVIP Soyunma Odası ve Maç Sonrası İkram Alanı",
        ),
    );

    $first_pt_id = 0;
    foreach ( $pt_packages as $pkg ) {
        $post_id = wp_insert_post(
            array(
                'post_title'   => $pkg['title'],
                'post_excerpt' => $pkg['excerpt'],
                'post_content' => $pkg['content'],
                'post_status'  => 'publish',
                'post_type'    => 'pt_paket',
            )
        );

        if ( $post_id && ! is_wp_error( $post_id ) ) {
            if ( 0 === $first_pt_id ) {
                $first_pt_id = $post_id;
            }
            update_post_meta( $post_id, 'antrenman_tipi', $pkg['antrenman_tipi'] );
            update_post_meta( $post_id, 'spor_dali', $pkg['spor_dali'] );
            update_post_meta( $post_id, 'fiyat', $pkg['fiyat'] );
            update_post_meta( $post_id, 'seans_sayisi', $pkg['seans_sayisi'] );
            update_post_meta( $post_id, 'seans_suresi', $pkg['seans_suresi'] );
            update_post_meta( $post_id, 'gunler', $pkg['gunler'] );
            update_post_meta( $post_id, 'kapsam_icerik', $pkg['kapsam_icerik'] );
        }
    }

    // -------------------------------------------------------------------------
    // 5. SEED DEMO TURKISH MEMBER ACCOUNT, ACTIVE MEMBERSHIP & SAMPLE BOOKINGS
    // -------------------------------------------------------------------------
    $demo_username = 'legendary_uye';
    $demo_email    = 'uye@legendarysports.com.tr';
    $demo_user_id  = username_exists( $demo_username );

    if ( ! $demo_user_id && ! email_exists( $demo_email ) ) {
        $demo_user_id = wp_insert_user(
            array(
                'user_login'   => $demo_username,
                'user_pass'    => 'Legendary2026!',
                'user_email'   => $demo_email,
                'first_name'   => 'Emirhan',
                'last_name'    => 'Yılmaz',
                'display_name' => 'Emirhan Yılmaz',
                'role'         => 'subscriber',
            )
        );
        if ( ! is_wp_error( $demo_user_id ) ) {
            update_user_meta( $demo_user_id, 'ls_phone', '0532 480 90 10' );
            update_user_meta( $demo_user_id, 'ls_favorite_sport', 'futbol' );
        }
    }

    // Ensure both the demo user and administrator (#1) have an active membership & sample booking for instant testing.
    $target_users = array_filter( array_unique( array( 1, (int) $demo_user_id ) ) );
    $sample_court = get_posts(
        array(
            'post_type'      => 'salon',
            'posts_per_page' => 1,
            'fields'         => 'ids',
        )
    );
    $first_court_id   = ! empty( $sample_court ) ? (int) $sample_court[0] : 0;
    $first_trainer_id = ! empty( $seeded_trainer_ids['futbol'] ) ? (int) $seeded_trainer_ids['futbol'] : 0;

    foreach ( $target_users as $uid ) {
        if ( ! get_userdata( $uid ) ) {
            continue;
        }
        if ( function_exists( 'ls_create_user_membership' ) && ! ls_get_user_active_membership( $uid ) ) {
            ls_create_user_membership(
                $uid,
                'Tüm Spor Branşları (8 Branş VIP)',
                '3 Aylık Performans Üyeliği',
                3,
                8400
            );
        }

        if ( function_exists( 'ls_insert_booking' ) ) {
            $existing_bookings = ls_get_user_bookings( $uid, 1 );
            if ( empty( $existing_bookings ) ) {
                if ( $first_court_id > 0 ) {
                    ls_insert_booking(
                        array(
                            'user_id'      => $uid,
                            'booking_type' => 'salon',
                            'target_id'    => $first_court_id,
                            'trainer_id'   => $first_trainer_id,
                            'booking_date' => gmdate( 'Y-m-d', strtotime( '+2 days' ) ),
                            'time_slot'    => '19:00 - 20:00',
                            'status'       => 'onaylandi',
                        )
                    );
                }
                if ( $first_pt_id > 0 ) {
                    ls_insert_booking(
                        array(
                            'user_id'      => $uid,
                            'booking_type' => 'pt',
                            'target_id'    => $first_pt_id,
                            'trainer_id'   => $first_trainer_id,
                            'booking_date' => gmdate( 'Y-m-d', strtotime( '+4 days' ) ),
                            'time_slot'    => '17:00 - 18:00',
                            'status'       => 'onaylandi',
                        )
                    );
                }
            }
        }
    }

    flush_rewrite_rules();
}

/**
 * Automatically repair the legacy/misclassified `Obsidian Kuvvet & Biyomekanik Arenası`
 * `salon` CPT post in the database so it is properly categorized under 2. Kat Fitness & Gym
 * instead of hijacking the Outdoor Football (`acik` / `futbol`) slot.
 */
function ls_fix_misclassified_salon_posts() {
    if ( get_option( 'ls_obsidian_salon_fixed_v1' ) ) {
        return;
    }

    $salons = get_posts(
        array(
            'post_type'      => 'salon',
            'posts_per_page' => -1,
            'post_status'    => array( 'publish', 'draft', 'private' ),
        )
    );

    if ( empty( $salons ) ) {
        return;
    }

    foreach ( $salons as $salon_post ) {
        $decoded_title = html_entity_decode( (string) $salon_post->post_title, ENT_QUOTES, 'UTF-8' );
        $post_slug     = (string) $salon_post->post_name;

        if ( false !== stripos( $decoded_title, 'obsidian' ) || false !== stripos( $post_slug, 'obsidian' ) ) {
            $pid = (int) $salon_post->ID;

            update_post_meta( $pid, 'spor_dali', 'fitness' );
            update_post_meta( $pid, 'konum_tipi', 'kat_2' );
            update_post_meta( $pid, 'kapasite', '40 Kişi' );
            update_post_meta( $pid, 'zemin_tipi', 'Kauçuk Darbe Emici Performans Zemin' );

            // Sync legacy alias meta keys only if they exist on this post.
            if ( metadata_exists( 'post', $pid, 'alan_tipi' ) ) {
                update_post_meta( $pid, 'alan_tipi', 'kat_2' );
            }
            if ( metadata_exists( 'post', $pid, 'kat' ) ) {
                update_post_meta( $pid, 'kat', '2. Kat' );
            }
            if ( metadata_exists( 'post', $pid, 'zemin' ) ) {
                update_post_meta( $pid, 'zemin', 'Kauçuk Darbe Emici Performans Zemin' );
            }

            if ( (int) get_post_meta( $pid, 'saatlik_ucret', true ) <= 0 ) {
                update_post_meta( $pid, 'saatlik_ucret', 1200 );
            }

            if ( '' === trim( (string) get_post_meta( $pid, 'ozellikler', true ) ) ) {
                update_post_meta(
                    $pid,
                    'ozellikler',
                    "Olimpik Serbest Ağırlık & Kuvvet Platformları\nBiyomekanik Performans Analiz İstasyonları\nKauçuk Darbe Emici Akustik Performans Zemin\n2. Kat Vitamin Bar & VIP Soyunma Odası Erişimi"
                );
            }
        }
    }

    update_option( 'ls_obsidian_salon_fixed_v1', '1' );
}
add_action( 'init', 'ls_fix_misclassified_salon_posts', 22 );

/**
 * Ensure dedicated Demo Admin (`admin_demo`) and Demo Member (`uye_demo`) accounts
 * plus an active 6-month Legendary VIP membership (`LS-2026-DEMO`) exist automatically.
 */
function ls_ensure_demo_accounts() {
    global $wpdb;

    $memberships_table = $wpdb->prefix . 'ls_memberships';
    $admin_user        = get_user_by( 'login', 'admin_demo' );
    $member_user       = get_user_by( 'login', 'uye_demo' );

    // One-time safe migration: update existing `uye_demo` ("Ahmet Yılmaz") to female profile "Lara".
    if ( ! get_option( 'ls_demo_member_lara_migrated' ) && ( $member_user instanceof WP_User ) ) {
        if ( 'Ahmet Yılmaz' === (string) $member_user->display_name || 'Ahmet' === (string) $member_user->first_name || 'Lara' !== (string) $member_user->display_name ) {
            $update_args = array(
                'ID'           => (int) $member_user->ID,
                'first_name'   => 'Lara',
                'last_name'    => '',
                'nickname'     => 'Lara',
                'display_name' => 'Lara',
            );
            if ( 'uye@legendarysports.tr' === (string) $member_user->user_email && ! email_exists( 'lara@legendarysports.tr' ) ) {
                $update_args['user_email'] = 'lara@legendarysports.tr';
            }
            wp_update_user( $update_args );
            update_user_meta( (int) $member_user->ID, 'ls_gender', 'kadin' );
        }
        update_option( 'ls_demo_member_lara_migrated', '1' );
    }

    // Fast path when both accounts and active LS-2026-DEMO membership already exist.
    if ( get_option( 'ls_demo_accounts_seeded_v1' ) && ( $admin_user instanceof WP_User ) && ( $member_user instanceof WP_User ) ) {
        return;
    }

    // 1. Seed Demo Admin (`administrator`)
    if ( ! ( $admin_user instanceof WP_User ) && ! email_exists( 'admin@legendarysports.tr' ) ) {
        $admin_id = wp_insert_user(
            array(
                'user_login'   => 'admin_demo',
                'user_pass'    => 'Admin123!',
                'user_email'   => 'admin@legendarysports.tr',
                'first_name'   => 'Tesis',
                'last_name'    => 'Yöneticisi',
                'display_name' => 'Tesis Yöneticisi',
                'role'         => 'administrator',
            )
        );
        if ( ! is_wp_error( $admin_id ) ) {
            update_user_meta( (int) $admin_id, 'ls_phone', '+90 (212) 480 90 10' );
        }
    }

    // 2. Seed Demo Member (`subscriber` — Lara)
    $member_id = ( $member_user instanceof WP_User ) ? (int) $member_user->ID : 0;
    if ( ! $member_id && ! email_exists( 'lara@legendarysports.tr' ) && ! email_exists( 'uye@legendarysports.tr' ) ) {
        $created = wp_insert_user(
            array(
                'user_login'   => 'uye_demo',
                'user_pass'    => 'Uye123!',
                'user_email'   => 'lara@legendarysports.tr',
                'first_name'   => 'Lara',
                'last_name'    => '',
                'nickname'     => 'Lara',
                'display_name' => 'Lara',
                'role'         => 'subscriber',
            )
        );
        if ( ! is_wp_error( $created ) ) {
            $member_id = (int) $created;
            update_user_meta( $member_id, 'ls_phone', '0533 240 60 80' );
            update_user_meta( $member_id, 'ls_favorite_sport', 'tenis' );
            update_user_meta( $member_id, 'ls_gender', 'kadin' );
            update_option( 'ls_demo_member_lara_migrated', '1' );
        }
    } elseif ( ! $member_id ) {
        $by_email  = get_user_by( 'email', 'lara@legendarysports.tr' );
        if ( ! ( $by_email instanceof WP_User ) ) {
            $by_email = get_user_by( 'email', 'uye@legendarysports.tr' );
        }
        $member_id = ( $by_email instanceof WP_User ) ? (int) $by_email->ID : 0;
    }

    // 3. Ensure `uye_demo` has an active 6-month Legendary VIP membership with QR token `LS-2026-DEMO`.
    if ( $member_id > 0 && $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $memberships_table ) ) === $memberships_table ) {
        $has_demo_membership = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$memberships_table} WHERE user_id = %d AND (status = %s OR qr_code_token = %s)",
                $member_id,
                'aktif',
                'LS-2026-DEMO'
            )
        );

        if ( 0 === $has_demo_membership ) {
            $start_date = current_time( 'Y-m-d' );
            $end_date   = gmdate( 'Y-m-d', strtotime( '+6 months', strtotime( $start_date ) ) );
            $vip_price  = 31620.00;
            if ( function_exists( 'ls_get_membership_plans_config' ) && function_exists( 'ls_calculate_membership_plan_price' ) ) {
                $plans_cfg = ls_get_membership_plans_config();
                if ( isset( $plans_cfg['vip'] ) ) {
                    $calc      = ls_calculate_membership_plan_price( $plans_cfg['vip'], 6 );
                    $vip_price = (float) $calc['total'];
                }
            }

            $wpdb->insert(
                $memberships_table,
                array(
                    'user_id'         => $member_id,
                    'sport_branch'    => 'Tüm Spor Branşları (8 Branş VIP)',
                    'plan_name'       => 'Legendary VIP',
                    'duration_months' => 6,
                    'price'           => $vip_price,
                    'status'          => 'aktif',
                    'qr_code_token'   => 'LS-2026-DEMO',
                    'start_date'      => $start_date,
                    'end_date'        => $end_date,
                ),
                array( '%d', '%s', '%s', '%d', '%f', '%s', '%s', '%s', '%s' )
            );
        }

        update_option( 'ls_demo_accounts_seeded_v1', '1' );
    }
}
add_action( 'init', 'ls_ensure_demo_accounts', 24 );
