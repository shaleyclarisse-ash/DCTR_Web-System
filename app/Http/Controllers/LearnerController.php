<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

abstract class LearnerController extends CrudController
{
    protected function applySearch(Builder $query, string $term): void
    {
        foreach (preg_split('/[\s,]+/', $term, -1, PREG_SPLIT_NO_EMPTY) as $part) {
            $query->matchingProfile($part, $this->search(), ['email', 'contact_no']);
        }
    }

    public function store(Request $request)
    {
        return DB::transaction(fn () => parent::store($request));
    }

    public function update(Request $request, $id)
    {
        return DB::transaction(fn () => parent::update($request, $id));
    }

    public function destroy($id)
    {
        return DB::transaction(function () use ($id) {
            $owner = $this->model()::lockForUpdate()->findOrFail($id);
            // Reversed receipts are also part of the learner's financial history.
            if ($owner->charges()->exists() || Payment::whereMorphedTo('payable', $owner)->exists()) {
                return back()->with('error', 'This learner has financial records. Set the profile to inactive to keep the account and its receipts.');
            }

            return parent::destroy($id);
        });
    }
}
