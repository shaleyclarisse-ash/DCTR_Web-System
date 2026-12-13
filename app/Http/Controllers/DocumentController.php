<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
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
            if ($requirement) {
                $updated = $owner->documents()->whereKey($requirement->id)->whereIn('review_status',['missing','replacement'])
                    ->update($attributes + ['review_status'=>'submitted','reviewed_by'=>null,'reviewed_at'=>null,'review_note'=>null]);
                if (! $updated) {
                    Storage::delete($path);
                    return back()->with('error','This requirement already has a new submission.');
                }
                if ($requirement->path) Storage::delete($requirement->path);
            } else {
                $owner->documents()->create($attributes + ['title'=>$request->title]);
            }
        } catch (\Illuminate\Database\QueryException $error) {
            Storage::delete($path);
            throw $error;
        }

        return back()->with('success', 'Document uploaded.');
    }

    public function download(Document $document)
    {
        $this->authorizeType($document->documentable_type);

        abort_unless($document->path, 404);
        if (! Document::storageConfigured() || ! Storage::exists($document->path)) {
            return back()->with('error', 'This file is unavailable. Contact the registrar to restore it.');
        }

        return Storage::download($document->path, $document->original_name);
    }

    public function destroy(Document $document)
    {
        $this->authorizeType($document->documentable_type);

        if ($document->path && (! Document::storageConfigured() || ! Storage::exists($document->path) || ! Storage::delete($document->path))) {
            return back()->with('error', 'The file could not be removed. Its record has been kept.');
        }
        $document->delete();

        return back()->with('success', 'Document deleted.');
    }
}
