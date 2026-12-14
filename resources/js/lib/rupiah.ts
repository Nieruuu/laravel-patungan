/**
 * Write an amount the Indonesian way: 25000 becomes "Rp25.000".
 */
export function formatRupiah(amount: number): string {
    const sign = amount < 0 ? '-' : '';

    return `${sign}Rp${Math.abs(amount).toLocaleString('id-ID')}`;
}

export function sum(amounts: number[]): number {
    return amounts.reduce((total, amount) => total + amount, 0);
}
