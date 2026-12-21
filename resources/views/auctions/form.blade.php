{{-- Fields shared by create and edit: $auction is null when creating, so the fields start empty --}}
<fieldset class="flex flex-col gap-2">
    <legend class="mb-1 font-serif text-lg">Auction</legend>
    <x-input name="title" label="Title" :value="$auction?->title" placeholder="e.g. Vintage camera" required maxlength="255" />
    <x-textarea name="description" label="Description" :value="$auction?->description" placeholder="Describe the auction and its terms" required />
    <x-input name="end_date" label="Ends at" type="datetime-local" :value="$auction ? $auction->end_date->format('Y-m-d\TH:i') : null" hint="Use the date and time picker to choose when the auction ends." required />
</fieldset>
<fieldset class="flex flex-col gap-2">
    <legend class="mb-1 font-serif text-lg">Prices</legend>
    <x-input name="start_price" label="Starting price (€)" type="number" step="0.01" min="0.01" :value="$auction?->start_price" placeholder="e.g. 10.00" hint="Enter an amount in euros (minimum €0.01)." required />
    <x-input name="min_increment" label="Minimum increment (€)" type="number" step="0.01" min="0.01" :value="$auction?->min_increment" placeholder="e.g. 1.00" hint="Enter the minimum increase between bids in euros." required help="Each new bid must be at least the current bid plus this amount." />
    <x-input name="reserve_price" label="Reserve price (€, optional)" type="number" step="0.01" min="0.01" :value="$auction?->reserve_price" placeholder="e.g. 50.00" hint="Optional; must be at least the starting price." help="A secret minimum price. The auction only sells if bidding reaches it." />
    <x-input name="buy_now_price" label="Buy now price (€, optional)" type="number" step="0.01" min="0.01" :value="$auction?->buy_now_price" placeholder="e.g. 100.00" hint="Optional; must be greater than the starting price." help="A bidder can buy the item immediately for this price." />
</fieldset>
<fieldset class="flex flex-col gap-2">
    <legend class="mb-1 font-serif text-lg">Item</legend>
    <x-input name="item_name" label="Item name" :value="$auction?->item->name" placeholder="e.g. Seiko wristwatch" required maxlength="255" />
    <x-textarea name="item_description" label="Item description" :value="$auction?->item->description" placeholder="Describe item condition and features" required />
    <x-select name="condition" label="Condition" :options="['new' => 'New', 'used' => 'Used', 'refurbished' => 'Refurbished']" :value="$auction?->item->condition" required />
    <x-select name="id_category" label="Category" :options="$category" :value="$auction?->item->id_category" required />
</fieldset>
