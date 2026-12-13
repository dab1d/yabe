<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

// US17 / FR.042: admins search accounts by name or e-mail (R501).
class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';
        $q = $q === '' ? null : mb_substr($q, 0, 250);

        $users = User::query()
            ->withExists(['authenticatedUser', 'admin'])
            ->when($q !== null, fn ($query) => $this->search($query, $q))
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return view('admin.users.index', [
            'users' => $users,
            'q' => $q,
        ]);
    }

    private function search(Builder $query, string $q): void
    {
        $pattern = '%'.addcslashes($q, '\\%_').'%';

        $query->where(function ($query) use ($pattern): void {
            $query->whereRaw("name ILIKE ? ESCAPE '\\'", [$pattern])
                ->orWhereRaw("email ILIKE ? ESCAPE '\\'", [$pattern]);
        });
    }
}
