<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Item of a PPMP: one row of the form.
class PpmpItem extends Model
{
    // Type of the project to be procured
    public const PROJECT_TYPES = ['Goods', 'Infrastructure Project', 'Consulting Services'];

    // Recommended mode of procurement: the modes of RA No. 12009
    public const MODES = [
        'Competitive Bidding', 'Limited Source Bidding', 'Competitive Dialogue', 'Unsolicited Offer with Bid Matching',
        'Direct Contracting', 'Direct Acquisition', 'Repeat Order', 'Small Value Procurement', 'Negotiated Procurement',
        'Direct Sales', 'Direct Procurement for Science, Technology and Innovation',
    ];

    // Suggestions for the object of expenditure
    public const EXPENDITURES = [
        'Office Supplies Expenses', 'Other Supplies and Materials Expenses', 'Textbooks and Instructional Materials Expenses',
        'Medical, Dental and Laboratory Supplies Expenses', 'Semi-Expendable Machinery and Equipment Expenses',
        'Semi-Expendable Furniture, Fixtures and Books Expenses', 'Training Expenses', 'Representation Expenses',
        'Printing and Publication Expenses', 'Rent/Lease Expenses', 'Repairs and Maintenance',
    ];

    // Suggestions for the source of funds
    public const FUNDS = ['General Appropriations Act (GAA)', 'Internally Generated Funds'];

    protected $fillable = [
        'inventory_item_id', 'description', 'object_of_expenditure', 'project_type',
        'item_name', 'quantity', 'unit', 'unit_cost',
        'mode_of_procurement', 'pre_procurement_conference',
        'procurement_start', 'procurement_end', 'expected_delivery',
        'source_of_funds', 'fund_code', 'supporting_documents', 'remarks',
    ];

    protected $casts = [
        'quantity'  => 'integer',
        'unit_cost' => 'decimal:2',
    ];

    // Gets the PPMP.
    public function ppmp() { return $this->belongsTo(Ppmp::class); }

    // Gets the unit cost times quantity.
    public function getBudgetAttribute(): float
    {
        return (float) $this->unit_cost * $this->quantity;
    }
}
