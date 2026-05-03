import React, { useState } from 'react';
import useSWR from 'swr';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import Input from '@/components/elements/Input';
import Button from '@/components/elements/Button';
import useFlash from '@/plugins/useFlash';
import {
    createBillingPaymentMethod,
    deleteBillingPaymentMethod,
    getBillingPaymentMethods,
} from '@/api/billing/paymentMethods';

export default () => {
    const { clearFlashes, clearAndAddError, addFlash } = useFlash();
    const { data: methods = [], mutate } = useSWR('/billing/payment-methods', getBillingPaymentMethods);
    const [gateway, setGateway] = useState<'stripe' | 'manual'>('stripe');
    const [methodId, setMethodId] = useState('');
    const [brand, setBrand] = useState('');
    const [last4, setLast4] = useState('');
    const [month, setMonth] = useState('');
    const [year, setYear] = useState('');
    const [isDefault, setIsDefault] = useState(true);
    const [loading, setLoading] = useState(false);
    const [deletingId, setDeletingId] = useState<number | null>(null);

    const createMethod = async () => {
        clearFlashes('billing-payment-methods');
        if (!methodId.trim()) {
            clearAndAddError({ key: 'billing-payment-methods', message: 'Gateway Method ID is required.' });
            return;
        }
        setLoading(true);
        try {
            await createBillingPaymentMethod({
                gateway,
                gateway_method_id: methodId.trim(),
                brand: brand.trim() || undefined,
                last4: last4.trim() || undefined,
                expiry_month: month.trim() || undefined,
                expiry_year: year.trim() || undefined,
                is_default: isDefault,
            });
            setMethodId('');
            setBrand('');
            setLast4('');
            setMonth('');
            setYear('');
            await mutate();
            addFlash({ key: 'billing-payment-methods', type: 'success', message: 'Payment method saved.' });
        } catch (error) {
            clearAndAddError({ key: 'billing-payment-methods', message: 'Unable to save payment method.' });
        } finally {
            setLoading(false);
        }
    };

    const removeMethod = async (id: number) => {
        clearFlashes('billing-payment-methods');
        setDeletingId(id);
        try {
            await deleteBillingPaymentMethod(id);
            await mutate();
            addFlash({ key: 'billing-payment-methods', type: 'success', message: 'Payment method removed.' });
        } catch (error) {
            clearAndAddError({ key: 'billing-payment-methods', message: 'Unable to remove payment method.' });
        } finally {
            setDeletingId(null);
        }
    };

    return (
        <PageContentBlock title={'Billing Payment Methods'} showFlashKey={'billing-payment-methods'}>
            <div className={'grid grid-cols-1 gap-4'}>
                <ContentBox title={'Saved Methods'} showFlashes={false}>
                    {methods.length < 1 && <p>No saved payment methods.</p>}
                    {methods.map((method) => (
                        <div key={method.id} className={'flex items-center justify-between py-2 border-b border-gray-700'}>
                            <div>
                                <p>{method.gateway.toUpperCase()} {method.brand ? `- ${method.brand}` : ''}</p>
                                <p className={'text-sm text-neutral-400'}>
                                    {method.last4 ? `**** ${method.last4}` : method.gateway_method_id}
                                    {method.expiry_month && method.expiry_year ? ` - ${method.expiry_month}/${method.expiry_year}` : ''}
                                    {method.is_default ? ' - default' : ''}
                                </p>
                            </div>
                            <Button size={'small'} color={'red'} isLoading={deletingId === method.id} onClick={() => removeMethod(method.id)}>
                                Remove
                            </Button>
                        </div>
                    ))}
                </ContentBox>

                <ContentBox title={'Add Payment Method'} showFlashes={false}>
                    <div className={'grid grid-cols-1 md:grid-cols-2 gap-3'}>
                        <div>
                            <label>Gateway</label>
                            <select value={gateway} onChange={(e) => setGateway(e.currentTarget.value as 'stripe' | 'manual')}>
                                <option value={'stripe'}>Stripe</option>
                                <option value={'manual'}>Manual</option>
                            </select>
                        </div>
                        <div>
                            <label>Gateway Method ID</label>
                            <Input value={methodId} onChange={(e) => setMethodId(e.currentTarget.value)} />
                        </div>
                        <div>
                            <label>Brand</label>
                            <Input value={brand} onChange={(e) => setBrand(e.currentTarget.value)} />
                        </div>
                        <div>
                            <label>Last 4</label>
                            <Input value={last4} onChange={(e) => setLast4(e.currentTarget.value.replace(/\D/g, '').slice(0, 4))} maxLength={4} />
                        </div>
                        <div>
                            <label>Expiry Month</label>
                            <Input value={month} onChange={(e) => setMonth(e.currentTarget.value.replace(/\D/g, '').slice(0, 2))} maxLength={2} />
                        </div>
                        <div>
                            <label>Expiry Year</label>
                            <Input value={year} onChange={(e) => setYear(e.currentTarget.value.replace(/\D/g, '').slice(0, 4))} maxLength={4} />
                        </div>
                        <div className={'md:col-span-2 flex items-center gap-2'}>
                            <input id={'billing-method-default'} type={'checkbox'} checked={isDefault} onChange={(e) => setIsDefault(e.currentTarget.checked)} />
                            <label htmlFor={'billing-method-default'}>Set as default</label>
                        </div>
                        <div className={'md:col-span-2'}>
                            <Button isLoading={loading} onClick={createMethod}>Save Payment Method</Button>
                        </div>
                    </div>
                </ContentBox>
            </div>
        </PageContentBlock>
    );
};
