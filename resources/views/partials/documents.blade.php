{{-- expects $owner (Student|Trainee) and $type ('student'|'trainee') --}}
<div class="panel mt-3">
    <div class="panel-head"><h2>Documents / requirements</h2></div>
    <div class="table-responsive"><table class="table">
        <tbody>
        @forelse ($owner->documents as $doc)
            <tr>
                <td><i class="bi bi-file-earmark"></i> @if ($doc->path)<a href="{{ route('documents.download', $doc->id) }}">{{ $doc->title }}</a>@else {{ $doc->title }} @endif
                    <div>{{ $doc->review_status === 'replacement' ? 'Needs replacement' : ucfirst($doc->review_status) }} {{ $doc->review_note }}</div>
                    <div class="small text-secondary">{{ $doc->original_name }} &middot; {{ $doc->created_at->format('M d, Y') }}</div></td>
                <td class="text-end">
                    <form method="POST" action="{{ route('documents.destroy', $doc->id) }}" onsubmit="return confirm('Delete this document?')">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" aria-label="Delete {{ $doc->title }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td class="empty">No documents uploaded yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if (! \App\Models\Document::storageConfigured())
        <p class="panel-pad border-top" role="status">Uploads are paused until private document storage is configured.</p>
    @else
    <form method="POST" enctype="multipart/form-data" action="{{ route('documents.store', [$type, $owner->id]) }}" class="panel-pad border-top row g-2">
        @csrf
        <div class="col-md-4"><label class="form-label w-100">Requirement<select name="requirement_id" class="form-select mt-1"><option value="">New document</option>
            @foreach ($owner->documents->whereIn('review_status',['missing','replacement']) as $requirement)
                <option value="{{ $requirement->id }}">{{ $requirement->title }}</option>
            @endforeach
        </select></label><input name="title" class="form-control" aria-label="New document title" placeholder="Title for a new document"></div>
        <div class="col-md-5">
            <input type="file" name="file" class="form-control" aria-label="Document file"
                   accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required
                   data-max-bytes="{{ config('filesystems.document_max_kib') * 1024 }}"
                   onchange="this.setCustomValidity(this.files[0]?.size > Number(this.dataset.maxBytes) ? 'Choose a smaller document.' : '')">
            <small class="text-secondary">Maximum file size {{ config('filesystems.document_max_kib') / 1024 }} MiB</small>
        </div>
        <div class="col-md-3"><button class="btn btn-ink w-100"><i class="bi bi-upload"></i> Upload</button></div>
        @if ($errors->has('file') || $errors->has('title'))
            <div class="text-danger small">{{ $errors->first('file') ?: $errors->first('title') }}</div>
        @endif
    </form>
    @endif
</div>
