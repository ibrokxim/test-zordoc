# Image API — Laravel

## Установка

```bash
composer require laravel/sanctum intervention/image/v2-dev
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
php artisan migrate
```

## Настройка

В `config/app.php` добавь провайдер Intervention:
```php
Intervention\Image\ImageServiceProvider::class,
```

В `config/app.php` → `aliases`:
```php
'Image' => Intervention\Image\Facades\Image::class,
```

В `app/Http/Kernel.php` в группу `api` уже должен быть `EnsureFrontendRequestsAreStateful` от Sanctum, либо просто используй Bearer-токены.


## API

### Авторизация

| Метод | URL | Описание |
|-------|-----|----------|
| POST | `/api/register` | Регистрация |
| POST | `/api/login` | Вход |
| POST | `/api/logout` | Выход (требует токен) |

### Изображения (все требуют `Authorization: Bearer {token}`)

| Метод | URL | Описание |
|-------|-----|----------|
| POST | `/api/images` | Загрузить изображение (поле `image`) |
| GET | `/api/images` | Список своих изображений |
| GET | `/api/images/{id}` | Получить файл |
| DELETE | `/api/images/{id}` | Удалить |

### Примеры

Base URL для Postman:

```text
http://localhost
```

После `register` или `login` скопируй значение `token` и используй его в защищённых запросах как Bearer Token.

#### Register

```http
POST {{base_url}}/api/register
Accept: application/json
Content-Type: application/json
```

Body → raw → JSON:

```json
{
  "name": "John",
  "email": "john@example.com",
  "password": "secret123",
  "password_confirmation": "secret123"
}
```

#### Login

```http
POST {{base_url}}/api/login
Accept: application/json
Content-Type: application/json
```

Body → raw → JSON:

```json
{
  "email": "john@example.com",
  "password": "secret123"
}
```

#### Logout

```http
POST {{base_url}}/api/logout
Accept: application/json
Authorization: Bearer {{token}}
```

Body: none.

#### Upload Image

```http
POST {{base_url}}/api/images
Accept: application/json
Authorization: Bearer {{token}}
```

Body → form-data:

| Key | Type | Value |
|-----|------|-------|
| image | File | выбери `jpg` или `png` файл |

#### Images List

```http
GET {{base_url}}/api/images
Accept: application/json
Authorization: Bearer {{token}}
```

Body: none.

#### Get Image File

```http
GET {{base_url}}/api/images/1
Authorization: Bearer {{token}}
```

Body: none.

#### Delete Image

```http
DELETE {{base_url}}/api/images/1
Accept: application/json
Authorization: Bearer {{token}}
```

Body: none.

---


### Дедупликация
- SHA-256 хэш считается от оригинального файла до сжатия
- Физически один файл хранится один раз (по хэшу)
- В БД уникальный индекс `(user_id, hash)` — пользователь не может дважды загрузить одинаковое изображение
- Разные пользователи могут загрузить один файл — физически он всё равно один
- При удалении физический файл удаляется только если на него нет других ссылок

### Сжатие
- Конвертация в **WebP** (качество 85) через Intervention Image
- WebP даёт ~30% экономию относительно JPEG и ~70% относительно PNG без заметной потери качества


