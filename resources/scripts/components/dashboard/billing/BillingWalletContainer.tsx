import React, { useState } from 'react';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import Button from '@/components/elements/Button';
import Input from '@/components/elements/Input';
import useSWR from 'swr';
import { getBillingWallet, topupBillingWallet } from '@/api/billing/wallet';
import useFlash from '@/plugins/useFlash';

export default () => {
    const { addFlash, clearFlashes, clearAndAddError } = useFlash();
    const [amount, setAmount] = useState('1000');
    const [gateway, setGateway] = useState<'manual' | 'stripe'>('manual');
    const [isSubmitting, setIsSubmitting] = useState(false);
    const { data: wallet, mutate } = useSWR('/billing/wallet', getBillingWallet);

    const onTopup = async () => {
        clearFlashes('billing-wallet');
        setIsSubmitting(true);
        try {
            const result = await topupBillingWallet(Number(amount), gateway);
            if (result.checkout?.redirect_url) {
                window.location.assign(result.checkout.redirect_url);
                return;
            }
            const invoiceNumber = result.invoice?.invoice_number;
            if (invoiceNumber) {
                addFlash({ key: 'billing-wallet', type: 'success', message: `Top-up invoice ${invoiceNumber} created. Complete payment to credit your wallet.` });
            }
            await mutate();
        } catch (error) {
            clearAndAddError({ key: 'billing-wallet', message: 'Top-up failed.' });
        }
        setIsSubmitting(false);
    };

    return (
        <PageContentBlock title={'Billing Wallet'} showFlashKey={'billing-wallet'}>
            <ContentBox title={'Wallet Balance'}>
                <p>Balance: {wallet?.balance ?? 0} {wallet?.currency ?? ''}</p>
                <p>Locked: {wallet?.locked_balance ?? 0}</p>
                <div className={'mt-4 flex items-end gap-2'}>
                    <div>
                        <label>Top-up Amount</label>
                        <Input value={amount} onChange={(e) => setAmount(e.currentTarget.value)} />
                    </div>
                    <div>
                        <label>Gateway</label>
                        <select value={gateway} onChange={(e) => setGateway(e.currentTarget.value as 'manual' | 'stripe')}>
                            <option value={'manual'}>Manual</option>
                            <option value={'stripe'}>Stripe</option>
                        </select>
                    </div>
                    <Button isLoading={isSubmitting} onClick={onTopup}>Top Up</Button>
                </div>
            </ContentBox>
        </PageContentBlock>
    );
};
