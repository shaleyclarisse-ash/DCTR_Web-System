<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Support\Facades\DB;

abstract class LearnerController extends CrudController
{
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
