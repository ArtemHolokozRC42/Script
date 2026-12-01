# GameHub — Документація проєкту

Цей документ описує призначення кожної суттєвої частини проєкту. Він відображає поточний стан гілки `lab8`.

---

## 1. Загальний огляд

GameHub — навчальний проєкт на Laravel 12 (лабораторні роботи 1–8): платформа дистрибуції відеоігор. Поєднує публічний каталог, блог і довідники з захищеною зоною керування.

Основні можливості:

- Публічний каталог ігор із фільтром за жанром та локалізованими назвами й описами.
- CRUD ігор, зв'язок багато-до-багато з платформами та переклади для кожної мови.
- CMS блогу: записи, категорії, мітки, публічний перелік і захищена адмінка.
- Довідники: країни та платформи.
- Форма зворотного зв'язку з надсиланням листа (у розробці лист записується в лог).
- Облік відвідувань і сторінки статистики (загальна, за IP, за іграми).
- Автентифікація Laravel Breeze: реєстрація, вхід, вихід, скидання/підтвердження пароля, каркас підтвердження email, редагування профілю.
- Авторизація без ролей: будь-який авторизований користувач має доступ до всіх сторінок керування.
- Локалізація `uk`/`en` через `?lang=` і сесію.

Історія розробки (за git): Lab 1–2 — статичні сторінки й форма контактів; Lab 3 — CRUD країн та ігор; Lab 4 — трекер і статистика; Lab 5 — блог і переклади; Lab 6 — мітки й платформи (N:N); Lab 7 — пошук, сортування, фільтри; Lab 8 — Breeze, захищені маршрути, кабінет, локалізований інтерфейс автентифікації.

---

## 2. Технології та запуск

| Частина | Технологія |
|---|---|
| Серверна частина | PHP 8.2, Laravel 12, Eloquent, Blade |
| Автентифікація | Laravel Breeze 2.4 (сесійний guard, таблиця `users`) |
| База даних | MySQL у поточному `.env` (`kpi_lab`); SQLite підтримується конфігурацією |
| Клієнтська частина | Vite 6, Tailwind CSS 3, Alpine.js, jQuery 3.7, Select2, bootstrap4-duallistbox |
| Тестування | PHPUnit 11; доступні також Pint, Pail, Sail і Tinker |

Запуск:

```powershell
composer install
npm install
copy .env.example .env   # потім задати DB_* і за потреби APP_LOCALE
php artisan key:generate
php artisan migrate
npm run build            # або `npm run dev` для гарячого оновлення
php artisan serve
```

Особливості заповнення даними: `php artisan db:seed` створює лише одного тестового користувача. Інші сідери потрібно запускати окремо, у порядку залежностей:

```powershell
php artisan db:seed --class=CountrySeeder
php artisan db:seed --class=GameSeeder
php artisan db:seed --class=PlatformSeeder
php artisan db:seed --class=GameTranslationSeeder
php artisan db:seed --class=FilterSeeder
php artisan db:seed --class=BlogSeeder
```

Пошта налаштована як `MAIL_MAILER=log`, тому повідомлення з форми контактів записуються в `storage/logs/laravel.log`, а не надсилаються.

---

## 3. Структура каталогів

