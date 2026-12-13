@extends('site.layout')
@section('title', $title.' | MatechGrid Softwares')
@section('content')
<section class="page-hero"><div class="container"><div class="breadcrumbs"><a href="{{ route('home') }}">Home</a> / {{ $title }}</div><span class="eyebrow">{{ $eyebrow }}</span><h1>{{ $title === 'About MatechGrid' ? 'Technology with business at its heart.' : $title }}</h1><p>{{ $intro }}</p></div></section>
<section class="page-content"><div class="container content-grid">@foreach($sections as $section)<article class="content-panel"><span class="eyebrow">MATECHGRID</span><h2>{{ $section['title'] }}</h2><p>{{ $section['body'] }}</p></article>@endforeach</div><div class="container" style="margin-top:36px"><a class="button" href="{{ route('contact') }}">Talk with our team <span>↗</span></a></div></section>
@endsection
