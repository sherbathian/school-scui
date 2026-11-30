@php
    $aboutCopy = fn (string $key) => is_string($homepage[$key] ?? null) ? trim($homepage[$key]) : '';
    $headline = $page->title;
    $statistics = collect((array) ($homepage['statistics'] ?? []))
        ->filter(fn ($stat) => is_string($stat['label'] ?? null) && is_string($stat['value'] ?? null))->take(4);
    $photoUrl = fn ($photo) => $photo
        ? (isset($siteSubdomain) ? 'https://taleemfinder.pk' : '').route('directory.media', [$branch->slug, $photo->id], absolute: false)
        : null;
    $panel = function (string $size, string $color, string $label): string {
        [$width, $height] = explode('x', $size);
        $text = htmlspecialchars(urldecode($label), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$width.' '.$height.'">'
            .'<rect width="100%" height="100%" fill="#'.$color.'"/>'
            .'<text x="50%" y="50%" fill="white" text-anchor="middle" dominant-baseline="middle" font-family="sans-serif" font-size="24">'.$text.'</text></svg>';

        return 'data:image/svg+xml,'.rawurlencode($svg);
    };
@endphp
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>EFA School System, Stadium Road Campus | Rawalpindi</title>
  <meta name="description" content="EFA School System, Stadium Road Campus, Rawalpindi. Nurturing Academic Excellence, Character, and Bright Futures." />

  <!-- Google Fonts: DM Serif Display & Plus Jakarta Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

  <link rel="stylesheet" href="/school-themes/efa-reference.css">
  @include('school-pages.theme-palette')
  <script src="/school-themes/efa-reference.js" defer></script>
</head>
<body class="font-sans text-slate-800 bg-white dark:bg-navy-950 dark:text-slate-100 antialiased selection:bg-gold selection:text-white overflow-x-hidden">

  <div id="announcement-bar" class="bg-navy text-white text-xs sm:text-sm relative z-50 border-b border-white/10 transition-all duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex items-center justify-between gap-3">
      <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mx-auto sm:mx-0 text-center sm:text-left">
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-crimson text-white shadow-sm">
          Admissions inquiries
        </span>
        <p class="font-medium text-slate-100">
          Contact us for admissions  at Stadium Road Campus, Rawalpindi.
        </p>
        <a href="#admissions" class="underline decoration-gold underline-offset-4 font-semibold text-amber-300 hover:text-white transition-colors ml-1">
          Apply Today &rarr;
        </a>
      </div>
      <button id="close-announcement" aria-label="Dismiss announcement" class="p-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-white/10 transition-colors shrink-0">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>
  </div>

  <header id="navbar" class="sticky top-0 z-40 w-full transition-all duration-300 bg-white/95 dark:bg-navy-950/90 border-b border-slate-200/70 dark:border-slate-800/70">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-20">
        <a href="#home" class="flex items-center gap-3 group focus:outline-none">
          <div class="w-11 h-11 rounded-xl bg-navy dark:bg-navy-light flex items-center justify-center shadow-md border border-gold/40 group-hover:scale-105 transition-transform">
            <svg class="w-6 h-6 text-gold-light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 3L2 8l10 5 10-5-10-5z" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 10.5v5.5c0 1.66 2.69 3 6 3s6-1.34 6-3v-5.5" />
              <path stroke-linecap="round" stroke-linejoin="round" d="M22 8v6" />
            </svg>
          </div>
          <div class="flex flex-col">
            <span class="font-serif text-lg sm:text-xl leading-tight text-navy dark:text-white tracking-tight">
              EFA School System
            </span>
            <span class="text-[11px] sm:text-xs font-semibold uppercase tracking-widest text-crimson dark:text-amber-400">
              Stadium Road Campus
            </span>
          </div>
        </a>

        <nav aria-label="Primary Navigation" class="hidden xl:flex items-center gap-6 text-sm font-semibold text-slate-700 dark:text-slate-200">
          <a href="#home" class="hover:text-crimson dark:hover:text-gold-light transition-colors py-2">Home</a>
          <a href="#about" class="hover:text-crimson dark:hover:text-gold-light transition-colors py-2">About</a>
          <a href="#academics" class="hover:text-crimson dark:hover:text-gold-light transition-colors py-2">Academics</a>
          <a href="#admissions" class="hover:text-crimson dark:hover:text-gold-light transition-colors py-2">Admissions</a>
          <a href="#campus-life" class="hover:text-crimson dark:hover:text-gold-light transition-colors py-2">Campus Life</a>
          <a href="#gallery" class="hover:text-crimson dark:hover:text-gold-light transition-colors py-2">Gallery</a>
          <a href="#news" class="hover:text-crimson dark:hover:text-gold-light transition-colors py-2">News</a>
          <a href="#contact" class="hover:text-crimson dark:hover:text-gold-light transition-colors py-2">Contact</a>
        </nav>

        <div class="flex items-center gap-2.5 sm:gap-3">
          <button id="theme-toggle" type="button" aria-label="Toggle dark mode" class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-navy text-slate-700 dark:text-amber-300 hover:border-gold transition-colors">
            <svg id="icon-sun" class="w-5 h-5 hidden dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <circle cx="12" cy="12" r="4" />
              <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
            </svg>
            <svg id="icon-moon" class="w-5 h-5 block dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
            </svg>
          </button>

          <button type="button" data-open-apply class="hidden sm:inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-crimson hover:bg-crimson-hover text-white text-sm font-bold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all">
            <span>Apply Now</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
            </svg>
          </button>

          <button id="mobile-menu-btn" type="button" aria-label="Open menu" aria-expanded="false" class="xl:hidden p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-navy dark:text-white hover:bg-slate-100 dark:hover:bg-navy transition-colors">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
          </button>
        </div>
      </div>
    </div>
  </header>

  <div id="mobile-drawer-backdrop" class="fixed inset-0 bg-navy-950/60 backdrop-blur-sm z-50 hidden opacity-0 transition-opacity duration-300"></div>
  <aside id="mobile-drawer" aria-label="Mobile Navigation Drawer" class="fixed top-0 right-0 h-full w-80 max-w-[85vw] bg-white dark:bg-navy z-50 shadow-2xl transform translate-x-full transition-transform duration-300 ease-out flex flex-col justify-between p-6 overflow-y-auto">
    <div>
      <div class="flex items-center justify-between pb-6 border-b border-slate-200 dark:border-slate-700">
        <div>
          <p class="font-serif text-lg text-navy dark:text-white">EFA School System</p>
          <p class="text-xs font-semibold text-crimson dark:text-amber-400">Stadium Road Campus</p>
        </div>
        <button id="close-drawer-btn" aria-label="Close menu" class="p-2 rounded-xl text-slate-500 hover:text-navy dark:text-slate-300 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-navy-light">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <nav class="mt-6 flex flex-col space-y-1.5 font-semibold text-slate-700 dark:text-slate-200">
        <a href="#home" class="mobile-nav-link px-4 py-3 rounded-xl hover:bg-slate-100 dark:hover:bg-navy-light transition-colors">Home</a>
        <a href="#about" class="mobile-nav-link px-4 py-3 rounded-xl hover:bg-slate-100 dark:hover:bg-navy-light transition-colors">About Us</a>
        <a href="#academics" class="mobile-nav-link px-4 py-3 rounded-xl hover:bg-slate-100 dark:hover:bg-navy-light transition-colors">Academics</a>
        <a href="#admissions" class="mobile-nav-link px-4 py-3 rounded-xl hover:bg-slate-100 dark:hover:bg-navy-light transition-colors">Admissions</a>
        <a href="#campus-life" class="mobile-nav-link px-4 py-3 rounded-xl hover:bg-slate-100 dark:hover:bg-navy-light transition-colors">Campus Life</a>
        <a href="#gallery" class="mobile-nav-link px-4 py-3 rounded-xl hover:bg-slate-100 dark:hover:bg-navy-light transition-colors">Gallery</a>
        <a href="#news" class="mobile-nav-link px-4 py-3 rounded-xl hover:bg-slate-100 dark:hover:bg-navy-light transition-colors">News &amp; Notices</a>
        <a href="#contact" class="mobile-nav-link px-4 py-3 rounded-xl hover:bg-slate-100 dark:hover:bg-navy-light transition-colors">Contact</a>
      </nav>
    </div>

    <div class="pt-6 border-t border-slate-200 dark:border-slate-700 space-y-3">
      <button type="button" data-open-apply class="w-full py-3 px-4 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-bold text-center shadow-md transition-colors">
        Apply Now
      </button>
      <a href="tel:+923005101514" class="block w-full py-2.5 px-4 rounded-xl border border-slate-300 dark:border-slate-600 text-center text-sm font-semibold text-navy dark:text-white hover:border-gold transition-colors">
        Call: 0300 5101514
      </a>
    </div>
  </aside>

  <main id="main-content">
    <section id="home" class="relative overflow-hidden bg-gradient-to-br from-slate-50 via-white to-amber-50/40 dark:from-navy-950 dark:via-navy dark:to-navy-light pt-12 pb-24 lg:pt-20 lg:pb-32 bg-academic-pattern">
      <div class="pointer-events-none absolute -top-24 -right-24 w-96 h-96 rounded-full bg-gold/10 blur-3xl"></div>
      <div class="pointer-events-none absolute bottom-10 -left-24 w-80 h-80 rounded-full bg-navy/10 dark:bg-crimson/10 blur-3xl"></div>

      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-10 items-center">
          <div class="lg:col-span-6 space-y-6 ">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-navy/5 dark:bg-white/10 border border-navy/10 dark:border-white/15 text-navy dark:text-amber-300 text-xs sm:text-sm font-semibold">
              <span class="w-2 h-2 rounded-full bg-crimson animate-pulse"></span>
              <span>Stadium Road, Rawalpindi, Pakistan</span>
            </div>

            <h1 class="font-serif text-4xl sm:text-5xl lg:text-[3.4rem] leading-[1.12] text-navy dark:text-white">
              @if($headline === 'Nurturing Academic Excellence, Discipline & Bright Futures')
                Nurturing Academic Excellence, Discipline &amp; <span class="text-crimson dark:text-gold-light italic">Bright Futures.</span>
              @else
                {{ $headline }}
              @endif
            </h1>

            <div class="text-base sm:text-lg text-slate-600 dark:text-slate-300 leading-relaxed max-w-xl">
              @include('school-pages.content')
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-4 pt-2">
              <button type="button" data-open-apply class="inline-flex items-center justify-center gap-2.5 px-7 py-4 rounded-2xl bg-crimson hover:bg-crimson-hover text-white font-bold text-base shadow-lg hover:shadow-xl hover:-translate-y-0.5 transition-all">
                <span>Apply Now</span>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                </svg>
              </button>

              <a href="#admissions" class="inline-flex items-center justify-center gap-2.5 px-7 py-4 rounded-2xl bg-white dark:bg-navy-light text-navy dark:text-white border-2 border-navy/15 dark:border-slate-600 hover:border-gold dark:hover:border-gold font-bold text-base shadow-soft hover:-translate-y-0.5 transition-all">
                <svg class="w-5 h-5 text-gold" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <span>Book a Campus Visit</span>
              </a>
            </div>

            <div class="pt-4 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-slate-600 dark:text-slate-400">
              <a href="tel:+923005101514" class="inline-flex items-center gap-2 hover:text-navy dark:hover:text-white font-medium transition-colors">
                <span class="w-8 h-8 rounded-full bg-gold/15 text-gold flex items-center justify-center">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                  </svg>
                </span>
                <span>0300 5101514</span>
              </a>
              <span class="hidden sm:inline text-slate-300 dark:text-slate-700">|</span>
              <span class="inline-flex items-center gap-1.5 font-medium">
                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>

              </span>
            </div>
          </div>

          <div class="lg:col-span-6 relative ">
            <div class="relative rounded-3xl overflow-hidden shadow-card border-4 border-white dark:border-slate-800 group">
              <img
                src="{{ $photoUrl($photos->get(0)) ?? $panel('800x500', '0B1F3A', 'EFA+School+System+Stadium+Road+Campus') }}"
                alt="EFA School System Stadium Road Campus main academic building and courtyard in Rawalpindi"
                class="w-full h-[320px] sm:h-[420px] object-cover group-hover:scale-105 transition-transform duration-700"
              />
              <div class="absolute inset-0 bg-gradient-to-t from-navy/80 via-navy/20 to-transparent"></div>
              <div class="absolute bottom-4 left-4 right-4 sm:bottom-6 sm:left-6 text-white">
                <p class="text-xs uppercase tracking-widest text-amber-300 font-bold">Rawalpindi Campus</p>
                <p class="font-serif text-lg sm:text-xl">Inspiring Minds, Shaping Character</p>
              </div>
            </div>

            <div class="mt-4 sm:mt-0 sm:absolute sm:-bottom-8 sm:-left-6 max-w-sm bg-white dark:bg-navy-light rounded-2xl p-5 shadow-card border border-slate-100 dark:border-slate-700 backdrop-blur-md">
              <div class="flex items-start gap-3.5">
                <div class="w-11 h-11 rounded-xl bg-crimson/10 dark:bg-crimson/20 text-crimson dark:text-amber-400 flex items-center justify-center shrink-0">
                  <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                  </svg>
                </div>
                <div>
                  <div class="flex items-center gap-2">
                    <span class="font-bold text-navy dark:text-white text-sm">Admissions inquiries</span>

                  </div>
                  <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">
                    Visit our Admissions Office on Stadium Road or connect via WhatsApp for prospectus &amp; assessment schedules.
                  </p>
                  <a href="https://wa.me/923005101514?text=Assalam-o-Alaikum%2C%20I%20would%20like%20information%20about%20admissions%20at%20EFA%20School%20System%2C%20Stadium%20Road%20Campus." target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-bold text-crimson dark:text-amber-400 hover:underline mt-2">
                    <span>Chat on WhatsApp (+92 300 5101514)</span>
                    <span>&rarr;</span>
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="absolute bottom-0 left-0 right-0 overflow-hidden leading-none pointer-events-none">
        <svg class="relative block w-full h-10 sm:h-14 text-navy dark:text-navy-light" viewBox="0 0 1200 120" preserveAspectRatio="none">
          <path d="M1200 120L0 16.48 0 120 1200 120z" fill="currentColor"></path>
        </svg>
      </div>
    </section>

    @if($statistics->isNotEmpty())
    <section aria-label="Campus Highlights" class="bg-navy text-white py-12">
      <dl class="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-2 lg:grid-cols-4 gap-6">
        @foreach($statistics as $stat)
          <div class="bg-white/5 border border-white/10 rounded-2xl p-6 text-center flex flex-col-reverse">
            <dt>{{ $stat['label'] }}</dt><dd class="text-gold-light font-serif text-2xl">{{ $stat['value'] }}</dd>
          </div>
        @endforeach
      </dl>
    </section>
    @endif

    <section id="about" class="py-20 lg:py-28 bg-white dark:bg-navy-950 relative">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-16 items-center">
          <div class="lg:col-span-5">
            <div class="rounded-3xl overflow-hidden shadow-card border border-slate-200 dark:border-slate-800">
              <img
                src="{{ $photoUrl($photos->get(1)) ?? $panel('800x500', '132E53', 'Campus+Leadership+%26+Students') }}"
                alt="Students and faculty members engaged in learning at EFA School System Stadium Road Campus"
                class="w-full h-[340px] sm:h-[400px] object-cover"
              />
            </div>
          </div>

          <div class="lg:col-span-7 space-y-6">
            <div>
              <span class="text-xs font-bold uppercase tracking-widest text-crimson dark:text-amber-400">About Our Campus</span>
              <h2 class="font-serif text-3xl sm:text-4xl text-navy dark:text-white mt-2 gold-underline">
                {{ $aboutCopy('about_heading') ?: 'Building Character Alongside Academic Distinction' }}
              </h2>
            </div>

            @if ($aboutCopy('about_intro') !== '')
              <p class="text-slate-600 dark:text-slate-300 leading-relaxed pt-2 whitespace-pre-line">{{ $aboutCopy('about_intro') }}</p>
            @else
              <p class="text-slate-600 dark:text-slate-300 leading-relaxed pt-2">
                Located conveniently on <strong class="text-navy dark:text-white">Stadium Road, Rawalpindi</strong>, EFA School System provides a structured, nurturing environment where students are encouraged to think critically, uphold strong ethical principles, and strive for personal excellence.
              </p>
              <p class="text-slate-600 dark:text-slate-300 leading-relaxed">
                We believe true education balances rigorous classroom instruction with personal mentorship, clear communication with parents, and constructive co-curricular engagement.
              </p>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-2">
              <div class="p-6 rounded-2xl bg-surface-light dark:bg-navy border border-slate-200/80 dark:border-slate-800 hover:-translate-y-1 transition-all">
                <div class="w-10 h-10 rounded-xl bg-navy text-gold-light flex items-center justify-center mb-4">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </div>
                <h3 class="font-serif text-xl text-navy dark:text-white mb-2">Our Vision</h3>
                <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                  {{ $aboutCopy('vision') ?: 'To empower young learners in Rawalpindi with intellectual curiosity, moral integrity, and leadership readiness for a rapidly evolving world.' }}
                </p>
              </div>

              <div class="p-6 rounded-2xl bg-surface-light dark:bg-navy border border-slate-200/80 dark:border-slate-800 hover:-translate-y-1 transition-all">
                <div class="w-10 h-10 rounded-xl bg-crimson text-white flex items-center justify-center mb-4">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                  </svg>
                </div>
                <h3 class="font-serif text-xl text-navy dark:text-white mb-2">Our Mission</h3>
                <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                  {{ $aboutCopy('mission') ?: 'To deliver disciplined, concept-driven education supported by caring educators, safe facilities, and an active home-school partnership.' }}
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="academics" class="py-20 lg:py-28 bg-surface-light dark:bg-navy border-y border-slate-200/70 dark:border-slate-800 relative">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-3xl mx-auto mb-14 ">
          <span class="text-xs font-bold uppercase tracking-widest text-crimson dark:text-amber-400">Academic Pathways</span>
          <h2 class="font-serif text-3xl sm:text-4xl text-navy dark:text-white mt-2 gold-underline gold-underline-center">
            Structured Learning Across Every Stage
          </h2>
          <p class="text-slate-600 dark:text-slate-300 mt-6 text-sm sm:text-base leading-relaxed">
            Our academic framework builds strong foundational literacy, numeracy, scientific inquiry, and communication skills.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
          <article class="bg-white dark:bg-navy-950 rounded-2xl overflow-hidden shadow-soft border border-slate-200/80 dark:border-slate-800 hover:-translate-y-1.5 hover:shadow-card transition-all flex flex-col ">
            <div class="relative h-48 overflow-hidden">
              <img
                src="{{ $photoUrl($photos->get(2)) ?? $panel('800x500', '0B1F3A', 'Early+Years+Foundation') }}"
                alt="Early Years Montessori and Foundation classroom activities"
                class="w-full h-full object-cover"
              />
              <div class="absolute inset-0 bg-gradient-to-t from-navy/80 to-transparent"></div>

            </div>
            <div class="p-6 flex-1 flex flex-col justify-between space-y-4">
              <div>
                <h3 class="font-serif text-2xl text-navy dark:text-white">Early Childhood Wing</h3>
                <p class="text-sm text-slate-600 dark:text-slate-300 mt-2.5 leading-relaxed">
                  Activity-based foundational learning designed to spark curiosity, phonics mastery, early numeracy, and positive social habits in a warm classroom setting.
                </p>
              </div>
              <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs font-semibold text-navy dark:text-amber-300">
                <span></span>
                <a href="#admissions" class="text-crimson dark:text-amber-400 hover:underline">Inquire &rarr;</a>
              </div>
            </div>
          </article>

          <article class="bg-white dark:bg-navy-950 rounded-2xl overflow-hidden shadow-soft border border-slate-200/80 dark:border-slate-800 hover:-translate-y-1.5 hover:shadow-card transition-all flex flex-col ">
            <div class="relative h-48 overflow-hidden">
              <img
                src="{{ $photoUrl($photos->get(3)) ?? $panel('800x500', '132E53', 'Primary+%26+Middle+Wing') }}"
                alt="Primary and Middle School students collaborating on science and language projects"
                class="w-full h-full object-cover"
              />
              <div class="absolute inset-0 bg-gradient-to-t from-navy/80 to-transparent"></div>

            </div>
            <div class="p-6 flex-1 flex flex-col justify-between space-y-4">
              <div>
                <h3 class="font-serif text-2xl text-navy dark:text-white">Primary &amp; Middle School</h3>
                <p class="text-sm text-slate-600 dark:text-slate-300 mt-2.5 leading-relaxed">
                  Conceptual clarity across English, Urdu, Mathematics, General Science, Social Studies, Islamiat, and Computer Studies with regular assessments and feedback.
                </p>
              </div>
              <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs font-semibold text-navy dark:text-amber-300">
                <span></span>
                <a href="#admissions" class="text-crimson dark:text-amber-400 hover:underline">Inquire &rarr;</a>
              </div>
            </div>
          </article>

          <article class="bg-white dark:bg-navy-950 rounded-2xl overflow-hidden shadow-soft border border-slate-200/80 dark:border-slate-800 hover:-translate-y-1.5 hover:shadow-card transition-all flex flex-col ">
            <div class="relative h-48 overflow-hidden">
              <img
                src="{{ $photoUrl($photos->get(4)) ?? $panel('800x500', '0B1F3A', 'Secondary+%26+Matric+Wing') }}"
                alt="Senior secondary students preparing for board examinations"
                class="w-full h-full object-cover"
              />
              <div class="absolute inset-0 bg-gradient-to-t from-navy/80 to-transparent"></div>

            </div>
            <div class="p-6 flex-1 flex flex-col justify-between space-y-4">
              <div>
                <h3 class="font-serif text-2xl text-navy dark:text-white">Secondary School Wing</h3>
                <p class="text-sm text-slate-600 dark:text-slate-300 mt-2.5 leading-relaxed">
                  Focused board examination readiness, practical laboratory sessions, career guidance, and disciplined study habits.
                </p>
              </div>
              <div class="pt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs font-semibold text-navy dark:text-amber-300">
                <span></span>
                <a href="#admissions" class="text-crimson dark:text-amber-400 hover:underline">Inquire &rarr;</a>
              </div>
            </div>
          </article>
        </div>

        <div class="mt-12 bg-white dark:bg-navy-950 rounded-2xl p-6 sm:p-8 border border-slate-200/80 dark:border-slate-800 shadow-soft flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6 ">
          <div class="space-y-2 max-w-2xl">
            <div class="flex flex-wrap items-center gap-2">
              <span class="font-serif text-xl text-navy dark:text-white">Curriculum &amp; Academic Calendar</span>

            </div>
            <p class="text-sm text-slate-600 dark:text-slate-300">
              Detailed syllabus outlines, subject combinations, and term schedules are available at the Stadium Road Campus administrative office.
            </p>
          </div>
          <button type="button" data-open-apply class="px-6 py-3 rounded-xl bg-navy hover:bg-navy-light dark:bg-gold dark:hover:bg-gold-light text-white dark:text-navy-950 font-bold text-sm shrink-0 transition-colors">
            Request Academic Prospectus
          </button>
        </div>
      </div>
    </section>

    <section id="admissions" class="py-20 lg:py-28 bg-white dark:bg-navy-950 relative">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-start">
          <div class="lg:col-span-6 space-y-8 ">
            <div>
              <span class="text-xs font-bold uppercase tracking-widest text-crimson dark:text-amber-400">Admissions &amp; Enrollment</span>
              <h2 class="font-serif text-3xl sm:text-4xl text-navy dark:text-white mt-2 gold-underline">
                Join the EFA Family
              </h2>
              <p class="text-slate-600 dark:text-slate-300 mt-6 leading-relaxed">
                We welcome prospective parents and students to visit <strong class="text-navy dark:text-white">Stadium Road Campus</strong>, tour our classrooms, and meet our academic coordinators.
              </p>
            </div>

            <div class="space-y-4">
              <div class="flex items-start gap-4 p-4 rounded-2xl bg-surface-light dark:bg-navy border border-slate-200/70 dark:border-slate-800">
                <span class="w-9 h-9 rounded-xl bg-navy text-gold-light font-serif text-lg flex items-center justify-center shrink-0">1</span>
                <div>
                  <h3 class="font-bold text-navy dark:text-white text-base">Campus Visit &amp; Counseling</h3>
                  <p class="text-sm text-slate-600 dark:text-slate-300 mt-0.5">Submit an online inquiry or visit Stadium Road Campus to collect the admission form and prospectus.</p>
                </div>
              </div>

              <div class="flex items-start gap-4 p-4 rounded-2xl bg-surface-light dark:bg-navy border border-slate-200/70 dark:border-slate-800">
                <span class="w-9 h-9 rounded-xl bg-navy text-gold-light font-serif text-lg flex items-center justify-center shrink-0">2</span>
                <div>
                  <h3 class="font-bold text-navy dark:text-white text-base">Student Assessment / Interaction</h3>
                  <p class="text-sm text-slate-600 dark:text-slate-300 mt-0.5">Age-appropriate written diagnostic or readiness interaction. </p>
                </div>
              </div>

              <div class="flex items-start gap-4 p-4 rounded-2xl bg-surface-light dark:bg-navy border border-slate-200/70 dark:border-slate-800">
                <span class="w-9 h-9 rounded-xl bg-navy text-gold-light font-serif text-lg flex items-center justify-center shrink-0">3</span>
                <div>
                  <h3 class="font-bold text-navy dark:text-white text-base">Documentation &amp; Verification</h3>
                  <p class="text-sm text-slate-600 dark:text-slate-300 mt-0.5">Birth certificate / B-Form, previous school leaving certificate, and parent CNIC copy. </p>
                </div>
              </div>

              <div class="flex items-start gap-4 p-4 rounded-2xl bg-surface-light dark:bg-navy border border-slate-200/70 dark:border-slate-800">
                <span class="w-9 h-9 rounded-xl bg-crimson text-white font-serif text-lg flex items-center justify-center shrink-0">4</span>
                <div>
                  <h3 class="font-bold text-navy dark:text-white text-base">Fee Submission &amp; Confirmation</h3>
                  <p class="text-sm text-slate-600 dark:text-slate-300 mt-0.5">Complete enrollment formalities upon admission offer. </p>
                </div>
              </div>
            </div>
          </div>

          <div class="lg:col-span-6 ">
            <div class="bg-surface-light dark:bg-navy rounded-3xl p-6 sm:p-8 lg:p-10 shadow-card border border-slate-200 dark:border-slate-800">
              <div class="flex items-center justify-between gap-4 pb-6 border-b border-slate-200 dark:border-slate-700">
                <div>
                  <h3 class="font-serif text-2xl text-navy dark:text-white">Admission Inquiry &amp; Visit Booking</h3>
                  <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mt-1">Open a WhatsApp draft to review and send to the campus office.</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-xs font-bold shrink-0">
                  Fast Response
                </span>
              </div>

              <form id="admission-form" class="mt-6 space-y-4" method="post">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label for="student-name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Student Full Name *</label>
                    <input type="text" id="student-name" name="studentName" required placeholder="Enter student's name" class="w-full px-4 py-3 rounded-xl bg-white dark:bg-navy-950 border border-slate-300 dark:border-slate-700 text-sm focus:outline-none focus:ring-2 focus:ring-gold" />
                  </div>
                  <div>
                    <label for="parent-name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Parent / Guardian Name *</label>
                    <input type="text" id="parent-name" name="parentName" required placeholder="Enter parent's name" class="w-full px-4 py-3 rounded-xl bg-white dark:bg-navy-950 border border-slate-300 dark:border-slate-700 text-sm focus:outline-none focus:ring-2 focus:ring-gold" />
                  </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label for="parent-phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Phone / WhatsApp Number *</label>
                    <input type="tel" id="parent-phone" name="phone" required placeholder="03XX XXXXXXX" class="w-full px-4 py-3 rounded-xl bg-white dark:bg-navy-950 border border-slate-300 dark:border-slate-700 text-sm focus:outline-none focus:ring-2 focus:ring-gold" />
                  </div>
                  <div>
                    <label for="grade-applying" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Class / Wing Applying For *</label>
                    <select id="grade-applying" name="grade" required class="w-full px-4 py-3 rounded-xl bg-white dark:bg-navy-950 border border-slate-300 dark:border-slate-700 text-sm focus:outline-none focus:ring-2 focus:ring-gold">
                      <option value="">Select Program / Wing</option>
                      <option value="Early Years / Montessori">Early Years / Montessori [EDIT]</option>
                      <option value="Primary Wing">Primary Wing [EDIT]</option>
                      <option value="Middle Wing">Middle Wing [EDIT]</option>
                      <option value="Secondary / Matric Wing">Secondary / Matric Wing [EDIT]</option>
                    </select>
                  </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label for="inquiry-type" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Purpose</label>
                    <select id="inquiry-type" name="purpose" class="w-full px-4 py-3 rounded-xl bg-white dark:bg-navy-950 border border-slate-300 dark:border-slate-700 text-sm focus:outline-none focus:ring-2 focus:ring-gold">
                      <option value="Admission Inquiry">Admission Inquiry</option>
                      <option value="Book a Campus Visit">Book a Campus Visit</option>
                      <option value="Fee & Prospectus Details">Fee &amp; Prospectus Details</option>
                    </select>
                  </div>
                  <div>
                    <label for="visit-date" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Preferred Visit Date</label>
                    <input type="date" id="visit-date" name="visitDate" class="w-full px-4 py-3 rounded-xl bg-white dark:bg-navy-950 border border-slate-300 dark:border-slate-700 text-sm focus:outline-none focus:ring-2 focus:ring-gold" />
                  </div>
                </div>

                <div>
                  <label for="admission-notes" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">Additional Notes (Optional)</label>
                  <textarea id="admission-notes" name="notes" rows="2" placeholder="Previous school or specific questions..." class="w-full px-4 py-3 rounded-xl bg-white dark:bg-navy-950 border border-slate-300 dark:border-slate-700 text-sm focus:outline-none focus:ring-2 focus:ring-gold"></textarea>
                </div>

                <div id="admission-feedback" class="hidden rounded-xl p-4 text-sm font-medium"></div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                  <button type="submit" class="w-full py-3.5 px-5 rounded-xl bg-crimson hover:bg-crimson-hover text-white font-bold text-sm shadow-md transition-all">
                    Open WhatsApp draft
                  </button>

                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="campus-life" class="py-20 lg:py-28 bg-navy text-white relative overflow-hidden">
      <div class="pointer-events-none absolute top-0 right-0 w-96 h-96 bg-gold/10 rounded-full blur-3xl"></div>

      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-14 gap-6 ">
          <div>
            <span class="text-xs font-bold uppercase tracking-widest text-amber-400">Student Experience</span>
            <h2 class="font-serif text-3xl sm:text-4xl text-white mt-2 gold-underline">
              Vibrant &amp; Disciplined Campus Life
            </h2>
          </div>
          <p class="text-slate-300 text-sm sm:text-base max-w-md">
            Beyond textbooks, Stadium Road Campus nurtures confidence, teamwork, and practical skills.
          </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
          <div class="bg-white/5 border border-white/10 rounded-2xl p-6 hover:bg-white/10 hover:-translate-y-1 transition-all ">
            <div class="w-12 h-12 rounded-xl bg-gold/20 text-amber-300 flex items-center justify-center mb-5">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
              </svg>
            </div>
            <h3 class="font-serif text-xl text-white mb-2">Science &amp; IT Labs</h3>
            <p class="text-sm text-slate-300 leading-relaxed">
              Practical experimentation and digital literacy sessions designed to reinforce classroom theory.
            </p>
          </div>

          <div class="bg-white/5 border border-white/10 rounded-2xl p-6 hover:bg-white/10 hover:-translate-y-1 transition-all ">
            <div class="w-12 h-12 rounded-xl bg-crimson/30 text-rose-300 flex items-center justify-center mb-5">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
              </svg>
            </div>
            <h3 class="font-serif text-xl text-white mb-2">Library &amp; Reading</h3>
            <p class="text-sm text-slate-300 leading-relaxed">
              Curated reference books, literature, and quiet reading periods that cultivate lifelong reading habits.
            </p>
          </div>

          <div class="bg-white/5 border border-white/10 rounded-2xl p-6 hover:bg-white/10 hover:-translate-y-1 transition-all ">
            <div class="w-12 h-12 rounded-xl bg-gold/20 text-amber-300 flex items-center justify-center mb-5">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
            <h3 class="font-serif text-xl text-white mb-2">Co-Curricular &amp; Sports</h3>
            <p class="text-sm text-slate-300 leading-relaxed">
              Debates, Qirat &amp; Naat competitions, art exhibitions, and physical education for balanced growth.
            </p>
          </div>

          <div class="bg-white/5 border border-white/10 rounded-2xl p-6 hover:bg-white/10 hover:-translate-y-1 transition-all ">
            <div class="w-12 h-12 rounded-xl bg-crimson/30 text-rose-300 flex items-center justify-center mb-5">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
              </svg>
            </div>
            <h3 class="font-serif text-xl text-white mb-2">Safe &amp; Secure Campus</h3>
            <p class="text-sm text-slate-300 leading-relaxed">
              Monitored entry/exit, attentive staff supervision, and a disciplined, respectful atmosphere for every child.
            </p>
          </div>
        </div>
      </div>
    </section>

    <section id="gallery" class="py-20 lg:py-28 bg-surface-light dark:bg-navy-950">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-12 ">
          <div>
            <span class="text-xs font-bold uppercase tracking-widest text-crimson dark:text-amber-400">Campus Glimpses</span>
            <h2 class="font-serif text-3xl sm:text-4xl text-navy dark:text-white mt-2 gold-underline">
              Life at Stadium Road Campus
            </h2>
          </div>

          <div class="flex flex-wrap gap-2" role="tablist" aria-label="Gallery categories">
            <button type="button" data-filter="all" class="gallery-filter-btn px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-navy text-white shadow-sm transition-all">All</button>
            <button type="button" data-filter="campus" class="gallery-filter-btn px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-white dark:bg-navy text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-gold transition-all">Campus</button>
            <button type="button" data-filter="academics" class="gallery-filter-btn px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-white dark:bg-navy text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-gold transition-all">Academics</button>
            <button type="button" data-filter="events" class="gallery-filter-btn px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-white dark:bg-navy text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-gold transition-all">Events</button>
          </div>
        </div>

        <div id="gallery-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
          <figure data-category="campus" class="gallery-item group relative rounded-2xl overflow-hidden shadow-soft bg-white dark:bg-navy border border-slate-200/80 dark:border-slate-800 cursor-pointer ">
            <img src="{{ $photoUrl($photos->get(0)) ?? $panel('800x500', '0B1F3A', 'Campus+Facade+%26+Entrance') }}" alt="EFA School System Stadium Road Campus exterior entrance" class="w-full h-64 object-cover group-hover:scale-105 transition-transform duration-500" />
            <figcaption class="absolute inset-0 bg-gradient-to-t from-navy/90 via-navy/20 to-transparent opacity-90 flex flex-col justify-end p-5">
              <span class="text-[11px] font-bold uppercase tracking-wider text-amber-300">Campus</span>
              <p class="font-serif text-lg text-white">Stadium Road Campus Exterior</p>
            </figcaption>
          </figure>

          <figure data-category="academics" class="gallery-item group relative rounded-2xl overflow-hidden shadow-soft bg-white dark:bg-navy border border-slate-200/80 dark:border-slate-800 cursor-pointer ">
            <img src="{{ $photoUrl($photos->get(1)) ?? $panel('800x500', '132E53', 'Interactive+Classroom+Session') }}" alt="Students participating in an interactive classroom lesson" class="w-full h-64 object-cover group-hover:scale-105 transition-transform duration-500" />
            <figcaption class="absolute inset-0 bg-gradient-to-t from-navy/90 via-navy/20 to-transparent opacity-90 flex flex-col justify-end p-5">
              <span class="text-[11px] font-bold uppercase tracking-wider text-amber-300">Academics</span>
              <p class="font-serif text-lg text-white">Focused Classroom Learning</p>
            </figcaption>
          </figure>

          <figure data-category="academics" class="gallery-item group relative rounded-2xl overflow-hidden shadow-soft bg-white dark:bg-navy border border-slate-200/80 dark:border-slate-800 cursor-pointer ">
            <img src="{{ $photoUrl($photos->get(2)) ?? $panel('800x500', '0B1F3A', 'Science+%26+Computer+Lab') }}" alt="Students practicing experiments in the campus laboratory" class="w-full h-64 object-cover group-hover:scale-105 transition-transform duration-500" />
            <figcaption class="absolute inset-0 bg-gradient-to-t from-navy/90 via-navy/20 to-transparent opacity-90 flex flex-col justify-end p-5">
              <span class="text-[11px] font-bold uppercase tracking-wider text-amber-300">Academics</span>
              <p class="font-serif text-lg text-white">Practical Lab Sessions</p>
            </figcaption>
          </figure>

          <figure data-category="events" class="gallery-item group relative rounded-2xl overflow-hidden shadow-soft bg-white dark:bg-navy border border-slate-200/80 dark:border-slate-800 cursor-pointer ">
            <img src="{{ $photoUrl($photos->get(3)) ?? $panel('800x500', '991B1B', 'Morning+Assembly+%26+Discipline') }}" alt="Students gathered for morning assembly and national anthem" class="w-full h-64 object-cover group-hover:scale-105 transition-transform duration-500" />
            <figcaption class="absolute inset-0 bg-gradient-to-t from-navy/90 via-navy/20 to-transparent opacity-90 flex flex-col justify-end p-5">
              <span class="text-[11px] font-bold uppercase tracking-wider text-amber-300">Events</span>
              <p class="font-serif text-lg text-white">Morning Assembly &amp; Character Building</p>
            </figcaption>
          </figure>

          <figure data-category="events" class="gallery-item group relative rounded-2xl overflow-hidden shadow-soft bg-white dark:bg-navy border border-slate-200/80 dark:border-slate-800 cursor-pointer ">
            <img src="{{ $photoUrl($photos->get(4)) ?? $panel('800x500', '132E53', 'Annual+Co-Curricular+Day') }}" alt="Students showcasing projects during annual school event" class="w-full h-64 object-cover group-hover:scale-105 transition-transform duration-500" />
            <figcaption class="absolute inset-0 bg-gradient-to-t from-navy/90 via-navy/20 to-transparent opacity-90 flex flex-col justify-end p-5">
              <span class="text-[11px] font-bold uppercase tracking-wider text-amber-300">Events</span>
              <p class="font-serif text-lg text-white">Co-Curricular &amp; Student Presentations</p>
            </figcaption>
          </figure>

          <figure data-category="campus" class="gallery-item group relative rounded-2xl overflow-hidden shadow-soft bg-white dark:bg-navy border border-slate-200/80 dark:border-slate-800 cursor-pointer ">
            <img src="{{ $photoUrl($photos->get(5)) ?? $panel('800x500', '0B1F3A', 'Library+%26+Study+Corner') }}" alt="Campus library and student reading space" class="w-full h-64 object-cover group-hover:scale-105 transition-transform duration-500" />
            <figcaption class="absolute inset-0 bg-gradient-to-t from-navy/90 via-navy/20 to-transparent opacity-90 flex flex-col justify-end p-5">
              <span class="text-[11px] font-bold uppercase tracking-wider text-amber-300">Campus</span>
              <p class="font-serif text-lg text-white">Library &amp; Resource Center</p>
            </figcaption>
          </figure>
        </div>
      </div>
    </section>

    <section id="news" class="py-20 lg:py-28 bg-white dark:bg-navy">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 class="font-serif text-3xl sm:text-4xl text-navy dark:text-white">News &amp; Campus Updates</h2>
        <p class="mt-4">Follow the campus for school announcements and upcoming events.</p>
        <a class="mt-4 inline-block underline" href="https://www.facebook.com/efa.rwp.official/" target="_blank" rel="noopener noreferrer">Official Facebook page</a>
      </div>
    </section>

    <section id="contact" class="py-20 lg:py-28 bg-surface-light dark:bg-navy-950 border-t border-slate-200/70 dark:border-slate-800">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-14 ">
          <span class="text-xs font-bold uppercase tracking-widest text-crimson dark:text-amber-400">Get In Touch</span>
          <h2 class="font-serif text-3xl sm:text-4xl text-navy dark:text-white mt-2 gold-underline gold-underline-center">
            Visit or Contact Stadium Road Campus
          </h2>
          <p class="text-slate-600 dark:text-slate-300 mt-6 text-sm sm:text-base">
            Our administrative team is ready to assist parents and guardians with admissions, campus directions, and general inquiries.
          </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-stretch">
          <div class="lg:col-span-5 flex flex-col justify-between space-y-5 ">
            <div class="bg-white dark:bg-navy rounded-2xl p-6 shadow-soft border border-slate-200/80 dark:border-slate-800 space-y-5">
              <div class="flex items-start gap-4">
                <div class="w-11 h-11 rounded-xl bg-navy text-gold-light flex items-center justify-center shrink-0">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                  </svg>
                </div>
                <div>
                  <h3 class="font-bold text-navy dark:text-white text-sm">Campus Address</h3>
                  <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">Stadium Road, Rawalpindi, Pakistan</p>
                  <a href="https://www.google.com/maps?q=33.6515027,73.069811" target="_blank" rel="noopener noreferrer" class="inline-block text-xs font-bold text-crimson dark:text-amber-400 hover:underline mt-1">
                    Open in Google Maps (33.6515027, 73.069811) &rarr;
                  </a>
                </div>
              </div>

              <div class="flex items-start gap-4">
                <div class="w-11 h-11 rounded-xl bg-crimson text-white flex items-center justify-center shrink-0">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                  </svg>
                </div>
                <div>
                  <h3 class="font-bold text-navy dark:text-white text-sm">Phone / WhatsApp</h3>
                  <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">
                    <a href="tel:+923005101514" class="hover:text-navy dark:hover:text-white font-semibold">0300 5101514</a>
                    <span class="text-slate-400 mx-1">/</span>
                    <a href="https://wa.me/923005101514" target="_blank" rel="noopener noreferrer" class="hover:text-emerald-600 font-semibold">+92 300 5101514</a>
                  </p>
                </div>
              </div>

              <div class="flex items-start gap-4">
                <div class="w-11 h-11 rounded-xl bg-gold/20 text-gold-DEFAULT dark:text-amber-300 flex items-center justify-center shrink-0">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                  </svg>
                </div>
                <div>
                  <h3 class="font-bold text-navy dark:text-white text-sm">Email Address</h3>
                  <a href="mailto:fhafeez80@gmail.com" class="text-sm text-slate-600 dark:text-slate-300 hover:text-crimson dark:hover:text-amber-400 mt-1 block break-all">
                    fhafeez80@gmail.com
                  </a>
                </div>
              </div>

              <div class="flex items-start gap-4">
                <div class="w-11 h-11 rounded-xl bg-navy-light text-white flex items-center justify-center shrink-0">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9" />
                  </svg>
                </div>
                <div class="space-y-1">
                  <h3 class="font-bold text-navy dark:text-white text-sm">Official Online Channels</h3>
                  <a href="https://www.facebook.com/efa.rwp.official/" target="_blank" rel="noopener noreferrer" class="block text-sm text-blue-700 dark:text-blue-400 hover:underline">
                    Facebook: facebook.com/efa.rwp.official
                  </a>
                  <a href="http://www.efaschoolsystem.stadiumroadcampus.com/" target="_blank" rel="noopener noreferrer" class="block text-xs text-slate-500 dark:text-slate-400 hover:underline break-all">
                    Web: efaschoolsystem.stadiumroadcampus.com
                  </a>
                </div>
              </div>
            </div>

            <div class="bg-navy text-white rounded-2xl p-5 flex items-center justify-between gap-4">
              <div>
                <p class="text-xs uppercase tracking-wider text-amber-300 font-bold">Visiting Hours</p>
                <p class="text-sm text-slate-200 mt-0.5"></p>
              </div>
              <a href="tel:+923005101514" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold shrink-0 transition-colors">
                Call Now
              </a>
            </div>
          </div>

          <div class="lg:col-span-7 ">
            <div class="w-full h-full min-h-[380px] rounded-3xl overflow-hidden shadow-card border-4 border-white dark:border-slate-800 relative bg-slate-200 dark:bg-navy">
              <iframe
                title="EFA School System Stadium Road Campus Location Map"
                src="https://maps.google.com/maps?q=33.6515027,73.069811&z=16&output=embed"
                class="w-full h-full min-h-[380px] border-0"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
              ></iframe>
            </div>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="bg-navy-dark text-slate-300 border-t border-white/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10">
        <div class="space-y-4">
          <div>
            <p class="font-serif text-2xl text-white">EFA School System</p>
            <p class="text-xs font-bold uppercase tracking-widest text-amber-400 mt-0.5">Stadium Road Campus</p>
          </div>
          <p class="text-sm text-slate-400 leading-relaxed">
            Nurturing Academic Excellence, Character, and Bright Futures in the heart of Rawalpindi.
          </p>
          <div class="pt-1">
            <a href="https://www.facebook.com/efa.rwp.official/" target="_blank" rel="noopener noreferrer" aria-label="Official Facebook Page" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white/5 hover:bg-white/10 text-white text-xs font-semibold border border-white/10 transition-colors">
              <svg class="w-4 h-4 text-blue-400" fill="currentColor" viewBox="0 0 24 24">
                <path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" />
              </svg>
              <span>efa.rwp.official</span>
            </a>
          </div>
        </div>

        <div>
          <h4 class="font-serif text-lg text-white mb-4">Quick Links</h4>
          <ul class="space-y-2.5 text-sm">
            <li><a href="#about" class="hover:text-amber-300 transition-colors">About Campus</a></li>
            <li><a href="#academics" class="hover:text-amber-300 transition-colors">Academic Wings</a></li>
            <li><a href="#admissions" class="hover:text-amber-300 transition-colors">Admissions Process</a></li>
            <li><a href="#campus-life" class="hover:text-amber-300 transition-colors">Campus Facilities</a></li>
            <li><a href="#gallery" class="hover:text-amber-300 transition-colors">Photo Gallery</a></li>
          </ul>
        </div>

        <div>
          <h4 class="font-serif text-lg text-white mb-4">Parents &amp; Students</h4>
          <ul class="space-y-2.5 text-sm">
            <li><button type="button" data-open-apply class="hover:text-amber-300 transition-colors text-left">Online Admission Inquiry</button></li>
            <li><a href="#admissions" class="hover:text-amber-300 transition-colors">Book a Campus Tour</a></li>
            <li><a href="#news" class="hover:text-amber-300 transition-colors">News &amp; Notices</a></li>
            <li><a href="http://www.efaschoolsystem.stadiumroadcampus.com/" target="_blank" rel="noopener noreferrer" class="hover:text-amber-300 transition-colors">Official Website Portal</a></li>
          </ul>
        </div>

        <div>
          <h4 class="font-serif text-lg text-white mb-4">Contact Campus</h4>
          <ul class="space-y-3 text-sm text-slate-400">
            <li>Stadium Road, Rawalpindi, Pakistan</li>
            <li>
              <a href="tel:+923005101514" class="text-slate-200 hover:text-amber-300 font-semibold">0300 5101514</a>
              <span class="block text-xs text-slate-400">+92 300 5101514 (WhatsApp)</span>
            </li>
            <li>
              <a href="mailto:fhafeez80@gmail.com" class="hover:text-amber-300 break-all">fhafeez80@gmail.com</a>
            </li>
          </ul>
        </div>
      </div>

      <div class="mt-12 pt-8 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
        <p>&copy; <span id="current-year"></span> EFA School System, Stadium Road Campus. All rights reserved.</p>
        <p>Rawalpindi, Pakistan &bull; Coordinates: 33.6515027, 73.069811</p>
      </div>
    </div>
  </footer>

  <a
    href="https://wa.me/923005101514?text=Assalam-o-Alaikum%2C%20I%20am%20visiting%20the%20website%20of%20EFA%20School%20System%2C%20Stadium%20Road%20Campus%20and%20have%20an%20inquiry."
    target="_blank"
    rel="noopener noreferrer"
    aria-label="Chat with EFA School System on WhatsApp"
    class="fixed bottom-5 right-5 z-40 inline-flex items-center gap-2.5 px-4 py-3 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-xl hover:scale-105 transition-all"
  >
    <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24">
      <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824z" />
    </svg>
    <span class="hidden sm:inline">WhatsApp Us</span>
  </a>

  <div id="lightbox-modal" role="dialog" aria-modal="true" aria-label="Image Preview" class="fixed inset-0 z-50 bg-navy-950/90 backdrop-blur-md hidden items-center justify-center p-4">
    <div class="relative max-w-4xl w-full bg-navy rounded-2xl overflow-hidden shadow-2xl border border-white/15">
      <button id="close-lightbox" aria-label="Close preview" class="absolute top-3 right-3 z-10 p-2 rounded-full bg-navy/80 text-white hover:bg-crimson transition-colors">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
      <img id="lightbox-img"  alt="" class="w-full max-h-[75vh] object-contain bg-black" />
      <div class="p-4 flex items-center justify-between text-white">
        <p id="lightbox-caption" class="font-serif text-lg"></p>
        <span class="text-xs text-amber-300 font-semibold">EFA School System, Stadium Road Campus</span>
      </div>
    </div>
  </div>

  </body>
</html>
