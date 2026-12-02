import { adminPath } from '../../admin-path.js';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { api } from '../../admin-api.js';
import { AdminLayout } from '../../components/admin-layout.jsx';

export default function Reports({
    adminName, platform, branch, branches, canViewReport, filters, columns, rows, print,
    report, title, reportOptions, sessions, grades, sections, allBranches, canCompare, organisationName, overdue, operations, schoolAccess, errors = {},
}) {
    const [busy, setBusy] = useState(false);
    const [signOutError, setSignOutError] = useState('');
    const branchPath = adminPath(`/reports/${branch.id}`);
    const path = allBranches ? `${branchPath}/all` : branchPath;
    const scopeName = allBranches ? organisationName : branch.name;
    const filterQuery = new URLSearchParams(Object.entries(filters).filter(([, value]) => value != null)).toString();
    const selected = reportOptions[report];
    const exportPath = overdue ? `${path}/v4-overdue` : path;
    const money = minor => {
        const digits = String(minor).padStart(3, '0');
        return `${overdue.currency} ${digits.slice(0, -2)}.${digits.slice(-2)}`;
    };
    const showFilters = selected && (selected.dates || selected.fields.length > 0);

    function reportLink(key) {
        const query = new URLSearchParams(filterQuery);
        const option = reportOptions[key];
        query.set('report', key);
        if (key !== 'low-attendance') query.delete('threshold');
        if (key !== 'v4-overdue') {
            for (const field of ['as_of', 'age', 'sort']) query.delete(field);
        }
        if (!option.dates) {
            query.delete('from');
            query.delete('to');
        }
        for (const field of ['session', 'grade', 'section']) {
            if (!option.fields.includes(field) || (field === 'session' && (key.startsWith('staff-') !== report.startsWith('staff-')))) {
                query.delete(field);
            }
        }
        return `${path}?${query}`;
    }

    async function signOut() {
        setBusy(true);
        setSignOutError('');
        try {
            await api('logout', 'POST');
            window.location.assign(adminPath('/login'));
        } catch (error) {
            setSignOutError(error.message);
            setBusy(false);
        }
    }

    const table = rows.length ? <div className="reports-table">
        <table>
            <caption>{title}</caption>
            <thead><tr>{columns.map(column => <th key={column} scope="col">{column}</th>)}</tr></thead>
            <tbody>{rows.map((row, index) => <tr key={index}>
                {row.map((cell, cellIndex) => <td key={columns[cellIndex]} className={overdue ? 'whitespace-pre-line' : undefined}>{cell}</td>)}
            </tr>)}</tbody>
        </table>
    </div> : <p>No records match these filters.</p>;

    if (print) {
        return <main className="reports-print">
            <Head title={`${title} · Schoolhouse`} />
            <h1>{title}</h1>
            <p>{scopeName}{filters.from && ` · ${filters.from} to ${filters.to}`}</p>
            <button type="button" className="reports-print-button" onClick={() => window.print()}>Print</button>
            {table}
        </main>;
    }

    return <AdminLayout screen="reports" title="Reports" {...{ adminName, platform, signOut, busy, operations, schoolAccess }}>
        <Head title="Reports · Schoolhouse" />
        <div className="page-heading">
            <div><h1>Reports</h1><p>{scopeName}</p></div>
            <Link className="admin-link-button" href={adminPath(`/dashboard/${branch.id}`)}>Dashboard</Link>
        </div>
        {signOutError && <p role="alert">{signOutError}</p>}
        {(canCompare || branches.length > 1) && <label>Branch <select value={allBranches ? 'all' : branch.id}
            onChange={event => router.visit(event.target.value === 'all' ? `${branchPath}/all` : adminPath(`/reports/${event.target.value}`))}>
            {canCompare && <option value="all">All my branches in this organisation</option>}
            {branches.map(item => <option key={item.id} value={item.id}>{item.name}</option>)}
        </select></label>}
        {canViewReport ? <>
            <nav className="reports-options" aria-label="Available reports">
                {Object.entries(reportOptions).map(([key, option]) => <Link key={key} href={reportLink(key)}
                    aria-current={key === report ? 'page' : undefined}>{option.title}</Link>)}
            </nav>
            {showFilters && <form className="reports-filters" action={path} key={`${branch.id}:${filterQuery}`}>
                <input type="hidden" name="report" value={report} />
                {selected.dates && <>
                    <label>From <input name="from" type="date" required defaultValue={filters.from} /></label>
                    <label>To <input name="to" type="date" required defaultValue={filters.to} /></label>
                </>}
                {selected.fields.includes('session') && <label>Session <select name="session" defaultValue={filters.session ?? ''}>
                    <option value="">All sessions</option>
                    {sessions.map(session => <option key={session}>{session}</option>)}
                </select></label>}
                {selected.fields.includes('grade') && <label>Grade <select name="grade" defaultValue={filters.grade ?? ''}>
                    <option value="">All grades</option>
                    {grades.map(grade => <option key={grade.id} value={grade.id}>{grade.title}</option>)}
                </select></label>}
                {selected.fields.includes('section') && <label>Section <select name="section" defaultValue={filters.section ?? ''}>
                    <option value="">All sections</option>
                    {sections.map(section => <option key={section.id} value={section.id}>{section.title}</option>)}
                </select></label>}
                {overdue && <>
                    <label>As of <input name="as_of" type="date" required defaultValue={filters.as_of} /></label>
                    <label>Days overdue <select name="age" defaultValue={filters.age ?? ''}>
                        <option value="">All</option><option value="1-30">1–30</option>
                        <option value="31-60">31–60</option><option value="over60">Over 60</option>
                    </select></label>
                    <label>Sort by <select name="sort" defaultValue={filters.sort ?? 'total'}>
                        <option value="total">Highest balance</option><option value="oldest">Oldest due date</option>
                        <option value="name">Student name</option>
                    </select></label>
                </>}
                {report === 'low-attendance' && <label>Below (%) <input name="threshold" type="number"
                    min="0" max="100" step="1" required defaultValue={filters.threshold} /></label>}
                <button type="submit" className="admin-link-button">Apply filters</button>
            </form>}
            {report === 'low-attendance' && <p>Includes students below the threshold with recorded attendance. Present and late count as attended. Excused-only dates are excluded.</p>}
            {Object.values(errors).map(message => <p role="alert" key={message}>{message}</p>)}
            <div className="reports-actions">
                <a href={`${exportPath}/csv?${filterQuery}`}>Download CSV</a>
                <a href={`${exportPath}/print?${filterQuery}`}>Print view</a>
            </div>
            {overdue && <section aria-label="Overdue totals">
                <p>As of {overdue.as_of} · {overdue.student_count} students · Total overdue {money(overdue.total_minor)}</p>
                <ul>{overdue.by_class.map(item => <li key={item.class}>{item.class} · {money(item.amount_minor)}</li>)}</ul>
            </section>}
            {table}
        </> : <p>No reports are available for your permissions and modules at this branch.</p>}
    </AdminLayout>;
}
