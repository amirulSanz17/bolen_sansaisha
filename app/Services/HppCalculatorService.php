<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductPackage;
use InvalidArgumentException;

class HppCalculatorService
{
    /**
     * Calculate total HPP for a single-variant package.
     */
    public function calculatePackageHpp(
        float $hppPerUnit,
        int $quantity,
        float $packagingCost = 0.0,
        float $additionalCost = 0.0
    ): float {
        if ($quantity < 1 || $quantity === 4) {
            throw new InvalidArgumentException('Jumlah paket tidak valid atau isi 4 tidak diperbolehkan.');
        }

        if ($hppPerUnit < 0 || $packagingCost < 0 || $additionalCost < 0) {
            throw new InvalidArgumentException('Komponen biaya HPP tidak boleh bernilai negatif.');
        }

        return round(($hppPerUnit * $quantity) + $packagingCost + $additionalCost, 2);
    }

    /**
     * Calculate recommended selling price using margin formula:
     * Selling Price = HPP / (1 - Target Margin)
     *
     * Target margin is a decimal proportion (e.g. 0.40 for 40%).
     */
    public function calculateRecommendedPrice(float $hppTotal, float $targetMargin): float
    {
        if ($hppTotal < 0) {
            throw new InvalidArgumentException('Total HPP tidak boleh bernilai negatif.');
        }

        if ($targetMargin < 0 || $targetMargin >= 1) {
            throw new InvalidArgumentException('Target margin harus di antara 0% dan kurang dari 100%.');
        }

        return round($hppTotal / (1 - $targetMargin), 2);
    }

    /**
     * Calculate realized profit margin proportion from HPP and selling price.
     */
    public function calculateActualMargin(float $hppTotal, float $sellingPrice): float
    {
        if ($sellingPrice <= 0) {
            return 0.0;
        }

        return round(($sellingPrice - $hppTotal) / $sellingPrice, 4);
    }

    /**
     * Validate composition and calculate HPP breakdown for a mixed package.
     *
     * @param  array<int, int>  $composition  Map of product_id => quantity
     * @return array{
     *     items: list<array{product_id: int, product_name: string, quantity: int, hpp_per_unit: float, subtotal_hpp: float}>,
     *     total_pieces: int,
     *     items_hpp: float,
     *     packaging_cost: float,
     *     additional_cost: float,
     *     hpp_total: float,
     *     target_margin: float,
     *     recommended_price: float,
     *     configured_selling_price: float|null
     * }
     */
    public function calculateMixHpp(
        ProductPackage $package,
        array $composition,
        ?float $packagingCostOverride = null,
        ?float $additionalCostOverride = null,
        ?float $targetMarginOverride = null
    ): array {
        if ($package->quantity === 4 || ! $package->allow_mix) {
            throw new InvalidArgumentException("Paket {$package->name} tidak mendukung komposisi campuran.");
        }

        $cleanComposition = [];
        foreach ($composition as $productId => $qty) {
            $intQty = (int) $qty;
            if ($intQty < 0) {
                throw new InvalidArgumentException('Jumlah varian dalam paket campuran tidak boleh negatif.');
            }
            if ($intQty > 0) {
                $cleanComposition[(int) $productId] = $intQty;
            }
        }

        $totalPieces = array_sum($cleanComposition);
        if ($totalPieces !== $package->quantity) {
            throw new InvalidArgumentException(
                "Total komposisi ({$totalPieces} pcs) harus tepat sama dengan ukuran paket {$package->name} ({$package->quantity} pcs)."
            );
        }

        $products = Product::query()
            ->whereIn('id', array_keys($cleanComposition))
            ->get()
            ->keyBy('id');

        $items = [];
        $itemsHpp = 0.0;

        foreach ($cleanComposition as $productId => $qty) {
            $product = $products->get($productId);
            if (! $product) {
                throw new InvalidArgumentException("Produk varian dengan ID {$productId} tidak ditemukan.");
            }
            if (! $product->is_active) {
                throw new InvalidArgumentException("Varian {$product->name} sedang nonaktif dan tidak dapat dipilih.");
            }

            $unitHpp = (float) $product->base_hpp;
            $subtotalHpp = round($unitHpp * $qty, 2);
            $itemsHpp += $subtotalHpp;

            $items[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => $qty,
                'hpp_per_unit' => $unitHpp,
                'subtotal_hpp' => $subtotalHpp,
            ];
        }

        $itemsHpp = round($itemsHpp, 2);
        $packagingCost = round($packagingCostOverride ?? (float) $package->default_packaging_cost, 2);
        $additionalCost = round($additionalCostOverride ?? (float) $package->default_additional_cost, 2);
        $hppTotal = round($itemsHpp + $packagingCost + $additionalCost, 2);

        $targetMargin = $targetMarginOverride ?? (float) $package->mix_target_margin;
        $recommendedPrice = $this->calculateRecommendedPrice($hppTotal, $targetMargin);

        return [
            'items' => $items,
            'total_pieces' => $totalPieces,
            'items_hpp' => $itemsHpp,
            'packaging_cost' => $packagingCost,
            'additional_cost' => $additionalCost,
            'hpp_total' => $hppTotal,
            'target_margin' => $targetMargin,
            'recommended_price' => $recommendedPrice,
            'configured_selling_price' => $package->mix_selling_price !== null
                ? (float) $package->mix_selling_price
                : null,
        ];
    }
}
