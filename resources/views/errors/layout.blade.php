<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0284c7">
    <title>@yield('title') · Acadent</title>
    @include('partials.theme')
    <style>
        :root { font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: #0f172a; background: #f8fafc; }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; padding: 24px; background: radial-gradient(ellipse at top, #e0f2fe 0, #f8fafc 55%); }
        main { width: min(100%, 540px); padding: 48px 40px; text-align: center; background: #fff; border: 1px solid #e2e8f0; border-radius: 20px; box-shadow: 0 20px 50px -24px rgb(15 23 42 / 22%); }
        .brand { display: inline-flex; align-items: center; gap: 10px; margin-bottom: 40px; color: #0284c7; font-size: 20px; font-weight: 700; letter-spacing: -.03em; }
        .brand img { width: 38px; height: 38px; object-fit: contain; }
        .code { display: block; color: #0284c7; font-size: clamp(64px, 16vw, 96px); font-weight: 800; line-height: 1; letter-spacing: -.07em; }
        h1 { margin: 22px 0 8px; font-size: 24px; line-height: 1.3; letter-spacing: -.03em; }
        p { margin: 0 auto; max-width: 390px; color: #64748b; font-size: 15px; line-height: 1.7; }
        .actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; margin-top: 32px; }
        a, button { min-height: 42px; display: inline-flex; align-items: center; justify-content: center; padding: 0 18px; border: 1px solid #cbd5e1; border-radius: 9px; color: #334155; background: #fff; font: inherit; font-size: 14px; font-weight: 600; text-decoration: none; cursor: pointer; }
        a.primary { border-color: #0284c7; color: #fff; background: #0284c7; }
        a:hover, button:hover { filter: brightness(.97); }
        :root.dark { color-scheme: dark; color: #f1f5f9; background: #0f172a; }
        .dark body { background: radial-gradient(ellipse at top, #1c344b 0, #0f172a 55%); }
        .dark main { background: #1b2537; border-color: #334155; }
        .dark .brand, .dark .code { color: #7dd3fc; }
        .dark p { color: #a5b4cb; }
        .dark a, .dark button { color: #f1f5f9; background: #1b2537; border-color: #475569; }
        .dark a.primary { background: #0369a1; border-color: #0369a1; }
        @media (max-width: 480px) { main { padding: 36px 24px; } .brand { margin-bottom: 32px; } .actions { flex-direction: column; } .actions > * { width: 100%; } }
    </style>
</head>
<body>
    <main>
        <div class="brand"><img src="{{ asset('favicon.png') }}" alt=""><span>Acadent</span></div>
        <span class="code">@yield('code')</span>
        <h1>@yield('title')</h1>
        <p>@yield('message')</p>
        <div class="actions">
            <button type="button" onclick="history.back()">
                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
                Voltar
            </button>
            <a class="primary" href="{{ route('initialPage') }}">
                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7"/><path d="M5 9v12h14V9"/><path d="M9 21v-8h6v8"/></svg>
                Ir para o início
            </a>
        </div>
    </main>
</body>
</html>
