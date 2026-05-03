import React, { useEffect, useState } from 'react';
import { useStoreState } from 'easy-peasy';
import useSWR from 'swr';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import Input from '@/components/elements/Input';
import Button from '@/components/elements/Button';
import { getBillingProfile, updateBillingProfile } from '@/api/billing/profile';
import useFlash from '@/plugins/useFlash';
import { ApplicationStore } from '@/state';

export default () => {
    const { clearFlashes, clearAndAddError } = useFlash();
    const user = useStoreState((state: ApplicationStore) => state.user.data);
    const { data: profile, mutate } = useSWR('/billing/profile', getBillingProfile);
    const [company, setCompany] = useState('');
    const [email, setEmail] = useState('');
    const [taxId, setTaxId] = useState('');
    const [contactFirstName, setContactFirstName] = useState('');
    const [contactLastName, setContactLastName] = useState('');
    const [phone, setPhone] = useState('');
    const [addressLine1, setAddressLine1] = useState('');
    const [addressLine2, setAddressLine2] = useState('');
    const [city, setCity] = useState('');
    const [state, setState] = useState('');
    const [postcode, setPostcode] = useState('');
    const [country, setCountry] = useState('');
    const [saving, setSaving] = useState(false);

    const localeCountry = (() => {
        const locale = Intl.DateTimeFormat().resolvedOptions().locale || '';
        const match = locale.match(/-([A-Za-z]{2})$/);
        return (match?.[1] || 'US').toUpperCase();
    })();

    useEffect(() => {
        setCompany(profile?.company_name || user?.username || '');
        setEmail(profile?.billing_email || user?.email || '');
        setTaxId(profile?.tax_id || '');
        setContactFirstName(profile?.contact_first_name || profile?.meta?.contact_first_name || user?.name_first || '');
        setContactLastName(profile?.contact_last_name || profile?.meta?.contact_last_name || user?.name_last || '');
        setPhone(profile?.phone || profile?.meta?.phone || '');
        setAddressLine1(profile?.address_line1 || '');
        setAddressLine2(profile?.address_line2 || '');
        setCity(profile?.city || '');
        setState(profile?.state || '');
        setPostcode(profile?.postcode || '');
        setCountry(profile?.country || localeCountry);
    }, [profile, user, localeCountry]);

    const fillAccountDefaults = () => {
        setCompany((profile?.company_name || '').trim() ? (profile?.company_name || '') : (user?.username || ''));
        setEmail((profile?.billing_email || '').trim() ? (profile?.billing_email || '') : (user?.email || ''));
        setContactFirstName((profile?.contact_first_name || profile?.meta?.contact_first_name || '').trim() ? (profile?.contact_first_name || profile?.meta?.contact_first_name || '') : (user?.name_first || ''));
        setContactLastName((profile?.contact_last_name || profile?.meta?.contact_last_name || '').trim() ? (profile?.contact_last_name || profile?.meta?.contact_last_name || '') : (user?.name_last || ''));
        setCountry(country || localeCountry);
    };

    const fillUSPreset = () => {
        if (!country) setCountry('US');
        if (!state) setState('CA');
        if (!city) setCity('Los Angeles');
        if (!postcode) setPostcode('90001');
    };

    const save = async () => {
        clearFlashes('billing-profile');
        setSaving(true);
        try {
            await updateBillingProfile({
                company_name: company || null,
                billing_email: email || null,
                tax_id: taxId || null,
                contact_first_name: contactFirstName || null,
                contact_last_name: contactLastName || null,
                phone: phone || null,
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
                <div className={'mb-3 flex items-center gap-2 flex-wrap'}>
                    <Button size={'small'} isSecondary onClick={fillAccountDefaults}>Use Account Defaults</Button>
                    <Button size={'small'} isSecondary onClick={fillUSPreset}>Quick Fill US</Button>
                </div>
                <div className={'grid grid-cols-1 md:grid-cols-2 gap-3'}>
                    <div><label>First Name</label><Input placeholder={'John'} value={contactFirstName} onChange={(e) => setContactFirstName(e.currentTarget.value)} /></div>
                    <div><label>Last Name</label><Input placeholder={'Doe'} value={contactLastName} onChange={(e) => setContactLastName(e.currentTarget.value)} /></div>
                    <div><label>Company Name</label><Input placeholder={'Your company or your name'} value={company} onChange={(e) => setCompany(e.currentTarget.value)} /></div>
                    <div><label>Billing Email</label><Input placeholder={'billing@yourdomain.com'} value={email} onChange={(e) => setEmail(e.currentTarget.value)} /></div>
                    <div><label>Phone</label><Input placeholder={'+1 555 123 4567'} value={phone} onChange={(e) => setPhone(e.currentTarget.value)} /></div>
                    <div><label>Tax ID</label><Input placeholder={'Optional'} value={taxId} onChange={(e) => setTaxId(e.currentTarget.value)} /></div>
                    <div><label>Country (ISO2)</label><Input placeholder={'US'} value={country} onChange={(e) => setCountry(e.currentTarget.value.toUpperCase())} maxLength={2} /></div>
                    <div className={'md:col-span-2'}><label>Address Line 1</label><Input placeholder={'Street address'} value={addressLine1} onChange={(e) => setAddressLine1(e.currentTarget.value)} /></div>
                    <div className={'md:col-span-2'}><label>Address Line 2</label><Input placeholder={'Apartment, suite, etc. (optional)'} value={addressLine2} onChange={(e) => setAddressLine2(e.currentTarget.value)} /></div>
                    <div><label>City</label><Input placeholder={'City'} value={city} onChange={(e) => setCity(e.currentTarget.value)} /></div>
                    <div><label>State / Region</label><Input placeholder={'State or region'} value={state} onChange={(e) => setState(e.currentTarget.value)} /></div>
                    <div><label>Postcode</label><Input placeholder={'ZIP / postal code'} value={postcode} onChange={(e) => setPostcode(e.currentTarget.value)} /></div>
                    <div className={'md:col-span-2'}><Button isLoading={saving} onClick={save}>Save Billing Profile</Button></div>
                </div>
            </ContentBox>
        </PageContentBlock>
    );
};
