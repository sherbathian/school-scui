import { adminPath } from '../admin-path.js';
import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { NavigationGroup, NavigationIcon, NavigationLink } from './admin-navigation.jsx';
import { BranchPicker } from './branch-picker.jsx';
import { BranchNavigation, visibleBranchSections } from './branch-navigation.jsx';
import { AcademicYearContext, useBranchAcademicYear } from './academic-year-context.js';
import { Button } from './ui/button.jsx';

const directoryLinks = [
    ['boards', 'Boards and curricula'], ['education-levels', 'Education levels'], ['facilities', 'Facilities'],
    ['school-groups', 'School groups'], ['listing-assignments', 'Listing assignments'], ['listing-fees', 'Listing fees'],
    ['school-media', 'School media'], ['course-categories', 'Course categories'], ['courses', 'Courses'], ['programs', 'Programs'],
];

const communityLinks = [
    ['books', 'Books'], ['book-inquiries', 'Book inquiries'], ['study-resources', 'Study resources'],
    ['events', 'Events'], ['listing-leads', 'Listing leads'], ['reviews', 'Reviews'], ['saved-schools', 'Saved schools'],
    ['school-stats', 'Daily school statistics'], ['articles', 'Articles'],
];

const serviceLinks = [
    ['subscription-invoices', 'Subscription invoices'], ['subscription-invoice-lines', 'Invoice lines'],
    ['subscription-payments', 'Subscription payments'], ['site-themes', 'Site themes'],
    ['device-tokens', 'Device registrations'], ['personal-access-tokens', 'Personal access tokens'],
];

const platformLinks = [
    ['organisation-members', 'Organisation members'], ['modules', 'Modules'], ['module-dependencies', 'Module dependencies'],
    ['plans', 'Plans'], ['plan-modules', 'Plan modules'], ['plan-limits', 'Plan limits'], ['subscriptions', 'School subscriptions'],
    ['subscription-modules', 'Subscription modules'], ['subscription-limits', 'Subscription limits'],
    ['demo-requests', 'Demo requests'], ['otp-codes', 'OTP activity'], ['notifications', 'Notifications'],
];

const websiteLinks = [
    ['school-pages', 'School Pages'],
    ['school-site-settings', 'School Setting'],
];

