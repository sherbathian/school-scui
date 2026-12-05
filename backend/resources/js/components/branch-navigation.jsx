import { Link } from '@inertiajs/react';
import { adminPath } from '../admin-path.js';
import { NavigationGroup } from './admin-navigation.jsx';

const sections = [
    ['academics', 'Academics', ['grades', 'Grades'], ['sections', 'Sections'], ['subjects', 'Subjects'], ['sessions', 'Academic years']],
    ['students', 'Students', ['students', 'Student roster'], ['student-transfers', 'Student transfers']],
    ['attendance', 'Attendance', ['attendance', 'Attendance register']],
    ['guardians', 'Guardians', ['guardians', 'Guardian records']],
    ['inquiries', 'Admissions', ['inquiries', 'Student inquiries']],
    ['staff', 'Staff', ['staff-directory', 'Staff directory'], ['staff-create', 'Add staff'], ['staff-departments', 'Departments'],
        ['staff-designations', 'Designations'], ['staff-leave-types', 'Leave types']],
    ['fees', 'Fees', ['fee-types', 'Fee types'], ['discounts', 'Fee discounts'], ['student-fee-discounts', 'Student fee discounts'], ['groups', 'Fee groups'],
        ['masters', 'Fee masters & charges'], ['fee-items', 'Legacy fee items'], ['invoices', 'Invoices & payments']],
    ['notices', 'Notices', ['notices', 'Branch notices']],
    ['expenses', 'Expenses', ['expense-heads', 'Expense heads'], ['expense-add', 'Add expenses'], ['expense-search', 'Expenses list']],
];

export function visibleBranchSections(modules, platform, branchAcademicsEnabled, financePilotGrants, examSetup = null, teachingAssignments = null, timetableAccess = null) {
    const visible = sections.filter(([module]) => modules.includes(module))
        .map(([key, label, ...views]) => [key, label, ...views.filter(([view]) =>
            platform || (!['student-transfers', 'student-fee-discounts'].includes(view)
                && (branchAcademicsEnabled || !['groups', 'masters'].includes(view))))]);
    if (teachingAssignments) {
        visible.find(([key]) => key === 'academics')?.push(['teacher-assignments', 'Teacher assignments']);
    }
    if (examSetup && modules.includes('exams')) {
        const academics = visible.find(([key]) => key === 'academics');
        if (academics) academics.push(['exams', 'Exams']);
        else visible.push(['academics', 'Academics', ['exams', 'Exams']]);
    }
    if (timetableAccess && modules.includes('timetable')) {
        const academics = visible.find(([key]) => key === 'academics');
        if (academics) academics.push(['timetable', 'Timetable']);
        else visible.push(['academics', 'Academics', ['timetable', 'Timetable']]);
    }
    if (financePilotGrants.length) {
        visible.push(['finance-pilot', 'Finance pilot', ['finance-pilot', 'Receipt workspace']]);
    }
    return visible.filter(section => section.length > 2);
}

const icons = { academics: 'academics', students: 'users', attendance: 'attendance', guardians: 'guardians',
    inquiries: 'claims', notices: 'claims', staff: 'staff', fees: 'fees', expenses: 'expenses', 'finance-pilot': 'fees' };

export function BranchNavigation({ branch, sections, activeView, onNavigate }) {
    if (!branch || !sections.length) return null;

    return <div className="nav-branch">
        {sections.map(([key, label, ...views]) => <NavigationGroup key={key}
            icon={icons[key]} label={label} active={views.some(([view]) => view === activeView)}>
            {views.map(([value, name]) => onNavigate
                ? <button className="nav-item" type="button" key={value}
                    aria-current={value === activeView ? 'page' : undefined} onClick={() => onNavigate(value)}>{name}</button>
                : <Link className="nav-item" key={value}
                    href={adminPath(`/branches/${branch.id}/operations?view=${value}`)}>{name}</Link>)}
        </NavigationGroup>)}
    </div>;
}
