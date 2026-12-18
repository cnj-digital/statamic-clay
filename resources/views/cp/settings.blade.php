@extends('statamic::layout')

@section('title', 'Clay')

@section('content')
    <div style="max-width: 760px; margin: 0 auto; padding: 24px 0;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;">
            <div>
                <h1 style="font-size: 22px; font-weight: 600; margin: 0;">Clay Integration</h1>
                <p style="margin: 4px 0 0; opacity: 0.72; font-size: 13px;">
                    Connect this Statamic site to Clay for instant live previews, entry inspection, and confirmed content updates.
                </p>
            </div>
            <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 9999px; font-size: 12px; font-weight: 500; background: {{ $connected ? 'rgba(16, 185, 129, 0.14)' : 'rgba(148, 163, 184, 0.18)' }}; color: {{ $connected ? '#047857' : '#475569' }};">
                <span style="width: 7px; height: 7px; border-radius: 9999px; background: {{ $connected ? '#10b981' : '#94a3b8' }};"></span>
                {{ $connected ? 'Connected' : 'Not connected' }}
            </span>
        </div>

        @if (session('success'))
            <div style="margin-bottom: 16px; padding: 12px 14px; border-radius: 8px; background: rgba(16, 185, 129, 0.12); color: #065f46; font-size: 13px; border: 1px solid rgba(16, 185, 129, 0.25);">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div style="margin-bottom: 16px; padding: 12px 14px; border-radius: 8px; background: rgba(239, 68, 68, 0.1); color: #991b1b; font-size: 13px; border: 1px solid rgba(239, 68, 68, 0.25);">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="card" style="padding: 20px; border-radius: 12px; margin-bottom: 20px; border: 1px solid rgba(15, 23, 42, 0.1);">
            <h2 style="font-size: 15px; font-weight: 600; margin: 0 0 12px;">Connection Status</h2>

            @if ($connected)
                <div style="display: grid; gap: 8px; font-size: 13px; margin-bottom: 16px;">
                    <div><strong>Site URL:</strong> <code>{{ $siteUrl }}</code></div>
                    @if ($clayUrl)
                        <div><strong>Clay URL:</strong> <code>{{ $clayUrl }}</code></div>
                    @endif
                    @if ($projectName)
                        <div><strong>Project:</strong> {{ $projectName }}</div>
                    @endif
                    @if ($connectedAt)
                        <div><strong>Connected at:</strong> {{ $connectedAt }}</div>
                    @endif
                    <div>
                        <strong>Secret source:</strong>
                        {{ $usingEnvSecret ? 'CLAY_SECRET environment variable' : 'Encrypted storage (storage/app/clay/connection.json)' }}
                    </div>
                </div>

                @if ($secret)
                    <details style="margin-bottom: 16px; font-size: 12px;">
                        <summary style="cursor: pointer; font-weight: 500;">Show secret / env var (for multi-server deploys)</summary>
                        <pre style="margin-top: 8px; padding: 10px 12px; border-radius: 8px; background: rgba(15, 23, 42, 0.06); overflow-x: auto;">CLAY_SECRET={{ $secret }}</pre>
                    </details>
                @endif

                <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                    @unless ($usingEnvSecret)
                        <form method="POST" action="{{ cp_route('clay.rotate') }}">
                            @csrf
                            <button type="submit" class="btn">Rotate secret</button>
                        </form>
                        <form method="POST" action="{{ cp_route('clay.disconnect') }}" onsubmit="return confirm('Disconnect this site from Clay?');">
                            @csrf
                            <button type="submit" class="btn-danger">Disconnect</button>
                        </form>
                    @endunless
                </div>
            @else
                <p style="font-size: 13px; opacity: 0.78; margin: 0 0 14px;">
                    Start from Clay (<strong>Project Settings → Connect Statamic</strong>) for 1-click browser pairing, or paste a pairing token below.
                </p>

                <form method="POST" action="{{ cp_route('clay.pair') }}" style="display: grid; gap: 12px;">
                    @csrf
                    <div>
                        <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Clay URL</label>
                        <input type="url" name="clay_url" value="{{ old('clay_url') }}" placeholder="https://clay.example.com" required class="input-text" style="width: 100%;" />
                    </div>
                    <div>
                        <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">One-time pairing token</label>
                        <input type="text" name="pairing_token" value="{{ old('pairing_token') }}" placeholder="Paste token from Clay" required class="input-text" style="width: 100%;" />
                    </div>
                    <div>
                        <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Public URL of this Statamic site</label>
                        <input type="url" name="site_url" value="{{ old('site_url', $siteUrl) }}" class="input-text" style="width: 100%;" />
                    </div>
                    <div>
                        <button type="submit" class="btn-primary">Connect to Clay</button>
                    </div>
                </form>
            @endif
        </div>

        <div class="card" style="padding: 20px; border-radius: 12px; border: 1px solid rgba(15, 23, 42, 0.1);">
            <h2 style="font-size: 15px; font-weight: 600; margin: 0 0 4px;">Capabilities</h2>
            <p style="font-size: 13px; opacity: 0.72; margin: 0 0 16px;">
                Toggle what Clay is allowed to do on this site. Changes take effect immediately without restarting PHP.
            </p>

            <form method="POST" action="{{ cp_route('clay.settings.update') }}" style="display: grid; gap: 14px;">
                @csrf

                <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer;">
                    <input type="checkbox" name="preview_enabled" value="1" @checked($capabilities['preview']) style="margin-top: 3px;" />
                    <span>
                        <strong style="display: block; font-size: 13px;">Live Preview</strong>
                        <span style="font-size: 12px; opacity: 0.72;">Allow Clay to generate ephemeral in-memory Statamic Live Preview tokens.</span>
                    </span>
                </label>

                <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer;">
                    <input type="checkbox" name="entry_read_enabled" value="1" @checked($capabilities['entry_read']) style="margin-top: 3px;" />
                    <span>
                        <strong style="display: block; font-size: 13px;">Read Entries &amp; Blueprints</strong>
                        <span style="font-size: 12px; opacity: 0.72;">Allow Clay to inspect live entry fields and blueprint schemas (including database-backed content).</span>
                    </span>
                </label>

                <label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer;">
                    <input type="checkbox" name="apply_enabled" value="1" @checked($capabilities['apply']) style="margin-top: 3px;" />
                    <span>
                        <strong style="display: block; font-size: 13px;">Remote Content Updates</strong>
                        <span style="font-size: 12px; opacity: 0.72;">Allow confirmed field updates from Clay via /api/clay/apply with blueprint validation and conflict checks.</span>
                    </span>
                </label>

                <div style="max-width: 280px;">
                    <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">Apply Mode</label>
                    <select name="apply_mode" class="input-text" style="width: 100%;">
                        <option value="auto" @selected($capabilities['apply_mode'] === 'auto')>Auto (Draft if Revisions enabled, else Publish)</option>
                        <option value="publish" @selected($capabilities['apply_mode'] === 'publish')>Always Publish directly</option>
                        <option value="draft" @selected($capabilities['apply_mode'] === 'draft')>Always Save as Working Copy (Draft)</option>
                    </select>
                </div>

                <div>
                    <button type="submit" class="btn-primary">Save capabilities</button>
                </div>
            </form>
        </div>
    </div>
@endsection
