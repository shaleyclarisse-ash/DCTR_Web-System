@if(auth()->user()->hasRole('admin', 'cashier') && $owner->financial_summary['unapplied'] > 0)
    <div class="panel-pad"><strong>Review unapplied funds</strong></div>
@endif
