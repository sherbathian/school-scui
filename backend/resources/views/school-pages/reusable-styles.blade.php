@php
    $mehria = $site->theme_slug === 'mehria-quality';
    $primary = $site->primary_color ? $appearance['primary'] : ($mehria ? '#172554' : '#194e3d');
    $accent = $site->secondary_color ? $appearance['secondary'] : ($mehria ? '#ea580c' : '#d97706');
@endphp
<style>
    :root { --school-brand: {{ $primary }}; --school-accent: {{ $accent }}; color: #172334; background: #fff; }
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
    @media (max-width: 42rem) { .school-home-grid { grid-template-columns: 1fr; } }
</style>
