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

Команда выведет список `os_id` (операционные системы), `preset_id`
(тарифы/конфигурации сервера) и `ssh_keys_ids` (id загруженных вами
SSH-ключей). ID у каждого аккаунта Timeweb Cloud в целом одинаковы для
os_id/preset_id (общий каталог), но список SSH-ключей — свой.

Проверено на реальном аккаунте (17.08.2026):

| os_id | ОС |
|---|---|
| 99 | Ubuntu 24.04 (рекомендуется) |
| 79 | Ubuntu 22.04 |
| 95 | Debian 12 |

| preset_id | Тариф | CPU/RAM/диск | Цена |
|---|---|---|---|
| 2453 | Cloud-50 (рекомендуется для Moodle+MariaDB в Docker) | 2 CPU / 4 ГБ / 50 ГБ NVMe | 1000 ₽/мес |
| 2451 | Cloud-40 (минимум, может не хватить RAM под связку) | 2 CPU / 2 ГБ / 40 ГБ NVMe | 800 ₽/мес |
| 2455 | Cloud-80 (с запасом) | 4 CPU / 8 ГБ / 80 ГБ NVMe | 1800 ₽/мес |

На момент проверки на аккаунте не было загружено ни одного SSH-ключа
(`ssh_keys_ids` пуст) — либо загрузите ключ в панели Timeweb Cloud
(Серверы → SSH-ключи) и возьмите его id из `list-options`, либо просто не
передавайте `--ssh-key-id`: Timeweb сгенерирует root-пароль и покажет его в
панели/пришлёт на почту.

## Шаг 2. Создать и забутстрапить сервер

```bash
python3 deploy/timeweb/provision.py create \
  --os-id 99 \
  --preset-id 2453 \
  --ssh-key-id <ID_из_шага_1_если_есть> \
  --repo-url https://github.com/mihazav7/mihail.git \
  --branch claude/recruitment-training-platform-nbqdm6
```

Это платное действие — тариф Cloud-50 стоит ~1000 ₽/мес (списывается с
баланса аккаунта Timeweb Cloud). Скрипт не запускается автоматически —
только когда вы явно его вызовете.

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
