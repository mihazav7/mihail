# Recruitment Training Platform

Открытая платформа «подбор → обучение → адаптация», аналог функционала
GetCourse для внутреннего HR/L&D-процесса, но на бесплатном open-source
стеке (Moodle) с интеграцией hh.ru и развёртыванием на Timeweb Cloud.

## Как это устроено

- **LMS-ядро** — [Moodle](https://moodle.org/) (курсы, тесты, сертификаты,
  зачисления, пользователи) — образ `bitnami/moodle`, поднимается через
  Docker Compose.
- **`moodle-plugin/local/hhrecruitment`** — собственный плагин Moodle:
  OAuth-интеграция с API hh.ru, синхронизация откликов по вакансиям,
  создание кандидатов как пользователей Moodle, воронка этапов
  `sourced → screening → hired → onboarding → training → adaptation →
  completed` с зачислением на курсы онбординга/адаптации.
- **`deploy/timeweb`** — скрипт `provision.py` для создания и бутстрапа
  сервера на Timeweb Cloud через их API.
- **`docs/`** — анализ GetCourse, архитектура, инструкция по настройке
  интеграции с hh.ru.

Подробности: [docs/getcourse-analysis.md](docs/getcourse-analysis.md),
[docs/architecture.md](docs/architecture.md).

## Быстрый старт (локально)

```bash
cp .env.example .env
# заполнить пароли БД и админа Moodle в .env
docker compose up -d
```

Moodle будет доступен на `http://localhost:8080`.

## Развёртывание на Timeweb Cloud

См. [deploy/timeweb/README.md](deploy/timeweb/README.md).

## Настройка интеграции с hh.ru

См. [docs/hh-integration-setup.md](docs/hh-integration-setup.md).

## Статус проекта

Первая версия (v0.1). Код написан и статически проверен (`php -l`, соблюдена
структура Moodle-плагина), но **не запускался против живого Moodle,
реального токена Timeweb Cloud или реального приложения hh.ru** — для
этого нужны ваши учётные данные, которых у автора изменений нет. Перед
продакшн-использованием:

1. Развернуть `docker-compose.yml` (локально или на Timeweb) и убедиться,
   что Moodle поднимается и видит плагин `local_hhrecruitment` в списке
   локальных плагинов.
2. Пройти OAuth с реальным приложением hh.ru и свериться с
   `docs/hh-integration-setup.md` (особенно раздел про эндпоинт обновления
   статуса).
3. Прогнать ручной smoke-тест: тестовый отклик на вакансии → появление
   кандидата в «Recruitment pipeline» → продвижение по этапам → появление
   зачисления на курсы.
