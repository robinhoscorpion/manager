<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasAuditLogs;

class Product extends Model
{
    use HasAuditLogs;
    protected $fillable = [
        'product_type_id',
        'name',
        'price',
        'min_price',
        'duration',
        'quantity',
        'is_active',
        'min_down_payment_percentage',
        'contract_fee',
        'maintenance_fee_value',
        'maintenance_fee_installments',
        'maintenance_fee_frequency',
        'maintenance_fee_start_rule',
        'maintenance_fee_day',
        'maintenance_fee_delay_years',
        'maintenance_fee_first_half_month',
        'maintenance_fee_second_half_month',
        'maintenance_fee_payment_method',
        'is_maintenance_exempt',
        'description',
        'contract_prefix',
        'contract_format',
        'current_sequence',
        'proposal_template_id',
        'contract_template_id',
        'category',
        'package'
    ];

    public function productType()
    {
        return $this->belongsTo(ProductType::class);
    }

    public function proposalTemplate()
    {
        return $this->belongsTo(ProposalTemplate::class);
    }

    public function contractTemplate()
    {
        return $this->belongsTo(ContractTemplate::class);
    }

    public function proposals()
    {
        return $this->hasMany(Proposal::class);
    }

    public function incrementSequence()
    {
        $oldSeq = $this->current_sequence;
        if (is_numeric($oldSeq)) {
            $length = strlen($oldSeq);
            $this->current_sequence = str_pad((int)$oldSeq + 1, $length, '0', STR_PAD_LEFT);
        } else {
            $this->current_sequence++;
        }
    }
}
