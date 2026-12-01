export function formatRupiah(value: string | number | null | undefined, withDecimals = false): string {
    if (value === null || value === undefined || value === '') {
        return 'Rp0';
    }

    const numeric = typeof value === 'string' ? parseFloat(value) : value;
    if (Number.isNaN(numeric)) {
        return 'Rp0';
    }

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: withDecimals ? 2 : 0,
        maximumFractionDigits: withDecimals ? 2 : 0,
    }).format(numeric);
}

export function formatRupiahExact(value: string | number | null | undefined): string {
    if (value === null || value === undefined || value === '') {
        return 'Rp0';
    }
    const numeric = typeof value === 'string' ? parseFloat(value) : value;
    if (Number.isNaN(numeric)) {
        return 'Rp0';
    }
    const hasCents = Math.abs(numeric - Math.round(numeric)) >= 0.005;
    return formatRupiah(numeric, hasCents);
}

export function formatMarginPercent(decimalMargin: string | number | null | undefined): string {
    if (decimalMargin === null || decimalMargin === undefined) {
        return '0%';
    }
    const num = typeof decimalMargin === 'string' ? parseFloat(decimalMargin) : decimalMargin;
    if (Number.isNaN(num)) {
        return '0%';
    }
    return `${(num * 100).toFixed(1).replace(/\.0$/, '')}%`;
}
