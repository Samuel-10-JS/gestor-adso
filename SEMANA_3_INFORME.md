# Informe Técnico - Semana 3: Migraciones, Modelos, Seeders y Eloquent
**Gestor ADSO v03**
**Norma / RA:** 220501094 — EL02 (Elaborar propuesta técnica del software)

---

## 1. Introducción y Objetivos
Esta sesión marca la transición del módulo de Aprendices desde una simulación con datos estáticos (Semana 2) a un sistema completamente funcional con persistencia real en base de datos utilizando el ORM Eloquent de Laravel.

Objetivos cumplidos:
1. Creación de la entidad `Aprendiz` (Migración, Modelo, Factory y Seeder).
2. Configuración de seguridad en el Modelo (`$fillable` contra asignación masiva).
3. Implementación de datos de prueba realistas y únicos con Faker.
4. Conexión de `AprendizController` a Eloquent (paginación y persistencia con validación `unique`).
5. Actualización de vistas Blade con datos reales, paginación, manejo de errores y retención de valores (`old()`).
6. Pruebas completas de siembra, creación y validación de duplicados.

---

## 2. Componentes de la Persistencia (Código, Explicación y Resultados)

### A) Migración de la Tabla `aprendices`
**Ruta:** `database/migrations/2026_10_24_001245_create_aprendices_table.php`

```php
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aprendices', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('documento', 40)->unique();
            $table->string('correo', 120)->unique();
            $table->unsignedBigInteger('ficha_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aprendices');
    }
};
```

**Explicación:**
- **Método `up()`:** Define el esquema de la tabla `aprendices` utilizando `Schema::create()`.
- **`id()`:** Crea una clave primaria autoincremental de tipo `BIGINT UNSIGNED`.
- **`string('nombre', 120)`:** Columna para almacenar el nombre completo del aprendiz con un límite de 120 caracteres.
- **`string('documento', 40)->unique()`:** Número de identificación único (cédula o tarjeta de identidad), con restricción `UNIQUE` a nivel de base de datos para prevenir duplicados.
- **`string('correo', 120)->unique()`:** Correo electrónico único del aprendiz.
- **`unsignedBigInteger('ficha_id')->nullable()`:** Referencia numérica opcional a la ficha formativa; se declara `nullable` porque un aprendiz puede estar temporalmente sin ficha asignada.
- **`timestamps()`:** Genera automáticamente las columnas `created_at` y `updated_at`.
- **Método `down()`:** Permite revertir la migración eliminando la tabla en caso de un `rollback`.

---

### B) Modelo Eloquent y Protección contra Asignación Masiva
**Ruta:** `app/Models/Aprendiz.php`

```php
<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Aprendiz extends Model
{
    use HasFactory;

    protected $table = 'aprendices';

    protected $fillable = [
        'nombre',
        'documento',
        'correo',
        'ficha_id',
    ];
}
```

**Explicación y Protección de Asignación Masiva (`$fillable`):**
- **¿Qué es la asignación masiva?** Ocurre cuando se pasa un array completo de datos (por ejemplo, `$request->all()`) directamente a métodos de creación como `Aprendiz::create($data)`.
- **¿Por qué protege `$fillable`?** La propiedad `$fillable` actúa como una "lista blanca" (whitelist) que especifica explícitamente qué atributos tienen permiso para ser llenados mediante asignación masiva. Si un usuario malintencionado intenta inyectar campos no autorizados (como `is_admin`, permisos o claves de sistema) a través de la petición HTTP, Eloquent filtrará y descartará dichos campos automáticamente, previniendo vulnerabilidades de seguridad (*Mass Assignment Vulnerability*).

---

### C) Factory de Datos Realistas
**Ruta:** `database/factories/AprendizFactory.php`

```php
<?php
namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AprendizFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nombre' => $this->faker->name(),
            'documento' => (string) $this->faker->unique()->numerify('##########'),
            'correo' => $this->faker->unique()->safeEmail(),
            'ficha_id' => $this->faker->optional()->numberBetween(100000, 999999),
        ];
    }
}
```

