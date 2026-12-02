<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductPackage;
use InvalidArgumentException;

class MixCompositionService
{
    /**
     * @param  array<int|string, int|string>  $composition
     * @return array{items: list<array{product_id: int, product_name: string, quantity: int}>, total_pieces: int}
     */
    public function validateComposition(ProductPackage $package, array $composition): array
    {
        if (! $package->allow_mix || ! in_array($package->quantity, ProductPackage::ALLOWED_QUANTITIES, true)) {
            throw new InvalidArgumentException("Paket {$package->name} tidak mendukung komposisi campuran.");
        }

        $cleanComposition = [];
        foreach ($composition as $productId => $quantity) {
            $quantity = (int) $quantity;

            if ($quantity < 0) {
                throw new InvalidArgumentException('Jumlah varian dalam paket campuran tidak boleh negatif.');
            }

            if ($quantity > 0) {
                $cleanComposition[(int) $productId] = $quantity;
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
        foreach ($cleanComposition as $productId => $quantity) {
            $product = $products->get($productId);

            if (! $product) {
                throw new InvalidArgumentException("Produk varian dengan ID {$productId} tidak ditemukan.");
            }

            if (! $product->is_active) {
                throw new InvalidArgumentException("Varian {$product->name} sedang nonaktif dan tidak dapat dipilih.");
            }

            $items[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => $quantity,
            ];
        }

        return [
            'items' => $items,
            'total_pieces' => $totalPieces,
        ];
    }
}
