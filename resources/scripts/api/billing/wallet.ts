import http from '@/api/http';

export interface BillingWallet {
    id: number;
    currency: string;
    balance: number;
    locked_balance: number;
}

export interface BillingTopupCheckoutResponse {
    invoice: {
        id: number;
        invoice_number: string;
        amount_due: number;
        status: string;
    };
    checkout: {
        checkout_type: string;
        redirect_url?: string | null;
        payload?: Record<string, unknown>;
    };
}

export const getBillingWallet = async (): Promise<BillingWallet | null> => {
    const { data } = await http.get('/api/client/billing/wallet');

    return data.data;
};

export const topupBillingWallet = async (amount: number, gateway = 'manual'): Promise<BillingTopupCheckoutResponse> => {
    const { data } = await http.post('/api/client/billing/wallet/topup', { amount, gateway });

    return data.data;
};
