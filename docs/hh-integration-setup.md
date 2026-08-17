# Настройка интеграции с hh.ru

## 1. Зарегистрировать приложение

1. Зайти на https://dev.hh.ru/admin под аккаунтом работодателя.
2. Создать новое приложение, тип — «Приложение для работодателя»
   (нужен доступ к откликам/резюме по вашим вакансиям).
3. Указать Redirect URI, совпадающий с `HH_REDIRECT_URI` в `.env`, например:
   `https://ваш-домен/local/hhrecruitment/oauth_callback.php`.
4. Скопировать `client_id` и `client_secret`.

## 2. Заполнить настройки плагина

В Moodle: Site administration → Plugins → Local plugins → hh.ru recruitment
integration:

- Client ID / Client secret — из шага 1.
- Redirect URI — должен точно совпадать с указанным на dev.hh.ru.
- Tracked vacancy IDs — ID вакансий hh.ru через запятую (видно в URL
  вакансии на hh.ru: `hh.ru/vacancy/12345678` → `12345678`).
- Onboarding course ID / Adaptation course ID — ID соответствующих курсов
  Moodle (создать курсы заранее: Site administration → Courses).
- Stage to hh.ru hiring status mapping — JSON вида
  `{"hired":"123","adaptation":"456"}` с ID статусов вашей воронки найма на
  hh.ru (уточняются в настройках работодателя на hh.ru).

## 3. Пройти OAuth-авторизацию

На той же странице настроек нажать «(пере)подключиться к hh.ru» —
откроется окно авторизации hh.ru, после подтверждения токены сохранятся
автоматически (`oauth_callback.php`).

## 4. Проверить синхронизацию

- Автоматически: задача `sync_candidates` запускается по расписанию раз в
  15 минут (Site administration → Server → Scheduled tasks).
- Вручную: страница «Recruitment pipeline» → кнопка «Синхронизировать
  сейчас».

## Важное замечание по эндпоинту обновления статуса

Метод `hh_client::update_negotiation_state()` (файл
`moodle-plugin/local/hhrecruitment/classes/hh_client.php`) отправляет
`PUT /negotiations/{id}/hiring_status` — это наиболее вероятный путь по
публичной документации hh.ru API, но у разных типов доступа/версий API он
может отличаться. **Перед тем как полагаться на обратную синхронизацию
статуса в hh.ru, сверьте путь с актуальной OpenAPI-спецификацией**
(`https://api.hh.ru/openapi/redoc`) для вашего типа приложения и, если
нужно, поправьте константу в `hh_client.php`. Приём откликов и обучение в
Moodle работают независимо от этого шага — он влияет только на то, видит ли
HR-менеджер актуальный статус на стороне hh.ru.
