import React from 'react';
import { Link } from 'react-router-dom';
import useSWR from 'swr';
import ContentContainer from '@/components/elements/ContentContainer';
import ContentBox from '@/components/elements/ContentBox';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { getBillingServices } from '@/api/billing/services';
import { ServerContext } from '@/state/server';

export default () => {
    const serverId = ServerContext.useStoreState((state) => state.server.data?.id);
    const { data: services = [] } = useSWR(serverId ? ['/server/billing', serverId] : null, () =>
        getBillingServices(serverId)
    );

    return (
        <ServerContentBlock title={'Billing'} showFlashKey={'server-billing'}>
            <ContentContainer>
                <ContentBox title={'Server Billing'}>
                    {services.length < 1 && <p>No billing service is currently linked to this server.</p>}
                    {services.map((service) => (
                        <div key={service.id} className={'py-2 border-b border-gray-700'}>
                            <p>
                                Service #{service.id} • {service.status}
                            </p>
                            <p className={'text-sm text-neutral-400'}>
                                Product: {service.product?.name || '-'} • Next renewal: {service.next_due_at ?? '-'}
                            </p>
                            {service.invoice_id ? (
                                <Link
                                    className={'text-blue-400 text-sm'}
                                    to={`/account/billing/invoices/${service.invoice_id}`}
                                >
                                    View invoice
                                </Link>
                            ) : null}
                            {service.meta?.provisioning_error ? (
                                <p className={'text-red-500 text-sm mt-1'}>
                                    Provisioning error: {service.meta.provisioning_error}
                                </p>
                            ) : null}
                        </div>
                    ))}
                    <div className={'mt-3'}>
                        <Link className={'text-blue-400'} to={'/account/billing/services'}>
                            Open all billing services
                        </Link>
                    </div>
                </ContentBox>
            </ContentContainer>
        </ServerContentBlock>
    );
};
