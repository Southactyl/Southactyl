import React, { useState } from 'react';
import { Link } from 'react-router-dom';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import Button from '@/components/elements/Button';
import useSWR from 'swr';
import { getBillingInvoices, getInvoicePdfUrl, payBillingInvoice, startInvoiceCheckout } from '@/api/billing/invoices';
import useFlash from '@/plugins/useFlash';

export default () => {
    const { addFlash, clearFlashes, clearAndAddError } = useFlash();
    const [payingId, setPayingId] = useState<number | null>(null);
    const [gateway, setGateway] = useState<'manual' | 'stripe'>('manual');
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

    const onGatewayPay = async (invoiceId: number) => {
        clearFlashes('billing-invoices');
        setPayingId(invoiceId);
        try {
            const result = await startInvoiceCheckout(invoiceId, gateway);
            const redirectUrl = result?.checkout?.redirect_url as string | null | undefined;
            if (redirectUrl) {
                window.location.assign(redirectUrl);
                return;
            }
            addFlash({ key: 'billing-invoices', type: 'success', message: 'Payment initiation created. Finish it from your selected gateway/manual process.' });
            await mutate();
        } catch (error) {
            clearAndAddError({ key: 'billing-invoices', message: 'Unable to start gateway payment.' });
        }
        setPayingId(null);
    };

    return (
        <PageContentBlock title={'Billing Invoices'} showFlashKey={'billing-invoices'}>
            <div className={'grid grid-cols-1 gap-4'}>
                {invoices.length < 1 && (
                    <ContentBox title={'No Invoices'} showFlashes={false}>
                        <p>You have no invoices yet.</p>
                    </ContentBox>
                )}
                {invoices.map((invoice) => (
                    <ContentBox key={invoice.id} title={invoice.invoice_number} showFlashes={false}>
                        <p>Status: {invoice.status}</p>
                        <p>Total: {invoice.total} {invoice.currency}</p>
                        <p>Due: {invoice.amount_due} {invoice.currency}</p>
                        <div className={'flex items-center gap-3'}>
                            <a className={'text-blue-400'} href={getInvoicePdfUrl(invoice.id)} target={'_blank'} rel={'noreferrer'}>
                                Download PDF
                            </a>
                            <Link className={'text-blue-400'} to={`/account/billing/invoices/${invoice.id}`}>View Details</Link>
                        </div>
                        {invoice.amount_due > 0 && (
                            <div className={'mt-3 flex items-center gap-2'}>
                                <Button size={Button.Sizes.Small} isLoading={payingId === invoice.id} onClick={() => onPay(invoice.id)}>
                                    Pay From Wallet
                                </Button>
                                <select value={gateway} onChange={(e) => setGateway(e.currentTarget.value as 'manual' | 'stripe')}>
                                    <option value={'manual'}>Manual</option>
                                    <option value={'stripe'}>Stripe</option>
                                </select>
                                <Button size={Button.Sizes.Small} isLoading={payingId === invoice.id} onClick={() => onGatewayPay(invoice.id)}>
                                    Pay via Gateway
                                </Button>
                            </div>
                        )}
                    </ContentBox>
                ))}
            </div>
        </PageContentBlock>
    );
};
