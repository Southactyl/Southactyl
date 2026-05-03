import http from '@/api/http';

export interface BillingTransaction {
    id: number;
    type: string;
    status: string;
    amount: number;
    currency: string;
    gateway: string | null;
    created_at: string;
}

export const getBillingTransactions = async (): Promise<BillingTransaction[]> => {
    const { data } = await http.get('/api/client/billing/transactions');

    return data.data.data ?? [];
};
