# Todo — Fullstack (Laravel API + Nuxt SPA)

Тестовое fullstack-задание: менеджер задач с аутентификацией, ролями и полным CRUD.
Бэкенд — REST API на **Laravel 13 + Sanctum**, фронтенд — **Nuxt 4 SPA** на Vue 3 + TypeScript.

> Быстрый старт в одну команду: [`docker compose up`](#запуск-через-docker-рекомендуется) → открыть **http://localhost:3000**

---

## Содержание

- [Возможности](#возможности)
- [Скриншоты](#скриншоты)
- [Стек](#стек)
- [Структура репозитория](#структура-репозитория)
- [Запуск через Docker](#запуск-через-docker-рекомендуется)
- [Ручной запуск](#ручной-запуск)
- [Демо-аккаунты](#демо-аккаунты)
- [API](#api)
- [Аутентификация](#аутентификация)
- [Тесты](#тесты)
- [Переменные окружения](#переменные-окружения)
- [Архитектурные решения](#архитектурные-решения)

---

## Возможности

**Бэкенд**
- REST API для задач и авторизации (8 эндпоинтов)
- Sanctum Bearer-токены, единый JSON-формат ошибок (`401/403/404/422/500`)
- Form Request валидация, Eloquent-модели, миграции, фабрики и сидеры
- Политики доступа (`TaskPolicy`) — редактировать/удалять может только владелец или админ (защита от IDOR)
- Роли: **admin** видит все задачи, **user** — только свои
- Список с фильтрацией по статусу, поиском (title + description), сортировкой и пагинацией
- 43 feature-теста (199 ассертов)

**Фронтенд**
- Страница входа с валидацией и обработкой ошибок
- Route guard: неавторизованный редиректится на `/login`, `401` от API — автоматический выход
- Список задач: сортировка, фильтр по статусу, поиск с **debounce** и синхронизацией в **URL query**, пагинация
- Создание / редактирование / удаление в модалках **без перезагрузки** страницы
- Состояния загрузки (скелетоны), ошибок (с повтором), пустые состояния
- Тосты, тёмная/светлая тема, responsive-вёрстка

---

## Скриншоты

| Вход | Список задач |
|------|--------------|
| ![Login](docs/screenshots/login.png) | ![Tasks](docs/screenshots/tasks.png) |

| Создание задачи | Тёмная тема |
|-----------------|-------------|
| ![Create](docs/screenshots/create.png) | ![Dark](docs/screenshots/dark.png) |

---

## Стек

| Слой | Технологии |
|------|-----------|
| Backend | PHP 8.4, Laravel 13, Sanctum, Eloquent, SQLite, PHPUnit, Pint |
| Frontend | Nuxt 4, Vue 3 (Composition API), TypeScript, Pinia, @nuxt/ui 4, VueUse, Zod, ESLint |
| Инфра | Docker, Docker Compose |
| Документация | OpenAPI 3.1 (`docs/openapi.yaml`) |

---

## Структура репозитория

```
tronk/
├── backend/            # Laravel API
│   ├── app/
│   │   ├── Enums/                 # TaskStatus, UserRole
│   │   ├── Http/Controllers/Api/  # AuthController, TaskController
│   │   ├── Http/Requests/         # Form Request валидация
│   │   ├── Http/Resources/        # TaskResource, UserResource
│   │   ├── Http/Middleware/       # ForceJsonResponse
│   │   ├── Models/                # Task, User
│   │   └── Policies/              # TaskPolicy (IDOR-защита)
│   ├── bootstrap/app.php          # единый JSON error handler
│   ├── database/                  # миграции, фабрики, сидеры
│   ├── routes/api.php
│   └── tests/Feature/             # 43 теста
├── frontend/           # Nuxt SPA
│   └── app/
│       ├── components/            # TaskCard, TaskFilters, TaskFormModal, ...
│       ├── composables/useApi.ts  # $fetch + Bearer + 401-перехват
│       ├── middleware/            # auth, guest
│       ├── pages/                 # login, index
│       ├── plugins/auth.ts        # восстановление сессии
│       ├── stores/                # auth, tasks (Pinia)
│       └── types/                 # общие типы
├── docs/openapi.yaml   # спецификация API
└── docker-compose.yml
```

---

## Запуск через Docker (рекомендуется)

Требуется Docker с плагином Compose v2.

```bash
docker compose up --build
```

Что произойдёт:
- **backend** соберётся, создаст `.env`, сгенерирует `APP_KEY`, накатит миграции и сиды, поднимет API на `:8000`;
- **frontend** соберётся и стартует на `:3000` (ждёт готовности бэкенда по healthcheck).

Открыть **http://localhost:3000** и войти под [демо-аккаунтом](#демо-аккаунты).

Остановить: `Ctrl+C`, затем `docker compose down`.

---

## Ручной запуск

Нужны: **PHP 8.3+** (с `pdo_sqlite`), **Composer**, **Node.js 20+**, **npm**.

### 1. Backend

```bash
cd backend
cp .env.example .env
composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve            # http://localhost:8000
```

### 2. Frontend (в другом терминале)

```bash
cd frontend
cp .env.example .env         # NUXT_PUBLIC_API_BASE=http://localhost:8000/api
npm install
npm run dev                  # http://localhost:3000
```

Открыть **http://localhost:3000**.

> Если фронтенд занял другой порт (например `:3100`), добавьте его в `FRONTEND_URL`
> в `backend/.env` через запятую, иначе CORS заблокирует запросы:
> `FRONTEND_URL=http://localhost:3000,http://localhost:3100`

---

## Демо-аккаунты

Создаются сидером. Пароль у обоих — `password`.

| Роль | Email | Пароль | Доступ |
|------|-------|--------|--------|
| Администратор | `admin@example.com` | `password` | видит и редактирует **все** задачи |
| Пользователь | `user@example.com` | `password` | видит только **свои** задачи |

На странице входа поля предзаполнены, есть кнопки быстрого выбора аккаунта.

---

## API

Базовый URL: `http://localhost:8000/api`. Полная спецификация — [`docs/openapi.yaml`](docs/openapi.yaml) (OpenAPI 3.1).

| Метод | Путь | Доступ | Описание |
|-------|------|--------|----------|
| POST | `/auth/login` | публичный | Вход, возвращает `{ user, token }` |
| POST | `/auth/logout` | авторизован | Выход, отзыв текущего токена |
| GET | `/user` | авторизован | Текущий пользователь |
| GET | `/tasks` | авторизован | Список: `status`, `search`, `sort`, `direction`, `page`, `per_page` |
| POST | `/tasks` | авторизован | Создать задачу |
| GET | `/tasks/{id}` | владелец/админ | Одна задача |
| PUT/PATCH | `/tasks/{id}` | владелец/админ | Обновить задачу |
| DELETE | `/tasks/{id}` | владелец/админ | Удалить задачу |

**Модель задачи:** `id`, `user_id`, `title` (3–255), `description` (nullable), `due_date` (nullable),
`status` (`pending` | `in_progress` | `completed`), `created_at`, `updated_at`.

**Формат ошибок** (единый для всех кодов):

```json
{ "message": "Понятное сообщение", "errors": { "title": ["The title field is required."] } }
```

Поле `errors` присутствует только у ошибок валидации (`422`).

### Пример запроса

```bash
# Логин
TOKEN=$(curl -s -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"user@example.com","password":"password"}' | python3 -c "import sys,json;print(json.load(sys.stdin)['token'])")

# Список задач
curl -s http://localhost:8000/api/tasks -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

---

## Аутентификация

Используется **Laravel Sanctum с personal access tokens (Bearer)**.

**Почему Bearer, а не cookie-сессия:** SPA и API работают на разных origin (`:3000` и `:8000`).
Bearer-токен убирает возню с CSRF-cookie, `SameSite` и общими доменами, что делает
интеграцию SPA ↔ API проще и надёжнее.

**Поток:**
1. `POST /api/auth/login` проверяет пароль (`Hash::check`) и выдаёт токен через `createToken()`.
2. Фронтенд сохраняет токен в **cookie** (`useCookie`) — он переживает перезагрузку и доступен
   middleware для guard'а до рендера.
3. Каждый запрос уходит с заголовком `Authorization: Bearer <token>` (см. `composables/useApi.ts`).
4. Ответ `401` перехватывается глобально: токен очищается, пользователь редиректится на `/login`.
5. `POST /api/auth/logout` отзывает текущий токен на сервере.

На стороне API все защищённые маршруты закрыты middleware `auth:sanctum`, а `ForceJsonResponse`
гарантирует JSON-ответ `401` вместо редиректа на несуществующий web-роут.

---

## Тесты

```bash
cd backend
php artisan test
```

43 feature-теста (199 ассертов) покрывают: логин/логаут и инвалидацию токена, изоляцию задач
по пользователю, admin-override, пагинацию/фильтры/поиск/сортировку, валидацию, а также
`401/403/404` для защищённых операций. Тесты используют изолированную in-memory SQLite и
не затрагивают рабочую базу.

Линт и статическая проверка фронтенда:

```bash
cd frontend
npm run lint
npm run typecheck
```

---

## Переменные окружения

### backend/.env

| Переменная | По умолчанию | Назначение |
|-----------|--------------|-----------|
| `APP_KEY` | — | генерируется `php artisan key:generate` |
| `DB_CONNECTION` | `sqlite` | драйвер БД |
| `FRONTEND_URL` | `http://localhost:3000` | origin(ы) для CORS (через запятую) |

### frontend/.env

| Переменная | По умолчанию | Назначение |
|-----------|--------------|-----------|
| `NUXT_PUBLIC_API_BASE` | `http://localhost:8000/api` | адрес API из браузера |

---

## Архитектурные решения

- **SPA (`ssr: false`)** — ТЗ описывает продукт как SPA; отказ от SSR делает базовый URL API
  одинаковым во всех запросах и убирает сложности сетевого взаимодействия внутри контейнеров.
- **Enum'ы PHP** (`TaskStatus`, `UserRole`) вместо «магических строк» — типобезопасность на бэкенде.
- **`user_id` вне mass-assignment** — владелец задачи задаётся только через связь текущего
  пользователя, его нельзя подменить через тело запроса.
- **Единый error handler** в `bootstrap/app.php` — один формат ответа для всех ошибок API.
- **Строгий TypeScript** на фронтенде (без `any`), общие типы в `app/types`.
