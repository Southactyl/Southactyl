import React, { useState } from 'react';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import Button from '@/components/elements/Button';
import useSWR from 'swr';
import { checkoutBillingPrice, getBillingProducts } from '@/api/billing/products';
import useFlash from '@/plugins/useFlash';

export default () => {
    const { addFlash, clearFlashes, clearAndAddError } = useFlash();
    const [isBuying, setIsBuying] = useState<number | null>(null);
    const [gateway, setGateway] = useState<'manual' | 'stripe'>('manual');
    const { data: products = [], mutate } = useSWR('/billing/products', getBillingProducts);

    const onBuy = async (priceId: number) => {
        clearFlashes('billing-store');
        setIsBuying(priceId);
        try {
            const result = await checkoutBillingPrice(priceId, gateway);
            const redirectUrl = result?.checkout?.redirect_url as string | null | undefined;
            if (redirectUrl) {
                window.location.assign(redirectUrl);
                return;
            }
            const invoiceNumber = result?.invoice?.invoice_number as string | undefined;
            if (invoiceNumber) {
                addFlash({ key: 'billing-store', type: 'success', message: `Order created: invoice ${invoiceNumber}. Complete payment from Billing Invoices.` });
            }
            await mutate();
        } catch (error) {
            clearAndAddError({ key: 'billing-store', message: 'Checkout failed. Please try again.' });
        }
        setIsBuying(null);
    };

    return (
        <PageContentBlock title={'Billing Store'} showFlashKey={'billing-store'}>
            <div className={'mb-4 flex items-center gap-3'}>
                <span>Gateway:</span>
                <select value={gateway} onChange={(e) => setGateway(e.currentTarget.value as 'manual' | 'stripe')}>
                    <option value={'manual'}>Manual</option>
                    <option value={'stripe'}>Stripe</option>
                </select>
            </div>
            <div className={'grid grid-cols-1 md:grid-cols-2 gap-4'}>
                {products.length < 1 && (
                    <ContentBox title={'No Products'} showFlashes={false}>
                        <p>No products are currently available in the store.</p>
                    </ContentBox>
                )}
                {products.map((product) => (
                    <ContentBox key={product.id} title={product.name} showFlashes={false}>
                        <p>{product.description || 'No description.'}</p>
                        <p className={'mt-2'}>Type: {product.type}</p>
                        <div className={'mt-3 flex flex-col gap-2'}>
                            {product.prices.map((price) => (
                                <div key={price.id} className={'flex items-center justify-between'}>
                                    <span>
                                        {price.amount} {price.currency}
                                        {price.interval_unit ? ` / ${price.interval_count || 1} ${price.interval_unit}` : ''}
                                    </span>
                                    <Button size={Button.Sizes.Small} isLoading={isBuying === price.id} onClick={() => onBuy(price.id)}>
                                        Buy
                                    </Button>
                                </div>
                            ))}
                        </div>
                    </ContentBox>
                ))}
            </div>
        </PageContentBlock>
    );
};
