@extends('admin.layout')

@section('content')
    <div class="admin-heading">
        <div><span class="eyebrow">ACCESS CONTROL</span><h1>{{ $user->name }}</h1></div>
        <div class="admin-detail-actions"><span class="admin-status-pill is-live">{{ str($user->role)->replace('_',' ')->title() }}</span><a class="text-link" href="{{ route('admin.users') }}">← Back to administrators</a></div>
    </div>
    <div class="admin-detail-grid">
        <section class="admin-box admin-detail-main">
            <h2>Account details</h2>
            <dl class="admin-detail-list">
                <div><dt>Name</dt><dd>{{ $user->name }}</dd></div>
                <div><dt>Email</dt><dd><a href="mailto:{{ $user->email }}">{{ $user->email }}</a></dd></div>
                <div><dt>Role</dt><dd>{{ str($user->role)->replace('_',' ')->title() }}</dd></div>
                <div><dt>Account created</dt><dd>{{ $user->created_at?->format('d M Y, H:i') ?: 'Unknown' }}</dd></div>
                <div><dt>Email verified</dt><dd>{{ $user->email_verified_at?->format('d M Y') ?: 'Not verified' }}</dd></div>
            </dl>
        </section>
        <aside class="admin-detail-side">
            <section class="admin-box"><h2>Change access role</h2>
                @if (in_array($user->role, ['super_admin','content_manager','sales_manager'], true))
                    <form method="post" action="{{ route('admin.users.update', $user) }}" class="admin-form">
                        @csrf @method('PUT')
                        <label>Administrator role<select name="role">@foreach (['super_admin'=>'Super Admin','content_manager'=>'Content Manager','sales_manager'=>'Sales Manager'] as $value=>$label)<option value="{{ $value }}" @selected($user->role === $value)>{{ $label }}</option>@endforeach</select></label>
                        <button class="button button-small">Save role</button>
                    </form>
                @else
                    <p>This account is not an administrator and its role cannot be changed here.</p>
                @endif
            </section>
        </aside>
    </div>
    <section class="admin-box" style="margin-top:18px"><div class="admin-heading"><h2>Account activity</h2></div>
        @if ($activity->isNotEmpty())
            <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Action</th><th>When</th></tr></thead><tbody>
                @foreach ($activity as $entry)<tr><td>{{ str($entry->action)->replace(['.','_'],[' / ',' '])->title() }}</td><td>{{ $entry->created_at->format('d M Y, H:i') }}</td></tr>@endforeach
            </tbody></table></div><div class="pagination">{{ $activity->links() }}</div>
        @else
            <p>No activity has been recorded for this account yet.</p>
        @endif
    </section>
@endsection
