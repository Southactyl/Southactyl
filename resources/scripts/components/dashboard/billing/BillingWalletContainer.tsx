import React, { useMemo, useState } from 'react';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import Button from '@/components/elements/Button';
import Input from '@/components/elements/Input';
import Pagination from '@/components/elements/Pagination';
import useSWR from 'swr';
import { getBillingWallet, topupBillingWallet } from '@/api/billing/wallet';
import useFlash from '@/plugins/useFlash';

type Gateway = 'manual' | 'stripe';

type LedgerEntry = {
    id: number | string;
    type: string;
    description?: string | null;
    amount: number;
    balance_before: number;
    balance_after: number;
    invoice_id?: number | string | null;
    created_at: string;
};

type PaginatedLedger = {
    items?: LedgerEntry[];
    data?: LedgerEntry[];
    pagination?: unknown;
};

const formatMoney = (value: number | string | null | undefined, currency?: string) => {
    const amount = Number(value ?? 0);
    const code = currency || 'USD';

    try {
        return new Intl.NumberFormat('en', {
            style: 'currency',
            currency: code,
            maximumFractionDigits: 2,
        }).format(amount);
    } catch {
        return `${amount.toLocaleString()} ${currency || ''}`.trim();
    }
};

const formatDate = (value: string) => {
    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat('en', {
        year: 'numeric',
        month: 'short',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
    }).format(date);
};

const getLedgerItems = (ledger: LedgerEntry[] | PaginatedLedger | undefined): LedgerEntry[] => {
    if (Array.isArray(ledger)) return ledger;
    return ledger?.items || ledger?.data || [];
};

const hasPterodactylPagination = (ledger: LedgerEntry[] | PaginatedLedger | undefined): ledger is PaginatedLedger => {
    return !!ledger && !Array.isArray(ledger) && !!ledger.pagination;
};

const StatCard = ({
    label,
    value,
    helper,
    tone = 'default',
}: {
    label: string;
    value: string;
    helper: string;
    tone?: 'default' | 'success' | 'warning';
}) => (
    <div
        className={
            tone === 'success'
                ? 'rounded-2xl border border-green-500/20 bg-green-500/10 p-5'
                : tone === 'warning'
                ? 'rounded-2xl border border-yellow-500/20 bg-yellow-500/10 p-5'
                : 'rounded-2xl border border-neutral-700/70 bg-neutral-950/70 p-5'
        }
    >
        <p className={'text-xs font-bold uppercase tracking-[0.18em] text-neutral-500'}>{label}</p>
        <p className={'mt-2 text-2xl font-black tracking-tight text-white'}>{value}</p>
        <p className={'mt-1 text-xs leading-5 text-neutral-400'}>{helper}</p>
    </div>
);

const QuickAmount = ({
    value,
    active,
    onClick,
    currency,
}: {
    value: string;
    active: boolean;
    onClick: () => void;
    currency?: string;
}) => (
    <button
        type={'button'}
        onClick={onClick}
        className={
            active
                ? 'rounded-xl border border-indigo-400 bg-indigo-500 px-4 py-2 text-sm font-bold text-white shadow-lg shadow-indigo-500/20'
                : 'rounded-xl border border-neutral-700 bg-neutral-950 px-4 py-2 text-sm font-bold text-neutral-300 transition hover:border-indigo-400 hover:bg-indigo-500/10 hover:text-white'
        }
    >
        {formatMoney(Number(value), currency)}
    </button>
);

const GatewayCard = ({
    value,
    selected,
    title,
    description,
    onSelect,
}: {
    value: Gateway;
    selected: boolean;
    title: string;
    description: string;
    onSelect: (value: Gateway) => void;
}) => (
    <button
        type={'button'}
        onClick={() => onSelect(value)}
        className={
            selected
                ? 'w-full rounded-2xl border border-indigo-400 bg-indigo-500/15 p-4 text-left shadow-lg shadow-indigo-500/10'
                : 'w-full rounded-2xl border border-neutral-700 bg-neutral-950/70 p-4 text-left transition hover:border-indigo-400/70 hover:bg-neutral-900'
        }
    >
        <div className={'flex items-start justify-between gap-3'}>
            <div>
                <p className={'text-sm font-black text-white'}>{title}</p>
                <p className={'mt-1 text-xs leading-5 text-neutral-400'}>{description}</p>
            </div>
            <span
                className={
                    selected
                        ? 'mt-0.5 inline-flex h-5 w-5 items-center justify-center rounded-full bg-indigo-500 text-xs font-black text-white'
                        : 'mt-0.5 h-5 w-5 rounded-full border border-neutral-600'
                }
            >
                {selected ? '✓' : ''}
            </span>
        </div>
    </button>
);

