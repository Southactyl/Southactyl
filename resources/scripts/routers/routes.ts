import { IconProp } from '@fortawesome/fontawesome-svg-core';
import React, { lazy } from 'react';
import ServerConsole from '@/components/server/console/ServerConsoleContainer';
import DatabasesContainer from '@/components/server/databases/DatabasesContainer';
import ScheduleContainer from '@/components/server/schedules/ScheduleContainer';
import UsersContainer from '@/components/server/users/UsersContainer';
import BackupContainer from '@/components/server/backups/BackupContainer';
import NetworkContainer from '@/components/server/network/NetworkContainer';
import StartupContainer from '@/components/server/startup/StartupContainer';
import FileManagerContainer from '@/components/server/files/FileManagerContainer';
import SettingsContainer from '@/components/server/settings/SettingsContainer';
import AccountOverviewContainer from '@/components/dashboard/AccountOverviewContainer';
import ActivityLogContainer from '@/components/dashboard/activity/ActivityLogContainer';
import BillingProductsContainer from '@/components/dashboard/billing/BillingProductsContainer';
import BillingOverviewContainer from '@/components/dashboard/billing/BillingOverviewContainer';
import BillingInvoicesContainer from '@/components/dashboard/billing/BillingInvoicesContainer';
import BillingInvoiceViewContainer from '@/components/dashboard/billing/BillingInvoiceViewContainer';
import BillingWalletContainer from '@/components/dashboard/billing/BillingWalletContainer';
import BillingServicesContainer from '@/components/dashboard/billing/BillingServicesContainer';
import BillingServiceViewContainer from '@/components/dashboard/billing/BillingServiceViewContainer';
import BillingTransactionsContainer from '@/components/dashboard/billing/BillingTransactionsContainer';
import BillingProfileContainer from '@/components/dashboard/billing/BillingProfileContainer';
import BillingPaymentMethodsContainer from '@/components/dashboard/billing/BillingPaymentMethodsContainer';
import ServerActivityLogContainer from '@/components/server/ServerActivityLogContainer';
import SubdomainsContainer from '@/components/server/subdomains/SubdomainsContainer';
import ServerBillingContainer from '@/components/server/billing/ServerBillingContainer';
import {
    faBackward,
    faClock,
    faCogs,
    faDatabase,
    faEdit,
    faFolder,
    faGlobe,
    faNetworkWired,
    faPaperclip,
    faPlayCircle,
    faShoppingCart,
    faFileInvoiceDollar,
    faList,
    faTerminal,
    faUser,
    faAddressCard,
    faWallet,
    faMoneyBillWave,
    faCreditCard,
    faReceipt,
} from '@fortawesome/free-solid-svg-icons';

// Each of the router files is already code split out appropriately — so
// all of the items above will only be loaded in when that router is loaded.
//
// These specific lazy loaded routes are to avoid loading in heavy screens
// for the server dashboard when they're only needed for specific instances.
const FileEditContainer = lazy(() => import('@/components/server/files/FileEditContainer'));
const ScheduleEditContainer = lazy(() => import('@/components/server/schedules/ScheduleEditContainer'));

interface RouteDefinition {
    path: string;
    // If undefined is passed this route is still rendered into the router itself
    // but no navigation link is displayed in the sub-navigation menu.
    name: string | undefined;
    component: React.ComponentType;
    exact?: boolean;
    iconProp?: IconProp;
}

interface ServerRouteDefinition extends RouteDefinition {
    permission: string | string[] | null;
}

interface Routes {
    // All of the routes available under "/account"
    account: RouteDefinition[];
    // All of the routes available under "/server/:id"
    server: ServerRouteDefinition[];
}

