{{-- Photo field shared by create and edit: $images are the photos already saved (empty when creating) --}}
@if ($images->isNotEmpty())
    <fieldset>
        <legend>Current photos</legend>
        <ul class="flex flex-wrap gap-4">
            @foreach ($images as $image)
                <li class="flex flex-col items-center gap-1">
                    <img src="{{ $image->url() }}" alt="Photo {{ $loop->iteration }} of the auction" class="size-24 rounded object-cover">
                    <label class="text-sm">
                        <input type="checkbox" name="remove_images[]" value="{{ $image->id }}" @checked(in_array($image->id, (array) old('remove_images', [])))>
                        Remove
                    </label>
                </li>
            @endforeach
        </ul>
        {{-- US27: say why removing failed, otherwise the form just comes back --}}
        @if ($errors->has('remove_images') || $errors->has('remove_images.*'))
            <p class="error" role="alert">{{ $errors->first('remove_images') ?: $errors->first('remove_images.*') }}</p>
        @endif
    </fieldset>
@endif

<div>
    <label for="images">{{ $images->isEmpty() ? 'Photos (optional)' : 'Add photos (optional)' }}</label>
    <input id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/gif" multiple
           aria-describedby="images-hint @if ($errors->has('images') || $errors->has('images.*')) images-error @endif">
    <p id="images-hint" class="text-sm text-neutral-600">Up to 6 photos in total. Max 2 MB per photo and 6 MB per upload. The first photo is the cover.</p>
    @if ($errors->has('images') || $errors->has('images.*'))
        <p id="images-error" class="error" role="alert">{{ $errors->first('images') ?: $errors->first('images.*') }}</p>
    @endif
</div>
