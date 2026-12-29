<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Services\ActivityLogger;
use App\Support\Words;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContactMessageController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:5', 'max:3000'],
        ]);

        $msg = ContactMessage::create([
            ...$data,
            'status' => ContactMessage::STATUS_NEW,
            'ip_address' => $request->ip(),
        ]);

        ActivityLogger::log(
            category: 'site',
            action: 'contact.submitted',
            description: "New contact message from {$msg->name}: {$msg->subject}",
            actor: $request->user(),
            target: $msg,
            request: $request,
        );

        return back()->with('contact_success', app()->getLocale() === 'ar'
            ? 'تم إرسال رسالتك بنجاح! سيتواصل معك فريقنا خلال 24 ساعة.'
            : 'Your message has been sent! Our team will get back to you within 24 hours.');
    }

    public function index(Request $request): Response
    {
        $status = (string) $request->string('status', 'all');
        $search = trim((string) $request->string('search', ''));

        $query = ContactMessage::query()->latest();

        if (in_array($status, [ContactMessage::STATUS_NEW, ContactMessage::STATUS_READ, ContactMessage::STATUS_REPLIED], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', Words::like($search))
                    ->orWhere('email', 'like', Words::like($search))
                    ->orWhere('phone', 'like', Words::like($search))
                    ->orWhere('subject', 'like', Words::like($search))
                    ->orWhere('message', 'like', Words::like($search));
            });
        }

        $messages = $query->paginate(20)->withQueryString();

        $counts = [
            'all' => ContactMessage::count(),
            'new' => ContactMessage::where('status', ContactMessage::STATUS_NEW)->count(),
            'read' => ContactMessage::where('status', ContactMessage::STATUS_READ)->count(),
            'replied' => ContactMessage::where('status', ContactMessage::STATUS_REPLIED)->count(),
        ];

        return Inertia::render('Site/ContactMessages', [
            'messages' => $messages,
            'counts' => $counts,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    public function updateStatus(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:new,read,replied'],
        ]);

        $contactMessage->update([
            'status' => $data['status'],
            'read_at' => $data['status'] === ContactMessage::STATUS_NEW
                ? null
                : ($contactMessage->read_at ?? now()),
        ]);

        ActivityLogger::log(
            category: 'site',
            action: 'contact.status_updated',
            description: "Updated contact message #{$contactMessage->id} status to {$data['status']}",
            actor: $request->user(),
            target: $contactMessage,
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم تحديث حالة الرسالة.'
            : 'Message status updated.');
    }

    public function destroy(Request $request, ContactMessage $contactMessage): RedirectResponse
    {
        $id = $contactMessage->id;
        $contactMessage->delete();

        ActivityLogger::log(
            category: 'site',
            action: 'contact.deleted',
            description: "Deleted contact message #{$id}",
            actor: $request->user(),
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم حذف الرسالة بنجاح.'
            : 'Message deleted.');
    }
}