export default {
    account: [
        {
            path: '/',
            name: 'Account',
            component: AccountOverviewContainer,
            exact: true,
            iconProp: faUser,
        },
        {
            path: '/activity',
            name: 'Activity',
            component: ActivityLogContainer,
            iconProp: faPaperclip,
        },
        {
            path: '/billing',
            name: 'Billing Overview',
            component: BillingOverviewContainer,
            exact: true,
            iconProp: faReceipt,
        },
        {
            path: '/billing/store',
            name: 'Billing Store',
            component: BillingProductsContainer,
            iconProp: faShoppingCart,
        },
        {
            path: '/billing/invoices',
            name: 'Billing Invoices',
            component: BillingInvoicesContainer,
            iconProp: faFileInvoiceDollar,
        },
        {
            path: '/billing/invoices/:id',
            name: undefined,
            component: BillingInvoiceViewContainer,
            iconProp: faFileInvoiceDollar,
        },
        {
            path: '/billing/wallet',
            name: 'Billing Wallet',
            component: BillingWalletContainer,
            iconProp: faWallet,
        },
        {
            path: '/billing/services',
            name: 'Billing Services',
            component: BillingServicesContainer,
            iconProp: faList,
        },
        {
            path: '/billing/services/:id',
            name: undefined,
            component: BillingServiceViewContainer,
            iconProp: faList,
        },
        {
            path: '/billing/transactions',
            name: 'Billing Transactions',
            component: BillingTransactionsContainer,
            iconProp: faMoneyBillWave,
        },
        {
            path: '/billing/profile',
            name: 'Billing Profile',
            component: BillingProfileContainer,
            iconProp: faAddressCard,
        },
        {
            path: '/billing/payment-methods',
            name: 'Payment Methods',
            component: BillingPaymentMethodsContainer,
            iconProp: faCreditCard,
        },
    ],
    server: [
        {
            path: '/',
            permission: null,
            name: 'Console',
            component: ServerConsole,
            exact: true,
            iconProp: faTerminal,
        },
        {
            path: '/files',
            permission: 'file.*',
            name: 'Files',
            component: FileManagerContainer,
            iconProp: faFolder,
        },
        {
            path: '/files/:action(edit|new)',
            permission: 'file.*',
            name: undefined,
            component: FileEditContainer,
            iconProp: faEdit,
        },
        {
            path: '/databases',
            permission: 'database.*',
            name: 'Databases',
            component: DatabasesContainer,
            iconProp: faDatabase,
        },
        {
            path: '/schedules',
            permission: 'schedule.*',
            name: 'Schedules',
            component: ScheduleContainer,
            iconProp: faClock,
        },
        {
            path: '/schedules/:id',
            permission: 'schedule.*',
            name: undefined,
            component: ScheduleEditContainer,
            iconProp: faClock,
        },
        {
            path: '/users',
            permission: 'user.*',
            name: 'Users',
            component: UsersContainer,
            iconProp: faUser,
        },
        {
            path: '/backups',
            permission: 'backup.*',
            name: 'Backups',
            component: BackupContainer,
            iconProp: faBackward,
        },
        {
            path: '/network',
            permission: 'allocation.*',
            name: 'Network',
            component: NetworkContainer,
            iconProp: faNetworkWired,
        },
        {
            path: '/subdomains',
            permission: 'allocation.*',
            name: 'Subdomains',
            component: SubdomainsContainer,
            iconProp: faGlobe,
        },
        {
            path: '/startup',
            permission: 'startup.*',
            name: 'Startup',
            component: StartupContainer,
            iconProp: faPlayCircle,
        },
        {
            path: '/billing',
            permission: null,
            name: 'Billing',
            component: ServerBillingContainer,
            iconProp: faFileInvoiceDollar,
        },
        {
            path: '/settings',
            permission: ['settings.*', 'file.sftp'],
            name: 'Settings',
            component: SettingsContainer,
            iconProp: faCogs,
        },
        {
            path: '/activity',
            permission: 'activity.*',
            name: 'Activity',
            component: ServerActivityLogContainer,
            iconProp: faPaperclip,
        },
    ],
} as Routes;
