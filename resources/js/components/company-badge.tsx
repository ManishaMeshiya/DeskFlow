import { useCompany } from '@/contexts/company-context';

export default function CompanyBadge() {
    const { company, initials } = useCompany();

    return (
        <div className="flex items-center gap-2">
            {company.logo_path ? (
                <img
                    src={company.logo_path}
                    alt={company.name}
                    className="size-7 rounded-md object-cover"
                />
            ) : (
                <span className="flex size-7 items-center justify-center rounded-md bg-primary text-xs font-semibold text-primary-foreground">
                    {initials}
                </span>
            )}
            <span className="text-sm font-medium">{company.name}</span>
        </div>
    );
}
