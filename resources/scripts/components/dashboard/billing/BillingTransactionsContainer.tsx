import React from 'react';
import useSWR from 'swr';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import { getBillingTransactions } from '@/api/billing/transactions';

export default () => {
    const { data: transactions = [] } = useSWR('/billing/transactions', getBillingTransactions);

    return (
        <PageContentBlock title={'Billing Transactions'}>
            <div className={'grid grid-cols-1 gap-4'}>
                {transactions.length < 1 && (
                    <ContentBox title={'No Transactions'} showFlashes={false}>
                        <p>No payment transactions recorded yet.</p>
                    </ContentBox>
                )}
                {transactions.map((tx) => (
                    <ContentBox key={tx.id} title={`Transaction #${tx.id}`}>
                        <p>Type: {tx.type}</p>
                        <p>Status: {tx.status}</p>
                        <p>Amount: {tx.amount} {tx.currency}</p>
                        <p>Gateway: {tx.gateway ?? '-'}</p>
                        <p>When: {tx.created_at}</p>
                    </ContentBox>
                ))}
            </div>
        </PageContentBlock>
    );
};
