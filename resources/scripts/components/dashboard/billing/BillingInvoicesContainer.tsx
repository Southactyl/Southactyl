import React, { useState } from 'react';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import Button from '@/components/elements/Button';
import useSWR from 'swr';
import { getBillingInvoices, payBillingInvoice } from '@/api/billing/invoices';
import useFlash from '@/plugins/useFlash';

export default () => {
    const { clearFlashes, clearAndAddError } = useFlash();
    const [payingId, setPayingId] = useState<number | null>(null);
    const { data: invoices = [], mutate } = useSWR('/billing/invoices', getBillingInvoices);

    const onPay = async (invoiceId: number) => {
        clearFlashes('billing-invoices');
        setPayingId(invoiceId);
        try {
            await payBillingInvoice(invoiceId);
            await mutate();
        } catch (error) {
            clearAndAddError({ key: 'billing-invoices', message: 'Unable to pay invoice from wallet.' });
        }
        setPayingId(null);
    };

    return (
        <PageContentBlock title={'Billing Invoices'} showFlashKey={'billing-invoices'}>
            <div className={'grid grid-cols-1 gap-4'}>
                {invoices.map((invoice) => (
                    <ContentBox key={invoice.id} title={invoice.invoice_number} showFlashes={false}>
                        <p>Status: {invoice.status}</p>
                        <p>Total: {invoice.total} {invoice.currency}</p>
                        <p>Due: {invoice.amount_due} {invoice.currency}</p>
                        {invoice.amount_due > 0 && (
                            <Button className={'mt-3'} size={Button.Sizes.Small} isLoading={payingId === invoice.id} onClick={() => onPay(invoice.id)}>
                                Pay From Wallet
                            </Button>
                        )}
                    </ContentBox>
                ))}
            </div>
        </PageContentBlock>
    );
};