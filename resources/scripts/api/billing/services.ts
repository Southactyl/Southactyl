import http from '@/api/http';

export interface BillingService {
    id: number;
    status: string;
    server_id: number | null;
    next_due_at: string | null;
    product?: { name: string };
}

export const getBillingServices = async (): Promise<BillingService[]> => {
    const { data } = await http.get('/api/client/billing/services');

    return data.data.data ?? [];
};