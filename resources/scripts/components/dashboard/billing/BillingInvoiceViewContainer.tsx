import React, { useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import useSWR from 'swr';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import Button from '@/components/elements/Button';
import useFlash from '@/plugins/useFlash';
import { getBillingInvoice, getInvoicePdfUrl, payBillingInvoice, startInvoiceCheckout } from '@/api/billing/invoices';

export default () => {
    const { id } = useParams<{ id: string }>();
    const invoiceId = Number(id || 0);
    const { addFlash, clearFlashes, clearAndAddError } = useFlash();
    const [gateway, setGateway] = useState<'manual' | 'stripe'>('manual');
    const [loading, setLoading] = useState(false);
    const { data: invoice, error, mutate } = useSWR(invoiceId > 0 ? ['/billing/invoice', invoiceId] : null, () => getBillingInvoice(invoiceId));

    const onPayWallet = async () => {
        clearFlashes('billing-invoice-view');
        setLoading(true);
        try {
            await payBillingInvoice(invoiceId);
            await mutate();
        } catch (error) {
            clearAndAddError({ key: 'billing-invoice-view', message: 'Unable to pay invoice from wallet.' });
        } finally {
            setLoading(false);
        }
    };

    const onPayGateway = async () => {
        clearFlashes('billing-invoice-view');
        setLoading(true);
        try {
            const result = await startInvoiceCheckout(invoiceId, gateway);
            const redirectUrl = result?.checkout?.redirect_url as string | null | undefined;
            if (redirectUrl) {
                window.location.assign(redirectUrl);
                return;
            }
            addFlash({ key: 'billing-invoice-view', type: 'success', message: 'Payment initiated. Complete it via selected gateway/manual process.' });
            await mutate();
        } catch (error) {
            clearAndAddError({ key: 'billing-invoice-view', message: 'Unable to start gateway payment.' });
        } finally {
            setLoading(false);
        }
    };

    if (!invoiceId || Number.isNaN(invoiceId)) {
        return (
            <PageContentBlock title={'Invoice'} showFlashKey={'billing-invoice-view'}>
                <ContentBox title={'Invalid Invoice'}>The invoice ID is invalid.</ContentBox>
            </PageContentBlock>
        );
    }

    if (error) {
        return (
            <PageContentBlock title={'Invoice'} showFlashKey={'billing-invoice-view'}>
                <ContentBox title={'Unable to Load Invoice'}>
                    <p>The invoice could not be loaded or you do not have access to it.</p>
                    <Link className={'text-blue-400'} to={'/account/billing/invoices'}>Back to invoices</Link>
                </ContentBox>
            </PageContentBlock>
        );
    }

    if (!invoice) {
        return (
            <PageContentBlock title={'Invoice'} showFlashKey={'billing-invoice-view'}>
                <ContentBox title={'Loading'}>Loading invoice...</ContentBox>
            </PageContentBlock>
        );
    }

    return (
        <PageContentBlock title={`Invoice ${invoice.invoice_number}`} showFlashKey={'billing-invoice-view'}>
            <ContentBox title={'Summary'}>
                <p>Status: {invoice.status}</p>
                <p>Total: {invoice.total} {invoice.currency}</p>
                <p>Amount Due: {invoice.amount_due} {invoice.currency}</p>
                <p>Due At: {invoice.due_at || '-'}</p>
                <div className={'mt-3 flex items-center gap-2'}>
                    <a className={'text-blue-400'} href={getInvoicePdfUrl(invoice.id)} target={'_blank'} rel={'noreferrer'}>Download PDF</a>
                    <Link className={'text-blue-400'} to={'/account/billing/invoices'}>Back to invoices</Link>
                </div>
            </ContentBox>
            <ContentBox title={'Line Items'} className={'mt-4'}>
                {invoice.items.length < 1 && <p>No line items.</p>}
                {invoice.items.map((item) => (
                    <div key={item.id} className={'py-2 border-b border-gray-700'}>
                        <p>{item.description}</p>
                        <p className={'text-sm text-neutral-400'}>{item.quantity} × {item.unit_price} = {item.total}</p>
                    </div>
                ))}
            </ContentBox>
            {invoice.amount_due > 0 && (
                <ContentBox title={'Pay Invoice'} className={'mt-4'}>
                    <div className={'flex items-center gap-2 flex-wrap'}>
                        <Button isLoading={loading} onClick={onPayWallet}>Pay From Wallet</Button>
                        <select value={gateway} onChange={(e) => setGateway(e.currentTarget.value as 'manual' | 'stripe')}>
                            <option value={'manual'}>Manual</option>
                            <option value={'stripe'}>Stripe</option>
                        </select>
                        <Button isLoading={loading} onClick={onPayGateway}>Pay via Gateway</Button>
                    </div>
                </ContentBox>
            )}
        </PageContentBlock>
    );
};
