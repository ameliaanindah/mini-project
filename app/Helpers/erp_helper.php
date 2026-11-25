<?php

if (! function_exists('rupiah')) {
    function rupiah($amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('status_badge')) {
    function status_badge(string $status): string
    {
        $map = [
            'Draft'              => 'bg-secondary',
            'Pending'            => 'bg-warning text-dark',
            'Approved'           => 'bg-primary',
            'Partially Received' => 'bg-info text-dark',
            'Received'           => 'bg-success',
            'Cancelled'          => 'bg-danger',
            'Rejected'           => 'bg-danger', // Tambahan untuk Ditolak
        ];

        $labelMap = [
            'Pending'  => 'Menunggu ACC',
            'Rejected' => 'Ditolak Manajer', // Label khusus
        ];

        $label = $labelMap[$status] ?? $status;
        $class = $map[$status] ?? 'bg-secondary';

        return '<span class="badge ' . $class . '">' . esc($label) . '</span>';
    }
}