| Шлях | Призначення |
|---|---|
| `app/` | Серверний код застосунку: контролери, моделі, форми запитів, middleware, запити-фільтри, пошта, компоненти Blade. |
| `bootstrap/` | Завантаження застосунку (`app.php`), список провайдерів (`providers.php`), згенеровані кеші сервісів і пакетів. |
| `config/` | Конфігурація Laravel. Лише `app.php` містить проєктний ключ `supported_locales`. |
| `database/` | Міграції, сідери, фабрика користувача, необов'язковий SQLite-файл. |
| `lang/` | Файли перекладів: `uk.json` та PHP-масиви в `uk/` і `en/`. |
| `public/` | Front-контролер `index.php`, `.htaccess`, favicon, зібрані Vite-ресурси в `build/`. |
| `resources/` | Представлення Blade, вихідні CSS/JS. |
| `routes/` | `web.php`, `auth.php`, `console.php`. |
| `storage/` | Логи, скомпільовані Blade-шаблони, сесії/кеш, внутрішні файли фреймворку. |
| `tests/` | Функціональні тести Breeze та два приклади тестів. |
| `vendor/` | Composer-залежності (фреймворк, Breeze, PHPUnit тощо). |
| `node_modules/` | npm-залежності (Vite, Tailwind, jQuery, Select2, Alpine тощо). |
| `.idea/` | Метадані IDE (ігноруються Git). |
| Кореневі файли | `artisan` (CLI), `composer.json`/`composer.lock`, `package.json`/`package-lock.json`, `vite.config.js`, `tailwind.config.js`, `postcss.config.js`, `phpunit.xml`, `.env`/`.env.example`, `.gitignore`, `README.md` і застарілий `app.blade.php`. |

---

## 4. Життєвий цикл запиту

