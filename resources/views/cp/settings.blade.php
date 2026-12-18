@extends('statamic::layout')

@section('title', 'Clay')

@include('clay::cp.partials.styles')

@section('content')
    <div class="clay-cp">
        <div class="clay-shell">
            <div class="clay-page-header">
                <div class="clay-brand-lockup">
                    <span class="clay-logo-tile">
                        @include('clay::cp.partials.logo', ['uid' => 'settings'])
                    </span>
                    <div>
                        <h1 class="clay-title">Clay Integration</h1>
                        <p class="clay-subtitle">
                            Instant live previews, live entry inspection, and confirmed content updates.
                        </p>
                    </div>
                </div>

                <span class="clay-status {{ $connected ? 'clay-status--connected' : '' }}">
                    <span class="clay-status-dot" aria-hidden="true"></span>
                    <span>{{ $connected ? 'Connected' : 'Not connected' }}</span>
                </span>
            </div>

            @if (session('success'))
                <div class="clay-alert clay-alert--success" role="status">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="m9 12 2 2 4-4" />
                    </svg>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if ($errors->any())
                <div class="clay-alert clay-alert--danger" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 8v5M12 16.5h.01" />
                    </svg>
                    <div>
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="clay-card">
                <h2 class="clay-section-title">Connection</h2>
                <p class="clay-section-desc">
                    @if ($connected)
                        This Statamic site is paired with Clay and authenticating requests with a private shared secret.
                    @else
                        Start from Clay (<strong>Project Settings → Connect Statamic</strong>) for 1-click browser pairing, or paste a one-time pairing token below.
                    @endif
                </p>

                @if ($connected)
                    <div class="clay-meta-grid">
                        <div class="clay-meta-item {{ ! $clayUrl && ! $projectName && ! $connectedAt ? 'clay-meta-item--full' : '' }}">
                            <div class="clay-meta-label">Site URL</div>
                            <div class="clay-meta-value clay-meta-value--mono" title="{{ $siteUrl }}">{{ $siteUrl }}</div>
                        </div>

                        @if ($clayUrl)
                            <div class="clay-meta-item">
                                <div class="clay-meta-label">Clay Instance</div>
                                <div class="clay-meta-value clay-meta-value--mono" title="{{ $clayUrl }}">{{ $clayUrl }}</div>
                            </div>
                        @endif

                        @if ($projectName)
                            <div class="clay-meta-item">
                                <div class="clay-meta-label">Project</div>
                                <div class="clay-meta-value">{{ $projectName }}</div>
                            </div>
                        @endif

                        @if ($connectedAt)
                            <div class="clay-meta-item">
                                <div class="clay-meta-label">Connected At</div>
                                <div class="clay-meta-value clay-meta-value--mono">{{ $connectedAt }}</div>
                            </div>
                        @endif

                        <div class="clay-meta-item clay-meta-item--full">
                            <div class="clay-meta-label">Secret Source</div>
                            <div class="clay-meta-value">
                                {{ $usingEnvSecret ? 'CLAY_SECRET environment variable' : 'Encrypted storage (storage/app/clay/connection.json)' }}
                            </div>
                        </div>
                    </div>

                    @if ($secret)
                        <details class="clay-disclosure">
                            <summary>Show secret / env var (for multi-server deploys)</summary>
                            <div class="clay-secret-row">
                                <pre id="clay-secret-env" class="clay-secret-code">CLAY_SECRET={{ $secret }}</pre>
                                <button
                                    type="button"
                                    class="clay-btn clay-btn--secondary clay-btn--sm"
                                    onclick="(function(btn){const text=document.getElementById('clay-secret-env')?.textContent||'';if(navigator.clipboard&&text){navigator.clipboard.writeText(text).then(function(){const orig=btn.textContent;btn.textContent='Copied';setTimeout(function(){btn.textContent=orig;},1800);});}})(this)"
                                >Copy</button>
                            </div>
                        </details>
                    @endif

                    @unless ($usingEnvSecret)
                        <div class="clay-actions clay-actions--start">
                            <form method="POST" action="{{ cp_route('clay.rotate') }}">
                                @csrf
                                <button type="submit" class="clay-btn clay-btn--secondary clay-btn--sm">Rotate secret</button>
                            </form>
                            <form method="POST" action="{{ cp_route('clay.disconnect') }}" onsubmit="return confirm('Disconnect this site from Clay?');">
                                @csrf
                                <button type="submit" class="clay-btn clay-btn--danger clay-btn--sm">Disconnect</button>
                            </form>
                        </div>
                    @endunless
                @else
                    <div class="clay-divider"></div>

                    <form method="POST" action="{{ cp_route('clay.pair') }}" class="clay-form">
                        @csrf
                        <div class="clay-field-group">
                            <label for="clay-manual-url" class="clay-label">Clay URL</label>
                            <input
                                id="clay-manual-url"
                                type="url"
                                name="clay_url"
                                value="{{ old('clay_url') }}"
                                placeholder="https://clay.example.com"
                                required
                                class="clay-input clay-input--mono"
                            />
                        </div>

                        <div class="clay-field-group">
                            <label for="clay-manual-token" class="clay-label">One-time pairing token</label>
                            <input
                                id="clay-manual-token"
                                type="text"
                                name="pairing_token"
                                value="{{ old('pairing_token') }}"
                                placeholder="Paste token from Clay"
                                required
                                class="clay-input clay-input--mono"
                            />
                        </div>

                        <div class="clay-field-group">
                            <label for="clay-manual-site" class="clay-label">Public URL of this Statamic site</label>
                            <input
                                id="clay-manual-site"
                                type="url"
                                name="site_url"
                                value="{{ old('site_url', $siteUrl) }}"
                                class="clay-input clay-input--mono"
                            />
                        </div>

                        <div class="clay-actions clay-actions--start" style="margin-top: 2px;">
                            <button type="submit" class="clay-btn clay-btn--primary">Connect to Clay</button>
                        </div>
                    </form>
                @endif
            </div>

            <div class="clay-card">
                <h2 class="clay-section-title">Capabilities</h2>
                <p class="clay-section-desc">
                    Control what Clay is allowed to do on this site. Changes take effect immediately.
                </p>

                <form method="POST" action="{{ cp_route('clay.settings.update') }}" class="clay-form" style="margin-top: 16px;">
                    @csrf

                    <div class="clay-well">
                        <label class="clay-cap-row">
                            <span class="clay-cap-lead">
                                <span class="clay-cap-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M2 12s3.5-6.5 10-6.5S22 12 22 12s-3.5 6.5-10 6.5S2 12 2 12Z" />
                                        <circle cx="12" cy="12" r="2.75" />
                                    </svg>
                                </span>
                                <span>
                                    <span class="clay-cap-title">Live Preview</span>
                                    <span class="clay-cap-desc">Allow Clay to generate ephemeral in-memory Statamic Live Preview tokens.</span>
                                </span>
                            </span>
                            <span class="clay-switch">
                                <input
                                    type="checkbox"
                                    name="preview_enabled"
                                    value="1"
                                    class="clay-switch-input"
                                    @checked($capabilities['preview'])
                                />
                                <span class="clay-switch-track" aria-hidden="true">
                                    <span class="clay-switch-thumb"></span>
                                </span>
                            </span>
                        </label>

                        <label class="clay-cap-row">
                            <span class="clay-cap-lead">
                                <span class="clay-cap-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 6h16M4 12h10M4 18h14" />
                                    </svg>
                                </span>
                                <span>
                                    <span class="clay-cap-title">Read Entries &amp; Blueprints</span>
                                    <span class="clay-cap-desc">Allow Clay to inspect live entry fields and blueprint schemas (including database-backed content).</span>
                                </span>
                            </span>
                            <span class="clay-switch">
                                <input
                                    type="checkbox"
                                    name="entry_read_enabled"
                                    value="1"
                                    class="clay-switch-input"
                                    @checked($capabilities['entry_read'])
                                />
                                <span class="clay-switch-track" aria-hidden="true">
                                    <span class="clay-switch-thumb"></span>
                                </span>
                            </span>
                        </label>

                        <label class="clay-cap-row">
                            <span class="clay-cap-lead">
                                <span class="clay-cap-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z" />
                                        <path d="m9 12 2 2 4-4" />
                                    </svg>
                                </span>
                                <span>
                                    <span class="clay-cap-title">Remote Content Updates</span>
                                    <span class="clay-cap-desc">Allow confirmed field updates via /api/clay/apply with blueprint validation and conflict checks.</span>
                                </span>
                            </span>
                            <span class="clay-switch">
                                <input
                                    type="checkbox"
                                    name="apply_enabled"
                                    value="1"
                                    class="clay-switch-input"
                                    @checked($capabilities['apply'])
                                />
                                <span class="clay-switch-track" aria-hidden="true">
                                    <span class="clay-switch-thumb"></span>
                                </span>
                            </span>
                        </label>

                        <div class="clay-well-footer">
                            <div class="clay-field-group" style="max-width: 360px;">
                                <label for="clay-settings-apply-mode" class="clay-label">Apply Mode</label>
                                <div class="clay-select-wrap">
                                    <select id="clay-settings-apply-mode" name="apply_mode" class="clay-select">
                                        <option value="auto" @selected($capabilities['apply_mode'] === 'auto')>Auto (Draft if Revisions enabled, else Publish)</option>
                                        <option value="publish" @selected($capabilities['apply_mode'] === 'publish')>Always Publish directly</option>
                                        <option value="draft" @selected($capabilities['apply_mode'] === 'draft')>Always Save as Working Copy (Draft)</option>
                                    </select>
                                    <svg class="clay-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m6 9 6 6 6-6" />
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="clay-actions">
                        <button type="submit" class="clay-btn clay-btn--primary">Save capabilities</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
