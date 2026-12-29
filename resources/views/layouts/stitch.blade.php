<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Website Kos')</title>
  <script>
    (function () {
      try {
        var saved = localStorage.getItem('tf2_theme');
        var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (saved === 'dark' || (!saved && prefersDark)) {
          document.documentElement.classList.add('dark');
        }
      } catch (e) {}
    })();
  </script>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <script id="tailwind-config">
globalThis.tailwind = globalThis.tailwind || {};
globalThis.tailwind.config = {
  darkMode: 'class',
  theme: {
    extend: {
      colors: {
        'accent': '#F59E0B',
        'light-primary': '#0F766E',
        'light-on-primary': '#FFFFFF',
        'light-primary-container': '#115E59',
        'light-on-primary-container': '#FFFFFF',
        'light-secondary': '#334155',
        'light-on-secondary': '#FFFFFF',
        'light-secondary-container': '#CCFBF1',
        'light-on-secondary-container': '#115E59',
        'light-tertiary': '#B45309',
        'light-on-tertiary': '#FFFFFF',
        'light-tertiary-container': '#FEF3C7',
        'light-on-tertiary-container': '#78350F',
        'light-success': '#15803D',
        'light-on-success': '#FFFFFF',
        'light-success-container': '#DCFCE7',
        'light-on-success-container': '#14532D',
        'light-warning': '#B45309',
        'light-on-warning': '#FFFFFF',
        'light-warning-container': '#FEF3C7',
        'light-on-warning-container': '#78350F',
        'light-error': '#DC2626',
        'light-on-error': '#FFFFFF',
        'light-error-container': '#FEE2E2',
        'light-on-error-container': '#991B1B',
        'light-background': '#F8FAF9',
        'light-on-background': '#1F2937',
        'light-surface': '#F8FAF9',
        'light-surface-dim': '#E5E7EB',
        'light-surface-bright': '#FFFFFF',
        'light-surface-container-lowest': '#FFFFFF',
        'light-surface-container-low': '#F1F5F3',
        'light-surface-container': '#EBF0EE',
        'light-surface-container-high': '#E5E7EB',
        'light-surface-container-highest': '#D1D5DB',
        'light-on-surface': '#1F2937',
        'light-surface-variant': '#E5E7EB',
        'light-on-surface-variant': '#4B5563',
        'light-outline': '#6B7280',
        'light-outline-variant': '#E5E7EB',
        'light-inverse-surface': '#1F2937',
        'light-inverse-on-surface': '#F8FAF9',
        'dark-primary': '#2DD4BF',
        'dark-on-primary': '#042F2E',
        'dark-primary-container': '#0F766E',
        'dark-on-primary-container': '#FFFFFF',
        'dark-secondary': '#9AA8B5',
        'dark-on-secondary': '#0B1220',
        'dark-secondary-container': '#134E4A',
        'dark-on-secondary-container': '#CCFBF1',
        'dark-tertiary': '#FBBF24',
        'dark-on-tertiary': '#451A03',
        'dark-tertiary-container': '#78350F',
        'dark-on-tertiary-container': '#FEF3C7',
        'dark-success': '#4ADE80',
        'dark-on-success': '#052E16',
        'dark-success-container': '#14532D',
        'dark-on-success-container': '#DCFCE7',
        'dark-warning': '#FBBF24',
        'dark-on-warning': '#451A03',
        'dark-warning-container': '#78350F',
        'dark-on-warning-container': '#FEF3C7',
        'dark-error': '#F87171',
        'dark-on-error': '#450A0A',
        'dark-error-container': '#7F1D1D',
        'dark-on-error-container': '#FEE2E2',
        'dark-background': '#0B1220',
        'dark-on-background': '#E7EEF0',
        'dark-surface': '#0B1220',
        'dark-surface-dim': '#070C16',
        'dark-surface-bright': '#1E2B3D',
        'dark-surface-container-lowest': '#0E1728',
        'dark-surface-container-low': '#121C2D',
        'dark-surface-container': '#16202E',
        'dark-surface-container-high': '#1E2B3D',
        'dark-surface-container-highest': '#2B3A4D',
        'dark-on-surface': '#E7EEF0',
        'dark-surface-variant': '#2B3A4D',
        'dark-on-surface-variant': '#9AA8B5',
        'dark-outline': '#9AA8B5',
        'dark-outline-variant': '#2B3A4D',
        'dark-inverse-surface': '#E7EEF0',
        'dark-inverse-on-surface': '#0B1220',
      },
      borderRadius: {
        'sm': '6px',
        'DEFAULT': '8px',
        'md': '8px',
        'lg': '12px',
        'xl': '16px',
        'full': '9999px',
      },
      spacing: {
        'gutter-xs': '4px',
        'gutter-sm': '8px',
        'gutter-md': '16px',
        'gutter-lg': '24px',
        'gutter-xl': '32px',
        'section': '48px',
        'page-margin': '24px',
      },
      fontFamily: {
        'display': ['"Plus Jakarta Sans"', 'sans-serif'],
        'headline': ['"Plus Jakarta Sans"', 'sans-serif'],
        'title': ['"Instrument Sans"', 'sans-serif'],
        'body': ['"Instrument Sans"', 'sans-serif'],
        'label': ['"Instrument Sans"', 'sans-serif'],
        'mono': ['"Red Hat Mono"', 'monospace'],
      },
      fontSize: {
        'display-lg': ['40px', { lineHeight: '48px', letterSpacing: '-0.5px', fontWeight: '700' }],
        'display-lg-mobile': ['28px', { lineHeight: '36px', letterSpacing: '-0.25px', fontWeight: '700' }],
        'headline-lg': ['32px', { lineHeight: '40px', letterSpacing: '-0.25px', fontWeight: '700' }],
        'headline-md': ['24px', { lineHeight: '32px', letterSpacing: '-0.15px', fontWeight: '600' }],
        'headline-sm': ['20px', { lineHeight: '28px', letterSpacing: '0px', fontWeight: '600' }],
        'title-lg': ['18px', { lineHeight: '26px', letterSpacing: '0px', fontWeight: '600' }],
        'title-md': ['16px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '600' }],
        'body-lg': ['16px', { lineHeight: '24px', letterSpacing: '0px', fontWeight: '400' }],
        'body-md': ['14px', { lineHeight: '20px', letterSpacing: '0px', fontWeight: '400' }],
        'body-sm': ['12px', { lineHeight: '16px', letterSpacing: '0.1px', fontWeight: '400' }],
        'label-lg': ['14px', { lineHeight: '20px', letterSpacing: '0.1px', fontWeight: '600' }],
        'label-md': ['12px', { lineHeight: '16px', letterSpacing: '0.2px', fontWeight: '600' }],
        'label-sm': ['12px', { lineHeight: '14px', letterSpacing: '0.3px', fontWeight: '600' }],
        'mono-md': ['13px', { lineHeight: '18px', letterSpacing: '0px', fontWeight: '500' }],
      },
      transitionDuration: {
        'state-change': '120ms',
        'surface-enter': '220ms',
        'surface-exit': '150ms',
      },
    },
  },
};
if (typeof module !== 'undefined') module.exports = globalThis.tailwind.config;
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;600&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Red+Hat+Mono:wght@500&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
  <style>
    .material-symbols-outlined { display: inline-block; width: 1em; height: 1em; line-height: 1 !important; box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle; }
    [hidden] { display: none !important; }
    @keyframes swalPop { from { opacity: 0; transform: scale(0.92); } to { opacity: 1; transform: scale(1); } }
    .animate-swal { animation: swalPop 220ms cubic-bezier(0.2, 0, 0, 1) forwards; }
  </style>
  @yield('head')
</head>
<body class="bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface font-body antialiased" @yield('body-attrs')>
  @yield('body')
  @yield('scripts')
</body>
</html>
