@extends('admin.layout')
@section('content')
<div class="admin-heading"><div><span class="eyebrow">ADMIN SEARCH</span><h1>Search results</h1><p>Matches for “{{ $term }}”</p></div></div>
<form method="get" action="{{ route('admin.search') }}" class="admin-toolbar"><input type="search" name="q" value="{{ $term }}" placeholder="Search admin records" aria-label="Search admin records"><button class="button button-small">Search</button></form>
<div class="admin-search-results">
    @forelse($results as $result)
    <a class="admin-search-result" href="{{ $result['url'] }}"><small>{{ $result['type'] }}</small><strong>{{ $result['title'] }}</strong><span>{{ \Illuminate\Support\Str::limit((string)$result['subtitle'],180) }}</span></a>
    @empty
    <div class="admin-box">{{ $term==='' ? 'Enter a search term to find admin records.' : 'No matching records found.' }}</div>
    @endforelse
</div>
@endsection
