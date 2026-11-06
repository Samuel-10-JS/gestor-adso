# Gestor ADSO (`gestor-adso`)

## 📋 1. Nombre y Propósito del Proyecto
* **Nombre del proyecto:** `gestor-adso`
* **Propósito del proyecto:** Sistema integral de gestión y administración para el programa **ADSO** (Análisis y Desarrollo de Software), desarrollado con **PHP** y el framework **Laravel**. Su objetivo es facilitar el control de fichas, aprendices, instructores, actividades, proyectos formativos y evidencias dentro del proceso de formación técnica.

---

## 🛠️ 2. Herramientas y Versiones Reales
El proyecto utiliza las siguientes tecnologías, entornos y versiones oficiales:
* **PHP:** `^8.2` (Lenguaje de programación backend)
* **Laravel Framework:** `^12.0` (Framework principal PHP)
* **Visual Studio Code (VS Code):** Editor de código fuente principal.
* **Node.js & NPM:** Entorno de ejecución para JavaScript y gestión de paquetes frontend.
* **Vite:** `^7.0.7` (Empaquetador y servidor de desarrollo frontend ultra rápido).
* **Tailwind CSS:** `^4.0.0` (Framework de diseño CSS).
* **Base de Datos:** SQLite (predeterminada en desarrollo, compatible con MySQL / PostgreSQL).
* **Control de versiones:** Git / GitHub.

---

## ⚙️ 3. Pasos de Instalación y Configuración del `.env`

Sigue estos pasos detallados para clonar, instalar y configurar el entorno de desarrollo local:

1. **Clonar o abrir el repositorio en tu entorno local:**
   Ubícate en la carpeta raíz del proyecto (`gestor-adso`).

2. **Instalar las dependencias de Backend (PHP / Composer):**
   ```bash
   composer install
   ```

3. **Instalar las dependencias de Frontend (Node.js / NPM):**
   ```bash
   npm install
   ```

4. **Configurar el archivo de variables de entorno (`.env`):**
   Duplica el archivo de configuración de ejemplo `.env.example` y nómbralo `.env`:
   ```bash
   cp .env.example .env
   ```
   *(En Windows PowerShell: `Copy-Item .env.example .env`)*

5. **Generar la clave de encriptación de la aplicación Laravel:**
   Esta clave es obligatoria para la seguridad de sesiones y cifrado de datos:
   ```bash
   php artisan key:generate
   ```

---

## 🗄️ 4. Creación de la Base de Datos y Ejecución de Migraciones

1. **Creación de la Base de Datos:**
   * Si utilizas **SQLite** (por defecto en el proyecto), asegúrate de que exista el archivo de base de datos vacío:
     ```bash
     touch database/database.sqlite
     ```
     *(En Windows PowerShell: `New-Item database\database.sqlite -ItemType File -Force`)*
   * Si utilizas **MySQL / MariaDB**, crea una base de datos vacía (ej. `gestor_adso`) y configura las credenciales en tu archivo `.env`:
     ```env
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=gestor_adso
     DB_USERNAME=root
     DB_PASSWORD=
     ```

2. **Ejecución de Migraciones:**
   Ejecuta el comando Artisan para crear las tablas necesarias en la base de datos (como `users`, `cache`, `jobs`, migraciones del sistema, etc.):
   ```bash
   php artisan migrate
   ```

---

## 🚀 5. Cómo Ejecutar el Servidor y Puertos de Acceso

Para poner en marcha la aplicación en tu entorno local, necesitas levantar tanto el servidor backend como el frontend de desarrollo.

### Puertos Predeterminados:
* **Servidor Laravel (Backend):** `http://127.0.0.1:8000` (o `http://localhost:8000`)
* **Servidor Vite (Frontend):** `http://localhost:5173`

### Comandos de Ejecución:

* **Método Automatizado (Todo en uno con Concurrently):**
  Puedes levantar todos los servicios (Laravel Serve, Vite, Colas, Logs) con un solo comando:
  ```bash
  composer run dev
  ```

* **Método Manual (Terminales Separadas):**
  1. **Terminal 1 - Servidor Laravel:**
     ```bash
     php artisan serve
     ```
     *Esto iniciará el servidor backend en `http://127.0.0.1:8000`.*

  2. **Terminal 2 - Compilación de Assets con Vite:**
     ```bash
     npm run dev
     ```
     *Esto iniciará el servidor de desarrollo frontend con recarga en vivo en `http://localhost:5173`.*

---

## 📸 6. Evidencias del Proceso

*(Espacio reservado para adjuntar las capturas de pantalla requeridas)*

1. **Captura de Versiones:**
   * Evidencia de la versión de PHP (`php -v`), Composer (`composer --version`), Node.js (`node -v`) y VS Code.
2. **Estructura del Proyecto en VS Code:**
   * Captura del explorador de archivos de **VS Code** mostrando la estructura raíz de `gestor-adso`.
3. **Configuración del `.env`:**
   * Captura del archivo `.env` configurado correctamente.
4. **Creación de Tablas y Base de Datos:**
   * Captura de la consola ejecutando `php artisan migrate` mostrando las tablas migradas con éxito.
5. **Ejecución del Servidor:**
   * Captura del navegador mostrando la página de bienvenida de Laravel en `http://127.0.0.1:8000` y la consola con el servidor activo.
