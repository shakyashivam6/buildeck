import { useEffect, useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';

const asset = (name) => `/website-assets/images/${name}`;

export function TopHeader() {
    return (
        <div className="top_header">
            <div className="container top_header_inner">
                <ul className="top_header_contact">
                    <li>
                        <a href="tel:+917800076688">
                            <i className="ri-phone-fill" />
                            <span>+91 78000 76688</span>
                        </a>
                    </li>
                    <li>
                        <a href="mailto:shivaventures02@gmail.com">
                            <i className="ri-mail-fill" />
                            <span>shivaventures02@gmail.com</span>
                        </a>
                    </li>
                    <li>
                        <i className="ri-map-pin-fill" />
                        <span>Address: 10-basant Vihar Faridi Nagar Indira Nagar Lucknow</span>
                    </li>
                </ul>
                <ul className="top_header_social">
                    <li><a href="#" aria-label="Facebook"><i className="ri-facebook-fill" /></a></li>
                    <li><a href="#" aria-label="YouTube"><i className="ri-youtube-fill" /></a></li>
                    <li><a href="#" aria-label="LinkedIn"><i className="ri-linkedin-fill" /></a></li>
                    <li><a href="#" aria-label="Instagram"><i className="ri-instagram-line" /></a></li>
                </ul>
            </div>
        </div>
    );
}

export default function Header() {
    const { url, props } = usePage();
    const currentPath = url.split('?')[0];
    const isAuthenticated = Boolean(props?.auth?.user);

    const [open, setOpen] = useState(false);
    const [activeSection, setActiveSection] = useState('home');
    const close = () => setOpen(false);

    const links = [
        ['Home', '/', 'home'],
        ['About Us', '/#about', 'about'],
        ['Services', '/#services', 'services'],
        ['Products', '/#products', 'products'],
        ['Why Us', '/#why', 'why'],
        ['Testimonials', '/#clients', 'clients'],
        ['Contact Us', '/contact-us', 'contact'],
    ];

    useEffect(() => {
        if (currentPath !== '/') {
            setActiveSection(currentPath === '/contact-us' ? 'contact' : '');
            return;
        }

        const updateActiveSection = () => {
            const sections = ['home', 'about', 'products', 'services', 'why', 'clients'];
            let current = 'home';
            for (const id of sections) {
                const section = document.getElementById(id);
                if (section && section.getBoundingClientRect().top <= 140) {
                    current = id;
                }
            }
            setActiveSection(current);
        };

        updateActiveSection();
        window.addEventListener('scroll', updateActiveSection, { passive: true });
        return () => window.removeEventListener('scroll', updateActiveSection);
    }, [currentPath]);

    useEffect(() => {
        document.body.style.overflow = open ? 'hidden' : '';
        return () => {
            document.body.style.overflow = '';
        };
    }, [open]);

    const goToSection = (event, id) => {
        event.preventDefault();
        close();
        setActiveSection(id);
        if (currentPath !== '/') {
            router.visit('/', {
                onSuccess: () => {
                    window.setTimeout(
                        () => document.getElementById(id)?.scrollIntoView({ behavior: 'smooth' }),
                        80
                    );
                },
            });
        } else {
            document.getElementById(id)?.scrollIntoView({ behavior: 'smooth' });
        }
    };

    return (
        <header className={open ? 'menu_open' : ''}>
            <div className="w container">
                <Link className="brand" href="/" onClick={close}>
                    <img src={asset('logo.png')} alt="Buildeck Logo" />
                </Link>
                <button
                    className="mb"
                    type="button"
                    aria-label={open ? 'Close menu' : 'Open menu'}
                    onClick={() => setOpen((current) => !current)}
                >
                    <i className="ri-menu-line" />
                </button>
                <nav className={open ? 'is-open' : ''}>
                    <div className="mobile_drawer_head">
                        <Link href="/" onClick={close}>
                            <img src={asset('logo.png')} alt="Buildeck" />
                        </Link>
                        <button type="button" aria-label="Close menu" onClick={close}>
                            <i className="ri-close-line" />
                        </button>
                    </div>
                    {links.map(([label, to, id]) =>
                        to === '/contact-us' ? (
                            <Link
                                key={label}
                                className={currentPath === '/contact-us' ? 'active' : ''}
                                href={to}
                                onClick={close}
                            >
                                {label}
                            </Link>
                        ) : (
                            <a
                                key={label}
                                className={activeSection === id ? 'active' : ''}
                                href={`/#${id}`}
                                onClick={(event) => goToSection(event, id)}
                            >
                                {label}
                            </a>
                        )
                    )}
                    <a
                        className="mobile_drawer_cta"
                        href={isAuthenticated ? '/dashboard' : '/login'}
                        onClick={close}
                    >
                        <i className={isAuthenticated ? 'ri-dashboard-line' : 'ri-login-box-line'} />{' '}
                        {isAuthenticated ? 'Dashboard' : 'Login'}
                    </a>
                    <Link className="mobile_drawer_cta" href="/contact-us" onClick={close}>
                        Get in Touch <i className="ri-arrow-right-line" />
                    </Link>
                </nav>
                {open && <button className="mobile_overlay is-open" aria-label="Close menu" onClick={close} />}
                <div className="d-none d-lg-flex align-items-center gap-2">
                    <a
                        className="btn"
                        href={isAuthenticated ? '/dashboard' : '/login'}
                        style={{ backgroundColor: '#0d2545', color: '#fff' }}
                    >
                        <i className={isAuthenticated ? 'ri-dashboard-line' : 'ri-login-box-line'} />{' '}
                        {isAuthenticated ? 'Dashboard' : 'Login'}
                    </a>
                    <Link className="btn" href="/contact-us">
                        Get in Touch <i className="ri-arrow-right-line" />
                    </Link>
                </div>
            </div>
        </header>
    );
}
