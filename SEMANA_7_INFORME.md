# Semana 7 — Administración de Usuarios + Roles (RBAC)

**Proyecto:** Gestor ADSO (Laravel 12 + Laravel Breeze, stack Blade)
**Objetivo:** el administrador crea usuarios y asigna roles (admin / instructor / aprendiz); cada usuario cambia su propia contraseña desde el perfil de Breeze.

---

## 0. Resumen del alcance implementado

| Requisito | Dónde quedó implementado | Estado |
|---|---|---|
| 2. Campo `role` + helpers `isAdmin`, `isInstructor`, `isAprendiz` | `database/migrations/2026_12_01_000001_add_role_to_users_table.php`, `app/Models/User.php` | Cumplido |
| 3. Gate `manage-users` + rutas `admin.*` protegidas | `app/Providers/AuthServiceProvider.php`, `routes/web.php` | Cumplido |
| 4. CRUD administrativo de usuarios | `app/Http/Controllers/Admin/UserController.php`, `resources/views/admin/users/*` | Cumplido |
| 5. Bloqueo de auto-eliminación | `UserController::destroy()` | Cumplido |
| 6. Seeder de administrador inicial | `database/seeders/InitialAdminSeeder.php`, `DatabaseSeeder.php` | Cumplido |
| 7. Navegación condicionada por rol | `resources/views/layouts/navigation.blade.php`, `app/Policies/AprendizPolicy.php` | Cumplido |
| 8. Cambio de contraseña propio con Breeze | Rutas `password.update` y vista `profile/partials/update-password-form.blade.php` | Verificado |
| 9. Pruebas manuales por rol documentadas | Este documento (sección 9) | Cumplido |

Laravel Breeze no estaba instalado en el proyecto; se instaló el stack **Blade** como base de autenticación (login, registro, perfil y cambio de contraseña), que es el requisito previo del taller.

---

## 1. Puesta en marcha del proyecto

```bash
composer install
npm install
cp .env.example .env          # en Windows: copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve             # terminal 1  -> http://127.0.0.1:8000
npm run dev                   # terminal 2  (modo desarrollo con Vite)
```

Si los cambios no se reflejan:

```bash
php artisan optimize:clear
php artisan route:clear
php artisan view:clear
composer dump-autoload
```

> **Credenciales del administrador:** están definidas en `database/seeders/InitialAdminSeeder.php`. En esta entrega no se muestran contraseñas; consúltalas en ese archivo.

---

## 2. Campo `role` y métodos helper en el modelo `User`

### 2.1 Migración

Archivo `database/migrations/2026_12_01_000001_add_role_to_users_table.php`:

```php
public function up(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->string('role', 20)
            ->default('aprendiz')
            ->comment('admin|instructor|aprendiz')
            ->after('email');
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        if (Schema::hasColumn('users', 'role')) {
            $table->dropColumn('role');
        }
    });
}
```

**Explicación.** El campo es un `VARCHAR(20)` con valor por defecto `aprendiz`, es decir, **el rol más restrictivo**. Cualquier cuenta nueva (por el formulario de registro de Breeze o por creación directa en base de datos) nace como aprendiz y necesita que un administrador le asigne un rol mayor. El `down()` comprueba primero si la columna existe antes de borrarla, de modo que revertir la migración dos veces no rompe.

### 2.2 Modelo `User`

Archivo `app/Models/User.php`:

```php
public const ROLES = ['admin', 'instructor', 'aprendiz'];

protected $fillable = [
    'name',
    'email',
    'role',
    'password',
];

public function isAdmin(): bool
{
    return $this->role === 'admin';
}

public function isInstructor(): bool
{
    return $this->role === 'instructor';
}

public function isAprendiz(): bool
{
    return $this->role === 'aprendiz';
}
```

**Explicación.** `role` se agregó a `$fillable` porque el controlador administrativo lo asigna en `User::create(...)`. Los tres helpers concentran la comparación de cadenas en un solo lugar: así el resto del código escribe `$user->isAdmin()` en lugar de `$user->role === 'admin'`, y si mañana cambia el nombre de un rol solo se corrige dentro del modelo. La constante `ROLES` evita repetir el arreglo de roles válidos en el controlador, en las validaciones y en los `<select>` de las vistas.

---

## 3. Gate `manage-users` y rutas de administración

### 3.1 Definición del Gate

