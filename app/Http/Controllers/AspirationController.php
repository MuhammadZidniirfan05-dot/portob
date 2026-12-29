<?php

namespace App\Http\Controllers;

use App\Models\Aspiration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AspirationController extends Controller
{
    /** @var array<int, string> */
    public const CATEGORIES = [
        'UMKM',
        'Pariwisata',
        'Ekonomi Kreatif',
        'Perindustrian',
        'Startup',
        'Teknologi',
        'Investasi',
        'Pendidikan',
        'Desa Wisata',
        'Pertanian',
        'Seni dan Budaya',
        'Lainnya',
    ];

    public function create(): Response
    {
        $answeredAspirations = Aspiration::query()
            ->answered()
            ->limit(50)
            ->get()
            ->map(fn (Aspiration $item): array => [
                'id' => $item->id,
                'sender_name' => $item->sender_name,
                'category' => $item->category,
                'subject' => $item->subject,
                'message' => $item->message,
                'response' => $item->admin_notes,
                'responded_at' => $item->updated_at?->translatedFormat('d F Y'),
            ]);

        return Inertia::render('Aspirations', [
            'categories' => self::CATEGORIES,
            'answeredAspirations' => $answeredAspirations,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sender_name' => ['required', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'in:'.implode(',', self::CATEGORIES)],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ], [
            'sender_name.required' => 'Nama lengkap wajib diisi.',
            'contact.required' => 'Nomor WhatsApp / email kontak wajib diisi.',
            'category.required' => 'Pilih kategori aspirasi.',
            'subject.required' => 'Subjek aspirasi wajib diisi.',
            'message.required' => 'Isi pesan aspirasi wajib diisi.',
            'message.min' => 'Pesan minimal terdiri dari 10 karakter.',
            'attachment.mimes' => 'Lampiran harus berupa gambar (JPG, PNG, WebP) atau PDF.',
            'attachment.max' => 'Ukuran lampiran maksimal 2 MB.',
        ]);

        $attachmentPath = null;

        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('aspirations', 'public');
        }

        Aspiration::query()->create([
            'sender_name' => $validated['sender_name'],
            'contact' => $validated['contact'],
            'category' => $validated['category'],
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'attachment_path' => $attachmentPath,
            'status' => Aspiration::STATUS_NEW,
        ]);

        return redirect()
            ->route('aspirations.create')
            ->with('success', 'Terima kasih! Aspirasi Anda telah kami terima dan akan segera ditindaklanjuti.');
    }
}
