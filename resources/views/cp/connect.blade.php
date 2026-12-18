@extends('statamic::layout')

@section('title', 'Connect to Clay')

@section('content')
    <div style="max-width: 560px; margin: 32px auto; padding: 0 12px;">
        <div class="card" style="padding: 24px; border-radius: 14px; border: 1px solid rgba(15, 23, 42, 0.12);">
            <h1 style="font-size: 20px; font-weight: 600; margin: 0 0 6px;">Connect this site to Clay?</h1>
            <p style="font-size: 13px; opacity: 0.75; margin: 0 0 18px;">
                <strong>{{ $clayUrl }}</strong>
                @if ($projectName)
                    (project: <strong>{{ $projectName }}</strong>)
                @endif
                wants to pair with this Statamic site and exchange a private API key automatically.
            </p>

            @if ($errors->any())
                <div style="margin-bottom: 16px; padding: 12px 14px; border-radius: 8px; background: rgba(239, 68, 68, 0.1); color: #991b1b; font-size: 13px; border: 1px solid rgba(239, 68, 68, 0.25);">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ cp_route('clay.connect.store') }}" style="display: grid; gap: 14px;">
                @csrf
                <input type="hidden" name="clay_url" value="{{ $clayUrl }}" />
                <input type="hidden" name="token" value="{{ $token }}" />
                @if ($projectName)
                    <input type="hidden" name="project_name" value="{{ $projectName }}" />
                @endif
                @if ($returnUrl)
                    <input type="hidden" name="return_url" value="{{ $returnUrl }}" />
                @endif

                <div>
                    <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 4px;">This Statamic site's public URL</label>
                    <input type="url" name="site_url" value="{{ old('site_url', $siteUrl) }}" required class="input-text" style="width: 100%;" />
                </div>

                <div style="display: grid; gap: 10px; padding: 14px; border-radius: 10px; background: rgba(15, 23, 42, 0.04);">
                    <div style="font-size: 12px; font-weight: 600; opacity: 0.75;">Enabled capabilities</div>

                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; cursor: pointer;">
                        <input type="checkbox" name="preview_enabled" value="1" @checked(old('preview_enabled', $capabilities['preview'])) />
                        <span>Live Preview</span>
                    </label>

                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; cursor: pointer;">
                        <input type="checkbox" name="entry_read_enabled" value="1" @checked(old('entry_read_enabled', $capabilities['entry_read'])) />
                        <span>Read Live Entries &amp; Blueprints</span>
                    </label>

                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; cursor: pointer;">
                        <input type="checkbox" name="apply_enabled" value="1" @checked(old('apply_enabled', $capabilities['apply'])) />
                        <span>Apply Confirmed Content Updates</span>
                    </label>

                    <div>
                        <label style="display: block; font-size: 12px; font-weight: 600; margin: 6px 0 4px;">Apply Mode</label>
                        <select name="apply_mode" class="input-text" style="width: 100%;">
                            <option value="auto" @selected(old('apply_mode', $capabilities['apply_mode']) === 'auto')>Auto (Draft if Revisions enabled, else Publish)</option>
                            <option value="publish" @selected(old('apply_mode', $capabilities['apply_mode']) === 'publish')>Always Publish directly</option>
                            <option value="draft" @selected(old('apply_mode', $capabilities['apply_mode']) === 'draft')>Always Save as Working Copy (Draft)</option>
                        </select>
                    </div>
                </div>

                <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; margin-top: 6px;">
                    <a href="{{ cp_route('clay.index') }}" class="btn">Cancel</a>
                    <button type="submit" class="btn-primary">Approve &amp; Connect</button>
                </div>
            </form>
        </div>
    </div>
@endsection
