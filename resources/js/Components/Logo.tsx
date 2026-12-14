import { cn } from '@/lib/utils';

const FILES = {
    primary: { src: '/images/brand/logo.png', width: 480, height: 503 },
    horizontal: { src: '/images/brand/logo-horizontal.svg', width: 1095, height: 424 },
    mark: { src: '/images/brand/logo-mark.svg', width: 898, height: 1043 },
    white: { src: '/images/brand/logo-white.png', width: 480, height: 179 },
    mono: { src: '/images/brand/logo-mono.png', width: 800, height: 298 },
} as const;

// Full logos never go below 120px wide and the mark never below 24px.
const WIDTHS = {
    primary: { sm: 120, md: 160, lg: 240 },
    horizontal: { sm: 124, md: 150, lg: 220 },
    mark: { sm: 28, md: 48, lg: 160 },
    white: { sm: 124, md: 160, lg: 220 },
    mono: { sm: 124, md: 160, lg: 220 },
} as const;

interface LogoProps {
    variant?: keyof typeof FILES;
    size?: 'sm' | 'md' | 'lg';
    className?: string;
    /** For logos below the fold. */
    lazy?: boolean;
}

export default function Logo({ variant = 'primary', size = 'md', className, lazy }: LogoProps) {
    const file = FILES[variant];
    const width = WIDTHS[variant][size];

    return (
        <img
            src={file.src}
            alt="Alipan Dental Clinic"
            loading={lazy ? 'lazy' : undefined}
            width={width}
            height={Math.round((width * file.height) / file.width)}
            className={cn('max-w-none shrink-0', className)}
        />
    );
}
