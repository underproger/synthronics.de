# Synthfix (synthfix.tech) — вёрстка

Статичная HTML/CSS/JS-вёрстка сайта **Synthfix** (synthfix.tech), магазина запчастей и сервиса для синтезаторов; раньше проект назывался synthronics.de. Структура, разделы и тексты взяты из старого WordPress-сайта (бэкап Duplicator от 05.12.2026). Новых текстов нет, кроме служебных надписей интерфейса. Демо-контент (lorem ipsum, «Marke XY», «Gerät XY», «Produkt AB (Kopie)») оставлен как есть, его заменят реальными данными при натяжке на WordPress/WooCommerce.

Референс по простоте: каталог sintronics.eu/parts-catalogue (марка → устройство → запчасть, поиск сверху, лёгкие карточки).

## Как смотреть

Открыть любой `*.html` из корня в браузере. Сервер не нужен.

## Как править

Исходники лежат в `src/`, готовые страницы в корне собираются скриптом:

```
node build.mjs
```

Зависимостей нет (Node 18+).

- `src/layout.html` — общий каркас страницы
- `src/partials/` — шапка, подвал, поиск, переключатель разделов, блоки «Поделиться» и «Mehr zum Gerät» и т. п.
- `src/pages/` — страницы; в первой строке JSON с `title`, `nav` (активный пункт меню), `bodyClass`
- `src/icons/` — иконки Lucide (ISC); вставляются как `{{icon name}}`
- `assets/css/style.css` — все стили, `assets/css/fonts.css` — шрифты
- `assets/js/main.js` — меню, поиск, переключатель разделов `?set=`, фильтр списков, галерея и лайтбокс, табы, вариации товара, счётчик количества, проверка форм (без отправки)

Готовые HTML в корне руками не править: при следующей сборке они перезапишутся.

## Страницы и шаблоны WordPress

| Файл | Что это | Шаблон в старой теме |
|---|---|---|
| `index.html` | Главная | `page-frontpage.php` + модули WPBakery |
| `marken.html` | Выбор марки (`?set=` для разделов) | `page-markenoverview.php` |
| `marke.html` | Устройства марки | `taxonomy-marken.php` (уровень марки) |
| `geraet.html` | Запчасти к устройству + фильтр по категориям | `taxonomy-marken.php` (уровень устройства) |
| `kategorie.html` | Категория товаров (пример: Netzteile) с фильтром по марке и устройству | новый: архив категории WooCommerce (`product_cat`) |
| `produkt.html` | Товар с вариациями и табами | `woocommerce/content-single-product.php` |
| `gebrauchtgeraete.html` | Б/у устройства | `woocommerce/archive-product.php` |
| `reparaturanleitungen.html` / `reparaturanleitung.html` | Список и страница ремонтной инструкции | `archive-` / `single-reparaturanleitung.php` |
| `renovierung.html` / `renovieranleitung.html` | Список и страница инструкции по реставрации | `archive-` / `single-renovieranleitung.php` |
| `reparaturtipps.html` / `reparaturtipp.html` | Советы по ремонту (аккордеон) и отдельный совет | страница «Reparaturtipps» / `single-reparaturtipps.php` |
| `galerie.html` | Фотогалерея (Synthie-/Chips-Fotos) | `single-synthiefotos.php` |
| `reparatur-service.html` | Форма заявки на ремонт | `page-repair-service.php` |
| `kontakt.html` | Контакты + форма | страница «Kontakt» |
| `warenkorb.html`, `kasse.html`, `mein-konto.html` | Корзина, оформление, аккаунт | WooCommerce |
| `suche.html` | Результаты поиска | `search.php` |
| `impressum.html`, `datenschutz.html`, `agb.html`, `versand.html`, `zahlungsoptionen.html`, `rueckgabe.html`, `faq.html` | Текстовые страницы | `page.php` |
| `404.html` | Страница не найдена | — |

## Каталог: марка и категория

Запчасти можно найти двумя путями:

