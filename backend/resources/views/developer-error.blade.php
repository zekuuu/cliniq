<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} · CLINIQ Developer Console</title>
<link rel="icon" href="/brand/mca-favicon.png">
<style>
    :root { color-scheme: light; color: #1a1a1a; background: #f5f5f5; font: 14px/1.5 'Inter Variable', 'Segoe UI', system-ui, -apple-system, Arial, sans-serif; }
    body { min-height: 100dvh; margin: 0; display: grid; place-items: center; padding: 1.5rem 1rem; box-sizing: border-box; }
    main { width: min(100%, 26rem); background: #fff; border: 1px solid #e0e0e0; border-radius: 0.75rem; padding: 2rem; text-align: center; box-shadow: 0 1px 3px rgb(0 0 0 / 0.06); }
    img { width: 3.5rem; height: 3.5rem; object-fit: contain; }
    .brand { margin: 0.5rem 0 0; font: 700 1.25rem/1.1 'Cinzel Variable', Georgia, serif; letter-spacing: 0.04em; color: #035419; }
    h1 { margin: 1.5rem 0 0.5rem; font-size: 1.35rem; }
    p.message { margin: 0; color: #616161; }
    a { display: inline-flex; align-items: center; justify-content: center; min-height: 2.5rem; margin-top: 1.5rem; padding: 0 1rem; border-radius: 0.375rem; background: #035419; color: #fff; font-weight: 600; text-decoration: none; }
    a:hover { filter: brightness(1.25); }
    a:focus-visible { outline: 2px solid #035419; outline-offset: 2px; }
</style>
<main>
    <img src="/brand/mca-logo.webp" alt="">
    <p class="brand">CLINIQ</p>
    <h1>{{ $title }}</h1>
    <p class="message">{{ $message }}</p>
    <a href="/cliniq-dev">Go to developer sign-in</a>
</main>
</html>
