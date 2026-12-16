import logo from '@/assets/logo.svg';
import { cn } from '@/lib/utils';

export default function AppLogoIcon({
    className,
    ...props
}: React.ComponentProps<'span'>) {
    return (
        <span
            className={cn(
                'inline-flex size-9 shrink-0 items-center justify-center',
                className,
            )}
            {...props}
        >
            <img
                src={logo}
                alt="IT Support Hub"
                className="size-full object-contain"
            />
        </span>
    );
}