1. **По марке:** Ersatzteile → марка → модель → все запчасти модели (`marken.html` → `marke.html` → `geraet.html`). На странице модели сверху есть чипсы категорий, например «все блоки питания этой модели».
2. **По категории:** Ersatzteile → категория → все товары категории для всех марок (`kategorie.html`). Слева список категорий, сверху фильтр по марке и устройству; при выборе марки в списке устройств остаются только её модели.

Вход в оба пути: выпадающее меню «Ersatzteile» в шапке (колонки «Nach Marke» и «Nach Kategorie»), блок «Oder wähle eine Kategorie» на странице Ersatzteile и блок «Kategorien» на главной. В карточке товара указаны категория и модель, к которой он подходит.

Для WordPress это две независимые таксономии у товара:
- `marken` (уже есть в старой теме): марка → модель, иерархия;
- `product_cat` (стандартные категории WooCommerce): Netzteile, Tastaturen & Kontakte и т. д.

Фильтр на странице категории — это запрос `product_cat` + `marken` (например, `?marke=korg&geraet=…`); в вёрстке он работает на JS по атрибутам `data-brand`, `data-device`, `data-cat` у карточек и понимает те же параметры в адресе.

Список категорий — предложение, его нужно согласовать с клиентом: Netzteile, Tastaturen & Kontakte, Potis & Fader, Schalter & Taster, Displays & LEDs, ICs & Chips, Platinen, Gehäuse & Mechanik.

Разделы каталога, как на старом сайте, переключаются параметром `?set=`: `reparaturanleitung`, `renovieranleitung`, `synthiefotos`, `chipsfotos`; без параметра это «Ersatzteile».

## Дизайн

- **Заголовки:** Science Gothic, широкое начертание (тем же шрифтом набрана надпись в логотипе). **Текст:** Onest. Оба шрифта поддерживают кириллицу (на сайте есть RU-версия), подключены локально (`assets/fonts`, SIL OFL).
- **Цвета:** белый, «алюминиевый» серый `#eff1ef` для полос и подложек, чёрный для заголовков, зелёный цвет печатной платы `#145c3a` для кнопок и ссылок.
- **Индикаторы-светодиоды:** янтарная точка у активного пункта меню и выбранной вариации, зелёная у «Vorrätig», как светодиоды на панели синтезатора.
- **Логотип:** знак из шести сегментов-«пэдов», складывающихся в «S», один сегмент «горит» янтарным; надпись SYNTHFIX.tech набрана Science Gothic и переведена в кривые.
  - `assets/img/logo.svg` — для светлого фона (шапка)
  - `assets/img/logo-inverse.svg` — для тёмного фона (подвал)
  - `assets/img/mark.svg` — только знак
- **Фавиконы:** `favicon.ico` (16/32/48), `favicon.svg`, `apple-touch-icon.png` (180), `assets/img/icons/icon-192.png`, `icon-512.png`, `icon.svg`, манифест `site.webmanifest`. Для мелких размеров (вкладка браузера) сегменты залиты, чтобы знак читался на 16 px; на больших иконках сегменты контурные, как в логотипе.

## Что стоит знать

- Название и домен заменены на Synthfix / synthfix.tech везде, включая блок контактов и Datenschutz. Реквизиты на странице «Kontakt» (владелец, адрес, USt-ID, WEEE) остались от synthronics.de: их нужно сверить с данными, на которые будет оформлен synthfix.tech.
- Телефон в шапке и подвале взят со страницы «Kontakt» (+49 160 2380327). В настройках старой темы был указан другой номер, 0391 291 1011; похоже, это номер агентства.
- Пустые страницы (AGB, Versand, Zahlungsoptionen, Rückgabe, FAQ) показывают служебную заглушку.
- В служебных надписях исправлены опечатки старой темы: «Schagwort» → «Schlagwort», «Suchst» → «suchst», «reparieren lass» → «reparieren lassen». Тексты контента (например, «Gerät XY Gallerie», «Reperatur») не менялись.
- В «Datenschutzerklärung» адрес сайта указан как synthfix.tech; остальной текст стандартный от WordPress, его нужно заменить юридически проверенным.
- Цены показаны так, как настроено в магазине: в каталоге без НДС, в корзине и кассе с НДС 19 %.
- Формы не отправляют данные, только проверяют поля и показывают сообщение.
