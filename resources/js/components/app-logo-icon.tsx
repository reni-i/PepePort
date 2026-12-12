import type { SVGAttributes } from 'react';

export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg
            {...props}
            viewBox="0 0 32 32"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
        >
            <path
                d="M16 3.5L3 12.6L5.2 15.1L16 7.5L26.8 15.1L29 12.6L16 3.5Z"
                fill="currentColor"
                fillOpacity="0.9"
            />
            <path
                fillRule="evenodd"
                clipRule="evenodd"
                d="M9.5 14H18.1C21.1 14 23.4 16.25 23.4 19.2C23.4 22.15 21.1 24.4 18.1 24.4H13.8V28.5H9.5V14ZM13.8 17.5V20.9H17.6C18.7 20.9 19.5 20.15 19.5 19.2C19.5 18.25 18.7 17.5 17.6 17.5H13.8Z"
                fill="currentColor"
            />
        </svg>
    );
}
