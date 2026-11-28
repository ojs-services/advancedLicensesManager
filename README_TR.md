# Advanced Licenses Manager

[English](README.md) · **Türkçe**

> OJS'te farklı yayın yıllarına ya da sayılarına farklı Creative Commons lisansı ve telif hakkı sahibi atayın — tek tek ya da topluca.

![OJS](https://img.shields.io/badge/OJS-3.3%20%7C%203.4%20%7C%203.5-brightgreen)
![Lisans](https://img.shields.io/badge/lisans-GPL%20v3-orange)

OJS, tüm dergi için yalnızca tek bir lisans ve telif politikası belirlemenize izin verir; **Makale İzinlerini Sıfırla** aracı da bu tek ayarı **tüm** makalelere topluca uygular. Oysa dergiler zaman içinde lisans veya telif politikasını değiştirir — ve **Advanced Licenses Manager** bunları **yıl yıl, hatta sayı sayı** ayarlamanızı sağlar.

## Ne zaman gerekir
- Derginiz **farklı yıllarda farklı lisans veya telif hakkı sahibi** kullandı ve her yılın o dönemde kabul edileni yansıtmasını istiyorsunuz.
- **Aynı yıl** içinde **farklı sayılar** farklı lisanslara sahipti (örn. özel sayı).
- OJS'e **geçmiş sayıları** (eski ciltleri) **içe aktardınız** ve doğru lisans/telif bilgisi olmadan geldiler.
- Bazı yayımlanmış makalelerde **hatalı veya eksik** lisans / telif bilgisi var ve düzeltmek ya da **kaldırmak** istiyorsunuz.
- **Tek tek bir satırı**, ya da **birden çoğunu topluca** tek tıkla güncellemek istiyorsunuz.

## Neler yapar
- **Araçlar → İzinler** sayfasına bir tablo ekler — **yıl bazlı** (bir yılın tüm sayıları) ya da **sayı bazlı** (tek bir sayı) listeleyin.
- **Araçlar → İzinler** sayfasını açabilen kişiler kullanır: OJS 3.3'te dergi yöneticileri; OJS 3.4 ve 3.5'te dergi yöneticileri ve site yöneticileri.
- Her satır için bir **lisans** — bir **Creative Commons** seçeneği, **kendi özel URL'niz** ya da **Temizle** (kaldır) — ve bir **telif hakkı sahibi** — Yazar, Dergi, özel bir metin ya da **Temizle** — seçersiniz.
- **Tek bir satırı** uygulayın ya da **Tümünü Uygula** ile değiştirdiğiniz tüm satırları tek seferde güncelleyin. *"(değiştirme)"* bırakılan satırlara dokunulmaz.
- Her makalenin **telif yılını** ait olduğu sayının yılına otomatik ayarlar.
- Güncellemeleri **derginizin tüm dillerinde** ve her makalenin kendi dilinde yazar; böylece okuyucu hangi dili kullanıyorsa ve makalenin üst verisinde doğru metin görünür.
- **İngilizce ve Türkçe** olarak sunulur. Diğer arayüz dillerinde ve çeviride eksik kalan her metinde İngilizce metin görünür.

## Sürümler ve gereksinimler
**OJS 3.3, 3.4 ve 3.5** ile çalışır. OJS sürümünüze uygun paketi indirin:

| OJS | Eklenti sürümü | Paket | PHP |
|-----|----------------|-------|-----|
| 3.3.x | 1.2.2.0 | `advancedLicensesManager-ojs3.3-1.2.2.0.tar.gz` | 7.4 – 8.1 |
| 3.4.x ve 3.5.x | 2.0.1.0 | `advancedLicensesManager-ojs3.4-3.5-2.0.1.0.tar.gz` | OJS'in istediği sürüm (3.4: 8.0+, 3.5: 8.2+) |

Eklenti, OJS sürümünüzün desteklediği her veritabanıyla çalışır.

## Kurulum
**A — Eklenti galerisi** (site yöneticisi)
1. *Ayarlar → Web Sitesi → Eklentiler → Yeni Eklenti Yükle*.
2. OJS sürümünüze uygun paketi yükleyip **Advanced Licenses Manager**'ı etkinleştirin.

**B — Elle**
1. Paketi açıp `advancedLicensesManager` klasörünü `plugins/generic/` içine kopyalayın.
2. *Ayarlar → Web Sitesi → Eklentiler* → **Advanced Licenses Manager**'ı etkinleştirin.

Yanlış OJS sürümünün paketi hiçbir şey yapmaz ve siteyi etkilemez; *Advanced Licenses Manager (wrong package)* olarak listelenir. OJS 3.3'te onu silip 3.3 paketini yükleyin. OJS 3.4 ya da 3.5'te üzerinde **Yükselt**'i kullanıp 3.4–3.5 paketini yükleyin. Eklenti kuruluyken OJS'i 3.3'ten 3.4 ya da 3.5'e yükselttiğinizde de bunu görürsünüz.

## Kullanım
1. **Araçlar → İzinler** sayfasını açın.
2. **Yıl bazlı** ya da **Sayı bazlı** seçin, ardından bir satır için lisans ve/veya telif sahibi seçin.
3. O satır için **Uygula**, ya da değiştirdiğiniz tüm satırlar için **Tümünü Uygula**'ya tıklayın.

> ⚠️ Sonrasında genel **Makale İzinlerini Sıfırla** düğmesine **basmayın** — bu, yıl/sayı bazlı değerleri derginin varsayılanıyla ezer.

## Ekran görüntüleri
*OJS 3.5 — yıl bazlı liste:*

![Yıl bazlı — OJS 3.5](screenshots/ALM-ojs3.5-tr-year.png)

*OJS 3.5 — sayı bazlı liste (aynı yılın sayıları farklı lisans alabilir):*

![Sayı bazlı — OJS 3.5](screenshots/ALM-ojs3.5-tr-issue.png)

*OJS 3.3:*

![Advanced Licenses Manager — OJS 3.3](screenshots/ALMplugin2tr.png)

## Lisans
GNU General Public License v3 (veya sonrası) — OJS ile aynı. Bkz. [LICENSE](LICENSE).

## Değişiklik günlüğü
Bkz. [CHANGELOG.md](CHANGELOG.md).
