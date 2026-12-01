# Legendary Sports — Custom WordPress Theme (Mimari Spor Kompleksi Teması)

> **Türkçe / English Project Documentation**
> Apple-inspired minimalist luxury & architectural precision custom WordPress theme built for **Legendary Sports Complex**. Designed with a strict **60-30-10 color harmony**, **100% Turkish frontend interface**, **offline-ready Interactive 2D-to-3D Three.js Architectural Facility Map**, **Dedicated 3D Court Studio per Sport**, **Live AJAX Reservation System**, **3D-Tilt Digital QR Membership Card**, and **WCAG 2.1 AA+ Accessibility Toolbar**.

---

## Tasarım Sistemi & Renk Mimarisi (60-30-10 Kuralı)

- **%60 Ana Yüzey (Primary):** `#1F3D2B` (Derin Orman Yeşili) & `#14291D` (Kart / Mimari Kontrast)
- **%30 İkincil Yüzey & Tipografi (Secondary):** `#E8DCC4` (Sıcak Kum / Bej) & `#F5EFE6` (Yüksek Okunabilirlik Metni)
- **%10 Vurgu & Etkileşim (Accent):** `#8B5CF6` (Elektrik Mor) & `#A78BFA` (Hover / 3D Işıklandırma)
- **Tipografi:** `Plus Jakarta Sans` & `Inter` (`latin-ext` tam Türkçe karakter desteği)
- **Düzen Standardı:** Modern CSS Flexbox ve CSS Grid (`gap`, `justify-content`, `align-items`)

---

## Temel Özellikler & Proje Kapsamı (Key Features)

### 1. İnteraktif 2D-to-3D Three.js Mimari Tesis Haritası (Offline-Ready)
- Harici GLTF/Blender dosyalarına ihtiyaç duymadan yerel `three.min.js` (r128 UMD) ile prosedürel olarak oluşturulan **Açık Alan Kampüsü** ve **2 Katlı Ana Bina** modeli.
- **2D Genel Bakıştan 3D Yakınlaştırmaya:** Varsayılan üstten mimari plan görünümünden herhangi bir sahaya veya kata tıklandığında kameranın yumuşak küresel yörüngeyle 3D yakınlaşması.
- **Kat Geçişleri & Çatı Kaldırma:** `1. Kat (Kapalı Salonlar)` seçildiğinde çatı ve 2. kat duvarları yumuşakça yükselip saydamlaşarak 1. kattaki kapalı sahaları görünür kılar.
- **Gündüz / Gece Modu:** Açık hava projektör direklerini ve `#8B5CF6` mimari kenar aydınlatmalarını aktif eden gece modu.
- **Canlı Cam (Glassmorphism) Yan Panel:** Seçilen sahanın saatlik ücreti, kapasitesi, görevli branş antrenörleri ve veritabanından canlı çekilen `08:00 – 22:00` müsait/dolu saat dilimleriyle tek tıkla rezervasyon.

### 2. Her Spor Branşına Özel 3D Saha İnceleme Stüdyosu (Dedicated 3D Court Studio)
- Ana sayfadaki 3D harita çekmecesinden (`3D Modeli Ayrı İncele`) veya `Salonlar & Kiralama` sayfasındaki her saha kartından (`3D İncele`) açılan 360° interaktif 3D diorama modalı.
- **8 Branşa Özgü Prosedürel 3D Modeller:** Futbol (Açık/Kapalı), Basketbol, Tenis (Açık/Kapalı), Voleybol, Yüzme (canlı dalgalı su yüzeyi), Boks Ringi (tepe spot ışığı), Panoramik Fitness & Gym, Turnuva Masa Tenisi.
- Kamera açıları (`Genel Açı`, `Saha İçi Görünüm`, `Üstten Bakış`), `Otomatik Döndür`, `Gece / Gündüz Işığı` ve bellek temizliği (`renderer.dispose()`).

