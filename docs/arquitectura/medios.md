# Arquitectura: medios y Cloudinary

Referencia del almacenamiento de imágenes y archivos en Fluxa. Si cambia una carpeta, una
transformación o el flujo de limpieza, este documento debe cambiar en el mismo commit.

Última revisión: noviembre de 2026.

---

## 1. Decisión base

Cloudinary es el **único** almacenamiento de medios de usuario. No se guardan imágenes en
`storage/` ni en `public/`.

Consecuencias:

- la base de datos guarda la URL (`secure_url`) y el `public_id`;
- el borrado debe hacerse en dos lugares: base y Cloudinary;
- el entorno local necesita credenciales válidas para probar uploads.

---

## 2. Carpetas

| Carpeta | Contenido | `public_id` |
|---|---|---|
| `fluxa/avatares` | Fotos de perfil | `user_{id}` (fijo, `overwrite`) |
| `fluxa/projects` | Imágenes y videos de proyectos | Generado |
| `fluxa/credentials` | Imágenes de certificaciones | Generado |
| `fluxa/messages/images` | Imágenes del chat | Generado |
| `fluxa/messages/files` | Archivos del chat | Generado |
| `fluxa/messages/gifs` | GIFs de GIPHY rehospedados | Generado |
| `fluxa/suggestions` | Imágenes de sugerencias | Fijo por sugerencia |

Los avatares usan un `public_id` predecible para poder sobrescribir sin acumular huérfanos.

---

## 3. Servicio

`app/Services/CloudinaryService.php` centraliza todo el acceso al SDK.

| Método | Uso | Transformación |
|---|---|---|
| `upload()` | Genérico | Según `$options` |
| `uploadAvatar()` | Avatar | 400×400, `crop: fill`, `gravity: face`, `quality: auto`, `f_auto` |
| `uploadProjectMedia()` | Proyecto | `resource_type` según MIME; moderación si es imagen |
| `uploadCredentialImage()` | Certificación | Imagen 1600 px de ancho máximo, `crop: limit`, moderación |
| `uploadSuggestionImage()` | Sugerencia | Imagen con moderación |
| `uploadFromUrl()` | GIF de GIPHY | Imagen desde URL |
| `uploadMessageMedia()` | Chat | Imagen: 800 px de ancho, `crop: limit`; archivo: `raw` |

Todas las subidas registran `public_id`, carpeta, formato y bytes en el log.

---

## 4. Transformaciones

### 4.1 Avatar

```php
'width' => 400,
'height' => 400,
'crop' => 'fill',
'gravity' => 'face',
'quality' => 'auto',
'fetch_format' => 'auto',
```

`gravity: face` centra el recorte en el rostro. `f_auto` sirve WebP/AVIF cuando el navegador lo
soporta.

### 4.2 Imagen de chat

```php
'width' => 800,
'crop' => 'limit',
'quality' => 'auto:best',
'fetch_format' => 'auto',
```

`crop: limit` reduce solo si la imagen es más grande; nunca amplía.

### 4.3 Imagen de certificación

```php
'width' => 1600,
'crop' => 'limit',
'quality' => 'auto:best',
'fetch_format' => 'auto',
```

Mantiene legible el texto del diploma sin ampliar imágenes pequeñas. La imagen hereda la
visibilidad de la certificación (`privacy`).

### 4.4 Portada de proyecto (al renderizar)

`Project::getCoverUrlAttribute()` construye la URL:

```php
return "https://res.cloudinary.com/{$cloud}/image/upload/c_fill,g_auto,q_auto:good,f_auto,w_1200,h:630/{$media->public_id}";
```

Ese `1200×630` es el tamaño de Open Graph: la imagen sirve para la tarjeta social sin subir una
segunda versión.

---

## 5. Moderación

`config/cloudinary.php`:

```php
'moderation' => env('CLOUDINARY_MODERATION'),
```

Si el add-on está configurado, se aplica a:

- avatares;
- imágenes de proyectos;
- imágenes de certificaciones;
- imágenes de sugerencias.

Si Cloudinary devuelve `rejected` o `aborted`:

1. se borra el recurso recién subido;
2. se registra un `warning`;
3. se lanza `ContentModerationException`.