const LedgerRow = ({ entry, currency }: { entry: LedgerEntry; currency: string }) => {
    const amountValue = Number(entry.amount);
    const isCredit = amountValue > 0;

    return (
        <div
            className={
                'grid grid-cols-1 gap-3 bg-neutral-950/40 px-4 py-4 transition hover:bg-neutral-900/80 md:grid-cols-12 md:items-center'
            }
        >
            <div className={'md:col-span-5'}>
                <div className={'flex items-start gap-3'}>
                    <span
                        className={
                            isCredit
                                ? 'mt-0.5 inline-flex h-8 w-8 items-center justify-center rounded-full bg-green-500/10 text-sm font-black text-green-400'
                                : 'mt-0.5 inline-flex h-8 w-8 items-center justify-center rounded-full bg-red-500/10 text-sm font-black text-red-400'
                        }
                    >
                        {isCredit ? '+' : '−'}
                    </span>
                    <div>
                        <p className={'text-sm font-black capitalize text-white'}>{entry.type}</p>
                        <p className={'mt-1 text-xs leading-5 text-neutral-400'}>
                            {entry.description || 'Wallet movement'}
                            {entry.invoice_id ? ` • invoice #${entry.invoice_id}` : ''}
                        </p>
                    </div>
                </div>
            </div>

            <div className={'md:col-span-2 md:text-right'}>
                <p className={isCredit ? 'text-sm font-black text-green-400' : 'text-sm font-black text-red-400'}>
                    {isCredit ? '+' : ''}
                    {formatMoney(amountValue, currency)}
                </p>
            </div>

            <div className={'md:col-span-3 md:text-right'}>
                <p className={'text-sm font-semibold text-neutral-200'}>
                    {formatMoney(entry.balance_before, currency)} → {formatMoney(entry.balance_after, currency)}
                </p>
            </div>

            <div className={'md:col-span-2 md:text-right'}>
                <p className={'text-xs font-semibold text-neutral-500'}>{formatDate(entry.created_at)}</p>
            </div>
        </div>
    );
};

