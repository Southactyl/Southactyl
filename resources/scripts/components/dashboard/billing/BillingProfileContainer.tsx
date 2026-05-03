import React, { useEffect, useMemo, useState } from 'react';
import { useStoreState } from 'easy-peasy';
import useSWR from 'swr';
import PageContentBlock from '@/components/elements/PageContentBlock';
import ContentBox from '@/components/elements/ContentBox';
import Input from '@/components/elements/Input';
import Button from '@/components/elements/Button';
import Select from '@/components/elements/Select';
import { getBillingProfile, updateBillingProfile } from '@/api/billing/profile';
import useFlash from '@/plugins/useFlash';
import { ApplicationStore } from '@/state';

type AddressSuggestion = {
    label: string;
    line1: string;
    city: string;
    state: string;
    postcode: string;
    country: string;
};

const COUNTRY_CODES = [
    'US', 'CA', 'GB', 'DE', 'FR', 'ES', 'IT', 'NL', 'BE', 'AT', 'CH', 'SE', 'NO', 'DK', 'FI',
    'PL', 'CZ', 'SK', 'HU', 'RO', 'BG', 'HR', 'SI', 'IE', 'PT', 'AU', 'NZ', 'JP', 'KR', 'SG',
    'IN', 'AE', 'BR', 'MX', 'ZA',
];

const getCountryLabel = (code: string): string => {
    try {
        const displayNames = new Intl.DisplayNames(['en'], { type: 'region' });
        return `${displayNames.of(code) || code} (${code})`;
    } catch {
        return code;
    }
};