### 3. PT Eğitmenler, Antrenörler & Online Takvim
- **PT & Paketler (`/pt-paketler/`):** Bireysel (1-on-1) ve Grupsal Antrenman filtreleri, paket & seans ücretleri, kapsam içeriği, haftalık günler, antrenör seçimi ve canlı AJAX randevu formu.
- **Antrenörler (`/antrenorler/` & `single-antrenor.php`):** 8 spor branşına göre filtreleme, özgeçmiş (CV), doğrulanmış sertifika ve belgeler listesi, canlı `Online Takvim` ile çifte rezervasyon önlemeli seans kaydı.

### 4. Salonlar, Sahalar & Tesis Olanakları
- **12 Prosedürel Saha & Salon:**
  - *Açık Alan:* Açık Futbol Sahası, Açık Tenis Kortu, Açık Voleybol Sahası, Açık 50m Olimpik Yüzme Havuzu, 250 Araçlık Akıllı Otopark.
  - *1. Kat (Kapalı Salonlar):* Kapalı Futbol Sahası, 2x Kapalı Basketbol Sahası, Kapalı Tenis Kortu, Profesyonel Boks Ringi, Kapalı Yarı Olimpik Havuz.
  - *2. Kat (Fitness & Kulüp):* Panoramik Fitness & Gym Salonu, Turnuva Masa Tenisi Alanı, Yönetim/İdare, Legendary Kafe.
- **Tesis Olanakları Bento Grid:** VIP Soyunma Odası, Yağmur Duş, Otopark & EV Şarj, Kafe & Vitamin Bar.
- **Akıllı Program Önerici (Smart Matcher):** 3 adımlı etkileşimli test ile kişiye özel branş, paket ve antrenör önerisi.

### 5. Özel Türkçe Üyelik Sistemi & 3B Dijital QR Üyelik Kartı
- Varsayılan `wp-login.php` yerine tamamen markalı **Giriş Yap**, **Kayıt Ol**, **Çıkış Yap** ve **Üye Paneli** sayfaları.
- **Üyelik Planları (`Aylık` / `3 Aylık` / `Yıllık`):** Branş seçimi ve `{$wpdb->prefix}ls_memberships` tablosuna kayıt.
- **Üye Paneli:** Fare hareketine duyarlı Apple Wallet tarzı **3B Eğimli Dijital Üyelik Kartı**, istemci taraflı üretilen taranabilir **SVG QR Kod** (sıfır harici API) ve tek tıkla AJAX rezervasyon iptali (`İptal Et`).

### 6. WCAG 2.1 AA+ Türkçe Erişilebilirlik Araç Çubuğu
- Tüm sayfalarda sağ alt köşede erişilebilir yüzen panel: Yazı Boyutu (`A-` / `A+`), Yüksek Kontrast Modu, Gri Tonlama / Okuma Modu, Bağlantıları Vurgula, Animasyonları Durdur, Ayarları Sıfırla.
- Tercihler `localStorage` üzerinde saklanır ve sayfa yüklenmeden önce uygulanır.

---

## Kurulum & Çalıştırma (Installation)

1. Bu tema klasörünü (`sporr`) WordPress kurulumunuzdaki `wp-content/themes/` dizinine yerleştirin.
2. WordPress Yönetim Paneli > **Görünüm > Temalar** menüsünden **Legendary Sports** temasını etkinleştirin.
3. Tema etkinleştirildiğinde otomatik kurulum (`inc/database.php` ve `inc/seeder.php`) tek seferde çalışır:
   - `{$wpdb->prefix}ls_bookings` ve `{$wpdb->prefix}ls_memberships` özel veritabanı tabloları oluşturulur.
   - 12 saha/salon, 8 Türk antrenör, 6 PT paketi ve tüm gerekli Türkçe sayfalar (`Giriş Yap`, `Kayıt Ol`, `Üye Paneli`, `Antrenörler`, `PT & Paketler`, `Salonlar & Kiralama`, `Üyelik Planları`) otomatik olarak oluşturulur.
4. **Kalıcı Bağlantılar (Permalinks):** WordPress Paneli > Ayarlar > Kalıcı Bağlantılar bölümünden **Yazı İsmi** seçip **Değişiklikleri Kaydet** butonuna basın.
5. **Hazır Demo Üye Hesabı:**
   - **Kullanıcı Adı:** `legendary_uye`
   - **Şifre:** `Legendary2026!`
