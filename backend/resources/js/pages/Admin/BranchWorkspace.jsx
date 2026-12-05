import { adminPath } from '../../admin-path.js';
import { Catalogue } from './Directory.jsx';
import '../../../css/branch-workspace.css';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { api } from '../../admin-api.js';
import { BranchNavigation, visibleBranchSections } from '../../components/branch-navigation.jsx';
import { AdminLayout } from '../../components/admin-layout.jsx';
import AcademicStructure from './branch/AcademicStructure.jsx';
import BranchNotices from './branch/BranchNotices.jsx';
import ExamSetup from './branch/ExamSetup.jsx';
import ExpenseManagement from './branch/ExpenseManagement.jsx';
import FeeManagement from './branch/FeeManagement.jsx';
import FeeSetup from './branch/FeeSetup.jsx';
import FinancePilot from './branch/FinancePilot.jsx';
import GuardianManagement from './branch/GuardianManagement.jsx';
import SchoolSessions from './branch/SchoolSessions.jsx';
import StaffAttendanceRegister from './branch/StaffAttendanceRegister.jsx';
import StaffManagement from './branch/StaffManagement.jsx';
import StudentInquiries from './branch/StudentInquiries.jsx';
import TeacherAssignments from './branch/TeacherAssignments.jsx';
import TimetableSetup from './branch/TimetableSetup.jsx';
import StudentRoster from './branch/StudentRoster.jsx';

export default function BranchWorkspace(props) {
    return <Workspace key={props.branch?.id ?? 'choose'} {...props} />;
}

