<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <script>
        try {
            if (localStorage.getItem("color-scheme") === "dark") {
                document.querySelector('meta[name="color-scheme"]').content = "dark";
            }
        } catch (_) {}
    </script>
    <title>ISI API Hub — integrasi-mahasiswa</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700&family=Barlow:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-light: #FAFCEE;
            --bg-dark: #0A0A0A;
            --surface-light: #F0F2E2;
            --surface-dark: #141414;
            --text-light: #000000;
            --text-dark: #FAFCEE;
            --muted-light: #52544A;
            --muted-dark: #9E9F94;
            --border-light: rgba(0, 0, 0, 0.12);
            --border-dark: rgba(250, 252, 238, 0.14);
            --accent: #E9FF1D;
            --accent-ink: #000000;

            --bg: var(--bg-light);
            --surface: var(--surface-light);
            --text: var(--text-light);
            --text-muted: var(--muted-light);
            --border: var(--border-light);

            color-scheme: light;
        }

        :root:has(> head > meta[name="color-scheme"][content="dark"]) {
            color-scheme: dark;
            --bg: var(--bg-dark);
            --surface: var(--surface-dark);
            --text: var(--text-dark);
            --text-muted: var(--muted-dark);
            --border: var(--border-dark);
        }

        @supports (color: light-dark(white, black)) {
            :root {
                --bg: light-dark(var(--bg-light), var(--bg-dark));
                --surface: light-dark(var(--surface-light), var(--surface-dark));
                --text: light-dark(var(--text-light), var(--text-dark));
                --text-muted: light-dark(var(--muted-light), var(--muted-dark));
                --border: light-dark(var(--border-light), var(--border-dark));
                scrollbar-color: var(--text-muted) var(--surface);
            }
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
            background: var(--bg);
            color: var(--text);
            font-family: "Barlow", system-ui, -apple-system, sans-serif;
            font-size: 15px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        .container {
            width: 100%;
            padding-inline: 1rem;
        }

        @media (min-width: 640px) {
            .container {
                padding-inline: 2rem;
            }
        }

        .tabular {
            font-variant-numeric: tabular-nums;
        }

        header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 3.5rem;
            border-bottom: 1px solid var(--border);
        }

        .brand {
            font-weight: 700;
            letter-spacing: 0.08em;
            font-size: 0.8125rem;
            text-transform: uppercase;
            text-decoration: none;
            color: var(--text);
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.25rem 0.65rem;
            border: 1px solid var(--border);
            background: var(--surface);
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .status-dot {
            width: 0.45rem;
            height: 0.45rem;
            border-radius: 999px;
            background: var(--accent);
            border: 1px solid #000000;
        }

        .theme-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.3rem 0.7rem;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text);
            border-radius: 999px;
            font: inherit;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
        }

        .theme-btn:hover {
            background: var(--accent);
            color: var(--accent-ink);
            border-color: var(--accent-ink);
        }

        .theme-btn:focus-visible,
        .cta:focus-visible,
        .ep-link:focus-visible {
            outline: 2px solid var(--text);
            outline-offset: 2px;
        }

        /* Show only the action label for the opposite of the currently active theme */
        .theme-btn .opt-light { display: none; }
        .theme-btn .opt-dark { display: inline; }

        :root:has(> head > meta[name="color-scheme"][content="dark"]) .theme-btn .opt-light { display: inline; }
        :root:has(> head > meta[name="color-scheme"][content="dark"]) .theme-btn .opt-dark { display: none; }

        .hero {
            padding-block: 3.5rem 2.75rem;
            border-bottom: 1px solid var(--border);
        }

        .eyebrow {
            margin: 0 0 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--text-muted);
        }

        h1 {
            margin: 0;
            font-family: "Barlow Condensed", sans-serif;
            font-weight: 700;
            font-size: clamp(3rem, 1.5rem + 6vw, 6.25rem);
            line-height: 0.94;
            letter-spacing: -0.015em;
            text-transform: uppercase;
        }

        .highlight {
            background: var(--accent);
            color: var(--accent-ink);
            padding-inline: 0.15em;
        }

        .hero-meta {
            margin-top: 1.75rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1.25rem;
        }

        .lead {
            margin: 0;
            max-width: 58ch;
            color: var(--text-muted);
            font-size: 1rem;
        }

        .cta-group {
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem;
        }

        .cta {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.6rem 1.05rem;
            border: 1px solid var(--border);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.875rem;
            color: var(--text);
            background: var(--surface);
            transition: transform 140ms ease, background-color 140ms ease;
        }

        .cta-primary {
            background: var(--accent);
            color: var(--accent-ink);
            border-color: var(--accent-ink);
        }

        @media (prefers-reduced-motion: no-preference) {
            .cta:hover { transform: translateY(-1px); }
            .cta:active { transform: translateY(0); }
        }

        .section {
            padding-block: 2.5rem;
            border-bottom: 1px solid var(--border);
        }

        .section-head {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.25rem;
        }

        h2 {
            margin: 0;
            font-family: "Barlow Condensed", sans-serif;
            font-weight: 700;
            font-size: clamp(2rem, 1.3rem + 2vw, 3rem);
            line-height: 1;
            text-transform: uppercase;
        }

        .section-tag {
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: var(--text-muted);
        }

        .endpoint-list {
            border-top: 1px solid var(--border);
        }

        .ep-row {
            display: grid;
            grid-template-columns: 5.5rem 1fr;
            gap: 0.75rem 1rem;
            padding-block: 0.85rem;
            border-bottom: 1px solid var(--border);
            align-items: center;
        }

        @media (min-width: 768px) {
            .ep-row {
                grid-template-columns: 6rem 20rem 1fr auto;
            }
        }

        .method {
            display: inline-block;
            text-align: center;
            padding: 0.15rem 0.45rem;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            border: 1px solid var(--border);
            background: var(--surface);
            text-transform: uppercase;
        }

        .method-post {
            background: var(--accent);
            color: var(--accent-ink);
            border-color: var(--accent-ink);
        }

        .path {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.85rem;
            font-weight: 600;
            word-break: break-all;
        }

        .desc {
            color: var(--text-muted);
            font-size: 0.9rem;
            grid-column: 1 / -1;
        }

        @media (min-width: 768px) {
            .desc {
                grid-column: auto;
            }
        }

        .ep-link {
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            color: var(--text);
            border-bottom: 1px solid var(--text);
            white-space: nowrap;
        }

        footer {
            padding-block: 1.75rem;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 0.75rem;
            font-size: 0.8rem;
            color: var(--text-muted);
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
    </style>
</head>
<body>
    <header class="container">
        <a href="/" class="brand">ISI · GedeSukra</a>
        <div class="header-actions">
            <span class="status-pill"><span class="status-dot" aria-hidden="true"></span>API Online</span>
            <button type="button" class="theme-btn" id="theme-toggle" aria-label="Ganti tema warna">
                <span class="opt-dark">Dark</span>
                <span class="opt-light">Light</span>
            </button>
        </div>
    </header>

    <main>
        <section class="hero container">
            <p class="eyebrow tabular">MKB2658302516 · Pertemuan 2–5 · Politeknik Negeri Bali</p>
            <h1>Integrasi <span class="highlight">Mahasiswa</span> API Hub</h1>
            <div class="hero-meta">
                <p class="lead">
                    Backend Laravel terpadu untuk praktikum REST API (BAB 1), GraphQL Lighthouse (BAB 2),
                    dan Membership Webhook Midtrans Sandbox (BAB 3) berbasis SQLite.
                </p>
                <div class="cta-group">
                    <a class="cta cta-primary" href="/graphiql">Buka GraphiQL ↗</a>
                    <a class="cta" href="/api/v1/mahasiswa">GET /api/v1/mahasiswa</a>
                    <a class="cta" href="/up">Health Check</a>
                </div>
            </div>
        </section>

        <section class="section container">
            <div class="section-head">
                <h2>BAB 1 · REST API</h2>
                <span class="section-tag tabular">Pertemuan 2–3 · Correlation ID &amp; Idempotency</span>
            </div>
            <div class="endpoint-list">
                <div class="ep-row">
                    <span class="method">GET</span>
                    <span class="path">/api/v1/mahasiswa</span>
                    <span class="desc">Daftar mahasiswa dengan filter jurusan, angkatan, search, dan pagination meta.</span>
                    <a class="ep-link" href="/api/v1/mahasiswa">Coba ↗</a>
                </div>
                <div class="ep-row">
                    <span class="method">GET</span>
                    <span class="path">/api/v1/mahasiswa/{id}</span>
                    <span class="desc">Detail satu mahasiswa (404 JSON bila ID tidak ditemukan).</span>
                    <a class="ep-link" href="/api/v1/mahasiswa/1">Coba ↗</a>
                </div>
                <div class="ep-row">
                    <span class="method method-post">POST</span>
                    <span class="path">/api/v1/mahasiswa</span>
                    <span class="desc">Tambah mahasiswa. Wajib header <code>Idempotency-Key</code> (400 / 201 / 409 / 422).</span>
                    <span class="section-tag tabular">Postman</span>
                </div>
                <div class="ep-row">
                    <span class="method">PATCH</span>
                    <span class="path">/api/v1/mahasiswa/{id}</span>
                    <span class="desc">Perbarui sebagian atau seluruh data mahasiswa.</span>
                    <span class="section-tag tabular">Postman</span>
                </div>
                <div class="ep-row">
                    <span class="method">DELETE</span>
                    <span class="path">/api/v1/mahasiswa/{id}</span>
                    <span class="desc">Hapus data mahasiswa berdasarkan ID.</span>
                    <span class="section-tag tabular">Postman</span>
                </div>
            </div>
        </section>

        <section class="section container">
            <div class="section-head">
                <h2>BAB 2 · GraphQL</h2>
                <span class="section-tag tabular">Pertemuan 4 · Lighthouse &amp; GraphiQL</span>
            </div>
            <div class="endpoint-list">
                <div class="ep-row">
                    <span class="method method-post">POST</span>
                    <span class="path">/graphql</span>
                    <span class="desc">Endpoint tunggal untuk query mahasiswa, filter, relasi membership, dan mutation CRUD.</span>
                    <a class="ep-link" href="/graphiql">GraphiQL ↗</a>
                </div>
                <div class="ep-row">
                    <span class="method">GET</span>
                    <span class="path">/graphiql</span>
                    <span class="desc">Client interaktif GraphQL untuk pengujian query, variable, dan validation errors.</span>
                    <a class="ep-link" href="/graphiql">Buka ↗</a>
                </div>
            </div>
        </section>

        <section class="section container">
            <div class="section-head">
                <h2>BAB 3 · Membership &amp; Webhook</h2>
                <span class="section-tag tabular">Pertemuan 5 · Midtrans Sandbox SHA-512</span>
            </div>
            <div class="endpoint-list">
                <div class="ep-row">
                    <span class="method">GET</span>
                    <span class="path">/api/v1/membership-plans</span>
                    <span class="desc">Daftar paket membership (Basic 10.000, Premium 20.000 / 30 hari). Alias: <code>/api/membership-plans</code>.</span>
                    <a class="ep-link" href="/api/v1/membership-plans">Coba ↗</a>
                </div>
                <div class="ep-row">
                    <span class="method method-post">POST</span>
                    <span class="path">/api/v1/memberships</span>
                    <span class="desc">Buat membership baru berstatus <code>pending</code>. Alias: <code>/api/memberships</code>.</span>
                    <span class="section-tag tabular">Postman</span>
                </div>
                <div class="ep-row">
                    <span class="method">GET</span>
                    <span class="path">/api/v1/memberships/{id}</span>
                    <span class="desc">Detail membership lengkap dengan relasi mahasiswa dan plan.</span>
                    <span class="section-tag tabular">Postman</span>
                </div>
                <div class="ep-row">
                    <span class="method method-post">POST</span>
                    <span class="path">/api/v1/memberships/{id}/checkout</span>
                    <span class="desc">Generate <code>order_id</code> dan Snap token Midtrans menggunakan harga dari DB.</span>
                    <span class="section-tag tabular">Postman</span>
                </div>
                <div class="ep-row">
                    <span class="method method-post">POST</span>
                    <span class="path">/api/webhooks/midtrans</span>
                    <span class="desc">Callback notifikasi Midtrans (verifikasi SHA-512, 403/404, aktivasi idempotent).</span>
                    <span class="section-tag tabular">Midtrans</span>
                </div>
            </div>
        </section>
    </main>

    <footer class="container tabular">
        <span>Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }} · SQLite</span>
        <span>Base URL: {{ url('/') }}</span>
    </footer>

    <script>
        (() => {
            const meta = document.querySelector('meta[name="color-scheme"]');
            const btn = document.getElementById('theme-toggle');

            function apply(value) {
                meta.content = value === 'dark' ? 'dark' : 'light';
            }

            btn.addEventListener('click', () => {
                const next = meta.content === 'dark' ? 'light' : 'dark';
                try {
                    if (next === 'dark') {
                        localStorage.setItem('color-scheme', 'dark');
                    } else {
                        localStorage.removeItem('color-scheme');
                    }
                } catch (_) {}
                apply(next);
            });

            window.addEventListener('storage', (e) => {
                if (e.key === 'color-scheme') {
                    apply(e.newValue);
                }
            });
        })();
    </script>
</body>
</html>
