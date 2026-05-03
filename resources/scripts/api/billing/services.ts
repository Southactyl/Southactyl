import http from '@/api/http';

export interface BillingService {
    id: number;
    status: string;
    server_id: number | null;
    next_due_at: string | null;
    invoice_id?: number | null;
    meta?: { provisioning_error?: string };
    product?: { name: string };
}

export const getBillingServices = async (serverId?: number): Promise<BillingService[]> => {
    const { data } = await http.get('/api/client/billing/services', {
        params: serverId ? { server_id: serverId } : undefined,
    });

    return data.data.data ?? [];
};

export const getBillingService = async (serviceId: number): Promise<BillingService> => {
    const { data } = await http.get(`/api/client/billing/services/${serviceId}`);

    return data.data;
};

export const cancelBillingService = async (serviceId: number): Promise<BillingService> => {
    const { data } = await http.post(`/api/client/billing/services/${serviceId}/cancel`);

    return data.data;
};

export const renewBillingService = async (serviceId: number) => {
    const { data } = await http.post(`/api/client/billing/services/${serviceId}/renew`);

    return data.data;
};
