@extends('admin.layout')

@section('content')
    <div class="admin-heading">
        <div><span class="eyebrow">SALES WORKSPACE · {{ $isDemo ? 'DEMO REQUEST' : 'CUSTOMER INQUIRY' }}</span><h1>{{ $inquiry->name }}</h1></div>
        <div class="admin-detail-actions">
            <span class="admin-status-pill {{ $inquiry->status === 'New' ? 'is-draft' : 'is-live' }}">{{ $inquiry->status }}</span>
            <a class="text-link" href="{{ route($isDemo ? 'admin.demos' : 'admin.inquiries') }}">← Back to {{ $isDemo ? 'demos' : 'inquiries' }}</a>
        </div>
    </div>

    <div class="admin-detail-grid">
        <section class="admin-box admin-detail-main">
            <div class="dashboard-panel-head"><h2>{{ $isDemo ? 'Demo request' : 'Inquiry message' }}</h2><span class="admin-status-pill">{{ ucfirst($inquiry->type) }}</span></div>
            <div class="admin-detail-copy">{{ $inquiry->message }}</div>
            @if ($inquiry->internal_notes)
                <div class="admin-private-notes"><strong>Private notes</strong><p>{{ $inquiry->internal_notes }}</p></div>
            @endif
            <div class="admin-detail-meta" style="margin-top:20px">
                <span class="admin-status-pill">Received {{ $inquiry->created_at->format('d M Y, H:i') }}</span>
                @if ($inquiry->follow_up_at)<span class="admin-status-pill">Follow up {{ $inquiry->follow_up_at->format('d M Y') }}</span>@endif
                @if ($isDemo)<span class="admin-status-pill">Demo {{ ucfirst($inquiry->demo_status ?: 'pending') }}</span>@endif
            </div>
            <section class="inquiry-reply-panel" aria-labelledby="inquiry-reply-heading">
                <div class="inquiry-reply-heading"><div><span class="eyebrow">CUSTOMER COMMUNICATION</span><h2 id="inquiry-reply-heading">Reply to {{ $inquiry->name }}</h2></div><a class="button button-small button-outline" href="mailto:{{ $inquiry->email }}?subject={{ rawurlencode('Re: '.($inquiry->subject ?: 'Your inquiry')) }}&amp;body={{ rawurlencode('Hello '.$inquiry->name.",\n\n\n\n--- Original inquiry ---\n".$inquiry->message) }}"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Open in email app</a></div>
                @if (config('mail.default') === 'log')
                    <div class="inquiry-mail-config-notice" role="status"><strong>In-app email delivery is not configured.</strong><span>This environment is using the log mailer. Configure SMTP in the app’s environment settings to send replies here; you can still draft and send from your email app.</span></div>
                @endif
                @if ($replies->isNotEmpty())
                    <div class="inquiry-reply-history"><h3>Sent replies</h3>
                        @foreach ($replies as $reply)
                            <article class="inquiry-reply-item"><div><strong>{{ $reply->user?->name ?? 'MatechGrid team' }}</strong><time>{{ $reply->created_at->format('d M Y, H:i') }}</time></div><b>{{ data_get($reply->details, 'subject') }}</b><p>{{ data_get($reply->details, 'body') }}</p><small>Sent to {{ data_get($reply->details, 'recipient') }}</small></article>
                        @endforeach
                    </div>
                @endif
                <form method="post" action="{{ route('admin.inquiries.reply', $inquiry) }}" class="admin-form inquiry-reply-form">
                    @csrf
                    <label class="full">Email subject<input type="text" name="reply_subject" maxlength="190" value="{{ old('reply_subject', 'Re: '.($inquiry->subject ?: 'Your inquiry to MatechGrid')) }}" required></label>
                    <label class="full">Message<textarea name="reply_body" rows="7" maxlength="10000" placeholder="Write a clear, helpful reply…" required>{{ old('reply_body') }}</textarea></label>
                    @error('reply')<div class="inquiry-reply-error full" role="alert">{{ $message }}</div>@enderror
                    <button class="button button-small" type="submit"><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Send reply</button>
                </form>
            </section>
        </section>

        <aside class="admin-detail-side">
            <section class="admin-box"><h2>Contact details</h2><dl class="admin-detail-list">
                <div><dt>Name</dt><dd>{{ $inquiry->name }}</dd></div>
                <div><dt>Email</dt><dd><a href="mailto:{{ $inquiry->email }}">{{ $inquiry->email }}</a></dd></div>
                @if ($inquiry->phone)<div><dt>Phone</dt><dd><a href="tel:{{ $inquiry->phone }}">{{ $inquiry->phone }}</a></dd></div>@endif
                @if ($inquiry->company)<div><dt>Company</dt><dd>{{ $inquiry->company }}</dd></div>@endif
                <div><dt>Request</dt><dd>{{ $inquiry->subject ?: $inquiry->product_or_service ?: 'General inquiry' }}</dd></div>
                @if ($inquiry->category)<div><dt>Category</dt><dd>{{ $inquiry->category }}</dd></div>@endif
                @if ($inquiry->budget)<div><dt>Budget</dt><dd>{{ $inquiry->budget }}</dd></div>@endif
                @if ($inquiry->timeline)<div><dt>Timeline</dt><dd>{{ $inquiry->timeline }}</dd></div>@endif
                @if ($inquiry->preferred_date)<div><dt>Preferred date</dt><dd>{{ $inquiry->preferred_date->format('d M Y') }}</dd></div>@endif
                @if ($inquiry->rescheduled_at)<div><dt>Rescheduled to</dt><dd>{{ $inquiry->rescheduled_at->format('d M Y, H:i') }}</dd></div>@endif
                @if ($inquiry->contact_method)<div><dt>Contact preference</dt><dd>{{ $inquiry->contact_method }}</dd></div>@endif
            </dl></section>

            <section class="admin-box">
                <h2>Update {{ $isDemo ? 'demo' : 'inquiry' }}</h2>
                @if ($isDemo)
                    <form method="post" action="{{ route('admin.demos.update', $inquiry) }}" class="admin-form">
                        @csrf @method('PATCH')
                        <label>Status<select name="demo_status">@foreach (['pending','confirmed','rescheduled','completed','cancelled'] as $state)<option value="{{ $state }}" @selected(($inquiry->demo_status ?: 'pending') === $state)>{{ ucfirst($state) }}</option>@endforeach</select></label>
                        <label>Rescheduled date<input name="rescheduled_at" type="datetime-local" value="{{ $inquiry->rescheduled_at?->format('Y-m-d\TH:i') }}"></label>
                        <label class="full">Private notes<textarea name="internal_notes">{{ $inquiry->internal_notes }}</textarea></label>
                        <button class="button button-small">Save demo updates</button>
                    </form>
                @else
                    <form method="post" action="{{ route('admin.inquiries.update', $inquiry) }}" class="admin-form">
                        @csrf @method('PATCH')
                        <label>Status<select name="status">@foreach (['New','Contacted','In Progress','Converted','Closed'] as $status)<option @selected($inquiry->status === $status)>{{ $status }}</option>@endforeach</select></label>
                        <label>Follow up date<input type="date" name="follow_up_at" value="{{ $inquiry->follow_up_at?->format('Y-m-d') }}"></label>
                        <label class="full">Private notes<textarea name="internal_notes">{{ $inquiry->internal_notes }}</textarea></label>
                        <button class="button button-small">Save inquiry updates</button>
                    </form>
                @endif
            </section>
        </aside>
    </div>
@endsection
