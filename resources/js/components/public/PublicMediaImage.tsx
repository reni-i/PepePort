import { useState } from 'react';

interface PublicMediaImageProps {
    src: string | null | undefined;
    alt: string;
    className?: string;
    fallback: React.ReactNode;
}

export default function PublicMediaImage({
    src,
    alt,
    className = '',
    fallback,
}: PublicMediaImageProps) {
    const [failedSrc, setFailedSrc] = useState<string | null>(null);
    const trimmedSrc = typeof src === 'string' ? src.trim() : '';
    const canRenderImage = trimmedSrc !== '' && failedSrc !== trimmedSrc;

    if (!canRenderImage) {
        return <>{fallback}</>;
    }

    return (
        <img
            src={trimmedSrc}
            alt={alt}
            className={className}
            onError={() => setFailedSrc(trimmedSrc)}
        />
    );
}