1. `public/index.php` завантажує Composer-автозавантажник і запускає `bootstrap/app.php`.
2. `bootstrap/app.php` реєструє маршрути (`routes/web.php`, `routes/console.php`, перевірку здоров'я `/up`) і додає два middleware до групи **web**:
   - `App\Http\Middleware\SetLocale` — читає `?lang`, потім `lang` із сесії; приймає лише `uk`/`en` з `config('app.supported_locales')`, зберігає вибір у сесії та викликає `app()->setLocale()`.
   - `App\Http\Middleware\TrackVisit` — після формування відповіді записує сторінку, IP, HTTP-метод, ім'я маршруту, статус, тип пристрою з User-Agent (`tablet`/`mobile`/`desktop`) і JSON `meta` (ідентифікатор гри, жанр) у таблицю `tracker`.
3. Маршрутизація: `routes/web.php` містить публічні маршрути й групу з `auth`-middleware; далі підключається `routes/auth.php` із маршрутами Breeze для гостей і авторизованих. `routes/console.php` має лише стандартну команду Artisan `inspire`.
4. Контролери використовують FormRequest для валідації, Eloquent-моделі та запити-фільтри для даних, повертають Blade-представлення або редірект.
5. Blade-представлення використовують макети й компоненти; `@vite()` бере шляхи до ресурсів із `public/build/manifest.json`.
6. Логи пишуться у `storage/logs/laravel.log`; листи з форми контактів також потрапляють туди.

Групи маршрутів у `routes/web.php`:

- **Публічні**: `/`, `/contact` (GET/POST/thanks), `/platforms`, `/games`, `/games/{game}`, `/blog`, `/blog/{blog}`, `/country`, `/country/{country}`.
- **Захищені (`auth`)**: `/dashboard`, `/profile` (GET/PATCH/DELETE), `/users`, `/stats`, `/stats/detail`, `/stats/games`, `/games/admin`, створення/редагування/оновлення/видалення ігор і переклади, `/blog/admin`, керування мітками блогу, створення/редагування/оновлення/видалення записів, CRUD міток, створення/редагування/оновлення/видалення країн.
- **Breeze (`routes/auth.php`)**: доступні лише гостям реєстрація/вхід/забутий пароль/скидання; доступні лише авторизованим підтвердження email, підтвердження/оновлення пароля, вихід.

Прив'язка моделей до маршрутів використовує власні ключі: `Game`/`Platform` → `id`, `Blog` → `blog_id`, `Filter` → `filter_id`, `Country` → рядковий `code`.

Гейтів, Policy чи ролей немає: єдиний рівень авторизації — `auth`.

---

## 5. Функціональні модулі

### Публічні сторінки та навігація

- `/` показує `welcome.blade.php` зі вступом про GameHub і Laravel.
- `layouts/app.blade.php` задає власний макет сайту: вбудовані стилі, навігація, перемикач мов і футер. Меню написано українською й змінюється через `@auth`/`@guest`:
  - Усім: Головна, ігри, платформи, блог, країни, контакти.
  - Гостям: Увійти, Реєстрація.
  - Авторизованим: Кабінет, адмінки ігор і блогу, мітки, статистика, користувачі, профіль і кнопка виходу POST-формою з ім'ям користувача.

### Форма контактів

- `ContactController` показує форму, надсилає `App\Mail\ContactMessage` на `config('mail.from.address')` і зберігає `sender_name` у сесії для сторінки подяки.
- `ContactRequest` визначає теми (`purchase`, `activation`, `refund`, `other`), нормалізує телефон і валідує повідомлення українською.
- `emails/contact.blade.php` — тіло листа.

### Країни

- `CountryController` + `CountryRequest` + модель `Country` реалізують CRUD таблиці `country` (`code` — первинний ключ).
- Представлення: `country/index`, `_form`, `create`, `edit`, `show`. Перегляд публічний, зміни вимагають авторизації.

### Платформи

- `PlatformController@index` виводить платформи з лічильником `games_count`; таблицю рендерить `platforms/index.blade.php`. Інтерфейсу створення/редагування немає — платформи задаються сідером і обираються через Select2 у формі гри.

### Ігри

- `GameController`: публічні `index` (фільтр за жанром, локалізовані назви, лічильники платформ, пагінація по 5) і `show`; захищені `create/store/edit/update/destroy` та `admin`.
- `GameRequest` валідує поля гри. `GameFilter` забезпечує пошук/сортування в адмінці за назвою, розробником, назвою/id платформи зі списком дозволених полів сортування.
- Модель `Game` має зв'язки `translations()`, `platforms()` (N:N) і `owner()`; `localizedTitle()`/`localizedDescription()` повертають базові поля, якщо перекладу немає.
- `games/_form.blade.php` спільний для створення й редагування; містить мультиселект `platforms[]` із Select2.
- `games/admin.blade.php` має сортовані заголовки та поля пошуку; `games/translations.blade.php` редагує назву й опис для кожної мови.

### Переклади ігор

- `GameTranslationController` формує список мов із `config('app.supported_locales')`, валідує дані, видаляє переклад, якщо назва порожня, інакше `updateOrCreate` рядки за `(game_id, locale)`.
- Таблиця `game_translations` має унікальне обмеження `(game_id, locale)`.

### Блог

- `BlogController`: публічні `index` (необов'язковий фільтр `?filter=` за міткою, пагінація по 6) і `show`; захищені CRUD та `admin`/`tags`.
- `BlogRequest` валідує назву, опис, текст і категорію; `BlogFilter` забезпечує пошук/сортування в адмінці (назва, назва категорії, категорія, мітка).
- Модель `Blog` використовує `blog_id`, власні стовпці часу `dt_created`/`dt_updated` і зв'язки з `Category`, `User` та `Filter` (N:N).
- `blog/_item.blade.php` рендерить картки в публічній сітці; `blog/show.blade.php` показує статтю з мітками; `blog/admin.blade.php` — захищена таблиця керування.

### Довідник міток

- `FilterController`, `FilterRequest`, модель `Filter` і представлення `filters/*` реалізують CRUD таблиці `filter`. У переліку показано, скільки записів блогу використовують мітку.
- Проміжна таблиця `blog_filter` зв'язує записи й мітки. Призначення міток відбувається в `BlogController::tags()/tagsStore()` (DualListBox) — див. розділ «Відомі проблеми»: відповідний Blade-шаблон відсутній.

### Облік відвідувань і статистика

- Middleware `TrackVisit` записує кожен web-запит у `tracker`.
- `StatsController`:
  - `pages()` групує за сторінкою або IP (`?type=page|ip`), рахує кількість і час останнього візиту.
  - `detail()` показує окремі відвідування для сторінки/IP.
  - `games()` агрегує успішні перегляди `games.show`, дістаючи `game_id` із JSON `meta` (MySQL JSON-функції), і пакетно завантажує назви.
- Представлення: `stats/pages`, `stats/detail`, `stats/games`.

### Автентифікація, профіль і кабінет

- Контролери Breeze в `app/Http/Controllers/Auth/` обробляють вхід, реєстрацію, вихід, скидання пароля, його підтвердження/оновлення та підтвердження email. `User` має `HasFactory`/`Notifiable` і зв'язок `games()`; `MustVerifyEmail` закоментований.
- `ProfileController` редагує/видаляє профіль (з валідацією `current_password` і скиданням сесії).
- `DashboardController@index` показує останні 10 ігор користувача, загальну кількість ігор і дані профілю.
- `UserController@index` виводить список користувачів.
- Сторінки Breeze використовують `layouts/guest.blade.php` (шість `auth/*`) і `layouts/breeze.blade.php` (лише `profile/edit`). Власний макет сайту використовується кабінетом і рештою сторінок.

### Локалізація

- `config('app.supported_locales')` оголошує `uk` і `en`; у `.env` зараз `APP_LOCALE=uk`, `APP_FALLBACK_LOCALE=en`.
- `lang/uk.json` містить короткі рядки Breeze; `lang/uk/{auth,passwords,validation}.php` — повідомлення фреймворку; `lang/en/*` — стандартні англійські файли.
- Перемикач `UK/EN` є лише в `layouts/app.blade.php` і веде за `request()->fullUrlWithQuery(['lang' => $code])`.
- Більшість текстів власних сторінок написана українською «жорстко», тому зміна мови впливає головно на рядки Breeze через `__()`, повідомлення валідації та локалізований вміст ігор, а не на підписи сайту.

---

## 6. Довідник серверних файлів (`app/`)

### Контролери (`app/Http/Controllers/`)

| Файл | Призначення |
|---|---|
| `Controller.php` | Порожчий абстрактний базовий клас. |
| `DashboardController.php` | Рендерить кабінет: останні 10 ігор користувача з лічильниками платформ і загальною кількістю. |
| `StatsController.php` | Формує три звіти статистики з `Tracker`. |
| `GameController.php` | CRUD ігор, публічний каталог/show, адмінка з пошуком/сортуванням; задає `user_id` при створенні й синхронізує платформи. |
| `GameTranslationController.php` | Форма перекладів та логіка додавання/оновлення/видалення. |
| `BlogController.php` | CRUD блогу, публічний перелік, адмінка, керування й синхронізація міток. |
| `FilterController.php` | CRUD довідника міток. |
| `CountryController.php` | CRUD країн із ключем `code`. |
| `PlatformController.php` | Публічний перелік платформ із кількістю ігор. |
| `UserController.php` | Виводить користувачів (маршрут захищений `auth`). |
| `ContactController.php` | Форма контактів, надсилання листа, сторінка подяки. |
| `ProfileController.php` | Редагування/оновлення/видалення профілю Breeze. |

### Контролери автентифікації Breeze (`app/Http/Controllers/Auth/`)

| Файл | Призначення |
|---|---|
| `AuthenticatedSessionController.php` | Форма входу, автентифікація з оновленням сесії, вихід. |
| `RegisteredUserController.php` | Форма реєстрації та створення користувача. |
| `PasswordResetLinkController.php` | Форма «забули пароль» і надсилання посилання. |
| `NewPasswordController.php` | Форма скидання та власне скидання пароля. |
| `ConfirmablePasswordController.php` | Перевірка пароля перед чутливою дією. |
| `PasswordController.php` | Оновлення пароля з профілю. |
| `EmailVerificationPromptController.php` | Сторінка повідомлення про підтвердження email. |
| `EmailVerificationNotificationController.php` | Повторне надсилання листа підтвердження. |
| `VerifyEmailController.php` | Обробка підписаного URL підтвердження. |

### Моделі (`app/Models/`)

| Файл | Призначення |
|---|---|
| `User.php` | Автентифікований користувач; зв'язок `games()`. |
| `Game.php` | Поля гри, зв'язки з перекладами/платформами/власником і методи локалізованих значень. |
| `GameTranslation.php` | Назва й опис однієї локалі для гри. |
| `Blog.php` | Запис блогу з власними таблицею/ключем/часовими полями та зв'язками. |
| `Category.php` | Категорія блогу зі зв'язком `blogs()`. |
| `Filter.php` | Довідник міток зі зв'язком `blogs()` (N:N). |
| `Country.php` | Довідник країн із рядковим первинним ключем `code`. |
| `Platform.php` | Платформа зі зв'язком `games()` (N:N). |
| `Tracker.php` | Запис журналу відвідувань; перетворює `visited_at` у дату й `meta` в масив. |

### Запити-фільтри, форми, middleware та допоміжні класи

| Шлях | Призначення |
|---|---|
| `app/Queries/GameFilter.php` | Дозволений пошук/сортування для адмінки ігор. |
| `app/Queries/BlogFilter.php` | Дозволений пошук/сортування для адмінки блогу (приєднує `category`). |
| `app/Http/Requests/GameRequest.php` | Валідація гри (назва, жанр, розробник, ціна, рік, опис). |
| `app/Http/Requests/BlogRequest.php` | Валідація запису блогу (назва, опис, текст, категорія). |
| `app/Http/Requests/FilterRequest.php` | Валідація мітки з унікальністю назви без врахування поточної. |
| `app/Http/Requests/CountryRequest.php` | Валідація коду, назви й населення країни. |
| `app/Http/Requests/ContactRequest.php` | Валідація форми контактів, список тем і нормалізація телефону. |
| `app/Http/Requests/ProfileUpdateRequest.php` | Валідація імені та email профілю. |
| `app/Http/Requests/Auth/LoginRequest.php` | Правила входу, обмеження спроб і переклад `auth.failed`. |
| `app/Http/Middleware/SetLocale.php` | Вибір мови з запиту/сесії. |
| `app/Http/Middleware/TrackVisit.php` | Логування відвідувань після відповіді. |
| `app/Mail/ContactMessage.php` | Mailable для повідомлень з форми контактів. |
| `app/Providers/AppServiceProvider.php` | Глобально встановлює спрощений вигляд пагінації. |
| `app/View/Components/AppLayout.php` | Blade-компонент, що повертає `layouts.breeze`. |
| `app/View/Components/GuestLayout.php` | Blade-компонент, що повертає `layouts.guest`. |

---

## 7. Структура бази даних

| Таблиця | Призначення | Ключові колонки / зв'язки |
|---|---|---|
| `users` | Облікові записи Breeze та авторство контенту. | `id`, унікальний `email`, `password`, `email_verified_at`; has-many `games`, автор `blog`. |
| `password_reset_tokens`, `sessions` | Інфраструктура автентифікації Laravel. | Токени за email; сесії за id з індексованим `last_activity`. |
| `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | Інфраструктура кешу й черг Laravel. | Стандартні структури фреймворку. |
| `country` | Довідник країн. | `code CHAR(2)` — PK, `name`, `population`. |
| `games` | Каталог ігор. | `id`, `title`, `genre`, `developer`, `price`, `release_year`, `description`, `user_id` → `users.id` (nullable). |
| `game_translations` | Локалізовані назва й опис гри. | `game_id` → `games.id` (cascade), `locale`, `title`, `description`; унікальна пара `(game_id, locale)`. |
| `platforms` | Довідник платформ. | `id`, унікальний `name`, `description`. |
| `game_platform` | Проміжна таблиця: ігри ↔ платформи. | `game_id`, `platform_id`, складений PK. |
| `category` | Категорії блогу. | `category_id` PK, `category_name`, `category_info`. |
| `blog` | Записи блогу. | `blog_id` PK, назва/опис/текст, `category_id` → `category` (null on delete), `user_id` → `users` (null on delete), `dt_created`, `dt_updated`. |
| `filter` | Мітки блогу. | `filter_id` PK, `filter_name`, `filter_description`. |
| `blog_filter` | Проміжна таблиця: записи блогу ↔ мітки. | `blog_id`, `filter_id`, складений PK. |
| `tracker` | Журнал відвідувань. | `page`, `ip`, `status`, `method`, `route_name`, `visited_at`, JSON `meta`; індекси за page/visited_at/route_name. |

Міграції лежать у `database/migrations/`: три стандартні фреймворкові (`users`, `cache`, `jobs`), далі за датами — `country`, `games`, `tracker` (+ дві міграції деталей, одна з яких порожня), `category`, `blog`, `game_translations`, `filter`, `blog_filter`, `platforms`, `game_platform` і пізня `add_user_id_to_games_table`.

Сідери й фабрика:

- `DatabaseSeeder.php` — лише один користувач через `User::factory()`.
- `CountrySeeder.php` — 10 країн.
- `GameSeeder.php` — 8 ігор.
- `PlatformSeeder.php` — 5 платформ і зв'язки з іграми.
- `GameTranslationSeeder.php` — переклади `uk`/`en` для 7 ігор; Celeste навмисно без перекладів, щоб показати резервний варіант.
- `FilterSeeder.php` — 6 міток.
- `BlogSeeder.php` — 3 категорії та 15 записів із мітками за циклом.
- `factories/UserFactory.php` — випадкові дані, за замовчуванням підтверджений email, пароль `password`; стан `unverified()` для тестів підтвердження.

---

## 8. Довідник представлень та інтерфейсу (`resources/views/`)

### Макети

| Файл | Хто використовує | Особливості |
|---|---|---|
| `layouts/app.blade.php` | Майже всі власні сторінки | Вбудовані стилі, власне меню з `@auth`/`@guest`, перемикач мов, футер. `lang="uk"`. |
| `layouts/guest.blade.php` | `auth/*` | Центрована картка Breeze, логотип, CSS/JS Breeze, без перемикача мов. |
| `layouts/breeze.blade.php` | `profile/edit` через `<x-app-layout>` | Оболонка Breeze, `<html lang>` з поточної локалі, підключає `layouts/navigation`. |
| `layouts/navigation.blade.php` | `layouts/breeze.blade.php` | Навігація Alpine для десктопу й мобільного: Dashboard і меню користувача (Profile, Logout). |

### Компоненти Blade (`components/`)

`application-logo`, `auth-session-status`, `nav-link`, `responsive-nav-link`, `dropdown`, `dropdown-link`, `input-error`, `input-label`, `text-input`, `primary-button`, `secondary-button`, `danger-button`, `modal`. Надають готову розмітку Tailwind/Alpine для сторінок автентифікації та профілю.

### Представлення за модулями

| Папка | Файли та призначення |
|---|---|
| `auth/` | `login`, `register`, `forgot-password`, `reset-password`, `verify-email`, `confirm-password` — форми Breeze на `x-guest-layout`. |
| `profile/` | `edit` і `partials/update-profile-information-form`, `update-password-form`, `delete-user-form` (підтвердження через Alpine-модалку). |
| `games/` | `index` (каталог + фільтр жанру), `_form` (спільні поля + Select2 платформ), `create`, `edit`, `show`, `admin` (пошук/сортування), `translations`. |
| `blog/` | `index` (сітка карток), `_item` (картка), `_form`, `create`, `edit`, `show`, `admin` (пошук/сортування). |
| `country/` | `index`, `_form`, `create`, `edit`, `show`. |
| `filters/` | `index`, `_form`, `create`, `edit` (довідник міток). |
| `platforms/` | `index` (перелік платформ із кількістю ігор). |
| `stats/` | `pages`, `detail`, `games` (аналітика відвідувань). |
| `users/` | `index` (список користувачів). |
| `emails/` | `contact` — HTML-тіло листа з форми контактів. |
| `partials/` | `footer` — застарілий окремий футер, ніде не підключається. |
| Кореневі | `welcome`, `dashboard`, `contact`, `contact-thanks`. |
| `vendor/pagination/` | `simple.blade.php` — глобально зареєстрований український вигляд пагінації. |

Увага: маршрути `blog.tags`/`blog.tags.store` і метод `BlogController::tags()` існують, але `resources/views/blog/tags.blade.php` відсутній (див. «Відомі проблеми»).

---

## 9. Ресурси та збірка

| Файл | Призначення |
|---|---|
| `resources/css/app.css` | Фактично порожній; стилі сайту вбудовані в `layouts/app.blade.php`. |
| `resources/css/breeze.css` | Вхідний файл Tailwind для сторінок Breeze. |
| `resources/js/app.js` | Імпортує jQuery, Select2, bootstrap4-duallistbox, Alpine; ініціалізує Select2 для `#platforms` (і застарілі `#filters`/`#duallist`); запускає Alpine. |
| `resources/js/jquery-global.js` | Робить jQuery доступним як `window.$` / `window.jQuery`. |
| `resources/js/bootstrap.js` | Стандартний Breeze-bootstrap для axios; зараз не імпортується в `app.js`. |
| `vite.config.js` | Входи Vite: `app.css`, `breeze.css`, `app.js`; `refresh: true`. |
| `tailwind.config.js` | Сканування Blade-шаблонів; шрифт Figtree; плагін `@tailwindcss/forms`. |
| `postcss.config.js` | Tailwind + autoprefixer. |
| `package.json` | Скрипти `dev` і `build`; залежності наведено в таблиці технологій. |
| `public/build/` | Зібрані хешовані активи й `manifest.json` від `npm run build`. |

Blade викликає `@vite([...])`; Vite читає `public/build/manifest.json` і формує теги `<link>`/`<script>`. Після зміни CSS/JS потрібно перезібрати проєкт командою `npm run build`.

---

## 10. Конфігурація та оточення

- `config/app.php` має одну проєктну добавку: `supported_locales => ['uk' => 'Українська', 'en' => 'English']`. Вона керує перемикачем мов, `SetLocale` і редактором перекладів.
- Решта файлів `config/*` — стандартні значення Laravel 12.
- `.env` (фактичні значення розробки): `APP_LOCALE=uk`, `APP_FALLBACK_LOCALE=en`, MySQL `kpi_lab`, `SESSION_DRIVER=file`, `QUEUE_CONNECTION=sync`, `CACHE_STORE=file`, `MAIL_MAILER=log`, `MAIL_FROM_ADDRESS=hello@example.com`.
- `.env.example` — стандартний шаблон (sqlite, сесії/кеш у базі, `APP_LOCALE=en`) і відрізняється від робочого `.env`.
- `.env` не можна комітити — він ігнорується Git.

---

## 11. Тести

- `tests/TestCase.php` — базовий клас тестів.
- `tests/Unit/ExampleTest.php` — тривіальна перевірка `true`.
- `tests/Feature/ExampleTest.php` — `GET /` повертає 200.
- `tests/Feature/Auth/AuthenticationTest.php` — сторінка входу, вхід, хибні дані, вихід.
- `tests/Feature/Auth/RegistrationTest.php` — сторінка реєстрації та успішна реєстрація.
- `tests/Feature/Auth/PasswordResetTest.php` — посилання, сторінка токена, скидання пароля.
- `tests/Feature/Auth/PasswordConfirmationTest.php` — правильний/хибний пароль підтвердження.
- `tests/Feature/Auth/PasswordUpdateTest.php` — оновлення пароля з error bag `updatePassword`.
- `tests/Feature/Auth/EmailVerificationTest.php` — повідомлення, підписаний URL, хибний hash.
- `tests/Feature/ProfileTest.php` — сторінка профілю, оновлення (зі скиданням підтвердження email при зміні), видалення з паролем.

`phpunit.xml` визначає набори Unit/Feature та змінні оточення для тестів, але рядки з SQLite закоментовані, тому функціональні тести використовують базу з `.env` (зараз MySQL). Немає тестів для ігор, блогу, міток, країн, платформ, перекладів, обліку відвідувань, локалізації та форми контактів.

---

## 12. Відомі проблеми та незавершені місця

1. **Відсутній інтерфейс міток блогу:** маршрути `blog.tags` та метод контролера існують, але `resources/views/blog/tags.blade.php` немає, а `blog/_form.blade.php` не має вибору міток. Ініціалізація `#duallist`/`#filters` у JS — залишок від тієї сторінки.
2. **Невідповідність валідації блогу:** `BlogRequest` валідує масив `platforms.*`, а `BlogController` синхронізує `filters.*`; надіслані мітки не перевіряються цим FormRequest.
3. **Платформи гри не валідуються:** `GameController` синхронізує `platforms`, але `GameRequest` не має правила для цього поля.
4. **Публічні сторінки показують керуючі елементи:** `games/index.blade.php` рендерить «Додати гру», «Редагувати» й «Видалити» без `@auth`; маршрути захищені, але інтерфейс не приховує кнопки від гостей.
5. **Перемикач мов лише у власному макеті:** сторінки Breeze не мають UK/EN-перемикача; мову можна задати через `?lang=`, бо `SetLocale` — глобальний web-middleware.
6. **«Жорстко» задані українські тексти:** більшість підписів, меню та кнопок власних сторінок не перекладається; зміна мови впливає переважно на `__()`, повідомлення валідації та переклади ігор.
7. **Мінімальна точка сідінгу:** `DatabaseSeeder` створює лише одного користувача; інші сідери треба запускати за класом.
8. **Порожня міграція:** `2026_10_30_111924_add_details_to_tracker_table.php` не робить нічого й має шаблонну назву, як попередня.
9. **Невикористовувані файли:** кореневий `app.blade.php` — невикористовувана копія старого макета; `partials/footer.blade.php` не підключається; `resources/css/app.css` збирається в порожній файл; `resources/js/bootstrap.js` не потрапляє до бандлу.
10. **Відсутнє зображення:** `blog/_item.blade.php` посилається на `asset('images/blog-placeholder.jpg')`, але каталогу `public/images/` немає.
11. **Немає ролей:** всі авторизовані користувачі можуть заходити на всі маршрути керування.
12. **Підтвердження email не активне:** маршрути й представлення є, але `User` не реалізує `MustVerifyEmail`.
13. **База для тестів:** тести використовують базу з `.env`, бо перевизначення SQLite в `phpunit.xml` закоментовані.

---

## 13. Підказки: де що змінювати

| Завдання | Файл(и) |
|---|---|
| Додати/змінити маршрут | `routes/web.php` або `routes/auth.php` |
| Додати поведінку для всіх web-запитів (мова, логування) | `app/Http/Middleware/` + `bootstrap/app.php` |
| Змінити валідацію гри | `app/Http/Requests/GameRequest.php` |
| Змінити пошук/сортування адмінки ігор | `app/Queries/GameFilter.php` + `games/admin.blade.php` |
| Змінити пошук/сортування адмінки блогу | `app/Queries/BlogFilter.php` + `blog/admin.blade.php` |
| Змінити локалізовані поля гри | `GameTranslationController.php`, `games/translations.blade.php`, `Game.php` |
| Змінити меню сайту | `resources/views/layouts/app.blade.php` |
| Змінити навігацію/профіль Breeze | `resources/views/layouts/navigation.blade.php`, `profile/*` |
| Додати мову | `config/app.php` + `lang/{code}.*` (редактор перекладів підхопить автоматично) |
| Змінити повідомлення валідації/інтерфейсу | `lang/uk.json`, `lang/uk/*.php` |
| Змінити розмітку пагінації | `resources/views/vendor/pagination/simple.blade.php` |
| Змінити схему БД | нова міграція в `database/migrations/` |
| Змінити початкові дані | `database/seeders/` |
| Змінити JS/CSS | `resources/js/`, `resources/css/`, потім `npm run build` |
| Додати автоматичні тести | `tests/Feature/` або `tests/Unit/` |
