const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
});

/**
 * Format an integer rupiah amount into Indonesian currency display (e.g. "Rp 500.000").
 */
export function formatRupiah(amount: number): string {
    return rupiahFormatter.format(amount);
}
