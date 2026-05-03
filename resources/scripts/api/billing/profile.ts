import http from '@/api/http';

export interface BillingProfile {
    company_name?: string | null;
    tax_id?: string | null;
    billing_email?: string | null;
    address_line1?: string | null;
    address_line2?: string | null;
    city?: string | null;
    state?: string | null;
    postcode?: string | null;
    country?: string | null;
    meta?: {
        contact_first_name?: string | null;
        contact_last_name?: string | null;
        phone?: string | null;
    } | null;
    contact_first_name?: string | null;
    contact_last_name?: string | null;
    phone?: string | null;
}

export interface BillingAddressSuggestion {
    label: string;
    line1: string;
    city: string;
    state: string;
    postcode: string;
    country: string;
}

export const getBillingProfile = async (): Promise<BillingProfile | null> => {
    const { data } = await http.get('/api/client/billing/profile');

    return data.data;
};

export const updateBillingProfile = async (payload: BillingProfile): Promise<BillingProfile> => {
    const { data } = await http.patch('/api/client/billing/profile', payload);

    return data.data;
};

export const getBillingAddressSuggestions = async (query: string): Promise<BillingAddressSuggestion[]> => {
    const { data } = await http.get('/api/client/billing/profile/address-suggestions', { params: { query } });

    return data.data ?? [];
};
