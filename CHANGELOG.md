# Changelog — Advanced Licenses Manager

Gereksinim: OJS 3.3 için 1.x sürümleri (PHP 7.4–8.1); OJS 3.4 ve 3.5 için 2.x sürümleri (PHP: OJS'in istediği sürüm).

## 2.0.1.0 — 2026-11-28 · OJS 3.4–3.5

- Çeviride eksik kalan tek tek metinler de İngilizce görünür; `##…##` hiçbir dilde görünmez (2.0.0.0'da yalnız eklentinin hiç çevirisi olmayan dillerde İngilizceydi).
- Telif sahibi makalenin kendi dilinde de yazılır: dergi arayüz dillerinden başka bir dildeki makalede de OJS'in Dublin Core üst verisi (DC.Rights) telif satırını gösterir.
- Tablodaki OJS seçenek adlarından biri arayüz dilinin OJS çevirisinde yoksa `##…##` yerine OJS'in İngilizcesi görünür.
- Yanlış sürümün paketi siteyi bozmaz: bu paket OJS 3.3'e yüklenirse "Advanced Licenses Manager (wrong package)" olarak listelenir ve hiçbir şey yapmaz.
- Uygula ve Tümünü Uygula yalnız POST isteğiyle çalışır; işlem, yetkiyi kendi içinde de denetler.
- Paket bilgisine OJS uyumluluk listesi eklendi (3.4.0.x, 3.5.0.x).

## 1.2.2.0 — 2026-11-28 · OJS 3.3

- Eklentinin çevirisi olmayan arayüz dillerinde (ör. İtalyanca) ve çeviride eksik kalan metinlerde İngilizce görünür; `##…##` görünmez.
- Güncellemeden sonra eklentinin yeni ya da değişen metinleri hemen görünür: eklentinin dil dosyaları değişince OJS'in derlenmiş dil kopyası yenilenir.
- Telif sahibi makalenin kendi dilinde de yazılır: dergi arayüz dillerinden başka bir dildeki makalede de OJS'in Dublin Core üst verisi (DC.Rights) telif satırını gösterir.
- Tablodaki OJS seçenek adlarından biri arayüz dilinin OJS çevirisinde yoksa (ör. OJS 3.3 İtalyancasında "Özel telif hakkı bildirimi") `##…##` yerine OJS'in İngilizcesi görünür.
- OJS 3.4/3.5'e yanlışlıkla yüklenen ya da OJS yükseltmesinden sonra klasörde kalan bu paket siteyi bozmaz, hiçbir şey yapmaz; eklenti listesinde "Advanced Licenses Manager (wrong package)" olarak görünür ve Yükselt ile 3.4–3.5 paketine geçilir.
- Uygula ve Tümünü Uygula yalnız POST isteğiyle çalışır; işlem, yetkiyi kendi içinde de denetler.
- Paket bilgisine OJS uyumluluk listesi eklendi (3.3.0.x).

## 2.0.0.0 — 2026-11-04 · OJS 3.4–3.5

- OJS 3.4 ve 3.5 desteği; özellikler OJS 3.3 sürümüyle (1.2.1.0) aynı.
- Eklentinin çevirisi olmayan arayüz dillerinde metinler İngilizce görünür.
- OJS 3.4/3.5'te İzinler sekmesini kullanabilen herkes (dergi yöneticisi ve site yöneticisi) tabloyu da kullanabilir.

## 1.2.1.0 — 2026-11-04 · OJS 3.3

- "Dergi" telif sahibi artık derginin bütün dillerine yazılır (dergi adının o dilde karşılığı yoksa birincil dildeki ad); başka bir dilde eski telif metni kalmaz.
- Tablonun altındaki uyarı, "Makale İzinlerini Sıfırla" düğmesinin ekranda görünen adını her arayüz dilinde kullanır.
- Tablonun yazı boyu, İzinler sekmesindeki OJS bölümüyle aynı.
- README İngilizce (README.md) ve Türkçe (README_TR.md) olarak ayrıldı.

## 1.2.0.0 — 2026-06-16 · OJS 3.3

- Lisans alanına "Other license URL" (özel URL) seçeneği eklendi — http(s) olarak doğrulanır.
- Hem lisans hem telif alanına "Temizle" seçeneği: ilgili bilgiyi tamamen kaldırır (yayın lisans/telif bilgisiz kalır).
- Sayı bazlı listeleme: üstte "Yıl bazlı / Sayı bazlı" geçişi; sayı modunda sayılar yıl alt-başlıkları altında listelenir.
- Tekil ve toplu uygulama her iki modda da çalışır.

## 1.1.0.0 — 2026-06-16 · OJS 3.3

- "Tümünü Uygula" / "Apply All": değiştirilen tüm yılları tek seferde uygula; "(değiştirme)" bırakılan satırlara dokunma.
- Uygulama sayfası açıklamasına toplu uygulama bilgisi eklendi.

## 1.0.1.0 — 2026-06-15 · OJS 3.3

- Lisans adresi sunucuda OJS'in Creative Commons listesine karşı doğrulanır; listede olmayan adresler reddedilir.
- Yalnız seçilen yılın sayılarındaki makaleler yüklenir; büyük dergilerde daha hızlı.
- Telif sahibi derginin desteklediği bütün dillere yazılır; aynı yayın iki kez güncellenmez.
- Form alanlarında ekran okuyucu etiketleri; dar ekranda satırlar alt alta dizilir.
- Uygulama sayfası açıklamasına telif yılı bilgisi eklendi; lisans dosyası ve README'de sürüm gereksinimleri.

## 1.0.0.0 — 2026-06-15 · OJS 3.3

- İlk sürüm.
- İzinler (Araçlar → İzinler) sayfasına yıl × lisans/telif tablosu.
- Yıl bazlı lisans, telif sahibi (Yazar/Dergi/Diğer) ve telif yılı uygulaması.
- Yalnız dergi yöneticisi kullanabilir; istekler CSRF korumalı.
- İngilizce ve Türkçe arayüz.
