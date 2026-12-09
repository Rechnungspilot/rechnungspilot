<?php

namespace App\Transactions\Rules;

use App\Contacts\Contact;
use App\Item;
use App\Receipts\Expense;
use App\Receipts\Invoice;
use App\Traits\HasCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function createdExpenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'created_by_transaction_rule_id')
            ->where('company_id', $this->company_id);
    }

    public function openReceipts(): Builder
    {
        $query = $this->direction === 'credit'
            ? Invoice::query()->outstanding()
            : Expense::whereHas('items', fn ($query) => $query->where('item_id', $this->item_id));

        return $query->where('company_id', $this->company_id)
            ->where('contact_id', $this->contact_id)
            ->where('outstanding', '>', 0);
    }
}
