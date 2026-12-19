# UrbanCare

UrbanCare is a Laravel 12 web application built with PHP 8.2+, Vite, Chart.js, Leaflet, and Laravel DomPDF.

## Tech Stack

- **Backend:** PHP ^8.2, Laravel ^12.0, Laravel Tinker, Barryvdh Laravel DomPDF
- **Frontend:** Vite ^7.0, Chart.js ^4.6, Leaflet ^1.9, Axios
- **Database:** MySQL (e.g. via XAMPP) or SQLite
- **Testing:** PHPUnit ^11.5

---

## Prerequisites

Make sure the following tools are installed and available in your `PATH`:

- **PHP** 8.2 or higher
- **Composer**
- **Node.js** & **npm**
- **MySQL** (e.g. XAMPP) or **SQLite**

---

## Installation

1. **Clone the repository:**
   ```bash
   git clone https://github.com/OussamaEjdia/urbancare.git
   cd urbancare
   ```

2. **Install PHP dependencies:**
   ```bash
   composer install
   ```

3. **Install JavaScript dependencies:**
   ```bash
   npm install
   ```

4. **Configure environment variables:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Open `.env` and configure your database connection (`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).

5. **Run database migrations:**
   ```bash
   php artisan migrate
   ```

6. **Build frontend assets (for production):**
   ```bash
   npm run build
   ```

---

## How to Run & Work With It

### Option 1: Windows Quick Start (`Start-UrbanCare.bat`)
Double-click `Start-UrbanCare.bat` (or run it from the terminal). It will:
1. Verify PHP, npm, `.env`, `vendor/`, and `node_modules/`.
2. Start the Laravel development server at `http://127.0.0.1:8000`.
3. Start Vite (`npm run dev`) for live CSS and JavaScript updates.
4. Start the Laravel queue worker (`php artisan queue:work`) for notifications and email jobs.
5. Automatically open `http://127.0.0.1:8000` in your browser.

> **Note:** Keep all three terminal windows open while working, and close them when you want to stop the app. If you use MySQL via XAMPP, make sure MySQL is running.

### Option 2: Using Composer Dev Script
Run all development services concurrently in one terminal:
```bash
composer run dev
```

### Option 3: Manual Start
Open separate terminals and run:
```bash
php artisan serve
npm run dev
php artisan queue:work
```

---

## Running Tests

```bash
composer test
```
Or directly with Artisan:
```bash
php artisan test
```

## Responsive browser checks

See [the browser test guide](tests/browser/README.md) for the viewport and theme matrix.

## Map backgrounds

Maps offer OpenStreetMap and satellite imagery through Leaflet. The default satellite layer uses the [Esri World Imagery service](https://developers.arcgis.com/javascript/latest/api-reference/esri-layers-TileLayer.html). Review the provider's terms for your deployment. To use another XYZ tile service, set `VITE_SATELLITE_TILE_URL` and `VITE_SATELLITE_ATTRIBUTION` before building the frontend assets.
