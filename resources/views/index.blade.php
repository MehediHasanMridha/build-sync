<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Build Sync</title>
    <style>
        :root {
            color-scheme: light dark;
            --bg: #f6f7f9;
            --panel: #ffffff;
            --border: #e2e5ea;
            --text: #16181d;
            --muted: #6b7280;
            --accent: #3b5bdb;
            --accent-text: #ffffff;
            --ok-bg: #ecfdf3; --ok-border: #a7e8c0; --ok-text: #15683b;
            --bad-bg: #fef2f2; --bad-border: #f3b7b7; --bad-text: #a4262c;
            --warn-bg: #fffbeb; --warn-border: #f3dfa2; --warn-text: #8a6100;
            --code-bg: #f2f3f5;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #14161a;
                --panel: #1c1f25;
                --border: #2c313a;
                --text: #e8eaed;
                --muted: #9aa2b1;
                --accent: #6c8cff;
                --accent-text: #0d1017;
                --ok-bg: #14291d; --ok-border: #245c39; --ok-text: #7ee2a8;
                --bad-bg: #2a1618; --bad-border: #6b2a2e; --bad-text: #f5a5a8;
                --warn-bg: #2a2313; --warn-border: #6b5820; --warn-text: #f0d38a;
                --code-bg: #242830;
            }
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 2.5rem 1.25rem 4rem;
            background: var(--bg);
            color: var(--text);
            font: 15px/1.55 ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }

        .wrap { max-width: 720px; margin: 0 auto; }

        h1 { margin: 0 0 .35rem; font-size: 1.5rem; letter-spacing: -.015em; }
        h2 { margin: 0 0 .75rem; font-size: .8rem; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); }

        .sub { margin: 0 0 1.75rem; color: var(--muted); font-size: .9rem; }
        .sub code { background: var(--code-bg); padding: .1rem .35rem; border-radius: 4px; font-size: .85em; }

        .panel {
            background: var(--panel);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 1.25rem;
            margin-bottom: 1.25rem;
        }

        label { display: block; font-weight: 600; font-size: .85rem; margin-bottom: .35rem; }

        .hint { color: var(--muted); font-size: .8rem; margin: .4rem 0 0; }

        input[type="url"], input[type="text"], input[type="password"] {
            width: 100%;
            padding: .6rem .7rem;
            font: inherit;
            font-size: .92rem;
            color: var(--text);
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 7px;
        }

        input:focus { outline: 2px solid var(--accent); outline-offset: 1px; border-color: transparent; }

        .field + .field { margin-top: 1.1rem; }

        .check { display: flex; align-items: flex-start; gap: .5rem; margin-top: 1.1rem; }
        .check input { margin: .2rem 0 0; }
        .check label { margin: 0; font-weight: 600; font-size: .85rem; }
        .check .hint { margin: .15rem 0 0; }

        .presets { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .55rem; }

        .preset {
            font: inherit;
            font-size: .78rem;
            padding: .25rem .6rem;
            color: var(--muted);
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 999px;
            cursor: pointer;
        }

        .preset:hover { color: var(--text); border-color: var(--accent); }

        button.submit {
            margin-top: 1.4rem;
            padding: .6rem 1.15rem;
            font: inherit;
            font-weight: 600;
            font-size: .9rem;
            color: var(--accent-text);
            background: var(--accent);
            border: 0;
            border-radius: 7px;
            cursor: pointer;
        }

        button.submit:disabled { opacity: .6; cursor: progress; }

        .note {
            padding: .7rem .85rem;
            border: 1px solid;
            border-radius: 8px;
            font-size: .87rem;
            margin-bottom: 1.25rem;
        }

        .note.ok   { background: var(--ok-bg);   border-color: var(--ok-border);   color: var(--ok-text); }
        .note.bad  { background: var(--bad-bg);  border-color: var(--bad-border);  color: var(--bad-text); }
        .note.warn { background: var(--warn-bg); border-color: var(--warn-border); color: var(--warn-text); }

        .counts {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(105px, 1fr));
            gap: .6rem;
            margin: 0;
        }

        .count {
            background: var(--bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: .6rem .7rem;
        }

        .count b { display: block; font-size: 1.35rem; font-weight: 650; line-height: 1.2; }
        .count span { font-size: .72rem; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; }

        dl.facts { margin: 0; display: grid; grid-template-columns: max-content 1fr; gap: .4rem .9rem; }
        dl.facts dt { font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
        dl.facts dd { margin: 0; font-size: .87rem; overflow-wrap: anywhere; }
        dl.facts dd code { background: var(--code-bg); padding: .05rem .3rem; border-radius: 4px; font-size: .85em; }

        ul.plain { list-style: none; margin: 0; padding: 0; }
        ul.plain li { font-size: .87rem; margin-bottom: .3rem; }
    </style>
</head>
<body>
<div class="wrap">

    <h1>Build Sync</h1>
    <p class="sub">
        Pull the compiled front-end from a base install into this one.
        Installing into <code>public/{{ $buildPath }}</code>.
    </p>

    @unless ($buildId)
        <div class="note warn">
            This install has no compiled build yet. A sync will create
            <code>public/{{ $buildPath }}</code> from the base — nothing here is at risk.
        </div>
    @endunless

    @if (config('build-sync.build.protected', true) && ! $tokenConfigured)
        <div class="note warn">
            No <code>BUILD_SYNC_TOKEN</code> is set on this install, so its own build endpoints refuse every request.
            You can still pull <em>from</em> a base by entering that base's token below.
        </div>
    @endif

    @unless (config('build-sync.ui.protected', true))
        <div class="note warn">
            This screen is unprotected — set <code>BUILD_SYNC_UI_PROTECTED=true</code> before exposing this install.
        </div>
    @endunless

    @if ($errors->any())
        <div class="note bad">
            <ul class="plain">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($result)
        <div class="note {{ $result['success'] ? 'ok' : 'bad' }}">
            {{ $result['message'] }}
            @if (! empty($result['base_url']))
                <br><small>Base: {{ $result['base_url'] }}</small>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('build-sync.run') }}" class="panel" id="sync-form">
        @csrf

        <div class="field">
            <label for="base_url">Base URL</label>
            <input type="url" id="base_url" name="base_url" required
                   placeholder="https://base-project.test"
                   value="{{ old('base_url', $lastBaseUrl) }}">
            <p class="hint">
                The install to copy the build from. Its manifest and archive endpoints
                (<code>/{{ ltrim(config('build-sync.build.manifest_path', 'api/build-manifest'), '/') }}</code>,
                <code>/{{ ltrim(config('build-sync.build.archive_path', 'api/build-archive'), '/') }}</code>) are appended automatically.
            </p>

            @if (! empty($bases))
                <div class="presets">
                    @foreach ($bases as $base)
                        <button type="button" class="preset" data-url="{{ $base['url'] }}">{{ $base['label'] ?? $base['url'] }}</button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="field">
            <label for="token">Sync token <span style="font-weight:400;color:var(--muted)">— optional</span></label>
            <input type="password" id="token" name="token" autocomplete="off"
                   placeholder="{{ $tokenConfigured ? 'Using this install’s configured token' : 'The base install’s BUILD_SYNC_TOKEN' }}">
            <p class="hint">Leave blank to use this install's configured token. Fill it in when the base uses a different one.</p>
        </div>

        <div class="check">
            <input type="checkbox" id="force" name="force" value="1">
            <div>
                <label for="force">Download even if the build looks current</label>
                <p class="hint">For when the local build is damaged rather than out of date.</p>
            </div>
        </div>

        <button type="submit" class="submit">Sync build from base</button>
    </form>

    @if ($result && $result['success'] && $result['changed'])
        <div class="panel">
            <h2>What landed</h2>

            <div class="counts">
                <div class="count"><b>{{ $result['files'] }}</b><span>Files installed</span></div>
                <div class="count"><b>{{ \Readymate\BuildSync\Actions\SyncBuildFromBase::humanSize($result['size']) }}</b><span>Downloaded</span></div>
            </div>
        </div>
    @endif

    <div class="panel">
        <h2>This install</h2>

        <dl class="facts">
            <dt>Build</dt>
            <dd>
                @if ($buildId)
                    <code>{{ substr($buildId, 0, 12) }}</code>
                @else
                    Not compiled
                @endif
            </dd>

            <dt>Last sync</dt>
            <dd>
                @if ($lastSyncedAt)
                    {{ $lastSyncedAt }}
                    @if ($lastSyncedId && $lastSyncedId !== $buildId)
                        <br><small>The build on disk has changed since — a local <code>npm run build</code>, most likely.</small>
                    @endif
                @else
                    Never synced from a base
                @endif
            </dd>
        </dl>
    </div>

    <p class="sub" style="margin:0">
        The whole build travels as one zip and is unpacked to a staging directory first, so the live build is only ever
        swapped once the new one has fully arrived — and is restored if the swap fails.
    </p>

</div>

<script>
    document.querySelectorAll('.preset').forEach(function (button) {
        button.addEventListener('click', function () {
            document.getElementById('base_url').value = button.dataset.url;
        });
    });

    document.getElementById('sync-form').addEventListener('submit', function (event) {
        var button = event.target.querySelector('button.submit');

        // Deferred: disabling a submit button inside its own submit handler
        // cancels the submission in some browsers.
        setTimeout(function () {
            button.disabled = true;
            button.textContent = 'Syncing…';
        }, 0);
    });
</script>
</body>
</html>
