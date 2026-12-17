import { useEffect, useState } from 'react';
import { usePage } from '@inertiajs/react';
import Header, { TopHeader } from './Header';
import Footer from './Footer';

function RevealOnScroll({ pathname }) {
    useEffect(() => {
        const timer = window.setTimeout(() => {
            const targets = document.querySelectorAll(
                '.hero_section, #about, #products .main_heading, .product_box, #services, #why, .testimonial_card, .contact_cta, .breadcrumb, .contact_layout, .legal_layout'
            );
            targets.forEach((target, index) => {
                target.classList.add('scroll_reveal');
                target.style.setProperty('--reveal-delay', `${Math.min(index % 6, 5) * 70}ms`);
            });

            const observer = new IntersectionObserver(
                (entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.add('is_visible');
                            observer.unobserve(entry.target);
                        }
                    });
                },
                { threshold: 0.12 }
            );

            targets.forEach((target) => observer.observe(target));
            window.__revealObserver?.disconnect();
            window.__revealObserver = observer;
        }, 50);

        return () => {
            window.clearTimeout(timer);
        };
    }, [pathname]);

    return null;
}

function FixedActions() {
    const [showTop, setShowTop] = useState(false);

    useEffect(() => {
        const handleScroll = () => setShowTop(window.scrollY > 300);
        handleScroll();
        window.addEventListener('scroll', handleScroll);
        return () => window.removeEventListener('scroll', handleScroll);
    }, []);

    return (
        <>
            <a
                className="floating_whatsapp"
                href="https://wa.me/917800076688"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Chat with us on WhatsApp"
            >
                <i className="ri-whatsapp-fill" />
            </a>
            <button
                className={`back_to_top${showTop ? ' is_visible' : ''}`}
                type="button"
                onClick={() => window.scrollTo({ top: 0, behavior: 'smooth' })}
                aria-label="Back to top"
            >
                <i className="ri-arrow-up-line" />
            </button>
        </>
    );
}

export default function WebsiteLayout({ children }) {
    const { url } = usePage();
    const pathname = url.split('?')[0];

    useEffect(() => {
        window.scrollTo(0, 0);
    }, [pathname]);

    return (
        <>
            <RevealOnScroll pathname={pathname} />
            <TopHeader />
            <Header />
            {children}
            <Footer />
            <FixedActions />
        </>
    );
}
