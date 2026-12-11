import type { SVGAttributes } from 'react';

/**
 * Placeholder mark (a rising sun over a book) until LPK Saitama provides
 * its official logo.
 */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
            <circle cx="20" cy="15" r="8" />
            <path d="M4 26c5.5-2.2 10.8-2.2 16 0 5.2-2.2 10.5-2.2 16 0v8c-5.5-2.2-10.8-2.2-16 0-5.2-2.2-10.5-2.2-16 0z" />
        </svg>
    );
}
