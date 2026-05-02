import http from '@/api/http';

export interface BillingPrice {
    id: number;
    amount: number;
    setup_fee: number;
    interval_unit: string | null;
    interval_count: number | null;
    currency: string;
}

export interface BillingProduct {
    id: number;
    name: string;
    type: string;
    description: string | null;
    prices: BillingPrice[];
}

export const getBillingProducts = async (): Promise<BillingProduct[]> => {
    const { data } = await http.get('/api/client/billing/products');

    return data.data;
};

export const checkoutBillingPrice = async (priceId: number, gateway = 'manual') => {
    const { data } = await http.post('/api/client/billing/checkout', { price_id: priceId, gateway });

    return data.data;
};