export function AdminLayout({ screen, title, adminName, signOut, busy, branchNavigation, platform = true, role, operations = false, schoolAccess = [], branch, branches = [], onBranchSelect, onYearSelect, children }) {
    const { canViewAuditLog, canManageSchoolWebsite, canViewReports, branchContext } = usePage().props;
    const context = branch && branchContext?.branch.id !== branch.id ? null : branchContext;
    const activeBranch = branch ?? context?.branch;
    const [savedYear, setYear] = useBranchAcademicYear(activeBranch?.id);
    const years = [...new Set([context?.currentYear, ...(context?.years ?? [])].filter(Boolean))];
    const selectedYear = years.includes(savedYear) ? savedYear : context?.currentYear ?? years[0] ?? '';
    const moduleSections = context ? visibleBranchSections(context.modules, platform, context.academicsEnabled, context.financeGrants, context.canOpenExams) : [];
    const moduleNavigation = branchNavigation ?? <BranchNavigation branch={activeBranch} sections={moduleSections} />;
    const branchPath = screen => activeBranch ? `/branches/${activeBranch.id}/${screen}` : `/${screen}`;
    const [menuOpen, setMenuOpen] = useState(null);
    const name = adminName?.trim() || 'Administrator';
    const initials = name.split(/\s+/).slice(0, 2).map(word => Array.from(word)[0]).join('').toUpperCase();

    const servicesActive = serviceLinks.some(([key]) => key === screen);
    const websiteActive = websiteLinks.some(([key]) => key === screen);
    const reportsNavigation = canViewReports && <NavigationLink icon="modules" href={adminPath(context?.reports ? `/reports/${activeBranch.id}` : '/reports')} active={screen === 'reports'}>
        Reports
    </NavigationLink>;
    const operationsNavigation = <div className="branch-operations-nav">
        {(platform || operations || moduleSections.length > 0) && <NavigationLink icon="school" href={adminPath(branchPath('operations'))}
            active={screen === 'operations' && !branchNavigation}>Branch Operations</NavigationLink>}
        <div className="branch-operation-items">
            {moduleNavigation}
            {reportsNavigation}
            {(platform || schoolAccess.includes('members')) && <NavigationLink icon="membership" href={adminPath(context?.members ? branchPath('members') : '/members')} active={screen === 'members'}>Members</NavigationLink>}
            {(platform || schoolAccess.includes('roles')) && <NavigationLink icon="shield" href={adminPath(context?.roles ? branchPath('roles') : '/roles')} active={screen === 'roles'}>Branch roles</NavigationLink>}
        </div>
    </div>;
    const websiteNavigation = (platform || canManageSchoolWebsite) && websiteLinks.map(([key, label]) =>
        <NavigationLink key={key} icon="directory" href={adminPath(`/services/${key}`)} active={screen === key}>
            {label}
        </NavigationLink>);

    const communityActive = communityLinks.some(([key]) => key === screen);
    const platformActive = platformLinks.some(([key]) => key === screen);
    const directoryActive = screen === 'listing-changes' || directoryLinks.some(([key]) => key === screen);

    return <div className="admin-shell" data-menu={menuOpen === null ? 'auto' : menuOpen ? 'open' : 'closed'}>
        <aside className="sidebar" id="admin-navigation">
            <Link className="brand" href={adminPath('/dashboard')}>
                <span className="brand-mark"><NavigationIcon name="school" /></span>
                Schoolhouse
            </Link>
            {years.length > 0 && <label className="sidebar-year">Academic year
                <select value={selectedYear} onChange={event => {
                    setYear(event.target.value);
                    onYearSelect?.(event.target.value);
                }}>
                    {years.map(year => <option key={year} value={year}>{year}{year === context.currentYear ? ' (current)' : ''}</option>)}
                </select>
            </label>}
            <nav className="sidebar-nav" aria-label="Schoolhouse navigation">
                <NavigationLink icon="modules" href={adminPath(activeBranch ? `/dashboard/${activeBranch.id}` : '/dashboard')} active={screen === 'dashboard'}>Dashboard</NavigationLink>
                {canViewAuditLog && <NavigationLink icon="claims" href={adminPath('/audit-log')} active={screen === 'audit-log'}>
                    Audit Log
                </NavigationLink>}
                {!platform && <>
                    {canManageSchoolWebsite && <p className="nav-heading">School management</p>}
                    {operationsNavigation}
                    {websiteNavigation}
                </>}
                {platform && <>
                <p className="nav-heading">Directory</p>
                <NavigationLink icon="listings" href={adminPath('/listings')} active={screen === 'index'}>All listings</NavigationLink>
                <NavigationLink icon="create" href={adminPath('/listings/create')} active={screen === 'create'}>Create listing</NavigationLink>
                <NavigationLink icon="claims" href={adminPath('/claims')} active={screen === 'claims'}>Listing claims</NavigationLink>
                <NavigationGroup icon="directory" label="Directory management" active={directoryActive}>
                    <NavigationLink href={adminPath('/listing-changes')} active={screen === 'listing-changes'}>Listing change reviews</NavigationLink>
                    {directoryLinks.map(([key, label]) => <NavigationLink key={key} href={adminPath(`/directory/${key}`)}
                        active={screen === key}>{label}</NavigationLink>)}
                </NavigationGroup>
                <p className="nav-heading">School management</p>
                {operationsNavigation}
                {websiteNavigation}
                <p className="nav-heading">School access</p>
                <NavigationLink icon="users" href={adminPath('/users')} active={screen === 'users'}>User accounts</NavigationLink>
                <NavigationLink icon="key" href={adminPath('/permissions')} active={screen === 'permissions'}>Permissions catalogue</NavigationLink>
                <NavigationGroup icon="directory" label="Community and records" active={communityActive}>
                    {communityLinks.map(([key, label]) => <NavigationLink key={key} href={adminPath(`/community/${key}`)}
                        active={screen === key}>{label}</NavigationLink>)}
                </NavigationGroup>
                <NavigationGroup icon="modules" label="Platform management" active={platformActive}>
                    {platformLinks.map(([key, label]) => <NavigationLink key={key} href={adminPath(`/platform/${key}`)}
                        active={screen === key}>{label}</NavigationLink>)}
                </NavigationGroup>
                <NavigationGroup icon="fees" label="Billing, websites and devices" active={servicesActive}>
                    {serviceLinks.map(([key, label]) => <NavigationLink key={key} href={adminPath(`/services/${key}`)}
                        active={screen === key}>{label}</NavigationLink>)}
                </NavigationGroup>
                <p className="nav-heading">Locations</p>
                <NavigationLink icon="city" href={adminPath('/cities')} active={screen === 'cities'}>Cities</NavigationLink>
                <NavigationLink icon="pin" href={adminPath('/areas')} active={screen === 'areas'}>Areas</NavigationLink>
                </>}
            </nav>
        </aside>
        <div className="admin-surface">
            <header className="topbar">
                <Button variant="outline" aria-label="Toggle sidebar" aria-controls="admin-navigation" aria-expanded={menuOpen ?? undefined} onClick={() => {
                    setMenuOpen(current => !(current ?? window.matchMedia('(min-width: 761px)').matches));
                }}><NavigationIcon name="panel" /></Button>
                <nav aria-label="Breadcrumb">
                    <span>{platform ? 'Platform admin' : role ?? 'School management'}</span><span aria-hidden="true">›</span>
                    {websiteActive || servicesActive || communityActive || platformActive || directoryActive || ['dashboard', 'index', 'cities', 'areas', 'claims', 'users', 'members', 'roles', 'permissions', 'operations', 'audit-log', 'reports'].includes(screen) ? <span aria-current="page">{title}</span> : <>
                        <Link href={adminPath('/listings')}>Listings</Link><span aria-hidden="true">›</span><span aria-current="page">{title}</span>
                    </>}
                </nav>
                {onBranchSelect && branches.length > (platform ? 0 : 1) && <div className="topbar-branch">
                    <BranchPicker branch={branch} branches={branches} onSelect={onBranchSelect} />
                </div>}
                <div className="admin-account" aria-label="Signed-in account">
                    <span className="account-mark" aria-hidden="true">{initials}</span>
                    <span className="account-name" title={name}>{name}</span>
                    <Button className="account-sign-out" variant="outline" disabled={busy} onClick={signOut}>Sign out</Button>
                </div>
            </header>
            <main className="admin-main"><AcademicYearContext.Provider value={selectedYear || null}>{children}</AcademicYearContext.Provider></main>
        </div>
    </div>;
}
