{{-- Suggestions for the Owner's Email box: owners this agent has added before. The box stays free text. --}}
<datalist id="ownerEmailSuggestions">
    @foreach ($ownerSuggestions ?? [] as $owner)
        <option value="{{ $owner['email'] }}" label="{{ $owner['name'] !== '' ? $owner['name'] : $owner['email'] }}"></option>
    @endforeach
</datalist>
@if (count($ownerSuggestions ?? []))
    <small class="text-muted">Start typing an email or name to pick one of your previous owners, or enter a new email.</small>
@endif
