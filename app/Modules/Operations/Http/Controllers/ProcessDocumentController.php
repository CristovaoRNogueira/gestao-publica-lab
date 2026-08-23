<?php

namespace App\Modules\Operations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Operations\Models\Process;
use App\Modules\Operations\Models\ProcessDocument;
use App\Modules\Tenancy\Context\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ProcessDocumentController extends Controller
{
    public function store(Request $request, Process $process)
    {
        Gate::authorize('update', $process);

        $request->validate([
            'file' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png,xls,xlsx|max:10240',
        ]);

        $tenantId = app(TenantContext::class)->getTenant()->id;
        $file = $request->file('file');

        $path = $file->store("tenants/{$tenantId}/processes/{$process->id}");

        $process->documents()->create([
            'tenant_id' => $tenantId,
            'user_id' => auth()->id(),
            'original_name' => $file->getClientOriginalName(),
            'file_path' => clone $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        $process->histories()->create([
            'tenant_id' => $tenantId,
            'user_id' => auth()->id(),
            'action_type' => 'document_added',
            'status' => $process->status,
            'observation' => 'Documento anexado: ' . $file->getClientOriginalName(),
            'origin_unit_id' => $process->current_unit_id,
            'destination_unit_id' => $process->current_unit_id,
        ]);

        return redirect()->back()->with('success', 'Documento salvo com sucesso.');
    }

    public function download(Process $process, ProcessDocument $document)
    {
        Gate::authorize('view', $process);

        $tenantId = app(TenantContext::class)->getTenant()->id;

        if ($document->tenant_id !== $tenantId || $document->process_id !== $process->id) {
            abort(403, 'Acesso negado ao documento.');
        }

        if (!Storage::exists($document->file_path)) {
            abort(404, 'Arquivo não encontrado.');
        }

        return Storage::download($document->file_path, $document->original_name);
    }
}
