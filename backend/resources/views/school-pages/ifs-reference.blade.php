@php
    $photoUrl = fn ($photo) => $photo
        ? (isset($siteSubdomain) ? 'https://taleemfinder.pk' : '').route('directory.media', [$branch->slug, $photo->id], absolute: false)
        : null;
    $image = function (string $size, string $color, string $label): string {
        [$width, $height] = explode('x', $size);
        $text = htmlspecialchars(urldecode($label), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $image = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$width.' '.$height.'">'
            .'<rect width="100%" height="100%" fill="#'.$color.'"/>'
            .'<text x="50%" y="50%" fill="white" text-anchor="middle" dominant-baseline="middle" font-family="sans-serif" font-size="'.round((int) $width / 31).'">'.$text.'</text></svg>';

        return 'data:image/svg+xml,'.rawurlencode($image);
    };
@endphp
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />

  <!-- SEO & Open Graph Meta Tags -->
  <title>Islamic Foundation School | Nurturing Minds with Knowledge & Faith</title>
  <meta name="description" content="Islamic Foundation School in Bhara Kahu, Islamabad offers quality modern education from Playgroup to Matric combined with strong Islamic values, Quran, and Nazra." />
  <meta name="keywords" content="Islamic Foundation School, Bhara Kahu school, Islamabad school, Islamic education, Playgroup to Matric, Nazra Quran" />
  <meta name="author" content="Islamic Foundation School" />
  <meta property="og:title" content="Islamic Foundation School | Bhara Kahu, Islamabad" />
  <meta property="og:description" content="Nurturing young minds with academic excellence and timeless Islamic character from Playgroup to Matric." />
  <meta property="og:type" content="website" />
  <meta property="og:url" content="{{ url()->current() }}" />

  <!-- Google Fonts: Poppins (Headings) & Inter (Body) -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet" />

  <!-- Font Awesome 6 CDN -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

  <link rel="stylesheet" href="/school-themes/ifs-reference.css">
  @include('school-pages.theme-palette')
  <script src="/school-themes/ifs-reference.js" defer></script>
</head>
<body class="font-sans text-ink bg-white antialiased selection:bg-primary selection:text-white">

  <a class="ifs-reference-skip" href="#main-content">Skip to content</a>
  <div class="bg-primary-dark text-white/90 text-xs py-2 hidden md:block border-b border-white/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex justify-between items-center">
      <div class="flex items-center space-x-6">
        <span class="flex items-center gap-2">
          <i class="fa-solid fa-location-dot text-accent-light"></i>
          Near Madni Masjid, Nai Abadi, Bhara Kahu, Islamabad
        </span>
        <span class="flex items-center gap-2">
          <i class="fa-regular fa-clock text-accent-light"></i>
          Mon – Sat: 8:00 AM – 2:00 PM
        </span>
      </div>
      <div class="flex items-center space-x-5">
        <a href="tel:+923009873973" class="hover:text-accent-light transition flex items-center gap-1.5">
          <i class="fa-solid fa-phone text-accent-light"></i> 0300 9873973
        </a>
        <a href="mailto:ifs.bharakahu@gmail.com" class="hover:text-accent-light transition flex items-center gap-1.5">
          <i class="fa-solid fa-envelope text-accent-light"></i> ifs.bharakahu@gmail.com
        </a>
        <a href="https://www.facebook.com/p/Islamic-Foundation-School-100063493673374/" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="hover:text-accent-light transition">
          <i class="fa-brands fa-facebook-f"></i>
        </a>
      </div>
    </div>
  </div>

  <header id="navbar" class="sticky top-0 z-40 bg-white/95 backdrop-blur-md shadow-sm transition-all duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex justify-between items-center h-20">
        <a href="#home" class="flex items-center gap-3 group">
          <div class="w-11 h-11 rounded-xl bg-primary flex items-center justify-center text-accent-light shadow-md group-hover:scale-105 transition-transform">
            <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
              <circle cx="12" cy="2.8" r="1" fill="currentColor" />
            </svg>
          </div>
          <div>
            <span class="font-heading font-bold text-lg sm:text-xl text-primary block leading-tight">Islamic Foundation</span>
            <span class="text-xs font-semibold tracking-widest uppercase text-accent block">School • Islamabad</span>
          </div>
        </a>

        <nav class="hidden lg:flex items-center space-x-7" aria-label="Main Navigation">
          <a href="#home" class="nav-link active text-sm font-medium text-slate-700 hover:text-primary transition py-1">Home</a>
          <a href="#about" class="nav-link text-sm font-medium text-slate-700 hover:text-primary transition py-1">About</a>
          <a href="#academics" class="nav-link text-sm font-medium text-slate-700 hover:text-primary transition py-1">Academics</a>
          <a href="#admissions" class="nav-link text-sm font-medium text-slate-700 hover:text-primary transition py-1">Admissions</a>
          <a href="#facilities" class="nav-link text-sm font-medium text-slate-700 hover:text-primary transition py-1">Facilities</a>
          <a href="#gallery" class="nav-link text-sm font-medium text-slate-700 hover:text-primary transition py-1">Gallery</a>
          <a href="#contact" class="nav-link text-sm font-medium text-slate-700 hover:text-primary transition py-1">Contact</a>
        </nav>

        <div class="hidden lg:flex items-center">
          <a href="#admissions" class="bg-accent hover:bg-accent-dark text-white font-heading font-semibold text-sm px-5 py-2.5 rounded-xl shadow-sm hover:shadow transition-all transform hover:-translate-y-0.5">
            Apply Now
          </a>
        </div>

        <button id="mobile-menu-btn" type="button" aria-label="Toggle Menu" aria-expanded="false" class="lg:hidden p-2.5 rounded-xl text-primary hover:bg-primary-50 focus:outline-none focus:ring-2 focus:ring-primary">
          <i id="menu-icon" class="fa-solid fa-bars text-xl"></i>
        </button>
      </div>
    </div>

    <div id="mobile-menu" class="hidden lg:hidden bg-white border-t border-slate-100 px-4 pt-3 pb-6 space-y-2 shadow-lg">
      <a href="#home" class="mobile-nav-link block px-4 py-2.5 rounded-lg text-base font-medium text-slate-700 hover:bg-primary-50 hover:text-primary">Home</a>
      <a href="#about" class="mobile-nav-link block px-4 py-2.5 rounded-lg text-base font-medium text-slate-700 hover:bg-primary-50 hover:text-primary">About</a>
      <a href="#academics" class="mobile-nav-link block px-4 py-2.5 rounded-lg text-base font-medium text-slate-700 hover:bg-primary-50 hover:text-primary">Academics</a>
      <a href="#admissions" class="mobile-nav-link block px-4 py-2.5 rounded-lg text-base font-medium text-slate-700 hover:bg-primary-50 hover:text-primary">Admissions</a>
      <a href="#facilities" class="mobile-nav-link block px-4 py-2.5 rounded-lg text-base font-medium text-slate-700 hover:bg-primary-50 hover:text-primary">Facilities</a>
      <a href="#gallery" class="mobile-nav-link block px-4 py-2.5 rounded-lg text-base font-medium text-slate-700 hover:bg-primary-50 hover:text-primary">Gallery</a>
      <a href="#contact" class="mobile-nav-link block px-4 py-2.5 rounded-lg text-base font-medium text-slate-700 hover:bg-primary-50 hover:text-primary">Contact</a>
      <div class="pt-2 px-4">
        <a href="#admissions" class="mobile-nav-link block w-full text-center bg-accent hover:bg-accent-dark text-white font-heading font-semibold py-3 rounded-xl shadow">
          Apply Now
        </a>
      </div>
    </div>
  </header>

  <main id="main-content">
    <section id="home" class="relative islamic-pattern text-white overflow-hidden pt-12 pb-20 lg:pt-20 lg:pb-28">
      <div class="absolute top-0 right-0 -mr-24 -mt-24 w-96 h-96 rounded-full bg-accent/15 blur-3xl pointer-events-none"></div>
      <div class="absolute bottom-0 left-0 -ml-24 -mb-24 w-80 h-80 rounded-full bg-primary-light/30 blur-3xl pointer-events-none"></div>

      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
          <div class="lg:col-span-7 text-center lg:text-left">
            <div class="inline-flex items-center gap-2 bg-white/10 border border-white/15 backdrop-blur-sm px-4 py-1.5 rounded-full text-accent-light text-xs sm:text-sm font-semibold mb-6">
              <span class="w-2 h-2 rounded-full bg-accent-light animate-pulse"></span>
              Admissions Open for Academic Session 2026–2027
            </div>

            <h1 class="font-heading font-extrabold text-3xl sm:text-4xl lg:text-5xl xl:text-6xl leading-tight mb-6">
              Nurturing Minds with <span class="text-accent-light">Modern Knowledge</span> &amp; <span class="text-accent-light">Islamic Values</span>
            </h1>

            <p class="text-slate-200 text-base sm:text-lg leading-relaxed max-w-2xl mx-auto lg:mx-0 mb-8">
              Welcome to <strong>Islamic Foundation School</strong>, Bhara Kahu, Islamabad — a trusted institution dedicated to academic excellence from Playgroup to Matric alongside Quranic education, character building, and moral integrity.
            </p>

            <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-4">
              <a href="#admissions" class="w-full sm:w-auto px-8 py-4 rounded-xl bg-accent hover:bg-accent-dark text-white font-heading font-semibold text-base shadow-lg hover:shadow-xl transition-all transform hover:-translate-y-0.5 flex items-center justify-center gap-2">
                <span>Apply Now</span>
                <i class="fa-solid fa-arrow-right text-sm"></i>
              </a>
              <a href="#contact" class="w-full sm:w-auto px-8 py-4 rounded-xl bg-white/10 hover:bg-white/20 border border-white/25 text-white font-heading font-semibold text-base backdrop-blur-sm transition-all flex items-center justify-center gap-2">
                <i class="fa-solid fa-phone-volume text-accent-light"></i>
                <span>Contact Us</span>
              </a>
            </div>
          </div>

          <div class="lg:col-span-5 relative">
            <div class="relative mx-auto max-w-md lg:max-w-none">
              <div class="absolute -inset-3 rounded-3xl border-2 border-accent/50 rotate-2 pointer-events-none"></div>
              <div class="absolute -inset-3 rounded-3xl bg-accent/10 -rotate-2 pointer-events-none"></div>

              <div class="relative rounded-3xl overflow-hidden shadow-2xl border-4 border-white/15 bg-primary-dark">
                <img
                  src="{{ $photoUrl($photos->get(0)) ?? $image('800x650', '047857', 'Happy+Students+%26+Campus+Photo') }}"
                  alt="{{ $photos->get(0)?->alt_text ?? 'School campus photo placeholder' }}"
                  class="w-full h-auto object-cover aspect-[4/3]"
                />
                <div class="absolute bottom-4 left-4 right-4 bg-white/95 backdrop-blur-md text-ink p-4 rounded-2xl shadow-lg flex items-center gap-3.5">
                  <div class="w-11 h-11 rounded-xl bg-primary-50 text-primary flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-mosque text-lg"></i>
                  </div>
                  <div>
                    <p class="font-heading font-bold text-sm text-primary">Playgroup to Matric</p>
                    <p class="text-xs text-slate-600">FBISE Curriculum + Nazra &amp; Hifz-ul-Quran</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section aria-label="School Statistics" class="relative z-20 -mt-10 px-4 sm:px-6 lg:px-8">
      <div class="max-w-6xl mx-auto bg-white rounded-3xl shadow-soft border border-slate-100 p-6 sm:p-8">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-8 divide-y sm:divide-y-0 sm:divide-x divide-slate-100">
          <div class="text-center pt-2 sm:pt-0">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-primary-50 text-primary mb-3">
              <i class="fa-solid fa-award text-xl"></i>
            </div>
            <p class="font-heading font-extrabold text-3xl sm:text-4xl text-primary">15+</p>
            <p class="text-sm font-medium text-slate-600 mt-1">Years of Excellence</p>
          </div>

          <div class="text-center pt-4 sm:pt-0">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-accent-50 text-accent mb-3">
              <i class="fa-solid fa-user-graduate text-xl"></i>
            </div>
            <p class="font-heading font-extrabold text-3xl sm:text-4xl text-primary">650+</p>
            <p class="text-sm font-medium text-slate-600 mt-1">Enrolled Students</p>
          </div>

          <div class="text-center pt-4 lg:pt-0">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-primary-50 text-primary mb-3">
              <i class="fa-solid fa-chalkboard-user text-xl"></i>
            </div>
            <p class="font-heading font-extrabold text-3xl sm:text-4xl text-primary">35+</p>
            <p class="text-sm font-medium text-slate-600 mt-1">Qualified Teachers</p>
          </div>

          <div class="text-center pt-4 lg:pt-0">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-accent-50 text-accent mb-3">
              <i class="fa-solid fa-school text-xl"></i>
            </div>
            <p class="font-heading font-extrabold text-3xl sm:text-4xl text-primary">PG – 10th</p>
            <p class="text-sm font-medium text-slate-600 mt-1">Classes Offered</p>
          </div>
        </div>
      </div>
    </section>

    <section id="about" class="py-20 lg:py-28 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center ">
          <div class="lg:col-span-5">
            <div class="relative">
              <img
                src="{{ $photoUrl($photos->get(1)) ?? $image('700x750', '064E3B', 'School+Building+%26+Principal+Photo') }}"
                alt="{{ $photos->get(1)?->alt_text ?? 'School building photo placeholder' }}"
                class="rounded-3xl shadow-card w-full object-cover aspect-[4/4.3]"
              />
              <div class="absolute -bottom-6 -right-4 sm:-right-6 bg-accent text-white p-5 rounded-2xl shadow-lg max-w-[220px]">
                <p class="font-heading font-bold text-lg leading-snug">Faith, Discipline &amp; Excellence</p>
                <p class="text-xs text-white/90 mt-1">Holistic upbringing in the heart of Bhara Kahu.</p>
              </div>
            </div>
          </div>

          <div class="lg:col-span-7">
            <span class="inline-block text-xs font-bold uppercase tracking-widest text-accent bg-accent-50 px-3.5 py-1.5 rounded-full mb-3">
              About Our Institution
            </span>
            <h2 class="font-heading font-bold text-3xl sm:text-4xl text-primary leading-tight mb-5">
              Building Strong Foundations for This World &amp; the Hereafter
            </h2>
            <p class="text-slate-600 leading-relaxed mb-4">
              Welcome to <strong>Islamic Foundation School</strong>. Situated near Madni Masjid, Nai Abadi, Bhara Kahu, Islamabad, our school was established with a clear purpose: to bridge the gap between contemporary scientific education and authentic Islamic upbringing.
            </p>
            <p class="text-slate-600 leading-relaxed mb-8">
              We believe every child is gifted with unique potential. Through attentive mentorship, small class sizes, and a morally uplifting environment, we prepare students to excel in board examinations while embodying honesty, respect, and compassion.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
              <div class="bg-surface p-6 rounded-2xl border border-slate-100 hover:border-primary/20 transition">
                <div class="w-11 h-11 rounded-xl bg-primary text-white flex items-center justify-center mb-4">
                  <i class="fa-solid fa-bullseye text-lg"></i>
                </div>
                <h3 class="font-heading font-bold text-lg text-primary mb-2">Our Mission</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                  To deliver high-standard academic instruction integrated with Quranic teachings, fostering critical thinkers and practicing Muslims.
                </p>
              </div>

              <div class="bg-surface p-6 rounded-2xl border border-slate-100 hover:border-accent/30 transition">
                <div class="w-11 h-11 rounded-xl bg-accent text-white flex items-center justify-center mb-4">
                  <i class="fa-solid fa-eye text-lg"></i>
                </div>
                <h3 class="font-heading font-bold text-lg text-primary mb-2">Our Vision</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                  To be Bhara Kahu’s premier educational beacon, producing confident, ethical leaders who positively serve Pakistan and the Ummah.
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="academics" class="py-20 lg:py-28 islamic-pattern-light border-y border-slate-100">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 ">
        <div class="text-center max-w-3xl mx-auto mb-14">
          <span class="inline-block text-xs font-bold uppercase tracking-widest text-accent bg-accent-50 px-3.5 py-1.5 rounded-full mb-3">
            Academic Programs
          </span>
          <h2 class="font-heading font-bold text-3xl sm:text-4xl text-primary mb-4">
            Comprehensive Curriculum from Playgroup to Matric
          </h2>
          <p class="text-slate-600">
            Our balanced syllabus blends Federal Board (FBISE) standards with daily Quranic and Islamic studies at every grade level.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
          <div class="bg-white rounded-3xl p-7 shadow-card border border-slate-100 hover:-translate-y-1.5 transition-all duration-300 flex flex-col">
            <div class="w-14 h-14 rounded-2xl bg-accent-50 text-accent flex items-center justify-center mb-5">
              <i class="fa-solid fa-shapes text-2xl"></i>
            </div>
            <span class="text-xs font-bold uppercase tracking-wider text-accent mb-1">Ages 3 – 5 Years</span>
            <h3 class="font-heading font-bold text-xl text-primary mb-3">Early Years (PG – Prep)</h3>
            <p class="text-sm text-slate-600 leading-relaxed mb-5 flex-grow">
              Activity-based Montessori learning focusing on phonics, basic numeracy, Noorani Qaida, short Surahs, and Islamic manners (Adab).
            </p>
            <div class="pt-4 border-t border-slate-100 text-xs font-semibold text-primary flex items-center gap-2">
              <i class="fa-solid fa-check-circle text-accent"></i> Playgroup, Nursery &amp; Prep
            </div>
          </div>

          <div class="bg-white rounded-3xl p-7 shadow-card border border-slate-100 hover:-translate-y-1.5 transition-all duration-300 flex flex-col">
            <div class="w-14 h-14 rounded-2xl bg-primary-50 text-primary flex items-center justify-center mb-5">
              <i class="fa-solid fa-book-open-reader text-2xl"></i>
            </div>
            <span class="text-xs font-bold uppercase tracking-wider text-accent mb-1">Grades 1 – 5</span>
            <h3 class="font-heading font-bold text-xl text-primary mb-3">Primary Section</h3>
            <p class="text-sm text-slate-600 leading-relaxed mb-5 flex-grow">
              Building strong literacy, mathematical reasoning, general science curiosity, fluent Nazra Quran with Tajweed, and foundational Islamiyat.
            </p>
            <div class="pt-4 border-t border-slate-100 text-xs font-semibold text-primary flex items-center gap-2">
              <i class="fa-solid fa-check-circle text-accent"></i> Interactive Classroom Learning
            </div>
          </div>

          <div class="bg-white rounded-3xl p-7 shadow-card border border-slate-100 hover:-translate-y-1.5 transition-all duration-300 flex flex-col">
            <div class="w-14 h-14 rounded-2xl bg-accent-50 text-accent flex items-center justify-center mb-5">
              <i class="fa-solid fa-microscope text-2xl"></i>
            </div>
            <span class="text-xs font-bold uppercase tracking-wider text-accent mb-1">Grades 6 – 8</span>
            <h3 class="font-heading font-bold text-xl text-primary mb-3">Middle Section</h3>
            <p class="text-sm text-slate-600 leading-relaxed mb-5 flex-grow">
              Conceptual mastery in English, Urdu, Mathematics, General Science, Computer Studies, Quran Translation, and Seerah-un-Nabi (ﷺ).
            </p>
            <div class="pt-4 border-t border-slate-100 text-xs font-semibold text-primary flex items-center gap-2">
              <i class="fa-solid fa-check-circle text-accent"></i> Lab &amp; Project-Based Work
            </div>
          </div>

          <div class="bg-white rounded-3xl p-7 shadow-card border border-slate-100 hover:-translate-y-1.5 transition-all duration-300 flex flex-col">
            <div class="w-14 h-14 rounded-2xl bg-primary-50 text-primary flex items-center justify-center mb-5">
              <i class="fa-solid fa-graduation-cap text-2xl"></i>
            </div>
            <span class="text-xs font-bold uppercase tracking-wider text-accent mb-1">Grades 9 – 10</span>
            <h3 class="font-heading font-bold text-xl text-primary mb-3">Matriculation (SSC)</h3>
            <p class="text-sm text-slate-600 leading-relaxed mb-5 flex-grow">
              Focused FBISE exam preparation in Science (Biology / Computer Science) and Humanities groups alongside Tarjuma-tul-Quran &amp; Islamiyat.
            </p>
            <div class="pt-4 border-t border-slate-100 text-xs font-semibold text-primary flex items-center gap-2">
              <i class="fa-solid fa-check-circle text-accent"></i> Board Exam Excellence
            </div>
          </div>
        </div>

        <div class="bg-primary text-white rounded-3xl p-7 sm:p-9 shadow-soft">
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div>
              <h3 class="font-heading font-bold text-xl sm:text-2xl mb-1">Core Academic &amp; Islamic Subjects</h3>
              <p class="text-slate-200 text-sm">Every student receives balanced instruction across modern and religious disciplines.</p>
            </div>
            <div class="flex flex-wrap gap-2.5">
              <span class="px-4 py-2 rounded-xl bg-accent text-white text-xs sm:text-sm font-semibold flex items-center gap-2">
                <i class="fa-solid fa-book-quran"></i> Nazra &amp; Quran
              </span>
              <span class="px-4 py-2 rounded-xl bg-accent text-white text-xs sm:text-sm font-semibold flex items-center gap-2">
                <i class="fa-solid fa-star-and-crescent"></i> Islamiyat
              </span>
              <span class="px-4 py-2 rounded-xl bg-white/15 text-white text-xs sm:text-sm font-medium">English</span>
              <span class="px-4 py-2 rounded-xl bg-white/15 text-white text-xs sm:text-sm font-medium">Urdu</span>
              <span class="px-4 py-2 rounded-xl bg-white/15 text-white text-xs sm:text-sm font-medium">Mathematics</span>
              <span class="px-4 py-2 rounded-xl bg-white/15 text-white text-xs sm:text-sm font-medium">General Science &amp; Lab</span>
              <span class="px-4 py-2 rounded-xl bg-white/15 text-white text-xs sm:text-sm font-medium">Computer Science</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="py-20 lg:py-28 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 ">
        <div class="text-center max-w-3xl mx-auto mb-14">
          <span class="inline-block text-xs font-bold uppercase tracking-widest text-accent bg-accent-50 px-3.5 py-1.5 rounded-full mb-3">
            Why Parents Trust Us
          </span>
          <h2 class="font-heading font-bold text-3xl sm:text-4xl text-primary mb-4">
            The Islamic Foundation Advantage
          </h2>
          <p class="text-slate-600">
            We partner with parents to provide a nurturing, disciplined, and academically strong school experience in Bhara Kahu.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
          <div class="p-7 rounded-3xl bg-surface border border-slate-100 hover:bg-white hover:shadow-soft transition-all group">
            <div class="w-12 h-12 rounded-2xl bg-primary text-white flex items-center justify-center mb-5 group-hover:bg-accent transition-colors">
              <i class="fa-solid fa-kaaba text-xl"></i>
            </div>
            <h3 class="font-heading font-bold text-lg text-primary mb-2">Strong Islamic Values</h3>
            <p class="text-sm text-slate-600 leading-relaxed">
              Daily Nazra Quran, Masnoon Duas, Salah awareness, and moral tarbiyah woven naturally into the school routine.
            </p>
          </div>

          <div class="p-7 rounded-3xl bg-surface border border-slate-100 hover:bg-white hover:shadow-soft transition-all group">
            <div class="w-12 h-12 rounded-2xl bg-primary text-white flex items-center justify-center mb-5 group-hover:bg-accent transition-colors">
              <i class="fa-solid fa-user-tie text-xl"></i>
            </div>
            <h3 class="font-heading font-bold text-lg text-primary mb-2">Qualified &amp; Caring Staff</h3>
            <p class="text-sm text-slate-600 leading-relaxed">
              Dedicated subject specialists and Qaris who mentor every student with patience, empathy, and high academic expectations.
            </p>
          </div>

          <div class="p-7 rounded-3xl bg-surface border border-slate-100 hover:bg-white hover:shadow-soft transition-all group">
            <div class="w-12 h-12 rounded-2xl bg-primary text-white flex items-center justify-center mb-5 group-hover:bg-accent transition-colors">
              <i class="fa-solid fa-shield-halved text-xl"></i>
            </div>
            <h3 class="font-heading font-bold text-lg text-primary mb-2">Safe &amp; Secure Environment</h3>
            <p class="text-sm text-slate-600 leading-relaxed">
              Monitored campus gates, disciplined supervision, and a clean, welcoming atmosphere where children feel safe and respected.
            </p>
          </div>

          <div class="p-7 rounded-3xl bg-surface border border-slate-100 hover:bg-white hover:shadow-soft transition-all group">
            <div class="w-12 h-12 rounded-2xl bg-primary text-white flex items-center justify-center mb-5 group-hover:bg-accent transition-colors">
              <i class="fa-solid fa-lightbulb text-xl"></i>
            </div>
            <h3 class="font-heading font-bold text-lg text-primary mb-2">Modern Teaching Methods</h3>
            <p class="text-sm text-slate-600 leading-relaxed">
              Concept-based learning, visual aids, regular assessments, and spoken English practice rather than rote memorization.
            </p>
          </div>

          <div class="p-7 rounded-3xl bg-surface border border-slate-100 hover:bg-white hover:shadow-soft transition-all group">
            <div class="w-12 h-12 rounded-2xl bg-primary text-white flex items-center justify-center mb-5 group-hover:bg-accent transition-colors">
              <i class="fa-solid fa-hand-holding-heart text-xl"></i>
            </div>
            <h3 class="font-heading font-bold text-lg text-primary mb-2">Affordable Fee Structure</h3>
            <p class="text-sm text-slate-600 leading-relaxed">
              Accessible, transparent tuition fees with sibling discounts and merit scholarships to support local families.
            </p>
          </div>

          <div class="p-7 rounded-3xl bg-surface border border-slate-100 hover:bg-white hover:shadow-soft transition-all group">
            <div class="w-12 h-12 rounded-2xl bg-primary text-white flex items-center justify-center mb-5 group-hover:bg-accent transition-colors">
              <i class="fa-solid fa-comments text-xl"></i>
            </div>
            <h3 class="font-heading font-bold text-lg text-primary mb-2">Active Parent Communication</h3>
            <p class="text-sm text-slate-600 leading-relaxed">
              Regular Parent-Teacher Meetings (PTMs), monthly progress reports, and direct WhatsApp updates on attendance and performance.
            </p>
          </div>
        </div>
      </div>
    </section>

    <section id="admissions" class="py-20 lg:py-28 islamic-pattern text-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 ">
        <div class="text-center max-w-3xl mx-auto mb-14">
          <span class="inline-block text-xs font-bold uppercase tracking-widest text-accent-light bg-white/10 px-3.5 py-1.5 rounded-full mb-3">
            Join Our School Family
          </span>
          <h2 class="font-heading font-bold text-3xl sm:text-4xl mb-4">
            Simple 4-Step Admission Process
          </h2>
          <p class="text-slate-200">
            Admissions for Playgroup to Class 9th are open for the <strong>2026–2027 Session</strong>. Visit our campus or contact us on WhatsApp to get started.
          </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-14">
          <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-3xl p-6 relative">
            <span class="w-10 h-10 rounded-full bg-accent text-white font-heading font-bold flex items-center justify-center mb-4">1</span>
            <h3 class="font-heading font-bold text-lg mb-2">Visit Campus or Inquire</h3>
            <p class="text-sm text-slate-200 leading-relaxed">
              Visit our campus near Madni Masjid, Bhara Kahu (8:00 AM – 2:00 PM) or message us on WhatsApp for guidance.
            </p>
          </div>

          <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-3xl p-6 relative">
            <span class="w-10 h-10 rounded-full bg-accent text-white font-heading font-bold flex items-center justify-center mb-4">2</span>
            <h3 class="font-heading font-bold text-lg mb-2">Submit Admission Form</h3>
            <p class="text-sm text-slate-200 leading-relaxed">
              Collect and fill out the registration form from the school admin office along with the required documents.
            </p>
          </div>

          <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-3xl p-6 relative">
            <span class="w-10 h-10 rounded-full bg-accent text-white font-heading font-bold flex items-center justify-center mb-4">3</span>
            <h3 class="font-heading font-bold text-lg mb-2">Assessment &amp; Interaction</h3>
            <p class="text-sm text-slate-200 leading-relaxed">
              A friendly oral interaction for early years or a brief written placement test for Grades 1–9.
            </p>
          </div>

          <div class="bg-white/10 backdrop-blur-md border border-white/15 rounded-3xl p-6 relative">
            <span class="w-10 h-10 rounded-full bg-accent text-white font-heading font-bold flex items-center justify-center mb-4">4</span>
            <h3 class="font-heading font-bold text-lg mb-2">Fee Submission &amp; Welcome</h3>
            <p class="text-sm text-slate-200 leading-relaxed">
              Complete fee formalities to confirm enrollment and receive the booklist, uniform guide, and class timetable.
            </p>
          </div>
        </div>

        <div class="bg-white text-ink rounded-3xl p-7 sm:p-10 shadow-2xl grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
          <div class="lg:col-span-7">
            <h3 class="font-heading font-bold text-2xl text-primary mb-4 flex items-center gap-2.5">
              <i class="fa-solid fa-folder-open text-accent"></i>
              Required Documents for Admission
            </h3>
            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-sm text-slate-700">
              <li class="flex items-start gap-2.5">
                <i class="fa-solid fa-circle-check text-primary mt-1"></i>
                <span>Student’s NADRA B-Form / Birth Certificate copy</span>
              </li>
              <li class="flex items-start gap-2.5">
                <i class="fa-solid fa-circle-check text-primary mt-1"></i>
                <span>4 recent passport-size photographs of the student</span>
              </li>
              <li class="flex items-start gap-2.5">
                <i class="fa-solid fa-circle-check text-primary mt-1"></i>
                <span>Father / Guardian’s CNIC copy</span>
              </li>
              <li class="flex items-start gap-2.5">
                <i class="fa-solid fa-circle-check text-primary mt-1"></i>
                <span>School Leaving Certificate (SLC) from previous school</span>
              </li>
              <li class="flex items-start gap-2.5 sm:col-span-2">
                <i class="fa-solid fa-circle-check text-primary mt-1"></i>
                <span>Last passed examination report card (for Grade 1 and above)</span>
              </li>
            </ul>
          </div>

          <div class="lg:col-span-5 bg-surface p-6 rounded-2xl border border-slate-200">
            <span class="text-xs font-bold uppercase tracking-wider text-accent">Fee &amp; Scholarship Info</span>
            <h4 class="font-heading font-bold text-lg text-primary mt-1 mb-2">Affordable Monthly Tuition</h4>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-4">
              Contact our admission desk for the complete class-wise fee chart, sibling concessions, and merit scholarships.
            </p>
            <a
              href="https://wa.me/923009873973?text=Assalam-o-Alaikum!%20I%20would%20like%20to%20inquire%20about%20admissions%20and%20fee%20structure%20at%20Islamic%20Foundation%20School."
              target="_blank"
              rel="noopener noreferrer"
              class="w-full py-3.5 px-5 rounded-xl bg-primary hover:bg-primary-light text-white font-heading font-semibold text-sm flex items-center justify-center gap-2 transition shadow-sm"
            >
              <i class="fa-brands fa-whatsapp text-lg"></i>
              <span>Inquire on WhatsApp</span>
            </a>
          </div>
        </div>
      </div>
    </section>

    <section id="facilities" class="py-20 lg:py-28 bg-white">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 ">
        <div class="text-center max-w-3xl mx-auto mb-14">
          <span class="inline-block text-xs font-bold uppercase tracking-widest text-accent bg-accent-50 px-3.5 py-1.5 rounded-full mb-3">
            Campus Life
          </span>
          <h2 class="font-heading font-bold text-3xl sm:text-4xl text-primary mb-4">
            Modern Facilities for Holistic Growth
          </h2>
          <p class="text-slate-600">
            Designed to inspire curiosity, spiritual reflection, physical fitness, and hands-on learning.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-7">
          <div class="rounded-3xl overflow-hidden bg-surface border border-slate-100 shadow-card group">
            <div class="overflow-hidden h-52">
              <img src="{{ $image('600x400', '064E3B', 'Spacious+Classrooms') }}" alt="Bright and ventilated classrooms at Islamic Foundation School" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
            </div>
            <div class="p-6">
              <h3 class="font-heading font-bold text-lg text-primary mb-2">Well-Ventilated Classrooms</h3>
              <p class="text-sm text-slate-600">Bright, spacious, and comfortable classrooms equipped with whiteboards and learning charts.</p>
            </div>
          </div>

          <div class="rounded-3xl overflow-hidden bg-surface border border-slate-100 shadow-card group">
            <div class="overflow-hidden h-52">
              <img src="{{ $image('600x400', '047857', 'Science+%26+Computer+Lab') }}" alt="Computer and Science Lab for practical learning" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
            </div>
            <div class="p-6">
              <h3 class="font-heading font-bold text-lg text-primary mb-2">Science &amp; Computer Labs</h3>
              <p class="text-sm text-slate-600">Hands-on practical equipment and modern PCs so secondary students master experiments and digital skills.</p>
            </div>
          </div>

          <div class="rounded-3xl overflow-hidden bg-surface border border-slate-100 shadow-card group">
            <div class="overflow-hidden h-52">
              <img src="{{ $image('600x400', 'D97706', 'School+Library') }}" alt="Islamic and academic books in the school library" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
            </div>
            <div class="p-6">
              <h3 class="font-heading font-bold text-lg text-primary mb-2">Enriching School Library</h3>
              <p class="text-sm text-slate-600">Curated collection of Islamic literature, Seerah books, encyclopedias, and age-appropriate storybooks.</p>
            </div>
          </div>

          <div class="rounded-3xl overflow-hidden bg-surface border border-slate-100 shadow-card group">
            <div class="overflow-hidden h-52">
              <img src="{{ $image('600x400', '064E3B', 'Prayer+%26+Nazra+Hall') }}" alt="Dedicated prayer area and Quran learning space" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
            </div>
            <div class="p-6">
              <h3 class="font-heading font-bold text-lg text-primary mb-2">Prayer &amp; Quran Area</h3>
              <p class="text-sm text-slate-600">Dedicated clean space for congregational Zuhr prayers, Tajweed sessions, and moral assembly talks.</p>
            </div>
          </div>

          <div class="rounded-3xl overflow-hidden bg-surface border border-slate-100 shadow-card group">
            <div class="overflow-hidden h-52">
              <img src="{{ $image('600x400', '047857', 'Play+Area+%26+Sports') }}" alt="Safe outdoor play area for students" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
            </div>
            <div class="p-6">
              <h3 class="font-heading font-bold text-lg text-primary mb-2">Play Area &amp; Sports</h3>
              <p class="text-sm text-slate-600">Supervised outdoor recreation, annual sports galas, and physical education for healthy development.</p>
            </div>
          </div>

          <div class="rounded-3xl overflow-hidden bg-surface border border-slate-100 shadow-card group">
            <div class="overflow-hidden h-52">
              <img src="{{ $image('600x400', 'D97706', 'Clean+Water+%26+Backup+Power') }}" alt="Clean drinking water and backup power facility" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
            </div>
            <div class="p-6">
              <h3 class="font-heading font-bold text-lg text-primary mb-2">Filtered Water &amp; Backup Power</h3>
              <p class="text-sm text-slate-600">Clean RO filtered drinking water and uninterrupted electricity backup for year-round comfort.</p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="gallery" class="py-20 lg:py-28 islamic-pattern-light border-y border-slate-100">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 ">
        <div class="text-center max-w-3xl mx-auto mb-14">
          <span class="inline-block text-xs font-bold uppercase tracking-widest text-accent bg-accent-50 px-3.5 py-1.5 rounded-full mb-3">
            Campus Moments
          </span>
          <h2 class="font-heading font-bold text-3xl sm:text-4xl text-primary mb-4">
            Life at Islamic Foundation School
          </h2>
          <p class="text-slate-600">
            Click on any photo to view highlights from our classrooms, annual events, Quran competitions, and student activities.
          </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
          <button type="button" class="gallery-item group relative rounded-3xl overflow-hidden shadow-card aspect-[4/3] focus:outline-none focus:ring-4 focus:ring-accent" data-src="{{ $photoUrl($photos->get(2)) ?? $image('1200x900', '064E3B', 'Annual+Result+%26+Prize+Distribution') }}" data-caption="Annual Result & Prize Distribution Ceremony">
            <img src="{{ $photoUrl($photos->get(2)) ?? $image('600x450', '064E3B', 'Annual+Result+%26+Prize+Distribution') }}" alt="{{ $photos->get(2)?->alt_text ?? 'Gallery photo placeholder' }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
            <div class="absolute inset-0 bg-gradient-to-t from-primary-dark/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-6">
              <span class="text-white font-heading font-semibold text-sm text-left">Annual Result &amp; Prize Distribution</span>
            </div>
          </button>

          <button type="button" class="gallery-item group relative rounded-3xl overflow-hidden shadow-card aspect-[4/3] focus:outline-none focus:ring-4 focus:ring-accent" data-src="{{ $photoUrl($photos->get(3)) ?? $image('1200x900', '047857', 'Qirat+%26+Naat+Competition') }}" data-caption="Inter-House Qirat & Naat Competition">
            <img src="{{ $photoUrl($photos->get(3)) ?? $image('600x450', '047857', 'Qirat+%26+Naat+Competition') }}" alt="{{ $photos->get(3)?->alt_text ?? 'Gallery photo placeholder' }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
            <div class="absolute inset-0 bg-gradient-to-t from-primary-dark/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-6">
              <span class="text-white font-heading font-semibold text-sm text-left">Qirat &amp; Naat Competition</span>
            </div>
          </button>

          <button type="button" class="gallery-item group relative rounded-3xl overflow-hidden shadow-card aspect-[4/3] focus:outline-none focus:ring-4 focus:ring-accent" data-src="{{ $photoUrl($photos->get(4)) ?? $image('1200x900', 'D97706', 'Science+Exhibition+Projects') }}" data-caption="Student Science & Art Exhibition">
            <img src="{{ $photoUrl($photos->get(4)) ?? $image('600x450', 'D97706', 'Science+Exhibition+Projects') }}" alt="{{ $photos->get(4)?->alt_text ?? 'Gallery photo placeholder' }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
            <div class="absolute inset-0 bg-gradient-to-t from-primary-dark/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-6">
              <span class="text-white font-heading font-semibold text-sm text-left">Science &amp; Art Exhibition</span>
            </div>
          </button>

          <button type="button" class="gallery-item group relative rounded-3xl overflow-hidden shadow-card aspect-[4/3] focus:outline-none focus:ring-4 focus:ring-accent" data-src="{{ $photoUrl($photos->get(5)) ?? $image('1200x900', '047857', 'Montessori+Activity+Day') }}" data-caption="Early Years Montessori Activity Day">
            <img src="{{ $photoUrl($photos->get(5)) ?? $image('600x450', '047857', 'Montessori+Activity+Day') }}" alt="{{ $photos->get(5)?->alt_text ?? 'Gallery photo placeholder' }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
            <div class="absolute inset-0 bg-gradient-to-t from-primary-dark/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-6">
              <span class="text-white font-heading font-semibold text-sm text-left">Montessori Activity Day</span>
            </div>
          </button>

          <button type="button" class="gallery-item group relative rounded-3xl overflow-hidden shadow-card aspect-[4/3] focus:outline-none focus:ring-4 focus:ring-accent" data-src="{{ $photoUrl($photos->get(6)) ?? $image('1200x900', '064E3B', 'Annual+Sports+Gala') }}" data-caption="Annual Sports Day & Athletics">
            <img src="{{ $photoUrl($photos->get(6)) ?? $image('600x450', '064E3B', 'Annual+Sports+Gala') }}" alt="{{ $photos->get(6)?->alt_text ?? 'Gallery photo placeholder' }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
            <div class="absolute inset-0 bg-gradient-to-t from-primary-dark/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-6">
              <span class="text-white font-heading font-semibold text-sm text-left">Annual Sports Gala</span>
            </div>
          </button>

          <button type="button" class="gallery-item group relative rounded-3xl overflow-hidden shadow-card aspect-[4/3] focus:outline-none focus:ring-4 focus:ring-accent" data-src="{{ $photoUrl($photos->get(7)) ?? $image('1200x900', 'B45309', '14+August+Independence+Day') }}" data-caption="Independence Day Celebrations">
            <img src="{{ $photoUrl($photos->get(7)) ?? $image('600x450', 'B45309', '14+August+Independence+Day') }}" alt="{{ $photos->get(7)?->alt_text ?? 'Gallery photo placeholder' }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" />
            <div class="absolute inset-0 bg-gradient-to-t from-primary-dark/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-6">
              <span class="text-white font-heading font-semibold text-sm text-left">Independence Day Celebrations</span>
            </div>
          </button>
        </div>
      </div>
    </section>

    @if($testimonials)
    <section class="py-20 lg:py-28 bg-white">
      <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 ">
        <div class="text-center max-w-2xl mx-auto mb-12">
          <span class="inline-block text-xs font-bold uppercase tracking-widest text-accent bg-accent-50 px-3.5 py-1.5 rounded-full mb-3">
            Parent Voices
          </span>
          <h2 class="font-heading font-bold text-3xl sm:text-4xl text-primary mb-4">
            What Parents Say About Us
          </h2>
        </div>

        <div class="relative bg-surface rounded-3xl p-8 sm:p-12 border border-slate-100 shadow-soft text-center">
          <div class="w-14 h-14 rounded-2xl bg-accent-50 text-accent flex items-center justify-center mx-auto mb-6">
            <i class="fa-solid fa-quote-left text-2xl"></i>
          </div>

          <div id="testimonial-container" class="min-h-[160px] flex flex-col justify-center">
            <p id="testimonial-text" class="text-slate-700 text-base sm:text-xl leading-relaxed italic mb-6">{{ $testimonials[0]["text"] }}</p>
            <div>
              <h3 id="testimonial-author" class="font-heading font-bold text-lg text-primary">{{ $testimonials[0]["author"] }}</h3>
              <p id="testimonial-role" class="text-xs sm:text-sm text-accent font-medium">{{ $testimonials[0]["role"] }}</p>
            </div>
          </div>

          <div class="flex items-center justify-center gap-4 mt-8">
            <button id="prev-testimonial" type="button" aria-label="Previous Testimonial" class="w-11 h-11 rounded-full bg-white border border-slate-200 text-primary hover:bg-primary hover:text-white transition flex items-center justify-center shadow-sm">
              <i class="fa-solid fa-chevron-left"></i>
            </button>
            <div id="testimonial-dots" class="flex items-center gap-2"></div>
            <button id="next-testimonial" type="button" aria-label="Next Testimonial" class="w-11 h-11 rounded-full bg-white border border-slate-200 text-primary hover:bg-primary hover:text-white transition flex items-center justify-center shadow-sm">
              <i class="fa-solid fa-chevron-right"></i>
            </button>
          </div>
        </div>
      </div>
    </section>
    @endif

    <section id="contact" class="py-20 lg:py-28 islamic-pattern-light border-t border-slate-100">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 ">
        <div class="text-center max-w-3xl mx-auto mb-14">
          <span class="inline-block text-xs font-bold uppercase tracking-widest text-accent bg-accent-50 px-3.5 py-1.5 rounded-full mb-3">
            Get In Touch
          </span>
          <h2 class="font-heading font-bold text-3xl sm:text-4xl text-primary mb-4">
            Visit or Contact Us Today
          </h2>
          <p class="text-slate-600">
            Have questions about admissions, curriculum, or class timings? Reach out directly via WhatsApp, email, or visit our campus.
          </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
          <div class="lg:col-span-6 space-y-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div class="bg-white p-5 rounded-2xl shadow-card border border-slate-100 flex items-start gap-4">
                <div class="w-11 h-11 rounded-xl bg-primary-50 text-primary flex items-center justify-center shrink-0">
                  <i class="fa-solid fa-phone text-lg"></i>
                </div>
                <div>
                  <h3 class="font-heading font-bold text-sm text-primary">Phone &amp; WhatsApp</h3>
                  <a href="tel:+923009873973" class="text-sm text-slate-600 hover:text-accent block mt-1">0300 9873973</a>
                  <a href="https://wa.me/923009873973" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-primary hover:underline">+92 300 9873973</a>
                </div>
              </div>

              <div class="bg-white p-5 rounded-2xl shadow-card border border-slate-100 flex items-start gap-4">
                <div class="w-11 h-11 rounded-xl bg-accent-50 text-accent flex items-center justify-center shrink-0">
                  <i class="fa-solid fa-envelope text-lg"></i>
                </div>
                <div>
                  <h3 class="font-heading font-bold text-sm text-primary">Email Address</h3>
                  <a href="mailto:ifs.bharakahu@gmail.com" class="text-sm text-slate-600 hover:text-accent break-all block mt-1">ifs.bharakahu@gmail.com</a>
                </div>
              </div>

              <div class="bg-white p-5 rounded-2xl shadow-card border border-slate-100 flex items-start gap-4 sm:col-span-2">
                <div class="w-11 h-11 rounded-xl bg-primary-50 text-primary flex items-center justify-center shrink-0">
                  <i class="fa-solid fa-location-dot text-lg"></i>
                </div>
                <div>
                  <h3 class="font-heading font-bold text-sm text-primary">Campus Address</h3>
                  <p class="text-sm text-slate-600 mt-1">Near Madni Masjid, Nai Abadi, Bhara Kahu, Islamabad, Pakistan</p>
                </div>
              </div>
            </div>

            <div class="rounded-3xl overflow-hidden shadow-card border border-slate-200 bg-white h-72 sm:h-80">
              <iframe
                title="Islamic Foundation School Location Map - Bhara Kahu, Islamabad"
                src="https://www.google.com/maps?q=Bhara+Kahu,+Islamabad,+Pakistan&output=embed"
                width="100%"
                height="100%"
                style="border:0;"
                allowfullscreen=""
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
              ></iframe>
            </div>
          </div>

          <div class="lg:col-span-6 bg-white rounded-3xl p-7 sm:p-10 shadow-soft border border-slate-100">
            <h3 class="font-heading font-bold text-2xl text-primary mb-2">Send Us a Message</h3>
            <p class="text-sm text-slate-600 mb-6">Fill in your details to open a draft in WhatsApp or your email app. Review it before sending.</p>

            <form id="contact-form" class="space-y-5" method="post">
              <div>
                <label for="sender-name" class="block text-sm font-medium text-slate-700 mb-1.5">Parent / Student Name *</label>
                <input
                  type="text"
                  id="sender-name"
                  name="name" autocomplete="name" maxlength="120"
                  required
                  placeholder="e.g., Ahmed Khan"
                  class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none text-sm transition"
                />
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label for="sender-phone" class="block text-sm font-medium text-slate-700 mb-1.5">Phone / WhatsApp *</label>
                  <input
                    type="tel"
                    id="sender-phone"
                    name="phone" autocomplete="tel" maxlength="40"
                    required
                    placeholder="e.g., 0300 1234567"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none text-sm transition"
                  />
                </div>
                <div>
                  <label for="sender-email" class="block text-sm font-medium text-slate-700 mb-1.5">Email Address (Optional)</label>
                  <input
                    type="email"
                    id="sender-email"
                    name="email" autocomplete="email" maxlength="160"
                    placeholder="e.g., parent@example.com"
                    class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none text-sm transition"
                  />
                </div>
              </div>

              <div>
                <label for="sender-message" class="block text-sm font-medium text-slate-700 mb-1.5">Message / Grade Applying For *</label>
                <textarea
                  id="sender-message"
                  name="message" maxlength="1000"
                  rows="4"
                  required
                  placeholder="Write your inquiry here (e.g., Admission details for Grade 3)..."
                  class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-primary focus:ring-2 focus:ring-primary/20 outline-none text-sm transition"
                ></textarea>
              </div>

              <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                <button
                  type="submit"
                  data-method="whatsapp"
                  class="w-full py-3.5 px-5 rounded-xl bg-primary hover:bg-primary-light text-white font-heading font-semibold text-sm flex items-center justify-center gap-2 shadow-sm transition cursor-pointer"
                >
                  <i class="fa-brands fa-whatsapp text-lg"></i>
                  <span>Open WhatsApp</span>
                </button>

                <button
                  type="button"
                  id="send-email-btn"
                  class="w-full py-3.5 px-5 rounded-xl bg-accent hover:bg-accent-dark text-white font-heading font-semibold text-sm flex items-center justify-center gap-2 shadow-sm transition cursor-pointer"
                >
                  <i class="fa-solid fa-envelope"></i>
                  <span>Open email</span>
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="bg-primary-dark text-white pt-16 pb-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-10 pb-12 border-b border-white/10">
        <div class="lg:col-span-5">
          <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-xl bg-primary flex items-center justify-center text-accent-light">
              <i class="fa-solid fa-book-open text-lg"></i>
            </div>
            <div>
              <span class="font-heading font-bold text-lg block leading-tight">Islamic Foundation School</span>
              <span class="text-xs text-accent-light uppercase tracking-wider">Bhara Kahu, Islamabad</span>
            </div>
          </div>
          <p class="text-sm text-slate-300 leading-relaxed max-w-md mb-6">
            Nurturing minds with modern knowledge and Islamic values. Providing quality education from Playgroup to Matric in a safe, disciplined, and faith-inspired environment.
          </p>
          <a
            href="https://www.facebook.com/p/Islamic-Foundation-School-100063493673374/"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-2.5 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-accent text-white text-sm font-medium transition"
          >
            <i class="fa-brands fa-facebook-f"></i>
            <span>Follow us on Facebook</span>
          </a>
        </div>

        <div class="lg:col-span-3">
          <h3 class="font-heading font-bold text-base text-accent-light mb-4">Quick Links</h3>
          <ul class="space-y-2.5 text-sm text-slate-300">
            <li><a href="#home" class="hover:text-white transition">Home</a></li>
            <li><a href="#about" class="hover:text-white transition">About Us</a></li>
            <li><a href="#academics" class="hover:text-white transition">Academics (PG – Matric)</a></li>
            <li><a href="#admissions" class="hover:text-white transition">Admissions</a></li>
            <li><a href="#facilities" class="hover:text-white transition">Facilities</a></li>
            <li><a href="#gallery" class="hover:text-white transition">Photo Gallery</a></li>
          </ul>
        </div>

        <div class="lg:col-span-4">
          <h3 class="font-heading font-bold text-base text-accent-light mb-4">Contact Information</h3>
          <ul class="space-y-3 text-sm text-slate-300">
            <li class="flex items-start gap-3">
              <i class="fa-solid fa-location-dot text-accent-light mt-1"></i>
              <span>Near Madni Masjid, Nai Abadi, Bhara Kahu, Islamabad, Pakistan</span>
            </li>
            <li class="flex items-center gap-3">
              <i class="fa-solid fa-phone text-accent-light"></i>
              <a href="tel:+923009873973" class="hover:text-white transition">0300 9873973 (+92 300 9873973)</a>
            </li>
            <li class="flex items-center gap-3">
              <i class="fa-solid fa-envelope text-accent-light"></i>
              <a href="mailto:ifs.bharakahu@gmail.com" class="hover:text-white transition">ifs.bharakahu@gmail.com</a>
            </li>
          </ul>
        </div>
      </div>

      <div class="pt-8 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-slate-400">
        <p>&copy; 2026 Islamic Foundation School. All rights reserved.</p>
        <p>Near Madni Masjid, Nai Abadi, Bhara Kahu, Islamabad</p>
      </div>
    </div>
  </footer>

  <a
    href="https://wa.me/923009873973"
    target="_blank"
    rel="noopener noreferrer"
    aria-label="Chat with Islamic Foundation School on WhatsApp"
    class="fixed bottom-6 right-6 z-40 w-14 h-14 rounded-full bg-[#25D366] hover:bg-[#1ebe5d] text-white shadow-xl flex items-center justify-center transition-transform hover:scale-110"
  >
    <i class="fa-brands fa-whatsapp text-3xl"></i>
  </a>

  <button
    id="back-to-top"
    type="button"
    aria-label="Back to top"
    class="fixed bottom-24 right-7 z-40 w-11 h-11 rounded-full bg-primary hover:bg-accent text-white shadow-lg flex items-center justify-center opacity-0 pointer-events-none transition-all duration-300"
  >
    <i class="fa-solid fa-arrow-up"></i>
  </button>

  <div id="lightbox" role="dialog" aria-modal="true" aria-label="Image Lightbox" class="fixed inset-0 z-50 bg-black/90 hidden items-center justify-center p-4">
    <button id="lightbox-close" type="button" aria-label="Close Lightbox" class="absolute top-5 right-5 w-11 h-11 rounded-full bg-white/15 hover:bg-white/30 text-white flex items-center justify-center text-xl transition">
      <i class="fa-solid fa-xmark"></i>
    </button>
    <div class="max-w-4xl w-full text-center">
      <img id="lightbox-img" alt="Gallery preview" class="max-h-[78vh] mx-auto rounded-2xl shadow-2xl object-contain" />
      <p id="lightbox-caption" class="text-white font-heading font-medium text-base mt-4"></p>
    </div>
  </div>

  <script type="application/json" id="ifs-testimonials">{!! \Illuminate\Support\Js::encode($testimonials) !!}</script>
</body>
</html>
