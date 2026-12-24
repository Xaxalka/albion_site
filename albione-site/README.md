# Albion Codex

Фанатская вики по Albion Online на Laravel 12: мобы, ветки оружия, оружие и броня, регистрация с кодом на почту, админка, интерфейс на русском и английском.

## Запуск на своём компьютере

Нужны PHP 8.4, Composer и MySQL 8 (подойдёт Laragon). Команды выполняются в папке `albione-site`.

1. Создайте пустую базу `albione_wiki` в кодировке `utf8mb4`.
2. Установите зависимости и настройки:

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

   Если у MySQL другой логин или пароль, поправьте `DB_USERNAME` и `DB_PASSWORD` в `.env`.
3. Создайте таблицы, загрузите каталог и тестовых администраторов:

   ```bash
   php artisan migrate
   mysql --default-character-set=utf8mb4 -u root albione_wiki < database/mysql-data-import-ignore.sql
   php artisan db:seed
   ```

   В PowerShell знак `<` не работает: выполните эту строку в `cmd` или импортируйте файл через HeidiSQL.
4. Запустите сайт: `php artisan serve`, затем откройте http://127.0.0.1:8000.

При `MAIL_MAILER=log` письмо с кодом регистрации попадает в `storage/logs/laravel.log`.

Тесты: `php artisan test`.

## Навыки

Навыки оружия и брони хранятся в `database/data/skills.json`. `php artisan db:seed` загружает их при первой установке, а `php artisan albion:import-skills` обновляет в любой момент. Навыки, добавленные вручную через админку, команда не трогает; правки навыков из игры она заменит данными файла.

После обновления игры файл собирается заново из [ao-bin-dumps](https://github.com/ao-data/ao-bin-dumps):

```bash
python3 tools/build_skills.py <папка ao-bin-dumps> database/data/skills.json
```

Свои записи навыков (gif, webp, mp4, webm) кладите в `public/gifs` под названием навыка, например `Силовое поле.gif`: они появятся на сайте сами.

Рядом появляется `skill-scenes.json`: форма, дальность и длительность навыков для анимированных схем. Их рисует `public/js/skill-scene.js`. Если загрузить к навыку GIF, картинку или видео через админку, на странице они появятся вместе со схемой.

Урон и лечение в файле базовые: в игре они растут с силой предмета.

## Администраторы

Администратор — пользователь с `is_admin = true`. Локально сид создаёт тестовые учётные записи, например `admin@example.com` / `admin`. Они видны всем в репозитории, поэтому при `APP_ENV=production` сид их не создаёт, а берёт администратора из `ADMIN_EMAIL` и `ADMIN_PASSWORD` в `.env`.
