import { adminPath } from '../../admin-path.js';
import StudentResults from './StudentResults.jsx';

export default function GuardianResults({ results, print, accountUrl }) {
    const path = adminPath('/guardian-results');
    const printUrl = result => `${path}?${new URLSearchParams({ print: result.id, student_id: result.studentId })}`;

    return <StudentResults results={results} print={print} path={path} printUrl={printUrl} title="Results"
        backUrl={accountUrl} backLabel="Back to my account"
        emptyMessage="No released results are available for your linked students." />;
}
