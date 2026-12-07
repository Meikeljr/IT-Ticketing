import type { ImgHTMLAttributes } from 'react';
import logo from '@/assets/logo.svg';

export default function AppLogoIcon({
    className,
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src={logo}
            alt="IT Ticketing System"
            className={`object-contain ${className ?? ''}`}
            {...props}
        />
    );
}