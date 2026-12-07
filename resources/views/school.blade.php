<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Meet DCTR College and Driving School in Digos City. Explore the school's programs, history and people, or sign in to your learner portal.">
    <title>DCTR College and Driving School</title>
    <link rel="icon" href="{{ asset('images/dctr-logo.jpg') }}">
    <link rel="stylesheet" href="{{ asset('css/school.css') }}">
</head>
<body class="school-site school-home" id="top">
    <a class="school-skip" href="#main">Skip to content</a>
    <header class="school-header">
        <div class="school-width masthead">
            <a class="school-brand" href="#top" aria-label="DCTR home">
                <img src="{{ asset('images/dctr-logo.jpg') }}" width="48" height="48" alt="">
                <span><strong>DCTR</strong><small>College &amp; Driving School</small></span>
            </a>
            <nav class="school-nav" aria-label="School navigation">
                <a href="#programs">Programs</a>
                <a href="#story">Our Story</a>
                <a href="#values">Values</a>
                <a href="#people">Our People</a>
            </nav>
            <a class="school-button login-link" href="{{ route('login') }}">Student Login <span aria-hidden="true">&rarr;</span></a>
        </div>
    </header>
    <main id="main">
        <section class="school-hero" aria-labelledby="school-name">
            <div class="school-width hero-layout">
                <div class="hero-copy">
                    <p class="school-kicker">Digos City &nbsp;/&nbsp; Established 2019</p>
                    <h1 id="school-name">DCTR College<br><em>&amp; Driving School</em></h1>
                    <p class="hero-intro">From the classroom to the driver's seat, learn with a school rooted in Davao del Sur.</p>
                    <a class="school-button" href="#programs">Explore Our Programs <span aria-hidden="true">&darr;</span></a>
                </div>
                <figure class="campus-photo">
                    <img src="{{ asset('images/dctr-campus.jpg') }}" alt="The DCTR campus entrance with the college and driving school sign above the gate." width="822" height="848" fetchpriority="high">
                    <figcaption>DCTR Campus <span>Digos City, Davao del Sur</span></figcaption>
                </figure>
            </div>
        </section>
        @include('partials.school-profile')
    </main>
    <footer class="school-footer">
        <div class="school-width footer-row">
            <div><strong>Student &amp; Trainee Portal</strong><p>Sign in to check your classes or training sessions.</p></div>
            <a class="school-button" href="{{ route('login') }}">Student Login <span aria-hidden="true">&rarr;</span></a>
        </div>
    </footer>
</body>
</html>