Los archivos del chat (`raw`) no pasan por moderación de imagen.

---

## 6. Avatar asíncrono

`app/Jobs/UploadAvatarJob.php`:

```php
$result = $cloudinary->uploadApi()->upload($this->tempPath, [
    'folder' => 'fluxa/avatares',
    'public_id' => 'user_'.$this->userId,
    'overwrite' => true,
    'transformation' => [[
        'width' => 400,
        'height' => 400,
        'crop' => 'fill',
        'gravity' => 'face',
        'quality' => 'auto',
        'fetch_format' => 'auto',
    ]],
]);

$user->profile()->updateOrCreate(
    ['user_id' => $this->userId],
    ['avatar' => $result['secure_url']]
);

Cache::forget('cv_avatar_'.$this->userId);
```

Por qué en cola:

- el upload puede tardar;
- el request de perfil no debe esperar a Cloudinary;
- `overwrite` evita acumular versiones del mismo avatar.

La invalidación de `cv_avatar_{id}` es obligatoria: el CV cachea el avatar en base64.

---

## 7. Borrado

### 7.1 Borrado explícito

Al eliminar un proyecto o un medio, `ProjectService` borra primero en Cloudinary y luego en la
base:

```php
$resourceType = $media->type === 'video' ? 'video' : 'image';
$this->cloudinaryService->delete($media->public_id, $resourceType);
$media->delete();
```

El orden importa: si se borra la fila primero y falla Cloudinary, se pierde la referencia y el
archivo queda huérfano para siempre.

### 7.2 Limpieza de huérfanos

```bash
php artisan cloudinary:clean-orphans --dry-run
php artisan cloudinary:clean-orphans
```

Recorre:

- `fluxa/avatares` y compara con `profiles.avatar`;
- `fluxa/projects` y compara con `project_media.public_id`;
- `fluxa/credentials` y compara con `credentials.image_public_id`;
- `fluxa/messages` y compara con `messages.public_id`;
- `fluxa/suggestions` y compara con `suggestions.image`.

Programado semanalmente:

```php
$schedule->command('cloudinary:clean-orphans')->weeklyOn(0, '03:00');
```

El `--dry-run` es obligatorio en la primera ejecución de cualquier entorno.

---

## 8. PDF y Browsershot

Browsershot renderiza HTML en un navegador headless. Ese navegador **no resuelve URLs
externas** de forma fiable.

Regla: toda imagen que vaya al PDF debe ser `base64`.

`app/Services/Cv/CvDataService.php`:

```php
$avatarBase64 = Cache::remember('cv_avatar_'.$user->id, 3600, fn () => $this->urlToBase64($profile->avatar));
```

Y convierte a `data:{mime};base64,{contenido}`.

Si se cambia el avatar, el job y el controlador invalidan esa clave.

---

## 9. Variables de entorno

```env
CLOUDINARY_URL=cloudinary://key:secret@cloud
CLOUDINARY_CLOUD_NAME=
CLOUDINARY_KEY=
CLOUDINARY_SECRET=
CLOUDINARY_MODERATION=
```

`CLOUDINARY_URL` es la que usa el SDK; las demás existen para construir URLs o configurar
moderación.

---

## 10. Reglas

- Nunca guardar un archivo de usuario en disco local.
- Guardar siempre `public_id`, no solo la URL.
- Borrar en Cloudinary antes de borrar la fila.
- Invalidar `cv_avatar_{id}` al cambiar avatar.
- Pasar `f_auto` y `q_auto` en imágenes públicas.
- No usar URLs externas en HTML de PDF.
- Documentar cualquier carpeta nueva en la tabla de la sección 2.

---

## 11. Errores conocidos

| Síntoma | Causa probable |
|---|---|
| Avatar viejo en el CV | No se invalidó `cv_avatar_{id}` |
| Imagen rota tras borrar | Se borró la fila y no el recurso |
| PDF sin imágenes | URL externa en vez de base64 |
| Upload lento en el perfil | El job no está en cola |
| Huérfanos crecientes | `cloudinary:clean-orphans` no corre |
| Moderación no aplica | `CLOUDINARY_MODERATION` vacío o add-on inactivo |
