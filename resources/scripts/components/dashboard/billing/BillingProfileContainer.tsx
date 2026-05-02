import React, { useState } from 'react';
import useSWR from 'swr';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import Input from '@/components/elements/Input';
import Button from '@/components/elements/Button';
import { getBillingProfile, updateBillingProfile } from '@/api/billing/profile';

export default () => {
    const { data: profile, mutate } = useSWR('/billing/profile', getBillingProfile);
    const [company, setCompany] = useState(profile?.company_name || '');
    const [email, setEmail] = useState(profile?.billing_email || '');
    const [taxId, setTaxId] = useState(profile?.tax_id || '');
    const [saving, setSaving] = useState(false);

    const save = async () => {
        setSaving(true);
        await updateBillingProfile({ company_name: company, billing_email: email, tax_id: taxId });
        await mutate();
        setSaving(false);
    };

    return (
        <PageContentBlock title={'Billing Profile'}>
            <ContentBox title={'Profile'}>
                <div className={'grid grid-cols-1 gap-3'}>
                    <div><label>Company Name</label><Input value={company} onChange={(e) => setCompany(e.currentTarget.value)} /></div>
                    <div><label>Billing Email</label><Input value={email} onChange={(e) => setEmail(e.currentTarget.value)} /></div>
                    <div><label>Tax ID</label><Input value={taxId} onChange={(e) => setTaxId(e.currentTarget.value)} /></div>
                    <div><Button isLoading={saving} onClick={save}>Save</Button></div>
                </div>
            </ContentBox>
        </PageContentBlock>
    );
};