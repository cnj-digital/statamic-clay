@push('head')
<style id="clay-cp-styles">
    .clay-cp {
        --clay-ease-out: cubic-bezier(0.23, 1, 0.32, 1);

        --clay-accent: oklch(0.66 0.185 41);
        --clay-primary: oklch(0.555 0.17 37);
        --clay-primary-hover: oklch(0.505 0.17 37);
        --clay-primary-fg: oklch(0.995 0.003 60);
        --clay-soft: oklch(0.952 0.028 45);
        --clay-soft-ink: oklch(0.45 0.14 37);
        --clay-soft-border: oklch(0.865 0.062 43);

        --clay-surface: oklch(1 0 0);
        --clay-well: oklch(0.968 0.003 290);
        --clay-well-hover: oklch(0.946 0.005 290);
        --clay-ink: oklch(0.225 0.014 285);
        --clay-ink-muted: oklch(0.49 0.014 285);
        --clay-border: oklch(0.905 0.005 290);
        --clay-input-bg: oklch(1 0 0);
        --clay-input-border: oklch(0.68 0.012 290);
        --clay-ring: oklch(0.635 0.18 40);

        --clay-leaf: oklch(0.52 0.13 158);
        --clay-leaf-dot: oklch(0.64 0.16 158);
        --clay-leaf-bg: oklch(0.955 0.032 158);
        --clay-leaf-border: oklch(0.86 0.07 158);

        --clay-danger: oklch(0.52 0.2 16);
        --clay-danger-bg: oklch(0.965 0.024 16);
        --clay-danger-border: oklch(0.87 0.065 16);

        --clay-btn-secondary-bg: oklch(0.975 0.003 290);
        --clay-btn-secondary-hover: oklch(0.942 0.005 290);
        --clay-btn-secondary-border: oklch(0.86 0.008 290);

        --clay-switch-off: oklch(0.84 0.008 290);
        --clay-switch-thumb: oklch(1 0 0);

        --clay-shadow-card:
            0 0 0 1px oklch(0.25 0.02 285 / 0.08),
            0 1px 2px oklch(0.25 0.02 285 / 0.05),
            0 12px 32px -14px oklch(0.25 0.02 285 / 0.14);
        --clay-shadow-low:
            inset 0 1px 0 oklch(1 0 0 / 0.7),
            0 0 0 1px oklch(0.25 0.02 285 / 0.08),
            0 1px 2px oklch(0.25 0.02 285 / 0.06);
        --clay-shadow-accent:
            inset 0 1px 0 oklch(1 0 0 / 0.24),
            inset 0 -1px 0 oklch(0.3 0.12 35 / 0.22),
            0 1px 3px oklch(0.4 0.13 35 / 0.28);

        color: var(--clay-ink);
        color-scheme: light;
        font-family: inherit;
        -webkit-font-smoothing: antialiased;
    }

    .clay-cp form {
        margin: 0;
    }

    html.dark .clay-cp {
        color-scheme: dark;
        --clay-accent: oklch(0.69 0.17 42);
        --clay-primary: oklch(0.71 0.155 43);
        --clay-primary-hover: oklch(0.76 0.15 44);
        --clay-primary-fg: oklch(0.18 0.032 38);
        --clay-soft: oklch(0.295 0.052 41);
        --clay-soft-ink: oklch(0.86 0.095 45);
        --clay-soft-border: oklch(0.44 0.082 41);

        --clay-surface: var(--theme-color-gray-850, oklch(0.232 0.008 285));
        --clay-well: var(--theme-color-gray-900, oklch(0.195 0.007 285));
        --clay-well-hover: var(--theme-color-gray-800, oklch(0.265 0.008 285));
        --clay-ink: oklch(0.955 0.003 290);
        --clay-ink-muted: oklch(0.72 0.01 288);
        --clay-border: oklch(1 0.004 290 / 11%);
        --clay-input-bg: var(--theme-color-gray-900, oklch(0.185 0.007 285));
        --clay-input-border: oklch(1 0.004 290 / 24%);
        --clay-ring: oklch(0.71 0.16 42);

        --clay-leaf: oklch(0.78 0.12 158);
        --clay-leaf-dot: oklch(0.72 0.15 158);
        --clay-leaf-bg: oklch(0.255 0.048 158);
        --clay-leaf-border: oklch(0.38 0.075 158);

        --clay-danger: oklch(0.76 0.15 16);
        --clay-danger-bg: oklch(0.265 0.058 16);
        --clay-danger-border: oklch(0.42 0.095 16);

        --clay-btn-secondary-bg: oklch(0.275 0.008 285);
        --clay-btn-secondary-hover: oklch(0.32 0.009 285);
        --clay-btn-secondary-border: oklch(1 0.004 290 / 14%);

        --clay-switch-off: oklch(0.36 0.009 285);
        --clay-switch-thumb: oklch(0.98 0.002 290);

        --clay-shadow-card:
            inset 0 1px 0 oklch(1 0 0 / 0.06),
            0 0 0 1px oklch(1 0 0 / 0.09),
            0 18px 40px -14px oklch(0 0 0 / 0.55);
        --clay-shadow-low:
            inset 0 1px 0 oklch(1 0 0 / 0.06),
            0 0 0 1px oklch(1 0 0 / 0.1),
            0 1px 2px oklch(0 0 0 / 0.3);
        --clay-shadow-accent:
            inset 0 1px 0 oklch(1 0 0 / 0.32),
            0 1px 3px oklch(0 0 0 / 0.42);
    }

    @media (prefers-contrast: more) {
        .clay-cp {
            --clay-ink-muted: oklch(0.34 0.014 285);
            --clay-border: oklch(0.65 0.01 290);
            --clay-input-border: oklch(0.42 0.014 290);
        }

        html.dark .clay-cp {
            --clay-ink-muted: oklch(0.86 0.008 290);
            --clay-border: oklch(1 0.004 290 / 32%);
            --clay-input-border: oklch(1 0.004 290 / 48%);
        }
    }

    html[data-contrast="increased"] .clay-cp {
        --clay-border: oklch(0.65 0.01 290);
        --clay-input-border: oklch(0.42 0.014 290);
    }

    html.dark[data-contrast="increased"] .clay-cp {
        --clay-border: oklch(1 0.004 290 / 32%);
        --clay-input-border: oklch(1 0.004 290 / 48%);
    }

    .clay-shell {
        max-width: 780px;
        margin: 0 auto;
        padding: 20px 4px 40px;
    }

    .clay-shell--narrow {
        max-width: 560px;
        padding: 28px 4px 44px;
    }

    .clay-card {
        background: var(--clay-surface);
        border: 1px solid transparent;
        border-radius: 20px;
        box-shadow: var(--clay-shadow-card);
        padding: 24px;
    }

    .clay-card--enter {
        opacity: 1;
        transform: translateY(0) scale(1);
        transition:
            opacity 240ms var(--clay-ease-out),
            transform 240ms var(--clay-ease-out);
    }

    @starting-style {
        .clay-card--enter {
            opacity: 0;
            transform: translateY(6px) scale(0.985);
        }
    }

    .clay-card + .clay-card {
        margin-top: 18px;
    }

    .clay-page-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .clay-brand-lockup {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .clay-logo-tile {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        background: var(--clay-soft);
        border: 1px solid var(--clay-soft-border);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: var(--clay-shadow-low);
    }

    .clay-logo-mark {
        width: 24px;
        height: 24px;
        display: block;
    }

    .clay-title {
        font-size: 20px;
        line-height: 1.2;
        font-weight: 600;
        letter-spacing: -0.025em;
        margin: 0;
        color: var(--clay-ink);
    }

    .clay-subtitle {
        font-size: 13.5px;
        line-height: 1.48;
        margin: 3px 0 0;
        color: var(--clay-ink-muted);
    }

    .clay-section-title {
        font-size: 15px;
        line-height: 1.3;
        font-weight: 600;
        letter-spacing: -0.015em;
        margin: 0;
        color: var(--clay-ink);
    }

    .clay-section-desc {
        font-size: 13px;
        line-height: 1.5;
        margin: 4px 0 0;
        color: var(--clay-ink-muted);
    }

    /* Handshake pair header on /cp/clay/connect */
    .clay-handshake {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 18px;
    }

    .clay-handshake-bridge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        color: var(--clay-ink-muted);
    }

    .clay-handshake-dot {
        width: 4px;
        height: 4px;
        border-radius: 9999px;
        background: var(--clay-border);
    }

    .clay-site-badge {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        height: 40px;
        padding: 0 13px 0 11px;
        border-radius: 12px;
        background: var(--clay-well);
        border: 1px solid var(--clay-border);
        font-size: 13px;
        font-weight: 500;
        color: var(--clay-ink);
        min-width: 0;
    }

    .clay-site-badge span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .clay-origin-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 2px 8px;
        border-radius: 6px;
        background: var(--clay-soft);
        border: 1px solid var(--clay-soft-border);
        color: var(--clay-soft-ink);
        font-size: 12px;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        vertical-align: baseline;
    }

    /* Status pill */
    .clay-status {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 5px 11px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: -0.005em;
        border: 1px solid var(--clay-border);
        background: var(--clay-well);
        color: var(--clay-ink-muted);
        white-space: nowrap;
    }

    .clay-status--connected {
        background: var(--clay-leaf-bg);
        border-color: var(--clay-leaf-border);
        color: var(--clay-leaf);
    }

    .clay-status-dot {
        width: 7px;
        height: 7px;
        border-radius: 9999px;
        background: currentColor;
        opacity: 0.55;
    }

    .clay-status--connected .clay-status-dot {
        background: var(--clay-leaf-dot);
        opacity: 1;
        box-shadow: 0 0 0 3px color-mix(in oklch, var(--clay-leaf-dot) 22%, transparent);
    }

    /* Alerts */
    .clay-alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px 14px;
        border-radius: 12px;
        font-size: 13px;
        line-height: 1.45;
        margin-bottom: 16px;
        border: 1px solid transparent;
    }

    .clay-alert svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .clay-alert--success {
        background: var(--clay-leaf-bg);
        border-color: var(--clay-leaf-border);
        color: var(--clay-leaf);
    }

    .clay-alert--danger {
        background: var(--clay-danger-bg);
        border-color: var(--clay-danger-border);
        color: var(--clay-danger);
    }

    /* Form fields */
    .clay-form {
        display: grid;
        gap: 18px;
    }

    .clay-field-group {
        display: grid;
        gap: 6px;
    }

    .clay-label {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        letter-spacing: -0.005em;
        color: var(--clay-ink);
    }

    .clay-hint {
        font-size: 12px;
        line-height: 1.45;
        color: var(--clay-ink-muted);
        margin: 0;
    }

    .clay-input,
    .clay-select {
        appearance: none;
        -webkit-appearance: none;
        width: 100%;
        height: 40px;
        padding: 0 12px;
        border-radius: 10px;
        border: 1px solid var(--clay-input-border);
        background: var(--clay-input-bg);
        color: var(--clay-ink);
        font-size: 13.5px;
        line-height: 1.4;
        font-family: inherit;
        transition:
            border-color 150ms ease,
            box-shadow 150ms ease,
            background-color 150ms ease;
    }

    .clay-input::placeholder {
        color: var(--clay-ink-muted);
        opacity: 0.72;
    }

    .clay-input--mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12.5px;
    }

    .clay-select-wrap {
        position: relative;
    }

    .clay-select {
        background-image: none;
        padding-right: 36px;
        cursor: pointer;
    }

    html.dark .clay-select {
        color-scheme: dark;
    }

    .clay-select-chevron {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        width: 15px;
        height: 15px;
        color: var(--clay-ink-muted);
        pointer-events: none;
    }

    @media (hover: hover) and (pointer: fine) {
        .clay-input:hover,
        .clay-select:hover {
            border-color: var(--clay-ink-muted);
        }
    }

    .clay-input:focus-visible,
    .clay-select:focus-visible {
        outline: none;
        border-color: var(--clay-ring);
        box-shadow: 0 0 0 3px color-mix(in oklch, var(--clay-ring) 22%, transparent);
    }

    /* Concentric well for capability switches (outer 14px, padding 6px, inner row 8px) */
    .clay-well {
        background: var(--clay-well);
        border: 1px solid var(--clay-border);
        border-radius: 14px;
        padding: 6px;
    }

    .clay-well-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 10px 6px;
        font-size: 11.5px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--clay-ink-muted);
    }

    .clay-cap-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 11px 10px;
        border-radius: 8px;
        cursor: pointer;
        user-select: none;
        -webkit-tap-highlight-color: transparent;
        transition: background-color 150ms ease;
    }

    @media (hover: hover) and (pointer: fine) {
        .clay-cap-row:hover {
            background: var(--clay-well-hover);
        }
    }

    .clay-cap-lead {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        min-width: 0;
    }

    .clay-cap-icon {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        background: var(--clay-surface);
        border: 1px solid var(--clay-border);
        color: var(--clay-ink-muted);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .clay-cap-icon svg {
        width: 15px;
        height: 15px;
    }

    .clay-cap-title {
        display: block;
        font-size: 13.5px;
        font-weight: 600;
        line-height: 1.3;
        color: var(--clay-ink);
    }

    .clay-cap-desc {
        display: block;
        font-size: 12px;
        line-height: 1.42;
        color: var(--clay-ink-muted);
        margin-top: 2px;
    }

    /* Tactile iOS/Apple-style toggle switch */
    .clay-switch {
        position: relative;
        display: inline-flex;
        align-items: center;
        flex-shrink: 0;
    }

    .clay-switch-input {
        position: absolute;
        opacity: 0;
        width: 38px;
        height: 22px;
        margin: 0;
        cursor: pointer;
    }

    .clay-switch-track {
        width: 38px;
        height: 22px;
        border-radius: 9999px;
        background: var(--clay-switch-off);
        padding: 2px;
        display: inline-flex;
        align-items: center;
        transition:
            background-color 160ms ease,
            box-shadow 160ms ease;
    }

    .clay-switch-thumb {
        width: 18px;
        height: 18px;
        border-radius: 9999px;
        background: var(--clay-switch-thumb);
        box-shadow: 0 1px 2px oklch(0 0 0 / 0.22);
        transform: translateX(0);
        transition: transform 180ms var(--clay-ease-out);
    }

    .clay-switch-input:checked + .clay-switch-track {
        background: var(--clay-primary);
    }

    .clay-switch-input:checked + .clay-switch-track .clay-switch-thumb {
        transform: translateX(16px);
    }

    .clay-switch-input:focus-visible + .clay-switch-track {
        box-shadow:
            0 0 0 2px var(--clay-surface),
            0 0 0 4px var(--clay-ring);
    }

    .clay-well-footer {
        padding: 10px 10px 8px;
        margin-top: 4px;
        border-top: 1px solid var(--clay-border);
    }

    /* Metadata grid on Settings */
    .clay-meta-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        margin-top: 16px;
    }

    @media (max-width: 600px) {
        .clay-meta-grid {
            grid-template-columns: 1fr;
        }
    }

    .clay-meta-item {
        background: var(--clay-well);
        border: 1px solid var(--clay-border);
        border-radius: 11px;
        padding: 10px 12px;
        min-width: 0;
    }

    .clay-meta-item--full {
        grid-column: 1 / -1;
    }

    .clay-meta-label {
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--clay-ink-muted);
    }

    .clay-meta-value {
        margin-top: 4px;
        font-size: 13px;
        font-weight: 500;
        color: var(--clay-ink);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .clay-meta-value--mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12px;
    }

    /* Secret disclosure */
    .clay-disclosure {
        margin-top: 14px;
        background: var(--clay-well);
        border: 1px solid var(--clay-border);
        border-radius: 12px;
        padding: 10px 12px;
    }

    .clay-disclosure summary {
        cursor: pointer;
        font-size: 12.5px;
        font-weight: 500;
        color: var(--clay-ink-muted);
        user-select: none;
    }

    .clay-secret-row {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 10px;
    }

    .clay-secret-code {
        flex: 1;
        min-width: 0;
        margin: 0;
        padding: 9px 11px;
        border-radius: 8px;
        background: var(--clay-surface);
        border: 1px solid var(--clay-border);
        color: var(--clay-ink);
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12px;
        overflow-x: auto;
        white-space: nowrap;
    }

    /* Buttons */
    .clay-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 4px;
    }

    .clay-actions--start {
        justify-content: flex-start;
        margin-top: 16px;
    }

    .clay-actions--split {
        justify-content: space-between;
        margin-top: 16px;
    }

    .clay-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        height: 40px;
        padding: 0 16px;
        border-radius: 10px;
        font-size: 13.5px;
        font-weight: 600;
        letter-spacing: -0.01em;
        line-height: 1;
        text-decoration: none;
        cursor: pointer;
        border: 1px solid transparent;
        -webkit-tap-highlight-color: transparent;
        user-select: none;
        transition:
            transform 160ms var(--clay-ease-out),
            background-color 150ms ease,
            border-color 150ms ease,
            box-shadow 150ms ease,
            color 150ms ease;
    }

    .clay-btn--sm {
        height: 34px;
        padding: 0 12px;
        font-size: 12.5px;
        border-radius: 8px;
    }

    .clay-btn svg {
        width: 15px;
        height: 15px;
        flex-shrink: 0;
    }

    .clay-btn:active {
        transform: scale(0.97);
    }

    .clay-btn:focus-visible {
        outline: none;
        box-shadow:
            0 0 0 2px var(--clay-surface),
            0 0 0 4px var(--clay-ring);
    }

    .clay-btn--primary {
        background: var(--clay-primary);
        color: var(--clay-primary-fg);
        box-shadow: var(--clay-shadow-accent);
    }

    @media (hover: hover) and (pointer: fine) {
        .clay-btn--primary:hover {
            background: var(--clay-primary-hover);
        }
    }

    .clay-btn--secondary {
        background: var(--clay-btn-secondary-bg);
        color: var(--clay-ink);
        border-color: var(--clay-btn-secondary-border);
        box-shadow: var(--clay-shadow-low);
    }

    @media (hover: hover) and (pointer: fine) {
        .clay-btn--secondary:hover {
            background: var(--clay-btn-secondary-hover);
        }
    }

    .clay-btn--danger {
        background: var(--clay-danger-bg);
        color: var(--clay-danger);
        border-color: var(--clay-danger-border);
    }

    @media (hover: hover) and (pointer: fine) {
        .clay-btn--danger:hover {
            background: color-mix(in oklch, var(--clay-danger) 14%, var(--clay-surface));
        }
    }

    .clay-divider {
        height: 1px;
        background: var(--clay-border);
        margin: 18px 0;
    }

    @media (prefers-reduced-motion: reduce) {
        .clay-card--enter,
        .clay-btn,
        .clay-switch-track,
        .clay-switch-thumb,
        .clay-input,
        .clay-select,
        .clay-cap-row {
            transition-duration: 0.01ms !important;
        }

        .clay-btn:active {
            transform: none;
        }
    }
</style>
@endpush
