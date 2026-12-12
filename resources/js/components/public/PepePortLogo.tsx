interface PepePortLogoMarkProps {
    variant?: 'color' | 'white';
    className?: string;
}

interface PepePortLogoProps {
    variant?: 'color' | 'white';
    showText?: boolean;
    label?: string;
    markClassName?: string;
    textClassName?: string;
    className?: string;
}

/**
 * Simbol geometris orisinal PepePort: memadukan siluet atap pendopo desa
 * di bagian atas dengan monogram huruf "P" yang tegas dan terbaca pada ukuran kecil.
 */
export function PepePortLogoMark({
    variant = 'color',
    className = 'h-8 w-8',
}: PepePortLogoMarkProps) {
    const roofFill = variant === 'white' ? '#DCE7FF' : '#0F1D3D';
    const letterFill = variant === 'white' ? '#FFFFFF' : '#2750B4';

    return (
        <svg
            viewBox="0 0 32 32"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
            className={className}
        >
            {/* Atap pendopo pemerintahan desa */}
            <path
                d="M16 3.5L3 12.6L5.2 15.1L16 7.5L26.8 15.1L29 12.6L16 3.5Z"
                fill={roofFill}
            />
            {/* Monogram geometris huruf P dengan rongga gerbang portal */}
            <path
                fillRule="evenodd"
                clipRule="evenodd"
                d="M9.5 14H18.1C21.1 14 23.4 16.25 23.4 19.2C23.4 22.15 21.1 24.4 18.1 24.4H13.8V28.5H9.5V14ZM13.8 17.5V20.9H17.6C18.7 20.9 19.5 20.15 19.5 19.2C19.5 18.25 18.7 17.5 17.6 17.5H13.8Z"
                fill={letterFill}
            />
        </svg>
    );
}

/**
 * Identitas visual utama PepePort (simbol atap pendopo + "P" bersanding teks).
 */
export default function PepePortLogo({
    variant = 'color',
    showText = true,
    label = 'PepePort',
    markClassName = 'h-8 w-8',
    textClassName = '',
    className = '',
}: PepePortLogoProps) {
    return (
        <span className={`inline-flex items-center gap-2.5 ${className}`}>
            <PepePortLogoMark
                variant={variant}
                className={`shrink-0 ${markClassName}`}
            />
            {showText && (
                <span
                    className={`font-bold tracking-tight ${
                        variant === 'white' ? 'text-white' : 'text-[#0F1D3D]'
                    } ${textClassName}`}
                >
                    {label}
                </span>
            )}
        </span>
    );
}
