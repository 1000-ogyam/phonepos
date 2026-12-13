<?php

namespace App\Http\Controllers;

use App\Models\DealerSupplyItem;
use App\Models\ProductUnit;
use App\Models\StockMovement;
use App\Models\TransferItem;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ImeiController extends Controller
{
    public function index(Request $request): View
    {
        $term = normalize_imei((string) $request->query('q', ''));
        $unit = null;
        $timeline = collect();

        if (strlen($term) >= 8) {
            $unit = ProductUnit::query()
                ->with(['product.brand', 'branch', 'supplier', 'dealer', 'saleItem.sale.customer', 'saleItem.sale.user'])
                ->where('imei', 'like', "%{$term}%")
                ->first();

            if ($unit) {
                $timeline = $this->timeline($unit);
            }
        }

        return view('imei.index', compact('term', 'unit', 'timeline'));
    }

    private function timeline(ProductUnit $unit)
    {
        $events = collect();

        $events->push([
            'at' => $unit->purchased_at ?? $unit->created_at,
            'title' => 'Purchased',
            'body' => 'Received'.($unit->supplier ? ' from '.$unit->supplier->name : '').' at '.($unit->branch?->name ?? 'a branch').' for '.money($unit->cost_price).'.',
        ]);

        $movements = StockMovement::query()->with('branch')->where('product_unit_id', $unit->id)->orderBy('created_at')->get();

        foreach ($movements as $movement) {
            $events->push([
                'at' => $movement->created_at,
                'title' => status_label(str_replace('_', ' ', $movement->type)),
                'body' => ucfirst(str_replace('_', ' ', $movement->type)).' at '.($movement->branch?->name ?? 'branch').($movement->reason ? ' · '.$movement->reason : ''),
            ]);
        }

        $transfers = TransferItem::query()->with('transfer.fromBranch', 'transfer.toBranch')->where('product_unit_id', $unit->id)->get();

        foreach ($transfers as $item) {
            $events->push([
                'at' => $item->transfer->created_at,
                'title' => 'Transfer '.$item->transfer->reference,
                'body' => ($item->transfer->fromBranch?->name ?? 'Source').' → '.($item->transfer->toBranch?->name ?? 'Destination').' · '.status_label($item->transfer->status),
            ]);
        }

        $supplies = DealerSupplyItem::query()->with('supply.dealer')->where('product_unit_id', $unit->id)->get();

        foreach ($supplies as $item) {
            $events->push([
                'at' => $item->supply->supplied_at,
                'title' => 'Supplied to dealer',
                'body' => ($item->supply->dealer?->name ?? 'Dealer').' · agreed '.money($item->agreed_price).' · '.status_label($item->status),
            ]);

            if ($item->returned_at) {
                $events->push([
                    'at' => $item->returned_at,
                    'title' => 'Returned by dealer',
                    'body' => 'Came back from '.($item->supply->dealer?->name ?? 'the dealer').'.',
                ]);
            }
        }

        if ($unit->saleItem?->sale) {
            $sale = $unit->saleItem->sale;
            $events->push([
                'at' => $sale->sold_at,
                'title' => 'Sold',
                'body' => 'Receipt '.$sale->receipt_no.' to '.($sale->customer?->name ?? 'a walk-in customer').' by '.($sale->user?->name ?? 'staff').'.',
            ]);
        }

        return $events->sortBy('at')->values();
    }
}
