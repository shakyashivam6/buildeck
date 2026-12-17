import { Head, Link } from '@inertiajs/react';
import WebsiteLayout from './components/WebsiteLayout';

export default function Contact() {
    return (
        <WebsiteLayout>
            <Head title="Contact Us | Buildeck" />
            <main>
                <section className="breadcrumb">
                    <div className="container contact_hero_content">
                        <p>We are here to help</p>
                        <h1>Contact Us</h1>
                        <span>
                            <Link href="/">Home</Link>
                            <i className="ri-arrow-right-s-line" /> Contact Us
                        </span>
                    </div>
                </section>

                <section className="contact_main">
                    <div className="container">
                        <div className="main_heading">
                            <p className="tag">Get in Touch</p>
                            <h2>Let&rsquo;s discuss your project requirements</h2>
                            <p>
                                Share your material needs, quantity and delivery location. Our team will help you find
                                the right construction materials and provide a quote.
                            </p>
                        </div>
                        <div className="contact_layout">
                            <div className="contact_info">
                                <article>
                                    <i className="ri-phone-fill" />
                                    <div>
                                        <h3>Call Us</h3>
                                        <a href="tel:+917800076688">+91 78000 76688</a>
                                    </div>
                                </article>
                                <article>
                                    <i className="ri-mail-fill" />
                                    <div>
                                        <h3>Email Us</h3>
                                        <a href="mailto:shivaventures02@gmail.com">shivaventures02@gmail.com</a>
                                    </div>
                                </article>
                                <article>
                                    <i className="ri-map-pin-fill" />
                                    <div>
                                        <h3>Visit Us</h3>
                                        <p>10-Basant Vihar, Faridi Nagar, Indira Nagar, Lucknow</p>
                                    </div>
                                </article>
                                <a className="whatsapp_link" href="https://wa.me/917800076688">
                                    <i className="ri-whatsapp-line" /> Chat on WhatsApp
                                </a>
                            </div>
                            <form
                                className="contact_form"
                                action="mailto:shivaventures02@gmail.com"
                                method="post"
                                encType="text/plain"
                            >
                                <div className="form_heading">
                                    <h3>Send an Enquiry</h3>
                                    <p>Fill in the details below and we will contact you.</p>
                                </div>
                                <div className="form_grid">
                                    <label>
                                        Full Name <input name="Name" required placeholder="Enter your name" />
                                    </label>
                                    <label>
                                        Phone Number <input name="Phone" required placeholder="+91 XXXXX XXXXX" />
                                    </label>
                                    <label>
                                        Email Address <input type="email" name="Email" placeholder="Enter your email" />
                                    </label>
                                    <label>
                                        Material Required
                                        <select name="Material">
                                            <option value="">Select material</option>
                                            {['Cement', 'Sariya', 'Gitti', 'Balu', 'Morang', 'Bricks', 'Multiple Materials'].map(
                                                (x) => (
                                                    <option key={x}>{x}</option>
                                                )
                                            )}
                                        </select>
                                    </label>
                                    <label className="full_field">
                                        Project / Delivery Location
                                        <input name="Location" placeholder="Enter city or delivery address" />
                                    </label>
                                    <label className="full_field">
                                        Message
                                        <textarea
                                            name="Message"
                                            rows="5"
                                            placeholder="Tell us quantity or project requirements"
                                        />
                                    </label>
                                </div>
                                <button type="submit">
                                    Send Enquiry <i className="ri-send-plane-fill" />
                                </button>
                            </form>
                        </div>
                    </div>
                </section>

                <section className="contact_map">
                    <iframe
                        title="Lucknow map"
                        src="https://www.google.com/maps?q=Indira%20Nagar%20Lucknow&output=embed"
                        loading="lazy"
                    />
                </section>
            </main>
        </WebsiteLayout>
    );
}
