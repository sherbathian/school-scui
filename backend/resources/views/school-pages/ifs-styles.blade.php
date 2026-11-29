<style>
    .ifs { --forest: #103c31; --gold: #f5ce79; --cream: #fbf8ef; color: #17372e; background: var(--cream); }
    .ifs .wrap { width: min(76rem, calc(100% - 2.5rem)); }
    .ifs a { text-decoration: none; }
    .ifs-skip { position: absolute; top: .5rem; left: .5rem; z-index: 1; padding: .5rem 1rem; background: #fff; }
    .ifs-skip:not(:focus) { clip-path: inset(50%); }
    .ifs-header { background: var(--cream); border: 0; }
    .ifs-header .masthead { align-items: center; gap: 1rem 2rem; }
    .ifs-header nav { gap: .65rem 1.45rem; }
    .ifs-header nav a { color: #23493d; font-size: .94rem; }
    .ifs-header nav a:hover, .ifs-header nav [aria-current] { text-decoration: underline; text-decoration-thickness: 2px; }
    .ifs-brand { display: inline-flex; align-items: center; gap: .85rem; color: var(--forest); font-weight: 750; }
    .ifs-monogram { display: grid; place-items: center; width: 3rem; height: 3rem; flex: none; background: var(--forest); color: #fff; border-radius: .4rem 1rem .4rem 1rem; letter-spacing: .08em; }
    .ifs .ifs-main { padding: 0; }
    .ifs-hero { background: var(--forest); color: #fff; padding: clamp(2.75rem, 7vw, 6.5rem) 0 clamp(3rem, 8vw, 7rem); }
    .ifs-hero-grid { display: grid; grid-template-columns: 1fr 1fr; gap: clamp(1.75rem, 6vw, 5rem); align-items: center; }
    .ifs-kicker { color: var(--gold); text-transform: uppercase; font-size: .82rem; font-weight: 720; letter-spacing: .16em; margin: 0 0 1rem; }
    .ifs h1, .ifs h2 { font-family: Georgia, serif; font-weight: 500; overflow-wrap: anywhere; }
    .ifs h1 { font-size: clamp(2.6rem, 6.5vw, 5.6rem); line-height: 1; letter-spacing: -.055em; }
    .ifs h2 { font-size: clamp(1.8rem, 4vw, 2.8rem); letter-spacing: -.035em; }
    .ifs-actions { display: flex; flex-wrap: wrap; align-items: center; gap: .8rem 1.25rem; margin-top: 1.75rem; }
    .ifs-actions a { display: inline-flex; align-items: center; gap: 1rem; font-weight: 700; }
    .ifs .ifs-button { padding: .72rem 1.1rem; border-radius: 100px; background: var(--gold); color: #17372e; }
    .ifs-actions .ifs-secondary, .ifs-inner a { color: #fff; text-decoration: underline; }
    .ifs-hero-photo, .ifs-gallery figure { margin: 0; min-width: 0; }
    .ifs-hero-photo img, .ifs-gallery img { display: block; width: 100%; object-fit: cover; }
    .ifs-hero-photo img { aspect-ratio: 4/3; border-radius: 1.5rem 1.5rem 1.5rem .25rem; }
    .ifs-hero-photo figcaption { margin-top: .4rem; font-size: .82rem; }
    .ifs-hero-mark { aspect-ratio: 4/3; display: grid; place-items: center; border-radius: 1.5rem 1.5rem 1.5rem .25rem; border: 1px solid #bdaa6f; background: #184c3d; }
    .ifs-hero-mark span { display: grid; place-items: center; aspect-ratio: 1; width: 46%; border: 1px solid var(--gold); border-radius: 50%; color: var(--gold); font: clamp(2rem, 7vw, 5rem) Georgia, serif; }
    .ifs .ifs-copy { box-sizing: border-box; max-width: 52rem; padding-block: clamp(2rem, 6vw, 5rem); font-size: 1.075rem; }
    .ifs-copy a { text-decoration: underline; }
    .ifs-copy:empty { display: none; }
    .ifs-gallery { padding-bottom: clamp(2rem, 6vw, 5rem); }
    .ifs-gallery-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(16rem, 100%), 1fr)); gap: 1rem; }
    .ifs-gallery img { aspect-ratio: 3/2; border-radius: .8rem; }
    .ifs-gallery figcaption { padding-top: .5rem; }
    .ifs-admissions { box-sizing: border-box; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem; padding: clamp(1.25rem, 4vw, 2.75rem); margin-bottom: 3rem; background: #e0ede4; border-radius: 1rem; }
    .ifs-admissions h2 { margin: 0; }
    .ifs-admissions a { font-weight: 700; }
    .ifs-inner { padding: clamp(2.5rem, 7vw, 5.5rem) 0; background: var(--forest); color: #fff; }
    .ifs-inner h1 { margin: .75rem 0 0; }
    .ifs-footer { background: #0e3027; color: #fff; padding-block: 2rem; border: 0; }
    .ifs-footer a { color: #fff; font-weight: 750; }
    .ifs-footer p { margin-bottom: 0; }

    @media (max-width: 46rem) {
        .ifs-hero-grid { grid-template-columns: 1fr; }
        .ifs-hero-photo img, .ifs-hero-mark { aspect-ratio: 3/2; }
        .ifs-header nav { width: 100%; }
    }
    .ifs { --forest: #164b3b; --cream: #fff; --gold: #ffd58f; }
    .ifs-header { position: sticky; top: 0; z-index: 2; background: #f4f9f6; box-shadow: 0 1px 0 #dce7e0; }
    .ifs-hero {
        background-color: var(--forest);
        background-image: radial-gradient(circle at 0 0, transparent 27px, #ffffff0f 28px, transparent 29px),
            radial-gradient(circle at 100% 100%, transparent 27px, #ffffff0f 28px, transparent 29px);
        background-size: 48px 48px;
    }
    .ifs h1, .ifs h2 { font-family: system-ui, sans-serif; font-weight: 800; letter-spacing: -.035em; }
    .ifs h1 { font-size: clamp(2.55rem, 5.1vw, 4.6rem); line-height: 1.06; }
    .ifs-kicker { color: #ffda96; }
    .ifs .ifs-button { color: white; background: #a54b08; border-radius: .65rem; font-weight: 750; }
    .ifs .ifs-button:hover { background: #863b04; }
    .ifs-actions .ifs-secondary { padding: .7rem 1rem; border: 1px solid #ffffff70; border-radius: .65rem; }
    .ifs-hero-photo img, .ifs-hero-mark { border-radius: 1.45rem; box-shadow: 0 0 0 .45rem #ffffff18; }
    .ifs-section { padding-block: clamp(2.5rem, 7vw, 5rem); scroll-margin-top: 8rem; }
    .ifs-section:nth-of-type(odd) { background: #f1f7f3; }
    .ifs-section-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.6fr); gap: 2rem; align-items: start; }
    .ifs-section-grid h2 { margin: 0 0 .7rem; }
    .ifs-section-grid a { text-decoration: underline; }
    .ifs-section-content { overflow-wrap: anywhere; }
    .ifs-section-content > :first-child { margin-top: 0; }
    .ifs-gallery { padding-top: 2rem; }
    .ifs-stats { position: relative; box-sizing: border-box; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr)); gap: 1rem; padding: 1.5rem; margin-block: -1.75rem 2rem; background: white; border: 1px solid #e4ebe6; border-radius: 1rem; box-shadow: 0 12px 35px #164b3b12; }
    .ifs-stats div { display: flex; flex-direction: column-reverse; text-align: center; overflow-wrap: anywhere; }
    .ifs-stats dd { margin: 0; font-size: 1.85rem; font-weight: 800; }
    .ifs-stats dt { color: #365247; }
    @media (max-width: 64rem) { .ifs-header { position: static; } .ifs-header-action { display: none; } .ifs-section { scroll-margin-top: 1rem; } }
    @media (max-width: 46rem) { .ifs-section-grid { grid-template-columns: 1fr; gap: 1rem; } }
</style>
