@extends('statamic::layout')

@section('title', 'Connect to Clay')

@include('clay::cp.partials.styles')

@section('content')
    @php
        $clayHost = parse_url($clayUrl, PHP_URL_HOST) ?: $clayUrl;
        $siteHost = parse_url($siteUrl, PHP_URL_HOST) ?: $siteUrl;
    @endphp

    <div class="clay-cp">
        <div class="clay-shell clay-shell--narrow">
            <div class="clay-card clay-card--enter">
                <div class="clay-handshake">
                    <span class="clay-logo-tile">
                        @include('clay::cp.partials.logo', ['uid' => 'connect'])
                    </span>

                    <span class="clay-handshake-bridge" aria-hidden="true">
                        <span class="clay-handshake-dot"></span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M8 7h12m0 0-4-4m4 4-4 4" />
                            <path d="M16 17H4m0 0 4 4m-4-4 4-4" />
                        </svg>
                        <span class="clay-handshake-dot"></span>
                    </span>

                    <span class="clay-site-badge" title="{{ $siteUrl }}">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M3.6 9h16.8M3.6 15h16.8M12 3a14.5 14.5 0 0 1 0 18M12 3a14.5 14.5 0 0 0 0 18" />
                        </svg>
                        <span>{{ $siteHost }}</span>
                    </span>
                </div>

                <h1 class="clay-title">Connect this site to Clay?</h1>
                <p class="clay-subtitle">
                    <strong>{{ $clayHost }}</strong>
                    @if ($projectName)
                        <span class="clay-origin-pill">{{ $projectName }}</span>
                    @endif
                    wants to pair with this Statamic site and exchange an encrypted API key automatically.
                </p>

                <div class="clay-divider"></div>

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

                <form method="POST" action="{{ cp_route('clay.connect.store') }}" class="clay-form">
                    @csrf
                    <input type="hidden" name="clay_url" value="{{ $clayUrl }}" />
                    <input type="hidden" name="token" value="{{ $token }}" />
                    @if ($projectName)
                        <input type="hidden" name="project_name" value="{{ $projectName }}" />
                    @endif
                    @if ($returnUrl)
                        <input type="hidden" name="return_url" value="{{ $returnUrl }}" />
                    @endif

                    <div class="clay-field-group">
                        <label for="clay-site-url" class="clay-label">This Statamic site's public URL</label>
                        <input
                            id="clay-site-url"
                            type="url"
                            name="site_url"
                            value="{{ old('site_url', $siteUrl) }}"
                            required
                            class="clay-input clay-input--mono"
                        />
                    </div>

                    <div class="clay-well">
                        <div class="clay-well-header">
                            <span>Enabled capabilities</span>
                        </div>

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
                                    <span class="clay-cap-desc">Generate ephemeral in-memory preview tokens without saving changes.</span>
                                </span>
                            </span>
                            <span class="clay-switch">
                                <input
                                    type="checkbox"
                                    name="preview_enabled"
                                    value="1"
                                    class="clay-switch-input"
                                    @checked(old('preview_enabled', $capabilities['preview']))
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
                                    <span class="clay-cap-title">Read Live Entries &amp; Blueprints</span>
                                    <span class="clay-cap-desc">Inspect current field values and blueprint schemas before proposing edits.</span>
                                </span>
                            </span>
                            <span class="clay-switch">
                                <input
                                    type="checkbox"
                                    name="entry_read_enabled"
                                    value="1"
                                    class="clay-switch-input"
                                    @checked(old('entry_read_enabled', $capabilities['entry_read']))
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
                                    <span class="clay-cap-title">Apply Confirmed Content Updates</span>
                                    <span class="clay-cap-desc">Push approved edits with blueprint validation, conflict checks, and rollback.</span>
                                </span>
                            </span>
                            <span class="clay-switch">
                                <input
                                    type="checkbox"
                                    name="apply_enabled"
                                    value="1"
                                    class="clay-switch-input"
                                    @checked(old('apply_enabled', $capabilities['apply']))
                                />
                                <span class="clay-switch-track" aria-hidden="true">
                                    <span class="clay-switch-thumb"></span>
                                </span>
                            </span>
                        </label>

                        <div class="clay-well-footer">
                            <div class="clay-field-group">
                                <label for="clay-apply-mode" class="clay-label">Apply Mode</label>
                                <div class="clay-select-wrap">
                                    <select id="clay-apply-mode" name="apply_mode" class="clay-select">
                                        <option value="auto" @selected(old('apply_mode', $capabilities['apply_mode']) === 'auto')>Auto (Draft if Revisions enabled, else Publish)</option>
                                        <option value="publish" @selected(old('apply_mode', $capabilities['apply_mode']) === 'publish')>Always Publish directly</option>
                                        <option value="draft" @selected(old('apply_mode', $capabilities['apply_mode']) === 'draft')>Always Save as Working Copy (Draft)</option>
                                    </select>
                                    <svg class="clay-select-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m6 9 6 6 6-6" />
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="clay-actions">
                        <a href="{{ cp_route('clay.index') }}" class="clay-btn clay-btn--secondary">Cancel</a>
                        <button type="submit" class="clay-btn clay-btn--primary">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 6 9 17l-5-5" />
                            </svg>
                            <span>Approve &amp; Connect</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
