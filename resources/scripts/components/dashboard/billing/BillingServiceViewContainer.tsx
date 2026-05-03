import React, { useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import useSWR from 'swr';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import Button from '@/components/elements/Button';
import useFlash from '@/plugins/useFlash';
import { cancelBillingService, getBillingService, renewBillingService } from '@/api/billing/services';

export default () => {
    const { id } = useParams<{ id: string }>();
    const serviceId = Number(id || 0);
    const { clearFlashes, clearAndAddError, addFlash } = useFlash();
    const [loading, setLoading] = useState(false);
    const { data: service, error, mutate } = useSWR(serviceId > 0 ? ['/billing/service', serviceId] : null, () => getBillingService(serviceId));

    const onCancel = async () => {
        clearFlashes('billing-service-view');
        setLoading(true);
        try {
            await cancelBillingService(serviceId);
            await mutate();
            addFlash({ key: 'billing-service-view', type: 'success', message: 'Service cancelled.' });
        } catch (error) {
            clearAndAddError({ key: 'billing-service-view', message: 'Unable to cancel service.' });
        } finally {
            setLoading(false);
        }
    };

    const onRenew = async () => {
        clearFlashes('billing-service-view');
        setLoading(true);
        try {
            await renewBillingService(serviceId);
            await mutate();
            addFlash({ key: 'billing-service-view', type: 'success', message: 'Renewal invoice created.' });
        } catch (error) {
            clearAndAddError({ key: 'billing-service-view', message: 'Unable to create renewal invoice.' });
        } finally {
            setLoading(false);
        }
    };

    if (!serviceId || Number.isNaN(serviceId)) {
        return (
            <PageContentBlock title={'Service'} showFlashKey={'billing-service-view'}>
                <ContentBox title={'Invalid Service'}>The service ID is invalid.</ContentBox>
            </PageContentBlock>
        );
    }

    if (error) {
        return (
            <PageContentBlock title={'Service'} showFlashKey={'billing-service-view'}>
                <ContentBox title={'Unable to Load Service'}>
                    <p>The service could not be loaded or you do not have access to it.</p>
                    <Link className={'text-blue-400'} to={'/account/billing/services'}>Back to services</Link>
                </ContentBox>
            </PageContentBlock>
        );
    }

    if (!service) {
        return (
            <PageContentBlock title={'Service'} showFlashKey={'billing-service-view'}>
                <ContentBox title={'Loading'}>Loading service...</ContentBox>
            </PageContentBlock>
        );
    }

    return (
        <PageContentBlock title={`Service #${service.id}`} showFlashKey={'billing-service-view'}>
            <ContentBox title={'Summary'}>
                <p>Product: {service.product?.name || '-'}</p>
                <p>Status: {service.status}</p>
                <p>Server: {service.server_id ?? '-'}</p>
                <p>Next Renewal: {service.next_due_at ?? '-'}</p>
                {service.meta?.provisioning_error && <p className={'text-red-500'}>Provisioning error: {service.meta.provisioning_error}</p>}
                <div className={'mt-3 flex items-center gap-2'}>
                    <Link className={'text-blue-400'} to={'/account/billing/services'}>Back to services</Link>
                    {service.invoice_id ? <Link className={'text-blue-400'} to={`/account/billing/invoices/${service.invoice_id}`}>View Invoice</Link> : null}
                </div>
            </ContentBox>
            <ContentBox title={'Actions'} className={'mt-4'}>
                <div className={'flex items-center gap-2'}>
                    <Button isLoading={loading} onClick={onRenew}>Renew</Button>
                    <Button color={'red'} isLoading={loading} onClick={onCancel}>Cancel</Button>
                </div>
            </ContentBox>
        </PageContentBlock>
    );
};