**Explicación:**
- Utiliza la librería **Faker** para generar datos de prueba coherentes y variados:
  - `$this->faker->name()` genera nombres completos en español.
  - `$this->faker->unique()->numerify('##########')` genera documentos numéricos únicos de 10 dígitos.
  - `$this->faker->unique()->safeEmail()` genera correos electrónicos únicos y seguros.
  - `$this->faker->optional()->numberBetween(...)` asigna de forma aleatoria un ID de ficha válido o `null`.

---

### D) Seeder y Registro en `DatabaseSeeder`
**Ruta:** `database/seeders/AprendizSeeder.php` y `DatabaseSeeder.php`

```php
// AprendizSeeder.php
<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Aprendiz;

class AprendizSeeder extends Seeder
{
    public function run(): void
    {
        Aprendiz::factory()->count(25)->create();
    }
}
```

```php
// DatabaseSeeder.php
<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AprendizSeeder::class,
        ]);
    }
}
```

**Explicación:**
- `AprendizSeeder` invoca al Factory para sembrar exactamente 25 registros en la tabla `aprendices`.
- `DatabaseSeeder` registra el seeder principal mediante `$this->call()` para que se ejecute al poblar la base de datos.

---

### E) Controlador `AprendizController` (Eloquent, Paginación y Validación)
**Ruta:** `app/Http/Controllers/AprendizController.php`

```php
<?php
namespace App\Http\Controllers;

use App\Models\Aprendiz;
use Illuminate\Http\Request;

class AprendizController extends Controller
{
    public function index()
    {
        $aprendices = Aprendiz::latest()->paginate(10);
        return view('aprendices.index', compact('aprendices'));
    }

    public function create()
    {
        return view('aprendices.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => ['required','string','max:120'],
            'documento' => ['required','string','max:40','unique:aprendices,documento'],
            'correo' => ['required','email','max:120','unique:aprendices,correo'],
            'ficha_id' => ['nullable','integer'],
        ]);

        Aprendiz::create($data);

        return redirect()->route('aprendices.index')->with('ok','Aprendiz creado');
    }

    public function show(Aprendiz $aprendiz) { abort(404); }
    public function edit(Aprendiz $aprendiz) { abort(404); }
    public function update(Request $r, Aprendiz $aprendiz) { abort(404); }
    public function destroy(Aprendiz $aprendiz) { abort(404); }
}
```

**Explicación:**
- **`index()`:** Consulta los registros usando `Aprendiz::latest()->paginate(10)` para ordenar del más reciente al más antiguo y dividir los resultados en páginas de 10 registros, mejorando el rendimiento.
- **`store()`:** Valida los campos con reglas estrictas (incluyendo `unique:aprendices,documento` y `unique:aprendices,correo` para evitar duplicados en BD), crea el registro con Eloquent y redirige con un mensaje flash de éxito.

---

### F) Vistas Blade Actualizadas
#### `resources/views/aprendices/index.blade.php`
```html
@extends('layouts.app')
@section('title','Aprendices')
@section('content')
<h1>Listado de Aprendices</h1>
<p><a href="{{ route('aprendices.create') }}">+ Nuevo Aprendiz</a></p>

<table border="1" cellpadding="8" cellspacing="0" style="width:100%; border-collapse:collapse;">
    <thead>
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Documento</th>
            <th>Correo</th>
            <th>Ficha ID</th>
        </tr>
    </thead>
    <tbody>
        @forelse($aprendices as $aprendiz)
            <tr>
                <td>{{ $aprendiz->id }}</td>
                <td>{{ $aprendiz->nombre }}</td>
                <td>{{ $aprendiz->documento }}</td>
                <td>{{ $aprendiz->correo }}</td>
                <td>{{ $aprendiz->ficha_id ?? 'N/A' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5">No hay aprendices registrados.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div style="margin-top: 20px;">
    {{ $aprendices->links() }}
</div>
@endsection
```

