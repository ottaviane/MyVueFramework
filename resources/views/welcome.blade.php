{{--
    File: resources/views/welcome.blade.php — Versione 0.1.0 — 2026-12-12.
    Compatibilità HOST precedenti alla patch 07 o bootstrap senza MyLayout.
    I nuovi HOST completi usano Pages/Hello/Hello.vue; questa vista non è più il default.
    Versioni rilevate, non dichiarate come release se il pacchetto è in sviluppo.
    Override HOST: resources/views/vendor/myvue/welcome.blade.php.
--}}
@php
    $applicationName = config('app.name', 'Laravel');
    $frameworkVersion = null;
    $frameworkTarget = null;
    $vueVersion = null;
    try {
        $environment = app(\MyVueFramework\Services\Installer\EnvironmentInspector::class);
        $frameworkVersion = $environment->composerVersion('myvue/framework');
        $vueVersion = $environment->npmVersion('vue');
        $frameworkTarget = app(\MyVueFramework\Services\Installer\DependencyCatalog::class)->all()['target'] ?? null;
    } catch (\Throwable) {
        // Metadata non disponibili: la pagina pubblica resta consultabile senza inventare versioni.
    }
    $development = is_string($frameworkVersion) && (str_starts_with($frameworkVersion, 'dev-') || str_ends_with($frameworkVersion, '-dev'));
    $loginName = config('myvue-framework.auth.managed.enabled') ? 'login' : config('myvue-framework.auth.routes.login_name', 'login');
    $loginUrl = is_string($loginName) && \Illuminate\Support\Facades\Route::has($loginName) ? route($loginName, [], false) : null;