En Laravel 12 el esqueleto no incluye `AuthServiceProvider`, así que se creó uno y se registró en `bootstrap/providers.php`.

Archivo `app/Providers/AuthServiceProvider.php`:

```php
public function boot(): void
{
    Gate::policy(Aprendiz::class, AprendizPolicy::class);

    Gate::define('manage-users', fn (User $user) => $user->isAdmin());
}
```

Archivo `bootstrap/providers.php`:

```php
return [
    AppServiceProvider::class,
    AuthServiceProvider::class,
];
```

**Explicación.** El Gate `manage-users` es la única regla que decide quién administra usuarios: devuelve verdadero solo si `isAdmin()` es verdadero. Aquí mismo se registra la `AprendizPolicy`, que es la que resuelve los permisos granulares sobre aprendices (requisito 7). Al vivir en un Gate, la misma regla sirve para tres cosas distintas: el middleware de rutas, la directiva `@can` de Blade y las comprobaciones en PHP.

### 3.2 Rutas

Archivo `routes/web.php`:

```php
Route::redirect('/', '/dashboard');

Route::get('/dashboard', fn () => redirect()->route('aprendices.index'))
    ->middleware(['auth'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::resource('aprendices', AprendizController::class)
        ->parameters(['aprendices' => 'aprendiz'])
        ->except(['show']);

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'can:manage-users'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('users', UserController::class)
            ->parameters(['users' => 'user'])
            ->except(['show']);
    });

require __DIR__.'/auth.php';
```

**Explicación.** La raíz redirige al dashboard y el dashboard redirige al índice de aprendices, que es la pantalla de trabajo del sistema. Todo el módulo de aprendices exige sesión (`auth`). El grupo administrativo acumula dos protecciones: `auth` (sin sesión no se entra) y `can:manage-users` (con sesión pero sin rol admin, Laravel responde **403**). El prefijo `admin` y el `name('admin.')` producen rutas como `admin.users.index` y URLs como `/admin/users`, tal como pide el taller.

Rutas generadas (`php artisan route:list`):

```
GET|HEAD  admin/users ............ admin.users.index › Admin\UserController@index
POST      admin/users ............ admin.users.store › Admin\UserController@store
GET|HEAD  admin/users/create ..... admin.users.create › Admin\UserController@create
PUT|PATCH admin/users/{user} ..... admin.users.update › Admin\UserController@update
DELETE    admin/users/{user} ..... admin.users.destroy › Admin\UserController@destroy
GET|HEAD  admin/users/{user}/edit  admin.users.edit › Admin\UserController@edit
```

---

## 4. CRUD administrativo de usuarios

Archivo `app/Http/Controllers/Admin/UserController.php`.

### 4.1 Listado, búsqueda por nombre o correo, filtro por rol y paginación

```php
public function index(Request $request)
{
    $q = trim((string) $request->get('q', ''));
    $role = (string) $request->get('role', '');

    $users = User::query()
        ->when($q !== '', fn ($sql) => $sql->where(fn ($where) => $where
            ->where('name', 'like', "%{$q}%")
            ->orWhere('email', 'like', "%{$q}%")
        ))
        ->when(in_array($role, User::ROLES, true), fn ($sql) => $sql->where('role', $role))
        ->orderBy('name')
        ->paginate(15)
        ->appends($request->all());

    return view('admin.users.index', compact('users', 'q', 'role'));
}
```

**Explicación.** Se usan dos `when()` encadenados para que cada filtro sea independiente: si no hay texto de búsqueda no se agrega el `WHERE`, y si el rol recibido no es uno de los tres valores válidos se ignora (esto evita que un parámetro manipulado en la URL filtre por basura). La búsqueda va dentro de un `where(fn ...)` agrupado para que el `orWhere` del correo no se escape del resto de condiciones. `paginate(15)` más `appends($request->all())` mantiene `q` y `role` en los enlaces de página, así el usuario no pierde el filtro al navegar.

### 4.2 Creación (con contraseña temporal automática)

```php
public function store(Request $request)
{
    $data = $request->validate([
        'name' => ['required', 'string', 'max:120'],
        'email' => ['required', 'email', 'max:150', 'unique:users,email'],
        'role' => ['required', Rule::in(User::ROLES)],
        'password' => ['nullable', 'string', 'min:8'],
    ]);

    $password = $data['password'] ?? Str::password(12);

    $user = User::create([
        'name' => $data['name'],
        'email' => $data['email'],
        'role' => $data['role'],
        'password' => Hash::make($password),
    ]);

    return redirect()
        ->route('admin.users.index')
        ->with('ok', "Usuario creado: {$user->email}. ".(
            isset($data['password']) ? '' : "Contraseña temporal: {$password}"
        ));
}
```

