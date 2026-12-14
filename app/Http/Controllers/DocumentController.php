<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Document management: scanned requirements attached to a student or trainee. */
class DocumentController extends Controller
{
    private function authorizeType(string $type): void
    {
        abort_unless(in_array($type, ['student', 'trainee'], true), 404);

        $role = auth()->user()->role;
        abort_if($role === 'shs_staff' && $type !== 'student', 403);
        abort_if($role === 'driving_staff' && $type !== 'trainee', 403);
    }

    public function store(Request $request, string $type, int $id)
    {
        $this->authorizeType($type);
        if (! Document::storageConfigured()) {
            return back()->with('error', 'Uploads are paused until private document storage is configured.');
        }

        $request->validate([
            'title' => 'required_without:requirement_id|nullable|string|max:150',
            'requirement_id' => 'nullable|integer',
            'file'  => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:'.config('filesystems.document_max_kib')],
        ]);

        $class = Relation::getMorphedModel($type);
        $owner = $class::findOrFail($id);
        $file  = $request->file('file');

        $requirement = $request->filled('requirement_id')
            ? $owner->documents()->whereIn('review_status',['missing','replacement'])->findOrFail($request->input('requirement_id'))
            : null;
        $path = $file->store('documents');
        if (! $path) {
            return back()->with('error', 'Unable to store the file. Please try again later.');
        }
        $attributes = [
            'path'          => $path,
            'original_name' => $file->getClientOriginalName(),
            'uploaded_by'   => auth()->id(),
        ];
        try {
            $saved = DB::transaction(function () use ($requirement, $owner, $attributes, $request) {
                if (! $requirement) {
                    $owner->documents()->create($attributes + ['title' => $request->title]);

                    return true;
                }

                $current = $owner->documents()->whereKey($requirement->id)
                    ->whereIn('review_status', ['missing', 'replacement'])->lockForUpdate()->first();
                if (! $current || $current->path !== $requirement->path) {
                    return false;
                }
                $old = $current->path;
                $current->update($attributes + ['review_status' => 'submitted', 'reviewed_by' => null, 'reviewed_at' => null, 'review_note' => null]);
                if ($old) {
                    DB::afterCommit(fn () => $this->removeFile($old));
                }

                return true;
            });
        } catch (\Throwable $error) {
            $this->removeFile($path);
            throw $error;
        }
        if (! $saved) {
            $this->removeFile($path);

            return back()->with('error', 'This requirement already has a new submission.');
        }

        return back()->with('success', 'Document uploaded.');
    }

    public function download(Document $document)
    {
        $this->authorizeType($document->documentable_type);

        abort_unless($document->path, 404);
        if (! $document->readable()) {
            return back()->with('error', 'This file is unavailable. Contact the registrar to restore it.');
        }

        return Storage::download($document->path, $document->original_name);
    }

    public function destroy(Document $document)
    {
        $this->authorizeType($document->documentable_type);

        if ($document->path && ! $document->readable()) {
            return back()->with('error', 'The file is unavailable. Its record has been kept.');
        }

        $removed = true;
        $deleted = DB::transaction(function () use ($document, &$removed) {
            $current = Document::lockForUpdate()->findOrFail($document->id);
            if ($current->path !== $document->path || ! $current->delete()) {
                return false;
            }
            if ($document->path) {
                DB::afterCommit(function () use ($document, &$removed) {
                    $removed = $this->removeFile($document->path);
                });
            }

            return true;
        });

        if (! $deleted) {
            return back()->with('error', 'The document changed. Reload before deleting.');
        }
        if (! $removed) {
            return back()->with('error', 'Record deleted. Contact the administrator to finish file cleanup.');
        }

        return back()->with('success', 'Document deleted.');
    }

    private function removeFile(string $path): bool
    {
        try {
            if (Storage::delete($path)) {
                return true;
            }
        } catch (\Throwable $error) {
            report($error);
        }
        logger()->error('Private document cleanup failed.', ['path' => $path]);

        return false;
    }
}
