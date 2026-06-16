# Changelog — Advanced Licenses Manager

## 1.2.0.0 — 2026-06-16

- Lisans alanına "Other license URL" (özel URL) seçeneği eklendi — http(s) olarak doğrulanır.
- Hem lisans hem telif alanına "Temizle" seçeneği: ilgili bilgiyi tamamen kaldırır (yayın lisans/telif bilgisiz kalır).
- Sayı bazlı listeleme: üstte "Yıl bazlı / Sayı bazlı" geçişi; sayı modunda sayılar yıl alt-başlıkları altında listelenir.
- Tekil ve toplu uygulama her iki modda da çalışır (ortak `_resolveTarget` + `_applyToTarget`).

## 1.1.0.0 — 2026-06-16

- "Tümünü Uygula" / "Apply All": değiştirilen tüm yılları tek seferde uygula; "(değiştirme)" bırakılan satırlara dokunma.
- Uygulama sayfası açıklamasına toplu uygulama bilgisi eklendi.
- Tekil ve toplu uygulama ortak yardımcıları paylaşır (kod tekrarı giderildi).

## 1.0.1.0 — 2026-06-15

Yayın öncesi güvenlik/kod incelemesi sonrası sertleştirme:

- Güvenlik: `licenseUrl`, OJS'in CC listesine karşı sunucu tarafında doğrulanır (whitelist) — keyfi/`javascript:` URL reddedilir.
- Performans: yalnızca hedef yıldaki sayılara ait gönderiler yüklenir (`getMany` + issueIds), tüm dergi taranmaz.
- Telif sahibi tüm desteklenen dillere yazılır (çok dilli tutarlılık).
- Aynı yayını iki kez güncellememe koruması.
- Erişilebilirlik: form alanlarında `aria-label`; responsive `flex-wrap`.
- `header()` için `headers_sent()` koruması.
- Uygulama sayfası açıklamasına telif yılı bilgisi eklendi.
- GPL v3 `LICENSE` dosyası; README sürüm matrisi (OJS 3.3.x, PHP 7.4–8.1).

## 1.0.0.0 — 2026-06-15

- İlk sürüm.
- İzinler (Tools → Permissions) sayfasına yıl × lisans/telif tablosu enjeksiyonu.
- Yıl bazlı `licenseUrl`, `copyrightHolder` (Yazar/Dergi/Diğer) ve `copyrightYear` uygulaması.
- Manager yetkisi + CSRF korumalı `apply` handler'ı.
- en_US ve tr_TR yerelleştirmeleri.