**Explicación.** El campo `password` es opcional: si el administrador lo deja vacío, `Str::password(12)` genera una contraseña aleatoria segura y el mensaje de éxito la muestra **una sola vez** para que el administrador la entregue al usuario. La validación `Rule::in(User::ROLES)` impide inventar roles desde fuera del formulario, y `Hash::make()` garantiza que la contraseña nunca se guarde en texto plano.

### 4.3 Edición y asignación de rol

```php
public function update(Request $request, User $user)
{
    $data = $request->validate([
        'name' => ['required', 'string', 'max:120'],
        'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
        'role' => ['required', Rule::in(User::ROLES)],
        'password' => ['nullable', 'string', 'min:8'],
    ]);

    $user->name = $data['name'];
    $user->email = $data['email'];
    $user->role = $data['role'];

    if (! empty($data['password'])) {
        $user->password = Hash::make($data['password']);
    }

    $user->save();

    return redirect()
        ->route('admin.users.index')
        ->with('ok', 'Usuario actualizado correctamente.');
}
```

**Explicación.** `Rule::unique(...)->ignore($user->id)` permite guardar el mismo correo que ya tenía el usuario sin chocar con la restricción `unique`, pero sigue rechazando correos de otras cuentas. La asignación de rol ocurre aquí: el `select` del formulario envía `role` y se escribe directo en el modelo. La contraseña solo se reemplaza si el campo viene con valor, así editar el nombre o el rol no obliga a cambiar la contraseña.

Vista del listado administrativo (menú **Usuarios** visible solo para el administrador):

![Listado de usuarios con búsqueda, filtro por rol, paginación y acciones](docs/capturas/03-admin-usuarios.png)

**Explicación de la captura.** Es `/admin/users` con sesión de administrador. Arriba están los filtros (`Buscar` por nombre o correo y `Rol` con las opciones Todos / Admin / Instructor / Aprendiz), el botón `+ NUEVO USUARIO`, la tabla con Nombre, Email, Rol y Acciones, y la paginación al pie. En la fila del propio administrador aparece la marca `(tú)` y **no** aparece el botón Eliminar, que es la protección visual del requisito 5. En el menú superior se ven `Aprendices` y `Usuarios`.

Formulario de creación:

![Formulario de creación de usuario con selección de rol y contraseña opcional](docs/capturas/04-admin-crear-usuario.png)

**Explicación de la captura.** Incluye Nombre, Email, un `select` de Rol con los tres valores permitidos y el campo `Contraseña (opcional)` con la nota de que, si se deja vacía, el sistema genera una temporal de 12 caracteres. Los errores de validación se muestran debajo de cada campo mediante el componente `x-input-error` de Breeze.

---

## 5. Restricción: el administrador no puede eliminarse a sí mismo

```php
public function destroy(User $user)
{
    if (auth()->id() === $user->id) {
        return back()->with('error', 'No puedes eliminar tu propio usuario.');
    }

    $user->delete();

    return redirect()
        ->route('admin.users.index')
        ->with('ok', 'Usuario eliminado correctamente.');
}
```

**Explicación.** La comprobación se hace en el servidor comparando el id de la sesión con el id del usuario de la ruta; no basta con ocultar el botón en la vista, porque alguien podría enviar la petición `DELETE` a mano. Si coinciden, la acción se cancela y **la respuesta del sistema es**: redirección de vuelta al listado (`back()`) con un mensaje de error en sesión, sin borrar nada.

**Respuesta ante el intento (verificada con petición `DELETE /admin/users/1` desde la sesión del propio administrador):**

| Aspecto | Resultado |
|---|---|
| Código HTTP | `302` (redirección a `/admin/users`) |
| Mensaje mostrado | `No puedes eliminar tu propio usuario.` |
| Estado del usuario | El registro sigue existiendo en la tabla `users` |
| Resto de usuarios | El botón Eliminar sigue disponible para las demás filas |

![Mensaje de error al intentar eliminar el propio usuario](docs/capturas/10-admin-autoeliminacion.png)

