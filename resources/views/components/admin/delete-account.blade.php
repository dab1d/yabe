@props(['user', 'q' => null])

<form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete this account? This action cannot be undone.')">
    @csrf
    @method('DELETE')
    @if ($q !== null)
        <input type="hidden" name="q" value="{{ $q }}">
    @endif
    <button class="btn-danger" type="submit">Delete account</button>
</form>
