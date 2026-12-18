import { createContext, useContext, useMemo, type ReactNode } from 'react';
import { type Company } from '@/types';

type CompanyContextValue = {
    company: Company;
    initials: string;
};

const CompanyContext = createContext<CompanyContextValue | null>(null);

type ProviderProps = {
    company: Company;
    children: ReactNode;
};

export function CompanyProvider({ company, children }: ProviderProps) {
    const value = useMemo(
        () => ({
            company,
            initials: company.name
                .split(' ')
                .map((word) => word[0])
                .join('')
                .slice(0, 2)
                .toUpperCase(),
        }),
        [company],
    );

    return (
        <CompanyContext.Provider value={value}>
            {children}
        </CompanyContext.Provider>
    );
}

export function useCompany(): CompanyContextValue {
    const context = useContext(CompanyContext);

    if (context === null) {
        throw new Error('useCompany() must be used inside <CompanyProvider>.');
    }

    return context;
}
