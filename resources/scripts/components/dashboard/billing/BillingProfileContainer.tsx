import React, { useEffect, useState } from 'react';
import useSWR from 'swr';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import Input from '@/components/elements/Input';
import Button from '@/components/elements/Button';
import { getBillingProfile, updateBillingProfile } from '@/api/billing/profile';
import useFlash from '@/plugins/useFlash';

export default () => {
    const { clearFlashes, clearAndAddError } = useFlash();
    const { data: profile, mutate } = useSWR('/billing/profile', getBillingProfile);
    const [company, setCompany] = useState('');
    const [email, setEmail] = useState('');
    const [taxId, setTaxId] = useState('');
    const [addressLine1, setAddressLine1] = useState('');
    const [addressLine2, setAddressLine2] = useState('');
    const [city, setCity] = useState('');
    const [state, setState] = useState('');
    const [postcode, setPostcode] = useState('');
    const [country, setCountry] = useState('');
    const [saving, setSaving] = useState(false);

    useEffect(() => {
        setCompany(profile?.company_name || '');
        setEmail(profile?.billing_email || '');
        setTaxId(profile?.tax_id || '');
        setAddressLine1(profile?.address_line1 || '');
        setAddressLine2(profile?.address_line2 || '');
        setCity(profile?.city || '');
        setState(profile?.state || '');
        setPostcode(profile?.postcode || '');
        setCountry(profile?.country || '');
    }, [profile]);

    const save = async () => {
        clearFlashes('billing-profile');
        setSaving(true);
        try {
            await updateBillingProfile({
                company_name: company || null,
                billing_email: email || null,
                tax_id: taxId || null,
                address_line1: addressLine1 || null,
                address_line2: addressLine2 || null,
                city: city || null,
                state: state || null,
                postcode: postcode || null,
                country: country || null,
            });
            await mutate();
        } catch (error) {
            clearAndAddError({ key: 'billing-profile', message: 'Failed to save billing profile.' });
        } finally {
            setSaving(false);
        }
    };

    return (
        <PageContentBlock title={'Billing Profile'} showFlashKey={'billing-profile'}>
            <ContentBox title={'Billing Details'}>
                <div className={'grid grid-cols-1 md:grid-cols-2 gap-3'}>
                    <div><label>Company Name</label><Input value={company} onChange={(e) => setCompany(e.currentTarget.value)} /></div>
                    <div><label>Billing Email</label><Input value={email} onChange={(e) => setEmail(e.currentTarget.value)} /></div>
                    <div><label>Tax ID</label><Input value={taxId} onChange={(e) => setTaxId(e.currentTarget.value)} /></div>
                    <div><label>Country (ISO2)</label><Input value={country} onChange={(e) => setCountry(e.currentTarget.value.toUpperCase())} maxLength={2} /></div>
                    <div className={'md:col-span-2'}><label>Address Line 1</label><Input value={addressLine1} onChange={(e) => setAddressLine1(e.currentTarget.value)} /></div>
                    <div className={'md:col-span-2'}><label>Address Line 2</label><Input value={addressLine2} onChange={(e) => setAddressLine2(e.currentTarget.value)} /></div>
                    <div><label>City</label><Input value={city} onChange={(e) => setCity(e.currentTarget.value)} /></div>
                    <div><label>State / Region</label><Input value={state} onChange={(e) => setState(e.currentTarget.value)} /></div>
                    <div><label>Postcode</label><Input value={postcode} onChange={(e) => setPostcode(e.currentTarget.value)} /></div>
                    <div className={'md:col-span-2'}><Button isLoading={saving} onClick={save}>Save Billing Profile</Button></div>
                </div>
            </ContentBox>
        </PageContentBlock>
    );
};
