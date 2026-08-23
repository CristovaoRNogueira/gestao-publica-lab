<?php

namespace App\Modules\Operations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Operations\Models\Action;
use App\Modules\Operations\Models\ActionAttachment;
use App\Modules\Tenancy\Context\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ActionAttachmentController extends Controller
{
    public function store(Request $request, Action $action)
    {
        Gate::authorize('update', $action); // Only people who can update action can attach

        $request->validate([
            'file' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png,xls,xlsx|max:10240',
            'description' => 'nullable|string|max:255',
        ]);

        $tenantId = app(TenantContext::class)->getTenant()->id;
        $file = $request->file('file');

        $path = $file->store("tenants/{$tenantId}/actions/{$action->id}");

        $action->attachments()->create([
            'tenant_id' => $tenantId,
            'user_id' => auth()->id(),
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        \App\Modules\Operations\Models\ActionHistory::create([
            'tenant_id' => $tenantId,
            'action_id' => $action->id,
            'user_id' => auth()->id(),
            'action_type' => 'attachment_added',
            'description' => 'Arquivo anexado: ' . $file->getClientOriginalName(),
        ]);

        return redirect()->back()->with('success', 'Anexo salvo com sucesso.');
    }

    public function download(Action $action, ActionAttachment $attachment)
    {
        Gate::authorize('view', $action);

        if ($attachment->action_id !== $action->id || $attachment->tenant_id !== app(TenantContext::class)->getTenant()->id) {
            abort(404);
        }

        if (!Storage::exists($attachment->file_path)) {
            abort(404, 'Arquivo não encontrado.');
        }

        return Storage::download($attachment->file_path, $attachment->original_name);
    }

    public function view(Action $action, ActionAttachment $attachment)
    {
        Gate::authorize('view', $action);

        if ($attachment->action_id !== $action->id || $attachment->tenant_id !== app(TenantContext::class)->getTenant()->id) {
            abort(404);
        }

        if (!Storage::exists($attachment->file_path)) {
            abort(404, 'Arquivo não encontrado.');
        }

        // Storage::response sets Content-Disposition to inline by default
        return Storage::response($attachment->file_path, $attachment->original_name);
    }
}
