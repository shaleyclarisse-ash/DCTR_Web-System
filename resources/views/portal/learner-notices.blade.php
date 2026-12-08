@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
<div class="page-head"><h1>Notifications</h1></div>
@if ($canSend)
    <section class="panel panel-pad mb-4">
        <h2 class="h5">Send a notification</h2>
        @if ($recipients->isEmpty())
            <p class="mb-0">No recipients are available to message.</p>
        @else
            <form method="POST" action="{{ route('notices.store') }}">
                @csrf
                <label class="form-label" for="recipient">Recipient</label>
                <select class="form-select mb-2" id="recipient" name="recipient_id" required>
                    <option value="">Choose a recipient</option>
                    @foreach ($recipients as $recipient)
                        <option value="{{ $recipient->id }}" @selected(old('recipient_id') == $recipient->id)>{{ $recipient->name }} ({{ $recipient->role_label }}, {{ $recipient->email }})</option>
                    @endforeach
                </select>
                @error('recipient_id') <p class="text-danger">{{ $message }}</p> @enderror
                <label class="form-label" for="subject">Subject</label>
                <input class="form-control mb-2" id="subject" name="subject" maxlength="150" value="{{ old('subject') }}" required>
                @error('subject') <p class="text-danger">{{ $message }}</p> @enderror
                <label class="form-label" for="message">Message</label>
                <textarea class="form-control mb-2" id="message" name="message" rows="3" maxlength="3000" required>{{ old('message') }}</textarea>
                @error('message') <p class="text-danger">{{ $message }}</p> @enderror
                <button class="btn btn-primary" type="submit">Send notification</button>
            </form>
        @endif
    </section>
@endif
<h2 class="h5">{{ $canSend ? 'Sent notifications' : 'Inbox' }}</h2>
@forelse ($notices as $notice)
    <article @class(['panel panel-pad mb-2 text-break', 'notice-unread' => ! $canSend && is_null($notice->read_at)])>
        <h3 class="h6">{{ $notice->subject }}</h3>
        <small>{{ $canSend ? 'To' : 'From' }} {{ $notice->contact_name ?? 'Former staff member' }} · {{ $notice->created_at }}</small>
        <p class="mt-2 mb-0" style="white-space: pre-wrap">{{ $notice->message }}</p>
    </article>
@empty
    <p>{{ $canSend ? 'You haven’t sent any notifications.' : 'You have no notifications yet.' }}</p>
@endforelse
{{ $notices->links() }}
@endsection
