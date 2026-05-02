import React from 'react';
import useSWR from 'swr';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import { getBillingServices } from '@/api/billing/services';

export default () => {
    const { data: services = [] } = useSWR('/billing/services', getBillingServices);

    return (
        <PageContentBlock title={'Billing Services'}>
            <div className={'grid grid-cols-1 gap-4'}>
                {services.map((service) => (
                    <ContentBox key={service.id} title={`Service #${service.id}`}>
                        <p>Product: {service.product?.name || '-'}</p>
                        <p>Status: {service.status}</p>
                        <p>Server: {service.server_id ?? '-'}</p>
                        <p>Next Renewal: {service.next_due_at ?? '-'}</p>
                    </ContentBox>
                ))}
            </div>
        </PageContentBlock>
    );
};