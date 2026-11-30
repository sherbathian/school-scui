@php
    $mehria = $site->theme_slug === 'mehria-quality';
    $primary = $site->primary_color ? $appearance['primary'] : ($mehria ? '#172554' : '#194e3d');
    $accent = $site->secondary_color ? $appearance['secondary'] : ($mehria ? '#ea580c' : '#d97706');
@endphp
<style>
    :root { --school-brand: {{ $presetPrimary ?? $primary }}; --school-accent: {{ $presetAccent ?? $accent }}; --school-highlight: {{ $presetHighlight ?? ($mehria ? '#0d9488' : '#f59e0b') }}; color: #172334; background: #fff; }
    .school-home-skip { position: absolute; z-index: 2; background: #fff; padding: .5rem; }
    .school-home-skip:not(:focus) { clip-path: inset(50%); }
    .school-home { padding: 0; }
    .school-home-hero { padding-block: clamp(2.75rem, 8vw, 6.5rem); }
    .school-home-hero { background: color-mix(in srgb, var(--school-brand) 9%, white); border-top: .3rem solid var(--school-brand); }
    .school-home h1, .school-home h2 { color: #172334; }
    .school-home h1 { font-size: clamp(2.25rem, 6vw, 4.5rem); overflow-wrap: anywhere; }
    .school-home-grid { display: grid; gap: 2.5rem; grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: center; }
    .school-home img { display: block; width: 100%; object-fit: cover; aspect-ratio: 4/3; border-radius: 1rem; }
    .school-home-action { display: inline-block; margin: .4rem .4rem .4rem 0; padding: .65rem 1.1rem; border: 2px solid var(--school-accent); border-radius: .6rem; color: #172334; background: white; font-weight: 700; }
    .school-home-stats, .school-home-gallery { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(min(13rem, 100%), 1fr)); }
    .school-home-stats { padding-block: 1rem; text-align: center; }
    .school-home-stats div { background: #f5f7fa; border-radius: .8rem; padding: .7rem; }
    .school-home-stats dd { margin: 0; font-size: 1.65rem; font-weight: 750; }
    .school-home-section { padding-block: clamp(2rem, 6vw, 4.5rem); overflow-wrap: anywhere; }
    .school-home-section:nth-of-type(even) { background: #f5f7fa; }
    .school-home-about { max-width: 30rem; }
    .school-home-gallery figure { margin: 0; }
    .school-home-footer { border-top: .25rem solid var(--school-brand); }
    .school-home-values { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(16rem, 100%), 1fr)); gap: 1rem; margin-block: 1.5rem; }
    .school-home-values article { background: white; border: 1px solid #dce6e1; border-radius: 1rem; padding: 1.25rem; }
    .school-home-values p { white-space: pre-line; }
    .mehria-school-home { font-family: Inter, system-ui, sans-serif; }
    .mehria-school-home .wrap { width: min(76rem, calc(100% - 2.5rem)); }
    .mehria-school-home .masthead { box-sizing: border-box; align-items: center; min-height: 5rem; padding-block: .85rem; }
    .mehria-school-home .brand { display: inline-flex; align-items: center; gap: .75rem; color: var(--school-brand); text-decoration: none; }
    .mehria-school-home .brand .school-home-badge { min-width: 2.65rem; height: 2.65rem; box-sizing: border-box; }
    .mehria-school-home nav a { color: #334155; text-decoration: none; }
    .mehria-school-home nav a:hover, .mehria-school-home nav [aria-current] { color: var(--school-brand); text-decoration: underline; }
    .mehria-school-home .school-home-hero {
        padding-block: clamp(2.75rem, 5vw, 5rem) clamp(3rem, 7vw, 6rem);
        background:
            radial-gradient(ellipse at 96% 78%, color-mix(in srgb, var(--school-highlight) 18%, transparent), transparent 42%),
            linear-gradient(180deg, color-mix(in srgb, var(--school-brand) 8%, white), white 80%);
        border: 0;
    }
    .mehria-school-home h1, .mehria-school-home h2 { font-family: "Baloo 2", system-ui, sans-serif; }
    .mehria-school-home h1 { font-size: clamp(2.2rem, 4.25vw, 3.65rem); line-height: 1.08; margin-bottom: 1rem; text-wrap: balance; }
    .mehria-school-home .school-home-kicker {
        display: inline-block; margin: 0 0 1rem; padding: .3rem .8rem;
        color: var(--school-brand); background: white; border-radius: 2rem;
        border: 1px solid color-mix(in srgb, var(--school-brand) 22%, white);
        font-size: .875rem;
    }
    .mehria-school-home .school-home-intro { max-width: 36rem; color: #475569; font-size: 1.1rem; overflow-wrap: anywhere; }
    .mehria-school-home .school-home-action {
        background: color-mix(in srgb, var(--school-accent) 80%, black); color: white;
        border-color: transparent; border-radius: .9rem; text-decoration: none;
    }
    .mehria-school-home .school-home-contact { background: white; color: var(--school-brand); border-color: #d6deeb; }
    .mehria-school-home .mehria-headline-accent {
        background: linear-gradient(115deg, #172334 25%, var(--school-brand) 58%, var(--school-accent));
        background-clip: text; color: transparent;
    }
    .mehria-school-home header { position: sticky; top: 0; z-index: 30; }
    .mehria-school-home section[id] { scroll-margin-top: 6rem; }
    .mehria-header-actions { display: flex; gap: .65rem; align-items: center; }
    .mehria-header-actions button {
        cursor: pointer; width: 2.65rem; height: 2.65rem; border-radius: .8rem;
        color: var(--school-brand); background: #eff6ff; border: 1px solid #dbeafe;
    }
    .mehria-school-home #mobile-menu-btn, .mehria-school-home #mobile-menu { display: none; }
    .mehria-hero-panel {
        display: grid; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr);
        grid-template-rows: repeat(2, minmax(0, 1fr)); gap: .9rem; aspect-ratio: 1.65;
    }
    .mehria-photo-placeholder {
        display: grid; place-items: center; min-width: 0; padding: .75rem; text-align: center;
        overflow-wrap: anywhere; color: white; border: 4px solid white; border-radius: 1.4rem;
        background: color-mix(in srgb, var(--school-highlight) 75%, #172334);
        box-shadow: 0 .65rem 1.25rem #17233426;
    }
    .mehria-photo-placeholder:first-child { grid-row: span 2; background: var(--school-brand); rotate: -1deg; }
    .mehria-photo-placeholder:nth-child(2) { rotate: 2deg; }
    .mehria-photo-placeholder:nth-child(3) { background: color-mix(in srgb, var(--school-accent) 75%, #172334); rotate: -2deg; }
    .school-home-collage { display: grid; gap: .9rem; }
    .school-home-collage[data-photo-count="2"] { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .school-home-collage[data-photo-count="3"] {
        grid-template-columns: minmax(0, 3fr) minmax(0, 2fr);
        grid-template-rows: repeat(2, minmax(0, 1fr));
        aspect-ratio: 1.65;
    }
    .school-home-collage[data-photo-count="3"] img:first-child { grid-row: span 2; }
    .school-home-collage img {
        min-height: 0; height: 100%; border: 4px solid white; box-sizing: border-box;
        border-radius: 1.25rem; box-shadow: 0 .65rem 1.25rem #17233426;
    }
    .school-home-collage[data-photo-count="2"] img { aspect-ratio: 1; }
    .mehria-school-home .school-home-section:nth-of-type(even) { background: color-mix(in srgb, var(--school-brand) 5%, white); }
    .mehria-school-home .school-home-section h2 {
        font-size: clamp(1.8rem, 4vw, 2.75rem); line-height: 1.1; color: var(--school-brand);
    }
    .school-home-collage[data-photo-count="3"] img:first-child { rotate: -1deg; }
    .school-home-collage[data-photo-count="3"] img:nth-child(2) { rotate: 2deg; }
    .school-home-collage[data-photo-count="3"] img:nth-child(3) { rotate: -2deg; }
    .dark .mehria-school-home { background: #020617; color: #cbd5e1; }
    .dark .mehria-school-home header { background: #0f172a; border-color: #1e293b; }
    .dark .mehria-school-home .brand, .dark .mehria-school-home nav a { color: #e2e8f0; }
    .dark .mehria-header-actions button, .dark .mehria-school-home .school-home-kicker {
        color: #bfdbfe; background: #1e293b; border-color: #334155;
    }
    .dark .mehria-school-home .school-home-hero {
        background: radial-gradient(ellipse at 96% 78%, color-mix(in srgb, var(--school-highlight) 18%, transparent), transparent 45%),
            linear-gradient(#0f172a, #020617);
    }
    .dark .mehria-school-home .mehria-headline-accent {
        background-image: linear-gradient(115deg, white 30%, #93c5fd 65%, #fbbf24);
    }
    .dark .mehria-school-home .school-home-intro, .dark .mehria-school-home .school-home-section a { color: #cbd5e1; }
    .dark .mehria-school-home .school-home-section h2 { color: white; }
    .dark .mehria-school-home .school-home-section:nth-of-type(even),
    .dark .mehria-school-home .school-home-values article, .dark .mehria-school-home .school-home-stats div { background: #0f172a; }
    .dark .mehria-school-home .school-home-values article, .dark .mehria-school-home .school-home-footer,
    .dark .mehria-photo-placeholder, .dark .school-home-collage img { border-color: #334155; }
    @media (max-width: 58rem) {
        .mehria-school-home .mehria-desktop-nav { display: none; }
        .mehria-school-home #mobile-menu-btn { display: inline-grid; place-items: center; }
        .mehria-school-home #mobile-menu:not(.hidden) { display: flex; padding-block: .75rem; }
    }
    @media (max-width: 42rem) { .school-home-grid { grid-template-columns: 1fr; } }
</style>
<style>
    .ifs-branch-home { font-family: Inter, system-ui, sans-serif; }
    .ifs-branch-home .wrap { width: min(76rem, calc(100% - 2.5rem)); }
    .ifs-branch-home .masthead { min-height: 5rem; align-items: center; }
    .ifs-branch-home .brand { display: inline-flex; align-items: center; gap: .75rem; color: var(--school-brand); font-family: Poppins, system-ui, sans-serif; }
    .school-home-badge { display: inline-grid; place-items: center; min-width: 2.75rem; padding: .3rem; height: 2.75rem; border-radius: .75rem; background: var(--school-brand); color: white; font-size: .85rem; }
    .ifs-branch-home nav a { color: #243344; text-decoration: none; }
    .ifs-branch-home nav a:hover, .ifs-branch-home nav [aria-current] { text-decoration: underline; }
    .ifs-branch-home .school-home-hero {
        padding-block: clamp(3rem, 7vw, 6rem) clamp(4rem, 8vw, 7rem);
        color: white; background-color: color-mix(in srgb, var(--school-brand) 70%, #102a24); border: 0;
    }
    .ifs-branch-home .school-home-grid { grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); gap: clamp(2rem, 6vw, 5rem); }
    .ifs-branch-home .school-home-hero h1 { color: white; font: 800 clamp(2.4rem, 5vw, 3.75rem)/1 Poppins, system-ui, sans-serif; }
    .ifs-branch-home .school-home-hero .school-home-intro { margin-top: 1.5rem; color: #e6f1eb; font-size: 1.125rem; }
    .ifs-branch-home .school-home-hero .school-home-intro p { margin: 0 0 1rem; }
    .ifs-branch-home .school-home-hero .school-home-intro a { color: white; text-decoration: underline; }
    .ifs-branch-home .school-home-action { background: var(--school-accent); border-color: transparent; }
    .ifs-branch-home .school-home-contact { background: #ffffff20; color: white; border-color: #ffffff70; }
    .school-home-kicker { color: #ffd58f; font-weight: 700; margin-bottom: 1rem; }
    .ifs-branch-home .school-home-hero-media { aspect-ratio: 4/3; border-radius: 1.5rem; border: 4px solid #ffffff24; outline: 1px solid #f59e0b9c; outline-offset: .45rem; }
    .school-home-placeholder { display: grid; place-items: center; background: #2c7556; color: #fff; font: 700 clamp(2rem, 6vw, 4rem) Poppins, system-ui, sans-serif; }
    .ifs-branch-home .school-home-stats { position: relative; margin-top: -1.75rem; background: #fff; border-radius: 1.25rem; box-shadow: 0 .6rem 1.8rem #15382c15; }
    .ifs-branch-home .school-home-section h2 { font: 750 clamp(1.8rem, 4vw, 2.5rem)/1.15 Poppins, system-ui, sans-serif; margin-bottom: 1rem; }
    .ifs-branch-home .school-home-section p { margin-bottom: 1rem; }
    .ifs-branch-home .school-home-footer { background: #0c2c24; color: white; }
    @media (max-width: 60rem) {
        .ifs-branch-home .school-home-grid { grid-template-columns: 1fr; }
        .ifs-branch-home .school-home-hero-media { max-width: 34rem; margin-inline: auto; }
    }
</style>
