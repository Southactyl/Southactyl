import React from 'react';
import { useState } from 'react';
import { Link } from 'react-router-dom';
import useSWR from 'swr';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import Button from '@/components/elements/Button';
import useFlash from '@/plugins/useFlash';
import { cancelBillingService, getBillingServices, renewBillingService } from '@/api/billing/services';

export default () => {
    const { clearFlashes, clearAndAddError } = useFlash();
    const [workingId, setWorkingId] = useState<number | null>(null);
    const { data: services = [], mutate } = useSWR('/billing/services', getBillingServices);

    const onCancel = async (serviceId: number) => {
        clearFlashes('billing-services');
        setWorkingId(serviceId);
        try {
            await cancelBillingService(serviceId);
            await mutate();
        } catch (error) {
            clearAndAddError({ key: 'billing-services', message: 'Unable to cancel service.' });
        } finally {
            setWorkingId(null);
        }
    };

    const onRenew = async (serviceId: number) => {
        clearFlashes('billing-services');
        setWorkingId(serviceId);
        try {
            await renewBillingService(serviceId);
            await mutate();
        } catch (error) {
            clearAndAddError({ key: 'billing-services', message: 'Unable to generate renewal invoice.' });
        } finally {
            setWorkingId(null);
        }
    };

    return (
        <PageContentBlock title={'Billing Services'} showFlashKey={'billing-services'}>
            <div className={'grid grid-cols-1 gap-4'}>
                {services.length < 1 && (
                    <ContentBox title={'No Services'} showFlashes={false}>
                        <p>You do not have any billing services yet. Visit the Billing Store to purchase one.</p>
                    </ContentBox>
                )}
                {services.map((service) => (
                    <ContentBox key={service.id} title={`Service #${service.id}`}>
                        <p>Product: {service.product?.name || '-'}</p>
                        <p>Status: {service.status}</p>
                        <p>Server: {service.server_id ?? '-'}</p>
                        <p>Next Renewal: {service.next_due_at ?? '-'}</p>
                        {service.meta?.provisioning_error && <p className={'text-red-500 mt-2'}>Provisioning error: {service.meta.provisioning_error}</p>}
                        <Link className={'text-blue-400 mt-2 inline-block'} to={`/account/billing/services/${service.id}`}>View Details</Link>
                        <div className={'mt-3 flex items-center gap-2'}>
                            <Button size={Button.Sizes.Small} isLoading={workingId === service.id} onClick={() => onRenew(service.id)}>
                                Renew
                            </Button>
                            <Button size={Button.Sizes.Small} color={'red'} isLoading={workingId === service.id} onClick={() => onCancel(service.id)}>
                                Cancel
                            </Button>
                        </div>
                    </ContentBox>
                ))}
            </div>
        </PageContentBlock>
    );
};
