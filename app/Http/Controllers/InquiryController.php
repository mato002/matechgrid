<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Throwable;

class InquiryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('website')) {
            return back()->with('success', 'Thank you. Your message has been received.');
        }
        $turnstileEnabled = filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'));
        $rules = [
            'type' => 'required|in:general,quote,demo', 'name' => 'required|string|max:160', 'email' => 'required|email:rfc|max:190',
            'phone' => 'nullable|string|max:40', 'company' => 'nullable|string|max:190', 'category' => 'nullable|string|max:100',
            'subject' => 'nullable|string|max:190', 'product_or_service' => 'nullable|string|max:190', 'message' => 'required|string|max:5000',
            'budget' => 'nullable|string|max:100', 'timeline' => 'nullable|string|max:100', 'preferred_date' => 'nullable|date|after_or_equal:today',
            'contact_method' => 'nullable|string|max:60',
        ];
        if ($turnstileEnabled) {
            $rules['cf-turnstile-response'] = 'required|string|max:2048';
        }

        $data = $request->validate($rules);

        if ($turnstileEnabled) {
            try {
                $verification = Http::asForm()
                    ->connectTimeout(3)
                    ->timeout(5)
                    ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                        'secret' => config('services.turnstile.secret_key'),
                        'response' => $data['cf-turnstile-response'],
                        'remoteip' => $request->ip(),
                    ]);
            } catch (ConnectionException) {
                return back()->withErrors([
                    'cf-turnstile-response' => 'We could not verify the security check. Please try again.',
                ])->withInput();
            }

            if (! $verification->successful() || ! $verification->json('success')) {
                return back()->withErrors([
                    'cf-turnstile-response' => 'Please complete the Cloudflare security check and try again.',
                ])->withInput();
            }
        }

        unset($data['cf-turnstile-response']);
        $inquiry = Inquiry::create($data);
        $adminEmail = Setting::get('inquiry_notification_email', Setting::get('email'));
        if (config('mail.default') !== 'log' && $adminEmail) {
            try {
                Mail::raw("A new {$inquiry->type} inquiry was submitted.\nName: {$inquiry->name}\nEmail: {$inquiry->email}\nCompany: {$inquiry->company}\nProduct or service: {$inquiry->product_or_service}\n\nMessage:\n{$inquiry->message}", fn ($message) => $message->to($adminEmail)->subject('New MatechGrid website inquiry'));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
        if (config('mail.default') !== 'log') {
            try {
                Mail::raw('Thank you for contacting MatechGrid Softwares. We have received your inquiry and our team will get back to you.', fn ($message) => $message->to($inquiry->email)->subject('We received your inquiry'));
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return back()->with('success', 'Thank you. Your message has been received. Our team will get back to you.');
    }
}