export default () => {
    const { clearFlashes, clearAndAddError, addFlash } = useFlash();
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

    const [streetQuery, setStreetQuery] = useState('');
    const [isSearchingAddress, setIsSearchingAddress] = useState(false);
    const [suggestions, setSuggestions] = useState<AddressSuggestion[]>([]);
    const [suggestionSelection, setSuggestionSelection] = useState('');

    const localeCountry = useMemo(() => {
        const locale = Intl.DateTimeFormat().resolvedOptions().locale || '';
        const match = locale.match(/-([A-Za-z]{2})$/);
        return (match?.[1] || 'US').toUpperCase();
    }, []);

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

    useEffect(() => {
        if (streetQuery.trim().length < 5) {
            setSuggestions([]);
            setSuggestionSelection('');
            return;
        }

        const controller = new AbortController();
        const timeout = setTimeout(async () => {
            setIsSearchingAddress(true);
            try {
                const params = new URLSearchParams({
                    format: 'jsonv2',
                    addressdetails: '1',
                    limit: '8',
                    q: streetQuery.trim(),
                });

                const response = await fetch(`https://nominatim.openstreetmap.org/search?${params.toString()}`, {
                    signal: controller.signal,
                    headers: {
                        Accept: 'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error('Address search failed');
                }

                const payload = (await response.json()) as Array<any>;
                const mapped = payload.map((item) => {
                    const address = item.address || {};
                    const line1 = [address.house_number, address.road || address.pedestrian || address.cycleway]
                        .filter(Boolean)
                        .join(' ')
                        .trim() || item.name || '';

                    return {
                        label: item.display_name || line1,
                        line1,
                        city: address.city || address.town || address.village || address.municipality || '',
                        state: address.state || address.county || '',
                        postcode: address.postcode || '',
                        country: (address.country_code || '').toUpperCase(),
                    } as AddressSuggestion;
                }).filter((x) => x.label);

                setSuggestions(mapped);
            } catch (error) {
                if (!(error instanceof DOMException && error.name === 'AbortError')) {
                    setSuggestions([]);
                }
            } finally {
                setIsSearchingAddress(false);
            }
        }, 350);

        return () => {
            clearTimeout(timeout);
            controller.abort();
        };
    }, [streetQuery]);

    const applySuggestion = (indexValue: string) => {
        setSuggestionSelection(indexValue);
        const idx = Number(indexValue);
        if (Number.isNaN(idx) || !suggestions[idx]) return;
        const chosen = suggestions[idx];
        if (chosen.line1) setAddressLine1(chosen.line1);
        if (chosen.city) setCity(chosen.city);
        if (chosen.state) setState(chosen.state);
        if (chosen.postcode) setPostcode(chosen.postcode);
        if (chosen.country) setCountry(chosen.country);
    };

    const fillAccountDefaults = () => {
        setCompany((profile?.company_name || '').trim() ? (profile?.company_name || '') : (user?.username || ''));
        setEmail((profile?.billing_email || '').trim() ? (profile?.billing_email || '') : (user?.email || ''));
        setContactFirstName((profile?.contact_first_name || profile?.meta?.contact_first_name || '').trim() ? (profile?.contact_first_name || profile?.meta?.contact_first_name || '') : (user?.name_first || ''));
        setContactLastName((profile?.contact_last_name || profile?.meta?.contact_last_name || '').trim() ? (profile?.contact_last_name || profile?.meta?.contact_last_name || '') : (user?.name_last || ''));
        setCountry(country || localeCountry);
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
            addFlash({ key: 'billing-profile', type: 'success', message: 'Billing profile saved.' });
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
                </div>

                <div className={'grid grid-cols-1 md:grid-cols-2 gap-3'}>
                    <div><label>First Name</label><Input placeholder={'John'} value={contactFirstName} onChange={(e) => setContactFirstName(e.currentTarget.value)} /></div>
                    <div><label>Last Name</label><Input placeholder={'Doe'} value={contactLastName} onChange={(e) => setContactLastName(e.currentTarget.value)} /></div>
                    <div><label>Company Name</label><Input placeholder={'Your company or your name'} value={company} onChange={(e) => setCompany(e.currentTarget.value)} /></div>
                    <div><label>Billing Email</label><Input placeholder={'billing@yourdomain.com'} value={email} onChange={(e) => setEmail(e.currentTarget.value)} /></div>
                    <div><label>Phone</label><Input placeholder={'+1 555 123 4567'} value={phone} onChange={(e) => setPhone(e.currentTarget.value)} /></div>
                    <div><label>Tax ID</label><Input placeholder={'Optional'} value={taxId} onChange={(e) => setTaxId(e.currentTarget.value)} /></div>

                    <div className={'md:col-span-2'}>
                        <label>Street Search (auto-fill)</label>
                        <Input
                            placeholder={'Start typing: house number + street + city'}
                            value={streetQuery}
                            onChange={(e) => setStreetQuery(e.currentTarget.value)}
                        />
                        <p className={'text-xs text-neutral-400 mt-1'}>{isSearchingAddress ? 'Searching addresses...' : 'Type at least 5 characters to get suggestions.'}</p>
                    </div>

                    {suggestions.length > 0 && (
                        <div className={'md:col-span-2'}>
                            <label>Suggestions</label>
                            <Select value={suggestionSelection} onChange={(e) => applySuggestion(e.currentTarget.value)}>
                                <option value={''}>Select an address suggestion</option>
                                {suggestions.map((item, idx) => (
                                    <option key={`${item.label}-${idx}`} value={String(idx)}>{item.label}</option>
                                ))}
                            </Select>
                        </div>
                    )}

                    <div className={'md:col-span-2'}><label>Address Line 1</label><Input placeholder={'Street address'} value={addressLine1} onChange={(e) => setAddressLine1(e.currentTarget.value)} /></div>
                    <div className={'md:col-span-2'}><label>Address Line 2</label><Input placeholder={'Apartment, suite, etc. (optional)'} value={addressLine2} onChange={(e) => setAddressLine2(e.currentTarget.value)} /></div>
                    <div><label>City</label><Input placeholder={'City'} value={city} onChange={(e) => setCity(e.currentTarget.value)} /></div>
                    <div><label>State / Region</label><Input placeholder={'State or region'} value={state} onChange={(e) => setState(e.currentTarget.value)} /></div>
                    <div><label>Postcode</label><Input placeholder={'ZIP / postal code'} value={postcode} onChange={(e) => setPostcode(e.currentTarget.value)} /></div>
                    <div>
                        <label>Country</label>
                        <Select value={country} onChange={(e) => setCountry(e.currentTarget.value)}>
                            <option value={''}>Select country</option>
                            {COUNTRY_CODES.map((code) => (
                                <option key={code} value={code}>{getCountryLabel(code)}</option>
                            ))}
                        </Select>
                    </div>

                    <div className={'md:col-span-2'}><Button isLoading={saving} onClick={save}>Save Billing Profile</Button></div>
                </div>
            </ContentBox>
        </PageContentBlock>
    );
};
