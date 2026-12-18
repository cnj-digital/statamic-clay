@php($uid = $uid ?? 'a')
<svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 64 64"
    fill="none"
    stroke-linecap="round"
    aria-hidden="true"
    class="{{ $class ?? 'clay-logo-mark' }}"
>
    <defs>
        <linearGradient id="clay-grad-{{ $uid }}" x1="22" y1="3" x2="36" y2="61" gradientUnits="userSpaceOnUse">
            <stop stop-color="#ff955e" />
            <stop offset="1" stop-color="#f76f38" />
        </linearGradient>
        <filter id="clay-blur-{{ $uid }}" x="-8" y="-8" width="80" height="80" filterUnits="userSpaceOnUse">
            <feGaussianBlur stdDeviation="1.5" />
        </filter>
        <mask id="clay-mask-{{ $uid }}" maskUnits="userSpaceOnUse" x="0" y="0" width="64" height="64">
            <path d="M46.89 17.61A20 20 0 1 0 46.89 46.39" stroke="#fff" stroke-width="17.5" />
        </mask>
    </defs>
    <g mask="url(#clay-mask-{{ $uid }})">
        <path fill="#c4501f" d="M0 0h64v64H0z" />
        <path
            d="M46.89 17.61A20 20 0 1 0 46.89 46.39"
            stroke="url(#clay-grad-{{ $uid }})"
            stroke-width="15.5"
            transform="translate(-.6 -1.7)"
            filter="url(#clay-blur-{{ $uid }})"
        />
        <path
            d="M46.89 17.61A20 20 0 1 0 46.89 46.39"
            stroke="#ffb48c"
            stroke-width="2.4"
            opacity=".6"
            transform="translate(-.4 -1.2)"
            filter="url(#clay-blur-{{ $uid }})"
        />
    </g>
</svg>
