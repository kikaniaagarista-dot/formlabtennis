@extends('layouts.app')

@section('title', 'Home')

@section('content')

<link rel="stylesheet" href="{{ asset('css/home.css') }}?v={{ md5_file(public_path('css/home.css')) }}">

{{-- ================= HERO ================= --}}
<section class="fh-hero" id="home">
    <div class="fh-hero-bg"></div>

    <div class="fh-hero-content">
        <p class="fh-label fh-fade">WELCOME TO FORMLAB TENNIS CLUB</p>

        <h1>
            <span class="fh-line"><span>FIND YOUR <em>FORM.</em></span></span>
            <span class="fh-line"><span>BUILD YOUR GAME.</span></span>
        </h1>

        <p class="fh-hero-desc fh-fade fh-fade-1">
            Improve your skills, discover your potential,
            and enjoy every moment on the court.
        </p>

        <div class="fh-buttons fh-fade fh-fade-2">
            <a href="{{ route('member.classes') }}" class="fh-btn">Explore Classes <span>→</span></a>
            <a href="#about" class="fh-btn-ghost">Discover More <span>↓</span></a>
        </div>
    </div>

    <div class="fh-scroll fh-fade fh-fade-3"><i></i> SCROLL</div>
</section>

{{-- ================= PITA BERJALAN ================= --}}
<div class="fh-band" aria-hidden="true">
    <div class="fh-band-track">
        @for ($i = 0; $i < 2; $i++)
            <span>FIND YOUR FORM</span><span>TRAIN</span><span>GROW</span><span>REPEAT</span>
            <span>FIND YOUR FORM</span><span>TRAIN</span><span>GROW</span><span>REPEAT</span>
        @endfor
    </div>
</div>

{{-- ================= ABOUT ================= --}}
<section class="fh-about" id="about">
    <div class="fh-about-top">
        <div>
            <span class="fh-kicker" data-fh>DISCOVER OUR STORY</span>
            <h2 data-fh>More Than a Game.<br>A Journey of <em>Growth.</em></h2>
        </div>

        <p class="fh-about-intro" data-fh="0.15">
            FORMLAB was built on a simple belief: everyone has the potential to grow,
            improve, and discover more within themselves. Inspired by the idea of shaping
            potential and continuous exploration, FORMLAB brings together movement,
            learning, and meaningful experiences in one space.
        </p>
    </div>

    <div class="fh-values">
        <div class="fh-value" data-fh>
            <b>01</b>
            <h3>Potential</h3>
            <p>Everyone has the potential to grow, improve, and discover more within themselves.</p>
        </div>
        <div class="fh-value" data-fh="0.12">
            <b>02</b>
            <h3>Discipline</h3>
            <p>Progress is not only about results, but the discipline you build and the challenges you embrace.</p>
        </div>
        <div class="fh-value" data-fh="0.24">
            <b>03</b>
            <h3>Community</h3>
            <p>Starting with tennis, we create opportunities to explore sports and become part of a growing community.</p>
        </div>
    </div>

    <div class="fh-statement">
        <p data-highlight="space,grow">We don't just create a place to play. We create a space to grow.</p>
        <small data-fh>"The journey of a thousand miles begins with a single step."</small>
    </div>
</section>

<link rel="stylesheet" href="{{ asset('css/coach.css') }}?v={{ md5_file(public_path('css/coach.css')) }}">

@php
    $yearsPlaying = now('Asia/Makassar')->year - 2014;
@endphp

<section class="hc" id="coaches">
    <div class="hc-heading" data-reveal>
        <span class="hc-kicker">Meet The Team</span>
        <h2>Learn From <em>The Best.</em></h2>
        <p>Meet the people who will guide your tennis journey.</p>
    </div>

    <div class="hc-grid">
        {{-- Kartu foto 3D --}}
        <div class="hc-stage" data-reveal>
            <div class="hc-card">
                <div class="hc-card-glow"></div>

                <div class="hc-photo">
                    <img src="{{ asset('images/coach-1.webp') }}" alt="Head Coach FORMLAB" loading="lazy" width="933" height="1400">
                </div>

                <div class="hc-name">
                    <small>OUR HEAD COACH</small>
                    <b>FORMLAB Tennis</b>
                </div>

                <div class="hc-badge hc-badge-1">
                    <i>🎾</i>
                    <div><b>Sejak 2014</b>di lapangan</div>
                </div>

                <div class="hc-badge hc-badge-2">
                    <i>🏆</i>
                    <div><b>Semifinalis</b>Junior U-12</div>
                </div>

                <div class="hc-ball"><span></span></div>
            </div>
        </div>

        {{-- Cerita & prestasi --}}
        <div class="hc-info">
            <h3 data-reveal>Every Journey<br><span>Starts Somewhere.</span></h3>

            <p class="hc-desc" data-reveal>
                Memulai perjalanan di dunia tenis sejak 2014, setiap pengalaman
                menjadi bagian dari proses untuk terus belajar, bertumbuh,
                dan mengembangkan kemampuan di lapangan.
            </p>

            <div class="hc-stats" data-reveal>
                <div class="hc-stat">
                    <b data-count="{{ $yearsPlaying }}" data-suffix="+">{{ $yearsPlaying }}+</b>
                    <small>Tahun di dunia tenis</small>
                </div>
                <div class="hc-stat">
                    <b data-count="2014">2014</b>
                    <small>Mulai bermain tenis</small>
                </div>
                <div class="hc-stat">
                    <b data-count="2017">2017</b>
                    <small>Semifinalis turnamen kota</small>
                </div>
            </div>

            <div class="hc-award" data-reveal>
                <div class="hc-trophy">🏆</div>
                <div>
                    <small>2017 · JUNIOR U-12</small>
                    <b>SEMIFINALIST</b>
                    <p>Wali Kota Samarinda Tennis Tournament</p>
                </div>
            </div>

            <ol class="hc-timeline">
                <li><b>2014</b>Mulai tenis</li>
                <li><b>2017</b>Semifinalis U-12</li>
                <li><b>Sekarang</b>Head Coach FORMLAB</li>
            </ol>

            <p class="hc-quote" data-reveal>A journey shaped by passion, strengthened by dedication, and driven by consistency.</p>
            <p class="hc-closing" data-reveal>The journey continues.</p>
        </div>
    </div>
</section>

<script src="{{ asset('js/coach.js') }}?v={{ md5_file(public_path('js/coach.js')) }}" defer></script>

{{-- ================= AJAKAN AKHIR ================= --}}
<section class="fh-cta">
    <div class="fh-cta-inner">
        <span class="fh-kicker" style="color: #d9ff43;" data-fh>FORM YOUR JOURNEY. MOVE BEYOND LIMITS.</span>
        <h2 data-fh>Ready to find<br>your <em>form?</em></h2>
        <p data-fh="0.1">Pilih jadwal latihan, booking, dan mulai perjalananmu bersama FORMLAB.</p>

        <div class="fh-buttons" data-fh="0.2">
            <a href="{{ route('member.classes') }}" class="fh-btn">Explore Classes <span>→</span></a>
            @guest
                <a href="{{ url('/register') }}" class="fh-btn-ghost">Join Now</a>
            @else
                <a href="{{ auth()->user()->role === 'admin' ? url('/admin') : url('/member') }}" class="fh-btn-ghost">
                    {{ auth()->user()->role === 'admin' ? 'Admin Panel' : 'My Dashboard' }}
                </a>
            @endguest
        </div>
    </div>
</section>

<script src="{{ asset('js/home.js') }}?v={{ md5_file(public_path('js/home.js')) }}" defer></script>

@endsection