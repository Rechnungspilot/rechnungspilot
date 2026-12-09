<?php

namespace App\Transactions\Rules;

use App\Contacts\Contact;
use App\Item;
use App\Traits\HasCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rule extends Model
{
    use HasCompany;

    public const DIRECTIONS = [
        'debit' => 'Abbuchung',
        'credit' => 'Gutschrift',
    ];

    protected $table = 'transaction_rules';

    protected $fillable = [
        'name',
        'counterparty_iban',
        'direction',
        'contact_id',
        'item_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_executed_at' => 'datetime',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
