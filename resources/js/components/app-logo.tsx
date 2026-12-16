import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
    return (
        <>
            <AppLogoIcon />
            <div className="grid min-w-0 flex-1 text-left leading-tight group-data-[collapsible=icon]:hidden">
                <span className="truncate text-sm font-bold tracking-[-0.01em] text-ink">
                    IT Support Hub
                </span>
                <span className="truncate text-[11px] text-meta">
                    PT. Menumbar Kaltim
                </span>
            </div>
        </>
    );
}
