import http from '@/api/http';

export interface BillingPaymentMethod {
    id: number;
    gateway: string;
    gateway_method_id: string;
    brand?: string | null;
    last4?: string | null;
    expiry_month?: string | null;
    expiry_year?: string | null;
    is_default: boolean;
}

export const getBillingPaymentMethods = async (): Promise<BillingPaymentMethod[]> => {
    const { data } = await http.get('/api/client/billing/payment-methods');

    return data.data ?? [];
};

export const createBillingPaymentMethod = async (payload: {
    gateway: string;
    gateway_method_id: string;
    brand?: string;
    last4?: string;
    expiry_month?: string;
    expiry_year?: string;
    is_default?: boolean;
}): Promise<BillingPaymentMethod> => {
    const { data } = await http.post('/api/client/billing/payment-methods', payload);

    return data.data;
};

export const deleteBillingPaymentMethod = async (id: number): Promise<void> => {
    await http.delete(`/api/client/billing/payment-methods/${id}`);
};
