import http from '@/api/http';

export interface BillingWallet {
    id: number;
    currency: string;
    balance: number;
    locked_balance: number;
}

export const getBillingWallet = async (): Promise<BillingWallet | null> => {
    const { data } = await http.get('/api/client/billing/wallet');

    return data.data;
};

export const topupBillingWallet = async (amount: number): Promise<BillingWallet> => {
    const { data } = await http.post('/api/client/billing/wallet/topup', { amount });

    return data.data;
};