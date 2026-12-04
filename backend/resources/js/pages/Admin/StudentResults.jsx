import { Head, Link } from '@inertiajs/react';
import { adminPath } from '../../admin-path.js';

function ResultCard({ result, printUrl, print }) {
    const { student, exam, session, released_at, version } = result;
    const overall = student.overall;
    return <article className="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:p-6 print:border-0 print:p-0">
        <header className="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 className="text-xl font-semibold">{exam}</h2>
                {result.branch && <p>{result.branch}</p>}
                <p>{session}</p>
                <p>Released {new Date(released_at).toLocaleDateString()} · Version {version}</p>
            </div>
            {!print && <a className="admin-link-button" href={printUrl}
                target="_blank" rel="noopener noreferrer">Print report card</a>}
        </header>
        <p><strong>{student.name}</strong> · Admission no. {student.admission_number}</p>
        <div className="overflow-x-auto">
            <table className="w-full border-collapse text-left text-sm" aria-label={`Subject results for ${exam}`}>
                <thead className="border-b border-slate-300"><tr>
                    {['Subject', 'Marks', 'Maximum', 'Percentage', 'Grade', 'Result'].map(label =>
                        <th key={label} scope="col" className="px-2 py-2">{label}</th>)}
                </tr></thead>
                <tbody>{student.subjects.map(subject => <tr key={subject.subject_id} className="border-b border-slate-200">
                    <th scope="row" className="px-2 py-2">{subject.name}</th>
                    <td className="px-2 py-2">{subject.marks ?? '—'}</td>
                    <td className="px-2 py-2">{subject.max_marks}</td>
                    <td className="px-2 py-2">{subject.percentage === null ? '—' : `${subject.percentage}%`}</td>
                    <td className="px-2 py-2">{subject.state === 'absent' ? 'Absent' : subject.grade ?? '—'}</td>
                    <td className="px-2 py-2">{subject.passed === null ? '—' : subject.passed ? 'Pass' : 'Fail'}</td>
                </tr>)}</tbody>
            </table>
        </div>
        <footer className="flex flex-wrap gap-x-4 gap-y-1 rounded-lg bg-slate-50 p-3">
            <strong>{overall.result.toUpperCase()}</strong>
            <span>{overall.total_marks} / {overall.total_maximum}</span>
            {overall.percentage !== null && <span>{overall.percentage}% · Grade {overall.grade}</span>}
        </footer>
    </article>;
}

export default function StudentResults({ branch, results, print, title = 'My results',
    path = adminPath(`/branches/${branch.id}/my-results`), backUrl = adminPath(`/dashboard/${branch.id}`),
    backLabel = 'Back to dashboard', emptyMessage = 'No released results are available for your current enrollment.',
    printUrl = result => `${path}?print=${result.id}`,
}) {
    return <main className="mx-auto grid max-w-4xl gap-5 p-4 sm:p-8 print:p-0">
        <Head title={`${print ? 'Report card' : title} · Schoolhouse`} />
        {print && <style>{'@page { size: A4 portrait; margin: 12mm; }'}</style>}
        <header className="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 className="text-2xl font-bold">{print ? 'Report card' : title}</h1>
                {branch && <p>{branch.name}</p>}
            </div>
            <div className="flex gap-2 print:hidden">
                {print ? <>
                    <Link className="admin-link-button" href={path}>{title}</Link>
                    <button type="button" className="admin-link-button" onClick={() => window.print()}>Print</button>
                </> : <Link className="admin-link-button" href={backUrl}>{backLabel}</Link>}
            </div>
        </header>
        {results.length === 0 && <p>{emptyMessage}</p>}
        {results.map(result => <ResultCard key={`${result.id}:${result.studentId ?? ""}`} result={result} print={print} printUrl={printUrl(result)} />)}
    </main>;
}
