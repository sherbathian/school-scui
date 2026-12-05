<!doctype html>
<html lang="en-PK">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Schoolhouse | School &amp; Institute Management in Pakistan</title>
    <meta name="description" content="Manage student records, fees, attendance, exams, and staff across one campus or several with Schoolhouse.">
    <link rel="canonical" href="https://schoolhouse.pk/">
    <link rel="stylesheet" href="/marketing/schoolhouse.css">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="header">
    <div class="wrap header-inner">
        <a class="brand" href="/" aria-label="Schoolhouse home"><span aria-hidden="true">⌂</span> Schoolhouse</a>
        <nav aria-label="Primary navigation">
            <a href="#features">Features</a><a href="#taleemfinder">TaleemFinder</a><a href="#about">About</a><a href="#faq">FAQ</a>
        </nav>
        <div class="header-actions">
            <a href="{{ route('management.admin.login') }}">Sign in</a>
            <a class="button" href="#contact">Request a free trial</a>
        </div>
    </div>
</header>
<main id="main">
    <section class="hero">
        <div class="wrap split">
            <div>
                <p class="eyebrow"><span></span> Institute management for Pakistan</p>
                <h1>Manage your institute, branch by branch.</h1>
                <p class="intro">Bring student records, fees, attendance, exams, and staff operations into one workspace. Manage one campus or several with Schoolhouse.</p>
                <div class="actions"><a class="button" href="#contact">Request a free trial</a><a class="button secondary" href="#features">Explore features <span aria-hidden="true">↗</span></a></div>
            </div>
            <figure class="preview">
                <div class="preview-bar"><span aria-hidden="true">● ● ●</span> Schoolhouse workspace</div>
                <div class="preview-body">
                    <div class="preview-title"><div><small>BRANCH OVERVIEW</small><h2>Main Campus</h2></div><span class="tag">Basic dashboard</span></div>
                    <dl class="metrics">
                        <div><dt>Students</dt><dd>420</dd><small>Active enrolments</small></div>
                        <div><dt>Receipts</dt><dd>318</dd><small>Current term</small></div>
                        <div><dt>Attendance</dt><dd>94%</dd><small>Present today</small></div>
                    </dl>
                    <div class="activity"><strong>Branch activity</strong><p>Mid-term assessment <span>Exams</span></p><p>28 active staff members <span>Staff</span></p></div>
                    <figcaption>Illustrative workspace · Sample data</figcaption>
                </div>
            </figure>
        </div>
    </section>
    <section class="section wrap" id="features">
        <p class="eyebrow">Features</p>
        <h2>What you can do with Schoolhouse</h2>
        <div class="features">
            @foreach ([
                ['⌘', 'Branch management', 'Keep each campus’s records together and give staff access to the branches they work with.'],
                ['◎', 'Student records', 'Manage student profiles, enrolments, and academic records by campus.'],
                ['▤', 'Fee setup and receipts', 'Configure institute fees and manage receipts in your Schoolhouse workspace.'],
                ['✓', 'Attendance', 'Track daily student and staff attendance across classes and branches.'],
                ['≡', 'Exams', 'Manage exam schedules, marks entry, and academic assessments.'],
                ['◇', 'Staff operations', 'Organise staff profiles, roles, and branch-level permissions.'],
            ] as [$icon, $title, $description])
                <article class="feature"><span class="icon" aria-hidden="true">{{ $icon }}</span><h3>{{ $title }}</h3><p>{{ $description }}</p></article>
            @endforeach
            <article class="feature reports"><span class="icon" aria-hidden="true">▥</span><div><h3>Basic dashboard and Reports</h3><p>The basic dashboard comes with every plan. Add the paid Reports module for a report centre, exports, and a multi-branch overview.</p></div></article>
        </div>
    </section>
    <section class="section directory" id="taleemfinder">
        <div class="wrap split">
            <div>
                <p class="eyebrow">TaleemFinder · Public education directory</p>
                <h2>Help families find your institute.</h2>
                <p>Families use TaleemFinder to discover schools and academies. Verified institutes qualify for a permanent free listing. An active, verified, and published listing is visible to the public without a Schoolhouse subscription.</p>
                <a class="button" href="https://taleemfinder.pk/">Explore TaleemFinder <span aria-hidden="true">↗</span></a>
            </div>
            <figure class="preview">
                <div class="preview-bar"><span aria-hidden="true">● ● ●</span> TaleemFinder directory</div>
                <div class="preview-body">
                    <p class="directory-search">Schools and academies <span aria-hidden="true">⌕</span></p>
                    <div class="listing"><small>ISLAMABAD</small><h3>Example Academy</h3><p>School · Primary and secondary</p><span class="tag">Verified institute</span></div>
                    <figcaption>Illustrative directory listing · Sample data</figcaption>
                </div>
            </figure>
        </div>
    </section>
    <section class="section about" id="about">
        <div class="wrap narrow panel">
            <p class="eyebrow">About us</p>
            <h2>Built for schools and academies in Pakistan</h2>
            <p>Schoolhouse helps institute owners and administrators manage daily work across one campus or several. We also built TaleemFinder so families can discover institutes in their area.</p>
        </div>
    </section>
    <section class="section wrap narrow faq" id="faq">
        <h2>Frequently asked questions</h2>
        @foreach ([
            'Can I use Schoolhouse for a single campus?' => 'Yes. Schoolhouse supports single-campus and multi-branch institutes.',
            'What’s included in the basic dashboard?' => 'Every plan includes a basic dashboard for your branch. The report centre, exports, and multi-branch overview are part of the paid Reports module.',
            'Do I need a Schoolhouse subscription to list my institute on TaleemFinder?' => 'Verified institutes qualify for a permanent free listing. Public visibility requires an active, verified, and published listing.',
            'How do I request a free trial?' => 'Submit the form below. Our team will contact you to discuss your institute and the features you’d like to try.',
        ] as $question => $answer)
            <details><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>
        @endforeach
    </section>
    <section class="section contact" id="contact">
        <div class="wrap contact-card">
            <div class="contact-intro">
                <p class="eyebrow">Contact us</p>
                <h2>Try Schoolhouse for your institute</h2>
                <p>Tell us a little about your institute. Use this form to request a free trial, book a walkthrough, or ask a question.</p>
            </div>
            <form method="post" action="{{ route('marketing.trial-requests.store') }}">
                @csrf
                @if (session('marketing_success'))
                    <p class="notice" role="status">{{ session('marketing_success') }}</p>
                @endif
                @if ($errors->any())
                    <p class="notice error" role="alert">Check the highlighted fields and submit again.</p>
                @endif
                <label for="intent">How can we help?</label>
                <select id="intent" name="intent" required @error('intent') aria-invalid="true" aria-describedby="intent-error" @enderror>
                    @foreach (['Free trial', 'Walkthrough', 'General enquiry'] as $intent)
                        <option @selected(old('intent', 'Free trial') === $intent)>{{ $intent }}</option>
                    @endforeach
                </select>
                @error('intent')<p class="field-error" id="intent-error">{{ $message }}</p>@enderror
                <div class="fields">
                    @foreach ([
                        ['name', 'Full name', 'text', 'name', 150],
                        ['institute_name', 'Institute name', 'text', 'organization', 150],
                        ['email', 'Email address', 'email', 'email', 190],
                        ['phone', 'Phone or WhatsApp', 'tel', 'tel', 30],
                    ] as [$field, $label, $type, $autocomplete, $max])
                        <div>
                            <label for="{{ $field }}">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" maxlength="{{ $max }}" value="{{ old($field) }}" required
                                @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                            @error($field)<p class="field-error" id="{{ $field }}-error">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
                <label for="message">Message <span>(optional)</span></label>
                <textarea id="message" name="message" rows="4" maxlength="2000" @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>
                @error('message')<p class="field-error" id="message-error">{{ $message }}</p>@enderror
                <button class="button" type="submit">Send request</button>
            </form>
        </div>
    </section>
</main>
<footer>
    <div class="wrap footer-inner">
        <div><strong>Schoolhouse</strong><p>Institute management for Pakistan</p></div>
        <nav aria-label="Footer navigation"><a href="#features">Features</a><a href="https://taleemfinder.pk/">TaleemFinder</a><a href="#contact">Contact us</a><a href="{{ route('management.admin.login') }}">Sign in</a></nav>
    </div>
</footer>
</body>
</html>
