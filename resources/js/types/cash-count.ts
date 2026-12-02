export interface CashCount {
    session_id: number;
    outcome: 'balanced' | 'shortage' | 'surplus' | 'mixed' | 'card_unverified';
    variance: string;
    counted_cash: string;
    expected_cash: string;
    card_total: string;
    counted_card: string | null;
    cash_variance: string;
    card_variance: string | null;
    print_result?: { sales_status: string | null; complimentary_status: string | null };
}

export function normalizeCountedCash(value: string): string {
    const trimmed = value.trim();
    const groupedAmount = /^\d{1,3}(?:[ \u00a0\u202f]\d{3})+(?:[,.]\d{1,2})?$/;
    return (groupedAmount.test(trimmed) ? trimmed.replace(/[ \u00a0\u202f]/g, '') : trimmed).replace(',', '.');
}

export function isCashAmount(value: number | string): boolean {
    return /^\d{1,8}(\.\d{1,2})?$/.test(String(value));
}
