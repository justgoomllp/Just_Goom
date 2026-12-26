<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Http\Requests\Front\ContactMessageRequest;
use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ContactController extends Controller
{
    public function send(ContactMessageRequest $request): JsonResponse|RedirectResponse
    {
        // Hidden field that only bots fill in: answer normally but keep nothing.
        if (blank($request->input('website')) && ! $this->deliver($request->validated())) {
            $error = 'Your message could not be sent right now. Please try again, or email us at info@justgoom.com.';

            return $request->expectsJson()
                ? response()->json(['message' => $error], 503)
                : back()->withInput()->withErrors(['form' => $error]);
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'Message received'])
            : back()->with('contact_sent', true);
    }

    /**
     * Save the message and email it. One of the two is enough for us to have
     * received it, so only fail when both did not work.
     */
    private function deliver(array $contact): bool
    {
        $saved = null;
        $emailed = false;

        try {
            $saved = ContactMessage::create($contact);
        } catch (Throwable $e) {
            Log::error('Failed to save contact message.', ['error' => $e->getMessage()]);
        }

        try {
            Mail::to(config('mail.contact_to'))->send(new ContactMessageMail($contact));
            $emailed = true;
            $saved?->update(['emailed_at' => now()]);
        } catch (Throwable $e) {
            Log::error('Failed to send contact form email.', [
                'contact_message_id' => $saved?->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $saved !== null || $emailed;
    }
}