**Explicación de la captura.** El recuadro rojo con el texto `No puedes eliminar tu propio usuario.` aparece justo debajo del menú de navegación y encima del listado, que permanece intacto: la fila del administrador (`Admin SENA (tú)`) sigue en la tabla. Es la evidencia de que el sistema rechaza la operación y la comunica al usuario.

---

## 6. Seeder del administrador inicial

Archivo `database/seeders/InitialAdminSeeder.php`:

```php
public function run(): void
{
    User::firstOrCreate(
        ['email' => 'admin@sena.edu.co'],
        [
            'name' => 'Admin SENA',
            'role' => 'admin',
            'password' => Hash::make('********'), // valor real en database/seeders/InitialAdminSeeder.php
        ]
    );
}
```

Archivo `database/seeders/DatabaseSeeder.php`:

```php
public function run(): void
{
    $this->call([
        InitialAdminSeeder::class,
        AprendizSeeder::class,
    ]);
}
```

**Explicación.** `firstOrCreate()` busca por correo y solo crea la cuenta si no existe, así que ejecutar el seeder varias veces no duplica al administrador ni reinicia su contraseña. La contraseña se guarda con `Hash::make()`. El valor está censurado en este documento a propósito (la entrega no muestra contraseñas): el valor real es el que aparece en el archivo del seeder.

Comandos ejecutados y su verificación:

```bash
php artisan migrate                       # agrega la columna role
php artisan db:seed --class=InitialAdminSeeder
php artisan optimize:clear                # limpia cachés de configuración, rutas y vistas
```

Verificación en base de datos (sin mostrar contraseñas):

```
array:1 [
  0 => array:4 [
    "id" => 1
    "name" => "Admin SENA"
    "email" => "admin@sena.edu.co"
    "role" => "admin"
  ]
]
```

**Acceso al menú Usuarios:** al iniciar sesión con la cuenta administradora, el menú superior muestra el enlace `Usuarios`.

![Menú con Aprendices y Usuarios para el administrador](docs/capturas/02-admin-aprendices.png)

**Explicación de la captura.** Sesión de administrador sobre `/aprendices`: en la barra superior aparecen los dos enlaces (`Aprendices` y `Usuarios`), el botón `+ NUEVO APRENDIZ` y, en la columna Acciones de cada fila, `Editar` y `Eliminar`. Es el punto de partida del recorrido de pruebas.

---

## 7. Navegación condicionada y bloqueo de acceso directo

### 7.1 Menú condicionado con `@can`

Archivo `resources/views/layouts/navigation.blade.php` (menú de escritorio; existe un bloque equivalente en el menú móvil):

```blade
<div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
    <x-nav-link :href="route('aprendices.index')" :active="request()->routeIs('aprendices.*')">
        {{ __('Aprendices') }}
    </x-nav-link>

    @can('manage-users')
        <x-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
            {{ __('Usuarios') }}
        </x-nav-link>
    @endcan
</div>
```

**Explicación.** `@can('manage-users')` consulta el Gate definido en el requisito 3: si el usuario de la sesión no es administrador, el enlace **no se renderiza** (no queda oculto con CSS, simplemente no llega al HTML). `:active` resalta el enlace cuando la ruta actual empieza por `admin.users`. El enlace a Aprendices queda disponible para todos los roles porque los tres pueden al menos consultar el listado.

### 7.2 Policy de aprendices: permisos granulares por rol

Archivo `app/Policies/AprendizPolicy.php`:

```php
public function before(User $user, string $ability): ?bool
{
    return $user->isAdmin() ? true : null;
}

public function viewAny(User $user): bool
{
    return in_array($user->role, User::ROLES, true);
}

public function create(User $user): bool
{
    return in_array($user->role, ['admin', 'instructor'], true);
}

public function update(User $user, Aprendiz $aprendiz): bool
{
    return in_array($user->role, ['admin', 'instructor'], true);
}

public function delete(User $user, Aprendiz $aprendiz): bool
{
    return $user->isAdmin();
}
```

Y en `app/Http/Controllers/AprendizController.php` cada acción lo verifica antes de ejecutarse:

```php
public function create()
{
    $this->authorize('create', Aprendiz::class);
    ...
}

public function destroy(Aprendiz $aprendiz)
{
    $this->authorize('delete', $aprendiz);
    ...
}
```