#### `resources/views/aprendices/create.blade.php`
```html
@extends('layouts.app')
@section('title','Nuevo Aprendiz')
@section('content')
<h1>Crear Nuevo Aprendiz</h1>

@if ($errors->any())
    <div style="background: #ffe6e6; padding: 10px; border-radius: 8px; margin-bottom: 15px; color: #a00;">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('aprendices.store') }}" method="POST">
    @csrf
    <p>
        <label>Nombre:<br>
        <input type="text" name="nombre" value="{{ old('nombre') }}" required style="width: 300px;">
        </label>
    </p>
    <p>
        <label>Documento:<br>
        <input type="text" name="documento" value="{{ old('documento') }}" required style="width: 300px;">
        </label>
    </p>
    <p>
        <label>Correo:<br>
        <input type="email" name="correo" value="{{ old('correo') }}" required style="width: 300px;">
        </label>
    </p>
    <p>
        <label>Ficha ID (Opcional):<br>
        <input type="number" name="ficha_id" value="{{ old('ficha_id') }}" style="width: 300px;">
        </label>
    </p>
    <p>
        <button type="submit">Guardar Aprendiz</button>
        <a href="{{ route('aprendices.index') }}">Cancelar</a>
    </p>
</form>
@endsection
```

---

## 3. Ejecución y Pruebas del Sistema

### A) Salida de Terminal (Migraciones y Carga de Datos)
Comando ejecutado: `php artisan migrate:fresh --seed`

```text
  Dropping all tables .................................................................................. 100.54ms DONE
   INFO  Preparing database.  
  Creating migration table ............................................................................. 139.53ms DONE
   INFO  Running migrations.  
  0001_01_01_000000_create_users_table ................................................................. 164.93ms DONE
  0001_01_01_000001_create_cache_table .................................................................. 19.59ms DONE
  0001_01_01_000002_create_jobs_table ................................................................... 65.66ms DONE
  2026_10_24_001245_create_aprendices_table ............................................................. 19.11ms DONE
   INFO  Seeding database.  
  Database\Seeders\AprendizSeeder ............................................................................ RUNNING  
  Database\Seeders\AprendizSeeder ...................................................................... 1,611 ms DONE  
```
**Resultado observado:** Las tablas fueron recreadas limpiamente, la migración de `aprendices` se aplicó con éxito y el seeder pobló la base de datos con 25 aprendices generados por el factory.

---

### B) Verificación de Registros mediante Tinker
Comando ejecutado: `php artisan tinker --execute="echo 'Count: ' . \App\Models\Aprendiz::count();"`

**Salida observada:**
```text
Count: 25
```

---

### C) Pruebas Funcionales y de Restricción Unique
1. **Visualización de Datos Sembrados:** Al acceder a `/aprendices`, se visualiza la tabla paginada con 10 registros por página, mostrando los campos id, nombre, documento, correo y ficha_id (o N/A).
2. **Creación de Aprendiz Válido:** Al registrar un nuevo aprendiz mediante el formulario en `/aprendices/create`, los datos se guardan exitosamente en la base de datos, redirigiendo al listado con el mensaje flash: `Aprendiz creado`.
3. **Prueba de Documento o Correo Duplicado:** Al intentar registrar un aprendiz con un documento o correo ya existente en la base de datos, el validador del controlador interrumpe la ejecución e impide el guardado, retornando a la vista con el error correspondiente (`The documento has already been taken.` / `The correo has already been taken.`) y conservando los datos ingresados mediante `old()`.

---

## 4. Conclusión
La integración de migraciones, modelos Eloquent, factories, seeders y validaciones robustas en `AprendizController` ha transformado el módulo de Aprendices en un sistema con persistencia real y segura en base de datos, cumpliendo con los estándares y requerimientos técnicos del Gestor ADSO v03.