function Workspace({ branch, branches, adminName, platform = true, schoolAccess, allowedModules, staffAttendance, examSetup, examMarks, teachingAssignments, timetableAccess, financePilotGrants = [], academicsEnabled: branchAcademicsEnabled }) {
    const confirmMarksNavigation = useRef(null);
    const [recordBusy, setRecordBusy] = useState(false);
    const [recordFeedback, setRecordFeedback] = useState(null);
    const [school, setSchool] = useState(null);
    const [modules, setModules] = useState(platform ? [] : allowedModules);
    const { url } = usePage();
    const [view, setView] = useState(() => new URLSearchParams(url.split('?')[1]).get('view') ?? '');
    const [error, setError] = useState('');
    const [signingOut, setSigningOut] = useState(false);
    const [student, setStudent] = useState(null);
    const [inquiry, setInquiry] = useState(null);

    useEffect(() => {
        if (!branch) return;
        const controller = new AbortController();
        const get = path => api(path, 'GET', undefined, controller.signal);
        Promise.all([get(`schools/${branch.id}`), platform ? get(`admin/branches/${branch.id}/modules`) : null])
            .then(([schoolResult, moduleResult]) => {
                setSchool(schoolResult.data);
                setModules(moduleResult ? moduleResult.data.filter(module => module.enabled).map(module => module.slug) : allowedModules);
            })
            .catch(error => {
                if (!controller.signal.aborted) setError(error.message);
            });
        return () => controller.abort();
    }, [branch, platform, allowedModules]);

    const visible = visibleBranchSections(modules, platform, branchAcademicsEnabled, financePilotGrants, examSetup, teachingAssignments, timetableAccess)
        .map(section => section[0] === 'attendance' && staffAttendance
            ? [...section, ['staff-attendance', 'Staff attendance']]
            : section);
    const selected = visible.find(([, , ...views]) => views.some(([key]) => key === view)) ?? visible[0];
    const [module, , firstView] = selected ?? [];
    const activeView = selected?.slice(2).some(([key]) => key === view) ? view : firstView?.[0];

    function navigate(next) {
        if (next !== activeView && confirmMarksNavigation.current?.() === false) return;
        setRecordFeedback(null);
        setStudent(null);
        setInquiry(null);
        setView(next);
    }

    function openStudent(record) {
        setView('students');
        setStudent(record.id);
    }

    async function registerInquiry(source, record) {
        await api(`schools/${branch.id}/student-inquiries/${source.id}`, 'PATCH', { status: 'registered', student_id: record.id });
        setInquiry(null);
    }

    async function signOut() {
        if (confirmMarksNavigation.current?.() === false) return;
        setSigningOut(true);
        try {
            await api('logout', 'POST');
            window.location.assign(adminPath('/login'));
        } catch (error) {
            setError(error.message);
            setSigningOut(false);
        }
    }

    async function runRecordAction(action) {
        setRecordBusy(true);
        setRecordFeedback(null);
        try {
            setRecordFeedback({ message: await action() });
        } catch (error) {
            setRecordFeedback({ error: true, message: error.message });
        } finally {
            setRecordBusy(false);
        }
    }

    const branchRecords = ['student-transfers', 'student-fee-discounts'].includes(activeView);
    let content;
    if (school && activeView) {
        const props = { school, canManage: true };
        const academicsEnabled = platform ? modules.includes('academics') : branchAcademicsEnabled;
        if (branchRecords) {
            content = <>
                {recordFeedback && <p id="record-feedback" role="status" data-error={recordFeedback.error || undefined}>{recordFeedback.message}</p>}
                <Catalogue key={activeView} resource={activeView} schoolId={branch.id} branchScoped
                    title={activeView === 'student-transfers' ? 'Student transfers' : 'Student fee discounts'}
                    busy={recordBusy} run={runRecordAction} setFeedback={setRecordFeedback} />
            </>;
        } else switch (module) {
            case 'academics':
                if (activeView === 'timetable') {
                    content = <TimetableSetup schoolId={branch.id} access={timetableAccess} navigationGuard={confirmMarksNavigation} />;
                    break;
                }
                if (activeView === 'teacher-assignments') {
                    content = <TeacherAssignments school={school} canManage={teachingAssignments === 'manage'} />;
                    break;
                }
                if (activeView === 'exams') {
                    content = <ExamSetup school={school} canManage={examSetup === 'manage'} examMarks={examMarks} navigationGuard={confirmMarksNavigation} />;
                    break;
                }
                content = activeView === 'sessions' ? <SchoolSessions {...props}
                    onCurrentChange={session => setSchool(current => ({
                        ...current,
                        active_session: session && {
                            ...session,
                            academic_year: `${session.starts_on.slice(0, 4)}-${session.ends_on.slice(0, 4)}`,
                        },
                    }))} />
                    : <AcademicStructure {...props} expanded standalone activeSection={activeView} />;
                break;
            case 'students':
                content = <StudentRoster {...props} expanded standalone canTakeAttendance={academicsEnabled && modules.includes('attendance')}
                    academicsEnabled={academicsEnabled} guardiansEnabled={modules.includes('guardians')}
                    selectedStudentId={student} onOpenStudent={openStudent} onCloseStudent={() => setStudent(null)}
                    onNavigate={navigate} admissionSeed={inquiry} onAdmissionComplete={registerInquiry} onAdmissionCancel={() => setInquiry(null)} />;
                break;
            case 'attendance':
                if (activeView === 'staff-attendance') {
                    content = <StaffAttendanceRegister schoolId={branch.id} canManage={staffAttendance === 'manage'} />;
                    break;
                }
                content = academicsEnabled
                    ? <StudentRoster {...props} expanded standalone attendanceOnly canTakeAttendance />
                    : <p>Enable Academic setup to select grades for attendance.</p>;
                break;
            case 'guardians':
                content = <GuardianManagement {...props} onNavigate={navigate} onOpenStudent={modules.includes('students') ? openStudent : undefined} />;
                break;
            case 'inquiries':
                content = <StudentInquiries {...props} academicsEnabled={academicsEnabled} onStartAdmission={modules.includes('students') ? record => { setInquiry(record); setView('students'); } : undefined} />;
                break;
            case 'staff':
                content = <StaffManagement {...props} academicsEnabled={academicsEnabled} activeView={activeView} onNavigate={navigate} />;
                break;
            case 'fees':
                content = ['fee-items', 'invoices'].includes(activeView)
                    ? <FeeManagement {...props} expanded standalone activeView={activeView} />
                    : <FeeSetup {...props} academicsEnabled={academicsEnabled} activeSection={activeView} />;
                break;
            case 'finance-pilot':
                content = <FinancePilot branchId={branch.id} grants={financePilotGrants} />;
                break;
            case 'notices':
                content = <BranchNotices school={school} />;
                break;
            case 'expenses':
                content = <ExpenseManagement key={activeView} {...props} activeView={activeView} onNavigate={navigate} />;
                break;
        }
    }

    const sectionTitle = selected?.slice(2).find(([key]) => key === activeView)?.[1];
    const branchNavigation = <BranchNavigation branch={branch} sections={visible} activeView={activeView} onNavigate={navigate} />;

    return <AdminLayout screen="operations" title={sectionTitle ?? 'Branch Operations'}
        {...{ adminName, signOut, branchNavigation, platform, schoolAccess, branch, branches }}
        onBranchSelect={id => router.visit(id ? adminPath(`/branches/${id}/operations`) : adminPath('/operations'))} operations busy={signingOut}>
        <Head title={`${sectionTitle ?? 'Branch Operations'} · Schoolhouse`} />
        <div className="page-heading branch-page-heading">
            <div><h1>{sectionTitle ?? 'Branch Operations'}</h1>{branch && <p>{branch.name}</p>}</div>
            {platform && branch && activeView !== 'expense-add' && <Link className="admin-link-button" href={adminPath(`/branches/${branch.id}/modules`)}>Branch modules</Link>}
        </div>
        {error && <p id="feedback" role="alert" data-error>{error}</p>}
        {branch && !school && !error && <p role="status">Loading branch…</p>}
        {school && !visible.length && <p>No school management modules are enabled for this branch.</p>}
        {content && <div className={branchRecords ? undefined : 'branch-workspace'} key={module}>{content}</div>}
    </AdminLayout>;
}