@endphp
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>Benvenuto · {{ $applicationName }}</title>
    <style>
        :root {
            color-scheme: light dark;
            --bg: #f6f7fa; --surface: #fff; --text: #172338; --muted: #59677b;
            --border: #dce2eb; --accent: #244b85; --accent-contrast: #fff;
            --wash: #e8eef8; --laravel: #c52e22; --vue: #18764f; --brand: #244b85;
        }
        @media (prefers-color-scheme: dark) {
            :root { --bg: #111827; --surface: #192437; --text: #eef3fb; --muted: #b2bfd2;
                --border: #334258; --accent: #b6d2ff; --accent-contrast: #14243c;
                --wash: #1b2b45; --laravel: #ff9588; --vue: #78dfb0; --brand: #b6d2ff; }
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; flex-direction: column; font: 16px/1.6 system-ui, -apple-system, 'Segoe UI', sans-serif; color: var(--text); background: radial-gradient(ellipse at 50% 0%, var(--wash), transparent 60%), var(--bg); }
        a { color: var(--accent); text-underline-offset: .22em; }
        a:focus-visible { outline: 3px solid var(--accent); outline-offset: 5px; }
        header, main, footer { width: min(100% - 3rem, 1024px); margin-inline: auto; }
        header { display: flex; justify-content: flex-end; align-items: center; min-height: 88px; }
        .login { display: inline-flex; gap: .55rem; align-items: center; padding: .65rem 1.1rem; border: 1px solid var(--border); border-radius: .65rem; background: var(--surface); color: var(--text); text-decoration: none; font-weight: 650; }
        .login:hover { border-color: var(--accent); color: var(--accent); }
        main { flex: 1; display: grid; align-content: center; padding-block: 3rem 4rem; }
        .hero { text-align: center; max-width: 760px; margin: 0 auto 3rem; }
        .emblem { display: inline-grid; place-items: center; width: 76px; height: 76px; border-radius: 22px; background: var(--accent); color: var(--accent-contrast); margin-bottom: 1.5rem; }
        .eyebrow { font-size: .73rem; font-weight: 700; letter-spacing: .19em; text-transform: uppercase; color: var(--muted); margin: 0 0 .75rem; }
        h1 { font-size: clamp(2.15rem, 5.7vw, 4.25rem); letter-spacing: -.055em; line-height: 1.08; margin: 0; overflow-wrap: anywhere; }
        .subtitle { font-size: clamp(1.05rem, 2vw, 1.3rem); color: var(--muted); margin: 1.3rem auto 0; max-width: 40rem; }
        .stack { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; }
        .card { min-width: 0; display: flex; flex-direction: column; gap: .7rem; padding: 1.5rem; border: 1px solid var(--border); border-radius: 1rem; background: var(--surface); }
        .card-head { display: flex; align-items: center; gap: .8rem; }
        .mark { width: 44px; height: 44px; flex: 0 0 44px; display: grid; place-items: center; border: 1px solid var(--border); border-radius: .7rem; }
        .mark-laravel { color: var(--laravel); } .mark-vue { color: var(--vue); } .mark-myvue { color: var(--brand); }
        h2 { margin: 0; font-size: 1.08rem; line-height: 1.25; overflow-wrap: anywhere; }
        .label { font-size: .74rem; text-transform: uppercase; letter-spacing: .09em; color: var(--muted); }
        .version { align-self: flex-start; font-size: .84rem; font-weight: 650; background: var(--wash); color: var(--text); padding: .22rem .65rem; border-radius: .4rem; overflow-wrap: anywhere; }
        .card p { font-size: .91rem; margin: 0; color: var(--muted); }
        .manifesto { text-align: center; margin: 2rem 0 0; color: var(--muted); font-size: .92rem; font-weight: 600; }
        footer { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: .6rem 1.2rem; padding-block: 1.4rem 1.8rem; border-top: 1px solid var(--border); color: var(--muted); font-size: .84rem; }
        footer p { margin: 0; } footer nav { display: flex; flex-wrap: wrap; gap: 1.2rem; }
        footer a { font-weight: 600; }
        @media (max-width: 760px) { header, main, footer { width: calc(100% - 2rem); } header { min-height: 72px; } main { padding-block: 1rem 2rem; } .hero { margin-bottom: 2rem; } .stack { grid-template-columns: 1fr; gap: .75rem; } .card { padding: 1.1rem; } footer { align-items: flex-start; flex-direction: column; } }
    </style>
</head>
<body>
    <header>
        @if($loginUrl)
            <a class="login" href="{{ $loginUrl }}">Accedi <span aria-hidden="true">↗</span></a>
        @endif
    </header>
    <main>
        <section class="hero" aria-labelledby="welcome-title">
            <div class="emblem" aria-hidden="true">
                <svg width="43" height="43" viewBox="0 0 48 48" fill="none"><path d="M5 36V12l10 14 9-14v24M25 12l9 24 9-24" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <p class="eyebrow">Benvenuto</p>
            <h1 id="welcome-title">{{ $applicationName }}</h1>
            <p class="subtitle">Un'applicazione Laravel potenziata da MyVueFramework.<br>Una base solida, modulare e pronta per le tue idee.</p>
        </section>
        <section class="stack" aria-label="Tecnologie dell'applicazione">
            <article class="card">
                <div class="card-head">
                    <span class="mark mark-laravel" aria-hidden="true"><svg width="30" height="30" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"><path d="m4 8 7-4 7 4v15l-7 4-7-4zM4 8l7 4 7-4M11 12v15M18 15l7-4 4 2.5v9L18 29l-7-4M18 15l7 4 4-2.5M25 19v6"/></svg></span>
                    <div><span class="label">Backend</span><h2>Laravel</h2></div>
                </div>
                <span class="version">{{ app()->version() }}</span>
                <p>Il motore nativo dell'applicazione.</p>
            </article>
            <article class="card">
                <div class="card-head">
                    <span class="mark mark-vue" aria-hidden="true"><svg width="30" height="30" viewBox="0 0 32 32" fill="none"><path d="M1 4h7l8 14 8-14h7L16 30z" fill="currentColor"/><path d="M8 4h5l3 5 3-5h5l-8 14z" fill="var(--text)"/></svg></span>
                    <div><span class="label">Frontend</span><h2>Vue.js</h2></div>
                </div>
                @if($vueVersion)
                    <span class="version">{{ $vueVersion }}</span>
                @endif
                <p>Interfacce moderne e reattive.</p>
            </article>
            <article class="card">
                <div class="card-head">
                    <span class="mark mark-myvue" aria-hidden="true"><svg width="30" height="30" viewBox="0 0 48 48" fill="none"><path d="M5 36V12l10 14 9-14v24M25 12l9 24 9-24" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    <div><span class="label">Infrastruttura</span><h2>MyVueFramework</h2></div>
                </div>
                @if($development)
                    <span class="version">{{ $frameworkVersion }} · sviluppo</span>
                    @if($frameworkTarget)<p>Obiettivo {{ $frameworkTarget }}</p>@endif
                @elseif($frameworkVersion)
                    <span class="version">{{ $frameworkVersion }}</span>
                @endif
                <p>Componenti e servizi integrati per Laravel e Vue.</p>
            </article>
        </section>
        <p class="manifesto">Non sostituire Laravel. Potenziarlo.</p>
    </main>
    <footer>
        <p>MyVueFramework by <a href="mailto:ottaviane@gmail.com">ottaviane@gmail.com</a> · Licenza MIT</p>
        <nav aria-label="Riferimenti al framework">
            <a href="https://github.com/ottaviane/MyVueFramework">GitHub ↗</a>
            <a href="https://github.com/ottaviane/MyVueFramework#readme">Documentazione ↗</a>
        </nav>
    </footer>
</body>
</html>
