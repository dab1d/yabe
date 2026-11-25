{{-- Fields shared by create and edit: $auction is null when creating, so the fields start empty --}}
<x-input name="title" label="Title" :value="$auction?->title" required maxlength="255" />
<x-textarea name="description" label="Description" :value="$auction?->description" required />
<x-input name="end_date" label="Ends at" type="datetime-local" :value="$auction ? \Carbon\Carbon::parse($auction->end_date)->format('Y-m-d\TH:i') : null" required />
<x-input name="start_price" label="Starting price (€)" type="number" step="0.01" min="0.01" :value="$auction?->start_price" required />
<x-input name="min_increment" label="Minimum increment (€)" type="number" step="0.01" min="0.01" :value="$auction?->min_increment" required />
<x-input name="reserve_price" label="Reserve price (€, optional)" type="number" step="0.01" min="0.01" :value="$auction?->reserve_price" />
<x-input name="buy_now_price" label="Buy now price (€, optional)" type="number" step="0.01" min="0.01" :value="$auction?->buy_now_price" />

<x-input name="item_name" label="Item name" :value="$auction?->item->name" required maxlength="255" />
<x-textarea name="item_description" label="Item description" :value="$auction?->item->description" required />
<x-select name="condition" label="Condition" :options="['new' => 'New', 'used' => 'Used', 'refurbished' => 'Refurbished']" :value="$auction?->item->condition" required />
<x-select name="id_category" label="Category" :options="$category" :value="$auction?->item->id_category" required />
