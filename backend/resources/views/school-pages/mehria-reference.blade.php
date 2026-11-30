@php
    $photoUrl = fn ($photo) => $photo
        ? (isset($siteSubdomain) ? 'https://taleemfinder.pk' : '').route('directory.media', [$branch->slug, $photo->id], absolute: false)
        : null;
    $panel = function (string $size, string $color, string $label): string {
        [$width, $height] = explode('x', $size);
        $text = htmlspecialchars(urldecode($label), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$width.' '.$height.'">'
            .'<rect width="100%" height="100%" fill="#'.$color.'"/>'
            .'<text x="50%" y="50%" fill="white" text-anchor="middle" dominant-baseline="middle" font-family="sans-serif" font-size="'.round((int) $width / 34).'">'.$text.'</text></svg>';

        return 'data:image/svg+xml,'.rawurlencode($svg);
    };
@endphp
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Mehria Quality | Nurturing Curious Minds through STEAM &amp; Character</title>
  <meta name="description" content="Mehria Quality School in Bhara Kahu, Islamabad. Offering Pre-School / ECE through Matric with STEAM education, activity-based learning, separate classes for boys & girls, and strong character building." />

  <!-- Google Fonts: Baloo 2 & Nunito for Headings, Inter for Body -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Inter:wght@400;500;600;700&family=Nunito:wght@600;700;800&display=swap" rel="stylesheet" />

  <link rel="stylesheet" href="/school-themes/mehria-reference.css">
  @include('school-pages.theme-palette')
  <script src="/school-themes/mehria-reference.js" defer></script>
</head>
<body class="bg-white dark:bg-slate-950 text-navytext dark:text-slate-100 font-sans antialiased transition-colors duration-300 overflow-x-hidden selection:bg-vibrant-500 selection:text-white">

  <a class="mehria-skip" href="#main-content">Skip to content</a>
  <header id="navbar" class="sticky top-0 z-50 w-full bg-white/85 dark:bg-slate-900/85 backdrop-blur-md border-b border-royal-100/80 dark:border-slate-800 transition-colors duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-20">

        <a href="#home" class="flex items-center gap-3 group focus:outline-none">
          <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-royal-600 via-royal-700 to-tealbrand-600 p-2 shadow-md shadow-royal-600/20 group-hover:scale-105 transition-transform">
            <svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full text-white">
              <path d="M20 3L6 9V19C6 28.2 11.97 36.74 20 39C28.03 36.74 34 28.2 34 19V9L20 3Z" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>
              <circle cx="20" cy="19" r="3" fill="#F97316"/>
              <ellipse cx="20" cy="19" rx="9" ry="3.8" transform="rotate(30 20 19)" stroke="currentColor" stroke-width="1.8"/>
              <ellipse cx="20" cy="19" rx="9" ry="3.8" transform="rotate(-30 20 19)" stroke="currentColor" stroke-width="1.8"/>
            </svg>
          </div>
          <div class="flex flex-col">
            <span class="font-display font-extrabold text-xl sm:text-2xl tracking-tight text-royal-700 dark:text-white leading-none">
              Mehria <span class="text-vibrant-500">Quality</span>
            </span>
            <span class="text-[11px] font-semibold tracking-wider uppercase text-tealbrand-600 dark:text-tealbrand-400 mt-0.5">
              ECE to Matric • STEAM School
            </span>
          </div>
        </a>

        <nav class="hidden xl:flex items-center gap-6 text-sm font-semibold text-slate-700 dark:text-slate-200">
          <a href="#home" class="hover:text-royal-600 dark:hover:text-vibrant-400 transition-colors">Home</a>
          <a href="#about" class="hover:text-royal-600 dark:hover:text-vibrant-400 transition-colors">About</a>
          <a href="#programs" class="hover:text-royal-600 dark:hover:text-vibrant-400 transition-colors">Programs</a>
          <a href="#steam" class="hover:text-royal-600 dark:hover:text-vibrant-400 transition-colors">STEAM Lab</a>
          <a href="#campus" class="hover:text-royal-600 dark:hover:text-vibrant-400 transition-colors">Campus Life</a>
          <a href="#admissions" class="hover:text-royal-600 dark:hover:text-vibrant-400 transition-colors">Admissions</a>
          <a href="#gallery" class="hover:text-royal-600 dark:hover:text-vibrant-400 transition-colors">Gallery</a>
          <a href="#contact" class="hover:text-royal-600 dark:hover:text-vibrant-400 transition-colors">Contact</a>
        </nav>

        <div class="flex items-center gap-2.5 sm:gap-3">
          <button id="theme-toggle" type="button" aria-label="Toggle dark mode" class="p-2.5 rounded-xl bg-skybg dark:bg-slate-800 text-royal-700 dark:text-amber-400 hover:bg-royal-100 dark:hover:bg-slate-700 transition-colors focus:outline-none focus:ring-2 focus:ring-royal-500">
            <svg id="theme-sun" class="w-5 h-5 hidden dark:block" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <circle cx="12" cy="12" r="4"></circle>
              <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
            </svg>
            <svg id="theme-moon" class="w-5 h-5 block dark:hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"></path>
            </svg>
          </button>

          <a href="#admissions" class="hidden sm:inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-gradient-to-r from-vibrant-500 to-vibrant-600 hover:from-vibrant-600 hover:to-orange-700 text-white font-heading font-bold text-sm shadow-lg shadow-vibrant-500/25 hover:shadow-vibrant-500/40 hover:-translate-y-0.5 transition-all">
            <span>Enroll Now</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
            </svg>
          </a>

          <button id="mobile-menu-btn" type="button" aria-label="Open navigation menu" aria-expanded="false" class="xl:hidden p-2.5 rounded-xl bg-royal-50 dark:bg-slate-800 text-royal-700 dark:text-slate-200 hover:bg-royal-100 dark:hover:bg-slate-700 transition-colors">
            <svg id="hamburger-open" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
            <svg id="hamburger-close" class="w-6 h-6 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
      </div>
    </div>

    <div id="mobile-menu" class="hidden xl:hidden bg-white dark:bg-slate-900 border-b border-royal-100 dark:border-slate-800 px-4 pt-2 pb-6 shadow-xl">
      <nav class="flex flex-col space-y-2 text-base font-semibold text-slate-700 dark:text-slate-200">
        <a href="#home" class="mobile-link px-3 py-2.5 rounded-xl hover:bg-skybg dark:hover:bg-slate-800 hover:text-royal-600">Home</a>
        <a href="#about" class="mobile-link px-3 py-2.5 rounded-xl hover:bg-skybg dark:hover:bg-slate-800 hover:text-royal-600">About</a>
        <a href="#programs" class="mobile-link px-3 py-2.5 rounded-xl hover:bg-skybg dark:hover:bg-slate-800 hover:text-royal-600">Programs</a>
        <a href="#steam" class="mobile-link px-3 py-2.5 rounded-xl hover:bg-skybg dark:hover:bg-slate-800 hover:text-royal-600">STEAM Lab</a>
        <a href="#campus" class="mobile-link px-3 py-2.5 rounded-xl hover:bg-skybg dark:hover:bg-slate-800 hover:text-royal-600">Campus Life</a>
        <a href="#admissions" class="mobile-link px-3 py-2.5 rounded-xl hover:bg-skybg dark:hover:bg-slate-800 hover:text-royal-600">Admissions</a>
        <a href="#gallery" class="mobile-link px-3 py-2.5 rounded-xl hover:bg-skybg dark:hover:bg-slate-800 hover:text-royal-600">Gallery</a>
        <a href="#contact" class="mobile-link px-3 py-2.5 rounded-xl hover:bg-skybg dark:hover:bg-slate-800 hover:text-royal-600">Contact</a>
        <div class="pt-3">
          <a href="#admissions" class="mobile-link w-full flex items-center justify-center gap-2 px-5 py-3 rounded-2xl bg-gradient-to-r from-vibrant-500 to-vibrant-600 text-white font-heading font-bold shadow-md">
            Enroll Now
          </a>
        </div>
      </nav>
    </div>
  </header>

  <main id="main-content">
    <section id="home" class="relative overflow-hidden bg-gradient-to-b from-skybg via-white to-white dark:from-slate-900 dark:via-slate-950 dark:to-slate-950 pt-10 pb-20 lg:pt-16 lg:pb-28">

      <div aria-hidden="true" class="pointer-events-none absolute -top-24 -left-24 w-96 h-96 rounded-full bg-royal-200/40 dark:bg-royal-900/20 blur-3xl"></div>
      <div aria-hidden="true" class="pointer-events-none absolute top-1/3 -right-24 w-96 h-96 rounded-full bg-tealbrand-200/40 dark:bg-tealbrand-900/20 blur-3xl"></div>
      <div aria-hidden="true" class="pointer-events-none absolute bottom-0 left-1/3 w-80 h-80 rounded-full bg-vibrant-200/30 dark:bg-vibrant-900/15 blur-3xl"></div>

      <svg aria-hidden="true" class="pointer-events-none hidden md:block absolute top-14 left-10 w-16 h-16 text-royal-300/60 dark:text-royal-700/40 animate-spin-slow" viewBox="0 0 64 64" fill="none">
        <circle cx="32" cy="32" r="4" fill="currentColor"/>
        <ellipse cx="32" cy="32" rx="26" ry="10" stroke="currentColor" stroke-width="2"/>
        <ellipse cx="32" cy="32" rx="26" ry="10" transform="rotate(60 32 32)" stroke="currentColor" stroke-width="2"/>
        <ellipse cx="32" cy="32" rx="26" ry="10" transform="rotate(120 32 32)" stroke="currentColor" stroke-width="2"/>
      </svg>

      <svg aria-hidden="true" class="pointer-events-none hidden md:block absolute bottom-16 left-12 w-14 h-14 text-tealbrand-400/50 dark:text-tealbrand-700/40 animate-float-slow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
        <path d="M9 18h6M10 22h4M12 2a7 7 0 00-4 12.74V17h8v-2.26A7 7 0 0012 2z" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>

      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-10 items-center">

          <div class="lg:col-span-6 text-center lg:text-left space-y-6">
            <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white dark:bg-slate-800 border border-royal-200 dark:border-slate-700 shadow-sm">
              <span class="w-2.5 h-2.5 rounded-full bg-tealbrand-500 animate-pulse"></span>
              <span class="text-xs sm:text-sm font-bold text-royal-700 dark:text-royal-300 tracking-wide">
                Pre-School / ECE to Matric • Bhara Kahu, Islamabad
              </span>
            </div>

            <h1 class="font-display font-extrabold text-4xl sm:text-5xl lg:text-6xl text-navytext dark:text-white leading-[1.12] tracking-tight">
              Nurturing Curious Minds through <span class="text-transparent bg-clip-text bg-gradient-to-r from-royal-600 via-tealbrand-600 to-vibrant-500">STEAM, Innovation</span> &amp; Strong Character.
            </h1>

            <p class="text-base sm:text-lg text-slate-600 dark:text-slate-300 max-w-2xl mx-auto lg:mx-0 leading-relaxed">
              Welcome to <strong class="text-royal-700 dark:text-royal-300 font-semibold">Mehria Quality</strong> — where hands-on activity-based learning, modern technology integration, and timeless moral values prepare every child for a bright future in a supportive campus environment.
            </p>

            <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-4 pt-2">
              <a href="#admissions" class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-8 py-4 rounded-2xl bg-gradient-to-r from-vibrant-500 to-vibrant-600 hover:from-vibrant-600 hover:to-orange-700 text-white font-heading font-extrabold text-base shadow-xl shadow-vibrant-500/30 hover:-translate-y-1 transition-all">
                <span>Enroll Now</span>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                </svg>
              </a>

              <a href="#contact" class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-8 py-4 rounded-2xl bg-white dark:bg-slate-800 hover:bg-royal-50 dark:hover:bg-slate-700 text-royal-700 dark:text-white border-2 border-royal-200 dark:border-slate-700 font-heading font-extrabold text-base shadow-md hover:-translate-y-1 transition-all">
                <svg class="w-5 h-5 text-tealbrand-600 dark:text-tealbrand-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>Visit Our Campus</span>
              </a>
            </div>

            <div class="pt-4 flex flex-wrap items-center justify-center lg:justify-start gap-x-6 gap-y-2 text-xs sm:text-sm font-semibold text-slate-600 dark:text-slate-400">
              <span class="flex items-center gap-1.5">
                <svg class="w-4 h-4 text-tealbrand-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                Separate Boys &amp; Girls Classes
              </span>
              <span class="flex items-center gap-1.5">
                <svg class="w-4 h-4 text-tealbrand-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                Activity-Based STEAM Curriculum
              </span>
            </div>
          </div>

          <div class="lg:col-span-6 relative">
            <div class="relative mx-auto max-w-lg lg:max-w-none">

              <div class="grid grid-cols-12 gap-4 items-center">
                <div class="col-span-7 relative rounded-3xl overflow-hidden shadow-2xl border-4 border-white dark:border-slate-800 transform -rotate-1 hover:rotate-0 transition-transform duration-300">
                  <img src="{{ $photoUrl($photos->get(0)) ?? $panel('800x900', '1D4ED8', 'STEAM+Lab+Exploration') }}" alt="{{ $photos->get(0)?->alt_text ?: 'Students conducting hands-on science and robotics experiments in Mehria Quality STEAM Lab' }}" class="w-full h-72 sm:h-80 object-cover" />
                  <div class="absolute bottom-3 left-3 right-3 bg-white/95 dark:bg-slate-900/95 backdrop-blur-sm px-3.5 py-2 rounded-2xl shadow">
                    <p class="text-xs font-bold text-royal-700 dark:text-royal-300">Hands-On STEAM Lab</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Learning by building &amp; experimenting</p>
                  </div>
                </div>

                <div class="col-span-5 space-y-4">
                  <div class="rounded-3xl overflow-hidden shadow-xl border-4 border-white dark:border-slate-800 transform rotate-2 hover:rotate-0 transition-transform duration-300">
                    <img src="{{ $photoUrl($photos->get(1)) ?? $panel('600x500', '0D9488', 'ECE+Creative+Learning') }}" alt="{{ $photos->get(1)?->alt_text ?: 'Early Childhood Education students engaged in colorful activity-based learning' }}" class="w-full h-36 sm:h-40 object-cover" />
                  </div>
                  <div class="rounded-3xl overflow-hidden shadow-xl border-4 border-white dark:border-slate-800 transform -rotate-2 hover:rotate-0 transition-transform duration-300">
                    <img src="{{ $photoUrl($photos->get(2)) ?? $panel('600x500', 'F97316', 'Smart+Classrooms') }}" alt="{{ $photos->get(2)?->alt_text ?: 'Students collaborating with digital technology integration in class' }}" class="w-full h-36 sm:h-40 object-cover" />
                  </div>
                </div>
              </div>

              <div class="animate-float-slow absolute -top-5 -left-3 sm:-left-6 bg-white dark:bg-slate-800 p-3.5 rounded-2xl shadow-xl border border-royal-100 dark:border-slate-700 flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-xl bg-vibrant-100 dark:bg-vibrant-500/20 text-vibrant-600 dark:text-vibrant-400 flex items-center justify-center">
                  <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.59 14.37a6 6 0 01-5.84 7.38v-4.8m5.84-2.58a14.98 14.98 0 006.16-12.12A14.98 14.98 0 009.631 8.41m5.96 5.96a14.926 14.926 0 01-5.841 2.58m-.119-8.54a6 6 0 00-7.381 5.84h4.8m2.581-5.84a14.927 14.927 0 00-2.58 5.84m2.699 2.7c-.103.021-.207.041-.311.06a15.09 15.09 0 01-2.448-2.448 14.9 14.9 0 01.06-.312m-2.24 2.39a4.493 4.493 0 00-1.757 4.306 4.493 4.493 0 004.306-1.758M16.5 9a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z" />
                  </svg>
                </div>
                <div>
                  <p class="text-xs font-extrabold text-navytext dark:text-white">STEAM Focus</p>
                  <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Future-Ready Skills</p>
                </div>
              </div>

              <div class="animate-float-medium absolute -bottom-5 right-2 sm:-right-4 bg-white dark:bg-slate-800 p-3.5 rounded-2xl shadow-xl border border-tealbrand-100 dark:border-slate-700 flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-xl bg-tealbrand-100 dark:bg-tealbrand-500/20 text-tealbrand-600 dark:text-tealbrand-400 flex items-center justify-center">
                  <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                  </svg>
                </div>
                <div>
                  <p class="text-xs font-extrabold text-navytext dark:text-white">Character Building</p>
                  <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Values &amp; Leadership</p>
                </div>
              </div>

            </div>
          </div>

        </div>
      </div>
    </section>



    <section id="about" class="py-20 lg:py-28 bg-white dark:bg-slate-950 relative">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center ">

          <div class="lg:col-span-5 relative">
            <div class="relative rounded-3xl overflow-hidden shadow-2xl border-4 border-skybg dark:border-slate-800">
              <img src="{{ $photoUrl($photos->get(3)) ?? $panel('800x650', '1E40AF', 'Mehria+Quality+Campus+Bhara+Kahu') }}" alt="{{ $photos->get(3)?->alt_text ?: 'Mehria Quality School campus building and welcoming learning spaces in Bhara Kahu, Islamabad' }}" class="w-full h-80 sm:h-96 object-cover" />
            </div>
            <div class="mt-4 sm:mt-0 sm:absolute sm:-bottom-6 sm:-right-6 bg-vibrant-500 text-white p-5 rounded-3xl shadow-xl max-w-xs">
              <p class="font-display font-extrabold text-lg leading-snug">Pre-School / ECE to Matric</p>
              <p class="text-xs text-orange-100 mt-1">Located conveniently near Bilal Masjid, Jillani Town Rd, Bhara Kahu, Islamabad.</p>
            </div>
          </div>

          <div class="lg:col-span-7 space-y-6">
            <span class="inline-block px-4 py-1.5 rounded-full bg-royal-50 dark:bg-royal-900/40 text-royal-700 dark:text-royal-300 font-heading font-bold text-xs uppercase tracking-wider">
              About Mehria Quality
            </span>
            <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-navytext dark:text-white leading-tight">
              Inspiring Lifelong Learners with <span class="text-royal-600 dark:text-royal-400">Purpose</span> &amp; <span class="text-tealbrand-600 dark:text-tealbrand-400">Integrity</span>
            </h2>
            <p class="text-slate-600 dark:text-slate-300 text-base leading-relaxed">
              At <strong>Mehria Quality</strong>, we believe that true education balances intellectual curiosity with moral strength. Serving families in Bhara Kahu, Islamabad from Early Childhood Education (ECE) through Matriculation, our school blends modern STEAM instruction and technology integration with structured, supportive classrooms—including separate classes for boys and girls.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
              <div class="p-5 rounded-2xl bg-skybg dark:bg-slate-900 border border-royal-100 dark:border-slate-800 hover:-translate-y-1 transition-transform">
                <div class="w-10 h-10 rounded-xl bg-royal-600 text-white flex items-center justify-center mb-3">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                  </svg>
                </div>
                <h3 class="font-heading font-extrabold text-base text-navytext dark:text-white">Our Mission</h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 mt-1.5 leading-relaxed">
                  To deliver engaging, activity-based STEAM education that sparks critical thinking, creativity, and academic confidence in every student.
                </p>
              </div>

              <div class="p-5 rounded-2xl bg-tealbrand-50 dark:bg-slate-900 border border-tealbrand-100 dark:border-slate-800 hover:-translate-y-1 transition-transform">
                <div class="w-10 h-10 rounded-xl bg-tealbrand-600 text-white flex items-center justify-center mb-3">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </div>
                <h3 class="font-heading font-extrabold text-base text-navytext dark:text-white">Our Vision</h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 mt-1.5 leading-relaxed">
                  To be a trusted educational cornerstone in Islamabad, developing ethical, innovative citizens prepared to lead in a rapidly evolving world.
                </p>
              </div>

              <div class="p-5 rounded-2xl bg-vibrant-50 dark:bg-slate-900 border border-vibrant-100 dark:border-slate-800 hover:-translate-y-1 transition-transform">
                <div class="w-10 h-10 rounded-xl bg-vibrant-500 text-white flex items-center justify-center mb-3">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                  </svg>
                </div>
                <h3 class="font-heading font-extrabold text-base text-navytext dark:text-white">Character Building</h3>
                <p class="text-xs text-slate-600 dark:text-slate-400 mt-1.5 leading-relaxed">
                  We nurture respect, honesty, empathy, and self-discipline daily—ensuring strong character stands alongside academic achievement.
                </p>
              </div>
            </div>
          </div>

        </div>
      </div>
    </section>

    <section id="programs" class="py-20 lg:py-28 bg-skybg dark:bg-slate-900/60 relative overflow-hidden">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 ">

        <div class="text-center max-w-3xl mx-auto space-y-3">
          <span class="inline-block px-4 py-1.5 rounded-full bg-white dark:bg-slate-800 text-tealbrand-600 dark:text-tealbrand-400 font-heading font-bold text-xs uppercase tracking-wider shadow-sm">
            Academic Pathway
          </span>
          <h2 class="font-display font-extrabold text-3xl sm:text-4xl lg:text-5xl text-navytext dark:text-white">
            Programs from <span class="text-royal-600 dark:text-royal-400">ECE</span> through <span class="text-vibrant-500">Matric</span>
          </h2>
          <p class="text-slate-600 dark:text-slate-300 text-sm sm:text-base">
            Explore our structured, age-appropriate learning stages designed to build strong foundations and confident learners.
          </p>
        </div>

        <div role="tablist" aria-label="Academic Programs" class="mt-10 flex flex-wrap justify-center gap-3">
          <button type="button" role="tab" aria-selected="true" data-program="ece" class="program-tab active px-6 py-3 rounded-2xl font-heading font-extrabold text-sm sm:text-base transition-all bg-royal-600 text-white shadow-lg shadow-royal-600/25">
            Pre-School / ECE
          </button>
          <button type="button" role="tab" aria-selected="false" data-program="primary" class="program-tab px-6 py-3 rounded-2xl font-heading font-extrabold text-sm sm:text-base transition-all bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-royal-50 dark:hover:bg-slate-700 border border-royal-100 dark:border-slate-700">
            Primary Section
          </button>
          <button type="button" role="tab" aria-selected="false" data-program="middle" class="program-tab px-6 py-3 rounded-2xl font-heading font-extrabold text-sm sm:text-base transition-all bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-royal-50 dark:hover:bg-slate-700 border border-royal-100 dark:border-slate-700">
            Middle Section
          </button>
          <button type="button" role="tab" aria-selected="false" data-program="matric" class="program-tab px-6 py-3 rounded-2xl font-heading font-extrabold text-sm sm:text-base transition-all bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-royal-50 dark:hover:bg-slate-700 border border-royal-100 dark:border-slate-700">
            Matriculation
          </button>
        </div>

        <div class="mt-10 bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-10 shadow-xl border border-royal-100 dark:border-slate-800">

          <div id="panel-ece" class="program-panel grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-5">
              <img src="{{ $photoUrl($photos->get(4)) ?? $panel('800x550', '0D9488', 'Pre-School+%26+ECE+Activity+Zone') }}" alt="{{ $photos->get(4)?->alt_text ?: 'Early Childhood Education classroom with sensory play and interactive learning stations' }}" class="w-full h-64 sm:h-72 object-cover rounded-2xl shadow-md" />
            </div>
            <div class="lg:col-span-7 space-y-4">
              <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full bg-tealbrand-100 dark:bg-tealbrand-900/40 text-tealbrand-700 dark:text-tealbrand-300 text-xs font-bold">Playgroup • Nursery • Prep</span>
                <span class="px-3 py-1 rounded-full bg-vibrant-100 dark:bg-vibrant-900/40 text-vibrant-700 dark:text-vibrant-300 text-xs font-bold"></span>
              </div>
              <h3 class="font-display font-extrabold text-2xl sm:text-3xl text-navytext dark:text-white">
                Pre-School &amp; Early Childhood Education (ECE)
              </h3>
              <p class="text-slate-600 dark:text-slate-300 text-sm sm:text-base leading-relaxed">
                Our ECE program creates a joyful, safe first school experience built around guided play, sensory exploration, storytelling, early numeracy, and foundational STEAM curiosity. Children develop social confidence, language skills, and positive habits in a nurturing environment.
              </p>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-tealbrand-500"></span> Play &amp; Activity-Based Discovery
                </div>
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-tealbrand-500"></span> Phonics, Storytelling &amp; Arts
                </div>
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-tealbrand-500"></span> Social Manners &amp; Sharing Values
                </div>
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-tealbrand-500"></span> Motor Skills &amp; Early Shapes/Numbers
                </div>
              </div>
            </div>
          </div>

          <div id="panel-primary" class="program-panel hidden grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-5">
              <img src="{{ $photoUrl($photos->get(5)) ?? $panel('800x550', '1D4ED8', 'Primary+School+STEAM+Projects') }}" alt="{{ $photos->get(5)?->alt_text ?: 'Primary grade students working together on hands-on science and math projects' }}" class="w-full h-64 sm:h-72 object-cover rounded-2xl shadow-md" />
            </div>
            <div class="lg:col-span-7 space-y-4">
              <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full bg-royal-100 dark:bg-royal-900/40 text-royal-700 dark:text-royal-300 text-xs font-bold">Grades 1 to 5</span>
                <span class="px-3 py-1 rounded-full bg-vibrant-100 dark:bg-vibrant-900/40 text-vibrant-700 dark:text-vibrant-300 text-xs font-bold">Separate Boys &amp; Girls Classes</span>
              </div>
              <h3 class="font-display font-extrabold text-2xl sm:text-3xl text-navytext dark:text-white">
                Primary School Foundation
              </h3>
              <p class="text-slate-600 dark:text-slate-300 text-sm sm:text-base leading-relaxed">
                In the Primary years, students transition from learning to read to reading to learn. Core subjects—English, Urdu, Mathematics, General Science, and Islamic/Moral Studies—are reinforced through hands-on STEAM models, interactive digital lessons, and collaborative projects.
              </p>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-royal-600"></span> Conceptual Math &amp; Science Labs
                </div>
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-royal-600"></span> Digital Literacy &amp; Tech Integration
                </div>
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-royal-600"></span> Public Speaking &amp; Creative Writing
                </div>
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-royal-600"></span> Daily Ethics &amp; Teamwork Activities
                </div>
              </div>
            </div>
          </div>

          <div id="panel-middle" class="program-panel hidden grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-5">
              <img src="{{ $photoUrl($photos->get(6)) ?? $panel('800x550', 'F97316', 'Middle+School+Innovation+Lab') }}" alt="{{ $photos->get(6)?->alt_text ?: 'Middle school students collaborating on engineering and computer technology tasks' }}" class="w-full h-64 sm:h-72 object-cover rounded-2xl shadow-md" />
            </div>
            <div class="lg:col-span-7 space-y-4">
              <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full bg-vibrant-100 dark:bg-vibrant-900/40 text-vibrant-700 dark:text-vibrant-300 text-xs font-bold">Grades 6 to 8</span>
                <span class="px-3 py-1 rounded-full bg-tealbrand-100 dark:bg-tealbrand-900/40 text-tealbrand-700 dark:text-tealbrand-300 text-xs font-bold">Separate Boys &amp; Girls Classes</span>
              </div>
              <h3 class="font-display font-extrabold text-2xl sm:text-3xl text-navytext dark:text-white">
                Middle School Exploration &amp; Inquiry
              </h3>
              <p class="text-slate-600 dark:text-slate-300 text-sm sm:text-base leading-relaxed">
                Our Middle section deepens analytical thinking and independent problem-solving. Students engage in structured laboratory experiments, computer science, engineering design challenges, and leadership opportunities through debates, sports, and student clubs.
              </p>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-vibrant-500"></span> Applied STEAM &amp; Coding Basics
                </div>
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-vibrant-500"></span> Critical Thinking &amp; Research Skills
                </div>
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-vibrant-500"></span> Co-Curricular Clubs &amp; Sports
                </div>
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-vibrant-500"></span> Mentorship &amp; Character Leadership
                </div>
              </div>
            </div>
          </div>

          <div id="panel-matric" class="program-panel hidden grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-5">
              <img src="{{ $photoUrl($photos->get(7)) ?? $panel('800x550', '1E3A8A', 'Matric+Science+%26+Computer+Labs') }}" alt="{{ $photos->get(7)?->alt_text ?: 'Matriculation students preparing in dedicated science and computer laboratories' }}" class="w-full h-64 sm:h-72 object-cover rounded-2xl shadow-md" />
            </div>
            <div class="lg:col-span-7 space-y-4">
              <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full bg-royal-100 dark:bg-royal-900/40 text-royal-700 dark:text-royal-300 text-xs font-bold">Grades 9 &amp; 10 (SSC)</span>
                <span class="px-3 py-1 rounded-full bg-tealbrand-100 dark:bg-tealbrand-900/40 text-tealbrand-700 dark:text-tealbrand-300 text-xs font-bold"></span>
              </div>
              <h3 class="font-display font-extrabold text-2xl sm:text-3xl text-navytext dark:text-white">
                Matriculation (Secondary School)
              </h3>
              <p class="text-slate-600 dark:text-slate-300 text-sm sm:text-base leading-relaxed">
                Focused academic mentorship prepares Grade 9 and 10 students for board examinations while retaining practical understanding. Separate classes for boys and girls ensure focused instruction, regular assessments, well-equipped science &amp; computer labs, and career guidance.
              </p>
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-royal-600"></span> Science &amp; Computer Science Streams
                </div>
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-royal-600"></span> Practical Lab Work &amp; Concept Mastery
                </div>
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-royal-600"></span> Structured Test Series &amp; Feedback
                </div>
                <div class="flex items-center gap-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200">
                  <span class="w-2 h-2 rounded-full bg-royal-600"></span> Discipline, Ethics &amp; Future Readiness
                </div>
              </div>
            </div>
          </div>

        </div>
      </div>
    </section>

    <section id="steam" class="py-20 lg:py-28 bg-white dark:bg-slate-950 relative overflow-hidden">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 ">

        <div class="text-center max-w-3xl mx-auto space-y-3">
          <span class="inline-block px-4 py-1.5 rounded-full bg-vibrant-50 dark:bg-vibrant-900/30 text-vibrant-600 dark:text-vibrant-400 font-heading font-bold text-xs uppercase tracking-wider">
            Our Core Methodology
          </span>
          <h2 class="font-display font-extrabold text-3xl sm:text-4xl lg:text-5xl text-navytext dark:text-white">
            Learning by Doing with <span class="text-royal-600 dark:text-royal-400">S</span><span class="text-tealbrand-600 dark:text-tealbrand-400">T</span><span class="text-vibrant-500">E</span><span class="text-purple-600 dark:text-purple-400">A</span><span class="text-amber-500">M</span>
          </h2>
          <p class="text-slate-600 dark:text-slate-300 text-sm sm:text-base">
            Instead of passive rote memorization, Mehria Quality connects five interconnected disciplines through real-world projects and hands-on discovery.
          </p>
        </div>

        <div class="mt-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6">

          <div class="group rounded-3xl p-6 bg-gradient-to-b from-royal-50 to-white dark:from-slate-900 dark:to-slate-900 border-2 border-royal-100 dark:border-slate-800 hover:border-royal-500 shadow-md hover:shadow-xl hover:-translate-y-2 transition-all duration-300">
            <div class="w-14 h-14 rounded-2xl bg-royal-600 text-white flex items-center justify-center shadow-lg shadow-royal-600/30 group-hover:scale-110 transition-transform">
              <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="2" fill="currentColor"/>
                <ellipse cx="12" cy="12" rx="10" ry="4" transform="rotate(30 12 12)"/>
                <ellipse cx="12" cy="12" rx="10" ry="4" transform="rotate(-30 12 12)"/>
                <ellipse cx="12" cy="12" rx="10" ry="4" transform="rotate(90 12 12)"/>
              </svg>
            </div>
            <div class="mt-5">
              <span class="font-display font-extrabold text-3xl text-royal-600 dark:text-royal-400">S</span>
              <h3 class="font-heading font-extrabold text-xl text-navytext dark:text-white inline-block ml-1">cience</h3>
              <p class="mt-2 text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                Observation, hypothesis testing, and guided experiments that turn everyday phenomena into exciting discoveries.
              </p>
            </div>
          </div>

          <div class="group rounded-3xl p-6 bg-gradient-to-b from-tealbrand-50 to-white dark:from-slate-900 dark:to-slate-900 border-2 border-tealbrand-100 dark:border-slate-800 hover:border-tealbrand-500 shadow-md hover:shadow-xl hover:-translate-y-2 transition-all duration-300">
            <div class="w-14 h-14 rounded-2xl bg-tealbrand-600 text-white flex items-center justify-center shadow-lg shadow-tealbrand-600/30 group-hover:scale-110 transition-transform">
              <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="4" y="4" width="16" height="16" rx="2"/>
                <rect x="9" y="9" width="6" height="6"/>
                <path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/>
              </svg>
            </div>
            <div class="mt-5">
              <span class="font-display font-extrabold text-3xl text-tealbrand-600 dark:text-tealbrand-400">T</span>
              <h3 class="font-heading font-extrabold text-xl text-navytext dark:text-white inline-block ml-1">echnology</h3>
              <p class="mt-2 text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                Smart classroom tools, foundational computing, and responsible digital fluency for modern learners.
              </p>
            </div>
          </div>

          <div class="group rounded-3xl p-6 bg-gradient-to-b from-vibrant-50 to-white dark:from-slate-900 dark:to-slate-900 border-2 border-vibrant-100 dark:border-slate-800 hover:border-vibrant-500 shadow-md hover:shadow-xl hover:-translate-y-2 transition-all duration-300">
            <div class="w-14 h-14 rounded-2xl bg-vibrant-500 text-white flex items-center justify-center shadow-lg shadow-vibrant-500/30 group-hover:scale-110 transition-transform">
              <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="3"/>
                <path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"/>
              </svg>
            </div>
            <div class="mt-5">
              <span class="font-display font-extrabold text-3xl text-vibrant-500">E</span>
              <h3 class="font-heading font-extrabold text-xl text-navytext dark:text-white inline-block ml-1">ngineering</h3>
              <p class="mt-2 text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                Designing prototypes, structural challenges, and teamwork tasks that build resilience and practical ingenuity.
              </p>
            </div>
          </div>

          <div class="group rounded-3xl p-6 bg-gradient-to-b from-purple-50 to-white dark:from-slate-900 dark:to-slate-900 border-2 border-purple-100 dark:border-slate-800 hover:border-purple-500 shadow-md hover:shadow-xl hover:-translate-y-2 transition-all duration-300">
            <div class="w-14 h-14 rounded-2xl bg-purple-600 text-white flex items-center justify-center shadow-lg shadow-purple-600/30 group-hover:scale-110 transition-transform">
              <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.53 16.122a3 3 0 00-5.78 1.128 2.25 2.25 0 01-2.4 2.245 4.5 4.5 0 008.4-2.245c0-.399-.078-.78-.22-1.128zm0 0a15.998 15.998 0 003.388-1.62m-5.043-.025a15.994 15.994 0 011.622-3.395m3.42 3.42a15.995 15.995 0 004.764-4.648l3.876-5.814a1.151 1.151 0 00-1.597-1.597L14.146 6.32a15.996 15.996 0 00-4.649 4.763m3.42 3.42a6.776 6.776 0 00-3.42-3.42"/>
              </svg>
            </div>
            <div class="mt-5">
              <span class="font-display font-extrabold text-3xl text-purple-600 dark:text-purple-400">A</span>
              <h3 class="font-heading font-extrabold text-xl text-navytext dark:text-white inline-block ml-1">rts</h3>
              <p class="mt-2 text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                Visual arts, calligraphy, creative expression, and design thinking that humanize innovation and spark imagination.
              </p>
            </div>
          </div>

          <div class="group rounded-3xl p-6 bg-gradient-to-b from-amber-50 to-white dark:from-slate-900 dark:to-slate-900 border-2 border-amber-100 dark:border-slate-800 hover:border-amber-500 shadow-md hover:shadow-xl hover:-translate-y-2 transition-all duration-300">
            <div class="w-14 h-14 rounded-2xl bg-amber-500 text-white flex items-center justify-center shadow-lg shadow-amber-500/30 group-hover:scale-110 transition-transform">
              <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h6M7 4v6M14 7h6M4 17l6-6M4 11l6 6M14 15h6M14 19h6"/>
              </svg>
            </div>
            <div class="mt-5">
              <span class="font-display font-extrabold text-3xl text-amber-500">M</span>
              <h3 class="font-heading font-extrabold text-xl text-navytext dark:text-white inline-block ml-1">athematics</h3>
              <p class="mt-2 text-xs sm:text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                Logical reasoning, pattern recognition, and real-life problem solving taught through visual models and games.
              </p>
            </div>
          </div>

        </div>

        <div class="mt-12 rounded-3xl bg-skybg dark:bg-slate-900 border border-royal-100 dark:border-slate-800 p-6 sm:p-8 lg:p-10 flex flex-col lg:flex-row items-center justify-between gap-8">
          <div class="space-y-3 max-w-2xl">
            <div class="inline-flex items-center gap-2 text-royal-700 dark:text-royal-300 font-heading font-extrabold text-sm">
              <svg class="w-5 h-5 text-vibrant-500" fill="currentColor" viewBox="0 0 20 20">
                <path d="M11 3a1 1 0 10-2 0v1a1 1 0 102 0V3zM15.657 5.757a1 1 0 00-1.414-1.414l-.707.707a1 1 0 001.414 1.414l.707-.707zM18 10a1 1 0 01-1 1h-1a1 1 0 110-2h1a1 1 0 011 1zM5.05 6.464A1 1 0 106.464 5.05l-.707-.707a1 1 0 00-1.414 1.414l.707.707zM5 10a1 1 0 01-1 1H3a1 1 0 110-2h1a1 1 0 011 1zM8 16v-1h4v1a2 2 0 11-4 0zM12 14c.015-.34.208-.646.477-.859a4 4 0 10-4.954 0c.27.213.462.519.476.859h4.002z"/>
              </svg>
              <span>How Activity-Based Learning Works at Mehria Quality</span>
            </div>
            <h3 class="font-display font-extrabold text-2xl text-navytext dark:text-white">
              From Classroom Concepts to Real-World Understanding
            </h3>
            <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
              Every lesson is paired with interactive activities—science demonstrations, math manipulatives, group presentations, and digital simulations—so students truly grasp <em>why</em> concepts work rather than memorizing textbook lines.
            </p>
          </div>
          <a href="#admissions" class="shrink-0 px-7 py-3.5 rounded-2xl bg-royal-600 hover:bg-royal-700 text-white font-heading font-bold text-sm shadow-lg shadow-royal-600/20 transition-all">
            Book a Campus Tour
          </a>
        </div>

      </div>
    </section>

    <section class="py-20 lg:py-28 bg-gradient-to-b from-skybg to-white dark:from-slate-900 dark:to-slate-950">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 ">

        <div class="text-center max-w-3xl mx-auto space-y-3">
          <span class="inline-block px-4 py-1.5 rounded-full bg-royal-100 dark:bg-royal-900/40 text-royal-700 dark:text-royal-300 font-heading font-bold text-xs uppercase tracking-wider">
            Why Parents Trust Us
          </span>
          <h2 class="font-display font-extrabold text-3xl sm:text-4xl lg:text-5xl text-navytext dark:text-white">
            Why Choose <span class="text-vibrant-500">Mehria Quality</span>?
          </h2>
          <p class="text-slate-600 dark:text-slate-300 text-sm sm:text-base">
            Six pillars that make our school a safe, inspiring, and holistic place for your child to grow.
          </p>
        </div>

        <div class="mt-12 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">

          <div class="p-7 rounded-3xl bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 shadow-lg hover:shadow-xl hover:-translate-y-1.5 transition-all">
            <div class="w-12 h-12 rounded-2xl bg-royal-100 dark:bg-royal-900/40 text-royal-600 dark:text-royal-400 flex items-center justify-center mb-5">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
              </svg>
            </div>
            <h3 class="font-heading font-extrabold text-xl text-navytext dark:text-white">STEAM Education</h3>
            <p class="mt-2.5 text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
              Integrated Science, Technology, Engineering, Arts, and Mathematics curriculum designed to cultivate curiosity and analytical thinking from early grades.
            </p>
          </div>

          <div class="p-7 rounded-3xl bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 shadow-lg hover:shadow-xl hover:-translate-y-1.5 transition-all">
            <div class="w-12 h-12 rounded-2xl bg-vibrant-100 dark:bg-vibrant-900/40 text-vibrant-600 dark:text-vibrant-400 flex items-center justify-center mb-5">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
            <h3 class="font-heading font-extrabold text-xl text-navytext dark:text-white">Activity-Based Learning</h3>
            <p class="mt-2.5 text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
              Interactive projects, model-making, role-play, and collaborative group tasks ensure deep comprehension and joyful daily engagement.
            </p>
          </div>

          <div class="p-7 rounded-3xl bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 shadow-lg hover:shadow-xl hover:-translate-y-1.5 transition-all">
            <div class="w-12 h-12 rounded-2xl bg-tealbrand-100 dark:bg-tealbrand-900/40 text-tealbrand-600 dark:text-tealbrand-400 flex items-center justify-center mb-5">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
              </svg>
            </div>
            <h3 class="font-heading font-extrabold text-xl text-navytext dark:text-white">Technology Integration</h3>
            <p class="mt-2.5 text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
              Modern multimedia teaching aids and computer lab sessions equip students with essential digital skills for tomorrow's academic and career paths.
            </p>
          </div>

          <div class="p-7 rounded-3xl bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 shadow-lg hover:shadow-xl hover:-translate-y-1.5 transition-all">
            <div class="w-12 h-12 rounded-2xl bg-amber-100 dark:bg-amber-900/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-5">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
              </svg>
            </div>
            <h3 class="font-heading font-extrabold text-xl text-navytext dark:text-white">Character Building</h3>
            <p class="mt-2.5 text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
              Strong emphasis on honesty, respect for elders, empathy, discipline, and ethical values woven into morning assemblies and daily mentorship.
            </p>
          </div>

          <div class="p-7 rounded-3xl bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 shadow-lg hover:shadow-xl hover:-translate-y-1.5 transition-all">
            <div class="w-12 h-12 rounded-2xl bg-purple-100 dark:bg-purple-900/40 text-purple-600 dark:text-purple-400 flex items-center justify-center mb-5">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
              </svg>
            </div>
            <h3 class="font-heading font-extrabold text-xl text-navytext dark:text-white">Separate Boys &amp; Girls Classes</h3>
            <p class="mt-2.5 text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
              Dedicated, well-organized classrooms for boys and girls provide a comfortable, focused, and culturally respectful learning atmosphere.
            </p>
          </div>

          <div class="p-7 rounded-3xl bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 shadow-lg hover:shadow-xl hover:-translate-y-1.5 transition-all">
            <div class="w-12 h-12 rounded-2xl bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-5">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
              </svg>
            </div>
            <h3 class="font-heading font-extrabold text-xl text-navytext dark:text-white">Sports &amp; Co-Curriculars</h3>
            <p class="mt-2.5 text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
              Physical education, outdoor games, speech contests, science exhibitions, and cultural days build confidence, fitness, and leadership.
            </p>
          </div>

        </div>
      </div>
    </section>

    <section id="campus" class="py-20 lg:py-28 bg-white dark:bg-slate-950">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 ">

        <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
          <div class="space-y-3 max-w-2xl">
            <span class="inline-block px-4 py-1.5 rounded-full bg-tealbrand-50 dark:bg-tealbrand-900/30 text-tealbrand-700 dark:text-tealbrand-300 font-heading font-bold text-xs uppercase tracking-wider">
              Beyond Textbooks
            </span>
            <h2 class="font-display font-extrabold text-3xl sm:text-4xl lg:text-5xl text-navytext dark:text-white">
              Vibrant <span class="text-tealbrand-600 dark:text-tealbrand-400">Campus Life</span>
            </h2>
            <p class="text-slate-600 dark:text-slate-300 text-sm sm:text-base">
              From energetic sports days to STEAM exhibitions and public speaking, students discover their talents and build lifelong friendships.
            </p>
          </div>

          <div class="flex flex-wrap gap-2">
            <button type="button" data-campus-filter="all" class="campus-filter-btn active px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-royal-600 text-white transition-colors">All Highlights</button>
            <button type="button" data-campus-filter="sports" class="campus-filter-btn px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-skybg dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-royal-100 transition-colors">Sports &amp; Athletics</button>
            <button type="button" data-campus-filter="cocurricular" class="campus-filter-btn px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-skybg dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-royal-100 transition-colors">Co-Curricular</button>
            <button type="button" data-campus-filter="events" class="campus-filter-btn px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-skybg dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-royal-100 transition-colors">School Events</button>
          </div>
        </div>

        <div class="mt-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">

          <div data-campus-cat="sports" class="campus-card group rounded-3xl overflow-hidden bg-skybg dark:bg-slate-900 border border-royal-100 dark:border-slate-800 shadow-md hover:shadow-xl transition-all">
            <div class="relative h-56 overflow-hidden">
              <img src="{{ $photoUrl($photos->get(8)) ?? $panel('800x500', '0D9488', 'Annual+Sports+%26+Athletics') }}" alt="{{ $photos->get(8)?->alt_text ?: 'Students participating in outdoor sports and team games at Mehria Quality' }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
              <span class="absolute top-4 left-4 px-3 py-1 rounded-full bg-tealbrand-600 text-white text-xs font-bold shadow">Sports</span>
            </div>
            <div class="p-6">
              <h3 class="font-heading font-extrabold text-xl text-navytext dark:text-white">Sports &amp; Physical Fitness</h3>
              <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                Organized outdoor sports, team games, and physical fitness activities promoting healthy habits, sportsmanship, and teamwork.
              </p>
            </div>
          </div>

          <div data-campus-cat="cocurricular" class="campus-card group rounded-3xl overflow-hidden bg-skybg dark:bg-slate-900 border border-royal-100 dark:border-slate-800 shadow-md hover:shadow-xl transition-all">
            <div class="relative h-56 overflow-hidden">
              <img src="{{ $photoUrl($photos->get(9)) ?? $panel('800x500', '1D4ED8', 'STEAM+%26+Science+Exhibition') }}" alt="{{ $photos->get(9)?->alt_text ?: 'Students showcasing working STEAM models at the school science exhibition' }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
              <span class="absolute top-4 left-4 px-3 py-1 rounded-full bg-royal-600 text-white text-xs font-bold shadow">Co-Curricular</span>
            </div>
            <div class="p-6">
              <h3 class="font-heading font-extrabold text-xl text-navytext dark:text-white">STEAM &amp; Science Exhibitions</h3>
              <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                Students build working models, conduct live experiments, and present their innovative ideas to parents and peers.
              </p>
            </div>
          </div>

          <div data-campus-cat="events" class="campus-card group rounded-3xl overflow-hidden bg-skybg dark:bg-slate-900 border border-royal-100 dark:border-slate-800 shadow-md hover:shadow-xl transition-all">
            <div class="relative h-56 overflow-hidden">
              <img src="{{ $photoUrl($photos->get(10)) ?? $panel('800x500', 'F97316', 'Debates,+Qirat+%26+Cultural+Days') }}" alt="{{ $photos->get(10)?->alt_text ?: 'Students speaking confidently on stage during co-curricular debates and events' }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
              <span class="absolute top-4 left-4 px-3 py-1 rounded-full bg-vibrant-500 text-white text-xs font-bold shadow">Events</span>
            </div>
            <div class="p-6">
              <h3 class="font-heading font-extrabold text-xl text-navytext dark:text-white">Debates, Qirat &amp; Cultural Days</h3>
              <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                Regular speech competitions, Qirat &amp; Naat gatherings, and national day celebrations that nurture confidence and cultural pride.
              </p>
            </div>
          </div>

        </div>
      </div>
    </section>

    <section id="admissions" class="py-20 lg:py-28 bg-gradient-to-br from-royal-900 via-royal-800 to-slate-900 text-white relative overflow-hidden">
      <div aria-hidden="true" class="pointer-events-none absolute -top-24 right-0 w-96 h-96 rounded-full bg-tealbrand-500/15 blur-3xl"></div>
      <div aria-hidden="true" class="pointer-events-none absolute bottom-0 left-0 w-80 h-80 rounded-full bg-vibrant-500/15 blur-3xl"></div>

      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 ">

        <div class="text-center max-w-3xl mx-auto space-y-3">
          <span class="inline-block px-4 py-1.5 rounded-full bg-white/10 text-amber-300 font-heading font-bold text-xs uppercase tracking-wider">
            Admissions Open • ECE to Matric
          </span>
          <h2 class="font-display font-extrabold text-3xl sm:text-4xl lg:text-5xl text-white">
            Simple 4-Step <span class="text-vibrant-400">Admission Process</span>
          </h2>
          <p class="text-royal-100 text-sm sm:text-base">
            We welcome parents to visit our campus in Bhara Kahu, meet our academic team, and experience our classrooms firsthand.
          </p>
        </div>

        <div class="mt-14 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">

          <div class="relative p-6 rounded-3xl bg-white/10 backdrop-blur-md border border-white/15 hover:bg-white/15 transition-all">
            <div class="w-12 h-12 rounded-2xl bg-vibrant-500 text-white font-display font-extrabold text-xl flex items-center justify-center shadow-lg">
              01
            </div>
            <h3 class="mt-5 font-heading font-extrabold text-xl text-white">Campus Visit &amp; Inquiry</h3>
            <p class="mt-2 text-sm text-royal-100 leading-relaxed">
              Visit Mehria Quality near Bilal Masjid, Jillani Town Rd, or reach out via WhatsApp to discuss your child's grade level.
            </p>
          </div>

          <div class="relative p-6 rounded-3xl bg-white/10 backdrop-blur-md border border-white/15 hover:bg-white/15 transition-all">
            <div class="w-12 h-12 rounded-2xl bg-tealbrand-500 text-white font-display font-extrabold text-xl flex items-center justify-center shadow-lg">
              02
            </div>
            <h3 class="mt-5 font-heading font-extrabold text-xl text-white">Registration &amp; Interaction</h3>
            <p class="mt-2 text-sm text-royal-100 leading-relaxed">
              Complete the admission form and schedule a friendly baseline interaction / placement assessment appropriate for the student's grade.
            </p>
          </div>

          <div class="relative p-6 rounded-3xl bg-white/10 backdrop-blur-md border border-white/15 hover:bg-white/15 transition-all">
            <div class="w-12 h-12 rounded-2xl bg-royal-500 text-white font-display font-extrabold text-xl flex items-center justify-center shadow-lg">
              03
            </div>
            <h3 class="mt-5 font-heading font-extrabold text-xl text-white">Document Verification</h3>
            <p class="mt-2 text-sm text-royal-100 leading-relaxed">
              Submit the required student and parent documents at the admission office for verification.
            </p>
          </div>

          <div class="relative p-6 rounded-3xl bg-white/10 backdrop-blur-md border border-white/15 hover:bg-white/15 transition-all">
            <div class="w-12 h-12 rounded-2xl bg-amber-500 text-navytext font-display font-extrabold text-xl flex items-center justify-center shadow-lg">
              04
            </div>
            <h3 class="mt-5 font-heading font-extrabold text-xl text-white">Fee &amp; Welcome Orientation</h3>
            <p class="mt-2 text-sm text-royal-100 leading-relaxed">
              Complete fee formalities and receive your child's class schedule &amp; booklist.
            </p>
          </div>

        </div>

        <div class="mt-12 rounded-3xl bg-white text-navytext dark:bg-slate-900 dark:text-white p-6 sm:p-10 shadow-2xl grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
          <div class="lg:col-span-7 space-y-4">
            <h3 class="font-display font-extrabold text-2xl sm:text-3xl text-royal-700 dark:text-white">
              Required Documents Checklist
            </h3>
            <p class="text-sm text-slate-600 dark:text-slate-400">
              Please keep the following standard documents ready when finalizing admission (confirm exact requirements with our office):
            </p>
            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm font-semibold text-slate-700 dark:text-slate-200">
              <li class="flex items-start gap-2.5">
                <svg class="w-5 h-5 text-tealbrand-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span>Student's Birth Certificate / NADRA B-Form</span>
              </li>
              <li class="flex items-start gap-2.5">
                <svg class="w-5 h-5 text-tealbrand-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span>Copy of Parent / Guardian CNIC</span>
              </li>
              <li class="flex items-start gap-2.5">
                <svg class="w-5 h-5 text-tealbrand-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span>Recent Passport-Size Photographs</span>
              </li>
              <li class="flex items-start gap-2.5">
                <svg class="w-5 h-5 text-tealbrand-600 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <span>Previous School Leaving Certificate &amp; Report Card (if applicable)</span>
              </li>
            </ul>
          </div>

          <div class="lg:col-span-5 bg-skybg dark:bg-slate-800 p-6 rounded-2xl border border-royal-100 dark:border-slate-700 text-center space-y-4">
            <span class="inline-block px-3 py-1 rounded-full bg-vibrant-100 dark:bg-vibrant-900/40 text-vibrant-700 dark:text-vibrant-300 text-xs font-bold">
            </span>
            <h4 class="font-display font-extrabold text-xl text-navytext dark:text-white">
              Ready to Start Your Child's Journey?
            </h4>
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300">
              Send an admission inquiry directly to our WhatsApp desk or schedule a campus visit today.
            </p>
            <a href="#contact" class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-2xl bg-gradient-to-r from-vibrant-500 to-vibrant-600 hover:from-vibrant-600 hover:to-orange-700 text-white font-heading font-extrabold text-sm shadow-lg shadow-vibrant-500/25 transition-all">
              <span>Inquire About Admission</span>
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
              </svg>
            </a>
          </div>
        </div>

      </div>
    </section>

    <section id="gallery" class="py-20 lg:py-28 bg-white dark:bg-slate-950">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 ">

        <div class="text-center max-w-3xl mx-auto space-y-3">
          <span class="inline-block px-4 py-1.5 rounded-full bg-royal-50 dark:bg-royal-900/40 text-royal-700 dark:text-royal-300 font-heading font-bold text-xs uppercase tracking-wider">
            Moments of Discovery
          </span>
          <h2 class="font-display font-extrabold text-3xl sm:text-4xl lg:text-5xl text-navytext dark:text-white">
            Campus <span class="text-royal-600 dark:text-royal-400">Photo Gallery</span>
          </h2>
          <p class="text-slate-600 dark:text-slate-300 text-sm sm:text-base">
            Explore campus life and learning at Mehria Quality.
          </p>
        </div>

        <div class="mt-12 columns-1 sm:columns-2 lg:columns-3 gap-6 space-y-6">

          <button type="button" class="gallery-item group relative block w-full overflow-hidden rounded-3xl shadow-md hover:shadow-xl focus:outline-none break-inside-avoid" data-index="0">
            <img src="{{ $photoUrl($photos->get(0)) ?? $panel('800x600', '1D4ED8', 'STEAM+Lab+Hands-On+Projects') }}" alt="{{ $photos->get(0)?->alt_text ?: 'Students building creative science models in the STEAM Lab' }}" class="w-full h-auto object-cover group-hover:scale-105 transition-transform duration-500" />
            <div class="absolute inset-0 bg-gradient-to-t from-navytext/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-5 text-left">
              <span class="text-white font-heading font-bold text-sm">STEAM Lab Hands-On Projects</span>
            </div>
          </button>

          <button type="button" class="gallery-item group relative block w-full overflow-hidden rounded-3xl shadow-md hover:shadow-xl focus:outline-none break-inside-avoid" data-index="1">
            <img src="{{ $photoUrl($photos->get(1)) ?? $panel('800x950', '0D9488', 'ECE+Interactive+Classroom') }}" alt="{{ $photos->get(1)?->alt_text ?: 'Colorful Early Childhood Education classroom setup for play-based learning' }}" class="w-full h-auto object-cover group-hover:scale-105 transition-transform duration-500" />
            <div class="absolute inset-0 bg-gradient-to-t from-navytext/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-5 text-left">
              <span class="text-white font-heading font-bold text-sm">ECE Interactive Classroom</span>
            </div>
          </button>

          <button type="button" class="gallery-item group relative block w-full overflow-hidden rounded-3xl shadow-md hover:shadow-xl focus:outline-none break-inside-avoid" data-index="2">
            <img src="{{ $photoUrl($photos->get(2)) ?? $panel('800x550', 'F97316', 'Computer+%26+Tech+Learning') }}" alt="{{ $photos->get(2)?->alt_text ?: 'Students practicing digital literacy and technology skills in computer lab' }}" class="w-full h-auto object-cover group-hover:scale-105 transition-transform duration-500" />
            <div class="absolute inset-0 bg-gradient-to-t from-navytext/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-5 text-left">
              <span class="text-white font-heading font-bold text-sm">Computer &amp; Tech Learning</span>
            </div>
          </button>

          <button type="button" class="gallery-item group relative block w-full overflow-hidden rounded-3xl shadow-md hover:shadow-xl focus:outline-none break-inside-avoid" data-index="3">
            <img src="{{ $photoUrl($photos->get(3)) ?? $panel('800x850', '1E40AF', 'Annual+Sports+%26+Team+Spirit') }}" alt="{{ $photos->get(3)?->alt_text ?: 'Outdoor school sports day activities promoting fitness and teamwork' }}" class="w-full h-auto object-cover group-hover:scale-105 transition-transform duration-500" />
            <div class="absolute inset-0 bg-gradient-to-t from-navytext/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-5 text-left">
              <span class="text-white font-heading font-bold text-sm">Annual Sports &amp; Team Spirit</span>
            </div>
          </button>

          <button type="button" class="gallery-item group relative block w-full overflow-hidden rounded-3xl shadow-md hover:shadow-xl focus:outline-none break-inside-avoid" data-index="4">
            <img src="{{ $photoUrl($photos->get(4)) ?? $panel('800x600', '0F766E', 'Creative+Arts+%26+Exhibition') }}" alt="{{ $photos->get(4)?->alt_text ?: 'Student artwork and creative crafts displayed during campus exhibition' }}" class="w-full h-auto object-cover group-hover:scale-105 transition-transform duration-500" />
            <div class="absolute inset-0 bg-gradient-to-t from-navytext/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-5 text-left">
              <span class="text-white font-heading font-bold text-sm">Creative Arts &amp; Exhibition</span>
            </div>
          </button>

          <button type="button" class="gallery-item group relative block w-full overflow-hidden rounded-3xl shadow-md hover:shadow-xl focus:outline-none break-inside-avoid" data-index="5">
            <img src="{{ $photoUrl($photos->get(5)) ?? $panel('800x700', 'EA580C', 'Morning+Assembly+%26+Values') }}" alt="{{ $photos->get(5)?->alt_text ?: 'Morning assembly focused on character building, confidence, and discipline' }}" class="w-full h-auto object-cover group-hover:scale-105 transition-transform duration-500" />
            <div class="absolute inset-0 bg-gradient-to-t from-navytext/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-5 text-left">
              <span class="text-white font-heading font-bold text-sm">Morning Assembly &amp; Values</span>
            </div>
          </button>

        </div>
      </div>
    </section>

    <div id="lightbox" role="dialog" aria-modal="true" aria-label="Image Lightbox" class="fixed inset-0 z-50 hidden bg-slate-950/90 backdrop-blur-md flex items-center justify-center p-4">
      <button id="lightbox-close" type="button" aria-label="Close lightbox" class="absolute top-5 right-5 p-3 rounded-full bg-white/15 hover:bg-white/25 text-white transition-colors">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>

      <button id="lightbox-prev" type="button" aria-label="Previous image" class="absolute left-3 sm:left-6 p-3 rounded-full bg-white/15 hover:bg-white/25 text-white transition-colors">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
        </svg>
      </button>

      <div class="max-w-4xl w-full text-center space-y-4">
        <img id="lightbox-img" alt="" class="max-h-[75vh] mx-auto rounded-2xl shadow-2xl border-2 border-white/20 object-contain" />
        <p id="lightbox-caption" class="text-white font-heading font-bold text-base sm:text-lg"></p>
      </div>

      <button id="lightbox-next" type="button" aria-label="Next image" class="absolute right-3 sm:right-6 p-3 rounded-full bg-white/15 hover:bg-white/25 text-white transition-colors">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
        </svg>
      </button>
    </div>

    @if($reviews->isNotEmpty())
    <section class="py-20 bg-skybg dark:bg-slate-900">
      <div class="max-w-5xl mx-auto px-6">
        <h2 class="font-display text-3xl font-extrabold text-center mb-8">What parents say about Mehria Quality</h2>
        <div class="grid gap-5 sm:grid-cols-2">
          @foreach($reviews as $review)
            <blockquote class="p-6 rounded-2xl bg-white dark:bg-slate-800 shadow-md">{{ $review->body }}</blockquote>
          @endforeach
        </div>
      </div>
    </section>
    @endif


    <section id="faq" class="py-20 lg:py-28 bg-white dark:bg-slate-950">
      <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 ">

        <div class="text-center max-w-2xl mx-auto space-y-3">
          <span class="inline-block px-4 py-1.5 rounded-full bg-tealbrand-50 dark:bg-tealbrand-900/30 text-tealbrand-700 dark:text-tealbrand-300 font-heading font-bold text-xs uppercase tracking-wider">
            Parent Helpdesk
          </span>
          <h2 class="font-display font-extrabold text-3xl sm:text-4xl text-navytext dark:text-white">
            Frequently Asked <span class="text-royal-600 dark:text-royal-400">Questions</span>
          </h2>
          <p class="text-slate-600 dark:text-slate-300 text-sm sm:text-base">
            Quick answers to common questions from prospective parents. Contact us on WhatsApp for any additional details.
          </p>
        </div>

        <div class="mt-10 space-y-4" id="faq-accordion">

          <div class="faq-item rounded-2xl border border-royal-100 dark:border-slate-800 bg-skybg/60 dark:bg-slate-900 overflow-hidden">
            <button type="button" aria-expanded="true" class="faq-trigger w-full flex items-center justify-between gap-4 p-5 sm:p-6 text-left font-heading font-extrabold text-base sm:text-lg text-navytext dark:text-white">
              <span>1. Which grade levels are offered at Mehria Quality?</span>
              <svg class="faq-icon w-5 h-5 text-royal-600 shrink-0 rotate-180 transition-transform duration-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div class="faq-content px-5 sm:px-6 pb-5 sm:pb-6 text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
              Mehria Quality offers classes from <strong>Pre-School (including Early Childhood Education / ECE) through Matriculation</strong>. For specific minimum admission age criteria per class, please confirm with our office. <strong></strong>.
            </div>
          </div>

          <div class="faq-item rounded-2xl border border-royal-100 dark:border-slate-800 bg-skybg/60 dark:bg-slate-900 overflow-hidden">
            <button type="button" aria-expanded="false" class="faq-trigger w-full flex items-center justify-between gap-4 p-5 sm:p-6 text-left font-heading font-extrabold text-base sm:text-lg text-navytext dark:text-white">
              <span>2. Are there separate classes for boys and girls?</span>
              <svg class="faq-icon w-5 h-5 text-royal-600 shrink-0 transition-transform duration-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div class="faq-content hidden px-5 sm:px-6 pb-5 sm:pb-6 text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
              Yes! Mehria Quality maintains <strong>separate classes for boys and girls</strong> so that every student learns in a comfortable, focused, and supportive classroom environment.
            </div>
          </div>

          <div class="faq-item rounded-2xl border border-royal-100 dark:border-slate-800 bg-skybg/60 dark:bg-slate-900 overflow-hidden">
            <button type="button" aria-expanded="false" class="faq-trigger w-full flex items-center justify-between gap-4 p-5 sm:p-6 text-left font-heading font-extrabold text-base sm:text-lg text-navytext dark:text-white">
              <span>3. What are the daily school timings?</span>
              <svg class="faq-icon w-5 h-5 text-royal-600 shrink-0 transition-transform duration-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div class="faq-content hidden px-5 sm:px-6 pb-5 sm:pb-6 text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
              <strong></strong>. Please call or WhatsApp us at <strong>+92 304 4523627</strong> for the current term schedule.
            </div>
          </div>

          <div class="faq-item rounded-2xl border border-royal-100 dark:border-slate-800 bg-skybg/60 dark:bg-slate-900 overflow-hidden">
            <button type="button" aria-expanded="false" class="faq-trigger w-full flex items-center justify-between gap-4 p-5 sm:p-6 text-left font-heading font-extrabold text-base sm:text-lg text-navytext dark:text-white">
              <span>4. What is the fee structure and are sibling discounts available?</span>
              <svg class="faq-icon w-5 h-5 text-royal-600 shrink-0 transition-transform duration-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div class="faq-content hidden px-5 sm:px-6 pb-5 sm:pb-6 text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
              <strong></strong>. We provide transparent fee details by grade level during your campus visit or via direct inquiry at <strong>+92 304 4523627</strong>.
            </div>
          </div>

          <div class="faq-item rounded-2xl border border-royal-100 dark:border-slate-800 bg-skybg/60 dark:bg-slate-900 overflow-hidden">
            <button type="button" aria-expanded="false" class="faq-trigger w-full flex items-center justify-between gap-4 p-5 sm:p-6 text-left font-heading font-extrabold text-base sm:text-lg text-navytext dark:text-white">
              <span>5. Does the school provide transport facilities in Bhara Kahu?</span>
              <svg class="faq-icon w-5 h-5 text-royal-600 shrink-0 transition-transform duration-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div class="faq-content hidden px-5 sm:px-6 pb-5 sm:pb-6 text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
              <strong></strong>. Our campus is centrally located near Bilal Masjid, Jillani Town Rd, Bhara Kahu, Islamabad. Contact our transport desk to check availability for your sector or street.
            </div>
          </div>

          <div class="faq-item rounded-2xl border border-royal-100 dark:border-slate-800 bg-skybg/60 dark:bg-slate-900 overflow-hidden">
            <button type="button" aria-expanded="false" class="faq-trigger w-full flex items-center justify-between gap-4 p-5 sm:p-6 text-left font-heading font-extrabold text-base sm:text-lg text-navytext dark:text-white">
              <span>6. How does STEAM and activity-based learning fit into regular classes?</span>
              <svg class="faq-icon w-5 h-5 text-royal-600 shrink-0 transition-transform duration-300" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div class="faq-content hidden px-5 sm:px-6 pb-5 sm:pb-6 text-sm sm:text-base text-slate-600 dark:text-slate-300 leading-relaxed">
              STEAM (Science, Technology, Engineering, Arts, and Mathematics) is integrated into weekly lesson plans through practical projects, digital learning aids, and hands-on lab activities—paired with strong character building and moral education.
            </div>
          </div>

        </div>
      </div>
    </section>

    <section id="contact" class="py-20 lg:py-28 bg-skybg dark:bg-slate-900/80 relative">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 ">

        <div class="text-center max-w-3xl mx-auto space-y-3">
          <span class="inline-block px-4 py-1.5 rounded-full bg-white dark:bg-slate-800 text-royal-700 dark:text-royal-300 font-heading font-bold text-xs uppercase tracking-wider shadow-sm">
            Get In Touch
          </span>
          <h2 class="font-display font-extrabold text-3xl sm:text-4xl lg:text-5xl text-navytext dark:text-white">
            Visit or Message <span class="text-vibrant-500">Mehria Quality</span>
          </h2>
          <p class="text-slate-600 dark:text-slate-300 text-sm sm:text-base">
            Have a question about admissions, STEAM programs, or campus visits? Send us a message directly on WhatsApp or visit our campus in Bhara Kahu.
          </p>
        </div>

        <div class="mt-12 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

          <div class="lg:col-span-6 space-y-6">
            <div class="bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-8 shadow-xl border border-royal-100 dark:border-slate-800 space-y-6">

              <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-royal-100 dark:bg-royal-900/40 text-royal-600 dark:text-royal-400 flex items-center justify-center shrink-0">
                  <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                  </svg>
                </div>
                <div>
                  <h3 class="font-heading font-extrabold text-lg text-navytext dark:text-white">Campus Address</h3>
                  <p class="mt-1 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                    Near Bilal Masjid, Jillani Town Rd, Bhara Kahu, Islamabad
                  </p>
                  <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-lg bg-skybg dark:bg-slate-800 text-xs font-bold text-royal-700 dark:text-royal-300">
                    Plus Code: P5JC+8J4
                  </span>
                </div>
              </div>

              <div class="flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-emerald-100 dark:bg-emerald-900/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                  <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                  </svg>
                </div>
                <div>
                  <h3 class="font-heading font-extrabold text-lg text-navytext dark:text-white">Phone &amp; WhatsApp</h3>
                  <div class="mt-1 flex flex-wrap items-center gap-3">
                    <a href="tel:+923044523627" class="text-sm font-bold text-royal-600 dark:text-royal-400 hover:underline">
                      +92 304 4523627
                    </a>
                    <a href="https://wa.me/923044523627" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-colors">
                      Chat on WhatsApp
                    </a>
                  </div>
                </div>
              </div>

              <div class="pt-2 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-3">
                <a href="https://www.facebook.com/mehria.quality.3" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#1877F2] hover:bg-blue-700 text-white text-xs sm:text-sm font-bold shadow-sm transition-all">
                  <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                    <path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"/>
                  </svg>
                  <span>Facebook Page</span>
                </a>

                <a href="https://www.instagram.com/mehria_quality/" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-pink-500 via-red-500 to-amber-500 hover:opacity-95 text-white text-xs sm:text-sm font-bold shadow-sm transition-all">
                  <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                    <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                  </svg>
                  <span>Instagram (@mehria_quality)</span>
                </a>
              </div>

            </div>

            <div class="rounded-3xl overflow-hidden shadow-xl border-4 border-white dark:border-slate-800 h-72 sm:h-80 bg-slate-200">
              <iframe
                title="Mehria Quality Location Map - Bhara Kahu, Islamabad (Plus Code P5JC+8J4)"
                src="https://maps.google.com/maps?q=P5JC%2B8J4%2C%20Jillani%20Town%20Rd%2C%20Bhara%20Kahu%2C%20Islamabad&t=&z=16&ie=UTF8&iwloc=&output=embed"
                class="w-full h-full border-0"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade">
              </iframe>
            </div>
          </div>

          <div class="lg:col-span-6 bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-10 shadow-xl border border-royal-100 dark:border-slate-800">
            <div class="space-y-2 mb-6">
              <span class="inline-flex items-center gap-1.5 text-xs font-extrabold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Instant WhatsApp Connect
              </span>
              <h3 class="font-display font-extrabold text-2xl sm:text-3xl text-navytext dark:text-white">
                Send an Admission or General Inquiry
              </h3>
              <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400">
                Fill out the form below and click send—your message will open directly in WhatsApp addressed to <strong>+92 304 4523627</strong>.
              </p>
            </div>

            <div id="form-feedback" class="hidden mb-5 p-4 rounded-2xl text-sm font-semibold"></div>

            <form id="whatsapp-form" class="space-y-4" method="post">
              <div>
                <label for="parent-name" class="block text-xs font-bold uppercase tracking-wide text-slate-700 dark:text-slate-300 mb-1.5">
                  Parent / Guardian Name <span class="text-vibrant-500">*</span>
                </label>
                <input type="text" id="parent-name" name="parentName" required placeholder="e.g., Muhammad Ahmed" class="w-full px-4 py-3 rounded-xl bg-skybg/70 dark:bg-slate-800 border border-royal-100 dark:border-slate-700 text-navytext dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-royal-500" />
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label for="student-name" class="block text-xs font-bold uppercase tracking-wide text-slate-700 dark:text-slate-300 mb-1.5">
                    Student Name <span class="text-vibrant-500">*</span>
                  </label>
                  <input type="text" id="student-name" name="studentName" required placeholder="e.g., Ayesha / Ali" class="w-full px-4 py-3 rounded-xl bg-skybg/70 dark:bg-slate-800 border border-royal-100 dark:border-slate-700 text-navytext dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-royal-500" />
                </div>

                <div>
                  <label for="grade-level" class="block text-xs font-bold uppercase tracking-wide text-slate-700 dark:text-slate-300 mb-1.5">
                    Grade Applying For <span class="text-vibrant-500">*</span>
                  </label>
                  <select id="grade-level" name="gradeLevel" required class="w-full px-4 py-3 rounded-xl bg-skybg/70 dark:bg-slate-800 border border-royal-100 dark:border-slate-700 text-navytext dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-royal-500">
                    <option value="">Select Grade Level</option>
                    <option value="Pre-School / ECE (Playgroup - Prep)">Pre-School / ECE (Playgroup - Prep)</option>
                    <option value="Primary (Grades 1 - 5)">Primary (Grades 1 - 5)</option>
                    <option value="Middle (Grades 6 - 8)">Middle (Grades 6 - 8)</option>
                    <option value="Matric (Grades 9 - 10)">Matric (Grades 9 - 10)</option>
                  </select>
                </div>
              </div>

              <div>
                <label for="inquiry-type" class="block text-xs font-bold uppercase tracking-wide text-slate-700 dark:text-slate-300 mb-1.5">
                  Inquiry Topic
                </label>
                <select id="inquiry-type" name="inquiryType" class="w-full px-4 py-3 rounded-xl bg-skybg/70 dark:bg-slate-800 border border-royal-100 dark:border-slate-700 text-navytext dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-royal-500">
                  <option value="New Admission Inquiry">New Admission Inquiry</option>
                  <option value="Schedule a Campus Visit">Schedule a Campus Visit</option>
                  <option value="Fee Structure & Timings">Fee Structure &amp; Timings</option>
                  <option value="General Question">General Question</option>
                </select>
              </div>

              <div>
                <label for="parent-message" class="block text-xs font-bold uppercase tracking-wide text-slate-700 dark:text-slate-300 mb-1.5">
                  Your Message
                </label>
                <textarea id="parent-message" name="parentMessage" rows="4" placeholder="Write any questions about classes, timings, or campus visit preferences..." class="w-full px-4 py-3 rounded-xl bg-skybg/70 dark:bg-slate-800 border border-royal-100 dark:border-slate-700 text-navytext dark:text-white text-sm focus:outline-none focus:ring-2 focus:ring-royal-500"></textarea>
              </div>

              <button type="submit" class="w-full flex items-center justify-center gap-2.5 px-6 py-4 rounded-2xl bg-gradient-to-r from-emerald-600 to-tealbrand-600 hover:from-emerald-700 hover:to-tealbrand-700 text-white font-heading font-extrabold text-base shadow-xl shadow-emerald-600/25 hover:-translate-y-0.5 transition-all">
                <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24">
                  <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.006c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.045.072.045.419-.1.824z"/>
                </svg>
                <span>Open inquiry in WhatsApp</span>
              </button>
            </form>
          </div>

        </div>
      </div>
    </section>
  </main>

  <footer class="bg-navytext text-slate-300 pt-16 pb-10 border-t border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 pb-12 border-b border-slate-800">

        <div class="space-y-4">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-royal-600 to-tealbrand-600 p-2 text-white">
              <svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full">
                <path d="M20 3L6 9V19C6 28.2 11.97 36.74 20 39C28.03 36.74 34 28.2 34 19V9L20 3Z" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/>
                <circle cx="20" cy="19" r="3" fill="#F97316"/>
              </svg>
            </div>
            <span class="font-display font-extrabold text-2xl text-white">
              Mehria <span class="text-vibrant-500">Quality</span>
            </span>
          </div>
          <p class="text-sm text-slate-400 leading-relaxed">
            Nurturing Curious Minds through STEAM, Innovation &amp; Strong Character. Pre-School / ECE through Matric in Bhara Kahu, Islamabad.
          </p>
        </div>

        <div>
          <h4 class="font-heading font-extrabold text-white text-base mb-4">Quick Links</h4>
          <ul class="space-y-2.5 text-sm">
            <li><a href="#about" class="hover:text-vibrant-400 transition-colors">About Us</a></li>
            <li><a href="#programs" class="hover:text-vibrant-400 transition-colors">Academic Programs</a></li>
            <li><a href="#steam" class="hover:text-vibrant-400 transition-colors">STEAM Learning</a></li>
            <li><a href="#campus" class="hover:text-vibrant-400 transition-colors">Campus Life</a></li>
            <li><a href="#admissions" class="hover:text-vibrant-400 transition-colors">Admissions</a></li>
          </ul>
        </div>

        <div>
          <h4 class="font-heading font-extrabold text-white text-base mb-4">Grade Levels</h4>
          <ul class="space-y-2.5 text-sm text-slate-400">
            <li>Pre-School / Early Childhood (ECE)</li>
            <li>Primary Section (Grades 1–5)</li>
            <li>Middle Section (Grades 6–8)</li>
            <li>Matriculation (Grades 9–10)</li>
            <li class="text-tealbrand-400 font-semibold">Separate Boys &amp; Girls Classes</li>
          </ul>
        </div>

        <div>
          <h4 class="font-heading font-extrabold text-white text-base mb-4">Contact Info</h4>
          <ul class="space-y-3 text-sm text-slate-400">
            <li>Near Bilal Masjid, Jillani Town Rd, Bhara Kahu, Islamabad (Plus Code: P5JC+8J4)</li>
            <li>
              <a href="tel:+923044523627" class="text-white font-semibold hover:text-vibrant-400 transition-colors">
                +92 304 4523627
              </a>
            </li>
            <li class="flex items-center gap-3 pt-1">
              <a href="https://www.facebook.com/mehria.quality.3" target="_blank" rel="noopener noreferrer" aria-label="Mehria Quality on Facebook" class="p-2.5 rounded-xl bg-slate-800 hover:bg-royal-600 text-white transition-colors">
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z"/></svg>
              </a>
              <a href="https://www.instagram.com/mehria_quality/" target="_blank" rel="noopener noreferrer" aria-label="Mehria Quality on Instagram" class="p-2.5 rounded-xl bg-slate-800 hover:bg-pink-600 text-white transition-colors">
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
              </a>
            </li>
          </ul>
        </div>

      </div>

      <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
        <p>&copy; <span id="current-year">2026</span> Mehria Quality School. All rights reserved.</p>
        <p>Bhara Kahu, Islamabad • Pre-School / ECE to Matric</p>
      </div>
    </div>
  </footer>

  </body>
</html>
