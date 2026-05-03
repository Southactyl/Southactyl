import React from 'react';
import { Link } from 'react-router-dom';
import useSWR from 'swr';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import { getBillingWallet } from '@/api/billing/wallet';
import { getBillingInvoices } from '@/api/billing/invoices';
import { getBillingServices } from '@/api/billing/services';
import { getBillingTransactions } from '@/api/billing/transactions';

export default () => {
    const { data: wallet } = useSWR('/billing/wallet', getBillingWallet);
    const { data: invoices = [] } = useSWR('/billing/invoices', getBillingInvoices);
    const { data: services = [] } = useSWR('/billing/services', getBillingServices);
    const { data: transactions = [] } = useSWR('/billing/transactions', getBillingTransactions);

    const unpaid = invoices.filter((i) => i.amount_due > 0);
    const activeServices = services.filter((s) => s.status === 'active');
    const nextRenewal = services
        .filter((s) => !!s.next_due_at)
        .sort((a, b) => String(a.next_due_at).localeCompare(String(b.next_due_at)))[0];

    return (
        <PageContentBlock title={'Billing Overview'}>
            <div className={'grid grid-cols-1 md:grid-cols-3 gap-4'}>
                <ContentBox title={'Wallet'} showFlashes={false}>
                    <p>Balance: {wallet?.balance ?? 0} {wallet?.currency ?? ''}</p>
                    <p>Locked: {wallet?.locked_balance ?? 0}</p>
                    <Link className={'text-blue-400 mt-2 inline-block'} to={'/account/billing/wallet'}>Manage wallet</Link>
                </ContentBox>
                <ContentBox title={'Invoices'} showFlashes={false}>
                    <p>Unpaid: {unpaid.length}</p>
                    <p>Total due: {unpaid.reduce((sum, i) => sum + i.amount_due, 0)}</p>
                    <Link className={'text-blue-400 mt-2 inline-block'} to={'/account/billing/invoices'}>Open invoices</Link>
                </ContentBox>
                <ContentBox title={'Services'} showFlashes={false}>
                    <p>Active: {activeServices.length}</p>
                    <p>Next renewal: {nextRenewal?.next_due_at ?? '-'}</p>
                    <Link className={'text-blue-400 mt-2 inline-block'} to={'/account/billing/services'}>View services</Link>
                </ContentBox>
            </div>

            <div className={'mt-4 grid grid-cols-1 md:grid-cols-2 gap-4'}>
                <ContentBox title={'Recent Transactions'} showFlashes={false}>
                    {transactions.slice(0, 5).map((tx) => (
                        <div key={tx.id} className={'py-2 border-b border-gray-700'}>
                            <p>{tx.type} • {tx.status}</p>
                            <p className={'text-sm text-neutral-400'}>{tx.amount} • {tx.created_at}</p>
                        </div>
                    ))}
                    {transactions.length < 1 && <p>No transactions yet.</p>}
                    <Link className={'text-blue-400 mt-2 inline-block'} to={'/account/billing/transactions'}>All transactions</Link>
                </ContentBox>
                <ContentBox title={'Quick Actions'} showFlashes={false}>
                    <div className={'flex flex-col gap-2'}>
                        <Link className={'text-blue-400'} to={'/account/billing/store'}>Buy a service</Link>
                        <Link className={'text-blue-400'} to={'/account/billing/payment-methods'}>Manage payment methods</Link>
                        <Link className={'text-blue-400'} to={'/account/billing/profile'}>Update billing profile</Link>
                    </div>
                </ContentBox>
            </div>
        </PageContentBlock>
    );
};
