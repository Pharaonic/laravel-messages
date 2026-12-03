<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Messages\Tests\Fixtures;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Arr;
use Pharaonic\Laravel\Messages\Models\Message;

/**
 * The controller of the documented contact form (docs, Examples 1).
 */
class ContactController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required_without:email', 'nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,png,txt', 'max:5120'],
        ]);

        Message::send(
            Arr::except($data, 'attachment') + ['ip' => $request->ip()],
            $request->user(),
            $request->file('attachment')
        );

        return back()->with('status', 'Thank you, we will get back to you soon.');
    }
}
