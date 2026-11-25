<?php

namespace App\Libraries;

/**
 * Satu-satunya tempat aturan "stok mana yang dipakai untuk memenuhi item SO".
 * Dipakai oleh halaman detail SO (untuk alert) dan Delivery (untuk mengurangi stok),
 * jadi keduanya selalu sepakat.
 */
class StockAllocator
{
    /**
     * true  : kalau stok varian tidak cukup, stok TANPA varian (stok lama sebelum ada notes)
     *         boleh dipakai sebagai cadangan.
     * false : stok tanpa varian tidak pernah dipakai untuk varian tertentu.
     */
    public const ALLOW_UNTAGGED_FALLBACK = false;

    /**
     * Saldo positif per produk, gudang, dan varian.
     * Hasil: [product_id][warehouse_id][variant] => qty
     */
    public static function balances(array $productIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        if (! $ids) {
            return [];
        }

        $rows = db_connect()->table('stock_movements')
            ->select('product_id, warehouse_id, variant, COALESCE(SUM(quantity_change), 0) AS total_stock', false)
            ->whereIn('product_id', $ids)
            ->where('warehouse_id IS NOT NULL', null, false)
            ->groupBy('product_id, warehouse_id, variant')
            ->get()->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $qty = (int) $r['total_stock'];
            if ($qty > 0) {
                $map[(int) $r['product_id']][(int) $r['warehouse_id']][(string) $r['variant']] = $qty;
            }
        }

        return $map;
    }

    /**
     * Total stok tanpa varian untuk satu produk di semua gudang.
     */
    public static function untaggedTotal(array $balances, int $productId): int
    {
        $total = 0;
        foreach ($balances[$productId] ?? [] as $variants) {
            $total += (int) ($variants[''] ?? 0);
        }

        return $total;
    }

    /**
     * Bagikan stok ke item-item SO secara berurutan.
     *
     * @param array $items    baris sales_order_items (butuh product_id, warehouse_id, variant, quantity)
     * @param array $balances hasil balances()
     * @return array sejajar dengan $items:
     *               ['allocations' => [['warehouse_id','variant','quantity'], ...],
     *                'allocated'   => int,
     *                'shortage'    => int]
     */
    public static function allocate(array $items, array $balances, ?bool $allowUntagged = null): array
    {
        $allowUntagged = $allowUntagged ?? self::ALLOW_UNTAGGED_FALLBACK;
        $result = [];

        foreach ($items as $i => $it) {
            $pid     = (int) $it['product_id'];
            $pref    = (int) ($it['warehouse_id'] ?? 0);
            $variant = (string) ($it['variant'] ?? '');
            $need    = (int) $it['quantity'];
            $total   = $need;
            $alloc   = [];

            // Ambil dari satu gudang untuk satu varian
            $take = function (int $wid, string $v) use (&$balances, $pid, &$need, &$alloc): void {
                $have = (int) ($balances[$pid][$wid][$v] ?? 0);
                if ($have <= 0 || $need <= 0) {
                    return;
                }
                $q = min($have, $need);
                $balances[$pid][$wid][$v] = $have - $q;
                $need -= $q;
                $alloc[] = ['warehouse_id' => $wid, 'variant' => $v, 'quantity' => $q];
            };

            // Urutan gudang: gudang pilihan SO dulu, lalu yang stoknya terbanyak
            $order = function (string $v) use (&$balances, $pid, $pref): array {
                $wids = array_keys($balances[$pid] ?? []);
                $snap = $balances;
                usort($wids, static function ($a, $b) use ($snap, $pid, $v, $pref) {
                    if ($a === $pref) return -1;
                    if ($b === $pref) return 1;
                    return ($snap[$pid][$b][$v] ?? 0) <=> ($snap[$pid][$a][$v] ?? 0);
                });
                return $wids;
            };

            foreach ($order($variant) as $wid) {
                $take((int) $wid, $variant);
            }

            if ($need > 0 && $allowUntagged && $variant !== '') {
                foreach ($order('') as $wid) {
                    $take((int) $wid, '');
                }
            }

            $result[$i] = [
                'allocations' => $alloc,
                'allocated'   => $total - $need,
                'shortage'    => $need,
            ];
        }

        return $result;
    }
}