import { Link } from '@inertiajs/react';

const asset = (name) => `/website-assets/images/${name}`;

export default function Footer() {
    return (
        <footer className="site_footer">
            <div className="container footer_grid">
                <div className="footer_brand">
                    <Link className="footer_logo" href="/">
                        <img src={asset('logo.png')} alt="Builddeck" />
                    </Link>
                    <p>Quality construction materials for a stronger and brighter future.</p>
                    <div className="footer_social" aria-label="Social media links">
                        <a href="#" aria-label="Facebook"><i className="ri-facebook-fill" /></a>
                        <a href="#" aria-label="YouTube"><i className="ri-youtube-fill" /></a>
                        <a href="#" aria-label="LinkedIn"><i className="ri-linkedin-fill" /></a>
                        <a href="#" aria-label="Instagram"><i className="ri-instagram-line" /></a>
                    </div>
                </div>
                <div className="footer_links">
                    <h3>Quick Links</h3>
                    <a href="/#home">Home</a>
                    <a href="/#about">About Us</a>
                    <a href="/#products">Products</a>
                    <a href="/#services">Services</a>
                    <Link href="/contact-us">Contact Us</Link>
                    <a href="/login">Login</a>
                </div>
                <div className="footer_links">
                    <h3>Legal</h3>
                    <Link href="/privacy-policy">Privacy Policy</Link>
                    <Link href="/terms-conditions">Terms &amp; Conditions</Link>
                </div>
                <div className="footer_contact">
                    <h3>Contact Us</h3>
                    <a href="tel:+917800076688">
                        <i className="ri-phone-fill" />
                        <span>+91 78000 76688</span>
                    </a>
                    <a href="mailto:shivaventures02@gmail.com">
                        <i className="ri-mail-fill" />
                        <span>shivaventures02@gmail.com</span>
                    </a>
                    <p>
                        <i className="ri-map-pin-fill" />
                        <span>Address: 10-basant Vihar Faridi Nagar Indira Nagar Lucknow</span>
                    </p>
                </div>
            </div>
            <div className="footer_bottom">
                <div className="container">
                    <span>© 2026 Builddeck. All Rights Reserved.</span>
                    <span>
                        Developed by{' '}
                        <a href="https://ferryinfotech.com/" target="_blank" rel="noopener noreferrer">
                            Ferry Infotech
                        </a>
                    </span>
                </div>
            </div>
        </footer>
    );
}
