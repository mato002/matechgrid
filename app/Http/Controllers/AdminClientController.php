<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientFeedback;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminClientController extends Controller
{
    public function index(Request $request): View
    {
        $clients = Client::query()
            ->withCount('feedbackEntries')
            ->withCount(['feedbackEntries as pending_feedback_count' => fn ($query) => $query->where('approved', false)])
            ->when($request->filled('q'), fn ($query) => $query->where(function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim()->toString().'%';
                $query->where('name', 'like', $term)->orWhere('company', 'like', $term)->orWhere('system_name', 'like', $term);
            }))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->input('feedback') === 'pending', fn ($query) => $query->whereHas('feedbackEntries', fn ($feedback) => $feedback->where('approved', false)))
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.clients', compact('clients'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->clientRules());
        $client = Client::create($data);

        return redirect()->route('admin.clients.show', $client)->with('success', 'Client added. You can now record their feedback.');
    }

    public function show(Client $client): View
    {
        $client->load(['feedbackEntries' => fn ($query) => $query->latest('received_at')->latest('id')]);

        return view('admin.client-show', compact('client'));
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $client->update($request->validate($this->clientRules()));

        return back()->with('success', 'Client details updated.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        $client->delete();

        return redirect()->route('admin.clients')->with('success', 'Client and their feedback were deleted.');
    }

    public function storeFeedback(Request $request, Client $client): RedirectResponse
    {
        $client->feedbackEntries()->create($request->validate($this->feedbackRules()));

        return back()->with('success', 'Client feedback recorded. It is pending approval.');
    }

    public function updateFeedback(Request $request, ClientFeedback $feedback): RedirectResponse
    {
        $data = $request->validate($this->feedbackRules());
        $data['approved'] = $request->boolean('approved');
        $feedback->update($data);

        return back()->with('success', 'Feedback updated.');
    }

    public function destroyFeedback(ClientFeedback $feedback): RedirectResponse
    {
        $feedback->delete();

        return back()->with('success', 'Feedback deleted.');
    }

    /** @return array<string, array<int, mixed>> */
    private function clientRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:190'],
            'company' => ['nullable', 'string', 'max:190'],
            'contact_name' => ['nullable', 'string', 'max:190'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:60'],
            'system_name' => ['required', 'string', 'max:190'],
            'delivery_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['active', 'completed', 'paused'])],
            'notes' => ['nullable', 'string', 'max:10000'],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    private function feedbackRules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'feedback' => ['required', 'string', 'max:10000'],
            'received_at' => ['nullable', 'date'],
            'approved' => ['nullable', 'boolean'],
        ];
    }
}
