@extends('site.layout')

@section('title', 'Privacy Policy | '.$companyName)
@section('description', 'Learn what information MatechGrid collects through this website, how it is used and shared, and how to exercise your data protection rights.')

@section('content')
<section class="privacy-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="{{ route('home') }}">Home</a> / Privacy Policy</div>
        <span class="eyebrow">PRIVACY AND DATA PROTECTION</span>
        <h1>Privacy Policy</h1>
        <p>This notice explains how {{ $companyName }} handles personal information when you browse this website or contact us about our products, services, or projects.</p>
        <div class="privacy-meta"><span>Last updated: 14 December 2026</span><span>Website privacy notice</span></div>
    </div>
</section>

<main class="privacy-content">
    <div class="container">
        <div class="privacy-summary">
            <span class="privacy-summary-icon" aria-hidden="true"><i class="fa-solid fa-shield-halved"></i></span>
            <div><strong>In brief</strong><p>We use the details you choose to share to answer your inquiry, arrange a demonstration, prepare a proposal, and keep our website secure. We do not sell inquiry information.</p></div>
        </div>

        <div class="privacy-layout">
            <details class="privacy-contents" open>
                <summary>On this page</summary>
                <nav aria-label="Privacy policy sections">
                    <a href="#who-we-are">Who we are</a>
                    <a href="#information-we-collect">Information we collect</a>
                    <a href="#how-we-use-information">How we use it</a>
                    <a href="#sharing">Who may receive it</a>
                    <a href="#cookies">Cookies and third-party services</a>
                    <a href="#retention">How long we keep it</a>
                    <a href="#your-rights">Your rights</a>
                    <a href="#security-transfers">Security and transfers</a>
                    <a href="#children-changes-contact">Children, updates and contact</a>
                </nav>
            </details>

            <article class="privacy-article">
                <section id="who-we-are" class="privacy-section">
                    <span class="privacy-section-number">01</span><div><h2>Who we are and what this notice covers</h2>
                    <p>{{ $companyName }} is responsible for the personal information described in this notice when it is collected through this public website. This notice covers browsing the website and messages submitted through our contact, quotation, or demonstration inquiry forms.</p>
                    <p>If you become a customer and use one of our software products, additional privacy terms may apply to the product and the information processed for that customer. Those terms should be agreed separately.</p></div>
                </section>

                <section id="information-we-collect" class="privacy-section">
                    <span class="privacy-section-number">02</span><div><h2>Information we collect</h2>
                    <p>When you submit an inquiry, we collect the information you provide. Depending on the type of request, this may include:</p>
                    <ul><li>Your name and email address, plus a phone number or company name if you choose to provide them.</li><li>The inquiry type, subject, category, product or service of interest, and the message you send.</li><li>For a quotation or demonstration request, optional budget and timeline details, a preferred demonstration date, and your preferred contact method.</li></ul>
                    <p>Your name, email address, and message are required for the inquiry form to work. Other fields are optional. Please avoid sending sensitive personal information unless it is necessary for your request.</p></div>
                </section>

                <section id="how-we-use-information" class="privacy-section">
                    <span class="privacy-section-number">03</span><div><h2>How and why we use it</h2>
                    <p>We use inquiry information to respond to you, discuss your requirements, schedule demonstrations, prepare proposals, follow up on your request, and maintain the related business record. We may also use information to protect the website, prevent spam or misuse, and meet legal obligations.</p>
                    <p>We process information where it is needed to take steps at your request before a possible agreement, to pursue legitimate business and security purposes, to meet a legal obligation, or where you have given consent. We do not use inquiry information to send unrelated promotional messages.</p></div>
                </section>

                <section id="sharing" class="privacy-section">
                    <span class="privacy-section-number">04</span><div><h2>Who may receive information</h2>
                    <p>Access is limited to team members who need the information to handle your request. We may also share the minimum information needed with service providers that help us operate the website, host its data, deliver email, or protect forms from automated abuse. These providers may process information only for the services they provide to us.</p>
                    <p>We may disclose information where required by law or a valid legal process, or when necessary to protect the rights, security, and operation of {{ $companyName }} and the people who use our services. We do not sell personal information.</p></div>
                </section>

                <section id="cookies" class="privacy-section">
                    <span class="privacy-section-number">05</span><div><h2>Cookies and third-party services</h2>
                    <p>The website uses a necessary session cookie to support basic site functions and protect form submissions. If you choose cookie preferences, we store that choice in a first-party cookie for up to six months. Essential cookies remain active; analytics and marketing options are off unless you enable them. No analytics or marketing scripts are currently configured on this website. Your browser also sends standard connection information when it requests a page.</p>
                    <p>When the contact form's anti-spam check is enabled, the form loads Cloudflare Turnstile. Cloudflare may process technical information, including your IP address and browser signals, to assess whether a submission is automated. The site also loads a navigation script from the jsDelivr content delivery network. These providers receive standard connection information when your browser requests their resources.</p>
                    <p>Links to our social profiles or other external websites take you to services with their own privacy notices. This website does not control how those services handle information after you leave our site.</p></div>
                </section>

                <section id="retention" class="privacy-section">
                    <span class="privacy-section-number">06</span><div><h2>How long we keep information</h2>
                    <p>We keep inquiry records for as long as needed to respond to you, manage a related business relationship, and maintain appropriate business records. We may keep information longer where the law requires it or where it is reasonably needed to establish, exercise, or defend a legal claim. When it is no longer needed, we delete it or remove details that identify you, subject to routine backup cycles.</p></div>
                </section>

                <section id="your-rights" class="privacy-section">
                    <span class="privacy-section-number">07</span><div><h2>Your data protection rights</h2>
                    <p>Subject to applicable law, you may ask us to explain how your information is used, provide access to it, correct information that is inaccurate or misleading, delete information that is false or misleading, or consider an objection to processing. Where processing is based on consent, you may withdraw that consent.</p>
                    <p>To make a request, use our <a href="{{ route('contact') }}">contact form</a> and identify it as a privacy request. We may ask for information needed to confirm your identity and locate the relevant record. You may also raise a complaint with the <a href="https://www.odpc.go.ke/" target="_blank" rel="noopener noreferrer">Office of the Data Protection Commissioner of Kenya</a>.</p></div>
                </section>

                <section id="security-transfers" class="privacy-section">
                    <span class="privacy-section-number">08</span><div><h2>Security and processing outside Kenya</h2>
                    <p>We use reasonable administrative and technical measures to protect information against unauthorised access, loss, or misuse. No website or method of transmission can be guaranteed completely secure. If a personal data breach affects your information, we will take the steps required by applicable law.</p>
                    <p>Some website or email service providers may process information outside Kenya. Where personal information is transferred across borders, we will use the safeguards required by applicable data protection law.</p></div>
                </section>

                <section id="children-changes-contact" class="privacy-section">
                    <span class="privacy-section-number">09</span><div><h2>Children, policy updates and contact</h2>
                    <p>This business website is intended for people seeking business software or professional services and is not directed at children. If you believe a child has sent us personal information, contact us so we can review the request.</p>
                    <p>We may update this notice when our website or information practices change. The date at the top indicates when this version was last updated.</p>
                    <div class="privacy-contact"><strong>Questions or privacy requests?</strong><p>Contact {{ $companyName }} through our <a href="{{ route('contact') }}">contact page</a>@if($privacyEmail) or email <a href="mailto:{{ $privacyEmail }}">{{ $privacyEmail }}</a>@endif @if($privacyPhone). You can also call <a href="tel:{{ preg_replace('/[^0-9+]/', '', $privacyPhone) }}">{{ $privacyPhone }}</a>@endif.</p></div></div>
                </section>
            </article>
        </div>
    </div>
</main>
@endsection
