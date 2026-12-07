<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\ServiceCase;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function store(Request $request, ServiceCase $serviceCase): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('documents.upload'), 403);
        abort_unless($request->user()->hasPermission('cases.view_all') || $serviceCase->involves($request->user()), 403);

        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx'],
            'category' => ['required', 'string', 'max:40'],
            'classification' => ['required', Rule::in(['internal', 'confidential', 'restricted_hr', 'financial'])],
        ]);

        if ($data['classification'] === 'confidential' && ! $request->user()->hasPermission('cases.view_workpapers')) {
            abort(403, 'You cannot upload tax workpapers.');
        }

        $file = $request->file('file');
        $extension = strtolower($file->getClientOriginalExtension());
        if (in_array($extension, ['php', 'phtml', 'phar', 'svg', 'html', 'htm', 'js', 'exe', 'sh'], true)) {
            abort(422, 'This file type is not allowed.');
        }

        $path = $file->store('documents/'.now()->format('Y/m'), 'local');
        $version = $serviceCase->documents()->where('category', $data['category'])->count() + 1;
        $name = basename(str_replace(["\0", '/', '\\'], '', $file->getClientOriginalName()));

        Document::query()->create([
            'documentable_type' => ServiceCase::class,
            'documentable_id' => $serviceCase->id,
            'category' => $data['category'],
            'classification' => $data['classification'],
            'disk' => 'local',
            'path' => $path,
            'original_name' => substr($name, 0, 180),
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
            'checksum' => hash_file('sha256', $file->getRealPath()),
            'version' => $version,
            'uploaded_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Document stored outside the public web root.');
    }

    public function download(Request $request, Document $document): StreamedResponse
    {
        $user = $request->user();
        $allowed = $user->hasPermission('documents.download') && match ($document->classification) {
            'confidential' => $user->hasPermission('cases.view_workpapers'),
            'restricted_hr' => $user->hasPermission('hr.confidential'),
            'financial' => $user->hasPermission('billing.view') || $user->hasPermission('finance.view'),
            default => true,
        };

        if (! $allowed) {
            AuditLogger::record('document.download_denied', $document, 'Unauthorized document download attempt.');
            abort(403, 'You cannot download this document.');
        }

        if (! Storage::disk($document->disk)->exists($document->path) || str_contains($document->path, '..')) {
            abort(404);
        }

        AuditLogger::record('document.download', $document, 'Document downloaded.');

        return Storage::disk($document->disk)->download($document->path, $document->original_name);
    }
}
