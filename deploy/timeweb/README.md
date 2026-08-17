# Развёртывание на Timeweb Cloud

## Что понадобится

1. Аккаунт Timeweb Cloud и персональный API-токен: панель управления →
   Настройки → API → создать токен. **Не коммитьте токен в git** — передавайте
   через переменную окружения `TIMEWEB_TOKEN`.
2. Загруженный в Timeweb Cloud SSH-ключ (панель → SSH-ключи), чтобы получить
   доступ к серверу после создания.
3. Python 3.10+ (в системе уже есть, скрипт использует только стандартную
   библиотеку — сторонние пакеты не нужны).

## Шаг 1. Посмотреть доступные варианты

```bash
export TIMEWEB_TOKEN=твой_токен
python3 deploy/timeweb/provision.py list-options
```

Команда выведет список `os_id` (операционные системы, нужен Ubuntu
22.04/24.04), `preset_id` (тарифы/конфигурации сервера) и `ssh_keys_ids`
(id загруженных вами SSH-ключей). ID у каждого аккаунта Timeweb Cloud свои —
готовые значения заранее подставить нельзя.

## Шаг 2. Создать и забутстрапить сервер

```bash
python3 deploy/timeweb/provision.py create \
  --os-id <ID_из_шага_1> \
  --preset-id <ID_из_шага_1> \
  --ssh-key-id <ID_из_шага_1> \
  --repo-url https://github.com/mihazav7/mihail.git \
  --branch claude/recruitment-training-platform-nbqdm6
```

Скрипт вызывает `POST /servers` Timeweb Cloud API и передаёт cloud-init,
который при первом старте сервера:

- ставит Docker и `docker-compose-plugin`;
- клонирует репозиторий (нужную ветку) в `/opt/recruitment-training-platform`;
- копирует `.env.example` в `.env` (с плейсхолдерами, без реальных секретов).

## Шаг 3. Заполнить секреты и запустить

```bash
ssh root@<IP_сервера>
cd /opt/recruitment-training-platform
nano .env   # заполнить пароли БД, MOODLE_HOST, HH_CLIENT_ID/SECRET и т.д.
docker compose up -d
```

После запуска Moodle будет доступен на `http://<IP_сервера>:8080` (или на
домене, если вы настроите reverse proxy/DNS отдельно — это уже за рамками
данного скрипта). Дальше:

1. Зайти в Moodle под админом (логин/пароль из `.env`).
2. Site administration → Plugins → Local plugins → hh.ru recruitment
   integration — заполнить Client ID/Secret, ID вакансий, курсы онбординга и
   адаптации.
3. Нажать «(пере)подключиться к hh.ru» и пройти OAuth-авторизацию.
4. Открыть «Recruitment pipeline» в навигации Moodle — кандидаты появятся
   после первого запуска синхронизации (по расписанию раз в 15 минут, либо
   вручную кнопкой «Синхронизировать сейчас»).

## Примечание про точность API

Скрипт использует задокументированные поля Timeweb Cloud API
(`name`, `os_id`, `preset_id`, `ssh_keys_ids`, `cloud_init`,
`availability_zone`, `project_id`) согласно `https://timeweb.cloud/api-docs`
и официальному Terraform-провайдеру. Перед продакшн-использованием сверьтесь
с актуальной документацией — тарифы и доступные `os_id`/`preset_id`
периодически меняются.