**Explicación.** `before()` es un atajo: si el usuario es administrador devuelve `true` y el resto de métodos no se evalúan; si no lo es, devuelve `null` y Laravel sigue con el método concreto. Con eso, los tres roles pueden listar, instructor y admin pueden crear y editar, y solo el admin puede eliminar. La vista refuerza lo mismo con directivas `@can` (`@can('create', App\Models\Aprendiz::class)`, `@can('update', $aprendiz)`, `@can('delete', $aprendiz)`), así los botones aparecen solo cuando la acción está permitida.

### 7.3 Prueba de acceso directo a las rutas `admin.*`

Se inició sesión con cada rol y se solicitó `/admin/users` escribiendo la URL directamente, sin pasar por el menú:

| Rol | `GET /admin/users` | Respuesta del sistema |
|---|---|---|
| Invitado (sin sesión) | `302` | Redirige a `/login` |
| Administrador | `200` | Muestra el listado de usuarios |
| Instructor | `403` | Página **403 — This action is unauthorized** |
| Aprendiz | `403` | Página **403 — This action is unauthorized** |

Bloqueo del instructor:

![Error 403 al intentar entrar a /admin/users con rol instructor](docs/capturas/07-instructor-bloqueo-admin.png)

**Explicación de la captura.** El instructor escribió `http://127.0.0.1:8000/admin/users` en el navegador y el middleware `can:manage-users` cortó la petición antes de llegar al controlador: en pantalla solo aparece `403 THIS ACTION IS UNAUTHORIZED`. No se filtró ningún nombre ni correo de usuario.

Bloqueo del aprendiz:

![Error 403 al intentar entrar a /admin/users con rol aprendiz](docs/capturas/09-aprendiz-bloqueo-admin.png)

**Explicación de la captura.** Misma prueba con la cuenta de aprendiz: la respuesta es idéntica (`403`), lo que confirma que la protección depende del Gate y no del rol concreto que se haya probado.

Listado de aprendices visto por el instructor:

![Listado de aprendices con botones de crear y editar, sin eliminar](docs/capturas/06-instructor-aprendices.png)

**Explicación de la captura.** El instructor **no** ve el enlace `Usuarios` en el menú, pero sí ve `+ NUEVO APRENDIZ` y el enlace `Editar` de cada fila. En la columna Acciones **no hay ningún botón Eliminar**, coherente con la Policy (`delete` devuelve `false` para instructor); si intentara forzar la petición, el servidor respondería `403` (verificado).

Listado de aprendices visto por el aprendiz:

![Listado de aprendices en modo solo lectura para el aprendiz](docs/capturas/08-aprendiz-aprendices.png)

**Explicación de la captura.** El aprendiz no ve `Usuarios` en el menú, no ve `+ NUEVO APRENDIZ` y la columna Acciones queda vacía: su acceso es de solo lectura. Al solicitar `/aprendices/create` el servidor responde `403` (verificado), así que la restricción no depende solo de la interfaz.

---

## 8. Cambio de contraseña propio desde el perfil de Breeze

Breeze ya incluye la ruta `PUT /password` (`password.update`) y el formulario `resources/views/profile/partials/update-password-form.blade.php`, que se apoya en las reglas de `PasswordController`:

```php
$validated = $request->validateWithBag('updatePassword', [
    'current_password' => ['required', 'current_password'],
    'password' => ['required', Password::defaults(), 'confirmed'],
]);
```

**Explicación.** Las tres condiciones del taller están cubiertas por esas reglas: `current_password` exige la contraseña actual real, `Password::defaults()` aplica la regla mínima por defecto de Laravel (8 caracteres) y `confirmed` obliga a que `password_confirmation` coincida. El guardado vuelve a aplicar el hash bcrypt con `Hash::make()`; el administrador no interviene.

Formulario de perfil:

![Formulario de cambio de contraseña en el perfil de Breeze](docs/capturas/05-perfil-cambio-contrasena.png)

**Explicación de la captura.** Es `/profile` con sesión de administrador. En la tarjeta **Update Password** están los tres campos (contraseña actual, nueva y confirmación). El mismo formulario está disponible para instructor y aprendiz, porque la ruta solo exige `auth`, no un rol determinado.

Pruebas realizadas y respuesta exacta del sistema:

| Caso | Resultado |
|---|---|
| Contraseña actual incorrecta | Se queda en `/profile` y muestra `The password is incorrect.` |
| Nueva contraseña de 6 caracteres | Muestra `The password field must be at least 8 characters.` |
| Confirmación distinta | Muestra `The password field confirmation does not match.` |
| Datos válidos | Redirección a `/profile`; el inicio de sesión con la **nueva** contraseña funciona y la anterior deja de servir |

