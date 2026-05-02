import React, { useState } from 'react';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import Button from '@/components/elements/Button';
import useSWR from 'swr';
import { checkoutBillingPrice, getBillingProducts } from '@/api/billing/products';
import useFlash from '@/plugins/useFlash';

export default () => {
    const { clearFlashes, clearAndAddError } = useFlash();
    const [isBuying, setIsBuying] = useState<number | null>(null);
    const { data: products = [], mutate } = useSWR('/billing/products', getBillingProducts);

    const onBuy = async (priceId: number) => {
        clearFlashes('billing-store');
        setIsBuying(priceId);
        try {
            await checkoutBillingPrice(priceId);
            await mutate();
        } catch (error) {
            clearAndAddError({ key: 'billing-store', message: 'Checkout failed. Please try again.' });
        }
        setIsBuying(null);
    };

    return (
        <PageContentBlock title={'Billing Store'} showFlashKey={'billing-store'}>
            <div className={'grid grid-cols-1 md:grid-cols-2 gap-4'}>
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