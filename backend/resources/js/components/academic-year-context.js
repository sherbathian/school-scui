import { createContext, useContext, useSyncExternalStore } from 'react';

export const AcademicYearContext = createContext(null);

export function useBranchAcademicYear(branchId) {
    const key = `schoolhouse.academicYear.${branchId}`;
    const event = 'schoolhouse:academic-year';
    const year = useSyncExternalStore(listener => {
        window.addEventListener(event, listener);
        return () => window.removeEventListener(event, listener);
    }, () => branchId ? sessionStorage.getItem(key) : null, () => null);

    return [year, value => {
        if (value) sessionStorage.setItem(key, value);
        else sessionStorage.removeItem(key);
        window.dispatchEvent(new Event(event));
    }];
}

export const useAcademicYear = () => useContext(AcademicYearContext);
