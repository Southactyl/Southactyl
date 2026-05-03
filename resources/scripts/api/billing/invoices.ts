import http from '@/api/http';

export interface BillingInvoiceItem {
    id: number;
    description: string;
    quantity: number;
    unit_price: number;
    total: number;
}

export interface BillingInvoice {
    id: number;
    invoice_number: string;
    status: string;
    currency: string;
    total: number;
    amount_due: number;
    amount_paid: number;
    items: BillingInvoiceItem[];
    due_at?: string | null;
    paid_at?: string | null;
}

export const getBillingInvoices = async (): Promise<BillingInvoice[]> => {
    const { data } = await http.get('/api/client/billing/invoices');

    return data.data.data ?? [];
};

export const getBillingInvoice = async (invoiceId: number): Promise<BillingInvoice> => {
    const { data } = await http.get(`/api/client/billing/invoices/${invoiceId}`);

    return data.data;
};

export const payBillingInvoice = async (invoiceId: number): Promise<BillingInvoice> => {
    const { data } = await http.post(`/api/client/billing/invoices/${invoiceId}/pay`, { method: 'wallet' });

    return data.data;
};

export const startInvoiceCheckout = async (invoiceId: number, method: 'manual' | 'stripe') => {
    const { data } = await http.post(`/api/client/billing/invoices/${invoiceId}/pay`, { method });

    return data.data;
};

export const getInvoicePdfUrl = (invoiceId: number): string => `/api/client/billing/invoices/${invoiceId}/pdf`;
