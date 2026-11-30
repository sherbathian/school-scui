<style>
    .efa-school-home {
        --school-brand: {{ $presetPrimary ?? ($site->primary_color ? $appearance['primary'] : '#0d203a') }};
        --school-accent: {{ $presetAccent ?? ($site->secondary_color ? $appearance['secondary'] : '#b91f1b') }};
        --efa-heading: "Playfair Display", Georgia, serif;
        font-family: Inter, system-ui, sans-serif;
    }
    .efa-school-home .wrap { width: min(76rem, calc(100% - 2.5rem)); }
    .efa-school-home .masthead { align-items: center; min-height: 5rem; }
    .efa-school-home .brand { display: flex; gap: .75rem; align-items: center; color: var(--school-brand); font: 700 1.15rem var(--efa-heading); text-decoration: none; }
    .efa-school-home .school-home-badge { background: var(--school-brand); color: #ffc566; }
    .efa-school-home nav a { color: #24354c; }
    .efa-school-home h1, .efa-school-home h2 { font-family: var(--efa-heading); color: var(--school-brand); }
    .efa-school-home .school-home-hero {
        background: radial-gradient(ellipse at top right, #fff0dd, transparent 45%),
            repeating-linear-gradient(135deg, #f7f9fb 0, #fff 22px, #fff 34px);
        padding-block: clamp(3.5rem, 8vw, 7rem);
        border: 0;
    }
    .efa-school-home h1 { font-size: clamp(2.65rem, 4.6vw, 3.9rem); line-height: 1.06; }
    .efa-school-home .school-home-kicker { display: inline-block; color: #24354c; background: #f1f4f8; border-radius: 2rem; padding: .35rem .9rem; }
    .efa-school-home .school-home-intro { color: #3d5069; font-size: 1.1rem; margin-bottom: 1.5rem; }
    .efa-school-home .school-home-action { border-color: transparent; background: color-mix(in srgb, var(--school-accent) 75%, #3b1010); color: white; text-decoration: none; }
    .efa-school-home .school-home-contact { color: #0d203a; background: white; border-color: #dbe1e8; }
    .efa-school-home .school-home-placeholder { background: color-mix(in srgb, var(--school-brand) 65%, #0d203a); color: #fff; border-radius: 1.25rem; }
    .efa-school-home .school-home-highlights, .efa-school-home #facilities { background: var(--school-brand); color: white; }
    .efa-school-home #facilities h2, .efa-school-home #facilities a { color: white; }
    .efa-school-home .school-home-stats { margin-block: 0; padding-block: 3rem; }
    .efa-school-home .school-home-stats div { padding: 1.3rem; background: #172b46; }
    .efa-school-home .school-home-stats dd { font: 700 1.8rem var(--efa-heading); color: #ffc566; }
    .efa-school-home .school-home-section h2 { font-size: clamp(1.8rem, 4vw, 2.75rem); }
    .efa-school-home .school-home-section .wrap > :not(:last-child) { margin-bottom: 1rem; }
    .efa-school-home .school-home-footer { background: #091727; color: white; }
</style>
