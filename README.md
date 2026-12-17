# Online Application & Registration Form

A responsive online application and registration form built with **HTML5**, **CSS3**, **JavaScript**, **jQuery**, and **PHP**. Users can fill out personal, address, and application details with real-time client-side validation, submit via jQuery AJAX (or standard POST fallback) to a PHP backend that validates and sanitizes the payload, and immediately view a formatted, printable registration confirmation card.

## Features

- **Structured Multi-Section Form (`index.html`)**: Personal information, address & contact details, application category, qualification, skills/interests checkboxes, statement of purpose with live character counter, and declaration checkbox.
- **Responsive Modern UI (`css/style.css`)**: Clean card layout, accessible focus and error states, mobile-responsive grid, and print-friendly stylesheet (`@media print`).
- **Client-Side Validation & AJAX (`js/app.js`)**: Powered by jQuery 3.7.1 for instant validation, loading feedback, inline error mapping, and smooth DOM rendering using `.text()` (XSS-safe).
- **PHP Backend Validation & Formatting (`submit.php`)**: Strict server-side validation, whitelist checks, reference ID generation (`APP-YYYY-XXXXXX`), JSON responses for AJAX requests, and full HTML confirmation rendering for non-AJAX POST submissions.
- **Cloud-Ready Packaging**: Includes `Dockerfile` (PHP 8.3 + Apache) and `render.yaml` for straightforward cloud deployment.

## Project Structure

```text
online-registration-form/
├── index.html        # Registration form UI
├── submit.php        # PHP form processor (JSON & HTML fallback)
├── css/
│   └── style.css     # Styling & print layout
├── js/
│   └── app.js        # jQuery validation & AJAX submission handler
├── Dockerfile        # PHP 8.3 + Apache container image
├── render.yaml       # Render Blueprint for one-click cloud deploy
├── .dockerignore
├── .gitignore
└── README.md
```

## Running Locally

### Option 1: PHP Built-in Server
Requires PHP 8.0+:
```bash
php -S localhost:8000
```
Then open `http://localhost:8000` in your browser.

### Option 2: Docker
```bash
docker build -t online-registration-form .
docker run -p 8080:80 online-registration-form
```
Then open `http://localhost:8080` in your browser.

## Hosting on Cloud Platforms

> **Note on GitHub Pages**: GitHub hosts the source repository, while GitHub Pages only serves static HTML/CSS/JS files and cannot execute PHP (`submit.php`). To run the live PHP application on the cloud, connect this GitHub repository to a container-capable cloud host using the included `Dockerfile` and `render.yaml`.

### Deploy to Render (Free Tier via Docker)
1. Push this repository to GitHub.
2. Log in to [Render](https://render.com) and click **New + → Blueprint** (or **Web Service**).
3. Connect the GitHub repository; Render will automatically detect `render.yaml` and `Dockerfile`.
4. Click **Apply** / **Create Web Service** to build and launch the live PHP application.

### Other Cloud Options
- **Railway / Fly.io / Google Cloud Run**: Deploy directly from the `Dockerfile` (the container honors the `$PORT` environment variable automatically).
- **Shared PHP Hosting (InfinityFree, 000webhost, Hostinger, etc.)**: Upload `index.html`, `submit.php`, `css/`, and `js/` to `htdocs/` or `public_html/`.
