import { useEffect, useState } from 'react';
import { Head, Link } from '@inertiajs/react';
import WebsiteLayout from './components/WebsiteLayout';

const asset = (name) => `/website-assets/images/${name}`;

export default function Home() {
    const products = ['Cement', 'Sariya', 'Gitti', 'Balu', 'Morang', 'Bricks'];
    const testimonials = [
        [
            'RS',
            'Rahul Sharma',
            'Home Construction, Lucknow',
            'Builddeck se cement aur sariya ki supply time par mili. Material ki quality excellent thi aur delivery planning mein poori help ki.',
        ],
        [
            'PV',
            'Priya Verma',
            'Contractor, Gomti Nagar',
            'Gitti, balu aur bricks ki regular supply Builddeck ne professionally manage ki. Rates transparent aur support quick tha.',
        ],
        [
            'AK',
            'Amit Kumar',
            'Project Manager, Lucknow',
            'Commercial project ke liye required sariya aur aggregates ka proper guidance mila aur delivery coordinate ki gayi.',
        ],
        [
            'NS',
            'Neha Singh',
            'Renovation Client, Indira Nagar',
            'Renovation ke liye bricks aur sand ki requirement ke liye suitable quantity aur timely delivery mili.',
        ],
        [
            'VY',
            'Vivek Yadav',
            'Builder, Lucknow',
            'Team ne requirements samajhkar cement, morang aur aggregates ki supply planning mein help ki.',
        ],
    ];

    const [activeSlide, setActiveSlide] = useState(0);
    const [slidesPerView, setSlidesPerView] = useState(3);

    useEffect(() => {
        const updateSlidesPerView = () => {
            if (window.innerWidth >= 992) {
                setSlidesPerView(3);
            } else if (window.innerWidth >= 768) {
                setSlidesPerView(2);
            } else {
                setSlidesPerView(1);
            }
        };

        updateSlidesPerView();
        window.addEventListener('resize', updateSlidesPerView);
        return () => window.removeEventListener('resize', updateSlidesPerView);
    }, []);

    useEffect(() => {
        const timer = window.setInterval(() => {
            setActiveSlide((prev) => (prev + 1) % testimonials.length);
        }, 4500);
        return () => window.clearInterval(timer);
    }, [testimonials.length]);

    const visibleTestimonials = Array.from({ length: slidesPerView }, (_, offset) => {
        return testimonials[(activeSlide + offset) % testimonials.length];
    });

    return (
        <WebsiteLayout>
            <Head title="Buildeck | Construction Materials" />
            <main>
                <section className="hero_section" id="home">
                    <div className="container">
                        <div className="row g-0">
                            <div className="col-12 col-md-6">
                                <p className="tag">Build Stronger. Build Better.</p>
                                <h1>
                                    Premium Construction Materials <span>for a Stronger Tomorrow</span>
                                </h1>
                                <p>
                                    High-quality Cement, Sariya, Gitti, Balu, Morang and Bricks for your dream projects.
                                </p>
                                <div className="hero-actions">
                                    <a className="btn" href="#about">
                                        Explore More <i className="ri-arrow-right-line" />
                                    </a>
                                    <Link className="btn btn-outline" href="/contact-us">
                                        Contact Us <i className="ri-phone-line" />
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section className="w mt-5" id="about">
                    <div className="container">
                        <div className="about">
                            <img src={asset('about-img.png')} alt="Construction project" />
                            <div>
                                <p className="tag">About Buildeck</p>
                                <h2>Your Trusted Partner in Construction</h2>
                                <p>
                                    Buildeck provides high-quality construction materials with reliable products,
                                    competitive prices and timely service.
                                </p>
                                <a className="btn mt-1" href="#services">
                                    Know More <i className="ri-arrow-right-line" />
                                </a>
                            </div>
                            <ul>
                                <li className="card">
                                    <i className="ri-building-2-line" />
                                    <b>Quality Construction</b>
                                </li>
                                <li className="card">
                                    <i className="ri-lightbulb-line" />
                                    <b>Innovative Solutions</b>
                                </li>
                                <li className="card">
                                    <i className="ri-team-line" />
                                    <b>Customer First</b>
                                </li>
                                <li className="card">
                                    <i className="ri-time-line" />
                                    <b>On-Time Delivery</b>
                                </li>
                            </ul>
                        </div>
                    </div>
                </section>

                <section className="mt-5 pd-md-4" id="products">
                    <div className="container">
                        <div className="main_heading">
                            <p className="tag">Our Products</p>
                            <h2>Construction Materials You Can Trust</h2>
                            <p>High-quality building materials to power your construction projects.</p>
                        </div>
                        <div className="row">
                            {products.map((p, i) => (
                                <div className="col-6 col-md-4 col-lg-2 mt-2" key={p}>
                                    <div className="product_box">
                                        <img src={asset(`product-${i + 1}.jpg`)} alt={p} />
                                        <h3>{p}</h3>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                </section>

                <section className="support_strip" id="services">
                    <div className="support_content">
                        <div className="main_heading">
                            <h2>Our Services</h2>
                            <p>More Than Just Products – Complete Construction Support</p>
                        </div>
                        <div className="support_features">
                            {[
                                ['ri-building-2-line', 'Bulk Supply', 'For Large Projects'],
                                ['ri-truck-line', 'Fast Delivery', 'Across Lucknow & Beyond'],
                                ['ri-customer-service-2-line', 'Expert Guidance', 'Construction Advice'],
                                ['ri-user-voice-line', 'Custom Orders', 'As Per Your Needs'],
                            ].map(([icon, title, sub]) => (
                                <div className="support_feature" key={title}>
                                    <i className={icon} />
                                    <div>
                                        <h3>{title}</h3>
                                        <p>{sub}</p>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                    <div className="support_promo">
                        <img src={asset('hero.png')} alt="Construction" />
                        <div className="support_promo_content">
                            <h2>
                                Build Your Dream
                                <br />
                                With <span>Buildeck</span>
                            </h2>
                            <p>Get the best construction materials at the best price.</p>
                            <Link href="/contact-us">
                                Get a Quote <i className="ri-arrow-right-line" />
                            </Link>
                        </div>
                    </div>
                </section>

                <section className="why_banner mt-5" id="why">
                    <div className="why_banner_main">
                        <div className="why_banner_intro">
                            <h2>
                                Why Choose
                                <br />
                                <span>Buildeck?</span>
                            </h2>
                            <p>
                                Because Your Construction
                                <br />
                                Deserves the Best
                            </p>
                            <a href="#about">
                                Learn More <i className="ri-arrow-right-line" />
                            </a>
                        </div>
                        <div className="why_banner_features">
                            {[
                                ['ri-award-line', 'Premium Quality Materials'],
                                ['ri-truck-line', 'On-Time Delivery'],
                                ['ri-shake-hands-line', 'Competitive Pricing'],
                                ['ri-customer-service-2-line', 'Expert Support'],
                            ].map(([icon, title]) => (
                                <div className="why_banner_feature" key={title}>
                                    <i className={icon} />
                                    <h3>{title}</h3>
                                </div>
                            ))}
                        </div>
                    </div>
                    <div className="why_banner_image">
                        <img src={asset('services-4.jpg')} alt="Construction professionals" />
                    </div>
                </section>

                <section className="testimonials_section mt-5" id="clients">
                    <div className="container">
                        <div className="main_heading">
                            <p className="tag">What Our Clients Say</p>
                            <h2>Trusted by Thousands</h2>
                        </div>
                        <div className="testimonials_swiper">
                            <div className="row g-3">
                                {visibleTestimonials.map(([initial, name, role, quote]) => (
                                    <div className="col-12 col-md-6 col-lg-4" key={name}>
                                        <article className="testimonial_card h-100">
                                            <i className="ri-double-quotes-l quote_icon" />
                                            <div className="stars">★★★★★</div>
                                            <blockquote>{quote}</blockquote>
                                            <div className="testimonial_author">
                                                <span className="avatar">{initial}</span>
                                                <div>
                                                    <b>{name}</b>
                                                    <small>{role}</small>
                                                </div>
                                            </div>
                                        </article>
                                    </div>
                                ))}
                            </div>
                            <div className="testimonial_pagination d-flex justify-content-center gap-2 mt-4">
                                {testimonials.map(([initial, name], idx) => (
                                    <button
                                        key={name}
                                        type="button"
                                        aria-label={`Show testimonial ${idx + 1}`}
                                        onClick={() => setActiveSlide(idx)}
                                        style={{
                                            width: activeSlide === idx ? '24px' : '10px',
                                            height: '10px',
                                            borderRadius: '999px',
                                            border: 'none',
                                            padding: 0,
                                            cursor: 'pointer',
                                            transition: 'all 0.25s ease',
                                            backgroundColor: activeSlide === idx ? '#ff7a00' : '#d0d7de',
                                        }}
                                    />
                                ))}
                            </div>
                        </div>
                    </div>
                </section>

                <section className="contact_cta_section" id="contact">
                    <div className="container">
                        <div className="cta contact_cta">
                            <div className="contact_cta_content">
                                <p className="contact_cta_label">Get in Touch</p>
                                <h2>Let&rsquo;s Build Something Great Together</h2>
                                <p>
                                    Have a project in mind? Contact us today for expert advice and reliable support.
                                </p>
                            </div>
                            <Link className="contact_cta_button" href="/contact-us">
                                Contact Us <i className="ri-arrow-right-line" />
                            </Link>
                        </div>
                    </div>
                </section>
            </main>
        </WebsiteLayout>
    );
}