export default () => {
    const { addFlash, clearFlashes, clearAndAddError } = useFlash();
    const [amount, setAmount] = useState('');
    const [gateway, setGateway] = useState<Gateway>('manual');
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [page, setPage] = useState(1);

    const { data, mutate } = useSWR(['/billing/wallet', page], () => getBillingWallet(page));

    const wallet = data?.wallet;
    const ledgerData = data?.ledger as LedgerEntry[] | PaginatedLedger | undefined;
    const ledger = getLedgerItems(ledgerData);
    const currency = wallet?.currency ?? 'USD';
    const minTopup = Math.max(1, Number(data?.topup?.min ?? 1));
    const maxTopup = Math.max(minTopup, Number(data?.topup?.max ?? minTopup));

    const numericAmount = Number(amount);
    const amountIsValid = Number.isFinite(numericAmount) && numericAmount >= minTopup && numericAmount <= maxTopup;

    const quickAmounts = useMemo(() => {
        const values = [minTopup, minTopup * 2, Math.round((minTopup + maxTopup) / 2), maxTopup]
            .map((v) => Math.max(minTopup, Math.min(maxTopup, v)))
            .filter((v, i, arr) => arr.indexOf(v) === i)
            .sort((a, b) => a - b);

        return values.map((v) => String(v));
    }, [minTopup, maxTopup]);

    React.useEffect(() => {
        if (!amount) {
            setAmount(String(minTopup));
        }
    }, [amount, minTopup]);

    const totals = useMemo(() => {
        const credits = ledger
            .filter((entry) => Number(entry.amount) > 0)
            .reduce((sum, entry) => sum + Number(entry.amount), 0);
        const debits = ledger
            .filter((entry) => Number(entry.amount) < 0)
            .reduce((sum, entry) => sum + Math.abs(Number(entry.amount)), 0);

        return { credits, debits };
    }, [ledger]);

    const onTopup = async () => {
        clearFlashes('billing-wallet');

        if (!amountIsValid) {
            clearAndAddError({
                key: 'billing-wallet',
                message: `Enter a valid top-up amount between ${formatMoney(minTopup, currency)} and ${formatMoney(maxTopup, currency)}.`,
            });
            return;
        }

        setIsSubmitting(true);

        try {
            const result = await topupBillingWallet(numericAmount, gateway);

            if (result.checkout?.redirect_url) {
                window.location.assign(result.checkout.redirect_url);
                return;
            }

            const invoiceNumber = result.invoice?.invoice_number;

            if (invoiceNumber) {
                addFlash({
                    key: 'billing-wallet',
                    type: 'success',
                    message: `Top-up invoice ${invoiceNumber} created. Complete payment to credit your wallet.`,
                });
            } else {
                addFlash({ key: 'billing-wallet', type: 'success', message: 'Wallet top-up request created.' });
            }

            setPage(1);
            await mutate();
        } catch (error) {
            clearAndAddError({ key: 'billing-wallet', message: 'Top-up failed.' });
        } finally {
            setIsSubmitting(false);
        }
    };

    return (
        <PageContentBlock title={'Billing Wallet'} showFlashKey={'billing-wallet'}>
            <div className={'space-y-6'}>
                <div
                    className={
                        'overflow-hidden rounded-3xl border border-neutral-700/70 bg-neutral-900 shadow-2xl shadow-black/20'
                    }
                >
                    <div
                        className={
                            'relative overflow-hidden border-b border-neutral-700/70 bg-gradient-to-br from-neutral-900 via-neutral-900 to-indigo-950/80 p-6'
                        }
                    >
                        <div
                            className={'absolute -right-12 -top-12 h-48 w-48 rounded-full bg-indigo-500/25 blur-3xl'}
                        />
                        <div className={'absolute right-28 top-10 h-24 w-24 rounded-full bg-cyan-500/10 blur-2xl'} />

                        <div className={'relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between'}>
                            <div>
                                <p className={'text-xs font-black uppercase tracking-[0.22em] text-indigo-300'}>
                                    Account credit
                                </p>
                                <h1 className={'mt-2 text-3xl font-black tracking-tight text-white'}>Billing Wallet</h1>
                                <p className={'mt-2 max-w-2xl text-sm leading-6 text-neutral-300'}>
                                    Add funds, track locked balance, and audit every wallet movement.
                                </p>
                            </div>

                            <div
                                className={
                                    'rounded-2xl border border-indigo-400/20 bg-indigo-500/10 px-5 py-4 text-right'
                                }
                            >
                                <p className={'text-xs font-bold uppercase tracking-[0.18em] text-indigo-200'}>
                                    Available balance
                                </p>
                                <p className={'mt-1 text-3xl font-black text-white'}>
                                    {formatMoney(wallet?.balance, currency)}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div className={'grid grid-cols-1 gap-6 p-6 xl:grid-cols-12'}>
                        <aside className={'space-y-4 xl:col-span-4'}>
                            <StatCard
                                label={'Available'}
                                value={formatMoney(wallet?.balance, currency)}
                                helper={'Funds available for invoices, renewals, and eligible charges.'}
                                tone={'success'}
                            />
                            <StatCard
                                label={'Locked'}
                                value={formatMoney(wallet?.locked_balance, currency)}
                                helper={'Funds reserved for pending billing operations.'}
                                tone={Number(wallet?.locked_balance ?? 0) > 0 ? 'warning' : 'default'}
                            />
                            <StatCard
                                label={'Page credited'}
                                value={formatMoney(totals.credits, currency)}
                                helper={'Positive ledger movements on the current page.'}
                            />
                            <StatCard
                                label={'Page spent'}
                                value={formatMoney(totals.debits, currency)}
                                helper={'Negative ledger movements on the current page.'}
                            />
                        </aside>

                        <main className={'space-y-6 xl:col-span-8'}>
                            <ContentBox title={'Top Up Wallet'}>
                                <div className={'grid grid-cols-1 gap-5 lg:grid-cols-12'}>
                                    <div className={'lg:col-span-7'}>
                                        <label className={'mb-2 block text-sm font-bold text-neutral-100'}>
                                            Top-up Amount
                                        </label>
                                        <Input
                                            type={'number'}
                                            min={String(minTopup)}
                                            max={String(maxTopup)}
                                            value={amount}
                                            onChange={(e) => setAmount(e.currentTarget.value)}
                                            placeholder={String(minTopup)}
                                        />
                                        {!amountIsValid && amount.length > 0 && (
                                            <p className={'mt-2 text-xs font-semibold text-red-400'}>
                                                Amount must be between {formatMoney(minTopup, currency)} and {formatMoney(maxTopup, currency)}.
                                            </p>
                                        )}
                                        <p className={'mt-2 text-xs font-semibold text-neutral-400'}>
                                            Minimum: {formatMoney(minTopup, currency)} • Maximum: {formatMoney(maxTopup, currency)}
                                        </p>

                                        <div className={'mt-4 flex flex-wrap gap-2'}>
                                            {quickAmounts.map((value) => (
                                                <QuickAmount
                                                    key={value}
                                                    value={value}
                                                    currency={currency}
                                                    active={amount === value}
                                                    onClick={() => setAmount(value)}
                                                />
                                            ))}
                                        </div>
                                    </div>

                                    <div className={'lg:col-span-5'}>
                                        <label className={'mb-2 block text-sm font-bold text-neutral-100'}>
                                            Payment Gateway
                                        </label>
                                        <div className={'space-y-3'}>
                                            <GatewayCard
                                                value={'manual'}
                                                selected={gateway === 'manual'}
                                                title={'Manual Invoice'}
                                                description={
                                                    'Creates an invoice to pay manually. Best for bank transfer or admin-reviewed payments.'
                                                }
                                                onSelect={setGateway}
                                            />
                                            <GatewayCard
                                                value={'stripe'}
                                                selected={gateway === 'stripe'}
                                                title={'Stripe Checkout'}
                                                description={
                                                    'Redirects to Stripe checkout when the gateway returns a payment URL.'
                                                }
                                                onSelect={setGateway}
                                            />
                                        </div>
                                    </div>
                                </div>

                                <div
                                    className={
                                        'mt-6 flex flex-col gap-3 rounded-2xl border border-neutral-700/70 bg-neutral-950/70 p-4 sm:flex-row sm:items-center sm:justify-between'
                                    }
                                >
                                    <div>
                                        <p className={'text-sm font-bold text-white'}>
                                            Top up {amountIsValid ? formatMoney(numericAmount, currency) : 'wallet'} via{' '}
                                            {gateway === 'stripe' ? 'Stripe' : 'manual invoice'}
                                        </p>
                                        <p className={'mt-1 text-xs leading-5 text-neutral-400'}>
                                            Funds are credited after successful payment or invoice reconciliation.
                                        </p>
                                    </div>
                                    <Button
                                        isLoading={isSubmitting}
                                        disabled={!amountIsValid || isSubmitting}
                                        onClick={onTopup}
                                    >
                                        Top Up Wallet
                                    </Button>
                                </div>
                            </ContentBox>

                            <ContentBox title={'Wallet Ledger'}>
                                {ledger.length < 1 ? (
                                    <div
                                        className={
                                            'rounded-2xl border border-dashed border-neutral-700 bg-neutral-950/60 p-8 text-center'
                                        }
                                    >
                                        <p className={'text-base font-bold text-white'}>No wallet movements yet.</p>
                                        <p className={'mt-2 text-sm text-neutral-400'}>
                                            Top up your wallet and transactions will appear here.
                                        </p>
                                    </div>
                                ) : (
                                    <div className={'overflow-hidden rounded-2xl border border-neutral-700/70'}>
                                        <div
                                            className={
                                                'hidden grid-cols-12 gap-3 border-b border-neutral-700/70 bg-neutral-950/80 px-4 py-3 text-xs font-black uppercase tracking-[0.14em] text-neutral-500 md:grid'
                                            }
                                        >
                                            <div className={'col-span-5'}>Movement</div>
                                            <div className={'col-span-2 text-right'}>Amount</div>
                                            <div className={'col-span-3 text-right'}>Balance</div>
                                            <div className={'col-span-2 text-right'}>Date</div>
                                        </div>

                                        <div className={'divide-y divide-neutral-800'}>
                                            {hasPterodactylPagination(ledgerData) ? (
                                                <Pagination data={ledgerData} onPageSelect={setPage}>
                                                    {(entry: LedgerEntry) => (
                                                        <LedgerRow key={entry.id} entry={entry} currency={currency} />
                                                    )}
                                                </Pagination>
                                            ) : (
                                                ledger.map((entry) => (
                                                    <LedgerRow key={entry.id} entry={entry} currency={currency} />
                                                ))
                                            )}
                                        </div>
                                    </div>
                                )}
                            </ContentBox>
                        </main>
                    </div>
                </div>
            </div>
        </PageContentBlock>
    );
};
