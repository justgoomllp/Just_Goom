<?php

namespace App\Services\Front;

use App\Mail\CompanyInquiryMail;
use App\Models\Inquiry;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class InquiryService
{
    public function listForUser(User $user): Collection
    {
        return $user->inquiries()
            ->latest()
            ->get();
    }

    public function statsForUser(User $user): array
    {
        $inquiries = $user->inquiries()->get(['status']);

        return [
            'total' => $inquiries->count(),
            'new' => $inquiries->where('status', Inquiry::STATUS_NEW)->count(),
            'replied' => $inquiries->where('status', Inquiry::STATUS_REPLIED)->count(),
        ];
    }

    public function belongsToUser(Inquiry $inquiry, User $user): bool
    {
        return (int) $inquiry->user_id === (int) $user->id;
    }

    public function createForProfile(User $user, array $data): Inquiry
    {
        $duplicate = Inquiry::query()
            ->where('user_id', $user->id)
            ->where('sender_email', $data['sender_email'])
            ->where('subject', $data['subject'])
            ->where('created_at', '>=', now()->subMinutes(2))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'email' => 'We already received a similar inquiry. Please wait a moment before sending again.',
            ]);
        }

        $inquiry = Inquiry::create([
            'user_id' => $user->id,
            'sender_name' => $data['sender_name'],
            'sender_company' => $data['sender_company'],
            'sender_email' => $data['sender_email'],
            'sender_phone' => $data['sender_phone'],
            'subject' => $data['subject'],
            'message' => $this->messageWithItemContext($data),
            'status' => Inquiry::STATUS_NEW,
        ]);

        $this->notifyCompany($user, $inquiry);
        $this->emailCompany($user, $inquiry);

        return $inquiry;
    }

    private function messageWithItemContext(array $data): string
    {
        $message = (string) ($data['message'] ?? '');
        $itemName = trim((string) ($data['item_name'] ?? ''));
        if ($itemName === '') {
            return $message;
        }

        $label = match ((string) ($data['item_type'] ?? '')) {
            'product' => 'Product',
            'service' => 'Service',
            default => 'Listing',
        };

        return 'Regarding: '.$label.' — '.$itemName."\n\n".$message;
    }

    private function notifyCompany(User $user, Inquiry $inquiry): void
    {
        try {
            UserNotification::create([
                'user_id' => $user->id,
                'title' => 'New inquiry from '.$inquiry->sender_name,
                'body' => $inquiry->subject.($inquiry->sender_company ? ' — '.$inquiry->sender_company : ''),
                'type' => 'inquiry',
            ]);
        } catch (Throwable $e) {
            Log::warning('Failed to create inquiry notification.', [
                'user_id' => $user->id,
                'inquiry_id' => $inquiry->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function emailCompany(User $user, Inquiry $inquiry): void
    {
        $user->loadMissing('companyProfile');
        $profile = $user->companyProfile;
        $recipients = collect([$profile?->email, $user->email])
            ->filter(fn ($email) => filter_var((string) $email, FILTER_VALIDATE_EMAIL))
            ->map(fn ($email) => strtolower(trim((string) $email)))
            ->unique()
            ->values();

        if ($recipients->isEmpty()) {
            Log::warning('Skipped company inquiry email because no valid recipient was found.', [
                'user_id' => $user->id,
                'inquiry_id' => $inquiry->id,
            ]);

            return;
        }

        // Copy JustGoom once per inquiry (on the first company email only).
        $ccEmail = strtolower(trim((string) config('mail.inquiry_cc')));
        $ccEmail = filter_var($ccEmail, FILTER_VALIDATE_EMAIL) && ! $recipients->contains($ccEmail)
            ? $ccEmail
            : null;

        foreach ($recipients as $index => $email) {
            try {
                $mailer = Mail::to($email);

                if ($index === 0 && $ccEmail) {
                    $mailer->cc($ccEmail);
                }

                $mailer->send(new CompanyInquiryMail($inquiry, $user, $profile));
            } catch (Throwable $e) {
                Log::error('Failed to send company inquiry email.', [
                    'user_id' => $user->id,
                    'inquiry_id' => $inquiry->id,
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    public function reply(Inquiry $inquiry, string $reply): Inquiry
    {
        $inquiry->update([
            'reply' => $reply,
            'status' => Inquiry::STATUS_REPLIED,
            'replied_at' => now(),
        ]);

        return $inquiry->fresh();
    }

    public function updateStatus(Inquiry $inquiry, string $status): Inquiry
    {
        $payload = ['status' => $status];

        if ($status === Inquiry::STATUS_NEW) {
            $payload['reply'] = null;
            $payload['replied_at'] = null;
        }

        $inquiry->update($payload);

        return $inquiry->fresh();
    }
}
