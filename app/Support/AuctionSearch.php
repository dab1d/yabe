<?php

namespace App\Support;

use App\Models\Auction;
use App\Models\Item;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator as ValidatorFactory;

// Validates and runs the public auction search. Invalid filters are dropped (never redirect)
// so both the home page and the advanced search page always answer 200.
class AuctionSearch
{
    private function __construct(
        public readonly ?string $keywords,
        public readonly array $filters,
        public readonly Validator $validator,
        public readonly Collection $auctions,
    ) {}

    public static function run(Request $request): self
    {
        // Non-string input (e.g. ?q[]=x) is ignored instead of being treated as a keyword.
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';
        $q = $q === '' ? null : mb_substr($q, 0, 255);

        $validator = ValidatorFactory::make($request->query(), self::rules($request));
        $filters = Arr::only($validator->valid(), ['category', 'condition', 'min_price', 'max_price', 'status']);

        // the public only sees active auctions until a status is chosen
        $listing = Auction::filter([...$filters, 'status' => $filters['status'] ?? 'active'])
            ->with(['highestBid', 'item.images']);
        $auctions = $q === null
            ? $listing->orderBy('end_date')->orderBy('id')->get()
            : $listing->search($q)->get();

        return new self($q, $filters, $validator, $auctions);
    }

    public function exactMatch(): ?Auction
    {
        return $this->auctions->firstWhere('exact_match');
    }

    public static function rules(Request $request, array $statuses = Auction::PUBLIC_STATUSES): array
    {
        $rules = [
            // integer and max are checked first, so a bad id never reaches the database
            'category' => ['nullable', 'bail', 'integer', 'min:1', 'max:2147483647', 'exists:category,id'],
            'condition' => ['nullable', 'in:'.implode(',', Item::CONDITIONS)],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:'.implode(',', $statuses)],
        ];

        // max < min can only be checked when a min price was given
        if (is_numeric($request->query('min_price'))) {
            $rules['max_price'][] = 'gte:min_price';
        }

        return $rules;
    }
}
