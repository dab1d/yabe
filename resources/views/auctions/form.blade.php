{{-- Fields shared by create and edit: $auction is null when creating, so the fields start empty --}}
<x-input name="title" label="Title" :value="$auction?->title" placeholder="e.g. Vintage camera" required maxlength="255" />
<x-textarea name="description" label="Description" :value="$auction?->description" placeholder="Describe the auction and its terms" required />
<x-input name="end_date" label="Ends at" type="datetime-local" :value="$auction ? \Carbon\Carbon::parse($auction->end_date)->format('Y-m-d\TH:i') : null" hint="Use the date and time picker to choose when the auction ends." required />
<x-input name="start_price" label="Starting price (€)" type="number" step="0.01" min="0.01" :value="$auction?->start_price" hint="Enter an amount in euros (minimum €0.01)." required />
<x-input name="min_increment" label="Minimum increment (€)" type="number" step="0.01" min="0.01" :value="$auction?->min_increment" hint="Enter the minimum increase between bids in euros." required />
<x-input name="reserve_price" label="Reserve price (€, optional)" type="number" step="0.01" min="0.01" :value="$auction?->reserve_price" hint="Optional; must be at least the starting price." />
<x-input name="buy_now_price" label="Buy now price (€, optional)" type="number" step="0.01" min="0.01" :value="$auction?->buy_now_price" hint="Optional; must be greater than the starting price." />

<x-input name="item_name" label="Item name" :value="$auction?->item->name" placeholder="e.g. Seiko wristwatch" required maxlength="255" />
<x-textarea name="item_description" label="Item description" :value="$auction?->item->description" placeholder="Describe item condition and features" required />
<x-select name="condition" label="Condition" :options="['new' => 'New', 'used' => 'Used', 'refurbished' => 'Refurbished']" :value="$auction?->item->condition" required />
<x-select name="id_category" label="Category" :options="$category" :value="$auction?->item->id_category" required />

<div>
    <label for="images">Images</label>
    <input id="images" type="file" name="images[]" accept="image/*" multiple
           aria-describedby="images-hint">
    <span id="images-hint" class="text-sm text-neutral-600">Optional: up to 6 images (JPG, PNG, GIF or WebP), 2 MB each.</span>
    @error('images')
        <span class="error" role="alert">{{ $message }}</span>
    @enderror
    @error('images.*')
        <span class="error" role="alert">{{ $message }}</span>
    @enderror

    @if ($auction?->item?->images->isNotEmpty())
        <p class="mt-2 text-sm font-semibold">Current images (tick to remove)</p>
        <div class="flex flex-wrap gap-3">
            @foreach ($auction->item->images as $image)
                <label class="flex flex-col items-center gap-1 text-xs">
                    <img src="{{ $image->url() }}" alt="{{ $auction->item->name }}" class="size-32 rounded object-cover">
                    <span><input type="checkbox" name="remove_images[]" value="{{ $image->id }}"> Remove</span>
                </label>
            @endforeach
        </div>
    @endif
</div>
