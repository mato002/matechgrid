<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class InquiryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('website')) { return back()->with('success', 'Thank you. Your message has been received.'); }
        $data = $request->validate([
            'type'=>'required|in:general,quote,demo', 'name'=>'required|string|max:160', 'email'=>'required|email:rfc|max:190',
            'phone'=>'nullable|string|max:40', 'company'=>'nullable|string|max:190', 'category'=>'nullable|string|max:100',
            'subject'=>'nullable|string|max:190', 'product_or_service'=>'nullable|string|max:190', 'message'=>'required|string|max:5000',
            'budget'=>'nullable|string|max:100', 'timeline'=>'nullable|string|max:100', 'preferred_date'=>'nullable|date|after_or_equal:today',
            'contact_method'=>'nullable|string|max:60',
        ]);
        $inquiry = Inquiry::create($data);
        $adminEmail = \App\Models\Setting::get('inquiry_notification_email', \App\Models\Setting::get('email'));
        if (config('mail.default') !== 'log' && $adminEmail) {
            try {
                Mail::raw("A new {$inquiry->type} inquiry was submitted.\nName: {$inquiry->name}\nEmail: {$inquiry->email}\nCompany: {$inquiry->company}\nProduct or service: {$inquiry->product_or_service}\n\nMessage:\n{$inquiry->message}", fn ($message) => $message->to($adminEmail)->subject('New MatechGrid website inquiry'));
            }
            catch (Throwable $exception) { report($exception); }
        }
        if (config('mail.default') !== 'log') {
            try {
                Mail::raw("Thank you for contacting MatechGrid Softwares. We have received your inquiry and our team will get back to you.", fn ($message) => $message->to($inquiry->email)->subject('We received your inquiry'));
            }
            catch (Throwable $exception) { report($exception); }
        }
        return back()->with('success', 'Thank you. Your message has been received. Our team will get back to you.');
    }
}
