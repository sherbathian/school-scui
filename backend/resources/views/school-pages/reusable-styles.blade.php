@php
    $mehria = $site->theme_slug === 'mehria-quality';
    $primary = $site->primary_color ? $appearance['primary'] : ($mehria ? '#172554' : '#194e3d');
    $accent = $site->secondary_color ? $appearance['secondary'] : ($mehria ? '#ea580c' : '#d97706');
@endphp
<style>
    :root { --school-brand: {{ $presetPrimary ?? $primary }}; --school-accent: {{ $presetAccent ?? $accent }}; --school-highlight: {{ $presetHighlight ?? '#f59e0b' }}; color: #172334; background: #fff; }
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
    .mehria-school-home .wrap { width: min(76rem, calc(100% - 2.5rem)); }
    .mehria-school-home .masthead { align-items: center; }
    .mehria-school-home .brand { display: inline-flex; align-items: center; gap: .75rem; color: var(--school-brand); }
    .mehria-school-home .school-home-hero {
        background: radial-gradient(ellipse at 90% 70%, color-mix(in srgb, var(--school-highlight) 20%, transparent), transparent 45%),
            linear-gradient(color-mix(in srgb, var(--school-brand) 9%, white), white);
        border: 0;
    }
    .mehria-school-home h1, .mehria-school-home h2 { font-family: "Baloo 2", system-ui, sans-serif; }
    .mehria-school-home .school-home-kicker { color: var(--school-brand); }
    .mehria-school-home .school-home-action { background: var(--school-accent); color: white; text-decoration: none; }
    .mehria-school-home .school-home-contact { background: white; color: var(--school-brand); }
    .school-home-collage { display: grid; gap: .75rem; }
    .school-home-collage:has(> :nth-child(2)) { grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); }
    .school-home-collage:has(> :nth-child(3)) img:first-child { grid-row: span 2; }
    .school-home-collage img { height: 100%; border: 3px solid white; box-sizing: border-box; box-shadow: 0 .5rem 1.5rem #17233422; }
    .school-home-collage img:first-child { aspect-ratio: 1; }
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