---

## 9. Pruebas manuales por rol

| Criterio | Administrador | Instructor | Aprendiz |
|---|---|---|---|
| Menú `Usuarios` visible | Sí | No | No |
| `GET /admin/users` directo | 200 | 403 | 403 |
| Crear / editar / eliminar usuarios | Sí (las tres) | No | No |
| Asignar cualquier rol | Sí (admin, instructor, aprendiz) | No | No |
| Listar aprendices | Sí | Sí | Sí |
| Botón `+ Nuevo aprendiz` | Sí | Sí | No |
| Botón `Editar` en aprendices | Sí | Sí | No |
| Botón `Eliminar` en aprendices | Sí | No | No |
| Eliminarse a sí mismo | Bloqueado con mensaje | — | — |
| Cambiar su propia contraseña | Sí | Sí | Sí |

**Explicación de la tabla.** Cada celda se comprobó de dos formas: mirando la interfaz (qué botones aparecen) y solicitando la ruta directamente (qué código HTTP responde). Las dos capas coinciden, que es justo lo que pide el taller: ocultar un botón es comodidad de interfaz, el bloqueo real lo hace el servidor con el Gate y la Policy.

Resumen de evidencias recogidas durante las pruebas:

- Crear usuario con rol `instructor` y `aprendiz` desde el formulario administrativo → `302` al listado y el usuario aparece en la tabla.
- Actualizar un usuario de `aprendiz` a `instructor` → el registro cambia de rol y `isInstructor()` devuelve verdadero.
- Buscar `instructor` en el campo `q` → solo aparece `instructor@sena.edu.co`.
- Filtrar por `role=aprendiz` → solo aparecen las cuentas con ese rol.
- Con 23 usuarios se generan dos páginas y los enlaces conservan el filtro (`role=aprendiz&page=1`).
- Eliminar otro usuario desde la fila → el registro desaparece de la tabla y de la base de datos.
- `DELETE /admin/users/{id}` con la sesión del propio usuario → mensaje de error y el registro permanece.
- `DELETE /aprendices/{id}` con sesión de instructor → `403` y el aprendiz sigue existiendo.

### Pruebas automatizadas

Además de las pruebas manuales se agregaron pruebas de regresión en `tests/Feature/AdminUserManagementTest.php` (acceso por rol, creación con rol, bloqueo de auto-eliminación, instructor sin permiso de borrado, aprendiz en solo lectura):

```bash
php artisan test
# Tests: 33 passed (80 assertions)
```

---

## 10. Qué hace y qué no hace el sistema

**Hace**

- Autenticación completa con Breeze: registro, login, recuperación de contraseña, verificación de correo y perfil.
- Roles `admin`, `instructor` y `aprendiz` persistidos en `users.role`, con helpers en el modelo.
- Gate `manage-users` y rutas `/admin/users` con prefijo y nombre `admin.*`, protegidas por `auth` + `can:manage-users`.
- CRUD administrativo de usuarios con listado, búsqueda por nombre o correo, filtro por rol, paginación de 15, creación, edición, asignación de rol y eliminación.
- Contraseña temporal automática cuando el administrador no define una.
- Bloqueo de auto-eliminación con mensaje explícito.
- Navegación condicionada: el enlace `Usuarios` solo existe en el HTML del administrador.
- Permisos granulares sobre aprendices según el rol, en el servidor (Policy) y en la interfaz (`@can`).
- Cambio de contraseña propio con contraseña actual, mínimo 8 caracteres y confirmación.

**No hace (fuera del alcance del taller)**

- No hay permisos por módulo ni tabla de roles/permisos: el rol es una cadena y las reglas viven en un Gate y una Policy.
- No se impide que un administrador se quite a sí mismo el rol `admin` desde el formulario de edición; el taller solo exige bloquear la auto-eliminación. (El enlace `Usuarios` desaparecería de su menú, pero el registro seguiría existiendo.)
- No hay protección contra eliminar o degradar al último administrador del sistema.
- No hay auditoría ni historial de cambios de rol o contraseña.
- La interfaz de Breeze (login, perfil) conserva los textos en inglés; las pantallas nuevas de administración están en español.
- No se implementó verificación en dos pasos ni políticas de expiración de contraseña.
